<?php
declare(strict_types=1);

/* Grundlagen: Pfade, Datenbank, Hilfsfunktionen, Ausgabe, Verteiler. */

const APP_VERSION = '1.0.0';
define('ROOT', dirname(__DIR__));
define('DATA', rtrim(getenv('COCONUT_DATA') ?: ROOT . '/data', '/'));

date_default_timezone_set('Europe/Berlin');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/schema.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/theme.php';
require __DIR__ . '/gpx.php';
require __DIR__ . '/media.php';
require __DIR__ . '/blocks.php';
require __DIR__ . '/content.php';
require __DIR__ . '/site.php';
require __DIR__ . '/account.php';
require __DIR__ . '/admin.php';

/** Bricht eine Anfrage mit einer verständlichen Meldung ab. */
final class Halt extends Exception
{
    public function __construct(public int $status, string $message, public array $extra = [])
    {
        parent::__construct($message);
    }
}

/* ---------- Datenbank ---------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    if (!is_dir(DATA . '/media') && !mkdir(DATA . '/media', 0770, true) && !is_dir(DATA . '/media')) {
        throw new RuntimeException('Der Ordner "data" ist nicht beschreibbar.');
    }
    $pdo = new PDO('sqlite:' . DATA . '/coconut.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 6000;');
    migrate($pdo);
    return $pdo;
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute(array_values($args));
    return $st;
}

function row(string $sql, array $args = []): ?array
{
    return q($sql, $args)->fetch() ?: null;
}

function rows(string $sql, array $args = []): array
{
    return q($sql, $args)->fetchAll();
}

function val(string $sql, array $args = []): mixed
{
    $v = q($sql, $args)->fetchColumn();
    return $v === false ? null : $v;
}

function insert(string $table, array $data): int
{
    $cols = implode(',', array_keys($data));
    $marks = implode(',', array_fill(0, count($data), '?'));
    q("INSERT INTO $table ($cols) VALUES ($marks)", $data);
    return (int) db()->lastInsertId();
}

function update(string $table, int $id, array $data): void
{
    $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($data)));
    q("UPDATE $table SET $set WHERE id = ?", [...array_values($data), $id]);
}

/** Führt mehrere Schreibschritte ganz oder gar nicht aus. */
function atomic(callable $fn): mixed
{
    if (db()->inTransaction()) {
        return $fn();
    }
    db()->exec('BEGIN IMMEDIATE');
    try {
        $r = $fn();
        db()->exec('COMMIT');
        return $r;
    } catch (Throwable $e) {
        db()->exec('ROLLBACK');
        throw $e;
    }
}

/* ---------- Einstellungen ---------- */

function setting(string $key, mixed $default = null): mixed
{
    if (!isset($GLOBALS['settings'])) {
        $GLOBALS['settings'] = [];
        foreach (rows('SELECT name, value FROM settings') as $r) {
            $GLOBALS['settings'][$r['name']] = json_decode($r['value'], true);
        }
    }
    return $GLOBALS['settings'][$key] ?? $default ?? (default_settings()[$key] ?? null);
}

function set_setting(string $key, mixed $value): void
{
    q('INSERT INTO settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET value = excluded.value', [$key, enc($value)]);
    unset($GLOBALS['settings']);
}

function app_key(): string
{
    $k = setting('app_key');
    if (!$k) {
        q('INSERT OR IGNORE INTO settings (name, value) VALUES (?, ?)', ['app_key', enc(bin2hex(random_bytes(32)))]);
        unset($GLOBALS['settings']);
        $k = setting('app_key');
    }
    return $k;
}

/* ---------- Kleine Helfer ---------- */

function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function enc(mixed $v): string
{
    return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
}

/** JSON für <script type="application/json">: kann das Element nicht vorzeitig schließen. */
function json_island(string $id, mixed $v): string
{
    return '<script type="application/json" id="' . e($id) . '">'
        . json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . '</script>';
}

function now(): int
{
    return time();
}

/** Bereinigt eine Texteingabe: gültiges UTF-8, keine Steuerzeichen, Höchstlänge. */
function clean(mixed $s, int $max = 200, bool $multiline = false): string
{
    if (!is_scalar($s)) {
        return '';
    }
    $s = mb_scrub((string) $s);
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    $s = preg_replace($multiline ? '/[^\P{C}\n\t]+/u' : '/\p{C}+/u', $multiline ? '' : ' ', $s) ?? '';
    return trim(mb_substr($s, 0, $max));
}

function slugify(string $s): string
{
    $s = strtr(mb_strtolower($s), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'à' => 'a', 'ô' => 'o', 'ç' => 'c']);
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s) ?? '', '-');
    return trim(substr($s, 0, 70), '-') ?: 'eintrag';
}

function unique_slug(string $table, string $text, int $ignoreId = 0): string
{
    $base = slugify($text);
    for ($i = 1, $slug = $base; ; $slug = $base . '-' . ++$i) {
        $taken = val("SELECT 1 FROM $table WHERE slug = ? AND id <> ?", [$slug, $ignoreId]);
        if (!$taken && !($table === 'pages' && in_array($slug, RESERVED_SLUGS, true))) {
            return $slug;
        }
    }
}

/** Lässt nur ungefährliche Link-Ziele zu (kein javascript: usw.). */
function safe_url(mixed $u): string
{
    $u = clean($u, 500);
    if ($u === '') {
        return '';
    }
    if (preg_match('~^(https?://|mailto:|tel:)[^\s<>"]+$~i', $u) || preg_match('~^(/(?![/\\\\])|#)[^\s<>"\\\\]*$~', $u)) {
        return $u;
    }
    if (preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(/[^\s<>"]*)?$~i', $u)) {
        return 'https://' . $u;
    }
    return '';
}

function email_ok(string $s): bool
{
    return strlen($s) <= 200 && filter_var($s, FILTER_VALIDATE_EMAIL) !== false;
}

function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (str_ends_with($b, '/public') && !str_starts_with($path . '/', $b . '/')) {
            $b = substr($b, 0, -7);
        }
    }
    return $b;
}

function url(string $path = '/'): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** Interne Links aus Bausteinen funktionieren auch, wenn die Seite in einem Unterordner liegt. */
function href(string $u): string
{
    return str_starts_with($u, '/') ? url($u) : $u;
}

function asset(string $path): string
{
    $f = ROOT . '/public/assets/' . $path;
    return url('assets/' . $path) . '?v=' . (is_file($f) ? filemtime($f) : 0);
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Adresse aus der laufenden Anfrage. Nur dort nutzen, wo der Admin selbst anfragt. */
function request_origin(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) {
        $host = 'localhost';
    }
    return (is_https() ? 'https://' : 'http://') . $host . base_path();
}

function site_origin(): string
{
    return setting('site_url') ?: request_origin();
}

function de_date(int|string|null $d, bool $time = false): string
{
    if (!$d) {
        return '';
    }
    $t = is_numeric($d) ? (int) $d : (int) strtotime($d);
    $m = ['', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    return date('j', $t) . '. ' . $m[(int) date('n', $t)] . ' ' . date('Y', $t) . ($time ? ', ' . date('H:i', $t) . ' Uhr' : '');
}

function num(float|int|null $n, int $dec = 0): string
{
    return number_format((float) $n, $dec, ',', '.');
}

function km(float|int|null $n): string
{
    return num($n, fmod((float) $n, 1.0) ? 1 : 0);
}

function duration_text(?int $min): string
{
    if (!$min) {
        return '';
    }
    return intdiv($min, 60) . ':' . str_pad((string) ($min % 60), 2, '0', STR_PAD_LEFT) . ' h';
}

/* ---------- Anfrage und Antwort ---------- */

function method(): string
{
    return $_SERVER['REQUEST_METHOD'] ?? 'GET';
}

function is_post(): bool
{
    return method() === 'POST';
}

function input(string $k, int $max = 200, bool $multi = false): string
{
    return clean($_POST[$k] ?? '', $max, $multi);
}

function query(string $k, int $max = 100): string
{
    return clean($_GET[$k] ?? '', $max);
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function flash(string $msg, string $type = 'ok'): void
{
    set_cookie('tca_flash', base64_encode(enc([$type, $msg])), 60);
}

function take_flash(): ?array
{
    if (empty($_COOKIE['tca_flash'])) {
        return null;
    }
    set_cookie('tca_flash', '', -3600);
    $f = json_decode((string) base64_decode((string) $_COOKIE['tca_flash']), true);
    return is_array($f) && count($f) === 2 && is_string($f[1] ?? null) ? [$f[0] === 'ok' ? 'ok' : 'error', $f[1]] : null;
}

function set_cookie(string $name, string $value, int $ttl): void
{
    setcookie($name, $value, [
        'expires' => $ttl ? time() + $ttl : 0,
        'path' => base_path() . '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo enc($data);
    exit;
}

function json_in(): array
{
    $raw = (string) file_get_contents('php://input', false, null, 0, 1_500_000);
    $d = json_decode($raw, true, 32);
    if (!is_array($d)) {
        throw new Halt(400, 'Die Daten kamen unvollständig an. Bitte versuche es noch einmal.');
    }
    return $d;
}

function render_view(string $view, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    try {
        require __DIR__ . "/views/$view.php";
    } catch (Throwable $e) {
        ob_end_clean();
        throw $e;
    }
    return (string) ob_get_clean();
}

/** Gibt eine ganze Seite im Seitenrahmen aus. */
function page(string $view, array $vars = [], array $opt = []): void
{
    $content = render_view($view, $vars);
    header('Cache-Control: ' . (user() ? 'no-store' : 'private, no-cache'));
    echo render_view('layout', $opt + ['content' => $content, 'title' => '', 'desc' => '', 'image' => '', 'scripts' => [], 'styles' => [], 'class' => '', 'accent' => '', 'noindex' => false]);
}

function send_headers(): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    // Der Kartendienst verlangt einen Referer; es wird nur die Domain gesendet, nie die ganze Adresse.
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data: blob: https://tile.openstreetmap.org https://tile.opentopomap.org; media-src 'self' blob:; "
        . "object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
    if (is_https()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}

/** Benachrichtigung per E-Mail. Aus, solange keine Absenderadresse eingetragen ist. */
function notify_mail(?string $to, string $subject, string $text): bool
{
    $from = (string) setting('mail_from');
    if (!$to || !$from || !email_ok($to) || !email_ok($from)) {
        return false;
    }
    $headers = ['From' => $from, 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => '8bit', 'Auto-Submitted' => 'auto-generated'];
    $ok = @mail($to, mb_encode_mimeheader($subject, 'UTF-8', 'B'), $text, $headers);
    if (!$ok) {
        error_log('Coconut: E-Mail-Benachrichtigung konnte nicht versendet werden.');
    }
    return $ok;
}

/* ---------- Verteiler ---------- */

function run(): void
{
    $api = false;
    try {
        send_headers();
        $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
        $b = base_path();
        if ($b !== '' && str_starts_with($path, $b)) {
            $path = substr($path, strlen($b));
        }
        $path = '/' . trim($path, '/');
        $api = str_starts_with($path, '/api/');
        housekeeping();
        dispatch($path);
    } catch (Halt $h) {
        if ($api) {
            json_out(['error' => $h->getMessage()] + $h->extra, $h->status);
        }
        http_response_code($h->status);
        page('message', ['heading' => $h->status === 404 ? 'Hier endet der Weg' : 'Das hat nicht geklappt', 'text' => $h->getMessage()], ['title' => 'Hinweis', 'noindex' => true]);
    } catch (Throwable $t) {
        error_log('Coconut: ' . $t);
        http_response_code(500);
        if ($api) {
            json_out(['error' => 'Auf dem Server ist ein Fehler aufgetreten. Deine Eingaben sind noch im Editor.'], 500);
        }
        echo '<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Fehler</title>'
            . '<body style="font:18px/1.6 sans-serif;max-width:34em;margin:15vh auto;padding:0 1em"><h1>Auf dem Server ist ein Fehler aufgetreten</h1>'
            . '<p>Bitte lade die Seite neu. Bleibt der Fehler, steht die Ursache im Fehlerprotokoll beim Hosting-Anbieter.</p>'
            . '<p>Häufige Gründe nach dem Hochladen: Der Ordner <code>data</code> ist nicht beschreibbar, oder die PHP-Erweiterung <code>pdo_sqlite</code> fehlt.</p>';
    }
}

function not_found(): never
{
    throw new Halt(404, 'Diese Seite gibt es nicht oder nicht mehr. Über die Tourenübersicht findest du zurück.');
}

function dispatch(string $path): void
{
    if (!is_installed()) {
        if ($path !== '/setup') {
            redirect('/setup');
        }
        route_setup();
        return;
    }
    // Solange die Seite im Aufbau ist, sehen Besucher nur den Hinweis.
    $always = '~^/(login|logout|einladung/.+|impressum|datenschutz|robots\.txt|media/.+)$~';
    if (!setting('public') && !user() && !preg_match($always, $path)) {
        http_response_code(503);
        header('Retry-After: 86400');
        page('message', ['heading' => 'Hier entsteht etwas', 'text' => 'Diese Seite ist noch im Aufbau. Schau bald wieder vorbei.', 'soon' => true], ['title' => 'Im Aufbau', 'noindex' => true]);
        return;
    }
    foreach (routes() as [$verb, $pattern, $fn]) {
        if (($verb === 'ANY' || $verb === method() || ($verb === 'GET' && method() === 'HEAD')) && preg_match('~^' . $pattern . '$~u', $path, $m)) {
            $fn(...array_slice($m, 1));
            return;
        }
    }
    route_page(ltrim($path, '/'));
}

function routes(): array
{
    return [
        ['GET', '/', 'route_home'],
        ['GET', '/touren', 'route_tours'],
        ['GET', '/beitraege', 'route_articles'],
        ['GET', '/tour/([a-z0-9-]+)', 'route_tour'],
        ['GET', '/beitrag/([a-z0-9-]+)', 'route_article'],
        ['GET', '/leute', 'route_people'],
        ['GET', '/profil/([a-z0-9-]+)', 'route_profile'],
        ['ANY', '/profil/([a-z0-9-]+)/schreiben', 'route_contact_user'],
        ['GET', '/vorschlagen', 'route_suggest'],
        ['GET', '/vorschlagen/danke', 'route_suggest_thanks'],
        ['GET', '/impressum', 'route_impressum'],
        ['GET', '/datenschutz', 'route_privacy'],
        ['GET', '/hilfe', 'route_help'],
        ['ANY', '/kontakt', 'route_contact_site'],
        ['ANY', '/melden', 'route_report'],
        ['GET', '/robots\.txt', 'route_robots'],
        ['GET', '/sitemap\.xml', 'route_sitemap'],
        ['GET', '/media/([a-f0-9]{24})(-s)?\.([a-z0-9]+)', 'route_media'],
        ['GET', '/gpx/([a-f0-9]{24})\.gpx', 'route_gpx_download'],
        ['ANY', '/login', 'route_login'],
        ['POST', '/logout', 'route_logout'],
        ['ANY', '/einladung/([a-f0-9]{48})', 'route_invite'],
        ['POST', '/api/upload', 'api_upload'],
        ['POST', '/api/render', 'api_render'],
        ['POST', '/api/save', 'api_save'],
        ['POST', '/api/revision', 'api_revision'],
        ['GET', '/konto', 'route_account'],
        ['GET', '/konto/neu/(tour|beitrag)', 'route_new_post'],
        ['GET', '/konto/bearbeiten/(\d+)', 'route_edit_post'],
        ['POST', '/konto/inhalt/(\d+)', 'route_post_action'],
        ['GET', '/konto/steckbrief', 'route_edit_profile'],
        ['ANY', '/konto/einstellungen', 'route_account_settings'],
        ['GET', '/konto/nachrichten', 'route_inbox'],
        ['ANY', '/konto/nachrichten/(\d+)', 'route_conversation'],
        ['GET', '/admin', 'route_admin'],
        ['ANY', '/admin/inhalte', 'route_admin_posts'],
        ['ANY', '/admin/seiten', 'route_admin_pages'],
        ['GET', '/admin/seiten/(\d+)', 'route_admin_page_edit'],
        ['ANY', '/admin/zugaenge', 'route_admin_users'],
        ['ANY', '/admin/gestaltung', 'route_admin_design'],
        ['ANY', '/admin/meldungen', 'route_admin_reports'],
        ['ANY', '/admin/sicherung', 'route_admin_backup'],
    ];
}

const RESERVED_SLUGS = ['touren', 'beitraege', 'tour', 'beitrag', 'leute', 'profil', 'vorschlagen', 'impressum', 'datenschutz', 'hilfe', 'kontakt', 'melden', 'media', 'gpx', 'login', 'logout', 'einladung', 'api', 'konto', 'admin', 'setup', 'assets', 'public', 'start'];

/** Räumt gelegentlich ab, was laut Datenschutzerklärung nicht aufgehoben wird. */
function housekeeping(): void
{
    if (random_int(1, 60) !== 1) {
        return;
    }
    q('DELETE FROM sessions WHERE expires < ?', [now()]);
    q('DELETE FROM hits WHERE ts < ?', [now() - 86400]);
    q('DELETE FROM invites WHERE expires < ?', [now()]);
    media_cleanup();
}
