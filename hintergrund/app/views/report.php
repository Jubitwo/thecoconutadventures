<section class="wrap narrow">
<h1><?= $kind === 'kontakt' ? 'Kontakt' : 'Inhalt melden' ?></h1>
<p class="lead"><?= $kind === 'kontakt' ? 'Fragen oder Anregungen zur Seite? Deine Nachricht geht an den Betreiber.' : 'Etwas ist falsch, gefährlich oder verletzt Rechte? Beschreib kurz, was nicht stimmt.' ?></p>
<?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="form"><?= csrf_field() . trap_field() ?>
  <?php if ($target): ?><input type="hidden" name="was" value="<?= e($target) ?>"><p class="small">Es geht um: <a href="<?= e(url($target)) ?>"><?= e($target) ?></a></p><?php endif ?>
  <label>Nachricht<textarea name="body" rows="7" required minlength="10" maxlength="4000"><?= e($body) ?></textarea></label>
  <label>E-Mail-Adresse für die Antwort<?= $kind === 'kontakt' ? '' : ' (freiwillig)' ?><input type="email" name="email" value="<?= e($email) ?>"<?= $kind === 'kontakt' ? ' required' : '' ?> autocomplete="email"></label>
  <button class="btn btn-accent">Absenden</button>
</form>
</section>
