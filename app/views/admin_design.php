<?php $c = setting('colors'); $b = setting('banner'); $i = setting('imprint'); $logo = setting('logo');
$in = fn($n, $v, $l, $x = '', $h = '') => '<label>' . $l . '<input name="s' . $n . '" value="' . e($v) . '" ' . $x . '>' . ($h ? "<small>$h</small>" : '') . '</label>';
$act = function ($k, $a) { $o = '<li class="act"><span class="grip" title="Verschieben">' . icon('grip') . '</span><input type="hidden" name="s[act][' . $k . '][key]" value="' . e($a['key']) . '"><label>Name<input name="s[act][' . $k . '][name]" value="' . e($a['name']) . '" maxlength="40"></label><label>Symbol<select name="s[act][' . $k . '][icon]">';
  foreach (['boot' => 'Schuh', 'peak' => 'Gipfel', 'carabiner' => 'Karabiner', 'bike' => 'Fahrrad', 'run' => 'Laufen', 'ski' => 'Ski', 'snow' => 'Schneeflocke', 'lake' => 'See', 'dog' => 'Hund', 'sun' => 'Sonne', 'group' => 'Gruppe', 'way' => 'Weg', 'map' => 'Karte'] as $x => $t) { $o .= '<option value="' . $x . '"' . ($a['icon'] === $x ? ' selected' : '') . ">$t</option>"; }
  $o .= '</select></label><label>Skala<select name="s[act][' . $k . '][scale]"><option value="">Keine</option>';
  foreach (scales() as $x => $t) { $o .= '<option value="' . $x . '"' . ($a['scale'] === $x ? ' selected' : '') . ">$t[0]</option>"; }
  return $o . '</select></label><button type="button" class="ico" data-remove aria-label="Entfernen">' . icon('trash') . '</button></li>'; }; ?>
<section class="wrap narrow"><h1>Gestaltung</h1>
<?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="form" id="design"><?= csrf_field() ?>
<fieldset class="box"><legend>Infobanner</legend>
  <label class="tick"><input type="checkbox" name="s[banner][on]" value="1"<?= $b['on'] ? ' checked' : '' ?>>Banner ganz oben auf jeder Seite zeigen</label>
  <?= $in('[banner][text]', $b['text'], 'Text', 'maxlength="240" placeholder="Zum Beispiel: Gemeinsame Skitour am Samstag, noch zwei Plätze frei"') ?>
  <div class="two"><?= $in('[banner][label]', $b['label'], 'Beschriftung des Links', 'maxlength="40" placeholder="Mehr dazu"') . $in('[banner][url]', $b['url'], 'Link-Ziel', 'placeholder="/touren oder https://…"') ?></div>
  <div class="two"><label>Farbe<select name="s[banner][color]"><?php foreach (['sign' => 'Wegweiser', 'accent' => 'Hauptfarbe', 'dark' => 'Nacht', 'warn' => 'Warnung'] as $k => $t): ?><option value="<?= $k ?>"<?= $b['color'] === $k ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select></label><?= $in('[banner][until]', $b['until'], 'Anzeigen bis (freiwillig)', 'type="date"') ?></div>
</fieldset>
<fieldset class="box"><legend>Name und Logo</legend>
  <?= $in('[site_name]', setting('site_name'), 'Name der Seite', 'required maxlength="60"') . $in('[tagline]', setting('tagline'), 'Kurzbeschreibung', 'maxlength="160"', 'Steht in Suchmaschinen und beim Teilen.') ?>
  <div class="logo" data-csrf="<?= csrf() ?>"><span class="mark big"><?= $logo && media($logo) ? img_tag($logo, '', true, '96px') : coconut('mark big') ?></span><input type="hidden" name="s[logo]" value="<?= e($logo) ?>"><div><label class="btn btn-line">Eigenes Logo wählen<input type="file" accept="image/jpeg,image/png,image/webp" class="sr"></label> <button type="button" class="link" data-logo-reset>Kokosnuss verwenden</button></div></div>
</fieldset>
<fieldset class="box"><legend>Farben</legend>
  <div class="pals"><?php foreach (palettes() as $n => [$x, $y]): ?><button type="button" class="pal" data-pal="<?= $x . ',' . $y ?>"><i style="background:<?= $x ?>"></i><i style="background:<?= $y ?>"></i><?= e($n) ?></button><?php endforeach ?></div>
  <div class="two"><?= $in('[colors][accent]', $c['accent'], 'Hauptfarbe', 'type="color"') . $in('[colors][sign]', $c['sign'], 'Wegweiserfarbe', 'type="color"') ?></div>
  <p class="small">Schriftfarben passen sich automatisch an, damit alles lesbar bleibt, auch im dunklen Modus.</p>
</fieldset>
<fieldset class="box"><legend>Aktivitäten</legend><ul class="acts"><?php foreach (setting('activities') as $k => $a) { echo $act($k, $a); } ?></ul>
  <template id="act"><?= $act('__N__', ['key' => '', 'name' => '', 'icon' => 'peak', 'scale' => '']) ?></template><button type="button" class="btn btn-line" data-add><?= icon('plus') ?>Aktivität hinzufügen</button></fieldset>
<fieldset class="box" id="impressum"><legend>Impressum</legend>
  <p class="small">Diese Angaben sind öffentlich. Als Betreiber einer Seite mit Inhalten anderer Leute brauchst du eine Anschrift, unter der du Post bekommst. Ein Postfach genügt nicht.</p>
  <?= $in('[imprint][name]', $i['name'], 'Vor- und Nachname', 'autocomplete="name"') ?><div class="two"><?= $in('[imprint][street]', $i['street'], 'Straße und Hausnummer', 'autocomplete="street-address"') . $in('[imprint][city]', $i['city'], 'PLZ und Ort') ?></div>
  <div class="two"><?= $in('[imprint][email]', $i['email'], 'E-Mail-Adresse', 'type="email"') . $in('[imprint][phone]', $i['phone'], 'Telefon (freiwillig)', 'type="tel"', 'Ohne Telefonnummer verweist das Impressum auf das Kontaktformular.') ?></div>
  <?= $in('[imprint][host]', $i['host'], 'Hosting-Anbieter mit Anschrift', 'placeholder="Firma, Straße, Ort"', 'Erscheint in der Datenschutzerklärung.') ?></fieldset>
<fieldset class="box"><legend>Fußzeile und E-Mail</legend><label>Text in der Fußzeile<textarea name="s[footer]" rows="3" maxlength="400"><?= e(setting('footer')) ?></textarea></label>
  <?= $in('[mail_from]', setting('mail_from'), 'Absender für Benachrichtigungen', 'type="email" placeholder="hallo@deine-domain.de"', 'Muss ein Postfach deiner Domain sein. Leer lassen schaltet den Versand ab.') ?></fieldset>
<fieldset class="box" id="oeffnen"><legend>Zugang für Besucher</legend>
  <label class="tick"><input type="checkbox" name="s[public]" value="1"<?= setting('public') ? ' checked' : '' ?>><span>Seite ist öffentlich<small>Ohne Haken sehen Besucher nur „Hier entsteht etwas“.</small></span></label>
  <label class="tick"><input type="checkbox" name="s[guest_tours]" value="1"<?= setting('guest_tours') ? ' checked' : '' ?>><span>Gäste dürfen Touren vorschlagen</span></label></fieldset>
<div class="savebar"><button class="btn btn-accent">Speichern</button></div>
</form></section>
