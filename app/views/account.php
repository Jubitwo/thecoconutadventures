<div class="wrap head"><h1>Mein Bereich</h1></div>
<div class="wrap">
<div class="tiles">
  <a class="tile" href="<?= e(url('konto/neu/tour')) ?>"><?= icon('plus') ?><strong>Neue Tour</strong><span>Mit Bildern, GPX und Kurzvideo</span></a>
  <a class="tile" href="<?= e(url('konto/neu/beitrag')) ?>"><?= icon('text') ?><strong>Neuer Beitrag</strong><span>Geschichte, Tipp oder Bericht</span></a>
  <a class="tile" href="<?= e(url('konto/steckbrief')) ?>"><?= avatar($u, 'sm') ?><strong>Mein Steckbrief</strong><span>Bild, Farben und Infos über dich</span></a>
  <a class="tile" href="<?= e(url('konto/nachrichten')) ?>"><?= icon('mail') ?><strong>Nachrichten<?= $unread ? ' <b class="count">' . $unread . '</b>' : '' ?></strong><span><?= $unread ? 'Du hast ungelesene Nachrichten' : 'Alles gelesen' ?></span></a>
</div>
<h2>Meine Touren und Beiträge</h2>
<?php $active = array_filter($list, fn($p) => $p['status'] !== 'trash'); $trash = array_filter($list, fn($p) => $p['status'] === 'trash'); ?>
<?php if (!$active): ?><div class="empty"><p>Hier erscheint alles, was du anlegst. Auch Entwürfe, die noch niemand sonst sieht.</p></div><?php endif ?>
<?= render_view('post_rows', ['list' => $active, 'back' => '']) ?>
<?php if ($trash): ?><details class="trash"><summary>Papierkorb (<?= count($trash) ?>)</summary><?= render_view('post_rows', ['list' => $trash, 'back' => '']) ?></details><?php endif ?>
<p class="row end"><a class="btn btn-line" href="<?= e(url('konto/einstellungen')) ?>">Einstellungen</a><a class="btn btn-line" href="<?= e(url('hilfe')) ?>">Hilfe</a></p>
<form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button class="link">Abmelden</button></form>
</div>
