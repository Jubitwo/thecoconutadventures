<?php $q = fn($t, $a) => '<details><summary>' . $t . '</summary><p>' . $a . '</p></details>'; ?>
<section class="wrap narrow help"><h1>Hilfe</h1>
<h2>Für alle</h2>
<?= $q('Wie schlage ich eine Tour vor?', 'Über „Tour vorschlagen“ öffnet sich der Baukasten. Fülle die Angaben aus, ergänze Bilder, Text oder eine GPX-Datei und schick den Vorschlag ab. Er wird geprüft und erst dann veröffentlicht. Ein Zugang ist dafür nicht nötig.')
 . $q('Wie schreibe ich jemanden an?', 'Auf dem Steckbrief gibt es den Knopf „Nachricht schreiben“, wenn die Person das erlaubt. Mitglieder schreiben direkt auf der Seite. Gäste geben ihre E-Mail-Adresse an und können jede Person einmal anschreiben. Die Adresse sieht nur diese Person.')
 . $q('Warum muss ich die Karte erst laden?', 'Die Kartenbilder kommen von OpenTopoMap und OpenStreetMap. Dabei erfährt der Kartendienst deine IP-Adresse. Deshalb entscheidest du selbst. Strecke und Höhenprofil siehst du auch ohne Karte.')
 . $q('Woher kommen die Höhenmeter einer GPX-Strecke?', 'Sie werden aus den Höhenangaben der Datei berechnet. Kleine Schwankungen unter drei Metern zählen nicht mit. Andere Programme rechnen etwas anders, deshalb sind Abweichungen normal.') ?>
<h2>Für Mitglieder</h2>
<?= $q('Wie funktioniert der Baukasten?', 'Ziehe einen Baustein aus der Leiste auf die Seite oder tippe ihn an. Mit dem Griff verschiebst du ihn, mit den Pfeilen geht es auch ohne Ziehen. Klick einen Baustein an, um Inhalt, Breite und Farbe zu ändern. Halb breite Bausteine stehen nebeneinander, auf dem Handy untereinander.')
 . $q('Welche Bilder und Videos gehen?', 'Bilder als JPG, PNG oder WebP. Videos als MP4 oder MOV mit höchstens 15 Sekunden. Längere Videos kürzt du vorher, zum Beispiel in der Fotos-App. Der Aufnahmeort wird aus Bildern und Videos entfernt.')
 . $q('Wie kommt meine MTB- oder Trailrunde auf die Karte?', 'Exportiere sie als GPX-Datei, zum Beispiel aus Komoot, Garmin Connect oder Strava. Füge im Baukasten „GPX-Strecke“ ein und wähle die Datei. Danach kannst du Kilometer und Höhenmeter mit einem Klick in die Tourdaten übernehmen. Beginnt die Aufzeichnung zu Hause, schneide den Anfang vorher ab.')
 . $q('Ich habe etwas kaputt gemacht. Was nun?', 'Im Baukasten gibt es „Rückgängig“. Unter „Frühere Fassungen“ stehen die letzten 15 gespeicherten Stände. Gelöschte Touren liegen zuerst im Papierkorb.')
 . $q('Wird mein Entwurf gespeichert, wenn der Browser abstürzt?', 'Ja, auf deinem Gerät. Beim nächsten Öffnen bietet der Baukasten an, ihn wiederherzustellen.')
 . $q('Passwort vergessen?', 'Bitte den Admin um einen neuen Link.') ?>
<?php if (is_admin()): ?><h2>Für den Admin</h2>
<?= $q('Wie gebe ich einen Vorschlag frei?', 'Unter Verwaltung, Inhalte stehen Vorschläge ganz oben. Öffne einen, überarbeite ihn wie eine eigene Tour und klick „Veröffentlichen“. Oder lehne ihn ab, dann bleibt er unter „Abgelehnt“ liegen.')
 . $q('Wie vergebe ich einen Zugang?', 'Unter Verwaltung, Zugänge gibst du einen Namen ein und bekommst einen Link. Den schickst du der Person. Sie wählt Benutzername und Passwort selbst.')
 . $q('Wie baue ich die Startseite um?', 'Verwaltung, Startseite umbauen. Dort gibt es zusätzliche Bausteine wie Titelbild, Wegweiser, Touren und Leute.')
 . $q('Wo stelle ich den Infobanner ein?', 'Verwaltung, Gestaltung, ganz oben. Mit „Anzeigen bis“ verschwindet er von selbst.')
 . $q('Kann ich private Nachrichten lesen?', 'Nein, die Seite zeigt sie dir nicht. Technisch liegen sie aber in der Datenbank und in der Sicherung. Geh sorgsam damit um.') ?><?php endif ?>
<h2>Neu in dieser Version</h2><h3>Version <?= APP_VERSION ?></h3>
<ul><li>Touren und Beiträge im Baukasten gestalten, mit Bildern, Galerien und Kurzvideos</li><li>GPX-Strecken mit Karte, Höhenprofil und Kennzahlen, auch für MTB und Trails</li><li>Steckbriefe mit rundem Bild, eigener Farbe und Kontakt-Knopf</li><li>Tourenvorschläge von Gästen mit Freigabe durch den Admin</li><li>Infobanner, Farben, Menü und Startseite frei gestaltbar</li></ul></section>
