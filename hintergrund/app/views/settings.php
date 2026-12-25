<section class="wrap narrow">
<h1>Einstellungen</h1>
<?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="form box"><?= csrf_field() ?><h2>Benachrichtigung</h2>
  <label>E-Mail-Adresse (freiwillig)<input type="email" name="email" value="<?= e($u['email']) ?>" autocomplete="email"><small>Niemand außer dir und dem Admin sieht sie.</small></label>
  <label class="tick"><input type="checkbox" name="notify" value="1"<?= $u['notify'] ? ' checked' : '' ?>>Schick mir eine E-Mail, wenn <?= is_admin() ? 'Nachrichten, Vorschläge oder Meldungen' : 'neue Nachrichten' ?> warten</label>
  <?php if (!setting('mail_from')): ?><p class="small">Der E-Mail-Versand ist auf dieser Seite noch nicht eingerichtet<?= is_admin() ? '. Trag dafür unter Gestaltung eine Absenderadresse ein' : '' ?>.</p><?php endif ?>
  <button class="btn btn-accent" name="do" value="mail">Speichern</button></form>
<form method="post" class="form box"><?= csrf_field() ?><h2>Passwort ändern</h2><input type="hidden" autocomplete="username" value="<?= e($u['username']) ?>">
  <label>Aktuelles Passwort<input type="password" name="password" required autocomplete="current-password"></label>
  <label>Neues Passwort<input type="password" name="new" required minlength="10" autocomplete="new-password"><small>Mindestens 10 Zeichen</small></label>
  <button class="btn btn-accent" name="do" value="password">Passwort ändern</button></form>
<?php if (!is_admin()): ?><form method="post" class="form box" data-ask="Zugang mit allen Touren, Bildern und Nachrichten endgültig löschen?"><?= csrf_field() ?><h2>Zugang löschen</h2>
  <p>Damit verschwinden dein Steckbrief, deine Touren und Beiträge, deine Dateien und deine Nachrichten endgültig.</p>
  <label>Passwort zur Bestätigung<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn btn-danger" name="do" value="delete">Zugang endgültig löschen</button></form><?php endif ?>
</section>
