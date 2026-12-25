<?php
$name = setting('site_name');
$me = user();
$b = setting('banner');
$banner = $b['on'] && $b['text'] !== '' && ($b['until'] === '' || $b['until'] >= date('Y-m-d'));
$bare = $bare ?? false;
$nav = $nav ?? '';
$edit = $edit ?? '';
$open = setting('public') || $me;
$links = is_installed() && $open ? ['touren' => ['Touren', '/touren'], 'beitraege' => ['Beiträge', '/beitraege'], 'leute' => ['Leute', '/leute']] : [];
if ($links) {
    foreach (rows("SELECT slug, title FROM pages WHERE nav = 1 AND status = 'published' AND slug <> 'start' ORDER BY sort, id") as $r) {
        $links[$r['slug']] = [$r['title'], '/' . $r['slug']];
    }
}
$flash = take_flash();
$unread = $me ? unread_count((int) $me['id']) : 0;
$full = ($title ? $title . ' – ' : '') . $name;
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($full) ?></title>
<?php if ($desc): ?><meta name="description" content="<?= e($desc) ?>"><?php endif ?>
<?php if ($noindex || !setting('public')): ?><meta name="robots" content="noindex"><?php endif ?>
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#F1F4F4" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#11191B" media="(prefers-color-scheme: dark)">
<meta property="og:title" content="<?= e($full) ?>">
<?php if ($desc): ?><meta property="og:description" content="<?= e($desc) ?>"><?php endif ?>
<?php if ($image): ?><meta property="og:image" content="<?= e($image) ?>"><?php endif ?>
<link rel="icon" href="<?= e(asset('icon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(url('assets/fonts/barlow-condensed-latin-700-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<?php foreach ($styles as $s): ?><link rel="stylesheet" href="<?= e(asset($s)) ?>"><?php endforeach ?>
<style><?= theme_css() ?></style>
<?php foreach ([...$scripts, ...($bare ? [] : ['js/site.js'])] as $s): ?><script src="<?= e(asset($s)) ?>" defer></script><?php endforeach ?>
</head>
<body class="theme <?= e($class) ?>" data-base="<?= e(base_path()) ?>"<?= $accent ? ' style="' . e(accent_vars($accent)) . '"' : '' ?>>
<?php if ($bare): echo $content; else: ?>
<a class="skip" href="#inhalt">Zum Inhalt springen</a>
<?php if ($banner && $open): ?>
<aside class="banner banner-<?= e($b['color']) ?>" aria-label="Aktuelles"><p><?= e($b['text']) ?><?php if ($b['url']): ?> <a href="<?= e(href($b['url'])) ?>"><?= e($b['label'] ?: 'Mehr dazu') ?></a><?php endif ?></p></aside>
<?php endif ?>
<header class="top">
  <a class="brand" href="<?= e(url('/')) ?>"><?php if (setting('logo') && media(setting('logo'))): ?><span class="mark"><?= img_tag(setting('logo'), '', true, '48px', false) ?></span><?php else: echo coconut(); endif ?><span><?= e($name) ?></span></a>
  <?php if ($links): ?>
  <button class="nav-btn" type="button" aria-expanded="false" aria-controls="nav"><?= icon('menu') ?><span class="sr">Menü</span><?php if ($unread): ?><i class="dot"></i><?php endif ?></button>
  <nav id="nav" aria-label="Hauptmenü">
    <?php foreach ($links as $k => [$t, $u]): ?><a href="<?= e(url($u)) ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= e($t) ?></a><?php endforeach ?>
    <span class="nav-end">
    <?php if ($me): ?>
      <a class="me" href="<?= e(url('konto')) ?>"<?= $nav === 'konto' ? ' aria-current="page"' : '' ?>><?= avatar($me, 'xs') ?>Mein Bereich<?php if ($unread): ?><b class="count"><?= $unread ?><span class="sr"> neue Nachrichten</span></b><?php endif ?></a>
      <?php if (is_admin()): ?><a href="<?= e(url('admin')) ?>"<?= $nav === 'admin' ? ' aria-current="page"' : '' ?>>Verwaltung</a><?php endif ?>
    <?php else: ?>
      <a href="<?= e(url('login')) ?>">Anmelden</a>
      <?php if (setting('guest_tours')): ?><a class="btn btn-sign" href="<?= e(url('vorschlagen')) ?>">Tour vorschlagen</a><?php endif ?>
    <?php endif ?>
    </span>
  </nav>
  <?php endif ?>
</header>
<?php if ($flash): ?><div class="flash flash-<?= $flash[0] ?>" role="status"><p><?= e($flash[1]) ?></p></div><?php endif ?>
<?php if ($me && !setting('public')): ?><div class="flash flash-info"><p>Die Seite ist im Aufbau. Nur angemeldete Personen sehen sie.<?php if (is_admin()): ?> <a href="<?= e(url('admin')) ?>">Was noch fehlt</a><?php endif ?></p></div><?php endif ?>
<main id="inhalt"><?= $content ?></main>
<?php if ($edit): ?><a class="edit-fab btn btn-accent" href="<?= e($edit) ?>"><?= icon('gallery') ?>Bearbeiten</a><?php endif ?>
<footer class="foot">
  <?= scenery(11, '', 1600, 220, 'foot-scene') ?>
  <div class="foot-in">
    <p><?= nl2br(e(setting('footer'))) ?></p>
    <nav aria-label="Rechtliches">
      <?php if ($links): ?><a href="<?= e(url('hilfe')) ?>">Hilfe</a><a href="<?= e(url('kontakt')) ?>">Kontakt</a><a href="<?= e(url('regeln')) ?>">Nutzungsregeln</a><?php endif ?>
      <?php if (is_installed()): ?><a href="<?= e(url('impressum')) ?>">Impressum</a><a href="<?= e(url('datenschutz')) ?>">Datenschutz</a><?php if (!$me && !$open): ?><a href="<?= e(url('login')) ?>">Anmelden</a><?php endif; endif ?>
    </nav>
  </div>
</footer>
<?php endif ?>
</body>
</html>
