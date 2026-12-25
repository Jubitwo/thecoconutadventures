/* Dateien im Browser vorbereiten: Bilder verkleinern, Videos prüfen, GPX einlesen. Entfernt dabei Aufnahmeort und andere Zusatzdaten. */
import { clean, cleanGpx, gpxStats, num, VIDEO_MAX } from './kern.js';

const VIDEO_BYTES = 25e6;
export const newId = () => Array.from(crypto.getRandomValues(new Uint8Array(12)), b => b.toString(16).padStart(2, '0')).join('');

/* ---------- Bilder ---------- */
const decode = async blob => {
  try { return await createImageBitmap(blob, { imageOrientation: 'from-image' }); } catch { /* ältere Browser: über ein Bildelement */ }
  const u = URL.createObjectURL(blob), i = new Image();
  try { i.src = u; await i.decode(); return i; } catch { throw new Error('Dieses Bild lässt sich nicht lesen. Nimm JPG, PNG oder WebP.'); } finally { setTimeout(() => URL.revokeObjectURL(u), 1000); }
};
const draw = (src, max, type, q) => new Promise((ok, no) => {
  const w = src.naturalWidth || src.width, h = src.naturalHeight || src.height, f = Math.min(1, max / Math.max(w, h)), c = document.createElement('canvas');
  c.width = Math.max(1, Math.round(w * f)); c.height = Math.max(1, Math.round(h * f));
  const x = c.getContext('2d');
  x.imageSmoothingQuality = 'high';
  if (type === 'image/jpeg') { x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); }
  x.drawImage(src, 0, 0, c.width, c.height);
  c.toBlob(b => (b ? ok({ blob: b, w: c.width, h: c.height, canvas: c }) : no(new Error('Das Bild ließ sich nicht verkleinern.'))), type, q);
});
const seeThrough = c => { const s = document.createElement('canvas'); s.width = s.height = 64; const x = s.getContext('2d', { willReadFrequently: true }); x.drawImage(c, 0, 0, 64, 64); const d = x.getImageData(0, 0, 64, 64).data; for (let i = 3; i < d.length; i += 4) if (d[i] < 250) return true; return false; };
/** Ergebnis: { info, files: { Endung: Blob } } */
export const prepareImage = async (blob, max = 2000) => {
  if (blob.size > 40e6) throw new Error('Das Bild ist zu groß (höchstens 40 MB).');
  const src = await decode(blob);
  // Nur Bilder mit durchsichtigen Stellen (Logos) bleiben PNG.
  let png = false;
  if (blob.type !== 'image/jpeg') png = seeThrough((await draw(src, 400, 'image/png')).canvas);
  const [type, ext] = png ? ['image/png', 'png'] : ['image/jpeg', 'jpg'];
  const big = await draw(src, png ? 1000 : max, type, .8), small = await draw(src, 760, type, .76);
  src.close?.();
  return { info: { type: 'image', ext, w: big.w, h: big.h }, files: { [`.${ext}`]: big.blob, [`-s.${ext}`]: small.blob } };
};

/* ---------- Kurzvideos ---------- */
export const prepareVideo = async file => {
  if (file.size > VIDEO_BYTES) throw new Error('Das Video ist zu groß (höchstens 25 MB). Kürze es oder speichere es in kleinerer Auflösung.');
  const buf = new Uint8Array(await file.arrayBuffer()), v = new DataView(buf.buffer);
  const bad = (t = 'Dieses Videoformat wird nicht unterstützt. Nimm MP4 oder MOV, zum Beispiel direkt vom Handy.') => { throw new Error(t); };
  let seconds = 0, moov = false, video = false;
  const name = p => String.fromCharCode(...buf.subarray(p + 4, p + 8));
  const walk = (pos, end, depth) => {
    for (let n = 0; pos + 8 <= end;) {
      if (++n > 2000 || depth > 6) bad();
      let len = v.getUint32(pos), h = 8;
      const t = name(pos);
      if (len === 1 && pos + 16 <= end) { len = v.getUint32(pos + 8) * 4294967296 + v.getUint32(pos + 12); h = 16; } else if (len === 0) len = end - pos;
      if (len < h || pos + len > end) bad('Das Video ist unvollständig oder beschädigt.');
      if (t === 'moof' || t === 'mvex') bad('Bei diesem Video lässt sich die Länge nicht prüfen. Exportiere es bitte als normales MP4.');
      if (t === 'moov') moov = true;
      if (['udta', 'meta', 'uuid'].includes(t)) { buf.set([0x66, 0x72, 0x65, 0x65], pos + 4); buf.fill(0, pos + h, pos + len); } // Aufnahmeort und Gerät: durch Leerraum ersetzen
      else if (['moov', 'trak', 'mdia'].includes(t)) walk(pos + h, pos + len, depth + 1);
      else if (t === 'mvhd' || t === 'mdhd') { const p = pos + h, long = buf[p] === 1; if (len - h < (long ? 32 : 20)) bad(); const scale = v.getUint32(p + (long ? 20 : 12)), d = long ? v.getUint32(p + 24) * 4294967296 + v.getUint32(p + 28) : v.getUint32(p + 16); if (scale) seconds = Math.max(seconds, d / scale); }
      else if (t === 'hdlr' && len - h >= 12 && name(pos + h + 4) === 'vide') video = true;
      pos += len;
    }
  };
  walk(0, buf.length, 0);
  if (!moov || !video || !seconds) bad();
  if (seconds > VIDEO_MAX + .5) throw new Error(`Das Video dauert ${Math.round(seconds)} Sekunden. Erlaubt sind höchstens ${VIDEO_MAX}. Kürze es zuerst, zum Beispiel in der Fotos-App.`);
  return { info: { type: 'video', ext: 'mp4', seconds: Math.round(seconds * 10) / 10 }, files: { '.mp4': new Blob([buf], { type: 'video/mp4' }) } };
};

/* ---------- GPX ---------- */
/** Vereinfacht nach Douglas und Peucker, mit Lage und Höhe. */
const simplify = (p, tol) => {
  if (p.length < 3) return p;
  const k = Math.cos(p[0][0] * Math.PI / 180) * 111320, q = p.map(a => [a[1] * k, a[0] * 110574, a[2] ?? 0]), keep = new Uint8Array(p.length), stack = [[0, p.length - 1]];
  keep[0] = keep[p.length - 1] = 1;
  while (stack.length) {
    const [a, b] = stack.pop(), [ax, ay, az] = q[a], dx = q[b][0] - ax, dy = q[b][1] - ay, dz = q[b][2] - az, len = dx * dx + dy * dy + dz * dz;
    let max = -1, at = 0;
    for (let i = a + 1; i < b; i++) { const x = q[i][0] - ax, y = q[i][1] - ay, z = q[i][2] - az, t = len ? Math.max(0, Math.min(1, (x * dx + y * dy + z * dz) / len)) : 0, d = (x - t * dx) ** 2 + (y - t * dy) ** 2 + (z - t * dz) ** 2; if (d > max) { max = d; at = i; } }
    if (max > tol * tol) { keep[at] = 1; stack.push([a, at], [at, b]); }
  }
  return p.filter((_, i) => keep[i]);
};
/** Übernimmt nur Lage, Höhe und Wegpunktnamen. Uhrzeiten, Puls und Ähnliches fallen weg. */
export const parseGpx = text => {
  if (/<!DOCTYPE|<!ENTITY/i.test(text)) throw new Error('Diese GPX-Datei enthält nicht erlaubte Zusätze.');
  const x = new DOMParser().parseFromString(text, 'application/xml');
  if (x.getElementsByTagName('parsererror').length || x.documentElement.localName !== 'gpx') throw new Error('Das ist keine gültige GPX-Datei. Exportiere die Tour noch einmal, zum Beispiel aus Komoot, Garmin oder Strava.');
  const all = (n, t) => [...n.getElementsByTagNameNS('*', t)], num1 = s => (s === null || s.trim() === '' ? NaN : Number(s));
  const pt = n => { const la = num1(n.getAttribute('lat')), lo = num1(n.getAttribute('lon')), el = [...n.children].find(c => c.localName === 'ele'), z = el ? num1(el.textContent) : NaN; return Math.abs(la) <= 90 && Math.abs(lo) <= 180 ? [la, lo, z > -500 && z < 9000 ? z : null] : null; };
  const segs = [...all(x, 'trkseg').map(s => all(s, 'trkpt')), ...all(x, 'rte').map(r => all(r, 'rtept'))].map(s => s.map(pt).filter(Boolean)).filter(s => s.length > 1);
  if (!segs.length) throw new Error('In dieser GPX-Datei steckt keine Strecke.');
  if (segs.reduce((n, s) => n + s.length, 0) > 300000) throw new Error('Die GPX-Datei enthält zu viele Punkte.');
  let tol = 3, thin;
  do { thin = segs.map(s => simplify(s, tol)); tol *= 1.8; } while (thin.reduce((n, s) => n + s.length, 0) > 3000 && tol < 2000);
  const r = (v, d) => Math.round(v * 10 ** d) / 10 ** d;
  return cleanGpx({ stats: gpxStats(segs), segs: thin.map(s => s.map(p => [r(p[0], 6), r(p[1], 6), p[2] === null ? null : r(p[2], 1)])), wpts: all(x, 'wpt').map(n => [pt(n), clean([...n.children].find(c => c.localName === 'name')?.textContent ?? '', 60)]).filter(w => w[0]).map(([p, n]) => [r(p[0], 6), r(p[1], 6), n]) });
};
export const prepareGpx = async file => {
  if (file.size > 25e6) throw new Error('Die GPX-Datei ist zu groß (höchstens 25 MB).');
  const g = parseGpx(await file.text());
  return { gpx: g, info: { type: 'gpx', ext: 'json', stats: g.stats }, files: { '.json': new Blob([JSON.stringify(g)], { type: 'application/json' }) } };
};
export const gpxText = s => `${num(s.km, 1)} km${s.up === null ? ', ohne Höhenangaben' : `, ${num(s.up)} hm bergauf, höchster Punkt ${num(s.high)} m`}`;

export const toB64 = async blob => { const b = new Uint8Array(await blob.arrayBuffer()); let s = ''; for (let i = 0; i < b.length; i += 32768) s += String.fromCharCode(...b.subarray(i, i + 32768)); return btoa(s); };
export const fromB64 = (s, type) => { const b = atob(s), u = new Uint8Array(b.length); for (let i = 0; i < b.length; i++) u[i] = b.charCodeAt(i); return new Blob([u], { type }); };
