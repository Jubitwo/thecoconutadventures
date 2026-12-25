// Erzeugt alle Seiten neu aus inhalte/inhalte.json. Nötig nach Änderungen am Programm: node werkzeuge/bauen.mjs
import { readFileSync, writeFileSync, mkdirSync, existsSync, readdirSync, rmSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { cleanGpx } from '../assets/js/kern.js';
import { build, isGenerated } from '../assets/js/seiten.js';

const root = process.argv[2] || join(dirname(fileURLToPath(import.meta.url)), '..');
const raw = JSON.parse(readFileSync(join(root, 'inhalte/inhalte.json'), 'utf8'));
const { files, data } = build(raw, id => { const f = join(root, `medien/${id}.json`); return existsSync(f) ? cleanGpx(JSON.parse(readFileSync(f, 'utf8'))) : null; });
const slugs = data.pages.map(p => p.slug);
const walk = d => readdirSync(join(root, d), { withFileTypes: true }).flatMap(x => (['.git', 'hintergrund', 'node_modules', 'assets'].includes(x.name) ? [] : x.isDirectory() ? walk(join(d, x.name)) : [join(d, x.name)]));
for (const f of walk('.')) if (/\.(html|xml|gpx)$/.test(f) && !files.has(f) && isGenerated(f, slugs)) rmSync(join(root, f));
for (const [f, t] of files) { mkdirSync(dirname(join(root, f)), { recursive: true }); writeFileSync(join(root, f), t); }
writeFileSync(join(root, 'inhalte/inhalte.json'), `${JSON.stringify(data, null, 1)}\n`);
console.log(`${files.size} Dateien erzeugt`);
