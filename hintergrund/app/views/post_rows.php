<?php if ($list): ?><ul class="rows">
<?php foreach ($list as $p): $act = fn($do, $label, $class = 'link', $ask = '') => '<form method="post" action="' . e(url('konto/inhalt/' . $p['id'])) . '"' . ($ask ? ' data-ask="' . e($ask) . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="back" value="' . e($back) . '"><button class="' . $class . '" name="do" value="' . $do . '">' . $label . '</button></form>'; ?>
<li><div class="thumb"><?= post_cover($p, true, '120px') ?></div>
  <div class="rows-b"><strong><a href="<?= e(url('konto/bearbeiten/' . $p['id'])) ?>"><?= e($p['title']) ?></a></strong>
  <span><b class="st st-<?= e($p['status']) ?>"><?= e(POST_STATUS[$p['status']]) ?></b> <?= $p['kind'] === 'tour' ? 'Tour' : 'Beitrag' ?><?= $back ? ' von ' . e(author_name($p)) : '' ?>, <?= de_date($p['updated']) ?></span></div>
  <div class="rows-a">
  <?php if ($p['status'] === 'trash'): ?><?= $act('restore', 'Zurückholen') . $act('delete', 'Endgültig löschen', 'link danger', 'Endgültig löschen? Text und Bilder sind danach weg.') ?>
  <?php elseif ($p['status'] === 'rejected'): ?><?= $act('restore', 'Wieder prüfen') . $act('trash', 'In den Papierkorb') ?>
  <?php else: ?><a href="<?= e(url('konto/bearbeiten/' . $p['id'])) ?>"><?= $p['status'] === 'pending' ? 'Prüfen' : 'Bearbeiten' ?></a><a href="<?= e(post_url($p)) ?>">Ansehen</a><?= $p['status'] === 'pending' ? $act('reject', 'Ablehnen') : $act('trash', 'In den Papierkorb') ?><?php endif ?>
  </div></li>
<?php endforeach ?></ul><?php endif ?>
