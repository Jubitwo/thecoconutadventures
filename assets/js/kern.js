/*
 * Kern der Seite: beschreibt die Bausteine, prüft Eingaben und erzeugt aus den Inhalten fertige HTML-Seiten.
 * Läuft unverändert im Browser (Baukasten) und in Node (werkzeuge/bauen.mjs). Kein Zugriff auf DOM oder Netz.
 */
import { SYMBOLE } from './symbole.js';

export const VERSION = '2.0.0';
export const VIDEO_MAX = 15;
const MAX_BLOCKS = 80;

/* ---------- Helfer ---------- */
export const e = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
const br = s => e(s).replace(/\n/g, '<br>');
const obj = o => (o && typeof o === 'object' && !Array.isArray(o) ? o : {});
const arr = a => (Array.isArray(a) ? a : []);
const has = (o, k) => typeof k !== 'object' && Object.hasOwn(o, k);
export const uid = () => Array.from(crypto.getRandomValues(new Uint8Array(5)), b => b.toString(16).padStart(2, '0')).join('');
export const clean = (s, max = 200, multi = false) => {
  if (!['string', 'number'].includes(typeof s)) return '';
  let t = String(s).replace(/\r\n?/g, '\n').toWellFormed?.() ?? String(s);
  t = multi ? t.replace(/[^\P{C}\n\t]/gu, '') : t.replace(/\p{C}+/gu, ' ');
  return [...t].slice(0, max).join('').trim();
};
export const slugify = s => (String(s).toLowerCase().replace(/[äöüß]/g, c => ({ ä: 'ae', ö: 'oe', ü: 'ue', ß: 'ss' }[c])).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').slice(0, 70).replace(/^-+|-+$/g, '')) || 'eintrag';
export const safeUrl = v => {
  const u = clean(v, 500);
  if (/^(https?:\/\/|mailto:|tel:)[^\s<>"]+$/i.test(u) || /^(\/(?![/\\])|#)[^\s<>"\\]*$/.test(u)) return u;
  if (/^[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(\/[^\s<>"]*)?$/i.test(u)) return `https://${u}`;
  return '';
};
export const emailOk = s => /^[^\s@<>"]+@[^\s@<>"]+\.[^\s@<>"]{2,}$/.test(s);
const nf = (n, d = 0) => { const [a, b] = Math.abs(Number(n) || 0).toFixed(d).split('.'); return (n < 0 ? '-' : '') + a.replace(/\B(?=(\d{3})+$)/g, '.') + (b ? `,${b}` : ''); };
export const num = nf;
const km = n => nf(n, n % 1 ? 1 : 0);
const MONTHS = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
export const deDate = d => { const m = /^(\d{4})-(\d\d)-(\d\d)/.exec(d || ''); return m ? `${Number(m[3])}. ${MONTHS[m[2] - 1]} ${m[1]}` : ''; };
const dauer = min => (min ? `${Math.floor(min / 60)}:${String(min % 60).padStart(2, '0')} h` : '');
export const icon = (name, cls = '') => `<svg class="i ${cls}" viewBox="0 0 24 24" aria-hidden="true">${SYMBOLE[name] || SYMBOLE.peak}</svg>`;

/* ---------- Auswahllisten ---------- */
export const SEASONS = { fruehling: 'Frühling', sommer: 'Sommer', herbst: 'Herbst', winter: 'Winter' };
export const DIFFICULTY = { 1: 'Leicht', 2: 'Mittel', 3: 'Schwer' };
export const DOG = { ja: 'Gut mit Hund', bedingt: 'Bedingt mit Hund', nein: 'Nicht mit Hund' };
export const SCALES = {
  sac: ['SAC-Wanderskala', ['T1', 'T2', 'T3', 'T4', 'T5', 'T6']],
  ferrata: ['Klettersteigskala', ['A', 'A/B', 'B', 'B/C', 'C', 'C/D', 'D', 'D/E', 'E', 'E/F', 'F']],
  mtb: ['Singletrail-Skala', ['S0', 'S1', 'S2', 'S3', 'S4', 'S5']],
  ski: ['SAC-Skitourenskala', ['L', 'WS', 'ZS', 'S', 'SS', 'AS', 'EX']],
  snowshoe: ['SAC-Schneeschuhskala', ['WT1', 'WT2', 'WT3', 'WT4', 'WT5', 'WT6']],
};
export const TRAITS = {
  season: ['Am liebsten im', { winter: 'Winter', sommer: 'Sommer', immer: 'ganzen Jahr' }],
  company: ['Unterwegs', { allein: 'Eher allein', zuzweit: 'Eher zu zweit', gruppe: 'Eher in der Gruppe', egal: 'Mal so, mal so' }],
  dog: ['Hund', { ja: 'Mit Hund', manchmal: 'Manchmal mit Hund', nein: 'Ohne Hund' }],
  pace: ['Tempo', { gemuetlich: 'Gemütlich', zuegig: 'Zügig', sportlich: 'Sportlich' }],
};
export const PALETTES = { 'Enzian & Wegweiser': ['#2F45C5', '#FFC21A'], Bergsee: ['#0B7285', '#FFD166'], 'Lärche & Fels': ['#A8501A', '#F2B632'], Zirbe: ['#22694A', '#F4B942'], Alpenglühen: ['#B8324F', '#FFB454'], Gletscher: ['#1F6FB2', '#FFE066'] };
export const ACT_ICONS = { boot: 'Schuh', peak: 'Gipfel', carabiner: 'Karabiner', bike: 'Fahrrad', run: 'Laufen', ski: 'Ski', snow: 'Schneeflocke', lake: 'See', dog: 'Hund', sun: 'Sonne', group: 'Gruppe', way: 'Weg', map: 'Karte' };
const RESERVED = ['touren', 'tour', 'beitraege', 'beitrag', 'steckbrief', 'vorschlagen', 'impressum', 'datenschutz', 'hilfe', 'admin', 'assets', 'inhalte', 'medien', 'werkzeuge', 'hintergrund', 'index', 'start'];

/* ---------- Farben ---------- */
export const hexColor = (c, d = '') => (typeof c === 'string' && /^#[0-9a-f]{6}$/i.test(c) ? c.toUpperCase() : d);
const rgb = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16));
const mix = (a, b, t) => { const [x, y] = [rgb(a), rgb(b)]; return `#${x.map((v, i) => Math.round(v + (y[i] - v) * t).toString(16).padStart(2, '0')).join('')}`.toUpperCase(); };
const lum = h => { const [r, g, b] = rgb(h).map(v => { v /= 255; return v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4; }); return .2126 * r + .7152 * g + .0722 * b; };
const contrast = (a, b) => { const [x, y] = [lum(a), lum(b)]; return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };
const readable = (c, ground, to) => { for (let i = 0; i <= 20; i++) { const x = mix(c, to, i / 20); if (contrast(x, ground) >= 4.6) return x; } return to; };
const inkOn = b => (contrast(b, '#FFFFFF') >= contrast(b, '#14201D') ? '#FFFFFF' : '#14201D');
export const accentVars = c => { let f = c; while (contrast(f, inkOn(f)) < 4.6) f = mix(f, '#000000', .06); return `--accent:${f};--on-accent:${inkOn(f)};--acc-l:${readable(c, '#E9EEEF', '#0A1210')};--acc-d:${readable(c, '#1E2A2D', '#FFFFFF')}`; };
export const themeCss = s => { const sign = hexColor(s.colors?.sign, '#FFC21A'); return `:root{${accentVars(hexColor(s.colors?.accent, '#2F45C5'))};--sign:${sign};--on-sign:${inkOn(sign)}}`; };

/* ---------- Gezeichnete Landschaften ---------- */
const ridge = (seed, base, amp, rough, n = 64) => {
  const rnd = () => { seed = Number((BigInt(seed) * 1103515245n + 12345n) & 0x7FFFFFFFn); return seed / 0x7FFFFFFF; };
  const h = []; h[0] = rnd() - .5; h[n] = rnd() - .5;
  for (let st = n, a = 1; st > 1; st /= 2, a *= rough) for (let i = 0; i < n; i += st) h[i + st / 2] = (h[i] + h[i + st]) / 2 + (rnd() - .45) * a;
  const lo = Math.min(...h), hi = Math.max(...h);
  return h.map(v => base - (v - lo) / Math.max(hi - lo, 1e-6) * amp);
};
const hash = s => { let x = 7; for (const c of String(s)) x = (x * 31 + c.charCodeAt(0)) % 100003; return x; };
const r1 = v => Math.round(v * 10) / 10;
export const scenery = (key, mood = '', { w = 800, h = 500, cls = '', hero = false } = {}) => {
  const seed = (hash(key) * 7919 + 17) % 0x7FFFFFFF, winter = ['ski', 'snow'].includes(mood);
  const sx = w * (hero ? .8 : .2 + (seed % 60) / 100);
  let o = `<svg class="scene ${winter ? 'winter ' : ''}${cls}" viewBox="0 0 ${w} ${h}" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><path class="s0" d="M0 0h${w}v${h}H0z"/><circle class="orb" cx="${Math.round(sx)}" cy="${Math.round(h * (hero ? .3 : .22))}" r="${Math.round(h * .065)}"/>`;
  (hero ? [[.86, .40, .56], [.90, .22, .5], [.97, .15, .46]] : [[.72, .44, .56], [.80, .26, .5], [.94, .20, .46]]).forEach(([b, a, rough], k) => {
    const p = ridge(seed + k * 1013, h * b, h * a, rough);
    const d = p.map((y, i) => `${i ? 'L' : 'M'}${r1(i * w / 64)} ${r1(y)}`).join('');
    o += `<path class="s${k + 1}" d="${d}V${h}H0z"/>`;
    if (k) return;
    const edge = ridge(seed + 555, h * (b - a * (winter ? .15 : .56)) + h * .05, h * .10, .8);
    o += `<path class="cap" d="${d}${p.map((y, i) => `L${r1(i * w / 64)} ${r1(Math.max(y, edge[i]))}`).reverse().join('')}z"/>`;
  });
  if (mood === 'lake') o += `<path class="water" d="M0 ${h * .8}h${w}v${h}H0z"/><path class="glint" d="M${Math.round(sx - 60)} ${h * .86}h120M${Math.round(sx - 30)} ${h * .9}h70M${Math.round(sx - 80)} ${h * .95}h130"/>`;
  return `${o}</svg>`;
};
export const coconut = (cls = 'mark') => `<svg class="${cls}" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="31" fill="#5B3A29"/><circle cx="32" cy="32" r="25" fill="#FFFDF7"/><clipPath id="cocoin"><circle cx="32" cy="32" r="18.5"/></clipPath><g clip-path="url(#cocoin)"><path fill="#BFE0EC" d="M0 0h64v64H0z"/><circle cx="43" cy="22" r="5" fill="var(--sign)"/><path fill="#24404A" d="m10 50 18-28 9 14 5-6 16 20z"/><path fill="#fff" d="m28 22 5.5 8.5-3 2.5-3-2-3.2 2.3-1.8-1.9z"/><path fill="var(--accent)" d="M8 46c10-6 18 2 27-2s14-3 22 0v14H8z"/></g></svg>`;

/* ---------- Bausteine ---------- */
const ALL = ['tour', 'beitrag', 'page', 'profile'];
const T = (type, label, def = '', options) => ({ type, label, default: def, options });
export const BLOCKS = {
  text: { name: 'Text', icon: 'text', in: ALL, fields: { html: T('rich', 'Text') } },
  heading: { name: 'Überschrift', icon: 'heading', in: ALL, fields: { text: T('text', 'Überschrift', 'Neue Überschrift'), size: T('select', 'Größe', 'l', { xl: 'Sehr groß', l: 'Groß', m: 'Mittel' }) } },
  image: { name: 'Bild', icon: 'image', in: ALL, fields: { media: T('image', 'Bild'), caption: T('text', 'Bildunterschrift'), alt: T('text', 'Was ist zu sehen? (für Blinde und Suchmaschinen)'), shape: T('select', 'Format', 'auto', { auto: 'Wie aufgenommen', wide: 'Quer 16:9', four: 'Quer 4:3', square: 'Quadrat', tall: 'Hoch 4:5', round: 'Rund' }) } },
  gallery: { name: 'Galerie', icon: 'gallery', in: ALL, fields: { images: T('images', 'Bilder', []), layout: T('select', 'Anordnung', 'mosaic', { mosaic: 'Mosaik', grid: 'Raster', strip: 'Streifen zum Wischen' }) } },
  video: { name: 'Kurzvideo', icon: 'video', in: ALL, fields: { media: T('video', 'Video (höchstens 15 Sekunden)'), caption: T('text', 'Bildunterschrift') } },
  facts: { name: 'Tourdaten', icon: 'facts', in: ['tour'], fields: {} },
  gpx: { name: 'GPX-Strecke', icon: 'track', in: ALL, fields: { media: T('gpx', 'GPX-Datei'), title: T('text', 'Titel', 'Strecke'), download: T('check', 'GPX-Datei zum Herunterladen anbieten', true) } },
  list: { name: 'Liste', icon: 'list', in: ALL, fields: { title: T('text', 'Titel', 'Das kommt in den Rucksack'), items: T('lines', 'Punkte (einer pro Zeile)', []), style: T('select', 'Zeichen', 'check', { check: 'Haken', dot: 'Punkte', number: 'Nummern' }) } },
  note: { name: 'Hinweis', icon: 'note', in: ALL, fields: { kind: T('select', 'Art', 'info', { info: 'Gut zu wissen', warn: 'Achtung', tip: 'Tipp' }), title: T('text', 'Titel', 'Gut zu wissen'), html: T('rich', 'Text') } },
  quote: { name: 'Zitat', icon: 'quote', in: ALL, fields: { text: T('area', 'Zitat'), source: T('text', 'Von wem?') } },
  button: { name: 'Knopf', icon: 'button', in: ALL, fields: { text: T('text', 'Beschriftung', 'Mehr erfahren'), url: T('url', 'Link-Ziel'), style: T('select', 'Aussehen', 'sign', { sign: 'Wegweiser', accent: 'Akzentfarbe', line: 'Nur Rahmen' }) } },
  divider: { name: 'Trenner', icon: 'line', in: ALL, fields: { style: T('select', 'Art', 'ridge', { ridge: 'Bergkamm', line: 'Linie', space: 'Nur Abstand' }) } },
  faq: { name: 'Fragen & Antworten', icon: 'help', in: ALL, fields: { items: T('items', 'Fragen', [], { q: ['text', 'Frage'], a: ['area', 'Antwort'] }) } },
  hero: { name: 'Titelbild', icon: 'peak', in: ['page'], fields: { title: T('text', 'Titel', 'Neue Seite'), text: T('area', 'Text'), media: T('image', 'Hintergrundbild (leer: gezeichnete Berge)'), btn: T('text', 'Knopf: Beschriftung'), url: T('url', 'Knopf: Link-Ziel'), btn2: T('text', 'Zweiter Knopf: Beschriftung'), url2: T('url', 'Zweiter Knopf: Link-Ziel'), height: T('select', 'Höhe', 'l', { l: 'Groß', m: 'Mittel', s: 'Flach' }) } },
  signpost: { name: 'Wegweiser', icon: 'signpost', in: ['page'], fields: { title: T('text', 'Titel', 'Wohin heute?'), text: T('area', 'Text') } },
  posts: { name: 'Touren & Beiträge', icon: 'cards', in: ['page', 'profile'], fields: { title: T('text', 'Titel', 'Neue Touren'), kind: T('select', 'Was zeigen?', 'tour', { tour: 'Touren', beitrag: 'Beiträge', all: 'Beides' }), activity: T('activity', 'Nur diese Aktivität'), count: T('select', 'Wie viele?', '6', { 3: '3', 6: '6', 9: '9', 12: '12', 24: '24' }), layout: T('select', 'Anordnung', 'feature', { feature: 'Erste groß', grid: 'Alle gleich', rows: 'Kompakte Liste' }) } },
  traits: { name: 'Steckbrief-Daten', icon: 'user', in: ['page', 'profile'], fields: { title: T('text', 'Titel', 'So bin ich unterwegs') } },
};
export const WIDTHS = { 12: 'Ganze Breite', 8: 'Zwei Drittel', 6: 'Halb', 4: 'Ein Drittel' };
export const BGS = { none: 'Ohne', soft: 'Zart', accent: 'Akzent', sign: 'Wegweiser', dark: 'Nacht' };
export const makeBlock = (type, data = {}, w = 12, bg = 'none') => ({ id: uid(), type, w, bg, align: 'left', data: { ...Object.fromEntries(Object.entries(BLOCKS[type].fields).map(([k, f]) => [k, structuredClone(f.default)])), ...data } });

/** Nur einfache Auszeichnung ohne Attribute; alles andere wird zu reinem Text. Arbeitet auf Zeichenketten, deshalb überall gleich. */
export const cleanHtml = html => {
  const MAP = { b: 'strong', strong: 'strong', i: 'em', em: 'em', p: 'p', div: 'p', ul: 'ul', ol: 'ol', li: 'li', a: 'a' };
  const src = String(html ?? '').slice(0, 40000).replace(/<!--[\s\S]*?-->/g, '').replace(/<(script|style|template|svg|math|iframe|object|noscript|textarea|title)\b[\s\S]*?(<\/\1\s*>|$)/gi, '');
  const decode = t => t.replace(/&(#x[0-9a-f]{1,6}|#\d{1,7}|amp|lt|gt|quot|apos|nbsp);/gi, (m, x) => { const k = x.toLowerCase(); if (k[0] !== '#') return { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: ' ' }[k]; const n = k[1] === 'x' ? parseInt(k.slice(2), 16) : Number(k.slice(1)); return n > 31 && n < 0x110000 && !(n >= 0xD800 && n <= 0xDFFF) ? String.fromCodePoint(n) : ''; });
  const open = [];
  let out = '';
  const BLOCKY = ['p', 'ul', 'ol', 'li'];
  const close = tag => { const i = open.lastIndexOf(tag); if (i < 0) return; while (open.length > i) out += `</${open.pop()}>`; };
  for (const part of src.split(/(<\/?[a-z][^>]*>)/i)) {
    const m = /^<(\/?)([a-z][a-z0-9]*)([^>]*)>$/i.exec(part);
    if (!m) { out += e(decode(part)); continue; }
    const name = m[2].toLowerCase();
    if (name === 'br') { out += '<br>'; continue; }
    const tag = MAP[name];
    if (!tag) continue;
    if (m[1]) { close(tag); continue; }
    if (tag === 'p' && open.some(t => BLOCKY.includes(t))) { if (open.includes('li')) continue; close('p'); }
    if (tag === 'ul' || tag === 'ol') close('p');
    if (tag === 'li') { if (!open.some(t => t === 'ul' || t === 'ol')) continue; if (open.lastIndexOf('li') > Math.max(open.lastIndexOf('ul'), open.lastIndexOf('ol'))) close('li'); }
    if (tag === 'a') {
      if (open.includes('a')) continue;
      const h = /\bhref\s*=\s*(?:"([^"]*)"|'([^']*)')/i.exec(m[3]);
      const u = h ? safeUrl(decode(h[1] ?? h[2])) : '';
      if (!u) continue;
      out += `<a href="${e(u)}">`;
    } else out += `<${tag}>`;
    open.push(tag);
  }
  while (open.length) out += `</${open.pop()}>`;
  out = out.replace(/<(strong|em)>\s*<\/\1>/g, '').replace(/<p>(\s|<br>)*<\/p>/g, '').trim();
  return out && !/<(p|ul|ol)>/.test(out) ? `<p>${out}</p>` : out;
};

/** Prüft eine Bausteinliste. media: bekannte Dateien { id: { type } }. */
export const cleanBlocks = (list, context, settings, media) => {
  const file = (id, type) => (typeof id === 'string' && has(media, id) && media[id].type === type ? id : '');
  return arr(list).slice(0, MAX_BLOCKS).flatMap(b => {
    const def = typeof b?.type === 'string' && has(BLOCKS, b.type) ? BLOCKS[b.type] : null;
    if (!def || !def.in.includes(context)) return [];
    const data = {};
    for (const [k, f] of Object.entries(def.fields)) {
      const v = obj(b.data)[k] ?? f.default;
      data[k] = {
        text: () => clean(v, 200), area: () => clean(v, 2000, true), rich: () => cleanHtml(v), url: () => safeUrl(v), check: () => !!v,
        select: () => (has(f.options, v) ? String(v) : f.default), activity: () => (activity(settings, v) ? v : ''),
        image: () => file(v, 'image'), video: () => file(v, 'video'), gpx: () => file(v, 'gpx'),
        lines: () => arr(v).slice(0, 60).map(x => clean(x, 300)).filter(Boolean),
        images: () => arr(v).slice(0, 40).filter(i => file(i?.media, 'image')).map(i => ({ media: i.media, caption: clean(i.caption, 200) })),
        items: () => arr(v).slice(0, 40).map(i => Object.fromEntries(Object.entries(f.options).map(([sk, [t]]) => [sk, clean(obj(i)[sk], t === 'area' ? 3000 : 200, t === 'area')]))),
      }[f.type]();
    }
    return [{ id: /^[a-z0-9]{1,16}$/.test(b.id) ? b.id : uid(), type: b.type, w: has(WIDTHS, b.w) ? Number(b.w) : 12, bg: has(BGS, b.bg) ? b.bg : 'none', align: b.align === 'center' ? 'center' : 'left', data }];
  });
};

export const activity = (s, key) => (typeof key === 'string' && key ? s.activities.find(a => a.key === key) : undefined);
const posNum = (v, max, dec = 0) => { const n = Number(String(v ?? '').replace(',', '.')); return n > 0 ? Math.min(max, Math.round(n * 10 ** dec) / 10 ** dec) : null; };
const isDate = d => /^\d{4}-\d\d-\d\d$/.test(d) && !Number.isNaN(Date.parse(d)) && new Date(d).toISOString().slice(0, 10) === d;
export const cleanPost = (m, kind, settings, media) => {
  m = obj(m);
  const act = activity(settings, m.activity);
  const out = { title: clean(m.title, 120), summary: clean(m.summary, 280), cover: has(media, m.cover ?? '') && media[m.cover].type === 'image' ? m.cover : '', accent: hexColor(m.accent), region: clean(m.region, 80), guest_name: clean(m.guest_name, 40) };
  if (kind !== 'tour') return out;
  return { ...out, activity: act?.key || '', difficulty: has(DIFFICULTY, m.difficulty) ? Number(m.difficulty) : 0, scale: SCALES[act?.scale]?.[1].includes(m.scale) ? m.scale : '', km: posNum(m.km, 2000, 1), up: posNum(m.up, 30000), down: posNum(m.down, 30000), high: posNum(m.high, 9000), minutes: posNum(m.minutes, 20000), seasons: Object.keys(SEASONS).filter(s => arr(m.seasons).includes(s)), dog: has(DOG, m.dog) ? m.dog : '', tour_date: isDate(m.tour_date ?? '') ? m.tour_date : '' };
};
export const cleanProfile = (m, settings, media) => {
  m = obj(m);
  const out = { name: clean(m.name, 60), tagline: clean(m.tagline, 140), avatar: has(media, m.avatar ?? '') && media[m.avatar].type === 'image' ? m.avatar : '', accent: hexColor(m.accent), region: clean(m.region, 80), activities: settings.activities.map(a => a.key).filter(k => arr(m.activities).includes(k)) };
  for (const [k, [, o]] of Object.entries(TRAITS)) out[k] = has(o, m[k]) ? m[k] : '';
  return out;
};
export const cleanSettings = (s, media) => {
  s = obj(s);
  const g = (o, k, n = 200) => clean(obj(s[o])[k], n), acts = [];
  for (const a of arr(s.activities).slice(0, 24)) {
    const name = clean(a?.name, 40);
    if (!name) continue;
    const base = /^[a-z0-9-]{1,40}$/.test(a.key) ? a.key : slugify(name);
    let key = base;
    for (let i = 2; acts.some(x => x.key === key); i++) key = `${base}-${i}`;
    acts.push({ key, name, icon: has(ACT_ICONS, a.icon) ? a.icon : 'peak', scale: has(SCALES, a.scale) ? a.scale : '' });
  }
  const site = clean(s.site_url, 200).replace(/\/*$/, '/');
  return {
    site_name: clean(s.site_name, 60) || 'The Coconut Adventures', tagline: clean(s.tagline, 160), footer: clean(s.footer, 400, true), logo: has(media, s.logo ?? '') && media[s.logo].type === 'image' ? s.logo : '',
    colors: { accent: hexColor(s.colors?.accent, '#2F45C5'), sign: hexColor(s.colors?.sign, '#FFC21A') },
    banner: { on: !!s.banner?.on, text: g('banner', 'text', 240), label: g('banner', 'label', 40), url: safeUrl(s.banner?.url), color: ['sign', 'accent', 'dark', 'warn'].includes(s.banner?.color) ? s.banner.color : 'sign', until: isDate(s.banner?.until ?? '') ? s.banner.until : '' },
    imprint: { name: g('imprint', 'name', 120), street: g('imprint', 'street', 120), city: g('imprint', 'city', 120), email: g('imprint', 'email', 120), phone: g('imprint', 'phone', 60) },
    activities: acts, public: !!s.public && !gaps({ imprint: obj(s.imprint) }).length, site_url: /^https:\/\/[a-z0-9.-]+(:\d+)?\/[a-z0-9._~/-]*$/i.test(site) ? site : 'https://jubitwo.github.io/thecoconutadventures/',
    tour_mail: emailOk(clean(s.tour_mail, 120)) ? clean(s.tour_mail, 120) : '',
  };
};
export const gaps = s => [['name', 'Name'], ['city', 'PLZ und Ort'], ['email', 'E-Mail-Adresse']].filter(([k]) => !clean(obj(s.imprint)[k])).map(x => x[1]);

/** Prüft den gesamten Bestand. Aufrufen, bevor etwas gespeichert oder gebaut wird. */
export const cleanAll = d => {
  d = obj(d);
  const media = {};
  for (const [id, m] of Object.entries(obj(d.media))) {
    if (!/^[a-f0-9]{24}$/.test(id) || !['image', 'video', 'gpx'].includes(m?.type)) continue;
    media[id] = m.type === 'image' ? { type: 'image', ext: m.ext === 'png' ? 'png' : 'jpg', w: posNum(m.w, 9999) || 1, h: posNum(m.h, 9999) || 1 } : m.type === 'video' ? { type: 'video', ext: 'mp4', seconds: Number(m.seconds) || 0 } : { type: 'gpx', ext: 'json', stats: Object.fromEntries(['km', 'up', 'down', 'high', 'low'].map(k => [k, typeof m.stats?.[k] === 'number' ? m.stats[k] : null])) };
  }
  const settings = cleanSettings(d.settings, media), slugs = new Set(RESERVED), pslugs = new Set();
  const uniq = (want, set) => { const b = slugify(want); let s = b; for (let i = 2; set.has(s); i++) s = `${b}-${i}`; set.add(s); return s; };
  const day = x => (isDate(x ?? '') ? x : '');
  return {
    settings,
    profile: { ...cleanProfile(d.profile, settings, media), blocks: cleanBlocks(d.profile?.blocks, 'profile', settings, media) },
    pages: arr(d.pages).map(p => ({ id: clean(p.id, 16) || uid(), slug: p.slug === 'start' ? 'start' : uniq(p.slug || p.title, slugs), title: clean(p.title, 80) || 'Seite', nav: !!p.nav, visible: p.slug === 'start' || !!p.visible, blocks: cleanBlocks(p.blocks, 'page', settings, media) })),
    posts: arr(d.posts).map(p => { const kind = p.kind === 'beitrag' ? 'beitrag' : 'tour'; return { id: clean(p.id, 16) || uid(), kind, slug: uniq(p.slug || p.title, pslugs), published: day(p.published), updated: day(p.updated), ...cleanPost(p, kind, settings, media), blocks: cleanBlocks(p.blocks, kind, settings, media) }; }),
    media,
  };
};
/** Alle Dateien, die irgendwo eingebaut sind. */
export const usedMedia = d => {
  const u = new Set([d.settings.logo, d.profile.avatar]);
  for (const x of [d.profile, ...d.pages, ...d.posts]) { u.add(x.cover); for (const b of x.blocks) { u.add(b.data.media); for (const i of b.data.images || []) u.add(i.media); } }
  u.delete(''); u.delete(undefined);
  return u;
};

/* ---------- Zeichnen ----------
 * ctx: { d: Bestand, up: Weg zur Startseite ('' oder '../../'), src(id, klein): Bildadresse, gpx(id): Strecke, edit, first, post, person }
 */
const href = (u, c) => (u.startsWith('/') ? c.up + u.slice(1).replace(/^([^?#]*[^/?#])(?=$|[?#])/, '$1/') || './' : u);
const ext = u => (/^http/i.test(u) ? ' rel="noopener"' : '');
export const btn = (t, u, style, c) => `<a class="btn btn-${style}" href="${e(href(u || '#', c) || './')}"${ext(u)}>${e(t)}</a>`;
const rich = (h, c) => cleanHtml(h).replace(/<a href="([^"]*)">/g, (m, u) => { const raw = u.replace(/&amp;/g, '&').replace(/&#039;/g, "'"); return `<a href="${e(href(raw, c))}"${ext(raw)}>`; });
export const img = (id, c, { alt = '', small = false, sizes = '100vw', lazy = true } = {}) => {
  const m = c.d.media[id];
  if (!m) return '';
  const f = Math.min(1, 760 / Math.max(m.w, m.h));
  return `<img src="${e(c.src(id, small))}" srcset="${e(c.src(id, true))} ${Math.round(m.w * f)}w, ${e(c.src(id, false))} ${m.w}w" sizes="${sizes}" width="${m.w}" height="${m.h}" alt="${e(alt)}"${lazy ? ' loading="lazy"' : ' fetchpriority="high"'} decoding="async">`;
};
const cover = (p, c, o = {}) => (p.cover ? img(p.cover, c, { small: true, sizes: '(min-width: 900px) 380px, 100vw', ...o }) : scenery(p.id || p.slug || 'tour', activity(c.d.settings, p.activity)?.icon));
const tag = (p, c) => { const a = activity(c.d.settings, p.activity); return a ? `<span class="sign tag">${icon(a.icon)}${e(a.name)}</span>` : ''; };
const author = (p, c) => (p.guest_name ? `${p.guest_name} (Gast)` : c.d.profile.name || c.d.settings.site_name);
const mini = p => { const o = [['way', p.km, `${km(p.km)} km`], ['up', p.up, `${nf(p.up)} hm`], ['time', p.minutes, dauer(p.minutes)]].filter(x => x[1]).map(([i, , t]) => `<span>${icon(i)}${t}</span>`).join(''); return o && `<p class="mini">${o}</p>`; };
const card = (p, c, big = false) => `<article class="card"${p.kind === 'tour' ? ` data-a="${e(p.activity)}" data-d="${p.difficulty}" data-s="${p.seasons.join(' ')}" data-h="${p.dog}" data-km="${p.km ?? ''}" data-up="${p.up ?? ''}"` : ''}><a href="${c.up}${p.kind}/${p.slug}/"><div class="card-pic">${cover(p, c, big ? { small: false, sizes: '(min-width: 900px) 760px, 100vw' } : {})}${p.kind === 'tour' ? tag(p, c) : ''}</div><div class="card-b"><h3>${e(p.title)}</h3>${p.region ? `<p class="where">${icon('pin')}${e(p.region)}</p>` : ''}${p.summary ? `<p class="sum">${e(p.summary)}</p>` : ''}${p.kind === 'tour' ? mini(p) : ''}<p class="by">${e(author(p, c))} · ${deDate(p.published)}</p></div></a></article>`;
const cards = (list, layout, c) => `<div class="cards cards-${layout}">${list.map((p, i) => card(p, c, layout === 'feature' && !i)).join('')}</div>`;
export const online = (d, kind) => d.posts.map((p, i) => [p, i]).filter(([p]) => p.published && (kind === 'all' || p.kind === kind)).sort((a, b) => b[0].published.localeCompare(a[0].published) || b[1] - a[1]).map(x => x[0]);
export const factsHtml = (p, c) => {
  if (!p) return '';
  const a = activity(c.d.settings, p.activity), scale = SCALES[a?.scale];
  const f = [['way', 'Strecke', p.km ? `${km(p.km)} km` : ''], ['up', 'Aufstieg', p.up ? `${nf(p.up)} hm` : ''], ['down', 'Abstieg', p.down ? `${nf(p.down)} hm` : ''], ['time', ['bike', 'run', 'ski'].includes(a?.icon) ? 'Zeit' : 'Gehzeit', dauer(p.minutes)], ['peak', 'Höchster Punkt', p.high ? `${nf(p.high)} m` : ''], ['facts', 'Anspruch', `${DIFFICULTY[p.difficulty] || ''}${p.scale ? ` (${p.scale})` : ''}`.trim()], ['sun', 'Jahreszeit', p.seasons.map(s => SEASONS[s]).join(', ')], ['dog', 'Hund', DOG[p.dog] || ''], ['cal', 'Unterwegs am', deDate(p.tour_date)]].filter(x => x[2]);
  return f.length ? `<dl class="facts">${f.map(([i, l, v]) => `<div>${icon(i)}<dt>${l}</dt><dd>${e(v)}</dd></div>`).join('')}</dl>${p.scale && scale ? `<p class="small">Bewertung nach ${scale[0]}</p>` : ''}` : '';
};
const traitsHtml = (u, c) => {
  const o = (u.activities || []).map(k => activity(c.d.settings, k)).filter(Boolean).map(a => `<li>${icon(a.icon)}${e(a.name)}</li>`);
  const ic = { season: 'sun', company: 'group', dog: 'dog', pace: 'time' };
  for (const [k, [, opts]] of Object.entries(TRAITS)) if (has(opts, u[k])) o.push(`<li>${icon(k === 'season' && u[k] === 'winter' ? 'snow' : ic[k])}${k === 'season' ? 'Am liebsten im ' : ''}${opts[u[k]]}</li>`);
  if (u.region) o.push(`<li>${icon('pin')}${e(u.region)}</li>`);
  return o.length ? `<ul class="traits">${o.join('')}</ul>` : '';
};
export const avatar = (u, c, cls = '') => (u.avatar && c.d.media[u.avatar] ? `<span class="ava ${cls}">${img(u.avatar, c, { small: true, sizes: '210px' })}</span>` : `<span class="ava ${cls}" aria-hidden="true"><b>${e((u.name || '?').split(/\s+/).slice(0, 2).map(w => w.slice(0, 1).toUpperCase()).join(''))}</b></span>`);

export const renderBlock = (b, c) => {
  const x = b.data, edit = c.edit;
  const empty = t => (edit ? `<p class="ph">${icon(BLOCKS[b.type].icon)}${e(t)}</p>` : '');
  const title = t => (t ? `<h2>${e(t)}</h2>` : '');
  const cap = t => (t ? `<figcaption>${e(t)}</figcaption>` : '');
  switch (b.type) {
    case 'text': return x.html ? `<div class="rich">${rich(x.html, c)}</div>` : empty('Hier steht dein Text.');
    case 'heading': return x.text ? `<h2 class="h-${x.size}">${e(x.text)}</h2>` : empty('Überschrift eingeben');
    case 'image': return x.media ? `<figure class="sh-${x.shape}"><a class="zoom" href="${e(c.src(x.media, false))}">${img(x.media, c, { alt: x.alt || x.caption, sizes: `(min-width: 1200px) ${Math.round(b.w / 12 * 1120)}px, 100vw`, lazy: !c.first })}</a>${cap(x.caption)}</figure>` : empty('Noch kein Bild ausgewählt');
    case 'gallery': return x.images.length ? `<div class="gal gal-${x.layout} n${Math.min(5, x.images.length)}">${x.images.map(i => `<figure><a class="zoom" href="${e(c.src(i.media, false))}">${img(i.media, c, { alt: i.caption, sizes: '(min-width: 900px) 560px, 100vw' })}</a>${cap(i.caption)}</figure>`).join('')}</div>` : empty('Noch keine Bilder in der Galerie');
    case 'video': return x.media ? `<figure><video controls playsinline preload="metadata" src="${e(c.src(x.media))}#t=0.1"></video>${cap(x.caption)}</figure>` : empty('Noch kein Video ausgewählt');
    case 'facts': return factsHtml(c.post, c) || empty('Fülle rechts die Tourdaten aus, dann erscheinen sie hier.');
    case 'gpx': { const g = x.media && c.gpx(x.media); return g ? gpxHtml(x, g, c) : empty(x.media ? 'Die Strecke wird geladen' : 'Noch keine GPX-Datei ausgewählt'); }
    case 'list': { const t = x.style === 'number' ? 'ol' : 'ul'; return x.items.length ? `${title(x.title)}<${t} class="li-${x.style}">${x.items.map(i => `<li>${x.style === 'check' ? icon('check') : ''}<span>${e(i)}</span></li>`).join('')}</${t}>` : empty('Noch keine Punkte in der Liste'); }
    case 'note': return x.title || x.html ? `<div class="note note-${x.kind}" role="note">${icon({ info: 'help', warn: 'note', tip: 'sun' }[x.kind])}<div>${x.title ? `<strong class="note-t">${e(x.title)}</strong>` : ''}<div class="rich">${rich(x.html, c)}</div></div></div>` : empty('Hinweis eingeben');
    case 'quote': return x.text ? `<blockquote><p>${br(x.text)}</p>${x.source ? `<cite>${e(x.source)}</cite>` : ''}</blockquote>` : empty('Zitat eingeben');
    case 'button': return x.text && (x.url || edit) ? btn(x.text, x.url, x.style, c) : empty('Beschriftung und Link-Ziel eingeben');
    case 'divider': return x.style === 'space' ? '<div class="gap"></div>' : x.style === 'line' ? '<hr>' : `<svg class="ridge" viewBox="0 0 1280 60" preserveAspectRatio="none" aria-hidden="true"><path d="${ridge(hash(b.id), 54, 48, .5).map((y, i) => `${i ? 'L' : 'M'}${i * 20} ${r1(y)}`).join('')}"/></svg>`;
    case 'faq': return x.items.length ? x.items.map(i => `<details><summary>${e(i.q)}</summary><p>${br(i.a)}</p></details>`).join('') : empty('Noch keine Fragen');
    case 'hero': { const h = c.first || edit ? 'h1' : 'h2'; return `<div class="hero hero-${x.height}${x.media ? ' has-img' : ''}">${x.media ? img(x.media, c, { lazy: false }) : scenery(4, '', { w: 1600, h: 800, hero: true })}<div class="hero-in"><${h}>${e(x.title)}</${h}>${x.text ? `<p>${br(x.text)}</p>` : ''}<div class="row">${x.btn ? btn(x.btn, x.url, 'sign', c) : ''}${x.btn2 ? btn(x.btn2, x.url2, 'line', c) : ''}</div></div></div>`; }
    case 'signpost': { const t = online(c.d, 'tour'); return `<div class="sp"><div class="sp-t">${title(x.title)}${x.text ? `<p>${br(x.text)}</p>` : ''}</div><nav class="signs" aria-label="Touren nach Aktivität">${c.d.settings.activities.map(a => { const n = t.filter(p => p.activity === a.key).length; return `<a class="sign" href="${c.up}touren/?aktivitaet=${a.key}">${icon(a.icon)}<span>${e(a.name)}</span><em>${n} <span class="sr">${n === 1 ? 'Tour' : 'Touren'}</span></em></a>`; }).join('')}</nav></div>`; }
    case 'posts': { const l = online(c.d, x.kind).filter(p => (!x.activity || p.activity === x.activity) && (!c.person || !p.guest_name)).slice(0, Number(x.count) + (x.layout === 'feature' ? 1 : 0)); return title(x.title) + (l.length ? cards(l, x.layout, c) : `<p class="ph">${icon('peak')}${edit ? 'Hier erscheinen die Einträge, sobald welche veröffentlicht sind.' : 'Hier ist noch nichts veröffentlicht. Die erste Tour kommt bestimmt.'}</p>`); }
    case 'traits': { const t = traitsHtml(c.person || c.d.profile, c); return t ? title(x.title) + t : empty('Fülle den Steckbrief aus, dann erscheinen die Daten hier.'); }
  }
  return '';
};
export const renderBlocks = (list, c) => `<div class="blocks">${list.map((b, i) => { const h = renderBlock(b, { ...c, first: !i }); return h && `<div class="b b-${b.type} w${b.w} bg-${b.bg} al-${b.align}">${h}</div>`; }).join('')}</div>`;

/* ---------- GPX ---------- */
export const dist = (a, b) => { const r = Math.PI / 180, h = Math.sin((b[0] - a[0]) * r / 2) ** 2 + Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.sin((b[1] - a[1]) * r / 2) ** 2; return 12742000 * Math.asin(Math.min(1, Math.sqrt(h))); };
const lo = a => a.reduce((x, y) => Math.min(x, y)), hi = a => a.reduce((x, y) => Math.max(x, y));
export const gpxStats = segs => {
  let d = 0, up = 0, down = 0; const eles = [];
  for (const s of segs) {
    const el = s.map(p => p[2]).filter(v => v !== null);
    for (const v of el) eles.push(v);
    for (let i = 1; i < s.length; i++) d += dist(s[i - 1], s[i]);
    // Leicht glätten und erst ab 3 m Unterschied zählen, sonst summiert sich Messrauschen.
    let anchor = null;
    for (let i = 0; i < el.length && el.length > 1; i++) {
      const r = Math.min(2, i, el.length - 1 - i); let v = 0;
      for (let k = i - r; k <= i + r; k++) v += el[k];
      v /= 2 * r + 1; anchor ??= v;
      if (Math.abs(v - anchor) >= 3 || i === el.length - 1) { if (v > anchor) up += v - anchor; else down += anchor - v; anchor = v; }
    }
  }
  const z = eles.length > 0;
  return { km: Math.round(d / 100) / 10, up: z ? Math.round(up) : null, down: z ? Math.round(down) : null, high: z ? Math.round(hi(eles)) : null, low: z ? Math.round(lo(eles)) : null };
};
/** Prüft eine Strecke, die als JSON kommt (auch aus fremder Hand). */
export const cleanGpx = g => {
  const ok = p => Array.isArray(p) && Number.isFinite(p[0]) && Number.isFinite(p[1]) && Math.abs(p[0]) <= 90 && Math.abs(p[1]) <= 180;
  let left = 6000;
  const segs = arr(g?.segs).slice(0, 200).map(s => arr(s).filter(ok).slice(0, Math.max(0, left)).map(p => { left--; return [p[0], p[1], Number.isFinite(p[2]) ? p[2] : null]; })).filter(s => s.length > 1);
  return segs.length ? { segs, wpts: arr(g.wpts).filter(ok).slice(0, 60).map(w => [w[0], w[1], clean(w[2], 60)]), stats: Object.fromEntries(['km', 'up', 'down', 'high', 'low'].map(k => [k, Number.isFinite(g.stats?.[k]) ? g.stats[k] : null])) } : null;
};
export const gpxFile = (g, name) => `<?xml version="1.0" encoding="UTF-8"?>\n<gpx version="1.1" creator="${e(name)}" xmlns="http://www.topografix.com/GPX/1/1">${g.wpts.map(w => `<wpt lat="${w[0]}" lon="${w[1]}"><name>${e(w[2])}</name></wpt>`).join('')}<trk>${g.segs.map(s => `<trkseg>${s.map(p => `<trkpt lat="${p[0]}" lon="${p[1]}">${p[2] === null ? '' : `<ele>${p[2]}</ele>`}</trkpt>`).join('')}</trkseg>`).join('')}</trk></gpx>\n`;
const shapeSvg = g => {
  const all = g.segs.flat(), la = all.map(p => p[0]), ln = all.map(p => p[1]), [a0, a1, o0, o1] = [lo(la), hi(la), lo(ln), hi(ln)];
  const k = Math.cos((a0 + a1) / 2 * Math.PI / 180), w = Math.max((o1 - o0) * k, 1e-6), h = Math.max(a1 - a0, 1e-6), f = Math.min(560 / w, 300 / h);
  const at = p => [r1((640 - w * f) / 2 + (p[1] - o0) * k * f), r1((380 - h * f) / 2 + (a1 - p[0]) * f)];
  const d = g.segs.map(s => s.map((p, i) => `${i ? 'L' : 'M'}${at(p).join(' ')}`).join('')).join(''), a = at(all[0]), z = at(all[all.length - 1]);
  return `<svg class="shape" viewBox="0 0 640 380" role="img" aria-label="Verlauf der Strecke, Norden ist oben"><path class="halo" d="${d}"/><path class="trk" d="${d}"/><circle class="end" cx="${z[0]}" cy="${z[1]}" r="7"/><circle class="start" cx="${a[0]}" cy="${a[1]}" r="7"/><circle class="pos" r="8" cx="-20" cy="-20"/></svg>`;
};
const profileSvg = g => {
  const pts = []; let x = 0;
  for (const s of g.segs) s.forEach((p, i) => { if (i) x += dist(s[i - 1], p); if (p[2] !== null) pts.push([x, p[2]]); });
  if (pts.length < 2 || x < 1) return '';
  const ys = pts.map(p => p[1]), [l, t] = [lo(ys), hi(ys)], st = [10, 20, 50, 100, 200, 250, 500, 1000].find(s => (t - l) / s <= 4) || 2000;
  const y0 = Math.floor(l / st) * st, y1 = Math.max(Math.ceil(t / st) * st, y0 + st), px = m => r1(52 + m / x * 736), py = m => r1(200 - (m - y0) / (y1 - y0) * 180);
  let grid = '';
  for (let v = y0; v <= y1; v += st) grid += `<path class="grid" d="M52 ${py(v)}H788"/><text x="44" y="${py(v) + 4}" text-anchor="end">${nf(v)}</text>`;
  const ks = [.5, 1, 2, 5, 10, 20, 50, 100].find(s => x / 1000 / s <= 8) || 200;
  for (let v = 0; v <= x / 1000; v += ks) grid += `<text x="${px(v * 1000)}" y="220" text-anchor="${v ? 'middle' : 'start'}">${km(v)}${v ? '' : ' km'}</text>`;
  const d = pts.map((p, i) => `${i ? 'L' : 'M'}${px(p[0])} ${py(p[1])}`).join('');
  return `<svg class="profile" viewBox="0 0 800 228" role="img" aria-label="Höhenprofil: von ${nf(l)} bis ${nf(t)} Meter über ${nf(x / 1000, 1)} Kilometer">${grid}<path class="area" d="${d}V200H${px(pts[0][0])}z"/><path class="trk" d="${d}"/><path class="cur" d="M-9 14V200"/><circle class="pos" r="6" cx="-20" cy="-20"/></svg>`;
};
const gpxHtml = (x, g, c) => {
  const s = g.stats, p = profileSvg(g);
  return `<div class="gpx" data-gpx="${e(JSON.stringify({ segs: g.segs, wpts: g.wpts }))}"><div class="gpx-head">${x.title ? `<h2>${e(x.title)}</h2>` : ''}<p class="mini"><span>${icon('way')}${nf(s.km, 1)} km</span>${s.up !== null ? `<span>${icon('up')}${nf(s.up)} hm</span><span>${icon('down')}${nf(s.down)} hm</span><span>${icon('peak')}${nf(s.high)} m</span>` : ''}</p></div><div class="gpx-map">${shapeSvg(g)}<div class="gpx-ask"><button type="button" class="btn btn-accent gpx-load">${icon('map')}Karte laden</button><p>Die Karte kommt von OpenTopoMap und OpenStreetMap. Beim Laden wird deine IP-Adresse dorthin übertragen. <a href="${c.up}datenschutz/">Datenschutz</a></p></div></div>${p}${p ? '<p class="gpx-read" aria-live="off">Fahre mit Maus oder Finger über das Profil, um Höhe und Kilometer zu sehen.</p>' : ''}${x.download ? `<p><a class="btn btn-line" href="${c.up}medien/${x.media}.gpx" download="tour.gpx">${icon('save')}GPX herunterladen</a></p>` : ''}</div>`;
};
