/* Öffnet eine Vorschlag-Datei. Sie kommt aus fremder Hand: alles wird geprüft, Bilder werden neu berechnet. */
import { clean, cleanGpx, cleanPost, e, makeBlock } from './kern.js';
import { prepareImage, fromB64, newId } from './medien.js';

const wrong = () => new Error('Das ist keine Vorschlag-Datei von dieser Seite, oder sie wurde unterwegs beschädigt.');
/** Ergebnis: { meta, blocks, media: [{ id, info, files, gpx }], skipped } */
export const readSuggestion = async (file, settings) => {
  if (file.size > 60e6) throw wrong();
  let j;
  try { j = JSON.parse(await file.text()); } catch { throw wrong(); }
  if (j?.art !== 'coconut-tour' || typeof j.meta !== 'object' || !j.meta) throw wrong();
  const media = [], images = [];
  let skipped = 0;
  const gpx = j.gpx ? cleanGpx(j.gpx) : null;
  if (gpx) media.push({ id: newId(), info: { type: 'gpx', ext: 'json', stats: gpx.stats }, files: { '.json': new Blob([JSON.stringify(gpx)], { type: 'application/json' }) }, gpx });
  for (const b of (Array.isArray(j.bilder) ? j.bilder : []).slice(0, 12)) {
    try {
      const type = ['image/jpeg', 'image/png'].includes(b.typ) ? b.typ : 'image/jpeg', r = await prepareImage(fromB64(b.daten, type)), id = newId();
      media.push({ id, ...r });
      images.push({ media: id, caption: clean(b.text, 200) });
    } catch { skipped++; }
  }
  const html = t => clean(t, 8000, true).split(/\n{2,}/).filter(Boolean).map(p => `<p>${e(p).replace(/\n/g, '<br>')}</p>`).join('');
  const cover = images[0]?.media || '', infos = Object.fromEntries(media.map(m => [m.id, m.info]));
  const blocks = [makeBlock('facts')], text = html(j.text ?? ''), warn = html(j.hinweise ?? '');
  if (text) blocks.push(makeBlock('text', { html: text }));
  if (warn) blocks.push(makeBlock('note', { kind: 'warn', title: 'Achtung', html: warn }));
  if (gpx) blocks.push(makeBlock('gpx', { media: media[0].id }));
  if (images.length === 1) blocks.push(makeBlock('image', { media: cover, caption: images[0].caption }));
  if (images.length > 1) blocks.push(makeBlock('gallery', { images }));
  const meta = cleanPost({ ...j.meta, cover }, 'tour', settings, infos);
  meta.guest_name ||= 'Anonym';
  return { meta, blocks, media, skipped };
};
