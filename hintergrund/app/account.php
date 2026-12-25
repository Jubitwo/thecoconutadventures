<?php
declare(strict_types=1);

/* Mitgliederbereich: eigene Inhalte, Steckbrief, Nachrichten, Einstellungen. */

function unread_count(int $userId): int
{
    static $n = null;
    return $n ??= (int) val('SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE m.seen = 0 AND (c.owner_id = ? OR c.other_id = ?) AND (m.sender_id IS NULL OR m.sender_id <> ?)', [$userId, $userId, $userId]);
}

function route_account(): void
{
    $u = need_user();
    $list = post_list('p.author_id = ?', [$u['id']], 500, 0, 'p.updated DESC');
    page('account', ['u' => hydrate_user($u), 'list' => $list, 'unread' => unread_count((int) $u['id'])], ['title' => 'Mein Bereich', 'nav' => 'konto', 'noindex' => true]);
}

function route_new_post(string $kind): void
{
    need_user();
    $meta = $kind === 'tour' ? empty_tour_meta() : ['title' => '', 'summary' => '', 'cover' => '', 'accent' => '', 'region' => ''];
    editor_page('post', $kind, null, $meta, ['blocks' => starter_blocks($kind), 'heading' => $kind === 'tour' ? 'Neue Tour' : 'Neuer Beitrag']);
}

function route_edit_post(string $id): void
{
    need_user();
    [, , , $p] = editor_target(['type' => 'post', 'id' => $id]);
    $p = hydrate_post($p);
    $keys = array_keys($p['kind'] === 'tour' ? empty_tour_meta() : ['title' => 1, 'summary' => 1, 'cover' => 1, 'accent' => 1, 'region' => 1]);
    editor_page('post', $p['kind'], $p, array_intersect_key($p, array_flip($keys)), ['heading' => $p['title'], 'pending' => $p['status'] === 'pending', 'url' => post_url($p), 'back' => is_admin() && (int) $p['author_id'] !== (int) user()['id'] ? url('admin/inhalte') : url('konto')]);
}

/** Papierkorb, Wiederherstellen, endgültig löschen: für eigene Inhalte und für den Admin. */
function route_post_action(string $id): void
{
    need_user();
    [, , $id, $p] = editor_target(['type' => 'post', 'id' => $id]);
    $do = input('do', 20);
    if ($do === 'trash' && $p['status'] !== 'trash') {
        update('posts', $id, ['status' => 'trash', 'updated' => now(), 'version' => $p['version'] + 1]);
        flash('„' . $p['title'] . '“ liegt jetzt im Papierkorb. Von dort kannst du es zurückholen.');
    } elseif ($do === 'restore' && in_array($p['status'], ['trash', 'rejected'], true)) {
        update('posts', $id, ['status' => $p['author_id'] ? 'draft' : 'pending', 'updated' => now(), 'version' => $p['version'] + 1]);
        flash('„' . $p['title'] . '“ ist wieder da' . ($p['author_id'] ? ', als Entwurf.' : ', unter Vorschläge.'));
    } elseif ($do === 'delete' && $p['status'] === 'trash') {
        delete_post($id);
        flash('„' . $p['title'] . '“ ist endgültig gelöscht.');
    } elseif (is_admin() && $do === 'reject' && $p['status'] === 'pending') {
        update('posts', $id, ['status' => 'rejected', 'updated' => now(), 'version' => $p['version'] + 1]);
        flash('Der Vorschlag ist abgelehnt. Du findest ihn weiter unter „Abgelehnt“.');
    }
    redirect(input('back', 10) === 'admin' && is_admin() ? '/admin/inhalte' : '/konto');
}

function delete_post(int $id): void
{
    $files = [];
    atomic(function () use ($id, &$files) {
        $files = array_column(rows("SELECT media FROM media_refs WHERE type = 'post' AND ref = ?", [$id]), 'media');
        q("DELETE FROM media_refs WHERE type = 'post' AND ref = ?", [$id]);
        q("DELETE FROM revisions WHERE type = 'post' AND ref = ?", [$id]);
        q('DELETE FROM posts WHERE id = ?', [$id]);
    });
    foreach ($files as $m) {
        if (!val('SELECT 1 FROM media_refs WHERE media = ?', [$m]) && !val('SELECT 1 FROM revisions WHERE instr(blocks, ?) > 0', [$m])) {
            delete_media($m);
        }
    }
}

function route_edit_profile(): void
{
    $me = need_user();
    $id = is_admin() && query('person', 10) ? (int) query('person', 10) : (int) $me['id'];
    $u = hydrate_user(row('SELECT * FROM users WHERE id = ?', [$id]) ?? not_found());
    $t = $u['traits'];
    $meta = ['name' => $u['name'], 'tagline' => $u['tagline'], 'avatar' => $u['avatar'], 'accent' => $u['accent'], 'activities' => $t['activities'] ?? [], 'region' => $t['region'] ?? '', 'contact' => (bool) $u['contact'], 'contact_guests' => (bool) $u['contact_guests']];
    foreach (array_keys(trait_options()) as $k) {
        $meta[$k] = $t[$k] ?? '';
    }
    $rec = ['id' => $u['id'], 'version' => $u['version'], 'status' => 'published'] + ($u['blocks'] ? ['blocks' => $u['blocks']] : []);
    editor_page('profile', 'profile', $rec, $meta, ['blocks' => $u['blocks'] ?: starter_blocks('profile'), 'heading' => 'Steckbrief', 'url' => url('profil/' . $u['slug']), 'back' => url($id === (int) $me['id'] ? 'konto' : 'admin/zugaenge')]);
}

function route_account_settings(): void
{
    $u = need_user();
    $error = '';
    if (is_post()) {
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        switch (input('do', 20)) {
            case 'mail':
                $mail = input('email', 200);
                if ($mail !== '' && !email_ok($mail)) {
                    $error = 'Diese E-Mail-Adresse ist nicht gültig.';
                    break;
                }
                update('users', (int) $u['id'], ['email' => $mail, 'notify' => $mail !== '' && !empty($_POST['notify']) ? 1 : 0]);
                flash('Gespeichert.');
                redirect('/konto/einstellungen');
            case 'password':
            case 'delete':
                limit('passwortpruefung', 10, 900);
                if (!password_verify($pw, (string) $u['password'])) {
                    $error = 'Das aktuelle Passwort stimmt nicht.';
                    break;
                }
                if (input('do', 20) === 'password') {
                    $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
                    if ($error = check_new_login($u['username'], $new, (int) $u['id']) ?? '') {
                        break;
                    }
                    update('users', (int) $u['id'], ['password' => password_hash($new, PASSWORD_DEFAULT)]);
                    q('DELETE FROM sessions WHERE user_id = ?', [$u['id']]);
                    start_session((int) $u['id']);
                    flash('Dein neues Passwort gilt ab sofort. Andere Geräte sind abgemeldet.');
                    redirect('/konto/einstellungen');
                }
                if ($u['role'] === 'admin') {
                    $error = 'Der Admin-Zugang lässt sich hier nicht löschen.';
                    break;
                }
                delete_user((int) $u['id']);
                set_cookie('tca_sid', '', -3600);
                flash('Dein Zugang und alles, was dazugehört, ist gelöscht.');
                redirect('/');
        }
    }
    page('settings', ['u' => $u, 'error' => $error], ['title' => 'Einstellungen', 'nav' => 'konto', 'noindex' => true]);
}

/** Löscht ein Mitglied samt Inhalten, Nachrichten und Dateien. */
function delete_user(int $id): void
{
    foreach (rows('SELECT id FROM posts WHERE author_id = ?', [$id]) as $p) {
        delete_post((int) $p['id']);
    }
    $files = array_column(rows('SELECT id FROM media WHERE owner_id = ?', [$id]), 'id');
    atomic(function () use ($id) {
        q("DELETE FROM media_refs WHERE type = 'user' AND ref = ?", [$id]);
        q("DELETE FROM revisions WHERE type = 'user' AND ref = ?", [$id]);
        q('DELETE FROM users WHERE id = ?', [$id]);
    });
    foreach ($files as $m) {
        if (!val('SELECT 1 FROM media_refs WHERE media = ?', [$m])) {
            delete_media($m);
        }
    }
}

/* ---------- Nachrichten ---------- */

function route_inbox(): void
{
    $u = need_user();
    $list = rows('SELECT c.*, o.name owner_name, o.avatar owner_avatar, x.name other_name, x.avatar other_avatar,
        (SELECT body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) last,
        (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.seen = 0 AND (m.sender_id IS NULL OR m.sender_id <> ?)) unread
        FROM conversations c JOIN users o ON o.id = c.owner_id LEFT JOIN users x ON x.id = c.other_id
        WHERE c.owner_id = ? OR c.other_id = ? ORDER BY c.updated DESC LIMIT 300', [$u['id'], $u['id'], $u['id']]);
    page('inbox', ['u' => $u, 'list' => array_map(fn($c) => $c + partner($c, $u), $list)], ['title' => 'Nachrichten', 'nav' => 'konto', 'noindex' => true]);
}

function partner(array $c, array $me): array
{
    $isOwner = (int) $c['owner_id'] === (int) $me['id'];
    return ['with' => ['name' => $isOwner ? ($c['other_name'] ?? $c['guest_email']) : $c['owner_name'], 'avatar' => $isOwner ? ($c['other_avatar'] ?? '') : $c['owner_avatar']], 'with_id' => $isOwner ? (int) $c['other_id'] : (int) $c['owner_id'], 'guest' => $c['other_id'] === null];
}

function route_conversation(string $id): void
{
    $u = need_user();
    $c = row('SELECT c.*, o.name owner_name, o.avatar owner_avatar, x.name other_name, x.avatar other_avatar FROM conversations c JOIN users o ON o.id = c.owner_id LEFT JOIN users x ON x.id = c.other_id WHERE c.id = ? AND (c.owner_id = ? OR c.other_id = ?)', [(int) $id, $u['id'], $u['id']]) ?? not_found();
    $c += partner($c, $u);
    $iBlock = $c['with_id'] && is_blocked((int) $u['id'], $c['with_id']);
    $blocked = $iBlock || ($c['with_id'] && is_blocked($c['with_id'], (int) $u['id']));
    if (is_post()) {
        $do = input('do', 20);
        $body = input('body', 3000, true);
        if ($do === 'send' && $body !== '' && !$c['guest'] && !$blocked) {
            limit('nachricht', 200, 86400);
            atomic(fn() => add_message((int) $c['id'], (int) $u['id'], $body));
            $to = row("SELECT * FROM users WHERE id = ? AND status = 'active'", [$c['with_id']]);
            // Höchstens eine E-Mail, solange schon Ungelesenes wartet.
            if ($to && (int) val('SELECT COUNT(*) FROM messages WHERE conversation_id = ? AND sender_id = ? AND seen = 0', [$c['id'], $u['id']]) === 1) {
                notify_message($to);
            }
        } elseif ($do === 'delete') {
            q('DELETE FROM conversations WHERE id = ?', [$c['id']]);
            flash('Die Unterhaltung ist gelöscht.');
            redirect('/konto/nachrichten');
        } elseif ($do === 'block' && $c['with_id']) {
            q('INSERT OR IGNORE INTO blocks (user_id, blocked_id) VALUES (?, ?)', [$u['id'], $c['with_id']]);
        } elseif ($do === 'unblock' && $c['with_id']) {
            q('DELETE FROM blocks WHERE user_id = ? AND blocked_id = ?', [$u['id'], $c['with_id']]);
        }
        redirect('/konto/nachrichten/' . $c['id']);
    }
    $msgs = rows('SELECT * FROM messages WHERE conversation_id = ? ORDER BY id', [$c['id']]);
    q('UPDATE messages SET seen = 1 WHERE conversation_id = ? AND (sender_id IS NULL OR sender_id <> ?)', [$c['id'], $u['id']]);
    page('conversation', compact('u', 'c', 'msgs', 'iBlock', 'blocked'), ['title' => 'Unterhaltung', 'nav' => 'konto', 'noindex' => true]);
}
