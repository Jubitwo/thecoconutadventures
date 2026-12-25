<section class="wrap narrow">
<h1><?= $isNew ? 'Hallo ' . e($u['name']) : 'Neues Passwort' ?></h1>
<p class="lead"><?= $isNew ? 'Richte deinen Zugang ein. Danach kannst du Touren veröffentlichen und deinen Steckbrief gestalten.' : 'Vergib ein neues Passwort für ' . e($u['username']) . '.' ?></p>
<?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="form"><?= csrf_field() ?>
  <?php if ($isNew): ?><label>Benutzername<input name="username" required minlength="3" maxlength="40" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e(input('username', 40)) ?>"></label><?php else: ?><input type="hidden" autocomplete="username" value="<?= e($u['username']) ?>"><?php endif ?>
  <label>Passwort<input type="password" name="password" required minlength="10" autocomplete="new-password"><small>Mindestens 10 Zeichen</small></label>
  <?php if ($isNew): ?><label class="tick"><input type="checkbox" name="rules" value="1" required><span>Ich bin mindestens 16 Jahre alt und halte mich an die <a href="<?= e(url('regeln')) ?>" target="_blank">Nutzungsregeln</a>. Den <a href="<?= e(url('datenschutz')) ?>" target="_blank">Datenschutzhinweis</a> habe ich gelesen.</span></label><?php endif ?>
  <button class="btn btn-accent">Los geht's</button>
</form>
</section>
