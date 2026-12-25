/* Tour vorschlagen: macht aus den Eingaben eine Datei zum Verschicken. Sendet selbst nichts. */
import { clean, slugify, icon, num, SCALES } from './kern.js';
import { prepareImage, prepareGpx, gpxText, toB64 } from './medien.js';

const f = document.getElementById('vorschlag'), done = document.getElementById('fertig'), err = document.getElementById('fehler');
const $ = id => document.getElementById(id);
const el = f.elements;
let gpx = null, pics = [], busy = 0, url = '', dirty = false;
const MAX_PICS = 6;

const fail = (text, field) => { err.textContent = text; err.hidden = false; (field || err).scrollIntoView({ block: 'center' }); field?.focus(); };
f.addEventListener('input', () => { dirty = true; err.hidden = true; });
window.addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });

el.activity.addEventListener('change', () => {
  const s = SCALES[el.activity.selectedOptions[0].dataset.scale], box = $('skala');
  box.hidden = !s;
  box.querySelector('span').textContent = s?.[0] || '';
  el.scale.replaceChildren(new Option('Keine Angabe', ''), ...(s?.[1] || []).map(x => new Option(x, x)));
});

$('gpx').addEventListener('change', async e => {
  const file = e.target.files[0], out = $('gpx-info');
  if (!file) return;
  busy++;
  try {
    gpx = (await prepareGpx(file)).gpx;
    for (const k of ['km', 'up', 'down', 'high']) if (gpx.stats[k] !== null) el[k].value = num(gpx.stats[k], k === 'km' ? 1 : 0).replace(/\./g, '');
    const b = document.createElement('button');
    b.type = 'button'; b.className = 'link'; b.textContent = 'Entfernen';
    b.addEventListener('click', () => { gpx = null; out.replaceChildren(); });
    const p = document.createElement('p');
    p.append(`Strecke gelesen: ${gpxText(gpx.stats)}. `, b);
    out.replaceChildren(p);
    dirty = true;
  } catch (x) { fail(x.message); }
  busy--; e.target.value = '';
});

const list = () => $('liste').replaceChildren(...pics.map(p => {
  const li = document.createElement('li'), img = new Image(), cap = document.createElement('input'), b = document.createElement('button');
  img.src = p.url; img.alt = '';
  cap.value = p.caption; cap.placeholder = 'Bildunterschrift'; cap.maxLength = 200; cap.setAttribute('aria-label', 'Bildunterschrift');
  cap.addEventListener('input', () => { p.caption = cap.value; });
  b.type = 'button'; b.className = 'ico'; b.innerHTML = icon('trash'); b.setAttribute('aria-label', 'Bild entfernen');
  b.addEventListener('click', () => { URL.revokeObjectURL(p.url); pics = pics.filter(q => q !== p); list(); });
  li.append(img, cap, b);
  return li;
}));
$('bilder').addEventListener('change', async e => {
  const files = [...e.target.files], text = e.target.previousElementSibling;
  busy++; e.target.disabled = true;
  for (const [i, file] of files.entries()) {
    if (pics.length >= MAX_PICS) { fail(`Mehr als ${MAX_PICS} Bilder passen nicht in eine E-Mail.`); break; }
    text.textContent = `Bild ${i + 1} von ${files.length} wird verkleinert`;
    try { const r = await prepareImage(file, 1600), blob = Object.values(r.files)[0]; pics.push({ blob, url: URL.createObjectURL(blob), caption: '' }); dirty = true; list(); } catch (x) { fail(x.message); }
  }
  text.textContent = 'Bilder wählen'; e.target.value = ''; e.target.disabled = false; busy--;
});

f.addEventListener('submit', async e => {
  e.preventDefault();
  if (busy) return fail('Eine Datei wird noch vorbereitet. Bitte warte kurz.');
  if (!el.title.value.trim()) return fail('Bitte gib der Tour einen Namen.', el.title);
  if (!el.activity.value) return fail('Bitte wähle eine Aktivität.', el.activity);
  if (!el.text.value.trim() && !gpx && !pics.length) return fail('Bitte erzähle etwas über die Tour oder füge GPX oder Bilder hinzu.', el.text);
  if (!el.consent.checked) return fail('Bitte bestätige noch den Haken über dem Knopf.', el.consent);
  const v = k => clean(el[k].value, 200), title = v('title');
  const data = {
    art: 'coconut-tour', version: 1,
    meta: { title, activity: v('activity'), region: v('region'), guest_name: v('guest_name'), km: v('km'), high: v('high'), up: v('up'), down: v('down'), minutes: (parseInt(v('h'), 10) || 0) * 60 + (parseInt(v('m'), 10) || 0), difficulty: v('difficulty'), scale: v('scale'), dog: v('dog'), seasons: [...f.querySelectorAll('[name=seasons]:checked')].map(x => x.value) },
    text: clean(el.text.value, 8000, true), hinweise: clean(el.warn.value, 2000, true), gpx,
    bilder: await Promise.all(pics.map(async p => ({ typ: p.blob.type, daten: await toB64(p.blob), text: clean(p.caption) }))),
  };
  // Als .txt, weil manche Handys und E-Mail-Programme andere Endungen nicht teilen oder anhängen.
  const file = new File([JSON.stringify(data)], `tour-${slugify(title)}.txt`, { type: 'text/plain' });
  if (url) URL.revokeObjectURL(url);
  url = URL.createObjectURL(file);
  const a = $('laden'); a.href = url; a.download = file.name;
  $('groesse').textContent = `Deine Datei heißt „${file.name}“ und ist ${file.size < 1e5 ? 'unter 0,1' : num(file.size / 1e6, 1)} MB groß.`;
  $('mail').href = `mailto:${f.dataset.mail}?subject=${encodeURIComponent(`Tourvorschlag: ${title}`)}&body=${encodeURIComponent(`Hallo,\r\n\r\nhier kommt mein Tourvorschlag. Die Datei „${file.name}“ hängt an.\r\n`)}`;
  const share = $('teilen');
  share.hidden = !(navigator.canShare?.({ files: [file] }) && matchMedia('(pointer: coarse)').matches);
  share.onclick = () => navigator.share({ files: [file], title: `Tourvorschlag: ${title}` }).catch(() => {});
  f.hidden = true; done.hidden = false; done.scrollIntoView({ block: 'start' }); done.focus({ preventScroll: true });
});
$('laden').addEventListener('click', () => { dirty = false; });
$('zurueck').addEventListener('click', () => { done.hidden = true; f.hidden = false; f.scrollIntoView(); });
