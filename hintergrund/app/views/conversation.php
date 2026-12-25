<section class="wrap narrow">
<p class="small"><a href="<?= e(url('konto/nachrichten')) ?>">Alle Nachrichten</a></p>
<div class="to"><?= avatar($c['with'], 'lg') ?><h1><?= e($c['with']['name']) ?></h1></div>
<ol class="chat"><?php foreach ($msgs as $m): $own = (int) $m['sender_id'] === (int) $u['id'] && $m['sender_id'] !== null; ?><li class="<?= $own ? 'own' : '' ?>"><p><?= nl2br(e($m['body'])) ?></p><small><?= $own ? 'Du, ' : '' ?><?= de_date($m['created'], true) ?></small></li><?php endforeach ?></ol>
<?php if ($c['guest']): ?>
  <div class="note note-info"><?= icon('mail') ?><div><strong class="note-t">Diese Nachricht kam von einem Gast</strong><p>Antworten geht nur per E-Mail. Dabei sieht der Gast deine eigene E-Mail-Adresse. Ob die angegebene Adresse wirklich der Person gehört, ist nicht geprüft.</p><p><a class="btn btn-accent" href="mailto:<?= e(rawurlencode($c['guest_email'])) ?>?subject=<?= rawurlencode('Deine Nachricht auf ' . setting('site_name')) ?>">Per E-Mail antworten</a></p></div></div>
<?php elseif ($blocked): ?><p class="small"><?= $iBlock ? 'Du hast diese Person gesperrt. Ihr könnt euch nicht mehr schreiben.' : 'Ihr könnt euch zurzeit nicht schreiben.' ?></p>
<?php else: ?><form method="post" class="form"><?= csrf_field() ?><label>Antwort<textarea name="body" rows="4" required maxlength="3000"></textarea></label><button class="btn btn-accent" name="do" value="send">Senden</button></form><?php endif ?>
<form method="post" class="row end" data-ask="Bist du sicher? Beim Löschen verschwindet die Unterhaltung auf beiden Seiten."><?= csrf_field() ?>
  <button class="link danger" name="do" value="delete">Unterhaltung löschen</button></form>
<?php if ($c['with_id']): ?><form method="post"><?= csrf_field() ?><button class="link" name="do" value="<?= $iBlock ? 'unblock' : 'block' ?>"><?= $iBlock ? 'Sperre aufheben' : 'Person sperren' ?></button></form><?php endif ?>
</section>
