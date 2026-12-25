<?php
declare(strict_types=1);

/* Öffentliche Seiten. */

function route_home(): void
{
    $p = row("SELECT * FROM pages WHERE slug = 'start'") ?? not_found();
    show_page($p, true);
}

function route_page(string $slug): void
{
    $p = preg_match('/^[a-z0-9-]+$/', $slug) && $slug !== 'start' ? row('SELECT * FROM pages WHERE slug = ?', [$slug]) : null;
    if (!$p || ($p['status'] !== 'published' && !is_admin())) {
        not_found();
    }
    show_page($p, false);
}

function show_page(array $p, bool $home): void
{
    $blocks = json_decode($p['blocks'], true) ?: [];
    page('page', ['p' => $p, 'blocks' => $blocks, 'hasHero' => ($blocks[0]['type'] ?? '') === 'hero'], [
        'title' => $home ? '' : $p['title'], 'desc' => setting('tagline'), 'nav' => $p['slug'], 'edit' => is_admin() ? url('admin/seiten/' . $p['id']) : '',
    ]);
}

function route_tours(): void
{
    $f = ['q' => query('q', 60), 'aktivitaet' => query('aktivitaet', 40), 'anspruch' => (int) query('anspruch', 1), 'jahreszeit' => query('jahreszeit', 12), 'hund' => query('hund', 1), 'sort' => query('sort', 10)];
    $where = "p.kind = 'tour' AND p.status = 'published' AND (p.author_id IS NULL OR u.status = 'active')";
    $args = [];
    if ($f['q'] !== '') {
        $where .= " AND (p.title LIKE ? ESCAPE '!' OR p.region LIKE ? ESCAPE '!' OR p.summary LIKE ? ESCAPE '!')";
        array_push($args, ...array_fill(0, 3, '%' . strtr($f['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'));
    }
    if (activity($f['aktivitaet'])) {
        $where .= ' AND p.activity = ?';
        $args[] = $f['aktivitaet'];
    }
    if (isset(DIFFICULTY[$f['anspruch']])) {
        $where .= ' AND p.difficulty = ?';
        $args[] = $f['anspruch'];
    }
    if (isset(SEASONS[$f['jahreszeit']])) {
        $where .= " AND (',' || p.seasons || ',') LIKE ?";
        $args[] = '%,' . $f['jahreszeit'] . ',%';
    }
    if ($f['hund'] === '1') {
        $where .= " AND p.dog IN ('ja', 'bedingt')";
    }
    $order = ['kurz' => 'p.km IS NULL, p.km', 'hoch' => 'p.up IS NULL, p.up DESC'][$f['sort']] ?? 'p.published DESC, p.id DESC';
    [$list, $total, $pageNo, $pages] = paged($where, $args, $order);
    page('tours', compact('f', 'list', 'total', 'pageNo', 'pages'), ['title' => 'Touren', 'desc' => 'Alle Touren: Wandern, Bergtouren, MTB, Trailrunning, Skitouren und mehr.', 'nav' => 'touren']);
}

function paged(string $where, array $args, string $order = 'p.published DESC, p.id DESC', int $per = 18): array
{
    $total = (int) val("SELECT COUNT(*) FROM posts p LEFT JOIN users u ON u.id = p.author_id WHERE $where", $args);
    $pages = max(1, (int) ceil($total / $per));
    $no = max(1, min($pages, (int) query('seite', 6)));
    return [post_list($where, $args, $per, ($no - 1) * $per, $order), $total, $no, $pages];
}

function pager(int $no, int $pages): string
{
    if ($pages < 2) {
        return '';
    }
    $path = substr((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(base_path()));
    $link = fn($n, $t) => '<a class="btn btn-line" href="' . e(url($path) . '?' . http_build_query(['seite' => $n] + array_filter($_GET, 'is_string'))) . '">' . $t . '</a>';
    return '<nav class="pager" aria-label="Seiten">' . ($no > 1 ? $link($no - 1, 'Zurück') : '') . "<span>Seite $no von $pages</span>" . ($no < $pages ? $link($no + 1, 'Weiter') : '') . '</nav>';
}

function route_articles(): void
{
    [$list, , $pageNo, $pages] = paged("p.kind = 'beitrag' AND p.status = 'published' AND (p.author_id IS NULL OR u.status = 'active')", []);
    page('articles', compact('list', 'pageNo', 'pages'), ['title' => 'Beiträge', 'nav' => 'beitraege']);
}

function route_tour(string $slug): void
{
    show_post($slug, 'tour');
}

function route_article(string $slug): void
{
    show_post($slug, 'beitrag');
}

function show_post(string $slug, string $kind): void
{
    $p = post_list('p.slug = ? AND p.kind = ?', [$slug, $kind], 1)[0] ?? not_found();
    $author = $p['author_id'] ? hydrate_user(row('SELECT * FROM users WHERE id = ?', [$p['author_id']])) : null;
    $mine = is_admin() || (user() && (int) $p['author_id'] === (int) user()['id']);
    if (!$mine && ($p['status'] !== 'published' || ($author && $author['status'] !== 'active'))) {
        not_found();
    }
    $more = $kind === 'tour' ? post_list("p.kind = 'tour' AND p.status = 'published' AND (p.author_id IS NULL OR u.status = 'active') AND p.id <> ? AND p.activity = ?", [$p['id'], $p['activity']], 3) : [];
    page('post', ['p' => $p, 'author' => $author, 'more' => $more], [
        'title' => $p['title'], 'desc' => $p['summary'], 'image' => $p['cover'] ? site_origin() . substr(media_url($p['cover']), strlen(base_path())) : '', 'accent' => $p['accent'], 'nav' => $kind === 'tour' ? 'touren' : 'beitraege',
        'edit' => $mine ? url('konto/bearbeiten/' . $p['id']) : '', 'noindex' => $p['status'] !== 'published',
    ]);
}

function route_people(): void
{
    page('people', ['list' => people_list()], ['title' => 'Leute', 'nav' => 'leute']);
}

function find_person(string $slug): array
{
    $u = row("SELECT * FROM users WHERE slug = ? AND status = 'active'", [$slug]) ?? not_found();
    return hydrate_user($u);
}

function route_profile(string $slug): void
{
    $u = find_person($slug);
    page('profile', ['u' => $u], ['title' => $u['name'], 'desc' => $u['tagline'], 'accent' => $u['accent'], 'nav' => 'leute', 'edit' => user() && (int) user()['id'] === (int) $u['id'] ? url('konto/steckbrief') : (is_admin() ? url('konto/steckbrief?person=' . $u['id']) : '')]);
}

/* ---------- Kontakt ---------- */

function is_blocked(int $by, int $who): bool
{
    return (bool) val('SELECT 1 FROM blocks WHERE user_id = ? AND blocked_id = ?', [$by, $who]);
}

function route_contact_user(string $slug): void
{
    $to = find_person($slug);
    $me = user();
    if ($me && (int) $me['id'] === (int) $to['id']) {
        redirect('/profil/' . $slug);
    }
    if (!$to['contact'] || (!$me && !$to['contact_guests'])) {
        throw new Halt(403, $to['contact'] ? $to['name'] . ' möchte nur von angemeldeten Mitgliedern angeschrieben werden.' : $to['name'] . ' hat keinen Kontakt-Knopf eingerichtet.');
    }
    $error = '';
    $sent = false;
    $body = input('body', 3000, true);
    $email = mb_strtolower(input('email', 200));
    if (is_post()) {
        check_csrf();
        if (mb_strlen($body) < 10) {
            $error = 'Bitte schreib mindestens einen kurzen Satz.';
        } elseif ($me) {
            if (is_blocked((int) $to['id'], (int) $me['id']) || is_blocked((int) $me['id'], (int) $to['id'])) {
                throw new Halt(403, 'Zwischen euch ist der Kontakt gesperrt.');
            }
            limit('nachricht', 30, 86400);
            $id = atomic(function () use ($me, $to, $body) {
                $id = val('SELECT id FROM conversations WHERE (owner_id = ? AND other_id = ?) OR (owner_id = ? AND other_id = ?)', [$to['id'], $me['id'], $me['id'], $to['id']])
                    ?? insert('conversations', ['owner_id' => $to['id'], 'other_id' => $me['id'], 'created' => now(), 'updated' => now()]);
                add_message((int) $id, (int) $me['id'], $body);
                return $id;
            });
            notify_message($to);
            flash('Deine Nachricht ist bei ' . $to['name'] . '.');
            redirect('/konto/nachrichten/' . $id);
        } elseif (!email_ok($email)) {
            $error = 'Diese E-Mail-Adresse ist nicht gültig. Ohne sie kann ' . $to['name'] . ' dir nicht antworten.';
        } elseif (empty($_POST['consent'])) {
            $error = 'Bitte bestätige, dass deine E-Mail-Adresse weitergegeben werden darf.';
        } else {
            check_trap($_POST);
            limit('gastnachricht', 5, 86400);
            $hash = hash_hmac('sha256', $email, app_key());
            atomic(function () use ($to, $email, $body, $hash) {
                if (val('SELECT 1 FROM guest_contacts WHERE user_id = ? AND hash = ?', [$to['id'], $hash])) {
                    throw new Halt(409, 'Als Gast kannst du jede Person nur einmal anschreiben. ' . $to['name'] . ' hat deine erste Nachricht und kann dir per E-Mail antworten.');
                }
                q('INSERT INTO guest_contacts (user_id, hash) VALUES (?, ?)', [$to['id'], $hash]);
                add_message(insert('conversations', ['owner_id' => $to['id'], 'guest_email' => $email, 'created' => now(), 'updated' => now()]), null, $body);
            });
            notify_message($to);
            $sent = true;
        }
    }
    page('contact_user', compact('to', 'me', 'error', 'sent', 'body', 'email'), ['title' => 'Nachricht an ' . $to['name'], 'accent' => $to['accent'], 'noindex' => true]);
}

function add_message(int $conv, ?int $sender, string $body): void
{
    insert('messages', ['conversation_id' => $conv, 'sender_id' => $sender, 'body' => $body, 'created' => now()]);
    update('conversations', $conv, ['updated' => now()]);
}

/** Der Inhalt der Nachricht steht bewusst nicht in der E-Mail. */
function notify_message(array $to): void
{
    if ($to['notify']) {
        notify_mail($to['email'], 'Neue Nachricht für dich', 'Hallo ' . $to['name'] . ",\n\nauf " . setting('site_name') . " wartet eine neue Nachricht auf dich:\n" . site_origin() . "/konto/nachrichten\n\nDiese E-Mails kannst du in deinen Einstellungen abschalten.\n");
    }
}

function route_contact_site(): void
{
    report_form('kontakt', '');
}

function route_report(): void
{
    $t = clean($_REQUEST['was'] ?? '', 200);
    report_form('meldung', preg_match('~^/(tour|beitrag|profil)/[a-z0-9-]+$~', $t) ? $t : '');
}

function report_form(string $kind, string $target): void
{
    $error = '';
    $body = input('body', 4000, true);
    $email = input('email', 200);
    if (is_post()) {
        check_csrf();
        if (mb_strlen($body) < 10) {
            $error = 'Bitte beschreibe dein Anliegen in mindestens einem Satz.';
        } elseif ($email !== '' && !email_ok($email)) {
            $error = 'Diese E-Mail-Adresse ist nicht gültig.';
        } elseif ($kind === 'kontakt' && $email === '') {
            $error = 'Bitte gib eine E-Mail-Adresse für die Antwort an.';
        } else {
            check_trap($_POST);
            limit('meldung', 8, 86400);
            insert('reports', ['kind' => $kind, 'target' => $target, 'email' => $email, 'body' => $body, 'created' => now()]);
            foreach (rows("SELECT email FROM users WHERE role = 'admin' AND status = 'active' AND notify = 1") as $a) {
                notify_mail($a['email'], $kind === 'kontakt' ? 'Neue Anfrage' : 'Ein Inhalt wurde gemeldet', "Bitte sieh nach:\n" . site_origin() . "/admin/meldungen\n");
            }
            page('message', ['heading' => 'Danke', 'text' => $kind === 'kontakt' ? 'Deine Nachricht ist angekommen.' : 'Deine Meldung ist angekommen und wird geprüft.'], ['title' => 'Danke', 'noindex' => true]);
            return;
        }
    }
    page('report', compact('kind', 'target', 'error', 'body', 'email'), ['title' => $kind === 'kontakt' ? 'Kontakt' : 'Inhalt melden', 'noindex' => $kind !== 'kontakt']);
}

/* ---------- Gastvorschlag ---------- */

function route_suggest(): void
{
    if (user()) {
        redirect('/konto/neu/tour');
    }
    need_guest_tours();
    editor_page('post', 'tour', null, empty_tour_meta(), ['blocks' => starter_blocks('tour'), 'heading' => 'Tour vorschlagen', 'trap' => trap_field()]);
}

function route_suggest_thanks(): void
{
    page('message', ['heading' => 'Danke für deine Tour', 'text' => 'Dein Vorschlag ist angekommen. Er wird jetzt geprüft und erscheint nach der Freigabe auf der Seite.'], ['title' => 'Danke', 'noindex' => true]);
}

function empty_tour_meta(): array
{
    return ['title' => '', 'summary' => '', 'cover' => '', 'accent' => '', 'region' => '', 'activity' => '', 'difficulty' => 0, 'scale' => '', 'km' => null, 'up' => null, 'down' => null, 'high' => null, 'minutes' => null, 'seasons' => [], 'dog' => '', 'tour_date' => '', 'guest_name' => ''];
}

/** Neue Inhalte starten mit einer sinnvollen Reihenfolge statt mit einer leeren Fläche. */
function starter_blocks(string $context): array
{
    $b = fn(string $type, int $w = 12, array $data = [], string $bg = 'none') => ['id' => bin2hex(random_bytes(5)), 'type' => $type, 'w' => $w, 'bg' => $bg, 'align' => 'left', 'data' => $data + array_map(fn($f) => $f[2], block_types()[$type]['fields'])];
    return match ($context) {
        'tour' => [$b('facts'), $b('text'), $b('gpx'), $b('gallery')],
        'profile' => [$b('traits'), $b('text'), $b('posts', 12, ['title' => 'Meine Touren', 'layout' => 'grid'])],
        default => [$b('text'), $b('image')],
    };
}

/* ---------- Rechtliches, Hilfe, Technik ---------- */

function route_impressum(): void
{
    page('impressum', ['i' => setting('imprint')], ['title' => 'Impressum', 'noindex' => true]);
}

function route_privacy(): void
{
    page('datenschutz', ['i' => setting('imprint')], ['title' => 'Datenschutz', 'noindex' => true]);
}

function route_help(): void
{
    page('hilfe', [], ['title' => 'Hilfe', 'nav' => 'hilfe']);
}

function route_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo setting('public') ? "User-agent: *\nDisallow: " . url('admin') . "\nDisallow: " . url('konto') . "\nDisallow: " . url('api') . "\nSitemap: " . site_origin() . "/sitemap.xml\n" : "User-agent: *\nDisallow: /\n";
}

function route_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $u = ['/', '/touren', '/beitraege', '/leute'];
    foreach (rows("SELECT slug FROM pages WHERE status = 'published' AND slug <> 'start'") as $r) {
        $u[] = '/' . $r['slug'];
    }
    foreach (rows("SELECT p.kind, p.slug FROM posts p LEFT JOIN users u ON u.id = p.author_id WHERE p.status = 'published' AND (p.author_id IS NULL OR u.status = 'active') ORDER BY p.id DESC LIMIT 5000") as $r) {
        $u[] = '/' . $r['kind'] . '/' . $r['slug'];
    }
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($u as $x) {
        echo '<url><loc>' . e(site_origin() . $x) . '</loc></url>';
    }
    echo '</urlset>';
}

/** Startinhalt bei der Ersteinrichtung. Alles davon lässt sich im Baukasten ändern oder löschen. */
function seed_content(int $adminId, bool $example): void
{
    $b = fn(string $type, array $data = [], int $w = 12, string $bg = 'none') => ['id' => bin2hex(random_bytes(5)), 'type' => $type, 'w' => $w, 'bg' => $bg, 'align' => 'left', 'data' => $data + array_map(fn($f) => $f[2], block_types()[$type]['fields'])];
    $page = fn(string $slug, string $title, int $nav, int $sort, array $blocks) => insert('pages', ['slug' => $slug, 'title' => $title, 'nav' => $nav, 'sort' => $sort, 'blocks' => enc($blocks), 'updated' => now()]);
    $page('start', 'Startseite', 0, 0, [
        $b('hero', ['title' => 'Raus. Rauf. Weitersagen.', 'text' => 'Touren in den Bergen, an Seen und auf Trails. Zum Nachmachen, Weitererzählen und Selbst-Eintragen.', 'btn' => 'Touren entdecken', 'url' => '/touren', 'btn2' => 'Tour vorschlagen', 'url2' => '/vorschlagen']),
        $b('posts', ['title' => 'Zuletzt unterwegs']),
        $b('signpost', ['title' => 'Wohin heute?', 'text' => 'Such dir aus, worauf du Lust hast.']),
        $b('people'),
    ]);
    $page('regeln', 'Nutzungsregeln', 0, 90, [
        $b('text', ['html' => '<p>Diese Seite lebt davon, dass alle ehrlich und respektvoll miteinander umgehen.</p>']),
        $b('list', ['title' => 'Was hier gilt', 'style' => 'dot', 'items' => ['Lade nur Bilder, Videos und GPX-Dateien hoch, die du selbst gemacht hast oder nutzen darfst.', 'Frag Personen, die auf deinen Bildern zu erkennen sind, ob sie einverstanden sind.', 'Beschreibe Touren ehrlich, auch das, was schwierig oder gefährlich ist.', 'Achte auf Sperrungen, Schutzgebiete und Wildruhezonen und empfiehl keine Wege, die gesperrt sind.', 'Keine Werbung, keine Beleidigungen, keine privaten Daten anderer Leute.', 'Zugänge und Kontaktanfragen sind für Personen ab 16 Jahren gedacht.', 'Inhalte, die gegen diese Regeln verstoßen, werden entfernt.']]),
    ]);
    if ($example) {
        insert('posts', ['kind' => 'tour', 'slug' => 'beispieltour', 'title' => 'Beispieltour: So kann eine Tour aussehen', 'summary' => 'Dieser Entwurf zeigt den Baukasten. Alle Angaben sind erfunden.', 'status' => 'draft', 'author_id' => $adminId, 'activity' => 'wandern', 'region' => 'Musterland', 'difficulty' => 2, 'scale' => 'T2', 'km' => 9.5, 'up' => 640, 'down' => 640, 'minutes' => 240, 'high' => 1720, 'seasons' => 'sommer,herbst', 'dog' => 'ja', 'created' => now(), 'updated' => now(), 'blocks' => enc([
            $b('facts'), $b('text', ['html' => '<p>Hier erzählst du von deiner Tour. Klick den Text an und schreib los. Rechts erscheinen die Einstellungen.</p><p>Bausteine verschiebst du am Griff, und in der Breite kannst du sie nebeneinander stellen.</p>'], 8),
            $b('list', ['items' => ['Feste Schuhe', 'Genug Wasser', 'Regenjacke']], 4, 'soft'), $b('note', ['kind' => 'warn', 'title' => 'Achtung', 'html' => '<p>So ein Hinweis passt für ausgesetzte Stellen oder Sperrungen.</p>']), $b('gpx'), $b('gallery'),
        ])]);
    }
}
