/* Lesen und Speichern im GitHub-Repository. Jeder Speichervorgang ist genau ein Commit. */
import { cleanAll, cleanGpx, usedMedia } from './kern.js';
import { build, isGenerated } from './seiten.js';
import { toB64, fromB64 } from './medien.js';

export const REPO = 'jubitwo/thecoconutadventures';
export const BRANCH = 'main';
const API = `https://api.github.com/repos/${REPO}`;
const DATA = 'inhalte/inhalte.json';
const EXT = { image: m => [`.${m.ext}`, `-s.${m.ext}`], video: () => ['.mp4'], gpx: () => ['.json'] };

/** Kennung, die Git einer Datei gibt. Damit lässt sich ohne Übertragung prüfen, ob sich etwas geändert hat. */
export const gitSha = async content => {
  const b = typeof content === 'string' ? new TextEncoder().encode(content) : new Uint8Array(content), head = new TextEncoder().encode(`blob ${b.length}\0`), all = new Uint8Array(head.length + b.length);
  all.set(head); all.set(b, head.length);
  return Array.from(new Uint8Array(await crypto.subtle.digest('SHA-1', all)), x => x.toString(16).padStart(2, '0')).join('');
};
const inBatches = async (list, fn, n = 5) => { for (let i = 0; i < list.length; i += n) await Promise.all(list.slice(i, i + n).map(fn)); };

export const openStore = async token => {
  let head = '', treeSha = '', tree = new Map(), data, dataSha = '', busy = false;
  const fresh = new Map(); // Pfad → Blob, noch nicht gespeichert
  const urls = new Map(); // Pfad → Objektadresse
  const tracks = new Map(); // id → Strecke
  const known = new Map(); // Pfad → Git-Kennung, auch von inzwischen entfernten Dateien (für „Rückgängig“)
  const infos = {}; // id → Angaben, ebenso

  const call = async (path, body, method = body ? 'POST' : 'GET') => {
    let r;
    try { r = await fetch(API + path, { method, cache: 'no-store', headers: { Authorization: `Bearer ${token}`, Accept: 'application/vnd.github+json', 'X-GitHub-Api-Version': '2022-11-28' }, body: body && JSON.stringify(body) }); } catch { throw new Error('Keine Verbindung zu GitHub. Prüfe deine Internetverbindung und versuche es noch einmal.'); }
    if (r.ok) return r.json();
    const j = await r.json().catch(() => ({}));
    const err = new Error(r.status === 401 ? 'GitHub kennt diesen Schlüssel nicht (mehr). Vielleicht ist er abgelaufen. Lege einen neuen an.'
      : r.headers.get('x-ratelimit-remaining') === '0' || r.status === 429 ? 'GitHub bittet um eine Pause, weil sehr viel gespeichert wurde. Versuche es in einer Stunde noch einmal.'
        : r.status === 403 || r.status === 404 ? 'Der Schlüssel darf nicht in dieses Repository schreiben. Prüfe beim Schlüssel die Auswahl des Repositorys und das Recht „Contents: Read and write“.'
          : `GitHub meldet einen Fehler (${r.status}${j.message ? `: ${j.message}` : ''}). Bitte versuche es noch einmal.`);
    err.status = r.status;
    throw err;
  };
  const blobText = async sha => { const b = await call(`/git/blobs/${sha}`); return fromB64(b.content.replace(/\s/g, ''), '').text(); };

  const readTree = async () => {
    head = (await call(`/git/ref/heads/${BRANCH}`)).object.sha;
    treeSha = (await call(`/git/commits/${head}`)).tree.sha;
    const t = await call(`/git/trees/${treeSha}?recursive=1`);
    if (t.truncated) throw new Error('Das Repository ist zu groß geworden, um sicher zu speichern.');
    tree = new Map(t.tree.filter(x => x.type === 'blob').map(x => [x.path, x.sha]));
    for (const [p, s] of tree) known.set(p, s);
  };
  const load = async () => {
    await readTree();
    dataSha = tree.get(DATA);
    if (!dataSha) throw new Error('Im Repository fehlt die Datei mit den Inhalten (inhalte/inhalte.json).');
    data = cleanAll(JSON.parse(await blobText(dataSha)));
    Object.assign(infos, data.media);
  };
  const loadTracks = ids => inBatches(ids.filter(id => !tracks.has(id)), async id => { const sha = tree.get(`medien/${id}.json`) || known.get(`medien/${id}.json`); tracks.set(id, sha ? cleanGpx(JSON.parse(await blobText(sha))) : null); });

  /** Nach einem Update des Programms darf ein noch offener alter Stand nichts überschreiben. */
  const checkProgram = async () => {
    for (const f of ['kern.js', 'seiten.js', 'symbole.js']) {
      const r = await fetch(new URL(f, import.meta.url)), sha = r.ok ? await gitSha(await r.arrayBuffer()) : '';
      if (sha !== tree.get(`assets/js/${f}`)) throw new Error('Das Programm der Seite wurde gerade erneuert. Warte ein paar Minuten, lade die Verwaltung neu und speichere dann. Der Baukasten merkt sich deine Texte.');
    }
  };

  /** change bekommt eine Kopie des Bestands und verändert sie. Erst nach erfolgreichem Speichern gilt sie. */
  const save = async (message, change) => {
    if (busy) throw new Error('Es wird gerade noch gespeichert. Bitte warte kurz.');
    busy = true;
    try {
      for (let attempt = 0; ; attempt++) {
        const before = head;
        await readTree();
        if (tree.get(DATA) !== dataSha) { head = before; throw new Error('Die Inhalte wurden inzwischen an anderer Stelle geändert, zum Beispiel auf einem anderen Gerät. Damit nichts verloren geht, wurde nicht gespeichert. Lade die Verwaltung neu. Der Baukasten bietet deinen Stand dann wieder an.'); }
        await checkProgram();
        const next = structuredClone(data);
        Object.assign(next.media, infos);
        change(next);
        const clean = cleanAll(next), used = usedMedia(clean);
        clean.media = Object.fromEntries(Object.entries(clean.media).filter(([id]) => used.has(id)));
        await loadTracks(Object.keys(clean.media).filter(id => clean.media[id].type === 'gpx'));
        const { files } = build(clean, id => tracks.get(id));
        files.set(DATA, `${JSON.stringify(clean, null, 1)}\n`);

        const entries = [], keep = new Set(files.keys()), add = (path, x) => entries.push({ path, mode: '100644', type: 'blob', ...x });
        for (const [path, content] of files) if (await gitSha(content) !== tree.get(path)) add(path, { content });
        const uploads = [];
        for (const [id, m] of Object.entries(clean.media)) for (const x of EXT[m.type](m)) {
          const path = `medien/${id}${x}`;
          keep.add(path);
          if (tree.has(path)) continue;
          if (known.has(path)) add(path, { sha: known.get(path) });
          else if (fresh.has(path)) uploads.push(path);
          else throw new Error('Ein Bild oder eine Datei fehlt. Bitte füge sie neu ein und speichere dann.');
        }
        await inBatches(uploads, async path => { const { sha } = await call('/git/blobs', { content: await toB64(fresh.get(path)), encoding: 'base64' }); known.set(path, sha); add(path, { sha }); }, 3);
        const slugs = data.pages.map(p => p.slug);
        for (const path of tree.keys()) if (!keep.has(path) && isGenerated(path, slugs)) add(path, { sha: null });
        if (!entries.length) { data = clean; return data; }
        const t = await call('/git/trees', { base_tree: treeSha, tree: entries });
        const c = await call('/git/commits', { message, tree: t.sha, parents: [head] });
        try { await call(`/git/refs/heads/${BRANCH}`, { sha: c.sha, force: false }, 'PATCH'); } catch (x) { if (x.status === 422 && attempt < 2) continue; throw x; }
        head = c.sha; treeSha = t.sha; dataSha = await gitSha(files.get(DATA)); data = clean;
        for (const x of entries) if (x.sha === null) tree.delete(x.path); else tree.set(x.path, x.sha || await gitSha(x.content));
        for (const p of uploads) fresh.delete(p);
        return data;
      }
    } finally { busy = false; }
  };

  await load();
  return {
    get data() { return data; },
    get version() { return dataSha; },
    get media() { return infos; },
    save, loadTracks,
    /** Prüft das Schreibrecht. Der Versuch hinterlässt nichts Sichtbares. */
    canWrite: () => call('/git/blobs', { content: 'ok', encoding: 'utf-8' }),
    addMedia: (id, info, files, gpx) => { infos[id] = info; if (gpx) tracks.set(id, gpx); for (const [x, blob] of Object.entries(files)) { const p = `medien/${id}${x}`; fresh.set(p, blob); urls.set(p, URL.createObjectURL(blob)); } },
    track: id => tracks.get(id) || null,
    url: (id, small) => { const m = infos[id]; if (!m) return ''; const p = `medien/${id}${small && m.type === 'image' ? '-s' : ''}.${m.ext}`; return urls.get(p) || `../${p}`; },
  };
};
