<header class="wrap prof">
  <?= avatar($u, 'xl') ?>
  <div><h1><?= e($u['name']) ?></h1><?php if ($u['tagline']): ?><p class="lead"><?= e($u['tagline']) ?></p><?php endif ?>
  <?php $self = user() && (int) user()['id'] === (int) $u['id']; if ($u['contact'] && !$self): ?>
    <?php if (user() || $u['contact_guests']): ?><p><a class="btn btn-accent" href="<?= e(url('profil/' . $u['slug'] . '/schreiben')) ?>"><?= icon('mail') ?>Nachricht schreiben</a></p>
    <?php else: ?><p class="small"><a href="<?= e(url('login?weiter=/profil/' . $u['slug'] . '/schreiben')) ?>">Melde dich an</a>, um <?= e($u['name']) ?> zu schreiben.</p><?php endif ?>
  <?php endif ?></div>
</header>
<div class="wrap"><?= render_blocks($u['blocks'] ?: starter_blocks('profile'), ['person' => $u]) ?>
<?php if (!$self): ?><p class="small"><a href="<?= e(url('melden?was=' . rawurlencode('/profil/' . $u['slug']))) ?>">Steckbrief melden</a></p><?php endif ?></div>
