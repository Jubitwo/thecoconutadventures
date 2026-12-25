/* Verwaltung: Anmelden, Übersicht, Gestaltung, Vorschläge öffnen, Baukasten starten. */
import * as K from './kern.js';
import { openStore, REPO } from './speicher.js';
import { hasKey, forgetKey, lockKey, unlockKey } from './tresor.js';
import { prepareImage, prepareVideo, prepareGpx, newId } from './medien.js';
import { readSuggestion } from './vorschlag.js';
import { openEditor } from './editor.js';

const { e, icon } = K;
const app = document.getElementById('app');
let store, note = '';
const $ = s => app.querySelector(s);
const today = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
const fail = x => { const p = $('.err'); if (!p) return; p.textContent = x.message; p.hidden = false; p.scrollIntoView({ block: 'center' }); };
const ERR = '<p class="err" role="alert" hidden></p>';
const SOON = 'In etwa ein bis zwei Minuten ist es auf der Seite zu sehen.';

const page = (html, back = false) => {
  document.documentElement.classList.remove('in-editor'); document.body.classList.remove('in-editor');
  app.removeAttribute('data-sheet'); app.className = ''; app.id = 'app';
  app.innerHTML = `<header class="top"><a class="brand" href="../">${K.coconut()}<span>Verwaltung</span></a><div class="ad-top">${back ? `<button type="button" class="btn btn-line" data-go="home">${icon('left')}Übersicht</button>` : store ? '<button type="button" class="link" data-go="out">Abmelden</button>' : ''}</div></header><main id="inhalt">${html}</main>`;
  $('[data-go=home]')?.addEventListener('click', () => leaveForm() && home());
  $('[data-go=out]')?.addEventListener('click', () => location.reload());
  scrollTo(0, 0);
};
let formDirty = false;
const leaveForm = () => { if (formDirty && !confirm('Deine Änderungen sind noch nicht gespeichert. Trotzdem zurück?')) return false; formDirty = false; return true; };
addEventListener('beforeunload', ev => { if (formDirty) ev.preventDefault(); });
const work = async (btn, label, fn) => {
  const t = btn.innerHTML, err = $('.err');
  btn.disabled = true; btn.textContent = label; if (err) err.hidden = true;
  try { return await fn(); } catch (x) { fail(x); } finally { btn.disabled = false; btn.innerHTML = t; }
};

/* ---------- Anmelden ---------- */
const NEW_TOKEN = 'https://github.com/settings/personal-access-tokens/new?name=Coconut+Adventures&target_name=jubitwo&expires_in=366&contents=write';
const setup = () => {
  page(`<section class="wrap narrow"><h1>Verwaltung einrichten</h1><p class="lead">Einmal pro Gerät: Du gibst der Verwaltung einen Schlüssel, mit dem sie in deinem Namen bei GitHub speichern darf.</p>
<ol class="rich"><li>Öffne <a href="${NEW_TOKEN}" target="_blank" rel="noopener">die Schlüssel-Seite von GitHub</a> und melde dich an.</li><li>Name, Ablaufdatum und das nötige Recht sind schon ausgefüllt. Wähle bei „Repository access“ den Punkt „Only select repositories“ und dann nur <strong>${e(REPO)}</strong>.</li><li>Prüfe: Bei „Permissions“ steht <strong>Contents</strong> auf <strong>Read and write</strong>. Mehr braucht es nicht.</li><li>Tippe auf „Generate token“, kopiere den Schlüssel und füge ihn hier ein.</li></ol>
<form class="form box">${ERR}<label>Schlüssel von GitHub<input name="token" type="password" autocomplete="off" required placeholder="github_pat_…"></label><label>Passwort für dieses Gerät<input name="pw" type="password" autocomplete="new-password" minlength="10" required><small>Mindestens 10 Zeichen. Damit wird der Schlüssel verschlüsselt auf diesem Gerät abgelegt.</small></label><label>Passwort wiederholen<input name="pw2" type="password" autocomplete="new-password" required></label><button class="btn btn-accent">Einrichten</button><p class="small">Gib den Schlüssel niemandem weiter und richte die Verwaltung nur auf eigenen Geräten ein. Bei GitHub kannst du ihn jederzeit löschen, dann ist er sofort ungültig.</p></form></section>`);
  const f = $('form');
  f.addEventListener('submit', ev => {
    ev.preventDefault();
    const token = f.elements.token.value.trim(), pw = f.elements.pw.value;
    if (!/^[\w-]{20,}$/.test(token)) return fail(new Error('Der Schlüssel sieht nicht vollständig aus. Kopiere ihn bitte noch einmal.'));
    if (pw.length < 10) return fail(new Error('Das Passwort braucht mindestens 10 Zeichen.'));
    if (pw !== f.elements.pw2.value) return fail(new Error('Die beiden Passwörter sind verschieden.'));
    work(f.querySelector('button'), 'Wird geprüft…', async () => { const s = await openStore(token); await s.canWrite(); await lockKey(token, pw); store = s; home(); });
  });
};
const login = () => {
  page(`<section class="wrap narrow"><h1>Anmelden</h1><form class="form box">${ERR}<label>Passwort<input name="pw" type="password" autocomplete="current-password" required></label><button class="btn btn-accent">Anmelden</button></form><p class="small">Passwort vergessen oder Schlüssel abgelaufen? <button type="button" class="link" id="neu">Neu einrichten</button>. Deine Inhalte bleiben erhalten.</p></section>`);
  const f = $('form');
  f.addEventListener('submit', ev => { ev.preventDefault(); work(f.querySelector('button'), 'Wird geöffnet…', async () => { store = await openStore(await unlockKey(f.elements.pw.value)); home(); }); });
  $('#neu').addEventListener('click', () => { if (confirm('Den gespeicherten Schlüssel von diesem Gerät entfernen und neu einrichten?')) { forgetKey(); setup(); } });
  f.elements.pw.focus();
};

/* ---------- Übersicht ---------- */
const home = () => {
  const d = store.data, s = d.settings, gaps = K.gaps(s);
  const thumb = p => `<span class="thumb">${p.cover ? `<img src="${e(store.url(p.cover, true))}" alt="">` : K.scenery(p.id, K.activity(s, p.activity)?.icon)}</span>`;
  const posts = [...d.posts].reverse().sort((a, b) => !!a.published - !!b.published || b.published.localeCompare(a.published));
  const done = note; note = '';
  page(`<div class="wrap head"><h1>Verwaltung</h1></div><div class="wrap">${ERR}${done ? `<p class="ok" role="status">${e(done)}</p>` : ''}
${s.public ? '' : `<div class="note note-warn">${icon('note')}<div><strong class="note-t">Die Seite ist noch im Aufbau</strong><p>${gaps.length ? `Im Impressum fehlen: ${gaps.join(', ')}.` : 'Besucher sehen nur „Hier entsteht etwas“. Öffnen kannst du sie unter Gestaltung.'}</p></div></div>`}
<div class="tiles"><button type="button" class="tile" data-new="tour">${icon('plus')}<strong>Neue Tour</strong><span>Mit Tourdaten, GPX und Bildern</span></button><button type="button" class="tile" data-new="beitrag">${icon('text')}<strong>Neuer Beitrag</strong><span>Bericht, Tipp oder Ankündigung</span></button><label class="tile">${icon('mail')}<strong>Vorschlag öffnen</strong><span>Datei aus einer E-Mail auswählen</span><input type="file" class="sr" id="vorschlag"></label><button type="button" class="tile" data-page="start">${icon('gallery')}<strong>Startseite umbauen</strong><span>Bausteine ziehen und ändern</span></button><button type="button" class="tile" data-profile>${icon('user')}<strong>Steckbrief</strong><span>Dein Bild und wie du unterwegs bist</span></button><button type="button" class="tile" data-design>${icon('sun')}<strong>Gestaltung</strong><span>Infobanner, Farben, Logo, Aktivitäten, Impressum</span></button></div>
<h2>Touren und Beiträge</h2>${posts.length ? `<ul class="rows">${posts.map(p => `<li>${thumb(p)}<div class="rows-b"><strong>${e(p.title)}</strong><span>${p.kind === 'tour' ? 'Tour' : 'Beitrag'}${p.guest_name ? ` von ${e(p.guest_name)}` : ''}, ${p.published ? `<b class="st st-published">Veröffentlicht</b> am ${K.deDate(p.published)}` : '<b class="st">Entwurf</b>'}</span></div><div class="rows-a">${p.published && s.public ? `<a href="../${p.kind}/${p.slug}/" target="_blank">Ansehen</a>` : ''}<button type="button" class="btn btn-line" data-post="${e(p.id)}">Bearbeiten</button></div></li>`).join('')}</ul>` : '<p class="empty">Noch nichts da. Leg mit „Neue Tour“ los.</p>'}
<h2>Seiten im Menü</h2><p class="small">Die Reihenfolge hier ist die Reihenfolge im Menü.</p><ul class="rows">${d.pages.map((p, i) => `<li><div class="rows-b"><strong>${e(p.title)}</strong><span>${p.slug === 'start' ? 'Startseite' : p.visible ? (p.nav ? 'Im Menü' : 'Sichtbar, nicht im Menü') : 'Ausgeblendet'}</span></div><div class="rows-a">${p.slug === 'start' ? '' : `<button type="button" class="ico" data-up="${i}" aria-label="${e(p.title)} nach oben"${d.pages[i - 1]?.slug === 'start' || !i ? ' disabled' : ''}>${icon('arrup')}</button><button type="button" class="ico" data-down="${i}" aria-label="${e(p.title)} nach unten"${i === d.pages.length - 1 ? ' disabled' : ''}>${icon('arrdown')}</button><button type="button" class="link danger" data-del="${i}">Löschen</button>`}<button type="button" class="btn btn-line" data-page="${e(p.slug)}">Bearbeiten</button></div></li>`).join('')}</ul><p><button type="button" class="btn btn-line" data-page="">${icon('plus')}Neue Seite</button></p></div>`);
  app.querySelectorAll('[data-new]').forEach(b => b.addEventListener('click', () => editPost(null, b.dataset.new)));
  app.querySelectorAll('[data-post]').forEach(b => b.addEventListener('click', () => editPost(store.data.posts.find(p => p.id === b.dataset.post))));
  app.querySelectorAll('[data-page]').forEach(b => b.addEventListener('click', () => editPage(store.data.pages.find(p => p.slug === b.dataset.page))));
  $('[data-profile]').addEventListener('click', editProfile);
  $('[data-design]').addEventListener('click', design);
  const shift = (b, from, to) => work(b, '…', async () => { await store.save('Menü sortiert', d2 => { d2.pages.splice(to, 0, d2.pages.splice(from, 1)[0]); }); home(); });
  app.querySelectorAll('[data-up]').forEach(b => b.addEventListener('click', () => shift(b, +b.dataset.up, b.dataset.up - 1)));
  app.querySelectorAll('[data-down]').forEach(b => b.addEventListener('click', () => shift(b, +b.dataset.down, +b.dataset.down + 1)));
  app.querySelectorAll('[data-del]').forEach(b => b.addEventListener('click', () => { const p = store.data.pages[b.dataset.del]; if (confirm(`Seite „${p.title}“ wirklich löschen?`)) work(b, 'Löscht…', async () => { await store.save(`Seite gelöscht: ${p.title}`, d2 => { d2.pages.splice(b.dataset.del, 1); }); note = `Seite gelöscht. ${SOON}`; home(); }); }));
  $('#vorschlag').addEventListener('change', async ev => {
    const file = ev.target.files[0], span = ev.target.previousElementSibling;
    if (!file) return;
    span.textContent = 'Wird geprüft…'; $('.err').hidden = true;
    try {
      const r = await readSuggestion(file, store.data.settings);
      for (const m of r.media) store.addMedia(m.id, m.info, m.files, m.gpx);
      await editPost(null, 'tour', r);
      if (r.skipped) alert(`${r.skipped} ${r.skipped === 1 ? 'Bild war' : 'Bilder waren'} nicht lesbar und ${r.skipped === 1 ? 'fehlt' : 'fehlen'} im Vorschlag.`);
    } catch (x) { fail(x); span.textContent = 'Datei aus einer E-Mail auswählen'; ev.target.value = ''; }
  });
};

/* ---------- Baukasten ---------- */
const hash = o => { let x = 5381; for (const c of JSON.stringify(o)) x = (x * 33 ^ c.charCodeAt(0)) >>> 0; return x.toString(36); };
const pictures = Object.fromEntries(['left', 'x', 'plus', 'image', 'video', 'track', 'grip', 'arrup', 'arrdown', 'copy', 'trash', 'pin', ...Object.values(K.BLOCKS).map(b => b.icon), ...Object.keys(K.ACT_ICONS)].map(k => [k, icon(k)]));
const start = async (S, save, remove) => {
  const s = store.data.settings, ctx = S.context;
  const files = new Proxy({}, { get: (t, id) => { if (t[id]) return t[id]; const m = typeof id === 'string' && Object.hasOwn(store.media, id) ? store.media[id] : null; return m ? { id, ...m, url: store.url(id), thumb: store.url(id, true) } : undefined; } });
  await store.loadTracks(S.blocks.filter(b => b.type === 'gpx' && b.data.media).map(b => b.data.media));
  const check = blocks => K.cleanBlocks(blocks, ctx, s, store.media);
  const backend = {
    check,
    render: (b, meta) => {
      const d = { ...store.data, media: store.media }, c = { d, up: '../', src: (id, small) => store.url(id, small), gpx: id => store.track(id), edit: true };
      if (S.type === 'post') c.post = K.cleanPost(meta, ctx, s, store.media);
      if (S.type === 'profile') c.person = K.cleanProfile(meta, s, store.media);
      const [x] = check([b]);
      return x ? K.renderBlock(x, c) : '';
    },
    upload: async (kind, file) => { const r = await { image: prepareImage, video: prepareVideo, gpx: prepareGpx }[kind](file), id = newId(); store.addMedia(id, r.info, r.files, r.gpx); return { id, ...r.info, url: store.url(id), thumb: store.url(id, true) }; },
    save, remove, close: home,
  };
  document.documentElement.classList.add('in-editor'); document.body.classList.add('in-editor');
  openEditor(app, { ...S, files, activities: s.activities, catalog: Object.fromEntries(Object.entries(K.BLOCKS).filter(([, b]) => b.in.includes(ctx)).map(([k, b]) => [k, { ...b, icon: icon(b.icon) }])), widths: K.WIDTHS, bgs: K.BGS, difficulty: K.DIFFICULTY, dogs: K.DOG, scales: K.SCALES, seasons: K.SEASONS, traits: K.TRAITS, palettes: K.PALETTES, icons: pictures, undo: icon('undo'), redo: icon('redo'), monitor: icon('monitor'), tablet: icon('tablet'), phone: icon('phone') }, backend);
};
const free = (want, list, own) => { const b = K.slugify(want), used = new Set(list.filter(x => x.id !== own).map(x => x.slug)); let r = b; for (let i = 2; used.has(r); i++) r = `${b}-${i}`; return r; };

const editPost = (p, kind = p?.kind, from = null) => {
  let id = p?.id;
  const noun = kind === 'tour' ? 'Tour' : 'Beitrag', view = x => (x?.published && store.data.settings.public ? `../${kind}/${x.slug}/` : '');
  const meta = from?.meta || (p ? { ...K.cleanPost(p, kind, store.data.settings, store.media) } : K.cleanPost({}, kind, store.data.settings, store.media));
  const blocks = structuredClone(from?.blocks || p?.blocks || (kind === 'tour' ? [K.makeBlock('facts'), K.makeBlock('text'), K.makeBlock('gpx'), K.makeBlock('gallery')] : [K.makeBlock('text')]));
  const save = async (action, state) => {
    const use = id || K.uid(), word = { publish: 'veröffentlicht', unpublish: 'zurückgezogen', save: 'gespeichert' }[action];
    const d = await store.save(`${noun} ${word}: ${state.meta.title.trim()}`, d2 => {
      const old = d2.posts.find(x => x.id === use), published = action === 'publish' ? old?.published || today() : action === 'unpublish' ? '' : old?.published || '';
      const next = { ...state.meta, blocks: state.blocks, id: use, kind, published, updated: today(), slug: old?.published ? old.slug : free(state.meta.title, d2.posts, use) };
      if (old) d2.posts[d2.posts.indexOf(old)] = next; else d2.posts.push(next);
    });
    id = use;
    const x = d.posts.find(q => q.id === id);
    return { id, status: x.published ? 'published' : 'draft', url: view(x), version: hash(x) };
  };
  const remove = async () => { await store.save(`${noun} gelöscht: ${store.data.posts.find(x => x.id === id).title}`, d2 => { d2.posts = d2.posts.filter(x => x.id !== id); }); note = `${noun} gelöscht. ${SOON}`; };
  return start({ type: 'post', context: kind, id, meta, blocks, isNew: !!from, status: p?.published ? 'published' : 'draft', url: view(p), version: p && hash(p), heading: `Neue${kind === 'tour' ? '' : 'r'} ${noun}` }, save, remove);
};
const editPage = p => {
  let id = p?.id;
  const isHome = p?.slug === 'start', view = x => (x && store.data.settings.public && x.visible ? (isHome ? '../' : `../${x.slug}/`) : '');
  const save = async (action, state) => {
    const use = id || K.uid(), m = state.meta;
    const d = await store.save(`Seite gespeichert: ${m.title.trim()}`, d2 => {
      const old = d2.pages.find(x => x.id === use), next = { id: use, title: m.title, nav: m.nav, visible: m.visible, blocks: state.blocks, slug: isHome ? 'start' : free(m.slug || m.title, d2.pages, use) };
      if (old) d2.pages[d2.pages.indexOf(old)] = next; else d2.pages.push(next);
    });
    id = use;
    const x = d.pages.find(q => q.id === id);
    return { id, url: view(x), version: hash(x) };
  };
  start({ type: 'page', context: 'page', isHome, id, meta: p ? { title: p.title, slug: p.slug, nav: p.nav, visible: p.visible } : { title: '', slug: '', nav: true, visible: true }, blocks: structuredClone(p?.blocks || []), url: view(p), version: p && hash(p), heading: 'Neue Seite' }, save);
};
const editProfile = () => {
  const p = store.data.profile, { blocks, ...meta } = structuredClone(p), view = () => (store.data.settings.public && store.data.profile.name ? '../steckbrief/' : '');
  const save = async (a, state) => { const d = await store.save('Steckbrief gespeichert', d2 => { d2.profile = { ...state.meta, blocks: state.blocks }; }); return { id: 'ich', url: view(), version: hash(d.profile) }; };
  start({ type: 'profile', context: 'profile', id: 'ich', meta, blocks, url: view(), version: hash(p) }, save);
};

/* ---------- Gestaltung ---------- */
const design = () => {
  const s = structuredClone(store.data.settings), b = s.banner, i = s.imprint;
  const inp = (l, n, v, a = '', small = '') => `<label>${l}<input name="${n}" value="${e(v)}" ${a}>${small ? `<small>${small}</small>` : ''}</label>`;
  const pick = (o, v) => Object.entries(o).map(([k, t]) => `<option value="${k}"${k === v ? ' selected' : ''}>${e(t)}</option>`).join('');
  const act = a => `<li class="act" data-key="${e(a.key)}"><span class="grip" title="Verschieben">${icon('grip')}</span><label>Name<input data-f="name" value="${e(a.name)}" maxlength="40"></label><label>Symbol<select data-f="icon">${pick(K.ACT_ICONS, a.icon)}</select></label><label>Skala<select data-f="scale"><option value="">Keine</option>${pick(Object.fromEntries(Object.entries(K.SCALES).map(([k, x]) => [k, x[0]])), a.scale)}</select></label><button type="button" class="ico" data-remove aria-label="Entfernen">${icon('trash')}</button></li>`;
  let logo = s.logo;
  const mark = () => (logo ? `<img src="${e(store.url(logo, true))}" alt="">` : K.coconut('mark big'));
  page(`<section class="wrap narrow"><h1>Gestaltung</h1><form class="form" novalidate>
<fieldset class="box"><legend>Infobanner</legend><label class="tick"><input type="checkbox" name="b_on"${b.on ? ' checked' : ''}>Banner ganz oben auf jeder Seite zeigen</label>${inp('Text', 'b_text', b.text, 'maxlength="240" placeholder="Zum Beispiel: Gemeinsame Skitour am Samstag"')}<div class="two">${inp('Beschriftung des Links', 'b_label', b.label, 'maxlength="40" placeholder="Mehr dazu"')}${inp('Link-Ziel', 'b_url', b.url, 'placeholder="/touren oder https://…"')}<label>Farbe<select name="b_color">${pick({ sign: 'Wegweiser', accent: 'Hauptfarbe', dark: 'Nacht', warn: 'Warnung' }, b.color)}</select></label>${inp('Anzeigen bis (freiwillig)', 'b_until', b.until, 'type="date"')}</div></fieldset>
<fieldset class="box"><legend>Name und Logo</legend>${inp('Name der Seite', 'site_name', s.site_name, 'maxlength="60"')}${inp('Kurzbeschreibung', 'tagline', s.tagline, 'maxlength="160"', 'Steht in Suchmaschinen und beim Teilen.')}<div class="logo"><span class="mark big">${mark()}</span><div><label class="btn btn-line up"><span>Eigenes Logo wählen</span><input type="file" accept="image/jpeg,image/png,image/webp" class="sr" id="logo"></label> <button type="button" class="link" id="nologo">Kokosnuss verwenden</button></div></div></fieldset>
<fieldset class="box"><legend>Farben</legend><div class="pals">${Object.entries(K.PALETTES).map(([n, [x, y]]) => `<button type="button" class="pal" data-pal="${x},${y}"><i style="background:${x}"></i><i style="background:${y}"></i>${e(n)}</button>`).join('')}</div><div class="two">${inp('Hauptfarbe', 'accent', s.colors.accent.toLowerCase(), 'type="color"')}${inp('Wegweiserfarbe', 'sign', s.colors.sign.toLowerCase(), 'type="color"')}</div><p class="small">Schriftfarben passen sich automatisch an, damit alles lesbar bleibt, auch im dunklen Modus.</p></fieldset>
<fieldset class="box"><legend>Aktivitäten</legend><ul class="acts">${s.activities.map(act).join('')}</ul><button type="button" class="btn btn-line" id="plus">${icon('plus')}Aktivität hinzufügen</button></fieldset>
<fieldset class="box"><legend>Tourvorschläge</legend>${inp('E-Mail-Adresse für Vorschläge', 'tour_mail', s.tour_mail, 'type="email"', 'Diese Adresse ist im Formular für alle sichtbar. Leer lassen schaltet das Formular ab.')}</fieldset>
<fieldset class="box"><legend>Impressum</legend><p class="small">Alle Angaben hier sind öffentlich. Vermutlich verlangt das Gesetz (§ 5 DDG, § 18 MStV) eine vollständige Anschrift, unter der dich Post erreicht. Ohne Straße gehst du ein Risiko ein. Das ist keine Rechtsberatung.</p>${inp('Vor- und Nachname', 'i_name', i.name)}<div class="two">${inp('Straße und Hausnummer (freiwillig)', 'i_street', i.street)}${inp('PLZ und Ort', 'i_city', i.city)}${inp('E-Mail-Adresse', 'i_email', i.email, 'type="email"')}${inp('Telefon (freiwillig)', 'i_phone', i.phone, 'type="tel"')}</div></fieldset>
<fieldset class="box"><legend>Fußzeile</legend><label>Text in der Fußzeile<textarea name="footer" rows="3" maxlength="400">${e(s.footer)}</textarea></label></fieldset>
<fieldset class="box"><legend>Zugang für Besucher</legend><label class="tick"><input type="checkbox" name="public"${s.public ? ' checked' : ''}><span>Seite ist öffentlich<small>Ohne Haken sehen Besucher nur „Hier entsteht etwas“.</small></span></label></fieldset>
${ERR}<div class="savebar"><button class="btn btn-accent">Speichern</button></div></form></section>`, true);
  const f = $('form'), el = f.elements, acts = $('.acts'), touch = () => { formDirty = true; };
  f.addEventListener('input', touch);
  window.Sortable?.create(acts, { handle: '.grip', animation: 150, onEnd: touch });
  $('#plus').addEventListener('click', () => { acts.insertAdjacentHTML('beforeend', act({ key: '', name: '', icon: 'peak', scale: '' })); acts.lastElementChild.querySelector('input').focus(); touch(); });
  acts.addEventListener('click', ev => {
    const li = ev.target.closest('[data-remove]')?.closest('li');
    if (!li) return;
    const n = store.data.posts.filter(p => li.dataset.key && p.activity === li.dataset.key).length;
    if (n && !confirm(`${n} ${n === 1 ? 'Tour nutzt' : 'Touren nutzen'} diese Aktivität und ${n === 1 ? 'verliert' : 'verlieren'} dann die Zuordnung. Trotzdem entfernen?`)) return;
    li.remove(); touch();
  });
  app.querySelectorAll('[data-pal]').forEach(p => p.addEventListener('click', () => { const [x, y] = p.dataset.pal.split(','); el.accent.value = x.toLowerCase(); el.sign.value = y.toLowerCase(); touch(); }));
  $('#logo').addEventListener('change', async ev => { const file = ev.target.files[0]; if (!file) return; try { const r = await prepareImage(file, 1000); logo = newId(); store.addMedia(logo, r.info, r.files); $('.logo .mark').innerHTML = mark(); touch(); } catch (x) { fail(x); } ev.target.value = ''; });
  $('#nologo').addEventListener('click', () => { logo = ''; $('.logo .mark').innerHTML = mark(); touch(); });
  f.addEventListener('submit', ev => {
    ev.preventDefault();
    const v = k => el[k].value.trim(), next = { site_name: v('site_name'), tagline: v('tagline'), footer: v('footer'), logo, colors: { accent: v('accent'), sign: v('sign') }, banner: { on: el.b_on.checked, text: v('b_text'), label: v('b_label'), url: v('b_url'), color: v('b_color'), until: v('b_until') }, imprint: { name: v('i_name'), street: v('i_street'), city: v('i_city'), email: v('i_email'), phone: v('i_phone') }, tour_mail: v('tour_mail'), public: el.public.checked, activities: [...acts.children].map(li => ({ key: li.dataset.key, ...Object.fromEntries([...li.querySelectorAll('[data-f]')].map(x => [x.dataset.f, x.value])) })) };
    for (const [k, t] of [['tour_mail', 'für Vorschläge'], ['i_email', 'im Impressum']]) if (v(k) && !K.emailOk(v(k))) return fail(new Error(`Die E-Mail-Adresse ${t} ist nicht vollständig.`));
    if (next.banner.url && !K.safeUrl(next.banner.url)) return fail(new Error('Das Link-Ziel im Banner muss mit / oder https:// beginnen.'));
    const gaps = K.gaps(next);
    if (next.public && gaps.length) return fail(new Error(`Damit die Seite öffentlich sein kann, fehlen im Impressum: ${gaps.join(', ')}.`));
    work(f.querySelector('.savebar button'), 'Speichert…', async () => { await store.save('Gestaltung gespeichert', d => { d.settings = { ...d.settings, ...next }; }); formDirty = false; note = `Gespeichert. ${SOON}`; home(); });
  });
};

if (!window.crypto?.subtle) page('<section class="wrap narrow"><h1>Verwaltung</h1><p>Die Verwaltung braucht eine sichere Verbindung. Öffne die Seite mit https://.</p></section>');
else if (hasKey()) login(); else setup();
