<section class="wrap narrow">
<?= coconut('mark big') ?>
<h1>Einrichtung</h1>
<p class="lead">Hier legst du den Admin-Zugang an. Das geht nur ein einziges Mal.</p>
<ul class="checks"><?php foreach ($checks as $t => $ok): ?><li class="<?= $ok ? 'ok' : 'bad' ?>"><?= icon($ok ? 'check' : 'x') . e($t) . ($ok ? '' : ' fehlt auf diesem Server') ?></li><?php endforeach ?></ul>
<?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="form"><?= csrf_field() ?>
  <label>Einrichtungscode<input name="code" required autocomplete="off" value="<?= e(input('code', 40)) ?>"><small>Steht in der Datei <code>data/einrichtungscode.txt</code> auf deinem Webspace. So kann niemand anderes die Seite übernehmen.</small></label>
  <label>Dein Anzeigename<input name="name" required maxlength="60" value="<?= e(input('name', 60)) ?>"><small>Dieser Name steht später bei deinen Touren.</small></label>
  <label>Benutzername zum Anmelden<input name="username" required minlength="3" maxlength="40" autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e(input('username', 40)) ?>"></label>
  <label>Passwort<input type="password" name="password" required minlength="10" autocomplete="new-password"><small>Mindestens 10 Zeichen</small></label>
  <label class="tick"><input type="checkbox" name="example" value="1" checked><span>Eine Beispieltour als Entwurf anlegen, damit ich den Baukasten ausprobieren kann</span></label>
  <button class="btn btn-accent">Seite einrichten</button>
</form>
</section>
