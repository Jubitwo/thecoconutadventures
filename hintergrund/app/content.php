<?php
declare(strict_types=1);

/* Touren, Beiträge, Seiten und Steckbriefe: laden, anzeigen, speichern. */

const SEASONS = ['fruehling' => 'Frühling', 'sommer' => 'Sommer', 'herbst' => 'Herbst', 'winter' => 'Winter'];
const DIFFICULTY = [1 => 'Leicht', 2 => 'Mittel', 3 => 'Schwer'];
const DOG = ['ja' => 'Gut mit Hund', 'bedingt' => 'Bedingt mit Hund', 'nein' => 'Nicht mit Hund'];
const POST_STATUS = ['draft' => 'Entwurf', 'pending' => 'Vorschlag', 'published' => 'Veröffentlicht', 'rejected' => 'Abgelehnt', 'trash' => 'Papierkorb'];

function trait_options(): array
{
    return [
        'season' => ['Am liebsten im', ['winter' => 'Winter', 'sommer' => 'Sommer', 'immer' => 'ganzen Jahr']],
        'company' => ['Unterwegs', ['allein' => 'Eher allein', 'zuzweit' => 'Eher zu zweit', 'gruppe' => 'Eher in der Gruppe', 'egal' => 'Mal so, mal so']],
        'dog' => ['Hund', ['ja' => 'Mit Hund', 'manchmal' => 'Manchmal mit Hund', 'nein' => 'Ohne Hund']],
        'pace' => ['Tempo', ['gemuetlich' => 'Gemütlich', 'zuegig' => 'Zügig', 'sportlich' => 'Sportlich']],
    ];
}

function activity(string $key): ?array
{
    foreach (setting('activities') as $a) {
        if ($a['key'] === $key) {
            return $a;
        }
    }
    return null;
}

function hydrate_post(array $p): array
{
    $p['blocks'] = json_decode($p['blocks'], true) ?: [];
    $p['seasons'] = array_values(array_filter(explode(',', $p['seasons'])));
    return $p;
}

function post_list(string $where, array $args = [], int $limit = 24, int $offset = 0, string $order = 'p.published DESC, p.id DESC'): array
{
    return array_map('hydrate_post', rows("SELECT p.*, u.name author_name, u.slug author_slug, u.avatar author_avatar FROM posts p LEFT JOIN users u ON u.id = p.author_id WHERE $where ORDER BY $order LIMIT $limit OFFSET $offset", $args));
}

function post_url(array $p): string
{
    return url(($p['kind'] === 'tour' ? 'tour/' : 'beitrag/') . $p['slug']);
}

/** Titelbild oder ersatzweise eine gezeichnete Landschaft, für jede Tour eine eigene. */
function post_cover(array $p, bool $small = true, string $sizes = '(min-width: 900px) 380px, 100vw'): string
{
    if (!empty($p['cover']) && media($p['cover'])) {
        return img_tag($p['cover'], '', $small, $sizes, $small);
    }
    return scenery((int) ($p['id'] ?? 1), activity($p['activity'] ?? '')['icon'] ?? '');
}

function mini_facts(array $p): string
{
    $o = '';
    foreach ([['way', $p['km'], km($p['km']) . ' km'], ['up', $p['up'], num($p['up']) . ' hm'], ['time', $p['minutes'], duration_text((int) $p['minutes'])]] as [$i, $v, $t]) {
        $o .= $v ? '<span>' . icon($i) . $t . '</span>' : '';
    }
    return $o === '' ? '' : '<p class="mini">' . $o . '</p>';
}

function sign_tag(array $p): string
{
    $a = activity($p['activity'] ?? '');
    return $a ? '<span class="sign tag">' . icon($a['icon']) . e($a['name']) . '</span>' : '';
}

function author_name(array $p): string
{
    return $p['author_name'] ?? null ?: ($p['guest_name'] !== '' ? $p['guest_name'] . ' (Gast)' : 'Gast');
}

function cards_html(array $list, string $layout = 'grid'): string
{
    $o = '<div class="cards cards-' . e($layout) . '">';
    foreach ($list as $i => $p) {
        $big = $layout === 'feature' && $i === 0;
        $o .= '<article class="card"><a href="' . e(post_url($p)) . '"><div class="card-pic">' . post_cover($p, !$big, $big ? '(min-width: 900px) 760px, 100vw' : '(min-width: 900px) 380px, 100vw') . ($p['kind'] === 'tour' ? sign_tag($p) : '') . '</div>'
            . '<div class="card-b"><h3>' . e($p['title']) . '</h3>' . ($p['region'] ? '<p class="where">' . icon('pin') . e($p['region']) . '</p>' : '')
            . ($p['summary'] ? '<p class="sum">' . e($p['summary']) . '</p>' : '') . mini_facts($p) . '<p class="by">' . e(author_name($p)) . ' · ' . de_date($p['published'] ?? $p['updated']) . '</p></div></a></article>';
    }
    return $o . '</div>';
}

function facts_html(array $p): string
{
    if (!$p) {
        return '';
    }
    $scale = scales()[activity($p['activity'])['scale'] ?? ''] ?? null;
    $f = [
        ['way', 'Strecke', $p['km'] ? km($p['km']) . ' km' : ''], ['up', 'Aufstieg', $p['up'] ? num($p['up']) . ' hm' : ''], ['down', 'Abstieg', $p['down'] ? num($p['down']) . ' hm' : ''],
        ['time', 'Gehzeit', duration_text((int) $p['minutes'])], ['peak', 'Höchster Punkt', $p['high'] ? num($p['high']) . ' m' : ''],
        ['facts', 'Anspruch', trim((DIFFICULTY[$p['difficulty']] ?? '') . ($p['scale'] ? ' (' . $p['scale'] . ')' : ''))],
        ['sun', 'Jahreszeit', implode(', ', array_map(fn($s) => SEASONS[$s] ?? '', $p['seasons']))], ['dog', 'Hund', DOG[$p['dog']] ?? ''], ['cal', 'Unterwegs am', de_date($p['tour_date'])],
    ];
    if (in_array(activity($p['activity'])['icon'] ?? '', ['bike', 'run', 'ski'], true)) {
        $f[3][1] = 'Zeit';
    }
    $o = '';
    foreach ($f as [$i, $l, $v]) {
        $o .= $v !== '' ? '<div>' . icon($i) . '<dt>' . $l . '</dt><dd>' . e($v) . '</dd></div>' : '';
    }
    return $o === '' ? '' : '<dl class="facts">' . $o . '</dl>' . ($p['scale'] && $scale ? '<p class="small">Bewertung nach ' . e($scale[0]) . '</p>' : '');
}

/* ---------- Leute ---------- */

function hydrate_user(array $u): array
{
    $u['traits'] = json_decode($u['traits'], true) ?: [];
    $u['blocks'] = json_decode($u['blocks'], true) ?: [];
    return $u;
}

function avatar(array $u, string $class = ''): string
{
    if (!empty($u['avatar']) && media($u['avatar'])) {
        return '<span class="ava ' . $class . '">' . img_tag($u['avatar'], '', true, '160px') . '</span>';
    }
    $ini = implode('', array_map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice(preg_split('/\s+/u', trim($u['name'] ?? '')) ?: [], 0, 2)));
    return '<span class="ava ' . $class . '" aria-hidden="true"><b>' . e($ini ?: '?') . '</b></span>';
}

function people_list(int $limit = 200): array
{
    return array_map('hydrate_user', rows("SELECT u.*, (SELECT COUNT(*) FROM posts p WHERE p.author_id = u.id AND p.status = 'published' AND p.kind = 'tour') tours FROM users u WHERE u.status = 'active' AND (u.tagline <> '' OR u.avatar <> '' OR u.traits <> '{}' OR tours > 0) ORDER BY tours DESC, u.id LIMIT $limit"));
}

function people_html(array $list): string
{
    $o = '<div class="people">';
    foreach ($list as $u) {
        $o .= '<a class="person theme" href="' . e(url('profil/' . $u['slug'])) . '"' . ($u['accent'] ? ' style="' . accent_vars($u['accent']) . '"' : '') . '>' . avatar($u) . '<strong>' . e($u['name']) . '</strong>'
            . ($u['tagline'] ? '<span>' . e($u['tagline']) . '</span>' : '') . '<small>' . $u['tours'] . ($u['tours'] == 1 ? ' Tour' : ' Touren') . '</small></a>';
    }
    return $o . '</div>';
}

function traits_html(array $u): string
{
    $t = $u['traits'] ?? [];
    $o = '';
    foreach ($t['activities'] ?? [] as $k) {
        if ($a = activity($k)) {
            $o .= '<li>' . icon($a['icon']) . e($a['name']) . '</li>';
        }
    }
    $icons = ['season' => 'sun', 'company' => 'group', 'dog' => 'dog', 'pace' => 'time'];
    foreach (trait_options() as $k => [$label, $opts]) {
        if (isset($opts[$t[$k] ?? ''])) {
            $o .= '<li>' . icon($k === 'season' && $t[$k] === 'winter' ? 'snow' : $icons[$k]) . e(($k === 'season' ? 'Am liebsten im ' : '') . $opts[$t[$k]]) . '</li>';
        }
    }
    $o .= !empty($t['region']) ? '<li>' . icon('pin') . e($t['region']) . '</li>' : '';
    return $o === '' ? '' : '<ul class="traits">' . $o . '</ul>';
}

/* ---------- Angaben prüfen ---------- */

function int_or_null(mixed $v, int $max): ?int
{
    $v = is_scalar($v) ? str_replace(',', '.', trim((string) $v)) : '';
    return is_numeric($v) && $v > 0 ? (int) min($max, round((float) $v)) : null;
}

function sanitize_post_meta(array $m, string $kind, int $refId): array
{
    $cover = is_string($m['cover'] ?? null) && media_usable($m['cover'], 'image', 'post', $refId) ? $m['cover'] : '';
    $out = ['title' => clean($m['title'] ?? '', 120), 'summary' => clean($m['summary'] ?? '', 280), 'cover' => $cover, 'accent' => hex_color($m['accent'] ?? ''), 'region' => clean($m['region'] ?? '', 80)];
    if ($kind === 'tour') {
        $km = str_replace(',', '.', clean($m['km'] ?? '', 12));
        $date = clean($m['tour_date'] ?? '', 10);
        $act = is_string($m['activity'] ?? null) && activity($m['activity']) ? $m['activity'] : '';
        $scale = clean($m['scale'] ?? '', 12);
        $out += [
            'activity' => $act, 'difficulty' => isset(DIFFICULTY[(int) ($m['difficulty'] ?? 0)]) ? (int) $m['difficulty'] : 0,
            'scale' => in_array($scale, scales()[activity($act)['scale'] ?? ''][1] ?? [], true) ? $scale : '',
            'km' => is_numeric($km) && $km > 0 ? min(2000, round((float) $km, 1)) : null,
            'up' => int_or_null($m['up'] ?? '', 30000), 'down' => int_or_null($m['down'] ?? '', 30000), 'high' => int_or_null($m['high'] ?? '', 9000), 'minutes' => int_or_null($m['minutes'] ?? '', 20000),
            'seasons' => implode(',', array_values(array_intersect(array_keys(SEASONS), is_array($m['seasons'] ?? null) ? $m['seasons'] : []))),
            'dog' => isset(DOG[clean($m['dog'] ?? '', 10)]) ? clean($m['dog'], 10) : '',
            'tour_date' => preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $date, $x) && checkdate((int) $x[2], (int) $x[3], (int) $x[1]) ? $date : '',
        ];
    }
    return $out;
}

function sanitize_user_meta(array $m, array $u): array
{
    $t = ['activities' => array_values(array_filter(is_array($m['activities'] ?? null) ? $m['activities'] : [], fn($k) => is_string($k) && activity($k)))];
    foreach (trait_options() as $k => [, $opts]) {
        if (is_string($m[$k] ?? null) && isset($opts[$m[$k]])) {
            $t[$k] = $m[$k];
        }
    }
    if ($r = clean($m['region'] ?? '', 80)) {
        $t['region'] = $r;
    }
    $t = array_filter($t);
    return [
        'name' => clean($m['name'] ?? '', 60) ?: $u['name'], 'tagline' => clean($m['tagline'] ?? '', 140), 'accent' => hex_color($m['accent'] ?? ''),
        'avatar' => is_string($m['avatar'] ?? null) && media_usable($m['avatar'], 'image', 'user', (int) $u['id']) ? $m['avatar'] : '',
        'traits' => $t ? enc($t) : '{}', 'contact' => !empty($m['contact']) ? 1 : 0, 'contact_guests' => !empty($m['contact']) && !empty($m['contact_guests']) ? 1 : 0,
    ];
}

/* ---------- Schnittstelle des Editors ---------- */

function need_guest_tours(): void
{
    if (!setting('guest_tours')) {
        throw new Halt(403, 'Gastvorschläge sind zurzeit abgeschaltet.');
    }
}

/** Vorschau: zeichnet Bausteine genau so, wie sie später auf der Seite stehen. */
function api_render(): void
{
    check_csrf();
    if (!user()) {
        need_guest_tours();
        limit('gastvorschau', 3000, 86400);
    }
    $in = json_in();
    [$ctxName, $refType, $refId, $record] = editor_target($in);
    [$blocks] = sanitize_blocks($in['blocks'] ?? [], $ctxName, $refType, $refId);
    $ctx = ['edit' => true];
    $meta = is_array($in['meta'] ?? null) ? $in['meta'] : [];
    if ($refType === 'post') {
        $ctx['post'] = sanitize_post_meta($meta, $ctxName, $refId) + ['activity' => ''];
        $ctx['post']['seasons'] = array_filter(explode(',', $ctx['post']['seasons'] ?? ''));
    } elseif ($refType === 'user') {
        $ctx['person'] = hydrate_user(sanitize_user_meta($meta, $record) + $record);
    }
    $out = [];
    foreach ($blocks as $b) {
        $out[$b['id']] = render_block($b, $ctx);
    }
    json_out(['html' => (object) $out]);
}

/** Bestimmt, was bearbeitet wird, und prüft das Recht dazu: [Baukasten, Art, Nummer, Datensatz]. */
function editor_target(array $in): array
{
    $id = (int) ($in['id'] ?? 0);
    $u = user();
    switch ($in['type'] ?? '') {
        case 'post':
            if (!$id) {
                if (!$u) {
                    need_guest_tours();
                }
                return [$u && ($in['kind'] ?? '') === 'beitrag' ? 'beitrag' : 'tour', 'post', 0, null];
            }
            $p = row('SELECT * FROM posts WHERE id = ?', [$id]);
            if (!$u || !$p || (!is_admin() && (int) $p['author_id'] !== (int) $u['id'])) {
                throw new Halt($u ? 403 : 401, $u ? 'Diesen Inhalt darfst du nicht bearbeiten.' : 'Du bist nicht mehr angemeldet. Melde dich in einem neuen Tab an und speichere dann hier noch einmal.');
            }
            return [$p['kind'], 'post', $id, $p];
        case 'page':
            if (!is_admin() || !$p = row('SELECT * FROM pages WHERE id = ?', [$id])) {
                throw new Halt($u ? 403 : 401, $u ? 'Seiten darf nur der Admin bearbeiten.' : 'Du bist nicht mehr angemeldet. Melde dich in einem neuen Tab an und speichere dann hier noch einmal.');
            }
            return ['page', 'page', $id, $p];
        case 'profile':
            if (!$u || (!is_admin() && $id !== (int) $u['id']) || !$p = row('SELECT * FROM users WHERE id = ?', [$id])) {
                throw new Halt($u ? 403 : 401, 'Diesen Steckbrief darfst du nicht bearbeiten. Bist du noch angemeldet?');
            }
            return ['profile', 'user', $id, $p];
    }
    throw new Halt(400, 'Unbekannter Inhalt.');
}

function keep_revision(string $type, int $ref, array $old): void
{
    q('INSERT INTO revisions (type, ref, blocks, created) VALUES (?, ?, ?, ?)', [$type, $ref, $old['blocks'], now()]);
    q('DELETE FROM revisions WHERE type = ? AND ref = ? AND id NOT IN (SELECT id FROM revisions WHERE type = ? AND ref = ? ORDER BY id DESC LIMIT 15)', [$type, $ref, $type, $ref]);
}

function api_save(): void
{
    check_csrf();
    $in = json_in();
    $meta = is_array($in['meta'] ?? null) ? $in['meta'] : [];
    if (!user()) {
        json_out(save_guest_tour($in, $meta));
    }
    json_out(atomic(function () use ($in, $meta) {
        [$ctx, $type, $id, $old] = editor_target($in);
        if ($old && (int) ($in['version'] ?? 0) !== (int) $old['version'] && empty($in['force'])) {
            throw new Halt(409, 'Dieser Inhalt wurde inzwischen an anderer Stelle geändert, zum Beispiel in einem zweiten Tab.', ['conflict' => true]);
        }
        [$blocks, $used] = sanitize_blocks($in['blocks'] ?? [], $ctx, $type, $id);
        $json = enc($blocks);
        if ($old && $old['blocks'] !== $json) {
            keep_revision($type, $id, $old);
        }
        $version = ['blocks' => $json, 'version' => ($old['version'] ?? 0) + 1];
        return match ($type) {
            'post' => save_post($ctx, $id, $old, $meta, $version, $used, (string) ($in['action'] ?? 'save')),
            'page' => save_page($id, $old, $meta, $version, $used),
            'user' => save_profile($id, $old, $meta, $version, $used),
        };
    }));
}

function save_post(string $kind, int $id, ?array $old, array $meta, array $data, array $used, string $action): array
{
    $m = sanitize_post_meta($meta, $kind, $id);
    if ($m['title'] === '') {
        throw new Halt(422, 'Bitte gib einen Titel ein.');
    }
    if ($kind === 'tour' && $action === 'publish' && $m['activity'] === '') {
        throw new Halt(422, 'Bitte wähle vor dem Veröffentlichen eine Aktivität aus.');
    }
    $status = $old['status'] ?? 'draft';
    if ($action === 'publish') {
        $status = 'published';
    } elseif ($action === 'unpublish') {
        $status = 'draft';
    }
    $data += $m + ['status' => $status, 'updated' => now()];
    if ($status === 'published' && empty($old['published'])) {
        $data['published'] = now();
    }
    // Die Adresse bleibt nach der ersten Veröffentlichung stabil, damit geteilte Links weiter funktionieren.
    if (!$old || (empty($old['published']) && $old['title'] !== $m['title'])) {
        $data['slug'] = unique_slug('posts', $m['title'], $id);
    }
    if ($old) {
        update('posts', $id, $data);
    } else {
        $id = insert('posts', $data + ['kind' => $kind, 'author_id' => user()['id'], 'created' => now()]);
    }
    set_media_refs('post', $id, [...$used, $m['cover']]);
    $p = row('SELECT * FROM posts WHERE id = ?', [$id]);
    return ['id' => $id, 'version' => (int) $p['version'], 'status' => $status, 'statusText' => POST_STATUS[$status], 'url' => post_url($p)];
}

function save_page(int $id, array $old, array $meta, array $data, array $used): array
{
    $title = clean($meta['title'] ?? '', 80);
    if ($title === '') {
        throw new Halt(422, 'Bitte gib der Seite einen Titel.');
    }
    $data += ['title' => $title, 'updated' => now()];
    if ($old['slug'] !== 'start') {
        $data += ['nav' => !empty($meta['nav']) ? 1 : 0, 'status' => !empty($meta['visible']) ? 'published' : 'draft'];
        $slug = slugify(clean($meta['slug'] ?? '', 70) ?: $title);
        $data['slug'] = $slug === $old['slug'] ? $slug : unique_slug('pages', $slug, $id);
    }
    update('pages', $id, $data);
    set_media_refs('page', $id, $used);
    $p = row('SELECT * FROM pages WHERE id = ?', [$id]);
    return ['id' => $id, 'version' => (int) $p['version'], 'status' => $p['status'], 'statusText' => $p['status'] === 'published' ? 'Sichtbar' : 'Ausgeblendet', 'url' => url($p['slug'] === 'start' ? '/' : $p['slug']), 'slug' => $p['slug']];
}

function save_profile(int $id, array $old, array $meta, array $data, array $used): array
{
    $m = sanitize_user_meta($meta, $old);
    if ($m['name'] !== $old['name']) {
        $m['slug'] = unique_slug('users', $m['name'], $id);
    }
    update('users', $id, $m + $data);
    set_media_refs('user', $id, [...$used, $m['avatar']]);
    $slug = $m['slug'] ?? $old['slug'];
    return ['id' => $id, 'version' => $data['version'], 'status' => 'published', 'statusText' => 'Sichtbar', 'url' => url('profil/' . $slug)];
}

/** Gastvorschlag: landet immer als Vorschlag beim Admin, nie direkt auf der Seite. */
function save_guest_tour(array $in, array $meta): array
{
    need_guest_tours();
    if (($in['type'] ?? '') !== 'post' || !empty($in['id'])) {
        throw new Halt(401, 'Du bist nicht mehr angemeldet. Melde dich in einem neuen Tab an und speichere dann hier noch einmal.');
    }
    if (empty($in['consent'])) {
        throw new Halt(422, 'Bitte bestätige unten, dass die Bilder von dir sind und du die Regeln kennst.');
    }
    check_trap($in);
    [$blocks, $used] = sanitize_blocks($in['blocks'] ?? [], 'tour', 'post', 0);
    $m = sanitize_post_meta($meta, 'tour', 0);
    if ($m['title'] === '' || $m['activity'] === '') {
        throw new Halt(422, 'Bitte gib mindestens einen Titel und eine Aktivität an.');
    }
    if (!array_filter($blocks, fn($b) => !in_array($b['type'], ['facts', 'divider'], true) && render_block($b, []) !== '')) {
        throw new Halt(422, 'Bitte erzähle etwas über die Tour: mindestens ein Text, ein Bild oder eine GPX-Strecke.');
    }
    limit('gasttour', 5, 86400);
    atomic(function () use ($blocks, $used, $m, $meta) {
        $id = insert('posts', $m + ['blocks' => enc($blocks), 'kind' => 'tour', 'status' => 'pending', 'slug' => unique_slug('posts', $m['title']), 'guest_name' => clean($meta['guest_name'] ?? '', 40), 'created' => now(), 'updated' => now()]);
        set_media_refs('post', $id, [...$used, $m['cover']]);
    });
    foreach (rows("SELECT email FROM users WHERE role = 'admin' AND status = 'active' AND notify = 1") as $a) {
        notify_mail($a['email'], 'Neuer Tourenvorschlag', "Ein Gast hat eine Tour vorgeschlagen. Du kannst sie prüfen und freigeben:\n\n" . site_origin() . "/admin/inhalte?status=pending\n");
    }
    return ['redirect' => url('vorschlagen/danke')];
}

/** Liefert eine frühere Fassung in den Editor; gespeichert wird erst, wenn man dort speichert. */
function api_revision(): void
{
    need_user();
    $in = json_in();
    [, $type, $id] = editor_target($in);
    $r = $id ? row('SELECT blocks FROM revisions WHERE id = ? AND type = ? AND ref = ?', [(int) ($in['revision'] ?? 0), $type, $id]) : null;
    if (!$r) {
        throw new Halt(404, 'Diese Fassung gibt es nicht mehr.');
    }
    json_out(['blocks' => json_decode($r['blocks'], true)]);
}

/** Alles, was der Editor zum Start braucht. */
function editor_page(string $type, string $context, ?array $rec, array $meta, array $extra = []): void
{
    $id = (int) ($rec['id'] ?? 0);
    $blocks = $rec['blocks'] ?? $extra['blocks'] ?? [];
    $files = [];
    foreach ([...array_column(array_column($blocks, 'data'), 'media'), ...array_merge([], ...array_map(fn($b) => array_column($b['data']['images'] ?? [], 'media'), $blocks)), $meta['cover'] ?? '', $meta['avatar'] ?? ''] as $m) {
        if ($m && media($m)) {
            $files[$m] = media_info($m);
        }
    }
    $revs = $id ? rows('SELECT id, created FROM revisions WHERE type = ? AND ref = ? ORDER BY id DESC', [$type === 'profile' ? 'user' : $type, $id]) : [];
    $state = $extra + [
        'type' => $type, 'context' => $context, 'id' => $id, 'version' => (int) ($rec['version'] ?? 0), 'kind' => $context, 'meta' => $meta, 'blocks' => $blocks, 'files' => (object) $files,
        'catalog' => block_catalog($context), 'widths' => BLOCK_WIDTHS, 'bgs' => BLOCK_BG, 'guest' => !user(), 'csrf' => csrf(), 'base' => base_path(),
        'activities' => array_map(fn($a) => $a + ['svg' => icon($a['icon'])], setting('activities')), 'scales' => scales(), 'seasons' => SEASONS, 'difficulty' => DIFFICULTY, 'dogs' => DOG, 'traits' => trait_options(), 'palettes' => palettes(),
        'icons' => array_combine($n = ['grip', 'trash', 'copy', 'arrup', 'arrdown', 'plus', 'x', 'left', 'right', 'image', 'video', 'track'], array_map('icon', $n)),
        'undo' => icon('undo'), 'redo' => icon('redo'), 'monitor' => icon('monitor'), 'tablet' => icon('tablet'), 'phone' => icon('phone'),
        'revisions' => array_map(fn($r) => ['id' => $r['id'], 'text' => de_date($r['created'], true)], $revs),
        'videoMax' => VIDEO_MAX_SECONDS, 'uploadMax' => upload_limit(), 'uid' => (int) (user()['id'] ?? 0), 'status' => $rec['status'] ?? 'draft', 'saved' => (int) ($rec['updated'] ?? 0),
    ];
    page('editor', ['state' => $state], ['title' => $extra['heading'] ?? 'Bearbeiten', 'noindex' => true, 'bare' => true, 'class' => 'in-editor', 'styles' => ['css/editor.css'], 'scripts' => ['vendor/Sortable.min.js', 'js/editor.js']]);
}
