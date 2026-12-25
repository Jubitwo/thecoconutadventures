<?php
declare(strict_types=1);

/* Adminbereich. */

/** Was vor der Veröffentlichung noch fehlt. */
function launch_gaps(): array
{
    $i = setting('imprint');
    $gaps = [];
    foreach (['name' => 'Name', 'street' => 'Straße und Hausnummer', 'city' => 'PLZ und Ort', 'email' => 'E-Mail-Adresse', 'host' => 'Hosting-Anbieter (für die Datenschutzerklärung)'] as $k => $l) {
        if (trim($i[$k] ?? '') === '') {
            $gaps[] = $l;
        }
    }
    return $gaps;
}

function route_admin(): void
{
    need_admin();
    $n = fn(string $s) => (int) val($s);
    page('admin', ['gaps' => launch_gaps(), 'pending' => $n("SELECT COUNT(*) FROM posts WHERE status = 'pending'"), 'reports' => $n('SELECT COUNT(*) FROM reports WHERE done = 0'), 'tours' => $n("SELECT COUNT(*) FROM posts WHERE kind = 'tour' AND status = 'published'"), 'users' => $n("SELECT COUNT(*) FROM users WHERE status = 'active'"), 'home' => (int) val("SELECT id FROM pages WHERE slug = 'start'"), 'backup' => (int) setting('last_backup', 0)], ['title' => 'Verwaltung', 'nav' => 'admin', 'noindex' => true]);
}

function route_admin_posts(): void
{
    need_admin();
    $s = query('status', 12);
    $s = isset(POST_STATUS[$s]) ? $s : 'alle';
    // Fremde Entwürfe bleiben privat, bis sie veröffentlicht werden.
    $where = "NOT (p.status = 'draft' AND p.author_id IS NOT NULL AND p.author_id <> ?)" . ($s === 'alle' ? " AND p.status <> 'trash'" : ' AND p.status = ?');
    $args = $s === 'alle' ? [user()['id']] : [user()['id'], $s];
    [$list, $total, $no, $pages] = paged($where, $args, "p.status = 'pending' DESC, p.updated DESC", 40);
    page('admin_posts', compact('s', 'list', 'total', 'no', 'pages') + ['pending' => (int) val("SELECT COUNT(*) FROM posts WHERE status = 'pending'")], ['title' => 'Inhalte', 'nav' => 'admin', 'noindex' => true]);
}

function route_admin_pages(): void
{
    need_admin();
    if (is_post()) {
        $do = input('do', 20);
        $id = (int) input('id', 12);
        if ($do === 'new' && ($t = input('title', 80)) !== '') {
            $slug = unique_slug('pages', $t);
            $id = insert('pages', ['slug' => $slug, 'title' => $t, 'status' => 'draft', 'sort' => 50, 'blocks' => enc(array_slice(starter_blocks('page'), 0, 1)), 'updated' => now()]);
            redirect('/admin/seiten/' . $id);
        } elseif ($do === 'sort') {
            atomic(function () {
                foreach (array_slice(explode(',', input('order', 2000)), 0, 200) as $i => $pid) {
                    q("UPDATE pages SET sort = ? WHERE id = ? AND slug <> 'start'", [$i + 1, (int) $pid]);
                }
            });
            if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
                json_out(['ok' => true]);
            }
        } elseif ($do === 'delete' && ($p = row("SELECT * FROM pages WHERE id = ? AND slug NOT IN ('start', 'regeln')", [$id]))) {
            atomic(function () use ($id) {
                q("DELETE FROM media_refs WHERE type = 'page' AND ref = ?", [$id]);
                q("DELETE FROM revisions WHERE type = 'page' AND ref = ?", [$id]);
                q('DELETE FROM pages WHERE id = ?', [$id]);
            });
            flash('Die Seite „' . $p['title'] . '“ ist gelöscht.');
        }
        redirect('/admin/seiten');
    }
    page('admin_pages', ['list' => rows("SELECT * FROM pages ORDER BY slug <> 'start', sort, id")], ['title' => 'Seiten', 'nav' => 'admin', 'noindex' => true, 'scripts' => ['vendor/Sortable.min.js', 'js/admin.js']]);
}

function route_admin_page_edit(string $id): void
{
    need_admin();
    $p = row('SELECT * FROM pages WHERE id = ?', [(int) $id]) ?? not_found();
    $p['blocks'] = json_decode($p['blocks'], true) ?: [];
    editor_page('page', 'page', $p, ['title' => $p['title'], 'slug' => $p['slug'], 'nav' => (bool) $p['nav'], 'visible' => $p['status'] === 'published'], ['heading' => $p['title'], 'isHome' => $p['slug'] === 'start', 'url' => url($p['slug'] === 'start' ? '/' : $p['slug']), 'back' => url('admin/seiten')]);
}

function route_admin_users(): void
{
    $me = need_admin();
    $link = '';
    $for = '';
    if (is_post()) {
        $id = (int) input('id', 12);
        $u = $id ? row('SELECT * FROM users WHERE id = ?', [$id]) : null;
        $self = $u && (int) $u['id'] === (int) $me['id'];
        switch (input('do', 20)) {
            case 'new':
                $name = input('name', 60);
                if ($name === '') {
                    throw new Halt(422, 'Bitte gib einen Namen ein.');
                }
                $id = insert('users', ['name' => $name, 'slug' => unique_slug('users', $name), 'created' => now()]);
                $link = make_invite($id);
                $for = $name;
                break;
            case 'link':
                if ($u && !$self && $u['status'] !== 'blocked') {
                    $link = make_invite($id);
                    $for = $u['name'];
                }
                break;
            case 'block':
                if ($u && !$self && $u['status'] === 'active') {
                    update('users', $id, ['status' => 'blocked']);
                    q('DELETE FROM sessions WHERE user_id = ?', [$id]);
                    flash($u['name'] . ' ist gesperrt. Steckbrief und Inhalte sind jetzt ausgeblendet.');
                }
                redirect('/admin/zugaenge');
            case 'unblock':
                if ($u && $u['status'] === 'blocked') {
                    update('users', $id, ['status' => 'active']);
                    flash($u['name'] . ' ist wieder freigeschaltet.');
                }
                redirect('/admin/zugaenge');
            case 'delete':
                if ($u && !$self && $u['status'] !== 'active') {
                    delete_user($id);
                    flash('Der Zugang von ' . $u['name'] . ' ist gelöscht.');
                }
                redirect('/admin/zugaenge');
        }
    }
    page('admin_users', ['me' => $me, 'link' => $link, 'for' => $for, 'list' => rows('SELECT u.*, (SELECT COUNT(*) FROM posts p WHERE p.author_id = u.id) posts, (SELECT MAX(expires) FROM invites i WHERE i.user_id = u.id) invite FROM users u ORDER BY u.id')], ['title' => 'Zugänge', 'nav' => 'admin', 'noindex' => true, 'scripts' => ['js/admin.js']]);
}

function route_admin_design(): void
{
    need_admin();
    $error = '';
    if (is_post()) {
        $s = is_array($_POST['s'] ?? null) ? $_POST['s'] : [];
        $g = fn(string $a, string $b, int $max = 200) => clean($s[$a][$b] ?? '', $max);
        $acts = [];
        foreach (array_slice(is_array($s['act'] ?? null) ? array_values($s['act']) : [], 0, 24) as $a) {
            $name = clean($a['name'] ?? '', 40);
            if ($name === '') {
                continue;
            }
            // Der Schlüssel bleibt beim Umbenennen gleich, sonst verlören Touren ihre Aktivität.
            $key = preg_match('/^[a-z0-9-]{1,40}$/', clean($a['key'] ?? '', 40)) ? clean($a['key'], 40) : slugify($name);
            for ($base = $key, $i = 2; isset($acts[$key]); $key = $base . '-' . $i++);
            $acts[$key] = ['key' => $key, 'name' => $name, 'icon' => in_array($a['icon'] ?? '', ACTIVITY_ICONS, true) ? $a['icon'] : 'peak', 'scale' => is_string($a['scale'] ?? null) && isset(scales()[$a['scale']]) ? $a['scale'] : ''];
        }
        $gone = array_filter(setting('activities'), fn($a) => !isset($acts[$a['key']]) && val('SELECT 1 FROM posts WHERE activity = ?', [$a['key']]));
        $mail = clean($s['mail_from'] ?? '', 200);
        if (!$acts) {
            $error = 'Mindestens eine Aktivität muss bleiben.';
        } elseif ($gone) {
            $error = '„' . reset($gone)['name'] . '“ wird noch von Touren benutzt und kann deshalb nicht entfernt werden.';
        } elseif ($mail !== '' && !email_ok($mail)) {
            $error = 'Die Absenderadresse ist keine gültige E-Mail-Adresse.';
        } else {
            atomic(function () use ($s, $g, $acts, $mail) {
                $until = $g('banner', 'until', 10);
                $logo = clean($s['logo'] ?? '', 24);
                $logo = $logo !== '' && media_usable($logo, 'image', 'site', 1) ? $logo : '';
                foreach ([
                    'site_name' => clean($s['site_name'] ?? '', 60) ?: default_settings()['site_name'], 'tagline' => clean($s['tagline'] ?? '', 160), 'footer' => clean($s['footer'] ?? '', 400), 'logo' => $logo,
                    'colors' => ['accent' => hex_color($s['colors']['accent'] ?? '', '#2F45C5'), 'sign' => hex_color($s['colors']['sign'] ?? '', '#FFC21A')],
                    'banner' => ['on' => !empty($s['banner']['on']), 'text' => $g('banner', 'text', 240), 'label' => $g('banner', 'label', 40), 'url' => safe_url($s['banner']['url'] ?? ''), 'color' => in_array($g('banner', 'color'), ['sign', 'accent', 'dark', 'warn'], true) ? $g('banner', 'color') : 'sign', 'until' => preg_match('/^\d{4}-\d\d-\d\d$/', $until) ? $until : ''],
                    'imprint' => ['name' => $g('imprint', 'name', 120), 'street' => $g('imprint', 'street', 120), 'city' => $g('imprint', 'city', 120), 'email' => $g('imprint', 'email', 120), 'phone' => $g('imprint', 'phone', 60), 'host' => $g('imprint', 'host', 200)],
                    'activities' => array_values($acts), 'mail_from' => $mail, 'guest_tours' => !empty($s['guest_tours']), 'site_url' => request_origin(),
                ] as $k => $v) {
                    set_setting($k, $v);
                }
                set_media_refs('site', 1, [$logo]);
                $want = !empty($s['public']);
                set_setting('public', $want && !launch_gaps());
            });
            $open = launch_gaps();
            flash(!empty($s['public']) && $open ? 'Gespeichert. Die Seite bleibt noch im Aufbau, es fehlen: ' . implode(', ', $open) . '.' : 'Gespeichert.', !empty($s['public']) && $open ? 'error' : 'ok');
            redirect('/admin/gestaltung');
        }
    }
    page('admin_design', ['error' => $error], ['title' => 'Gestaltung', 'nav' => 'admin', 'noindex' => true, 'scripts' => ['vendor/Sortable.min.js', 'js/admin.js']]);
}

const ACTIVITY_ICONS = ['boot', 'peak', 'carabiner', 'bike', 'run', 'ski', 'snow', 'lake', 'dog', 'sun', 'group', 'way', 'map'];

function route_admin_reports(): void
{
    need_admin();
    if (is_post()) {
        $id = (int) input('id', 12);
        input('do', 10) === 'delete' ? q('DELETE FROM reports WHERE id = ?', [$id]) : q('UPDATE reports SET done = 1 - done WHERE id = ?', [$id]);
        redirect('/admin/meldungen');
    }
    page('admin_reports', ['list' => rows('SELECT * FROM reports ORDER BY done, id DESC LIMIT 300')], ['title' => 'Meldungen und Anfragen', 'nav' => 'admin', 'noindex' => true]);
}

function route_admin_backup(): void
{
    need_admin();
    if (!is_post()) {
        page('admin_backup', ['last' => (int) setting('last_backup', 0), 'zip' => class_exists('ZipArchive')], ['title' => 'Sicherung', 'nav' => 'admin', 'noindex' => true]);
        return;
    }
    if (!class_exists('ZipArchive')) {
        throw new Halt(500, 'Auf diesem Server fehlt die ZIP-Erweiterung. Sichere stattdessen den Ordner „data“ per FTP.');
    }
    set_time_limit(0);
    // Reste abgebrochener Sicherungen entfernen.
    foreach (glob(DATA . '/sicherung-*') ?: [] as $f) {
        if (filemtime($f) < now() - 3600) {
            @unlink($f);
        }
    }
    $base = DATA . '/sicherung-' . bin2hex(random_bytes(6));
    // VACUUM INTO schreibt einen in sich stimmigen Stand, auch wenn gerade jemand speichert.
    db()->exec('VACUUM INTO ' . db()->quote("$base.sqlite"));
    $zip = new ZipArchive();
    $ok = $zip->open("$base.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE) && $zip->addFile("$base.sqlite", 'data/coconut.sqlite');
    foreach (glob(DATA . '/media/*') ?: [] as $f) {
        $ok = $ok && $zip->addFile($f, 'data/media/' . basename($f)) && $zip->setCompressionName('data/media/' . basename($f), ZipArchive::CM_STORE);
    }
    $ok = $ok && $zip->close();
    @unlink("$base.sqlite");
    if (!$ok) {
        @unlink("$base.zip");
        throw new Halt(500, 'Die Sicherung konnte nicht erstellt werden. Vielleicht ist der Speicherplatz knapp. Sichere den Ordner „data“ dann per FTP.');
    }
    set_setting('last_backup', now());
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="coconut-sicherung-' . date('Y-m-d') . '.zip"');
    header('Content-Length: ' . filesize("$base.zip"));
    header('Cache-Control: no-store');
    while (ob_get_level()) {
        ob_end_clean();
    }
    ignore_user_abort(true);
    readfile("$base.zip");
    unlink("$base.zip");
}
