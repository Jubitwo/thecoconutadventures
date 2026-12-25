<section class="wrap narrow tall">
  <?php if (!empty($soon)): ?><?= coconut('mark big') ?><?php endif ?>
  <h1><?= e($heading) ?></h1>
  <p class="lead"><?= e($text) ?></p>
  <?php if (empty($soon)): ?><p class="row"><a class="btn btn-accent" href="<?= e(url('touren')) ?>">Zu den Touren</a><a class="btn btn-line" href="<?= e(url('/')) ?>">Zur Startseite</a></p><?php endif ?>
</section>
