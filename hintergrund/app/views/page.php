<?php if (!$hasHero): ?><div class="wrap head"><h1<?= $p['slug'] === 'start' ? ' class="sr"' : '' ?>><?= e($p['title']) ?></h1></div><?php endif ?>
<div class="wrap page-body"><?= render_blocks($blocks) ?></div>
