/* Der Baukasten: Bausteine ziehen, ablegen, ändern, speichern. */
(() => {
  'use strict';
  const S = JSON.parse(document.getElementById('state').textContent);
  const root = document.getElementById('editor');
  const isPost = S.type === 'post';
  const isTour = S.context === 'tour';
  const wide = window.matchMedia('(min-width: 1080px)');

  /* ---------- Helfer ---------- */
  const h = (tag, props = {}, ...kids) => {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(props || {})) {
      if (v === undefined || v === null || v === false) continue;
      if (k === 'class') n.className = v;
      else if (k === 'html') n.innerHTML = v; // nur für eigene Symbole und vom Server gereinigte Texte
      else if (k.startsWith('on')) n.addEventListener(k.slice(2), v);
      else if (k in n && !['list', 'form', 'for', 'type'].includes(k)) n[k] = v;
      else n.setAttribute(k, v === true ? '' : v);
    }
    n.append(...kids.flat().filter(x => x !== null && x !== undefined && x !== false));
    return n;
  };
  const svg = name => h('span', { class: 'svg', html: S.icons[name] });
  const uid = () => Math.random().toString(36).slice(2, 12).padEnd(10, '0');
  const copy = o => JSON.parse(JSON.stringify(o));
  const api = async (path, body) => {
    let r;
    try {
      r = await fetch(`${S.base}/api/${path}`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': S.csrf }, body: JSON.stringify(body) });
    } catch { throw Object.assign(new Error('Keine Verbindung zum Server. Deine Eingaben sind auf diesem Gerät gesichert.'), { status: 0 }); }
    const j = await r.json().catch(() => ({ error: 'Der Server hat unverständlich geantwortet. Deine Eingaben sind auf diesem Gerät gesichert.' }));
    if (!r.ok) throw Object.assign(new Error(j.error || 'Das hat nicht geklappt.'), { status: r.status, data: j });
    return j;
  };

  /* ---------- Zustand, Rückgängig, Sicherung auf dem Gerät ---------- */
  let selected = null;
  let dirty = false;
  let past = [], future = [], snap = JSON.stringify({ meta: S.meta, blocks: S.blocks }), snapTimer;
  const draftKey = () => `coconut:${S.base}:${S.uid}:${S.type}:${S.id || 'neu-' + S.context}`;
  const storeDraft = () => { try { localStorage.setItem(draftKey(), JSON.stringify({ meta: S.meta, blocks: S.blocks, files: S.files, version: S.version, at: Date.now() })); } catch { /* Speicher voll oder gesperrt */ } };
  const dropDraft = () => { try { localStorage.removeItem(draftKey()); } catch { /* gesperrt */ } };
  const commit = () => {
    clearTimeout(snapTimer);
    const now = JSON.stringify({ meta: S.meta, blocks: S.blocks });
    if (now === snap) return;
    past.push(snap); if (past.length > 80) past.shift();
    future = []; snap = now;
    storeDraft(); bar();
  };
  /** Nach jeder Änderung aufrufen. later: beim Tippen erst nach kurzer Pause als Schritt merken. */
  const changed = later => {
    dirty = true;
    clearTimeout(snapTimer);
    if (later) snapTimer = setTimeout(commit, 600); else commit();
    draw(); bar();
  };
  const travel = (from, to) => {
    commit();
    if (!from.length) return;
    to.push(snap); snap = from.pop();
    const s = JSON.parse(snap);
    S.meta = s.meta; S.blocks = s.blocks;
    if (!S.blocks.some(b => b.id === selected)) selected = null;
    dirty = true; storeDraft(); draw(); panel(); bar();
  };

  /* ---------- Gerüst ---------- */
  const canvasBlocks = h('div', { class: 'blocks' });
  const head = h('div', { class: 'ed-head' });
  const sheet = h('div', { class: 'ed-sheet' }, head, canvasBlocks);
  const stage = h('main', { class: 'ed-stage', id: 'inhalt' }, sheet);
  const palette = h('aside', { class: 'ed-pal', 'aria-label': 'Bausteine' });
  const side = h('aside', { class: 'ed-side', 'aria-label': 'Einstellungen' });
  const top = h('header', { class: 'ed-top' });
  const dock = h('div', { class: 'ed-dock' });
  const toast = h('div', { class: 'ed-toast', role: 'status' });
  const say = (text, bad, actions = []) => {
    toast.className = `ed-toast on${bad ? ' bad' : ''}`;
    toast.replaceChildren(h('p', {}, text), ...actions.map(([t, fn]) => h('button', { type: 'button', class: 'btn', onclick: () => { toast.className = 'ed-toast'; fn(); } }, t)), h('button', { type: 'button', class: 'ico', 'aria-label': 'Schließen', onclick: () => { toast.className = 'ed-toast'; } }, svg('x')));
    clearTimeout(say.t);
    if (!bad && !actions.length) say.t = setTimeout(() => { toast.className = 'ed-toast'; }, 4500);
  };
  root.replaceChildren(top, h('div', { class: 'ed-main' }, palette, stage, side), dock, toast);

  const openSheet = which => { root.dataset.sheet = which || ''; };
  const back = S.back || (S.guest ? `${S.base}/` : `${S.base}/konto`);

  let saving = false;
  let device = 'full';
  const bar = () => {
    const pub = S.status === 'published';
    const b = (t, cls, fn, dis) => h('button', { type: 'button', class: `btn ${cls}`, onclick: fn, disabled: saving || dis }, t);
    const buttons = S.guest ? [b('Vorschlag absenden', 'btn-accent', () => save('save'))]
      : !isPost ? [b(saving ? 'Speichert…' : 'Speichern', 'btn-accent', () => save('save'), !dirty)]
        : pub ? [b(saving ? 'Speichert…' : 'Änderungen speichern', 'btn-accent', () => save('save'), !dirty)]
          : [b('Entwurf speichern', 'btn-line', () => save('save'), !dirty && S.id), b('Veröffentlichen', 'btn-accent', () => save('publish'))];
    if (S.pending && !pub) buttons[0].textContent = 'Speichern';
    const state = S.guest ? 'Wird vor der Veröffentlichung geprüft' : dirty ? 'Ungespeicherte Änderungen' : S.id ? (isPost ? { draft: 'Entwurf', pending: 'Vorschlag', published: 'Veröffentlicht', rejected: 'Abgelehnt', trash: 'Papierkorb' }[S.status] : 'Gespeichert') : 'Noch nicht gespeichert';
    top.replaceChildren(
      h('a', { class: 'ico', href: back, 'aria-label': 'Zurück' }, svg('left')),
      h('div', { class: 'ed-name' }, h('h1', {}, S.meta.title || S.meta.name || S.heading || 'Ohne Titel'), h('small', {}, state)),
      h('div', { class: 'ed-tools' },
        h('button', { type: 'button', class: 'ico', title: 'Rückgängig', 'aria-label': 'Rückgängig', disabled: !past.length && !later(), onclick: () => travel(past, future), html: S.undo }),
        h('button', { type: 'button', class: 'ico', title: 'Wiederholen', 'aria-label': 'Wiederholen', disabled: !future.length, onclick: () => travel(future, past), html: S.redo }),
        h('div', { class: 'ed-dev', role: 'group', 'aria-label': 'Vorschau' }, [['full', 'Computer', S.monitor], ['tablet', 'Tablet', S.tablet], ['phone', 'Handy', S.phone]].map(([k, t, i]) => h('button', { type: 'button', class: 'ico', title: t, 'aria-label': `Vorschau ${t}`, 'aria-pressed': String(device === k), html: i, onclick: () => { device = k; sheet.dataset.device = k; bar(); } })))),
      h('div', { class: 'ed-save' }, S.url && S.id ? h('a', { class: 'ed-view', href: S.url, target: '_blank' }, 'Ansehen') : null, ...buttons));
  };
  const later = () => JSON.stringify({ meta: S.meta, blocks: S.blocks }) !== snap;

  dock.append(
    h('button', { type: 'button', class: 'btn btn-accent', onclick: () => openSheet('pal') }, svg('plus'), 'Baustein'),
    h('button', { type: 'button', class: 'btn btn-line', onclick: () => { select(null); openSheet('side'); } }, 'Angaben'));

  /* ---------- Leiste mit Bausteinen ---------- */
  const palGrid = h('div', { class: 'ed-types' }, Object.entries(S.catalog).map(([k, c]) =>
    h('button', { type: 'button', 'data-type': k, onclick: () => add(k) }, h('span', { class: 'svg', html: c.icon }), c.name)));
  palette.append(h('div', { class: 'ed-ph' }, h('h2', {}, 'Bausteine'), h('button', { type: 'button', class: 'ico ed-close', 'aria-label': 'Schließen', onclick: () => openSheet('') }, svg('x'))), h('p', { class: 'small' }, 'Auf die Seite ziehen oder antippen'), palGrid);

  const fresh = type => {
    const data = {};
    for (const [k, f] of Object.entries(S.catalog[type].fields)) data[k] = copy(f.default);
    return { id: uid(), type, w: 12, bg: 'none', align: 'left', data };
  };
  const add = (type, index) => {
    if (S.blocks.length >= 80) return say('Mehr als 80 Bausteine passen nicht auf eine Seite.', true);
    const b = fresh(type);
    if (index === undefined) { const i = S.blocks.findIndex(x => x.id === selected); index = i < 0 ? S.blocks.length : i + 1; }
    S.blocks.splice(index, 0, b);
    selected = b.id;
    changed(); panel();
    openSheet(wide.matches ? '' : 'side');
    els.get(b.id)?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  };

  /* ---------- Arbeitsfläche ---------- */
  const els = new Map();
  const html = new Map();
  const waiting = new Set();
  const keyOf = b => JSON.stringify(b) + (['facts', 'traits'].includes(b.type) ? JSON.stringify(S.meta) : '');
  const move = (b, by) => {
    const i = S.blocks.indexOf(b), j = i + by;
    if (j < 0 || j >= S.blocks.length) return;
    S.blocks.splice(i, 1); S.blocks.splice(j, 0, b);
    changed();
    els.get(b.id).scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  };
  const shell = id => {
    const get = () => S.blocks.find(b => b.id === id);
    const tool = (icon, label, fn) => h('button', { type: 'button', class: 'ico', title: label, 'aria-label': label, onclick: e => { e.stopPropagation(); fn(get()); } }, svg(icon));
    const el = h('div', { 'data-id': id, tabIndex: 0 },
      h('div', { class: 'eb-bar' }, h('span', { class: 'eb-grip', title: 'Ziehen zum Verschieben' }, svg('grip'), h('b')),
        tool('arrup', 'Nach oben', b => move(b, -1)), tool('arrdown', 'Nach unten', b => move(b, 1)),
        tool('copy', 'Verdoppeln', b => { const c = copy(b); c.id = uid(); S.blocks.splice(S.blocks.indexOf(b) + 1, 0, c); selected = c.id; changed(); panel(); }),
        tool('trash', 'Entfernen', b => { S.blocks.splice(S.blocks.indexOf(b), 1); if (selected === id) selected = null; changed(); panel(); say(`${S.catalog[b.type].name} entfernt.`, false, [['Rückgängig', () => travel(past, future)]]); say.t = setTimeout(() => { toast.className = 'ed-toast'; }, 6000); })),
      h('div', { class: 'eb-in' }));
    el.addEventListener('click', e => {
      if (e.target.closest('a')) e.preventDefault();
      if (e.target.closest('summary,video,.gpx-load')) return;
      e.stopPropagation();
      select(id);
      if (!wide.matches) openSheet('side');
    });
    el.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target === el) { select(id); side.querySelector('input,select,textarea,[contenteditable],button')?.focus(); } });
    return el;
  };
  const draw = () => {
    const need = [];
    for (const b of S.blocks) {
      if (!els.has(b.id)) els.set(b.id, shell(b.id));
      const el = els.get(b.id), key = keyOf(b), inner = el.lastElementChild;
      const cls = `b eb w${b.w}${selected === b.id ? ' on' : ''}`;
      if (el.className !== cls) el.className = cls;
      el.querySelector('.eb-grip b').textContent = S.catalog[b.type].name;
      const ic = `eb-in b b-${b.type} bg-${b.bg} al-${b.align}`;
      if (inner.className !== ic) inner.className = ic;
      if (html.has(key)) { if (inner.dataset.key !== key) { inner.innerHTML = html.get(key); inner.dataset.key = key; } } else if (!waiting.has(key)) need.push([key, b]);
    }
    const want = S.blocks.map(b => els.get(b.id));
    if (want.length !== canvasBlocks.children.length || want.some((n, i) => canvasBlocks.children[i] !== n)) canvasBlocks.replaceChildren(...want);
    sheet.classList.toggle('is-empty', !want.length);
    drawHead();
    if (need.length) { clearTimeout(draw.t); draw.t = setTimeout(fetchHtml, 160); }
  };
  const fetchHtml = async () => {
    const need = S.blocks.map(b => [keyOf(b), copy(b)]).filter(([k]) => !html.has(k) && !waiting.has(k));
    if (!need.length) return;
    need.forEach(([k]) => waiting.add(k));
    try {
      const r = await api('render', { type: S.type, id: S.id, kind: S.context, meta: S.meta, blocks: need.map(n => n[1]) });
      need.forEach(([k, b]) => html.set(k, r.html[b.id] ?? ''));
      if (html.size > 600) html.clear();
    } catch (x) { say(x.message, true); } finally { need.forEach(([k]) => waiting.delete(k)); }
    if (need.every(([k]) => html.has(k))) draw();
  };
  const thumb = id => S.files[id]?.thumb || '';
  const drawHead = () => {
    const key = JSON.stringify([S.meta.title, S.meta.name, S.meta.cover, S.meta.avatar, S.meta.tagline, S.meta.summary, S.meta.region, S.blocks[0]?.type]);
    if (head.dataset.key === key) return;
    head.dataset.key = key;
    const pick = () => { select(null); if (!wide.matches) openSheet('side'); };
    if (S.type === 'page') head.replaceChildren(...(S.blocks[0]?.type === 'hero' || S.isHome ? [] : [h('h1', {}, S.meta.title || 'Titel der Seite')]));
    else if (S.type === 'profile') head.replaceChildren(h('div', { class: 'ed-prof', onclick: pick }, h('span', { class: 'ava lg' }, S.meta.avatar ? h('img', { src: thumb(S.meta.avatar), alt: '' }) : h('b', {}, (S.meta.name || '?').slice(0, 1).toUpperCase())), h('div', {}, h('h1', {}, S.meta.name || 'Dein Name'), h('p', {}, S.meta.tagline || 'Ein Satz über dich'))));
    else head.replaceChildren(h('div', { onclick: pick }, S.meta.cover ? h('img', { class: 'ed-cover', src: S.files[S.meta.cover]?.url || '', alt: '' }) : h('p', { class: 'ph' }, svg('image'), 'Titelbild wählen (ohne Bild zeichnet die Seite eine Landschaft)'), h('h1', {}, S.meta.title || 'Titel'), S.meta.region ? h('p', { class: 'where' }, S.meta.region) : null, S.meta.summary ? h('p', { class: 'lead' }, S.meta.summary) : null));
  };
  const select = id => { if (selected === id && side.childElementCount) return; commit(); selected = id; draw(); panel(); };
  stage.addEventListener('click', e => { if (e.target === stage || e.target === sheet || e.target === canvasBlocks) select(null); });

  if (window.Sortable) {
    const common = { animation: 160, forceFallback: true, fallbackOnBody: true, fallbackTolerance: 5, scroll: true, scrollSensitivity: 90, scrollSpeed: 14, bubbleScroll: true };
    window.Sortable.create(canvasBlocks, { ...common, group: { name: 'b', put: true }, handle: '.eb-grip', draggable: '.eb,[data-type]', ghostClass: 'eb-ghost', dragClass: 'eb-drag', swapThreshold: .6,
      onStart: () => root.classList.add('dragging'),
      onEnd: () => {
        root.classList.remove('dragging');
        const order = [...canvasBlocks.children].map(n => n.dataset.id);
        S.blocks.sort((a, b) => order.indexOf(a.id) - order.indexOf(b.id));
        changed();
      },
      onAdd: e => { const at = [...canvasBlocks.children].indexOf(e.item); const t = e.item.dataset.type; e.item.remove(); add(t, at); } });
    window.Sortable.create(palGrid, { ...common, group: { name: 'b', pull: 'clone', put: false }, sort: false, delay: 140, delayOnTouchOnly: true, onStart: () => root.classList.add('dragging'), onEnd: () => root.classList.remove('dragging') });
  }

  /* ---------- Hochladen ---------- */
  const shrink = async file => {
    if ((file.type === 'image/png' || file.type === 'image/webp') && file.size < 4e6) return file;
    try {
      const img = await createImageBitmap(file, { imageOrientation: 'from-image' });
      const f = Math.min(1, 2400 / Math.max(img.width, img.height));
      const c = h('canvas', { width: Math.round(img.width * f), height: Math.round(img.height * f) });
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
      img.close();
      return await new Promise((ok, no) => c.toBlob(b => b ? ok(b) : no(new Error()), 'image/jpeg', .9));
    } catch { return file; }
  };
  const videoLength = file => new Promise(ok => {
    const v = document.createElement('video'), u = URL.createObjectURL(file);
    const done = d => { URL.revokeObjectURL(u); ok(d); };
    v.preload = 'metadata'; v.onloadedmetadata = () => done(v.duration); v.onerror = () => done(null);
    setTimeout(() => done(null), 6000);
    v.src = u;
  });
  const upload = async (kind, file, progress) => {
    if (kind === 'video') {
      const d = await videoLength(file);
      if (d && d > S.videoMax + .5) throw new Error(`Das Video dauert ${Math.round(d)} Sekunden. Erlaubt sind höchstens ${S.videoMax}. Kürze es zuerst, zum Beispiel in der Fotos-App.`);
    }
    const blob = kind === 'image' ? await shrink(file) : file;
    if (blob.size > S.uploadMax) throw new Error(`Die Datei ist zu groß. Dieser Server nimmt höchstens ${Math.floor(S.uploadMax / 1048576)} MB an.`);
    const fd = new FormData();
    fd.append('kind', kind); fd.append('file', blob, 'datei');
    return new Promise((ok, no) => {
      const x = new XMLHttpRequest();
      x.open('POST', `${S.base}/api/upload`);
      x.setRequestHeader('X-CSRF', S.csrf);
      x.upload.onprogress = e => { if (e.lengthComputable) progress(e.loaded / e.total); };
      x.onerror = () => no(new Error('Die Verbindung ist beim Hochladen abgebrochen. Bitte versuche es noch einmal.'));
      x.onload = () => {
        let j = {};
        try { j = JSON.parse(x.responseText); } catch { /* unten behandelt */ }
        if (x.status !== 200 || !j.id) return no(new Error(j.error || 'Das Hochladen hat nicht geklappt.'));
        S.files[j.id] = j; ok(j);
      };
      x.send(fd);
    });
  };
  let uploads = 0;
  const picker = (kind, label, multiple, done) => {
    const text = h('span', {}, label), inp = h('input', { type: 'file', class: 'sr', accept: { image: 'image/jpeg,image/png,image/webp', video: 'video/mp4,video/quicktime,.mp4,.mov' }[kind], multiple });
    inp.addEventListener('change', async () => {
      const files = [...inp.files];
      inp.disabled = true; uploads++;
      for (const [i, f] of files.entries()) {
        const n = files.length > 1 ? `Bild ${i + 1} von ${files.length}: ` : '';
        text.textContent = `${n}wird vorbereitet`;
        try { done(await upload(kind, f, p => { text.textContent = p < 1 ? `${n}${Math.round(p * 100)} %` : `${n}wird verarbeitet`; })); } catch (x) { say(x.message, true); }
      }
      uploads--; inp.disabled = false; inp.value = ''; text.textContent = label;
    });
    return h('label', { class: 'btn btn-line up' }, svg(kind === 'image' ? 'image' : kind === 'video' ? 'video' : 'track'), text, inp);
  };

  /* ---------- Eingabefelder ---------- */
  const lab = (label, ...x) => h('label', {}, label, ...x);
  const text = (label, val, set, p = {}) => lab(label, h('input', { value: val ?? '', maxLength: 200, ...p, oninput: e => { set(e.target.value); changed(true); } }));
  const area = (label, val, set, p = {}) => lab(label, h('textarea', { rows: 4, ...p, value: val ?? '', oninput: e => { set(e.target.value); changed(true); } }));
  const choose = (label, val, opts, set) => lab(label, h('select', { onchange: e => { set(e.target.value); changed(); } }, opts.map(([k, t]) => h('option', { value: k, selected: String(k) === String(val ?? '') }, t))));
  const check = (label, val, set, small) => h('label', { class: 'tick' }, h('input', { type: 'checkbox', checked: !!val, onchange: e => { set(e.target.checked); changed(); } }), h('span', {}, label, small ? h('small', {}, small) : null));
  const seg = (label, val, opts, set, cls = '') => h('div', { class: 'seg-w' }, h('span', { class: 'lbl' }, label), h('div', { class: `seg ${cls}`, role: 'group', 'aria-label': label }, opts.map(([k, t, extra]) => h('button', { type: 'button', 'aria-pressed': String(String(k) === String(val)), title: t, onclick: () => { set(k); changed(); panel(); } }, extra || t))));
  const single = (label, kind, val, set) => {
    const f = S.files[val];
    const view = !f ? null : kind === 'image' ? h('img', { src: f.thumb, alt: '' }) : kind === 'video' ? h('video', { src: `${f.url}#t=0.1`, muted: true, playsInline: true, preload: 'metadata' }) : h('p', {}, `${f.stats.km.toLocaleString('de-DE')} km${f.stats.up === null ? ', ohne Höhenangaben' : `, ${f.stats.up.toLocaleString('de-DE')} hm bergauf`}`);
    return h('div', { class: 'one' }, h('span', { class: 'lbl' }, label), view, h('div', { class: 'row' }, picker(kind, f ? 'Ersetzen' : 'Datei wählen', false, j => { set(j.id); changed(); panel(); }), f ? h('button', { type: 'button', class: 'link', onclick: () => { set(''); changed(); panel(); } }, 'Entfernen') : null));
  };
  const rich = (label, val, set) => {
    const ed = h('div', { class: 'rich-ed', contentEditable: 'true', role: 'textbox', 'aria-multiline': 'true', 'aria-label': label, html: val || '' });
    const out = () => { set(ed.innerHTML === '<br>' ? '' : ed.innerHTML); changed(true); };
    ed.addEventListener('input', out);
    ed.addEventListener('focus', () => document.execCommand('defaultParagraphSeparator', false, 'p'));
    ed.addEventListener('paste', e => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain')); });
    const url = h('input', { placeholder: 'https://… oder /touren', 'aria-label': 'Link-Ziel' });
    let range = null;
    const cmd = (c, v) => { ed.focus(); document.execCommand(c, false, v); out(); };
    const linkRow = h('div', { class: 'row', hidden: true }, url, h('button', { type: 'button', class: 'btn btn-line', onclick: () => { const s = getSelection(); s.removeAllRanges(); if (range) s.addRange(range); let u = url.value.trim(); if (u && !/^(https?:|mailto:|tel:|\/|#)/i.test(u)) u = `https://${u}`; cmd(u ? 'createLink' : 'unlink', u); linkRow.hidden = true; } }, 'Setzen'));
    const t = (n, title, fn) => h('button', { type: 'button', title, 'aria-label': title, onmousedown: e => e.preventDefault(), onclick: fn }, n);
    return h('div', { class: 'one' }, h('span', { class: 'lbl' }, label), h('div', { class: 'rich-bar' }, t(h('b', {}, 'F'), 'Fett', () => cmd('bold')), t(h('i', {}, 'K'), 'Kursiv', () => cmd('italic')), t('• Liste', 'Aufzählung', () => cmd('insertUnorderedList')), t('1. Liste', 'Nummerierte Liste', () => cmd('insertOrderedList')), t('Link', 'Link setzen', () => { const s = getSelection(); range = s.rangeCount && ed.contains(s.anchorNode) ? s.getRangeAt(0).cloneRange() : null; if (!range || range.collapsed) return say('Markiere zuerst den Text, der zum Link werden soll.', true); linkRow.hidden = false; url.focus(); })), linkRow, ed);
  };
  const images = (label, val, set) => {
    const list = h('ul', { class: 'imgs' }, val.map(im => h('li', {}, h('span', { class: 'grip', title: 'Verschieben' }, svg('grip')), h('img', { src: thumb(im.media), alt: '' }), h('input', { value: im.caption, placeholder: 'Bildunterschrift', 'aria-label': 'Bildunterschrift', maxLength: 200, oninput: e => { im.caption = e.target.value; changed(true); } }), h('button', { type: 'button', class: 'ico', 'aria-label': 'Bild entfernen', onclick: () => { val.splice(val.indexOf(im), 1); changed(); panel(); } }, svg('trash')))));
    window.Sortable?.create(list, { handle: '.grip', animation: 150, onEnd: e => { val.splice(e.newIndex, 0, val.splice(e.oldIndex, 1)[0]); changed(); } });
    return h('div', { class: 'one' }, h('span', { class: 'lbl' }, label), list, picker('image', 'Bilder hinzufügen', true, j => { if (val.length < 40) val.push({ media: j.id, caption: '' }); set(val); changed(); panel.soon(); }));
  };
  const items = (label, val, def, set) => h('div', { class: 'one' }, h('span', { class: 'lbl' }, label), val.map((it, i) => h('div', { class: 'item' }, Object.entries(def).map(([k, [t, l]]) => (t === 'area' ? area : text)(l, it[k], v => { it[k] = v; })), h('div', { class: 'row' }, h('button', { type: 'button', class: 'link', disabled: !i, onclick: () => { val.splice(i - 1, 0, val.splice(i, 1)[0]); changed(); panel(); } }, 'Nach oben'), h('button', { type: 'button', class: 'link danger', onclick: () => { val.splice(i, 1); changed(); panel(); } }, 'Entfernen')))), h('button', { type: 'button', class: 'btn btn-line', onclick: () => { val.push(Object.fromEntries(Object.keys(def).map(k => [k, '']))); set(val); changed(); panel(); } }, svg('plus'), 'Hinzufügen'));
  const accent = (label, val, set) => h('div', { class: 'one' }, h('span', { class: 'lbl' }, label), h('div', { class: 'sw' }, h('button', { type: 'button', class: 'btn btn-line', 'aria-pressed': String(!val), onclick: () => { set(''); changed(); panel(); } }, 'Wie die Seite'), Object.entries(S.palettes).map(([n, [c]]) => h('button', { type: 'button', class: 'dotc', title: n, 'aria-label': n, 'aria-pressed': String(val === c), style: `background:${c}`, onclick: () => { set(c); changed(); panel(); } })), h('input', { type: 'color', 'aria-label': 'Eigene Farbe', value: (val || '#2F45C5').toLowerCase(), onchange: e => { set(e.target.value.toUpperCase()); changed(); panel(); } })));

  const fieldFor = (b, k, f) => {
    const v = b.data[k], set = x => { b.data[k] = x; };
    switch (f.type) {
      case 'text': return text(f.label, v, set);
      case 'url': return text(f.label, v, set, { placeholder: '/touren oder https://…', inputMode: 'url' });
      case 'area': return area(f.label, v, set);
      case 'rich': return rich(f.label, v, set);
      case 'select': return choose(f.label, v, Object.entries(f.options).sort((a, z) => (Number(a[0]) || 0) - (Number(z[0]) || 0)), set);
      case 'activity': return choose(f.label, v, [['', 'Alle'], ...S.activities.map(a => [a.key, a.name])], set);
      case 'check': return check(f.label, v, set);
      case 'lines': return area(f.label, v.join('\n'), x => set(x.split('\n')), { rows: 7 });
      case 'images': return images(f.label, v, set);
      case 'items': return items(f.label, v, f.options, set);
      default: return single(f.label, f.type, v, set);
    }
  };

  /* ---------- Einstellungen rechts ---------- */
  const M = k => v => { S.meta[k] = v; };
  const metaForm = () => {
    const m = S.meta;
    if (S.type === 'page') return [text('Titel der Seite', m.title, M('title'), { maxLength: 80 }), ...(S.isHome ? [h('p', { class: 'small' }, 'Das ist die Startseite. Klick einen Baustein an, um ihn zu ändern, oder zieh neue auf die Seite.')] : [text('Adresse', m.slug, M('slug'), { maxLength: 70, autocapitalize: 'none' }), check('Für Besucher sichtbar', m.visible, M('visible')), check('Im Menü zeigen', m.nav, M('nav'))])];
    if (S.type === 'profile') {
      return [single('Rundes Profilbild oder Logo', 'image', m.avatar, M('avatar')), text('Name', m.name, M('name'), { maxLength: 60 }), text('Ein Satz über dich', m.tagline, M('tagline'), { maxLength: 140 }),
        h('fieldset', {}, h('legend', {}, 'Das mache ich gern'), h('div', { class: 'ticks' }, S.activities.map(a => check(a.name, m.activities.includes(a.key), on => { m.activities = on ? [...m.activities, a.key] : m.activities.filter(x => x !== a.key); })))),
        ...Object.entries(S.traits).map(([k, [l, o]]) => choose(l, m[k], [['', 'Keine Angabe'], ...Object.entries(o)], M(k))), text('Region (freiwillig, keine Adresse)', m.region, M('region'), { maxLength: 80, placeholder: 'Zum Beispiel: Allgäu' }), accent('Deine Farbe', m.accent, M('accent')),
        h('fieldset', {}, h('legend', {}, 'Kontakt'), check('Kontakt-Knopf zeigen', m.contact, v => { m.contact = v; setTimeout(panel); }, 'Angemeldete Mitglieder können dir schreiben.'), m.contact ? check('Auch Gäste dürfen mir schreiben', m.contact_guests, M('contact_guests'), 'Einmal pro E-Mail-Adresse. Deine eigene Adresse sehen sie dabei nicht.') : null)];
    }
    const base = [text('Titel', m.title, M('title'), { maxLength: 120, required: true }), area('Kurzbeschreibung', m.summary, M('summary'), { rows: 3, maxLength: 280 }), single('Titelbild', 'image', m.cover, M('cover'))];
    const color = S.guest ? [] : [accent('Farbe dieser Seite', m.accent, M('accent'))];
    if (!isTour) return [...base, text('Ort (freiwillig)', m.region, M('region'), { maxLength: 80 }), ...color];
    const act = S.activities.find(a => a.key === m.activity), scale = S.scales[act?.scale];
    const n = (l, k, p = {}) => text(l, m[k] ?? '', M(k), { inputMode: 'decimal', maxLength: 8, ...p });
    const min = Number(m.minutes) || 0;
    const time = { h: min ? Math.floor(min / 60) : '', m: min ? min % 60 : '' };
    const setT = k => v => { time[k] = parseInt(v, 10) || 0; m.minutes = (Number(time.h) || 0) * 60 + (Number(time.m) || 0) || null; };
    return [base[0], h('div', { class: 'one' }, h('span', { class: 'lbl' }, 'Aktivität'), h('div', { class: 'acts-p' }, S.activities.map(a => h('button', { type: 'button', 'aria-pressed': String(m.activity === a.key), onclick: () => { m.activity = a.key; if (!S.scales[a.scale]?.[1].includes(m.scale)) m.scale = ''; changed(); panel(); } }, h('span', { class: 'svg', html: a.svg }), a.name)))),
      text('Region oder Ort', m.region, M('region'), { maxLength: 80 }), base[1], base[2],
      h('div', { class: 'two' }, n('Strecke in km', 'km'), n('Höchster Punkt in m', 'high'), n('Aufstieg in hm', 'up'), n('Abstieg in hm', 'down'), text('Dauer: Stunden', time.h, setT('h'), { inputMode: 'numeric', maxLength: 3 }), text('Minuten', time.m, setT('m'), { inputMode: 'numeric', maxLength: 2 })),
      h('div', { class: 'two' }, choose('Anspruch', m.difficulty, [[0, 'Keine Angabe'], ...Object.entries(S.difficulty)], v => { m.difficulty = Number(v); }), scale ? choose(scale[0], m.scale, [['', 'Keine Angabe'], ...scale[1].map(x => [x, x])], M('scale')) : null),
      h('fieldset', {}, h('legend', {}, 'Passende Jahreszeit'), h('div', { class: 'ticks' }, Object.entries(S.seasons).map(([k, t]) => check(t, m.seasons.includes(k), on => { m.seasons = on ? [...m.seasons, k] : m.seasons.filter(x => x !== k); })))),
      h('div', { class: 'two' }, choose('Mit Hund', m.dog, [['', 'Keine Angabe'], ...Object.entries(S.dogs)], M('dog')), text('Datum (freiwillig)', m.tour_date, M('tour_date'), { type: 'date' })), ...color, ...(S.guest ? [guestBox()] : [])];
  };
  let consent = false;
  const guestBox = () => h('fieldset', { class: 'guest' }, h('legend', {}, 'Absenden'), text('Anzeigename (freiwillig)', S.meta.guest_name, M('guest_name'), { maxLength: 40, placeholder: 'Zum Beispiel ein Spitzname' }),
    h('label', { class: 'tick' }, h('input', { type: 'checkbox', id: 'consent', checked: consent, onchange: e => { consent = e.target.checked; } }), h('span', {}, 'Bilder, Videos und GPX sind von mir oder ich darf sie nutzen. Ich kenne die ', h('a', { href: `${S.base}/regeln`, target: '_blank' }, 'Nutzungsregeln'), ' und den ', h('a', { href: `${S.base}/datenschutz`, target: '_blank' }, 'Datenschutzhinweis'), '.')),
    h('button', { type: 'button', class: 'btn btn-accent', onclick: () => save('save') }, 'Vorschlag absenden'));

  const panel = () => {
    const b = S.blocks.find(x => x.id === selected);
    const keep = side.dataset.for === String(selected) ? side.scrollTop : 0;
    side.dataset.for = String(selected);
    const close = h('button', { type: 'button', class: 'ico', 'aria-label': 'Schließen', onclick: () => { select(null); openSheet(''); } }, svg('x'));
    if (!b) {
      const name = { page: 'Seite', profile: 'Steckbrief', post: isTour ? 'Tour' : 'Beitrag' }[S.type];
      side.replaceChildren(h('div', { class: 'ed-ph' }, h('h2', {}, `Angaben: ${name}`), h('button', { type: 'button', class: 'ico ed-close', 'aria-label': 'Schließen', onclick: () => openSheet('') }, svg('x'))), h('div', { class: 'form' }, metaForm(), isPost && S.status === 'published' ? h('button', { type: 'button', class: 'link', onclick: () => save('unpublish') }, 'Zurückziehen und wieder zum Entwurf machen') : null,
        S.revisions.length ? h('details', {}, h('summary', {}, 'Frühere Fassungen'), h('ul', { class: 'revs' }, S.revisions.map(r => h('li', {}, r.text, h('button', { type: 'button', class: 'link', onclick: async () => { try { const x = await api('revision', { type: S.type, id: S.id, revision: r.id }); commit(); S.blocks = x.blocks; selected = null; changed(); panel(); say('Diese Fassung ist geladen. Sie gilt erst, wenn du speicherst.'); } catch (x) { say(x.message, true); } } }, 'Laden'))))) : null));
    } else {
      const def = S.catalog[b.type], f = S.files[b.data.media];
      side.replaceChildren(h('div', { class: 'ed-ph' }, h('h2', {}, def.name), close), h('div', { class: 'form' },
        Object.entries(def.fields).map(([k, x]) => fieldFor(b, k, x)),
        b.type === 'facts' ? h('p', { class: 'small' }, 'Dieser Baustein zeigt die Tourdaten. ', h('button', { type: 'button', class: 'link', onclick: () => select(null) }, 'Tourdaten ausfüllen')) : null,
        b.type === 'traits' ? h('p', { class: 'small' }, 'Dieser Baustein zeigt deine Angaben. ', h('button', { type: 'button', class: 'link', onclick: () => select(null) }, 'Angaben ausfüllen')) : null,
        b.type === 'gpx' && isTour && f?.stats ? h('button', { type: 'button', class: 'btn btn-accent', onclick: () => { for (const k of ['km', 'up', 'down', 'high']) if (f.stats[k] !== null) S.meta[k] = f.stats[k]; changed(); say('Strecke und Höhenmeter stehen jetzt in den Tourdaten.'); } }, 'Werte in die Tourdaten übernehmen') : null,
        b.type === 'gpx' ? h('p', { class: 'small' }, 'Beginnt die Aufzeichnung an deiner Haustür? Dann schneide den Anfang vorher ab, denn die Strecke ist für alle sichtbar.') : null,
        h('fieldset', { class: 'look' }, h('legend', {}, 'Aussehen'), seg('Breite', b.w, Object.entries(S.widths).sort((x, y) => y[0] - x[0]).map(([k, t]) => [k, t, h('span', { class: 'wbar' }, h('i', { style: `width:${k / 12 * 100}%` }))]), v => { b.w = Number(v); }), b.type === 'hero' ? null : seg('Hintergrund', b.bg, Object.entries(S.bgs).map(([k, t]) => [k, t, h('span', { class: `bgdot bg-${k}` })]), v => { b.bg = v; }), seg('Ausrichtung', b.align, [['left', 'Links'], ['center', 'Mitte']], v => { b.align = v; }))));
    }
    side.scrollTop = keep;
  };
  // Beim Hochladen mehrerer Bilder die Leiste erst neu aufbauen, wenn alle da sind.
  panel.soon = () => { clearInterval(panel.t); panel.t = setInterval(() => { if (!uploads) { clearInterval(panel.t); panel(); } }, 120); };

  /* ---------- Speichern ---------- */
  const save = async (action, force) => {
    commit();
    if (saving) return;
    if (uploads) return say('Es wird noch etwas hochgeladen. Bitte warte kurz.', true);
    if (S.guest && !consent) { select(null); openSheet(wide.matches ? '' : 'side'); say('Bitte bestätige noch die Nutzungsregeln.', true); const c = document.getElementById('consent'); c?.scrollIntoView({ block: 'center' }); c?.focus(); return; }
    saving = true; bar();
    const sent = snap;
    try {
      const r = await api('save', { type: S.type, id: S.id, kind: S.context, version: S.version, meta: S.meta, blocks: S.blocks, action, force: !!force, consent, ...(S.guest ? { t: S.trapT, website: '' } : {}) });
      if (r.redirect) { dirty = false; dropDraft(); location.href = r.redirect; return; }
      dropDraft();
      const first = !S.id;
      Object.assign(S, { id: r.id, version: r.version, status: r.status, url: r.url });
      if (r.slug && S.meta.slug !== undefined) S.meta.slug = r.slug;
      if (first) history.replaceState(null, '', `${S.base}/konto/bearbeiten/${r.id}`);
      if (S.pending && r.status === 'published') S.pending = false;
      clearTimeout(snapTimer);
      dirty = JSON.stringify({ meta: S.meta, blocks: S.blocks }) !== sent && !r.slug;
      if (dirty) storeDraft();
      say(action === 'publish' ? 'Veröffentlicht.' : action === 'unpublish' ? 'Zurückgezogen. Besucher sehen das nicht mehr.' : 'Gespeichert.', false, action === 'publish' ? [['Ansehen', () => { location.href = S.url; }]] : []);
      panel();
    } catch (x) {
      storeDraft();
      say(x.message, true, x.data?.conflict ? [['Meine Fassung speichern', () => save(action, true)], ['Andere Fassung laden', () => { dirty = false; dropDraft(); location.reload(); }]] : []);
      if (x.status === 422) { select(null); if (!wide.matches) openSheet('side'); }
    }
    saving = false; bar();
  };

  window.addEventListener('beforeunload', e => { if (dirty) { storeDraft(); e.preventDefault(); } });
  document.addEventListener('keydown', e => {
    if (!(e.metaKey || e.ctrlKey)) { if (e.key === 'Escape') openSheet(''); return; }
    const typing = e.target.closest('input,textarea,[contenteditable]');
    if (e.key === 's' && !S.guest) { e.preventDefault(); save('save'); }
    if (e.key === 'z' && !typing) { e.preventDefault(); e.shiftKey ? travel(future, past) : travel(past, future); }
  });
  root.addEventListener('submit', e => e.preventDefault());

  if (S.trap) { const t = h('div', { html: S.trap }); S.trapT = t.querySelector('[name=t]').value; }

  draw(); panel(); bar();
  if (!wide.matches && !S.id && isPost) openSheet('side');

  let old = null;
  try { old = JSON.parse(localStorage.getItem(draftKey())); } catch { /* unlesbar */ }
  if (old?.blocks && JSON.stringify({ meta: old.meta, blocks: old.blocks }) !== snap) {
    const when = new Date(old.at).toLocaleString('de-DE', { dateStyle: 'medium', timeStyle: 'short' });
    say(`Auf diesem Gerät liegt ein ungespeicherter Stand vom ${when}.`, false, [
      ['Wiederherstellen', () => { S.files = { ...old.files, ...S.files }; S.meta = { ...S.meta, ...old.meta }; S.blocks = old.blocks.filter(b => S.catalog[b.type]); selected = null; changed(); panel(); if (S.id && old.version !== S.version) say('Achtung: Der Inhalt wurde seitdem auch auf dem Server geändert. Vergleiche, bevor du speicherst.', true); }],
      ['Verwerfen', dropDraft]]);
  }
})();
