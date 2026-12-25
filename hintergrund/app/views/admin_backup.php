<section class="wrap narrow"><h1>Sicherung</h1>
<p class="lead">Lade regelmäßig eine Kopie herunter: alle Touren, Bilder, Videos, Steckbriefe, Nachrichten und Einstellungen in einer Datei.</p>
<p><?= $last ? 'Letzte Sicherung: ' . de_date($last, true) : 'Bisher wurde noch keine Sicherung heruntergeladen.' ?></p>
<?php if ($zip): ?><form method="post"><?= csrf_field() ?><button class="btn btn-accent"><?= icon('save') ?>Sicherung herunterladen</button></form><?php else: ?><p class="err">Auf diesem Server fehlt die ZIP-Erweiterung. Sichere den Ordner „data“ per FTP.</p><?php endif ?>
<div class="note note-warn"><?= icon('note') ?><div><strong class="note-t">Gut aufbewahren</strong><p>Die Datei enthält persönliche Daten wie E-Mail-Adressen und Nachrichten. Gib sie nicht weiter und lösche alte Kopien.</p></div></div>
<h2>Zurückspielen</h2><p>Entpacke die Datei und lade den Ordner <code>data</code> per FTP über den vorhandenen Ordner <code>data</code> auf deinem Webspace. Mach vorher eine Kopie des aktuellen Stands.</p></section>
