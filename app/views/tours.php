<?php $sel = fn($a, $b) => (string) $a === (string) $b ? ' selected' : ''; $any = $f['q'] !== '' || $f['aktivitaet'] || $f['anspruch'] || $f['jahreszeit'] || $f['hund']; ?>
<div class="wrap head"><h1>Touren</h1></div>
<div class="wrap">
<nav class="sign-row" aria-label="Aktivität">
  <?php $keep = array_filter(['q' => $f['q'], 'anspruch' => $f['anspruch'], 'jahreszeit' => $f['jahreszeit'], 'hund' => $f['hund'], 'sort' => $f['sort']]); ?>
  <a class="chip" href="<?= e(url('touren') . ($keep ? '?' . http_build_query($keep) : '')) ?>"<?= activity($f['aktivitaet']) ? '' : ' aria-current="true"' ?>>Alle</a>
  <?php foreach (setting('activities') as $a): ?><a class="chip" href="<?= e(url('touren') . '?' . http_build_query(['aktivitaet' => $a['key']] + $keep)) ?>"<?= $f['aktivitaet'] === $a['key'] ? ' aria-current="true"' : '' ?>><?= icon($a['icon']) . e($a['name']) ?></a><?php endforeach ?>
</nav>
<form class="filter" method="get" action="<?= e(url('touren')) ?>">
  <?php if (activity($f['aktivitaet'])): ?><input type="hidden" name="aktivitaet" value="<?= e($f['aktivitaet']) ?>"><?php endif ?>
  <label class="grow">Suche<input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Ort, Gipfel, Stichwort"></label>
  <label>Anspruch<select name="anspruch"><option value="">Alle</option><?php foreach (DIFFICULTY as $k => $v): ?><option value="<?= $k ?>"<?= $sel($k, $f['anspruch']) ?>><?= $v ?></option><?php endforeach ?></select></label>
  <label>Jahreszeit<select name="jahreszeit"><option value="">Alle</option><?php foreach (SEASONS as $k => $v): ?><option value="<?= $k ?>"<?= $sel($k, $f['jahreszeit']) ?>><?= $v ?></option><?php endforeach ?></select></label>
  <label>Sortieren<select name="sort"><option value="">Neueste zuerst</option><option value="kurz"<?= $sel('kurz', $f['sort']) ?>>Kürzeste zuerst</option><option value="hoch"<?= $sel('hoch', $f['sort']) ?>>Meiste Höhenmeter</option></select></label>
  <label class="tick"><input type="checkbox" name="hund" value="1"<?= $f['hund'] ? ' checked' : '' ?>>Mit Hund</label>
  <button class="btn btn-accent">Anwenden</button>
</form>
<?php if ($list): ?>
  <p class="small"><?= $total . ($total === 1 ? ' Tour' : ' Touren') ?></p>
  <?= cards_html($list) . pager($pageNo, $pages) ?>
<?php elseif ($any): ?>
  <div class="empty"><h2>Keine Tour passt zu dieser Auswahl</h2><p><a href="<?= e(url('touren')) ?>">Auswahl zurücksetzen</a></p></div>
<?php else: ?>
  <div class="empty"><h2>Noch keine Touren</h2><p>Hier fehlt die erste Tour. <a href="<?= e(url('vorschlagen')) ?>">Trag eine ein</a></p></div>
<?php endif ?>
</div>
