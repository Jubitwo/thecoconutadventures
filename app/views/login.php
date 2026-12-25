<section class="wrap narrow">
<h1>Anmelden</h1>
<?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="weiter" value="<?= e($next) ?>">
  <label>Benutzername<input name="username" required autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e(input('username', 40)) ?>"></label>
  <label>Passwort<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn btn-accent">Anmelden</button>
</form>
<p class="small">Einen Zugang bekommst du vom Betreiber dieser Seite. Passwort vergessen? Bitte ihn um einen neuen Link.</p>
</section>
