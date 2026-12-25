# The Coconut Adventures

Tourenportal mit Baukasten: Touren, Beiträge und Steckbriefe, zusammengestellt aus Bausteinen per Ziehen und Ablegen.

## Was drin ist

| Wer | Was geht |
|---|---|
| **Gäste** | Touren ansehen und filtern, eine Tour vorschlagen (geht erst an den Admin), Mitglieder einmalig per E-Mail-Adresse anschreiben |
| **Mitglieder** | Touren und Beiträge veröffentlichen, Steckbrief mit rundem Bild, eigener Farbe und Kontakt-Knopf, Nachrichten |
| **Admin** | Vorschläge prüfen, Zugänge vergeben, Startseite und Seiten umbauen, Infobanner, Farben, Logo, Aktivitäten, Menü, Impressum, Sicherung |

Eine Tour kann Bilder, Galerien, Kurzvideos (höchstens 15 Sekunden), GPX-Strecken mit Karte und Höhenprofil, Tourdaten, Listen, Hinweise und mehr enthalten.

## Voraussetzungen

Webhosting mit **PHP 8.1 oder neuer**, Apache (mit `.htaccess`) und den Erweiterungen `pdo_sqlite`, `gd` (mit WebP), `exif`, `mbstring`, `dom`, `xmlreader`, `zip`. Eine eigene Datenbank muss nicht angelegt werden. Die Einrichtungsseite zeigt, ob etwas fehlt.

## Installieren

1. Alle Dateien per FTP auf den Webspace laden, auch die versteckten (`.htaccess`, `public/.user.ini`). Der Ordner `tests` ist nicht nötig.
2. Die Domain auf den Ordner **`public`** zeigen lassen. Geht das nicht, funktioniert auch der Hauptordner; dann schützt `.htaccess` die Ordner `app` und `data`.
3. HTTPS für die Domain einschalten.
4. Die Seite aufrufen. Es erscheint die Einrichtung. Der verlangte Code steht in `data/einrichtungscode.txt` auf dem Webspace.
5. Unter **Verwaltung → Gestaltung** Impressum und Hosting-Anbieter eintragen, Impressum und Datenschutz lesen und die Seite dann öffentlich schalten.

**Prüfen nach dem Hochladen:** `https://deine-domain/data/coconut.sqlite` darf nichts herunterladen, sondern muss einen Fehler zeigen. Auf Servern ohne Apache (zum Beispiel nginx) wirkt `.htaccess` nicht; dort muss die Domain auf `public` zeigen.

## Aktualisieren und sichern

- Alle Inhalte liegen im Ordner **`data`**. Beim Aktualisieren alles außer `data` ersetzen, nie `data` überschreiben.
- Vorher eine Sicherung herunterladen: **Verwaltung → Sicherung**.

## Lokal ausprobieren

```
php -d upload_max_filesize=80M -d post_max_size=84M -S localhost:8000 -t public public/index.php
```

## Prüfen

```
php tests/run.php
```

Startet die Seite mit einer Wegwerf-Datenbank und prüft Rechte, Hochladen, GPX, Freigabe, Nachrichten, Sicherung und Löschen.

## Aufbau

- `public/` öffentlich erreichbar: Einstieg, Gestaltung, Skripte, Schriften
- `app/` Programm. `blocks.php` beschreibt alle Bausteine; ein neuer Baustein braucht dort einen Eintrag und einen Zweig in `render_block()`
- `app/schema.php` Datenbankaufbau; Änderungen nur als neuer Schritt am Ende
- `data/` Inhalte, wird nicht ins Repository übernommen
- Neue Funktionen auch in `app/views/hilfe.php` (Hilfe und „Neu in dieser Version“) eintragen

Mitgelieferte Bibliotheken: SortableJS (MIT), Leaflet (BSD-2), Schrift Barlow (OFL). Karten: OpenTopoMap (CC-BY-SA), OpenStreetMap.
