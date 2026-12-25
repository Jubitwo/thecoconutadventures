<section class="wrap narrow">
<div class="to"><?= avatar($to, 'lg') ?><h1>Nachricht an <?= e($to['name']) ?></h1></div>
<?php if ($sent): ?>
  <p class="lead">Deine Nachricht ist angekommen. <?= e($to['name']) ?> kann dir jetzt per E-Mail an <strong><?= e($email) ?></strong> antworten.</p>
  <p><a class="btn btn-accent" href="<?= e(url('touren')) ?>">Zu den Touren</a></p>
<?php else: ?>
  <?php if (!$me): ?><div class="note note-info"><?= icon('help') ?><div><strong class="note-t">Du schreibst als Gast</strong><p>Wir brauchen nur deine E-Mail-Adresse, sonst nichts. Sie wird ausschließlich <?= e($to['name']) ?> gezeigt und erscheint nirgends auf der Seite. Als Gast kannst du jede Person einmal anschreiben. Schreib bitte keine Adresse, Telefonnummer oder andere private Daten in die Nachricht.</p></div></div><?php endif ?>
  <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" class="form"><?= csrf_field() . ($me ? '' : trap_field()) ?>
    <?php if (!$me): ?><label>Deine E-Mail-Adresse<input type="email" name="email" value="<?= e($email) ?>" required maxlength="200" autocomplete="email"></label><?php endif ?>
    <label>Nachricht<textarea name="body" rows="7" required minlength="10" maxlength="3000" placeholder="Zum Beispiel: Hast du Lust, mal zusammen eine Tour zu machen?"><?= e($body) ?></textarea></label>
    <?php if (!$me): ?><label class="tick"><input type="checkbox" name="consent" value="1" required><span>Meine E-Mail-Adresse und die Nachricht dürfen an <?= e($to['name']) ?> weitergegeben werden. Ich bin mindestens 16 Jahre alt. Mehr dazu unter <a href="<?= e(url('datenschutz')) ?>" target="_blank">Datenschutz</a>.</span></label><?php endif ?>
    <button class="btn btn-accent"><?= icon('mail') ?>Nachricht senden</button>
  </form>
<?php endif ?>
</section>
