<div class="wrap head"><h1>Verwaltung</h1></div>
<div class="wrap">
<?php if (!setting('public')): ?><div class="note note-warn"><?= icon('note') ?><div><strong class="note-t">Die Seite ist noch im Aufbau</strong>
<p><?= $gaps ? 'Bevor sie öffentlich werden kann, fehlen im Impressum: ' . e(implode(', ', $gaps)) . '.' : 'Alle Pflichtangaben sind da. Lies noch einmal Impressum und Datenschutz durch, dann kannst du sie öffnen.' ?></p>
<p><a class="btn btn-accent" href="<?= e(url('admin/gestaltung#' . ($gaps ? 'impressum' : 'oeffnen'))) ?>"><?= $gaps ? 'Angaben ergänzen' : 'Seite öffnen' ?></a></p></div></div><?php endif ?>
<div class="tiles">
  <a class="tile<?= $pending ? ' hot' : '' ?>" href="<?= e(url('admin/inhalte' . ($pending ? '?status=pending' : ''))) ?>"><?= icon('cards') ?><strong>Inhalte<?= $pending ? ' <b class="count">' . $pending . '</b>' : '' ?></strong><span><?= $pending ? ($pending === 1 ? 'Ein Vorschlag wartet' : $pending . ' Vorschläge warten') . ' auf dich' : $tours . ' veröffentlichte Touren' ?></span></a>
  <a class="tile" href="<?= e(url('admin/seiten/' . $home)) ?>"><?= icon('gallery') ?><strong>Startseite umbauen</strong><span>Bausteine ziehen, ändern, ergänzen</span></a>
  <a class="tile" href="<?= e(url('admin/seiten')) ?>"><?= icon('text') ?><strong>Seiten und Menü</strong><span>Neue Seiten, Reihenfolge im Menü</span></a>
  <a class="tile" href="<?= e(url('admin/gestaltung')) ?>"><?= icon('sun') ?><strong>Gestaltung</strong><span>Infobanner, Farben, Logo, Aktivitäten, Impressum</span></a>
  <a class="tile" href="<?= e(url('admin/zugaenge')) ?>"><?= icon('group') ?><strong>Zugänge</strong><span><?= $users ?> aktiv, neue einladen</span></a>
  <a class="tile<?= $reports ? ' hot' : '' ?>" href="<?= e(url('admin/meldungen')) ?>"><?= icon('note') ?><strong>Meldungen<?= $reports ? ' <b class="count">' . $reports . '</b>' : '' ?></strong><span>Anfragen und gemeldete Inhalte</span></a>
  <a class="tile<?= $backup < now() - 30 * 86400 ? ' hot' : '' ?>" href="<?= e(url('admin/sicherung')) ?>"><?= icon('save') ?><strong>Sicherung</strong><span><?= $backup ? 'Zuletzt am ' . de_date($backup) : 'Noch keine heruntergeladen' ?></span></a>
</div></div>
