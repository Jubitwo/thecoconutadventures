<?php
declare(strict_types=1);

/*
 * Der Baukasten. Jeder Baustein ist hier einmal beschrieben (Felder) und einmal gezeichnet (render_block).
 * Editor und fertige Seite benutzen dieselbe Ausgabe. Ein neuer Baustein braucht nur einen Eintrag
 * in block_types() und einen Zweig in render_block().
 */

const MAX_BLOCKS = 80;

function block_types(): array
{
    static $t = null;
    $all = ['tour', 'beitrag', 'page', 'profile'];
    $links = ['text' => 'Text', 'url' => 'Link-Ziel'];
    return $t ??= [
        'text' => ['name' => 'Text', 'icon' => 'text', 'in' => $all, 'fields' => [
            'html' => ['rich', 'Text', ''],
        ]],
        'heading' => ['name' => 'Überschrift', 'icon' => 'heading', 'in' => $all, 'fields' => [
            'text' => ['text', 'Überschrift', 'Neue Überschrift'],
            'size' => ['select', 'Größe', 'l', ['xl' => 'Sehr groß', 'l' => 'Groß', 'm' => 'Mittel']],
        ]],
        'image' => ['name' => 'Bild', 'icon' => 'image', 'in' => $all, 'fields' => [
            'media' => ['image', 'Bild', ''],
            'caption' => ['text', 'Bildunterschrift', ''],
            'alt' => ['text', 'Was ist zu sehen? (für Blinde und Suchmaschinen)', ''],
            'shape' => ['select', 'Format', 'auto', ['auto' => 'Wie aufgenommen', 'wide' => 'Quer 16:9', 'four' => 'Quer 4:3', 'square' => 'Quadrat', 'tall' => 'Hoch 4:5', 'round' => 'Rund']],
        ]],
        'gallery' => ['name' => 'Galerie', 'icon' => 'gallery', 'in' => $all, 'fields' => [
            'images' => ['images', 'Bilder', []],
            'layout' => ['select', 'Anordnung', 'mosaic', ['mosaic' => 'Mosaik', 'grid' => 'Raster', 'strip' => 'Streifen zum Wischen']],
        ]],
        'video' => ['name' => 'Kurzvideo', 'icon' => 'video', 'in' => $all, 'fields' => [
            'media' => ['video', 'Video (höchstens 15 Sekunden)', ''],
            'caption' => ['text', 'Bildunterschrift', ''],
        ]],
        'facts' => ['name' => 'Tourdaten', 'icon' => 'facts', 'in' => ['tour'], 'fields' => []],
        'gpx' => ['name' => 'GPX-Strecke', 'icon' => 'track', 'in' => $all, 'fields' => [
            'media' => ['gpx', 'GPX-Datei', ''],
            'title' => ['text', 'Titel', 'Strecke'],
            'download' => ['check', 'GPX-Datei zum Herunterladen anbieten', true],
        ]],
        'list' => ['name' => 'Liste', 'icon' => 'list', 'in' => $all, 'fields' => [
            'title' => ['text', 'Titel', 'Das kommt in den Rucksack'],
            'items' => ['lines', 'Punkte (einer pro Zeile)', []],
            'style' => ['select', 'Zeichen', 'check', ['check' => 'Haken', 'dot' => 'Punkte', 'number' => 'Nummern']],
        ]],
        'note' => ['name' => 'Hinweis', 'icon' => 'note', 'in' => $all, 'fields' => [
            'kind' => ['select', 'Art', 'info', ['info' => 'Gut zu wissen', 'warn' => 'Achtung', 'tip' => 'Tipp']],
            'title' => ['text', 'Titel', 'Gut zu wissen'],
            'html' => ['rich', 'Text', ''],
        ]],
        'quote' => ['name' => 'Zitat', 'icon' => 'quote', 'in' => $all, 'fields' => [
            'text' => ['area', 'Zitat', ''],
            'source' => ['text', 'Von wem?', ''],
        ]],
        'button' => ['name' => 'Knopf', 'icon' => 'button', 'in' => $all, 'fields' => [
            'text' => ['text', 'Beschriftung', 'Mehr erfahren'],
            'url' => ['url', 'Link-Ziel', ''],
            'style' => ['select', 'Aussehen', 'sign', ['sign' => 'Wegweiser', 'accent' => 'Akzentfarbe', 'line' => 'Nur Rahmen']],
        ]],
        'divider' => ['name' => 'Trenner', 'icon' => 'line', 'in' => $all, 'fields' => [
            'style' => ['select', 'Art', 'ridge', ['ridge' => 'Bergkamm', 'line' => 'Linie', 'space' => 'Nur Abstand']],
        ]],
        'faq' => ['name' => 'Fragen & Antworten', 'icon' => 'help', 'in' => $all, 'fields' => [
            'items' => ['items', 'Fragen', [], ['q' => ['text', 'Frage'], 'a' => ['area', 'Antwort']]],
        ]],
        'hero' => ['name' => 'Titelbild', 'icon' => 'peak', 'in' => ['page'], 'fields' => [
            'title' => ['text', 'Titel', 'Neue Seite'],
            'text' => ['area', 'Text', ''],
            'media' => ['image', 'Hintergrundbild (leer: gezeichnete Berge)', ''],
            'btn' => ['text', 'Knopf: Beschriftung', ''],
            'url' => ['url', 'Knopf: Link-Ziel', ''],
            'btn2' => ['text', 'Zweiter Knopf: Beschriftung', ''],
            'url2' => ['url', 'Zweiter Knopf: Link-Ziel', ''],
            'height' => ['select', 'Höhe', 'l', ['l' => 'Groß', 'm' => 'Mittel', 's' => 'Flach']],
        ]],
        'signpost' => ['name' => 'Wegweiser', 'icon' => 'signpost', 'in' => ['page'], 'fields' => [
            'title' => ['text', 'Titel', 'Wohin heute?'],
            'text' => ['area', 'Text', ''],
        ]],
        'posts' => ['name' => 'Touren & Beiträge', 'icon' => 'cards', 'in' => ['page', 'profile'], 'fields' => [
            'title' => ['text', 'Titel', 'Neue Touren'],
            'kind' => ['select', 'Was zeigen?', 'tour', ['tour' => 'Touren', 'beitrag' => 'Beiträge', 'all' => 'Beides']],
            'activity' => ['activity', 'Nur diese Aktivität', ''],
            'count' => ['select', 'Wie viele?', '6', ['3' => '3', '6' => '6', '9' => '9', '12' => '12', '24' => '24']],
            'layout' => ['select', 'Anordnung', 'feature', ['feature' => 'Erste groß', 'grid' => 'Alle gleich', 'rows' => 'Kompakte Liste']],
        ]],
        'people' => ['name' => 'Leute', 'icon' => 'group', 'in' => ['page'], 'fields' => [
            'title' => ['text', 'Titel', 'Wer hier unterwegs ist'],
        ]],
        'traits' => ['name' => 'Steckbrief-Daten', 'icon' => 'user', 'in' => ['profile'], 'fields' => [
            'title' => ['text', 'Titel', 'So bin ich unterwegs'],
        ]],
    ];
}

const BLOCK_WIDTHS = [12 => 'Ganze Breite', 8 => 'Zwei Drittel', 6 => 'Halb', 4 => 'Ein Drittel'];
const BLOCK_BG = ['none' => 'Ohne', 'soft' => 'Zart', 'accent' => 'Akzent', 'sign' => 'Wegweiser', 'dark' => 'Nacht'];

function block_catalog(string $context): array
{
    $out = [];
    foreach (block_types() as $key => $b) {
        if (in_array($context, $b['in'], true)) {
            $out[$key] = ['name' => $b['name'], 'icon' => icon($b['icon']), 'fields' => (object) array_map(fn($f) => ['type' => $f[0], 'label' => $f[1], 'default' => $f[2], 'options' => $f[3] ?? null], $b['fields'])];
        }
    }
    return $out;
}

/* ---------- Eingaben prüfen ---------- */

/**
 * Prüft eine Bausteinliste vom Editor. Unbekanntes wird verworfen, HTML gereinigt,
 * Dateien nur übernommen, wenn sie dem Absender gehören. Gibt [Bausteine, Datei-Kennungen] zurück.
 */
function sanitize_blocks(mixed $in, string $context, string $refType, int $refId): array
{
    $out = [];
    $used = [];
    $take = function (mixed $id, string $type) use (&$used, $refType, $refId): string {
        if (!is_string($id) || $id === '' || !media_usable($id, $type, $refType, $refId)) {
            return '';
        }
        return $used[] = $id;
    };
    foreach (array_slice(is_array($in) ? array_values($in) : [], 0, MAX_BLOCKS) as $b) {
        $type = is_array($b) && is_string($b['type'] ?? null) ? $b['type'] : '';
        $def = block_types()[$type] ?? null;
        if (!$def || !in_array($context, $def['in'], true)) {
            continue;
        }
        $data = [];
        foreach ($def['fields'] as $k => $f) {
            $v = $b['data'][$k] ?? $f[2];
            $data[$k] = match ($f[0]) {
                'text' => clean($v, 200),
                'area' => clean($v, 2000, true),
                'rich' => clean_html(is_string($v) ? $v : ''),
                'url' => safe_url($v),
                'check' => (bool) $v,
                'select' => is_scalar($v) && isset($f[3][(string) $v]) ? (string) $v : $f[2],
                'activity' => is_string($v) && activity($v) ? $v : '',
                'image', 'video', 'gpx' => $take($v, $f[0]),
                'lines' => array_values(array_filter(array_map(fn($l) => clean($l, 300), array_slice(is_array($v) ? $v : [], 0, 60)), fn($l) => $l !== '')),
                'images' => array_values(array_filter(array_map(fn($i) => is_array($i) && ($m = $take($i['media'] ?? '', 'image')) ? ['media' => $m, 'caption' => clean($i['caption'] ?? '', 200)] : null, array_slice(is_array($v) ? $v : [], 0, 40)))),
                'items' => array_values(array_map(fn($i) => array_combine(array_keys($f[3]), array_map(fn($sk) => clean(is_array($i) ? $i[$sk] ?? '' : '', $f[3][$sk][0] === 'area' ? 3000 : 200, $f[3][$sk][0] === 'area'), array_keys($f[3]))), array_slice(is_array($v) ? $v : [], 0, 40))),
            };
        }
        $w = (int) ($b['w'] ?? 12);
        $out[] = [
            'id' => is_string($b['id'] ?? null) && preg_match('/^[a-z0-9]{1,16}$/', $b['id']) ? $b['id'] : bin2hex(random_bytes(5)),
            'type' => $type,
            'w' => isset(BLOCK_WIDTHS[$w]) ? $w : 12,
            'bg' => is_string($b['bg'] ?? null) && isset(BLOCK_BG[$b['bg']]) ? $b['bg'] : 'none',
            'align' => ($b['align'] ?? '') === 'center' ? 'center' : 'left',
            'data' => $data,
        ];
    }
    return [$out, $used];
}

/** Lässt nur einfache Textauszeichnung durch. Alles andere wird zu reinem Text. */
function clean_html(string $html): string
{
    $html = mb_substr(mb_scrub($html), 0, 40000);
    if (trim($html) === '') {
        return '';
    }
    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><body><div>' . $html . '</div></body>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $out = '';
    foreach ($doc->getElementsByTagName('body')->item(0)?->childNodes ?? [] as $n) {
        $out .= clean_node($n, 0);
    }
    $out = preg_replace('~<p>(\s|<br>)*</p>~u', '', $out) ?? '';
    // Loser Text ohne Absatz bekommt einen.
    return $out !== '' && !preg_match('~<(p|ul|ol)>~', $out) ? "<p>$out</p>" : trim($out);
}

function clean_node(DOMNode $n, int $depth): string
{
    if ($n instanceof DOMText) {
        return e(str_replace("\u{00A0}", ' ', $n->data));
    }
    if (!$n instanceof DOMElement || $depth > 40) {
        return '';
    }
    $tag = strtolower($n->tagName);
    if (in_array($tag, ['script', 'style', 'template', 'svg', 'math', 'iframe', 'object', 'noscript', 'textarea', 'title', 'head'], true)) {
        return '';
    }
    $in = '';
    foreach ($n->childNodes as $c) {
        $in .= clean_node($c, $depth + 1);
    }
    $map = ['b' => 'strong', 'strong' => 'strong', 'i' => 'em', 'em' => 'em', 'p' => 'p', 'ul' => 'ul', 'ol' => 'ol', 'li' => 'li'];
    if ($tag === 'br') {
        return '<br>';
    }
    if ($tag === 'a') {
        $u = safe_url($n->getAttribute('href'));
        return $u && trim($in) !== '' ? '<a href="' . e($u) . '">' . $in . '</a>' : $in;
    }
    if (preg_match('/^(div|h[1-6]|blockquote|section|article)$/', $tag)) {
        return preg_match('~<(p|ul|ol)>~', $in) || trim($in) === '' ? $in : "<p>$in</p>";
    }
    return isset($map[$tag]) && trim($in) !== '' ? "<{$map[$tag]}>$in</{$map[$tag]}>" : $in;
}

/** Links in gespeichertem Text: Unterordner beachten, fremde Seiten kennzeichnen. */
function rich(string $html): string
{
    return preg_replace_callback('~<a href="([^"]*)">~', function ($m) {
        $u = html_entity_decode($m[1], ENT_QUOTES);
        return '<a href="' . e(href($u)) . '"' . (str_starts_with($u, 'http') ? ' rel="noopener nofollow ugc"' : '') . '>';
    }, $html) ?? '';
}

/* ---------- Zeichnen ---------- */

/** $ctx: 'post' bzw. 'person' (Datensatz), 'edit' (im Editor), 'h1' (Seite hat schon eine Hauptüberschrift). */
function render_blocks(array $blocks, array $ctx = []): string
{
    $o = '<div class="blocks">';
    foreach ($blocks as $i => $b) {
        $html = render_block($b, $ctx + ['first' => $i === 0]);
        if ($html !== '') {
            $o .= '<div class="' . block_class($b) . '">' . $html . '</div>';
        }
    }
    return $o . '</div>';
}

function block_class(array $b): string
{
    return "b b-{$b['type']} w{$b['w']} bg-{$b['bg']} al-{$b['align']}";
}

function render_block(array $b, array $ctx): string
{
    $d = $b['data'];
    $edit = !empty($ctx['edit']);
    $empty = fn(string $t) => $edit ? '<p class="ph">' . icon(block_types()[$b['type']]['icon']) . e($t) . '</p>' : '';
    $title = fn(string $t) => $t === '' ? '' : '<h2>' . e($t) . '</h2>';
    $cap = fn(string $t) => $t === '' ? '' : '<figcaption>' . e($t) . '</figcaption>';
    $sizes = '(min-width: 1200px) ' . (int) ($b['w'] / 12 * 1120) . 'px, 100vw';

    switch ($b['type']) {
        case 'text':
            return $d['html'] === '' ? $empty('Hier steht dein Text.') : '<div class="rich">' . rich($d['html']) . '</div>';

        case 'heading':
            return $d['text'] === '' ? $empty('Überschrift eingeben') : '<h2 class="h-' . $d['size'] . '">' . e($d['text']) . '</h2>';

        case 'image':
            if (!$d['media'] || !media($d['media'])) {
                return $empty('Noch kein Bild ausgewählt');
            }
            return '<figure class="sh-' . $d['shape'] . '"><a class="zoom" href="' . e(media_url($d['media'])) . '">' . img_tag($d['media'], $d['alt'] ?: $d['caption'], false, $sizes, empty($ctx['first'])) . '</a>' . $cap($d['caption']) . '</figure>';

        case 'gallery':
            $imgs = array_filter($d['images'], fn($i) => media($i['media']));
            if (!$imgs) {
                return $empty('Noch keine Bilder in der Galerie');
            }
            $o = '<div class="gal gal-' . $d['layout'] . ' n' . min(5, count($imgs)) . '">';
            foreach ($imgs as $i) {
                $o .= '<figure><a class="zoom" href="' . e(media_url($i['media'])) . '">' . img_tag($i['media'], $i['caption'], false, '(min-width: 900px) 560px, 100vw') . '</a>' . $cap($i['caption']) . '</figure>';
            }
            return $o . '</div>';

        case 'video':
            if (!$d['media'] || !media($d['media'])) {
                return $empty('Noch kein Video ausgewählt');
            }
            return '<figure><video controls playsinline preload="metadata" src="' . e(media_url($d['media'])) . '#t=0.1"></video>' . $cap($d['caption']) . '</figure>';

        case 'facts':
            $f = facts_html($ctx['post'] ?? []);
            return $f ?: $empty('Fülle rechts die Tourdaten aus, dann erscheinen sie hier.');

        case 'gpx':
            $g = $d['media'] ? gpx_load($d['media']) : null;
            return $g ? gpx_html($d, $g) : $empty('Noch keine GPX-Datei ausgewählt');

        case 'list':
            if (!$d['items']) {
                return $empty('Noch keine Punkte in der Liste');
            }
            $tag = $d['style'] === 'number' ? 'ol' : 'ul';
            return $title($d['title']) . "<$tag class=\"li-{$d['style']}\">" . implode('', array_map(fn($i) => '<li>' . ($d['style'] === 'check' ? icon('check') : '') . '<span>' . e($i) . '</span></li>', $d['items'])) . "</$tag>";

        case 'note':
            if ($d['title'] === '' && $d['html'] === '') {
                return $empty('Hinweis eingeben');
            }
            return '<div class="note note-' . $d['kind'] . '" role="note">' . icon(['info' => 'help', 'warn' => 'note', 'tip' => 'sun'][$d['kind']]) . '<div>' . ($d['title'] ? '<strong class="note-t">' . e($d['title']) . '</strong>' : '') . '<div class="rich">' . rich($d['html']) . '</div></div></div>';

        case 'quote':
            return $d['text'] === '' ? $empty('Zitat eingeben') : '<blockquote><p>' . nl2br(e($d['text'])) . '</p>' . ($d['source'] ? '<cite>' . e($d['source']) . '</cite>' : '') . '</blockquote>';

        case 'button':
            if ($d['text'] === '' || ($d['url'] === '' && !$edit)) {
                return $empty('Beschriftung und Link-Ziel eingeben');
            }
            return btn($d['text'], $d['url'], $d['style']);

        case 'divider':
            if ($d['style'] === 'space') {
                return '<div class="gap"></div>';
            }
            if ($d['style'] === 'line') {
                return '<hr>';
            }
            $pts = ridge(crc32($b['id']) & 0xFFFF, 34, 30, 64);
            $p = '';
            foreach ($pts as $i => $y) {
                $p .= ($p ? 'L' : 'M') . $i * 20 . ' ' . round($y, 1);
            }
            return '<svg class="ridge" viewBox="0 0 1280 60" preserveAspectRatio="none" aria-hidden="true"><path d="' . $p . '"/></svg>';

        case 'faq':
            if (!$d['items']) {
                return $empty('Noch keine Fragen');
            }
            return implode('', array_map(fn($i) => '<details><summary>' . e($i['q']) . '</summary><p>' . nl2br(e($i['a'])) . '</p></details>', $d['items']));

        case 'hero':
            $h = !empty($ctx['first']) || $edit ? 'h1' : 'h2';
            return '<div class="hero hero-' . $d['height'] . ($d['media'] ? ' has-img' : '') . '">'
                . ($d['media'] && media($d['media']) ? img_tag($d['media'], '', false, '100vw', false) : scenery(4, '', 1600, 800, '', true))
                . '<div class="hero-in"><' . $h . '>' . e($d['title']) . "</$h>" . ($d['text'] ? '<p>' . nl2br(e($d['text'])) . '</p>' : '')
                . '<div class="row">' . ($d['btn'] ? btn($d['btn'], $d['url'], 'sign') : '') . ($d['btn2'] ? btn($d['btn2'], $d['url2'], 'line') : '') . '</div></div></div>';

        case 'signpost':
            return '<div class="sp"><div class="sp-t">' . $title($d['title']) . ($d['text'] ? '<p>' . nl2br(e($d['text'])) . '</p>' : '') . '</div>' . signpost_html() . '</div>';

        case 'posts':
            $where = "p.status = 'published' AND (p.author_id IS NULL OR u.status = 'active')";
            $args = [];
            if ($d['kind'] !== 'all') {
                $where .= ' AND p.kind = ?';
                $args[] = $d['kind'];
            }
            if ($d['activity']) {
                $where .= ' AND p.activity = ?';
                $args[] = $d['activity'];
            }
            if (isset($ctx['person'])) {
                $where .= ' AND p.author_id = ?';
                $args[] = $ctx['person']['id'];
            }
            // Bei „Erste groß“ einen mehr laden, damit die Reihen darunter voll werden.
            $list = post_list($where, $args, (int) $d['count'] + ($d['layout'] === 'feature' ? 1 : 0));
            if (!$list) {
                return $edit || !isset($ctx['person']) ? $title($d['title']) . '<p class="ph">' . icon('peak') . ($edit ? 'Hier erscheinen die Einträge, sobald welche veröffentlicht sind.' : 'Hier ist noch nichts veröffentlicht. Die erste Tour kommt bestimmt.') . '</p>' : '';
            }
            return $title($d['title']) . cards_html($list, $d['layout']);

        case 'people':
            $p = people_list(12);
            return $p ? $title($d['title']) . people_html($p) : $empty('Hier erscheinen alle, die ihren Steckbrief ausgefüllt haben.');

        case 'traits':
            $t = traits_html($ctx['person'] ?? []);
            return $t ? $title($d['title']) . $t : $empty('Wähle rechts aus, wie du unterwegs bist.');
    }
    return '';
}

function btn(string $text, string $url, string $style = 'accent'): string
{
    return '<a class="btn btn-' . e($style) . '" href="' . e(href($url ?: '#')) . '"' . (str_starts_with($url, 'http') ? ' rel="noopener nofollow ugc"' : '') . '>' . e($text) . '</a>';
}

function gpx_html(array $d, array $g): string
{
    $s = $g['stats'];
    $profile = gpx_profile_svg($g);
    $facts = '<span>' . icon('way') . num($s['km'], 1) . ' km</span>'
        . ($s['up'] !== null ? '<span>' . icon('up') . num($s['up']) . ' hm</span><span>' . icon('down') . num($s['down']) . ' hm</span><span>' . icon('peak') . num($s['high']) . ' m</span>' : '');
    return '<div class="gpx" data-gpx="' . e(enc(['segs' => $g['segs'], 'wpts' => $g['wpts']])) . '">'
        . '<div class="gpx-head">' . ($d['title'] ? '<h2>' . e($d['title']) . '</h2>' : '') . '<p class="mini">' . $facts . '</p></div>'
        . '<div class="gpx-map">' . gpx_shape_svg($g) . '<div class="gpx-ask"><button type="button" class="btn btn-accent gpx-load">' . icon('map') . 'Karte laden</button>'
        . '<p>Die Karte kommt von OpenTopoMap und OpenStreetMap. Beim Laden wird deine IP-Adresse dorthin übertragen. <a href="' . e(url('datenschutz')) . '">Datenschutz</a></p></div></div>'
        . $profile . ($profile ? '<p class="gpx-read" aria-live="off">Fahre mit Maus oder Finger über das Profil, um Höhe und Kilometer zu sehen.</p>' : '')
        . (!empty($d['download']) ? '<p><a class="btn btn-line" href="' . e(url('gpx/' . $d['media'] . '.gpx')) . '" download>' . icon('save') . 'GPX herunterladen</a></p>' : '') . '</div>';
}

function signpost_html(): string
{
    $count = [];
    foreach (rows("SELECT p.activity, COUNT(*) n FROM posts p LEFT JOIN users u ON u.id = p.author_id WHERE p.kind = 'tour' AND p.status = 'published' AND (p.author_id IS NULL OR u.status = 'active') GROUP BY p.activity") as $r) {
        $count[$r['activity']] = (int) $r['n'];
    }
    $o = '<nav class="signs" aria-label="Touren nach Aktivität">';
    foreach (setting('activities') as $a) {
        $n = $count[$a['key']] ?? 0;
        $o .= '<a class="sign" href="' . e(url('touren?aktivitaet=' . $a['key'])) . '">' . icon($a['icon']) . '<span>' . e($a['name']) . '</span><em>' . $n . ' <span class="sr">' . ($n === 1 ? 'Tour' : 'Touren') . '</span></em></a>';
    }
    return $o . '</nav>';
}
