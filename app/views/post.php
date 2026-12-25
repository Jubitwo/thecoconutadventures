<article class="post">
<?php if ($p['status'] !== 'published'): ?><div class="flash flash-info"><p>Vorschau: <?= e(POST_STATUS[$p['status']]) ?>. Besucher sehen das nicht.</p></div><?php endif ?>
<header class="post-head">
  <div class="post-pic"><?= post_cover($p, false, '100vw') ?></div>
  <div class="wrap post-t">
    <?= $p['kind'] === 'tour' ? sign_tag($p) : '' ?>
    <h1><?= e($p['title']) ?></h1>
    <?php if ($p['region']): ?><p class="where"><?= icon('pin') . e($p['region']) ?></p><?php endif ?>
    <?php if ($p['summary']): ?><p class="lead"><?= e($p['summary']) ?></p><?php endif ?>
    <p class="by"><?php if ($author): ?><a href="<?= e(url('profil/' . $author['slug'])) ?>"><?= avatar($author, 'sm') . e($author['name']) ?></a><?php else: echo e(author_name($p)); endif ?><span><?= de_date($p['published'] ?? $p['updated']) ?></span></p>
  </div>
</header>
<div class="wrap"><?= render_blocks($p['blocks'], ['post' => $p, 'h1' => true]) ?></div>
</article>
<div class="wrap post-end">
  <?php if ($author): ?><a class="person wide" href="<?= e(url('profil/' . $author['slug'])) ?>"><?= avatar($author) ?><span><strong><?= e($author['name']) ?></strong><span><?= e($author['tagline'] ?: 'Zum Steckbrief') ?></span></span></a><?php endif ?>
  <p class="small"><a href="<?= e(url('melden?was=' . rawurlencode('/' . $p['kind'] . '/' . $p['slug']))) ?>">Inhalt melden</a></p>
  <?php if ($more): ?><h2>Ähnliche Touren</h2><?= cards_html($more) ?><?php endif ?>
</div>
