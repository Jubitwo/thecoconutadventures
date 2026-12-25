/* Seitenrahmen, feste Seiten und Seitenerzeuger. Wie kern.js ohne Zugriff auf DOM oder Netz. */
import * as K from './kern.js';
const { e, icon } = K;

const csp = (extra = '') => `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob: https://tile.openstreetmap.org https://tile.opentopomap.org; media-src 'self' blob:; object-src 'none'; base-uri 'none'; form-action 'none'${extra}`;

/** o: { title, desc, image, accent, nav, noindex, bare, scripts, styles, csp } */
const layout = (content, c, o = {}) => {
  const { d, up } = c, s = d.settings, b = s.banner, full = `${o.title ? `${o.title} – ` : ''}${s.site_name}`;
  const nav = [['touren', 'Touren', 'touren/'], ...(K.online(d, 'beitrag').length ? [['beitraege', 'Beiträge', 'beitraege/']] : []), ...(d.profile.name ? [['steckbrief', 'Über mich', 'steckbrief/']] : []), ...d.pages.filter(p => p.nav && p.visible && p.slug !== 'start').map(p => [p.slug, p.title, `${p.slug}/`])];
  const own = d.media[s.logo], live = s.public;
  const scripts = o.scripts || ['site.js'];
  return `<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="${csp(o.csp)}">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="referrer" content="strict-origin-when-cross-origin">
<title>${e(full)}</title>
${o.desc ? `<meta name="description" content="${e(o.desc)}">\n<meta property="og:description" content="${e(o.desc)}">\n` : ''}${o.noindex || !live ? '<meta name="robots" content="noindex">\n' : ''}<meta property="og:title" content="${e(full)}">
${o.image ? `<meta property="og:image" content="${e(o.image)}">\n` : ''}<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#F1F4F4" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#11191B" media="(prefers-color-scheme: dark)">
<link rel="icon" href="${up}assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="${up}assets/css/site.css?v=${K.VERSION}">
${(o.styles || []).map(x => `<link rel="stylesheet" href="${up}assets/css/${x}?v=${K.VERSION}">\n`).join('')}<style>${K.themeCss(s)}</style>
${scripts.map(x => `<script src="${up}assets/${x.includes('/') ? '' : 'js/'}${x}?v=${K.VERSION}"${x === 'site.js' || x.includes('/') ? ' defer' : ' type="module"'}></script>`).join('\n')}
</head>
<body class="theme" data-base="${up.replace(/\/$/, '') || '.'}"${o.accent ? ` style="${K.accentVars(o.accent)}"` : ''}>
${o.bare ? content : `<a class="skip" href="#inhalt">Zum Inhalt springen</a>
${live && b.on && b.text ? `<aside class="banner banner-${b.color}" aria-label="Aktuelles"${b.until ? ` data-until="${b.until}"` : ''}><p>${e(b.text)}${b.url ? ` ${K.btn(b.label || 'Mehr dazu', b.url, 'x', c).replace(' class="btn btn-x"', '')}` : ''}</p></aside>\n` : ''}<header class="top">
<a class="brand" href="${up || './'}">${own ? `<span class="mark">${K.img(s.logo, c, { small: true, sizes: '48px', lazy: false })}</span>` : K.coconut()}<span>${e(s.site_name)}</span></a>
${live ? `<button class="nav-btn" type="button" aria-expanded="false" aria-controls="nav">${icon('menu')}<span class="sr">Menü</span></button>
<nav id="nav" aria-label="Hauptmenü">${nav.map(([k, t, u]) => `<a href="${up}${u}"${o.nav === k ? ' aria-current="page"' : ''}>${e(t)}</a>`).join('')}${s.tour_mail ? `<span class="nav-end"><a class="btn btn-sign" href="${up}vorschlagen/">Tour vorschlagen</a></span>` : ''}</nav>` : ''}
</header>
<main id="inhalt">${content}</main>
<footer class="foot">${K.scenery('fuss', '', { w: 1600, h: 220, cls: 'foot-scene' })}<div class="foot-in"><p>${e(s.footer).replace(/\n/g, '<br>')}</p><nav aria-label="Rechtliches">${live ? `<a href="${up}hilfe/">Hilfe</a>` : ''}<a href="${up}impressum/">Impressum</a><a href="${up}datenschutz/">Datenschutz</a><a href="${up}admin/" rel="nofollow">Verwaltung</a></nav></div></footer>`}
</body>
</html>
`;
};
const message = (h, t, c, links = true) => `<section class="wrap narrow tall">${links ? '' : K.coconut('mark big')}<h1>${e(h)}</h1><p class="lead">${e(t)}</p>${links ? `<p class="row"><a class="btn btn-accent" href="${c.up}touren/">Zu den Touren</a><a class="btn btn-line" href="${c.up || './'}">Zur Startseite</a></p>` : ''}</section>`;
const opts = o => Object.entries(o).map(([k, v]) => `<option value="${k}">${e(v)}</option>`).join('');

const cardGrid = (list, c) => K.renderBlock({ id: 'x', type: 'posts', w: 12, data: { title: '', kind: 'all', activity: '', count: '9999', layout: 'grid' } }, { ...c, d: { ...c.d, posts: list } });

const toursPage = c => {
  const s = c.d.settings, l = K.online(c.d, 'tour');
  return `<div class="wrap head"><h1>Touren</h1></div><div class="wrap">${l.length ? `<div class="sign-row" role="group" aria-label="Aktivität"><button type="button" class="chip" data-act="" aria-current="true">Alle</button>${s.activities.map(a => `<button type="button" class="chip" data-act="${a.key}">${icon(a.icon)}${e(a.name)}</button>`).join('')}</div>
<form class="filter" id="filter"><label class="grow">Suche<input type="search" name="q" placeholder="Ort, Gipfel, Stichwort"></label><label>Anspruch<select name="anspruch"><option value="">Alle</option>${opts(K.DIFFICULTY)}</select></label><label>Jahreszeit<select name="jahreszeit"><option value="">Alle</option>${opts(K.SEASONS)}</select></label><label>Sortieren<select name="sort"><option value="">Neueste zuerst</option><option value="kurz">Kürzeste zuerst</option><option value="hoch">Meiste Höhenmeter</option></select></label><label class="tick"><input type="checkbox" name="hund" value="1">Mit Hund</label></form>
<p class="small" id="anzahl" aria-live="polite">${l.length} ${l.length === 1 ? 'Tour' : 'Touren'}</p>${cardGrid(l, c)}<div class="empty" id="leer" hidden><h2>Keine Tour passt zu dieser Auswahl</h2><p><button type="button" class="link" id="alle">Auswahl zurücksetzen</button></p></div>` : `<div class="empty"><h2>Noch keine Touren</h2><p>Hier fehlt die erste Tour.${s.tour_mail ? ` <a href="${c.up}vorschlagen/">Schlag eine vor</a>` : ''}</p></div>`}</div>`;
};

const postPage = (p, c) => {
  const a = K.activity(c.d.settings, p.activity), u = c.d.profile, x = { ...c, post: p };
  const more = p.kind === 'tour' ? K.online(c.d, 'tour').filter(q => q !== p && q.activity === p.activity).slice(0, 3) : [];
  return `<article class="post"><header class="post-head"><div class="post-pic">${p.cover ? K.img(p.cover, c, { lazy: false }) : K.scenery(p.id, a?.icon)}</div><div class="wrap post-t">${a ? `<span class="sign tag">${icon(a.icon)}${e(a.name)}</span>` : ''}<h1>${e(p.title)}</h1>${p.region ? `<p class="where">${icon('pin')}${e(p.region)}</p>` : ''}${p.summary ? `<p class="lead">${e(p.summary)}</p>` : ''}<p class="by">${p.guest_name ? e(`${p.guest_name} (Gast)`) : u.name ? `<a href="${c.up}steckbrief/">${K.avatar(u, c, 'sm')}${e(u.name)}</a>` : ''}<span>${K.deDate(p.published)}</span></p></div></header><div class="wrap">${K.renderBlocks(p.blocks, x)}</div></article><div class="wrap post-end">${more.length ? `<h2>Ähnliche Touren</h2>${cardGrid(more, c)}` : ''}</div>`;
};

const profilePage = c => { const u = c.d.profile; return `<header class="wrap prof">${K.avatar(u, c, 'xl')}<div><h1>${e(u.name)}</h1>${u.tagline ? `<p class="lead">${e(u.tagline)}</p>` : ''}</div></header><div class="wrap">${K.renderBlocks(u.blocks, { ...c, person: u })}</div>`; };

/* ---------- Tourformular ---------- */
const suggestPage = c => {
  const s = c.d.settings, inp = (l, n, a = '', small = '') => `<label>${l}<input name="${n}" ${a}>${small ? `<small>${small}</small>` : ''}</label>`, no = 'inputmode="decimal" maxlength="8"';
  return `<section class="wrap narrow"><h1>Tour vorschlagen</h1><p class="lead">Du kennst eine schöne Tour? Füll aus, was du weißt. Am Ende entsteht eine Datei, die du per E-Mail schickst.</p>
<div class="note note-info">${icon('help')}<div><strong class="note-t">Deine Privatsphäre</strong><p>Das Formular fragt nur nach einem Pseudonym. Alles bleibt auf deinem Gerät, bis du die E-Mail abschickst. Der Betreiber sieht dann deine E-Mail-Adresse, wie bei jeder E-Mail. Auf der Seite erscheint sie nicht. Aus Bildern wird der Aufnahmeort entfernt.</p></div></div>
<noscript><p class="err">Für das Formular muss JavaScript eingeschaltet sein.</p></noscript>
<form class="form" id="vorschlag" data-mail="${e(s.tour_mail)}" novalidate>
<fieldset class="box"><legend>Die Tour</legend>${inp('Name der Tour', 'title', 'required maxlength="120"')}<label>Aktivität<select name="activity" required><option value="">Bitte wählen</option>${s.activities.map(a => `<option value="${a.key}" data-scale="${a.scale}">${e(a.name)}</option>`).join('')}</select></label>${inp('Region oder Ort', 'region', 'maxlength="80"')}<label>Beschreibung<textarea name="text" rows="8" maxlength="8000" placeholder="Wo geht es los, wie verläuft der Weg, was ist besonders schön?"></textarea></label><label>Hinweise und Gefahren<textarea name="warn" rows="3" maxlength="2000" placeholder="Zum Beispiel ausgesetzte Stellen, Sperrungen, Lawinengefahr"></textarea></label></fieldset>
<fieldset class="box"><legend>GPX und Bilder</legend><div><label class="btn btn-line up">${icon('track')}<span>GPX-Datei wählen</span><input type="file" class="sr" id="gpx"></label><div id="gpx-info" aria-live="polite"></div><p class="small">Beginnt die Aufzeichnung an deiner Haustür? Dann schneide den Anfang vorher ab, denn die Strecke wird für alle sichtbar.</p></div><div><label class="btn btn-line up">${icon('image')}<span>Bilder wählen</span><input type="file" class="sr" id="bilder" accept="image/jpeg,image/png,image/webp" multiple></label><p class="small">Bis zu 6 Bilder. Sie werden automatisch verkleinert.</p><ul class="imgs" id="liste"></ul></div></fieldset>
<fieldset class="box"><legend>Tourdaten</legend><p class="small">Alles freiwillig. Mit einer GPX-Datei füllen sich Strecke und Höhenmeter von selbst.</p><div class="two">${inp('Strecke in km', 'km', no)}${inp('Höchster Punkt in m', 'high', no)}${inp('Aufstieg in hm', 'up', no)}${inp('Abstieg in hm', 'down', no)}${inp('Dauer: Stunden', 'h', 'inputmode="numeric" maxlength="3"')}${inp('Minuten', 'm', 'inputmode="numeric" maxlength="2"')}<label>Anspruch<select name="difficulty"><option value="0">Keine Angabe</option>${opts(K.DIFFICULTY)}</select></label><label id="skala" hidden><span></span><select name="scale"></select></label><label>Mit Hund<select name="dog"><option value="">Keine Angabe</option>${opts(K.DOG)}</select></label></div><div role="group" aria-label="Passende Jahreszeit" class="row">${Object.entries(K.SEASONS).map(([k, t]) => `<label class="tick"><input type="checkbox" name="seasons" value="${k}">${t}</label>`).join('')}</div></fieldset>
<fieldset class="box"><legend>Absenden</legend>${inp('Pseudonym', 'guest_name', 'maxlength="40" autocomplete="off" placeholder="Zum Beispiel ein Spitzname"', 'Steht später bei der Tour. Bitte nicht deinen vollen Namen.')}<label class="tick"><input type="checkbox" name="consent"><span>Bilder und GPX sind von mir oder ich darf sie weitergeben. Erkennbare Personen sind einverstanden. Der Vorschlag darf überarbeitet und hier veröffentlicht werden. Den <a href="${c.up}datenschutz/" target="_blank">Datenschutzhinweis</a> kenne ich.</span></label><p class="err" id="fehler" role="alert" hidden></p><button class="btn btn-accent">Datei erstellen</button></fieldset></form>
<div id="fertig" class="box" hidden tabindex="-1"><h2>Fast geschafft</h2><p id="groesse"></p><ol class="rich"><li>Speichere die Datei auf deinem Gerät.</li><li>Öffne die E-Mail an <strong>${e(s.tour_mail)}</strong>.</li><li>Hänge die Datei an und schick die E-Mail ab. Verändere die Datei bitte nicht.</li></ol><p class="row"><a class="btn btn-accent" id="laden">${icon('save')}Datei speichern</a><a class="btn btn-line" id="mail">${icon('mail')}E-Mail öffnen</a><button type="button" class="btn btn-line" id="teilen" hidden>Datei teilen</button></p><p class="small">Beim Teilen musst du die Adresse selbst eintragen. Danach prüft der Betreiber deinen Vorschlag und entscheidet über die Veröffentlichung.</p><p><button type="button" class="link" id="zurueck">Noch etwas ändern</button></p></div></section>`;
};

/* ---------- Rechtliches und Hilfe ---------- */
const imprintPage = c => {
  const i = c.d.settings.imprint, dash = '[wird ergänzt]';
  return `<section class="wrap narrow rich"><h1>Impressum</h1><h2>Angaben gemäß § 5 DDG</h2><p>${e(i.name || dash)}${i.street ? `<br>${e(i.street)}` : ''}<br>${e(i.city || dash)}</p><h2>Kontakt</h2><p>E-Mail: ${i.email ? `<a href="mailto:${e(i.email)}">${e(i.email)}</a>` : dash}${i.phone ? `<br>Telefon: ${e(i.phone)}` : ''}</p><h2>Verantwortlich für den Inhalt nach § 18 Abs. 2 MStV</h2><p>${e(i.name || dash)}, Anschrift wie oben</p><h2>Inhalte von Gästen</h2><p>Einzelne Touren stammen von Gästen. Sie werden vor der Veröffentlichung geprüft. Hinweise auf falsche oder rechtswidrige Inhalte nehmen wir per E-Mail entgegen und prüfen sie zügig.</p><h2>Bildnachweis</h2><p>Kartendarstellung: © OpenStreetMap-Mitwirkende, SRTM; Kartenstil: © OpenTopoMap (CC-BY-SA). Fotos und Videos: Betreiber oder der bei der Tour genannte Gast.</p></section>`;
};
const privacyPage = c => {
  const i = c.d.settings.imprint;
  return `<section class="wrap narrow rich"><h1>Datenschutz</h1><p class="lead">Kurz gesagt: keine Werbung, keine Cookies, keine Besucherstatistik.</p>
<h2>Verantwortlich</h2><p>${e([i.name, i.street, i.city].filter(Boolean).join(', ') || '[wird ergänzt]')}${i.email ? `, E-Mail: <a href="mailto:${e(i.email)}">${e(i.email)}</a>` : ''}</p>
<h2>Besuch der Seite</h2><p>Die Seite liegt bei GitHub Pages, einem Dienst der GitHub, Inc., 88 Colin P. Kelly Jr. Street, San Francisco, CA 94107, USA. Beim Aufruf überträgt dein Browser technisch nötige Daten wie IP-Adresse und Uhrzeit an GitHub. GitHub speichert IP-Adressen nach eigenen Angaben aus Sicherheitsgründen. Dabei können Daten in die USA gelangen. Rechtsgrundlage ist unser berechtigtes Interesse an einer sicheren und einfach betriebenen Seite (Art. 6 Abs. 1 lit. f DSGVO). Mehr dazu in der <a href="https://docs.github.com/de/site-policy/privacy-policies/github-general-privacy-statement" rel="noopener">Datenschutzerklärung von GitHub</a>. Schriften und Programme der Seite kommen aus derselben Quelle, nicht von weiteren Anbietern.</p>
<h2>Karten</h2><p>Strecke und Höhenprofil einer Tour liegen auf dieser Seite. Erst wenn du auf „Karte laden“ klickst, lädt dein Browser Kartenbilder von OpenTopoMap (Deutschland) oder, wenn du die Ansicht wechselst, von der OpenStreetMap Foundation (Vereinigtes Königreich). Dabei werden deine IP-Adresse und der betrachtete Kartenausschnitt übertragen. Rechtsgrundlage ist deine Einwilligung durch den Klick (Art. 6 Abs. 1 lit. a DSGVO). Sie gilt nur für den jeweiligen Seitenaufruf.</p>
<h2>Tour vorschlagen</h2><p>Das Formular verarbeitet deine Eingaben nur auf deinem Gerät und erstellt daraus eine Datei. Beim Verkleinern der Bilder und Einlesen der GPX-Datei entfallen Zusatzdaten wie Aufnahmeort, Uhrzeiten und Pulswerte. Erst wenn du die Datei per E-Mail schickst, erhalten wir sie und deine E-Mail-Adresse. Wir nutzen beides, um den Vorschlag zu prüfen und bei Fragen zu antworten. Veröffentlicht werden nur die Tour und dein Pseudonym, nie deine E-Mail-Adresse. Rechtsgrundlage ist deine Einwilligung (Art. 6 Abs. 1 lit. a DSGVO), die du jederzeit für die Zukunft widerrufen kannst. E-Mails löschen wir, wenn sie nicht mehr gebraucht werden.</p>
<p>Veröffentlichte Inhalte werden mit ihrer Änderungsgeschichte bei GitHub gespeichert. Wenn du willst, dass ein Beitrag auch dort verschwindet, schreib uns.</p>
<h2>Deine Rechte</h2><p>Du hast das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch. Schreib dafür an die oben genannte Adresse. Außerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren, zum Beispiel beim Landesbeauftragten für den Datenschutz und die Informationsfreiheit Baden-Württemberg.</p></section>`;
};
const helpPage = c => {
  const q = (t, a) => `<details><summary>${t}</summary><p>${a}</p></details>`;
  return `<section class="wrap narrow help"><h1>Hilfe</h1><h2>Für alle</h2>${c.d.settings.tour_mail ? q('Wie schlage ich eine Tour vor?', 'Über „Tour vorschlagen“. Du gibst ein Pseudonym und die Tourdaten an und kannst eine GPX-Datei und Bilder anhängen. Daraus entsteht eine Datei, die du per E-Mail schickst. Der Vorschlag wird geprüft und erst dann veröffentlicht.') + q('Warum muss ich eine E-Mail schicken?', 'Die Seite hat keinen eigenen Server, der etwas empfangen könnte. Dafür werden auch keine Eingaben von dir gespeichert, bevor du sie selbst abschickst.') : ''}${q('Warum muss ich die Karte erst laden?', 'Die Kartenbilder kommen von OpenTopoMap und OpenStreetMap. Dabei erfährt der Kartendienst deine IP-Adresse. Deshalb entscheidest du selbst. Strecke und Höhenprofil siehst du auch ohne Karte.')}${q('Woher kommen die Höhenmeter einer GPX-Strecke?', 'Sie werden aus den Höhenangaben der Datei berechnet. Kleine Schwankungen unter drei Metern zählen nicht mit. Andere Programme rechnen etwas anders, deshalb sind Abweichungen normal.')}
<h2>Für den Betreiber</h2>${q('Wie funktioniert der Baukasten?', 'Ziehe einen Baustein aus der Leiste auf die Seite oder tippe ihn an. Mit dem Griff verschiebst du ihn, mit den Pfeilen geht es auch ohne Ziehen. Klick einen Baustein an, um Inhalt, Breite und Farbe zu ändern.')}${q('Wann sind Änderungen sichtbar?', 'Speichern schickt den neuen Stand an GitHub. Nach etwa ein bis zwei Minuten zeigt die öffentliche Seite ihn an. Lade sie dann neu.')}${q('Wie übernehme ich einen Vorschlag?', 'Speichere die Datei aus der E-Mail. Öffne die Verwaltung und wähle „Vorschlag öffnen“. Du kannst alles überarbeiten und dann veröffentlichen.')}${q('Welche Bilder und Videos gehen?', 'Bilder als JPG, PNG oder WebP. Videos als MP4 oder MOV mit höchstens 15 Sekunden und 25 MB. Der Aufnahmeort wird entfernt.')}${q('Kann ich etwas rückgängig machen?', 'Im Baukasten gibt es „Rückgängig“. Außerdem hebt GitHub jeden gespeicherten Stand auf.')}${q('Sind Entwürfe geheim?', 'Nein. Sie erscheinen nicht auf der Seite, liegen aber im öffentlichen Repository auf GitHub. Schreib nichts Vertrauliches hinein.')}
<h2>Neu in dieser Version</h2><h3>Version ${K.VERSION}</h3><ul><li>Die Seite läuft direkt über GitHub, ohne eigenen Server</li><li>Tourformular mit Pseudonym, Tourdaten, GPX und Bildern</li><li>Baukasten speichert direkt nach GitHub</li><li>Zugänge für Mitglieder und Nachrichten sind zurückgestellt</li></ul></section>`;
};

/* ---------- Alles erzeugen ---------- */
/** Liefert alle erzeugten Dateien als Map(Pfad → Text). gpx: Map oder Funktion id → Strecke. */
export const build = (data, gpx) => {
  const d = K.cleanAll(data), s = d.settings, out = new Map();
  const ctx = up => ({ d, up, src: (id, small) => { const m = d.media[id]; return `${up}medien/${id}${small && m.type === 'image' ? '-s' : ''}.${m.ext}`; }, gpx });
  const abs = id => `${s.site_url}medien/${id}.${d.media[id].ext}`;
  const put = (dir, fn, o = {}) => { const c = ctx('../'.repeat(dir.split('/').filter(Boolean).length)); out.set(`${dir}index.html`, layout(fn(c), c, o)); };
  put('impressum/', imprintPage, { title: 'Impressum', noindex: true });
  put('datenschutz/', privacyPage, { title: 'Datenschutz', noindex: true });
  put('admin/', () => '<div id="app"><p class="ed-wait">Die Verwaltung wird geladen.</p><noscript>Für die Verwaltung muss JavaScript eingeschaltet sein.</noscript></div>', { title: 'Verwaltung', noindex: true, bare: true, styles: ['editor.css', 'admin.css'], scripts: ['vendor/Sortable.min.js', 'verwaltung.js'], csp: '; connect-src \'self\' https://api.github.com blob:' });
  const abs404 = ctx(new URL(s.site_url).pathname);
  if (!s.public) {
    const soon = c => message('Hier entsteht etwas', 'Diese Seite ist noch im Aufbau. Schau bald wieder vorbei.', c, false);
    put('', soon, { noindex: true });
    out.set('404.html', layout(soon(abs404), abs404, { noindex: true }));
    return { files: out, data: d };
  }
  for (const p of d.pages.filter(x => x.visible)) {
    const home = p.slug === 'start', hero = p.blocks[0]?.type === 'hero';
    put(home ? '' : `${p.slug}/`, c => `${hero ? '' : `<div class="wrap head"><h1${home ? ' class="sr"' : ''}>${e(p.title)}</h1></div>`}<div class="wrap page-body">${K.renderBlocks(p.blocks, c)}</div>`, { title: home ? '' : p.title, desc: s.tagline, nav: p.slug });
  }
  put('touren/', toursPage, { title: 'Touren', desc: 'Alle Touren im Überblick.', nav: 'touren' });
  if (K.online(d, 'beitrag').length) put('beitraege/', c => `<div class="wrap head"><h1>Beiträge</h1></div><div class="wrap">${cardGrid(K.online(d, 'beitrag'), c)}</div>`, { title: 'Beiträge', nav: 'beitraege' });
  if (d.profile.name) put('steckbrief/', profilePage, { title: d.profile.name, desc: d.profile.tagline, accent: d.profile.accent, nav: 'steckbrief' });
  if (s.tour_mail) put('vorschlagen/', suggestPage, { title: 'Tour vorschlagen', scripts: ['site.js', 'formular.js'] });
  put('hilfe/', helpPage, { title: 'Hilfe' });
  for (const p of K.online(d, 'all')) put(`${p.kind}/${p.slug}/`, c => postPage(p, c), { title: p.title, desc: p.summary, image: p.cover ? abs(p.cover) : '', accent: p.accent, nav: p.kind === 'tour' ? 'touren' : 'beitraege' });
  out.set('404.html', layout(message('Hier endet der Weg', 'Diese Seite gibt es nicht oder nicht mehr.', abs404), abs404, { title: 'Nicht gefunden', noindex: true }));
  out.set('sitemap.xml', `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${[...out.keys()].filter(k => k.endsWith('index.html') && !/^(admin|impressum|datenschutz)\//.test(k)).map(k => `<url><loc>${e(s.site_url + k.replace('index.html', ''))}</loc></url>`).join('')}</urlset>\n`);
  // Zum Herunterladen angebotene Strecken als echte GPX-Dateien.
  for (const x of [d.profile, ...d.pages.filter(p => p.visible), ...K.online(d, 'all')]) for (const b of x.blocks) if (b.type === 'gpx' && b.data.download && b.data.media) { const g = gpx(b.data.media); if (g) out.set(`medien/${b.data.media}.gpx`, K.gpxFile(g, s.site_name)); }
  return { files: out, data: d };
};
/** Pfade, die der Seitenerzeuger verwaltet. Nur solche Dateien darf er auch wieder entfernen. */
export const isGenerated = (path, d) => /^((tour|beitrag)\/[a-z0-9-]+|touren|beitraege|steckbrief|vorschlagen|hilfe|impressum|datenschutz|admin)\/index\.html$|^(index|404)\.html$|^sitemap\.xml$|^medien\/[a-f0-9]{24}(-s)?\.(jpg|png|mp4|json|gpx)$/.test(path) || (d || []).some(slug => path === `${slug}/index.html`);
