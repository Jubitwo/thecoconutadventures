// Prüft Formular, Verwaltung und Baukasten im Browser. GitHub wird dabei durch ein lokales Git-Repository ersetzt.
// Aufruf: node werkzeuge/pruefen-browser.mjs   (braucht Playwright mit Chromium und Git)
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { cpSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { tmpdir } from 'node:os';
import { dirname, extname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const { chromium } = createRequire(import.meta.url)('playwright');
const root = join(dirname(fileURLToPath(import.meta.url)), '..'), dir = mkdtempSync(join(tmpdir(), 'coconut-')), repo = join(dir, 'thecoconutadventures'), shots = process.env.BILDER || join(dir, 'bilder');
mkdirSync(shots, { recursive: true });
cpSync(root, repo, { recursive: true, filter: p => !/\/(\.git|hintergrund|node_modules)(\/|$)/.test(p) });
const git = (args, input) => execFileSync('git', ['-C', repo, '-c', 'user.name=Test', '-c', 'user.email=test@example.org', ...args], { input, maxBuffer: 1e9 });
const line = (...a) => git(...a).toString().trim();
git(['init', '-q', '-b', 'main']); git(['add', '-A']); git(['commit', '-qm', 'Start']);

const TYPES = { '.html': 'text/html', '.js': 'text/javascript', '.css': 'text/css', '.svg': 'image/svg+xml', '.json': 'application/json', '.jpg': 'image/jpeg', '.png': 'image/png', '.mp4': 'video/mp4', '.woff2': 'font/woff2', '.xml': 'application/xml' };
const server = createServer((q, r) => {
  let f = join(dir, decodeURIComponent(new URL(q.url, 'http://x').pathname));
  if (existsSync(f) && statSync(f).isDirectory()) f = join(f, 'index.html');
  const ok = existsSync(f);
  r.writeHead(ok ? 200 : 404, { 'Content-Type': TYPES[extname(ok ? f : 'x.html')] || 'application/octet-stream', 'Cache-Control': 'no-store' });
  r.end(readFileSync(ok ? f : join(repo, '404.html')));
}).listen(0);
await new Promise(ok => server.once('listening', ok));
const base = `http://localhost:${server.address().port}/thecoconutadventures/`;

const TOKEN = 'github_pat_test_0123456789abcdef';
const api = async route => {
  const q = route.request(), u = new URL(q.url()).pathname.replace('/repos/jubitwo/thecoconutadventures', ''), b = q.postDataJSON(), cors = { 'access-control-allow-origin': '*', 'access-control-allow-headers': '*', 'access-control-allow-methods': '*' };
  const send = (json, status = 200) => route.fulfill({ status, headers: cors, json });
  if (q.method() === 'OPTIONS') return route.fulfill({ status: 204, headers: cors });
  if (q.headers().authorization !== `Bearer ${TOKEN}`) return send({ message: 'Bad credentials' }, 401);
  let m;
  if (u === '/git/ref/heads/main') return send({ object: { sha: line(['rev-parse', 'main']) } });
  if ((m = /^\/git\/commits\/(\w+)$/.exec(u))) return send({ tree: { sha: line(['rev-parse', `${m[1]}^{tree}`]) } });
  if ((m = /^\/git\/trees\/(\w+)$/.exec(u))) return send({ truncated: false, tree: line(['ls-tree', '-r', m[1]]).split('\n').map(l => { const [, type, sha, path] = /^\d+ (\w+) (\w+)\t(.+)$/.exec(l); return { type, sha, path }; }) });
  if ((m = /^\/git\/blobs\/(\w+)$/.exec(u))) return send({ content: git(['cat-file', 'blob', m[1]]).toString('base64').replace(/.{60}/g, '$&\n') });
  if (u === '/git/blobs') return send({ sha: line(['hash-object', '-w', '--stdin'], Buffer.from(b.content, b.encoding === 'base64' ? 'base64' : 'utf8')) }, 201);
  if (u === '/git/trees') {
    git(['read-tree', b.base_tree]);
    for (const x of b.tree) { if (x.sha === null) git(['update-index', '--force-remove', x.path]); else git(['update-index', '--add', '--cacheinfo', `100644,${x.sha || line(['hash-object', '-w', '--stdin'], x.content)},${x.path}`]); }
    return send({ sha: line(['write-tree']) }, 201);
  }
  if (u === '/git/commits') return send({ sha: line(['commit-tree', b.tree, '-p', b.parents[0], '-m', b.message]) }, 201);
  if (u === '/git/refs/heads/main') {
    if (line(['merge-base', b.sha, 'main']) !== line(['rev-parse', 'main'])) return send({ message: 'Update is not a fast forward' }, 422);
    git(['reset', '-q', '--hard', b.sha]); git(['clean', '-qfd']);
    return send({});
  }
  return send({ message: 'Not Found' }, 404);
};

let bad = 0, n = 0;
const check = (name, ok, extra = '') => { n++; if (!ok) bad++; console.log(`${ok ? 'ok    ' : 'FEHLER'} ${name}${ok ? '' : ` ${extra}`}`); };
const inhalte = () => JSON.parse(readFileSync(join(repo, 'inhalte/inhalte.json'), 'utf8'));
const browser = await chromium.launch();
const open = async (o = {}) => {
  const c = await browser.newContext({ viewport: { width: 1360, height: 900 }, locale: 'de-DE', acceptDownloads: true, ...o }), p = await c.newPage();
  await c.route(/api\.github\.com/, api);
  await c.route(/opentopomap|openstreetmap/, r => r.abort());
  p.on('pageerror', x => check('kein Programmfehler', false, x.message));
  p.on('console', m => { if (m.type() === 'error' && !/ERR_FAILED|404|401/.test(m.text())) check('keine Fehlermeldung in der Konsole', false, m.text()); });
  p.on('dialog', d => d.accept());
  return p;
};
const shot = (p, name, fullPage = true) => p.screenshot({ path: join(shots, `${name}.png`), fullPage });

/* Testdaten */
const gpx = `<?xml version="1.0"?><gpx xmlns="http://www.topografix.com/GPX/1/1"><wpt lat="47.55" lon="9.95"><name>Hütte &lt;b&gt;</name></wpt><trk><trkseg>${Array.from({ length: 200 }, (_, i) => `<trkpt lat="${47.5 + i * 0.0005}" lon="${9.9 + Math.sin(i / 20) * 0.01}"><ele>${800 + 600 * Math.sin(i / 200 * Math.PI)}</ele><time>2026-07-01T08:00:00Z</time></trkpt>`).join('')}</trkseg></trk></gpx>`;
writeFileSync(join(dir, 'runde.gpx'), gpx);
const maker = await open();
const pics = await maker.evaluate(() => ['#4a7', '#a74', '#47a'].map(c => { const k = document.createElement('canvas'); k.width = 2400; k.height = 1600; const x = k.getContext('2d'); x.fillStyle = c; x.fillRect(0, 0, 2400, 1600); x.fillStyle = '#fff'; x.beginPath(); x.moveTo(200, 1500); x.lineTo(1200, 300); x.lineTo(2200, 1500); x.fill(); return k.toDataURL('image/jpeg').split(',')[1]; }));
// Zusatzdaten einbauen, die beim Verkleinern verschwinden müssen.
const files = pics.map((b, i) => { const j = Buffer.from(b, 'base64'), t = Buffer.from('Exif\0\0GPSGEHEIM'), f = join(dir, `bild${i}.jpg`); writeFileSync(f, Buffer.concat([j.subarray(0, 2), Buffer.from([0xFF, 0xE1, 0, t.length + 2]), t, j.subarray(2)])); return f; });
await maker.context().close();

/* Öffentliche Seiten und Formular */
const visit = await open();
await visit.goto(base); await shot(visit, 'start');
check('Startseite zeigt Titel', await visit.locator('h1').innerText().then(t => /Raus/.test(t)));
for (const x of ['touren', 'steckbrief', 'hilfe', 'impressum', 'datenschutz', 'vorschlagen']) { const r = await visit.goto(`${base}${x}/`); check(`Seite ${x} lädt`, r.status() === 200); }
await visit.fill('[name=title]', 'Runde <b>am</b> See'); await visit.selectOption('[name=activity]', 'mtb');
await visit.fill('[name=text]', 'Erster Absatz <script>alert(1)</script>\n\nZweiter Absatz'); await visit.fill('[name=warn]', 'Nasse Wurzeln');
await visit.setInputFiles('#gpx', join(dir, 'runde.gpx')); await visit.waitForSelector('#gpx-info p');
check('GPX füllt Strecke und Höhenmeter', await visit.inputValue('[name=km]') !== '' && await visit.inputValue('[name=up]') !== '');
await visit.setInputFiles('#bilder', files.slice(0, 2)); await visit.waitForFunction(() => document.querySelectorAll('#liste li').length === 2);
await visit.fill('#liste li:first-child input', 'Der Gipfel');
await visit.fill('[name=guest_name]', 'Gämse 7'); await visit.fill('[name=h]', '2'); await visit.fill('[name=m]', '30');
await visit.click('#vorschlag button.btn-accent'); check('Ohne Zustimmung keine Datei', await visit.isVisible('#fehler'));
await visit.check('[name=consent]'); await shot(visit, 'formular'); await visit.click('#vorschlag button.btn-accent'); await visit.waitForSelector('#fertig:not([hidden])');
await shot(visit, 'formular-fertig');
check('E-Mail-Knopf geht an die eingestellte Adresse', (await visit.getAttribute('#mail', 'href')).startsWith(`mailto:${inhalte().settings.tour_mail}?subject=Tourvorschlag`));
const [dl] = await Promise.all([visit.waitForEvent('download'), visit.click('#laden')]), tip = join(dir, 'tipp.txt');
await dl.saveAs(tip);
const raw = readFileSync(tip, 'utf8'), sent = JSON.parse(raw);
check('Datei enthält Tour, GPX und Bilder', sent.gpx.segs.length === 1 && sent.bilder.length === 2 && sent.meta.minutes === 150);
check('Aufnahmeort und Uhrzeiten sind weg', !sent.bilder.some(b => Buffer.from(b.daten, 'base64').includes('GEHEIM')) && !raw.includes('2026-07-01'));
await visit.context().close();

/* Verwaltung */
const a = await open();
await a.goto(`${base}admin/`); await shot(a, 'einrichten');
const setup = async (t, p1, p2) => { await a.fill('[name=token]', t); await a.fill('[name=pw]', p1); await a.fill('[name=pw2]', p2); await a.click('form button'); };
await setup('github_pat_falsch_0123456789', 'berge und seen', 'berge und seen'); await a.waitForSelector('.err:not([hidden])');
check('Falscher Schlüssel wird abgelehnt', /kennt diesen Schlüssel nicht/.test(await a.innerText('.err')));
await setup(TOKEN, 'berge und seen', 'berge und seen'); await a.waitForSelector('.tiles');
check('Schlüssel liegt nur verschlüsselt auf dem Gerät', !(await a.evaluate(() => JSON.stringify({ ...localStorage, ...sessionStorage }))).includes('github_pat'));
await a.reload(); await a.fill('[name=pw]', 'falsch falsch'); await a.click('form button'); await a.waitForSelector('.err:not([hidden])');
check('Falsches Passwort öffnet nicht', /stimmt nicht/.test(await a.innerText('.err')));
await a.fill('[name=pw]', 'berge und seen'); await a.click('form button'); await a.waitForSelector('.tiles'); await shot(a, 'uebersicht');

const press = async (name, wait) => { await a.evaluate(() => { document.querySelector('.ed-toast').className = 'ed-toast'; }); await a.click(`.ed-save button:has-text("${name}")`); await a.waitForFunction(t => document.querySelector('.ed-toast.on')?.textContent.includes(t), wait); };
await a.setInputFiles('#vorschlag', tip); await a.waitForSelector('.ed-top');
check('Vorschlag öffnet im Baukasten', await a.innerText('.ed-name h1') === 'Runde <b>am</b> See' && await a.locator('.eb').count() === 5, String(await a.locator('.eb').count()));
check('Fremder Text wird nie ausgeführt', await a.locator('.eb script').count() === 0);
await a.waitForFunction(() => [...document.querySelectorAll('.eb img')].every(i => i.complete && i.naturalWidth)); await shot(a, 'baukasten-vorschlag', false);
await press('Entwurf speichern', 'Gespeichert');
check('Entwurf ist nicht öffentlich', inhalte().posts.length === 1 && !existsSync(join(repo, 'tour')));
await press('Veröffentlichen', 'Veröffentlicht');
const slug = inhalte().posts[0].slug, post = () => readFileSync(join(repo, `tour/${slug}/index.html`), 'utf8');
check('Tour ist veröffentlicht und nennt das Pseudonym', post().includes('Gämse 7 (Gast)') && !post().includes('<script>alert'));
check('GPX liegt zum Herunterladen bereit', /<trkpt/.test(readFileSync(join(repo, `medien/${inhalte().posts[0].blocks.find(b => b.type === 'gpx').data.media}.gpx`), 'utf8')));

// Baustein ziehen, ändern, rückgängig, wieder speichern
const from = a.locator('.ed-types [data-type=heading]'), to = a.locator('.eb').nth(1);
await to.scrollIntoViewIfNeeded(); const f = await from.boundingBox(), t = await to.boundingBox();
await a.mouse.move(f.x + 20, f.y + 20); await a.mouse.down(); await a.mouse.move(f.x + 60, f.y + 40, { steps: 5 }); await a.mouse.move(t.x + 200, t.y + 6, { steps: 15 }); await a.waitForTimeout(250); await a.mouse.up();
await a.waitForFunction(() => document.querySelectorAll('.eb').length === 6);
await a.fill('.ed-side input', 'So läuft es'); await a.waitForTimeout(700);
await a.click('.ed-side .ed-ph button');
const gal = a.locator('.eb', { has: a.locator('.b-gallery') }); await gal.click({ position: { x: 5, y: 5 } }); await gal.locator('[aria-label=Entfernen]').click();
await a.fill('.ed-side input', 'Runde am See');
await press('Änderungen speichern', 'Gespeichert');
const count = () => line(['ls-files', 'medien']).split('\n').filter(x => /\.jpg$/.test(x)).length;
check('Überschrift ist gespeichert, Adresse bleibt gleich', post().includes('So läuft es') && inhalte().posts[0].title === 'Runde am See' && inhalte().posts[0].slug === slug);
check('Nicht mehr benutztes Bild ist entfernt', count() === 2, String(count()));
await a.click('[aria-label=Rückgängig]'); await a.waitForTimeout(100); while (await a.locator('.b-gallery').count() === 0) await a.click('[aria-label=Rückgängig]');
await press('Änderungen speichern', 'Gespeichert'); check('Rückgängig holt das Bild zurück', count() === 4 && post().includes('gal '), String(count()));
await a.setInputFiles('.ed-side input[type=file]', files[2]); await a.waitForFunction(() => /Ungespeichert/.test(document.querySelector('.ed-name small').textContent));
await press('Änderungen speichern', 'Gespeichert');

// Änderung von anderem Gerät darf nicht überschrieben werden
const other = inhalte(); other.settings.tagline = 'Von anderem Gerät'; writeFileSync(join(repo, 'inhalte/inhalte.json'), `${JSON.stringify(other, null, 1)}\n`); git(['commit', '-qam', 'Anderes Gerät']);
await a.fill('.ed-side input', 'Runde am See 2'); await a.waitForTimeout(700); await a.click('.ed-save .btn-accent'); await a.waitForSelector('.ed-toast.bad');
check('Fremde Änderung wird nicht überschrieben', inhalte().settings.tagline === 'Von anderem Gerät' && inhalte().posts[0].title !== 'Runde am See 2', JSON.stringify([inhalte().settings.tagline, inhalte().posts[0].title, await a.innerText('.ed-toast')]));
await a.reload(); await a.fill('[name=pw]', 'berge und seen'); await a.click('form button'); await a.click('[data-post]'); await a.click('.ed-toast button:has-text("Wiederherstellen")'); await press('Änderungen speichern', 'Gespeichert');
check('Gesicherter Stand lässt sich danach übernehmen', inhalte().posts[0].title === 'Runde am See 2' && inhalte().settings.tagline === 'Von anderem Gerät');
// Andere Commits im Repository stören nicht
writeFileSync(join(repo, 'README.md'), 'neu'); git(['add', '-A']); git(['commit', '-qm', 'Anderes']); await a.fill('.ed-side input', 'Runde am See'); await press('Änderungen speichern', 'Gespeichert');
check('Andere Commits bleiben erhalten', readFileSync(join(repo, 'README.md'), 'utf8') === 'neu');
await a.click('[aria-label=Zurück]');

// Gestaltung und Seiten
await a.click('[data-design]'); await shot(a, 'gestaltung'); await a.check('[name=b_on]'); await a.fill('[name=b_text]', 'Skitour am Samstag'); await a.fill('[name=b_until]', '2020-01-01'); await a.click('[data-pal]:nth-child(4)');
await a.fill('[name=tour_mail]', 'touren@example.org'); await a.click('.savebar button'); await a.waitForSelector('.ok');
check('Gestaltung ist gespeichert', inhalte().settings.colors.accent === '#22694A' && readFileSync(join(repo, 'vorschlagen/index.html'), 'utf8').includes('touren@example.org'));
await a.click('[data-page=""]'); await a.fill('.ed-side input', 'Ausrüstung'); await a.click('.ed-types [data-type=faq]'); await press('Speichern', 'Gespeichert');
check('Neue Seite steht im Menü', readFileSync(join(repo, 'index.html'), 'utf8').includes('href="ausruestung/"'));
await a.click('[aria-label=Zurück]'); await a.click('[data-del]'); await a.waitForSelector('.ok'); check('Gelöschte Seite ist weg', !existsSync(join(repo, 'ausruestung')));
await a.click('[data-page=start]'); await a.waitForSelector('.eb'); await shot(a, 'baukasten-start', false); await a.click('[aria-label=Zurück]');
await a.click('[data-profile]'); await a.waitForSelector('.eb'); await a.setInputFiles('.ed-side input[type=file]', files[0]); await a.waitForSelector('.ava img'); await press('Speichern', 'Gespeichert'); check('Profilbild ist gespeichert', inhalte().profile.avatar.length === 24);
await a.click('[aria-label=Zurück]');

// Der Seitenerzeuger auf dem Rechner liefert genau dasselbe wie der im Browser
execFileSync('node', [join(repo, 'werkzeuge/bauen.mjs')]); check('Browser und Werkzeug bauen gleich', line(['status', '--porcelain']) === '', line(['status', '--porcelain']));

/* Aussehen auf Geräten, hell und dunkel */
const devices = { mac: { viewport: { width: 1440, height: 900 } }, ipad: { viewport: { width: 820, height: 1180 }, hasTouch: true }, handy: { viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true } };
await Promise.all(Object.entries(devices).flatMap(([d, o]) => ['light', 'dark'].map(async colorScheme => {
  const p = await open({ ...o, colorScheme });
  for (const [k, u] of [['start', ''], ['touren', 'touren/?aktivitaet=mtb'], ['tour', `tour/${slug}/`], ['formular', 'vorschlagen/'], ['steckbrief', 'steckbrief/'], ['impressum', 'impressum/'], ['admin', 'admin/'], ['404', 'gibt/es/nicht']]) {
    await p.goto(base + u); const wide = await p.evaluate(() => document.documentElement.scrollWidth - innerWidth);
    check(`${k} passt in die Breite (${d}, ${colorScheme})`, wide <= 0, `${wide}px`); await shot(p, `${k}-${d}-${colorScheme}`);
    if (k === 'start') check(`Abgelaufener Banner ist weg (${d}, ${colorScheme})`, await p.locator('.banner').count() === 0);
    if (k === 'touren') { check(`Filter findet die Tour (${d}, ${colorScheme})`, await p.locator('.card').count() === 1); await p.click('[data-act=skitour]'); check(`Filter blendet aus (${d}, ${colorScheme})`, await p.locator('.card').count() === 0 && await p.isVisible('#leer')); }
    if (k === 'tour') { await p.click('.gpx-load'); await p.waitForSelector('.leaflet-container'); await p.click('a.zoom'); check(`Bild öffnet groß (${d}, ${colorScheme})`, await p.isVisible('dialog.lb')); }
  }
  await p.context().close();
})));
await a.click('[data-post]'); await a.click('.ed-side .danger'); await a.waitForSelector('.ok'); check('Gelöschte Tour ist ganz weg', !existsSync(join(repo, 'tour')) && inhalte().posts.length === 0 && count() === 2, String(count()));

await browser.close(); server.close();
console.log(`\n${n - bad} von ${n} Prüfungen bestanden. Bilder: ${shots}`);
if (!process.env.BILDER && !bad) rmSync(dir, { recursive: true });
process.exit(bad ? 1 : 0);
