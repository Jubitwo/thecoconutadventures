# The Coconut Adventures

Tourenseite für Berge, Seen und Trails. Sie läuft vollständig über GitHub Pages, ohne eigenen Server und ohne Zusatzdienst.

**Adresse:** https://jubitwo.github.io/thecoconutadventures/ · **Verwaltung:** dieselbe Adresse mit `admin/` am Ende

## Einrichten

1. GitHub Pages muss den Zweig `main` aus dem Hauptordner (`/`) veröffentlichen (Settings → Pages → Deploy from a branch).
2. Die Verwaltung öffnen und der Anleitung folgen: Schlüssel bei GitHub anlegen (nur dieses Repository, nur „Contents: Read and write“) und ein Passwort für das Gerät wählen.

## So funktioniert es

- **Touren und Seiten** entstehen im Baukasten. Beim Speichern erzeugt der Browser die fertigen Seiten und schreibt sie als einen Commit nach `main`. Nach ein bis zwei Minuten sind sie online.
- **Tourvorschläge** packt das Formular in eine Datei, die Besucher per E-Mail schicken. In der Verwaltung öffnet „Vorschlag öffnen“ sie im Baukasten. Die Empfangsadresse steht unter Gestaltung.
- **Entwürfe** erscheinen nicht auf der Seite, sind in diesem öffentlichen Repository aber lesbar. Gelöschtes bleibt in der Git-Geschichte erhalten.

## Ordner

| Ordner | Inhalt |
|---|---|
| `inhalte/` | Alle Texte und Einstellungen. Quelle für die erzeugten Seiten |
| `medien/` | Bilder, Kurzvideos und Strecken |
| `assets/` | Programm, Gestaltung, Schriften |
| `werkzeuge/` | Seiten neu erzeugen und prüfen |
| `hintergrund/` | Frühere PHP-Version mit Zugängen und Nachrichten, zurückgestellt |

Alle `index.html`, `404.html` und `sitemap.xml` werden erzeugt. Nicht von Hand ändern.

## Am Programm arbeiten

- Nach jeder Änderung in `assets/js`: `node werkzeuge/bauen.mjs`
- Prüfen: `node werkzeuge/pruefen-browser.mjs` (braucht Playwright). GitHub wird dabei nachgestellt.
- `VERSION` in `assets/js/kern.js` erhöhen und „Neu in dieser Version“ in `assets/js/seiten.js` ergänzen.
