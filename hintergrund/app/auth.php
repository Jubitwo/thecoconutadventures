<?php
declare(strict_types=1);

/* Anmeldung, Rechte, Schutz vor Missbrauch. */

const SESSION_DAYS = 30;

/** Zufallskennung dieses Browsers. Wird erst gesetzt, wenn ein Formular sie braucht. */
function sid(bool $create = false): string
{
    static $sid = null;
    if ($sid === null) {
        $c = $_COOKIE['tca_sid'] ?? '';
        $sid = is_string($c) && preg_match('/^[a-f0-9]{48}$/', $c) ? $c : '';
    }
    if ($sid === '' && $create) {
        $sid = bin2hex(random_bytes(24));
        set_cookie('tca_sid', $sid, 0);
    }
    if (isset($GLOBALS['new_sid'])) {
        $sid = $GLOBALS['new_sid'];
        unset($GLOBALS['new_sid']);
    }
    return $sid;
}

function sid_hash(bool $create = false): string
{
    $s = sid($create);
    return $s === '' ? '' : hash('sha256', $s);
}

function csrf(): string
{
    return hash_hmac('sha256', 'csrf:' . sid(true), app_key());
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}

function check_csrf(): void
{
    $given = $_SERVER['HTTP_X_CSRF'] ?? $_POST['csrf'] ?? '';
    if (sid() === '' || !is_string($given) || !hash_equals(csrf(), $given)) {
        throw new Halt(403, 'Die Sitzung ist abgelaufen. Bitte lade die Seite neu und versuche es noch einmal.');
    }
}

function user(): ?array
{
    if (!array_key_exists('user', $GLOBALS)) {
        $h = sid_hash();
        $GLOBALS['user'] = $h === '' || !is_installed() ? null : row(
            "SELECT u.* FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.id = ? AND s.expires > ? AND u.status = 'active'",
            [$h, now()]
        );
    }
    return $GLOBALS['user'];
}

function is_admin(): bool
{
    return (user()['role'] ?? '') === 'admin';
}

function need_user(): array
{
    if (!$u = user()) {
        if (!is_post() && !str_starts_with($_SERVER['REQUEST_URI'] ?? '', url('api'))) {
            redirect('/login?weiter=' . rawurlencode(substr((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(base_path()))));
        }
        throw new Halt(401, 'Du bist nicht mehr angemeldet. Melde dich in einem neuen Tab an und versuche es dann hier erneut.');
    }
    if (is_post()) {
        check_csrf();
    }
    return $u;
}

function need_admin(): array
{
    $u = need_user();
    if ($u['role'] !== 'admin') {
        throw new Halt(403, 'Dieser Bereich ist dem Admin vorbehalten.');
    }
    return $u;
}

function start_session(int $userId): void
{
    if ($old = sid_hash()) {
        q('DELETE FROM sessions WHERE id = ?', [$old]);
    }
    $sid = bin2hex(random_bytes(24));
    q('INSERT INTO sessions (id, user_id, expires) VALUES (?, ?, ?)', [hash('sha256', $sid), $userId, now() + SESSION_DAYS * 86400]);
    set_cookie('tca_sid', $sid, SESSION_DAYS * 86400);
    $GLOBALS['new_sid'] = $sid;
    sid();
    unset($GLOBALS['user']);
}

/** IP-Adressen werden nie im Klartext gespeichert und nach einem Tag gelöscht. */
function ip_key(): string
{
    return substr(hash_hmac('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . date('Y-m-d'), app_key()), 0, 24);
}

function too_many(string $bucket, int $max, int $seconds): bool
{
    return (int) val('SELECT COUNT(*) FROM hits WHERE bucket = ? AND ts > ?', [$bucket, now() - $seconds]) >= $max;
}

function hit(string $bucket): void
{
    q('INSERT INTO hits (bucket, ts) VALUES (?, ?)', [$bucket, now()]);
}

function limit(string $what, int $max, int $seconds): void
{
    $b = $what . ':' . (user() ? 'u' . user()['id'] : ip_key());
    if (too_many($b, $max, $seconds)) {
        throw new Halt(429, 'Das waren sehr viele Versuche in kurzer Zeit. Bitte warte etwas und probiere es dann noch einmal.');
    }
    hit($b);
}

/** Unsichtbares Feld plus Mindestzeit: hält einfache Spam-Programme ab, ohne Bilderrätsel. */
function trap_field(): string
{
    $t = (string) now();
    return '<div class="trap" aria-hidden="true"><label>Bitte leer lassen <input name="website" tabindex="-1" autocomplete="off"></label></div>'
        . '<input type="hidden" name="t" value="' . $t . '.' . substr(hash_hmac('sha256', "t$t", app_key()), 0, 20) . '">';
}

function check_trap(array $in): void
{
    [$t, $sig] = explode('.', (is_string($in['t'] ?? null) ? $in['t'] : '') . '.') + ['', ''];
    if (!empty($in['website']) || !hash_equals(substr(hash_hmac('sha256', "t$t", app_key()), 0, 20), $sig) || now() - (int) $t < 3) {
        throw new Halt(400, 'Das ging ungewöhnlich schnell. Bitte lade die Seite neu und sende noch einmal ab.');
    }
}

function make_invite(int $userId, int $days = 14): string
{
    $token = bin2hex(random_bytes(24));
    q('DELETE FROM invites WHERE user_id = ?', [$userId]);
    q('INSERT INTO invites (token, user_id, expires) VALUES (?, ?, ?)', [hash('sha256', $token), $userId, now() + $days * 86400]);
    return request_origin() . '/einladung/' . $token;
}

function check_new_login(string $username, string $password, int $ignoreId = 0): ?string
{
    if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) {
        return 'Der Benutzername braucht 3 bis 40 Zeichen: Buchstaben ohne Umlaute, Ziffern, Punkt, Binde- oder Unterstrich.';
    }
    if (mb_strlen($password) < 10) {
        return 'Das Passwort braucht mindestens 10 Zeichen.';
    }
    if (strlen($password) > 72) {
        return 'Das Passwort ist zu lang (höchstens 72 Zeichen).';
    }
    if (val('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$username, $ignoreId])) {
        return 'Dieser Benutzername ist schon vergeben.';
    }
    return null;
}

function route_login(): void
{
    if (user()) {
        redirect('/konto');
    }
    $error = '';
    $next = (string) ($_REQUEST['weiter'] ?? '');
    if (!preg_match('~^/[a-z0-9/-]*$~', $next) || str_starts_with($next, '//')) {
        $next = '/konto';
    }
    if (is_post()) {
        check_csrf();
        $name = input('username', 40);
        $byIp = 'login:' . ip_key();
        $byName = 'loginname:' . hash('sha256', mb_strtolower($name));
        if (too_many($byIp, 10, 900) || too_many($byName, 20, 900)) {
            $error = 'Zu viele Fehlversuche. Bitte warte eine Viertelstunde.';
        } else {
            $u = row("SELECT * FROM users WHERE username = ? AND status = 'active'", [$name]);
            $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            // Auch ohne Treffer rechnen, damit die Antwortzeit nichts über Benutzernamen verrät.
            static $dummy = '$2y$10$cwI80lINnp80AX11Hoe/RORGOYuy3U7/OqETv.o3PDqXp0eaQoFrm';
            $ok = password_verify($pw, $u['password'] ?? $dummy);
            if ($u && $ok) {
                if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
                    update('users', (int) $u['id'], ['password' => password_hash($pw, PASSWORD_DEFAULT)]);
                }
                start_session((int) $u['id']);
                redirect($next);
            }
            hit($byIp);
            hit($byName);
            $error = 'Benutzername oder Passwort stimmt nicht.';
        }
    }
    page('login', ['error' => $error, 'next' => $next], ['title' => 'Anmelden', 'noindex' => true]);
}

function route_logout(): void
{
    check_csrf();
    q('DELETE FROM sessions WHERE id = ?', [sid_hash()]);
    set_cookie('tca_sid', '', -3600);
    redirect('/');
}

function route_invite(string $token): void
{
    $u = row('SELECT u.* FROM invites i JOIN users u ON u.id = i.user_id WHERE i.token = ? AND i.expires > ?', [hash('sha256', $token), now()]);
    if (!$u || $u['status'] === 'blocked') {
        throw new Halt(404, 'Dieser Einladungslink ist abgelaufen oder wurde schon benutzt. Bitte den Admin um einen neuen.');
    }
    $error = '';
    $isNew = $u['status'] === 'invited';
    if (is_post()) {
        check_csrf();
        $name = $isNew ? input('username', 40) : (string) $u['username'];
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $error = check_new_login($name, $pw, (int) $u['id']) ?? ($isNew && empty($_POST['rules']) ? 'Bitte bestätige die Nutzungsregeln.' : '');
        if ($error === '') {
            atomic(function () use ($u, $name, $pw) {
                update('users', (int) $u['id'], ['username' => $name, 'password' => password_hash($pw, PASSWORD_DEFAULT), 'status' => 'active']);
                q('DELETE FROM invites WHERE user_id = ?', [$u['id']]);
                q('DELETE FROM sessions WHERE user_id = ?', [$u['id']]);
            });
            start_session((int) $u['id']);
            flash($isNew ? 'Willkommen! Leg am besten zuerst deinen Steckbrief an.' : 'Dein neues Passwort gilt ab sofort.');
            redirect($isNew ? '/konto/steckbrief' : '/konto');
        }
    }
    page('invite', ['u' => $u, 'error' => $error, 'isNew' => $isNew], ['title' => 'Zugang einrichten', 'noindex' => true]);
}

/* ---------- Ersteinrichtung ---------- */

function is_installed(): bool
{
    static $yes = false;
    return $yes = $yes || (bool) val("SELECT 1 FROM users WHERE role = 'admin' AND status = 'active'");
}

/** Der Code liegt in data/ und ist nur für Leute mit Zugriff auf den Webspace lesbar. */
function setup_code(): string
{
    $f = DATA . '/einrichtungscode.txt';
    if (!is_file($f)) {
        file_put_contents($f, strtoupper(bin2hex(random_bytes(5))), LOCK_EX);
        @chmod($f, 0600);
    }
    return trim((string) file_get_contents($f));
}

function route_setup(): void
{
    $code = setup_code();
    $checks = [
        'PHP 8.1 oder neuer' => PHP_VERSION_ID >= 80100,
        'Bilder verarbeiten (gd mit WebP)' => function_exists('imagewebp'),
        'Bilder drehen (exif)' => function_exists('exif_read_data'),
        'GPX lesen (xmlreader)' => class_exists('XMLReader'),
        'Texte bereinigen (dom)' => class_exists('DOMDocument'),
        'Sicherung als ZIP (zip)' => class_exists('ZipArchive'),
    ];
    $error = '';
    if (is_post()) {
        check_csrf();
        limit('setup', 10, 900);
        $name = input('name', 60);
        $user = input('username', 40);
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (!hash_equals($code, strtoupper(input('code', 40)))) {
            $error = 'Der Einrichtungscode stimmt nicht. Du findest ihn in der Datei data/einrichtungscode.txt.';
        } elseif ($name === '') {
            $error = 'Bitte gib einen Anzeigenamen ein.';
        } else {
            $error = check_new_login($user, $pw) ?? '';
        }
        if ($error === '') {
            $id = atomic(function () use ($name, $user, $pw) {
                if (is_installed()) {
                    throw new Halt(409, 'Die Seite ist schon eingerichtet.');
                }
                $id = insert('users', ['username' => $user, 'password' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'admin', 'status' => 'active', 'name' => $name, 'slug' => unique_slug('users', $name), 'created' => now()]);
                seed_content($id, !empty($_POST['example']));
                return $id;
            });
            set_setting('site_url', request_origin());
            @unlink(DATA . '/einrichtungscode.txt');
            start_session($id);
            redirect('/admin');
        }
    }
    page('setup', ['error' => $error, 'checks' => $checks], ['title' => 'Einrichtung', 'noindex' => true]);
}
