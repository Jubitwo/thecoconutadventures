<?php
declare(strict_types=1);
/*
 * Prüft die Seite von außen über HTTP, mit eigener Wegwerf-Datenbank.
 * Aufruf: php tests/run.php   (braucht php-curl; ffmpeg nur für die Videoprüfung)
 */
$root = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/coconut-test-' . getmypid();
mkdir("$tmp/data", 0777, true);
$port = 8700 + getmypid() % 200;
$base = "http://127.0.0.1:$port";
$mails = "$tmp/mails.txt";
file_put_contents("$tmp/sendmail.sh", "#!/bin/sh\ncat >> $mails\n");
chmod("$tmp/sendmail.sh", 0755);
$srv = proc_open([PHP_BINARY, '-d', 'upload_max_filesize=80M', '-d', 'post_max_size=84M', '-d', "sendmail_path=$tmp/sendmail.sh", '-d', "error_log=$tmp/php.log", '-S', "127.0.0.1:$port", '-t', "$root/public", "$root/public/index.php"], [1 => ['file', "$tmp/out", 'w'], 2 => ['file', "$tmp/err", 'w']], $pipes, null, ['COCONUT_DATA' => "$tmp/data", 'PATH' => getenv('PATH')]);
usleep(500000);

$fails = 0;
$count = 0;
function ok(bool $c, string $t): void
{
    global $fails, $count;
    $count++;
    if (!$c) {
        $fails++;
        echo "FEHLER: $t\n";
    }
}

/** Ein Browser mit eigenen Cookies. */
final class Client
{
    public string $body = '';
    public int $status = 0;
    public array $head = [];
    private string $jar;
    public function __construct(private string $base)
    {
        $this->jar = (string) tempnam(sys_get_temp_dir(), 'jar');
    }
    public function req(string $path, mixed $post = null, array $headers = [], bool $follow = true): self
    {
        $this->head = [];
        $c = curl_init($this->base . $path);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_FOLLOWLOCATION => $follow, CURLOPT_HTTPHEADER => $headers, CURLOPT_NOPROXY => '*',
            CURLOPT_HEADERFUNCTION => function ($c, $l) { $p = explode(':', $l, 2); if (isset($p[1])) { $this->head[strtolower($p[0])] = trim($p[1]); } return strlen($l); }]);
        if ($post !== null) {
            curl_setopt_array($c, [CURLOPT_POSTFIELDS => $post, CURLOPT_POSTREDIR => 0]);
        }
        $this->body = (string) curl_exec($c);
        $this->status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        curl_close($c);
        return $this;
    }
    public function csrf(): string
    {
        return preg_match('/name="csrf" value="([a-f0-9]+)"/', $this->body, $m) || preg_match('/"csrf":"([a-f0-9]+)"/', $this->body, $m) ? $m[1] : '';
    }
    public function form(string $page, array $data, ?string $action = null): self
    {
        $this->req($page);
        return $this->req($action ?? $page, http_build_query(['csrf' => $this->csrf()] + $data));
    }
    public string $token = '';
    public function open(string $page): array
    {
        $this->req($page);
        $this->token = $this->csrf();
        preg_match('~<script type="application/json" id="state">(.*?)</script>~s', $this->body, $m);
        return json_decode($m[1] ?? 'null', true) ?? [];
    }
    public function api(string $path, array $data): array
    {
        $this->req("/api/$path", json_encode($data), ['Content-Type: application/json', 'X-CSRF: ' . $this->token]);
        return json_decode($this->body, true) ?? [];
    }
    public function upload(string $kind, string $file): array
    {
        $this->req('/api/upload', ['kind' => $kind, 'file' => new CURLFile($file)], ['X-CSRF: ' . $this->token]);
        return json_decode($this->body, true) ?? [];
    }
}

try {
    /* Einrichtung */
    $admin = new Client($base);
    $admin->req('/');
    ok($admin->status === 200 && str_contains($admin->body, 'Einrichtungscode'), 'Einrichtung erscheint zuerst');
    $code = trim((string) file_get_contents("$tmp/data/einrichtungscode.txt"));
    $admin->form('/setup', ['code' => 'falsch', 'name' => 'Jule Test', 'username' => 'chef', 'password' => 'sehrgeheim123']);
    ok(str_contains($admin->body, 'Einrichtungscode stimmt nicht'), 'Falscher Einrichtungscode wird abgelehnt');
    $admin->form('/setup', ['code' => $code, 'name' => 'Jule Test', 'username' => 'chef', 'password' => 'sehrgeheim123', 'example' => 1]);
    ok(str_contains($admin->body, 'Verwaltung'), 'Admin ist nach der Einrichtung angemeldet');
    ok(!is_file("$tmp/data/einrichtungscode.txt"), 'Einrichtungscode ist gelöscht');
    foreach (['/', '/touren', '/beitraege', '/leute', '/hilfe', '/impressum', '/datenschutz', '/regeln', '/konto', '/konto/einstellungen', '/konto/nachrichten', '/konto/steckbrief', '/konto/neu/tour', '/konto/neu/beitrag', '/admin/inhalte', '/admin/seiten', '/admin/zugaenge', '/admin/gestaltung', '/admin/meldungen', '/admin/sicherung', '/tour/beispieltour', '/konto/bearbeiten/1', '/admin/seiten/1', '/sitemap.xml', '/robots.txt', '/profil/jule-test'] as $p) {
        ok($admin->req($p)->status === 200, "Admin öffnet $p ({$admin->status})");
    }

    /* Im Aufbau */
    $guest = new Client($base);
    ok($guest->req('/')->status === 503 && str_contains($guest->body, 'Hier entsteht etwas'), 'Besucher sehen vor der Öffnung nur den Hinweis');
    ok($guest->req('/touren')->status === 503, 'Touren sind vor der Öffnung zu');
    $s = ['site_name' => 'Testseite', 'public' => 1, 'guest_tours' => 1, 'mail_from' => 'seite@example.org', 'colors' => ['accent' => '#2F45C5', 'sign' => '#FFC21A'], 'banner' => ['on' => 1, 'text' => 'Banner <b>Test</b>', 'url' => 'javascript:alert(1)'],
        'act' => [['key' => 'wandern', 'name' => 'Wandern', 'icon' => 'boot', 'scale' => 'sac'], ['key' => 'mtb', 'name' => 'MTB & Trails', 'icon' => 'bike', 'scale' => 'mtb'], ['key' => '', 'name' => 'Rodeln', 'icon' => 'snow', 'scale' => '']]];
    $admin->form('/admin/gestaltung', ['s' => $s]);
    ok(str_contains($admin->body, 'bleibt noch im Aufbau') && $guest->req('/')->status === 503, 'Ohne Impressum keine Öffnung');
    $s['imprint'] = ['name' => 'Test Person', 'street' => 'Weg 1', 'city' => '12345 Ort', 'email' => 'a@example.org', 'host' => 'Hoster'];
    $admin->form('/admin/gestaltung', ['s' => $s]);
    $guest->req('/');
    ok($guest->status === 200 && str_contains($guest->body, 'Banner &lt;b&gt;Test'), 'Seite offen, Banner sichtbar und maskiert');
    ok(!str_contains($guest->body, 'javascript:'), 'Gefährlicher Link im Banner verworfen');
    ok(str_contains($guest->req('/touren')->body, 'Rodeln'), 'Neue Aktivität erscheint');
    unset($s['act'][0]);
    ok(str_contains($admin->form('/admin/gestaltung', ['s' => $s])->body, 'wird noch von Touren benutzt'), 'Benutzte Aktivität lässt sich nicht entfernen');
    ok($guest->req('/admin')->status === 200 && str_contains($guest->body, 'Anmelden') && !str_contains($guest->body, 'Startseite umbauen'), 'Gast kommt nicht in die Verwaltung');
    ok($guest->req('/tour/beispieltour')->status === 404, 'Entwurf ist für Gäste unsichtbar');

    /* Einladung */
    $admin->form('/admin/zugaenge', ['do' => 'new', 'name' => 'Mia Muster']);
    preg_match('~/einladung/[a-f0-9]{48}~', $admin->body, $m);
    ok(isset($m[0]), 'Einladungslink erstellt');
    $mia = new Client($base);
    ok(str_contains($mia->form($m[0], ['username' => 'CHEF', 'password' => 'langgenug12', 'rules' => 1])->body, 'schon vergeben'), 'Benutzername doppelt (auch groß/klein) abgelehnt');
    $mia->form($m[0], ['username' => 'mia', 'password' => 'langgenug12', 'rules' => 1]);
    ok(str_contains($mia->body, 'id="state"'), 'Mitglied landet im Steckbrief');
    ok((new Client($base))->req($m[0])->status === 404, 'Einladungslink gilt nur einmal');
    ok($mia->req('/admin')->status === 403 && $mia->req('/admin/seiten/1')->status === 403 && $mia->req('/konto/bearbeiten/1')->status === 403, 'Mitglied kommt nicht an Admin- und fremde Inhalte');

    /* Steckbrief */
    $st = $mia->open('/konto/steckbrief');
    $r = $mia->api('save', ['type' => 'profile', 'id' => $st['id'], 'version' => $st['version'], 'meta' => ['name' => 'Mia Muster', 'tagline' => 'Gern oben', 'accent' => '#B8324F', 'activities' => ['mtb', 'quatsch'], 'season' => 'winter', 'dog' => 'ja', 'company' => 'gruppe', 'contact' => true, 'contact_guests' => true], 'blocks' => $st['blocks']]);
    ok($mia->status === 200, 'Steckbrief gespeichert');
    $guest->req('/profil/mia-muster');
    ok(str_contains($guest->body, 'Gern oben') && str_contains($guest->body, 'MTB') && str_contains($guest->body, 'Mit Hund') && str_contains($guest->body, 'Nachricht schreiben'), 'Steckbrief zeigt Angaben und Kontakt-Knopf');
    ok($mia->api('save', ['type' => 'profile', 'id' => 1, 'version' => 1, 'meta' => ['name' => 'X'], 'blocks' => []]) && $mia->status === 403, 'Fremder Steckbrief gesperrt');
    $mia->api('save', ['type' => 'page', 'id' => 1, 'version' => 1, 'meta' => ['title' => 'X'], 'blocks' => []]);
    ok($mia->status === 403, 'Startseite für Mitglieder gesperrt');

    /* Dateien */
    $img = imagecreatetruecolor(3000, 1500);
    imagefilledrectangle($img, 0, 0, 1500, 1500, 0xCC3300);
    imagejpeg($img, "$tmp/a.jpg");
    // EXIF mit Drehung 6 und GPS-Verweis einbauen
    $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0GPSGEHEIM";
    $jpg = (string) file_get_contents("$tmp/a.jpg");
    file_put_contents("$tmp/a.jpg", substr($jpg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpg, 2));
    $mia->open('/konto/neu/tour');
    $pic = $mia->upload('image', "$tmp/a.jpg");
    ok($mia->status === 200 && isset($pic['id']), 'Bild hochgeladen');
    $raw = $mia->req($pic['url'])->body;
    $gi = getimagesizefromstring($raw);
    ok($gi && $gi[0] === 1100 && $gi[1] === 2200, 'Bild verkleinert und richtig gedreht');
    ok(!str_contains($raw, 'GEHEIM'), 'Zusatzdaten aus dem Bild entfernt');
    ok($guest->req($pic['url'])->status === 404, 'Nicht veröffentlichtes Bild ist privat');
    file_put_contents("$tmp/x.jpg", '<?php echo 1;');
    $mia->upload('image', "$tmp/x.jpg");
    ok($mia->status === 400, 'Getarntes PHP abgelehnt');
    $gpx = fn(string $in) => '<?xml version="1.0"?><gpx xmlns="http://www.topografix.com/GPX/1/1">' . $in . '</gpx>';
    $pts = '';
    for ($i = 0; $i <= 1000; $i++) {
        $pts .= sprintf('<trkpt lat="%.6f" lon="10.000000"><ele>%.1f</ele><time>2026-07-01T10:00:00Z</time><extensions><hr>150</hr></extensions></trkpt>', 47 + $i / 10000, 1000 + ($i <= 500 ? $i : 1000 - $i) + ($i % 2 ? .8 : -.8));
    }
    file_put_contents("$tmp/t.gpx", $gpx("<wpt lat=\"47.05\" lon=\"10\"><name>&lt;img src=x&gt;</name></wpt><trk><trkseg>$pts</trkseg></trk>"));
    $track = $mia->upload('gpx', "$tmp/t.gpx");
    $z = $track['stats'] ?? [];
    ok(abs(($z['km'] ?? 0) - 11.1) < .15, 'GPX: Länge ' . json_encode($z));
    ok(abs(($z['up'] ?? 0) - 500) <= 6 && abs(($z['down'] ?? 0) - 500) <= 6, 'GPX: Höhenmeter trotz Messrauschen richtig');
    foreach (['kaputt' => '<gpx><trk>', 'leer' => $gpx(''), 'xxe' => '<?xml version="1.0"?><!DOCTYPE gpx [<!ENTITY x SYSTEM "file:///etc/passwd">]><gpx><trk><trkseg><trkpt lat="1" lon="1"/><trkpt lat="2" lon="1"/></trkseg></trk></gpx>'] as $k => $v) {
        file_put_contents("$tmp/b.gpx", $v);
        $mia->upload('gpx', "$tmp/b.gpx");
        ok($mia->status === 400, "GPX $k abgelehnt");
    }
    $video = null;
    if (trim((string) shell_exec('command -v ffmpeg'))) {
        foreach ([[10, 'mp4', 200], [15, 'mov', 200], [17, 'mp4', 400]] as [$sec, $ext, $want]) {
            shell_exec("ffmpeg -loglevel error -y -f lavfi -i testsrc=s=320x180:r=10:d=$sec -metadata location='+47.1234+010.5678/' -metadata title=GEHEIMTITEL -pix_fmt yuv420p $tmp/v$sec.$ext");
            $v = $mia->upload('video', "$tmp/v$sec.$ext");
            ok($mia->status === $want, "Video $sec s $ext: {$mia->status} " . ($v['error'] ?? ''));
            $video ??= $v;
        }
        $raw = $mia->req($video['url'])->body;
        ok(!str_contains($raw, 'GEHEIMTITEL') && !str_contains($raw, '+47.1234'), 'Ort und Titel aus dem Video entfernt');
        file_put_contents("$tmp/clean.mp4", $raw);
        ok(trim((string) shell_exec("ffmpeg -v error -i $tmp/clean.mp4 -f null - 2>&1")) === '', 'Bereinigtes Video ist abspielbar');
        $mia->req($video['url'], null, ['Range: bytes=0-99']);
        ok($mia->status === 206 && strlen($mia->body) === 100, 'Teilabruf für Safari');
        shell_exec("ffmpeg -loglevel error -y -f lavfi -i testsrc=s=320x180:r=10:d=20 -pix_fmt yuv420p -movflags frag_keyframe+empty_moov $tmp/frag.mp4");
        $mia->upload('video', "$tmp/frag.mp4");
        ok($mia->status === 400, 'Zerstückeltes Video ohne prüfbare Länge abgelehnt');
    }

    /* Tour speichern und veröffentlichen */
    $evil = '<p onclick="x()">Hallo <b>Berg</b><script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">böse</a> <a href="https://example.org/?a=1&b=2">gut</a></p>';
    $mk = fn($t, $d, $w = 12) => ['id' => substr(md5($t . json_encode($d)), 0, 10), 'type' => $t, 'w' => $w, 'bg' => 'none', 'align' => 'left', 'data' => $d];
    $tour = ['type' => 'post', 'kind' => 'tour', 'id' => 0, 'version' => 0, 'meta' => ['title' => 'Übern Grat & zurück', 'summary' => 'Kurz', 'cover' => $pic['id'], 'activity' => 'mtb', 'scale' => 'S2', 'difficulty' => 2, 'km' => '11,1', 'up' => '500', 'minutes' => 150, 'seasons' => ['sommer'], 'dog' => 'nein'],
        'blocks' => [$mk('facts', []), $mk('text', ['html' => $evil], 6), $mk('gpx', ['media' => $track['id'], 'title' => 'Runde', 'download' => true]), $mk('hero', ['title' => 'verboten']), $mk('unbekannt', []), $mk('gallery', ['images' => [['media' => $pic['id'], 'caption' => 'Bild']]]), $mk('button', ['text' => 'Los', 'url' => 'javascript:alert(1)'])], 'action' => 'save'];
    if ($video) {
        $tour['blocks'][] = $mk('video', ['media' => $video['id'], 'caption' => '']);
    }
    $r = $mia->api('save', $tour);
    ok($mia->status === 200 && $r['status'] === 'draft', 'Tour als Entwurf gespeichert');
    ok($guest->req($r['url'])->status === 404, 'Entwurf nicht öffentlich');
    $tour['id'] = $r['id'];
    $tour['version'] = $r['version'];
    $r2 = $mia->api('save', ['action' => 'publish'] + $tour);
    ok($r2['status'] === 'published', 'Tour veröffentlicht');
    $guest->req($r2['url']);
    ok($guest->status === 200 && str_contains($guest->body, 'Übern Grat &amp; zurück') && str_contains($guest->body, '<strong>Berg</strong>') && str_contains($guest->body, 'S2') && str_contains($guest->body, 'class="profile"'), 'Tour ist vollständig zu sehen');
    ok(!preg_match('~onclick|onerror|alert\(1\)|javascript:|verboten~', $guest->body), 'Schadcode und unerlaubte Bausteine sind entfernt');
    ok(str_contains($guest->body, 'https://example.org/?a=1&amp;b=2'), 'Guter Link bleibt');
    ok($guest->req($pic['url'])->status === 200, 'Bild ist mit der Tour öffentlich');
    $guest->req("/gpx/{$track['id']}.gpx");
    ok($guest->status === 200 && simplexml_load_string($guest->body) !== false && !str_contains($guest->body, '2026-07') && !str_contains($guest->body, '150'), 'GPX-Download gültig, ohne Zeit und Puls');
    ok(str_contains($guest->req('/touren?aktivitaet=mtb&anspruch=2&jahreszeit=sommer&q=grat')->body, 'Übern Grat'), 'Filter findet die Tour');
    ok(!str_contains($guest->req('/touren?hund=1')->body, 'Übern Grat'), 'Filter Hund schließt sie aus');
    $mia->api('save', $tour);
    ok($mia->status === 409, 'Veraltete Fassung überschreibt nichts');
    $r3 = $mia->api('save', ['version' => $r2['version'], 'blocks' => []] + $tour);
    $st = $mia->open('/konto/bearbeiten/' . $r['id']);
    ok(count($st['revisions']) >= 1, 'Frühere Fassung aufgehoben');
    $rev = $mia->api('revision', ['type' => 'post', 'id' => $r['id'], 'revision' => $st['revisions'][0]['id']]);
    ok(count($rev['blocks'] ?? []) >= 5, 'Frühere Fassung ladbar');
    $r3 = $mia->api('save', ['version' => $r3['version'], 'blocks' => $rev['blocks']] + $tour);
    ok($r3['url'] === $r2['url'], 'Adresse bleibt nach der Veröffentlichung gleich');
    $bad = $mia->token;
    $mia->token = 'x';
    $mia->api('save', $tour);
    ok($mia->status === 403, 'Ohne gültigen Schutzschlüssel kein Speichern');
    $mia->token = $bad;

    /* Gastvorschlag */
    $st = $guest->open('/vorschlagen');
    ok(($st['guest'] ?? false) === true, 'Gast öffnet den Baukasten');
    preg_match('/name="t" value="([^"]+)"/', $st['trap'], $t);
    $gp = $guest->upload('image', "$tmp/a.jpg");
    $g = ['type' => 'post', 'id' => 0, 'meta' => ['title' => 'Gasttour', 'activity' => 'wandern', 'guest_name' => 'Wanderfuchs'], 'blocks' => [$mk('image', ['media' => $gp['id']]), $mk('image', ['media' => $pic['id']])], 'action' => 'publish', 'consent' => true, 't' => $t[1]];
    $guest->api('save', $g);
    ok($guest->status === 400, 'Zu schnelles Absenden wird gebremst');
    sleep(3);
    $r = $guest->api('save', ['consent' => false] + $g);
    ok($guest->status === 422, 'Ohne Zustimmung kein Vorschlag');
    $r = $guest->api('save', $g);
    ok(isset($r['redirect']), 'Vorschlag angenommen ' . ($r['error'] ?? ''));
    ok(!str_contains($guest->req('/touren')->body, 'Gasttour') && $guest->req('/tour/gasttour')->status === 404, 'Vorschlag ist nicht öffentlich');
    ok((new Client($base))->req($gp['url'])->status === 404, 'Bild des Vorschlags ist nicht öffentlich');
    $guest->api('save', ['id' => 2] + $g);
    ok($guest->status === 401, 'Gast kann nichts Bestehendes ändern');
    ok(str_contains($admin->req('/admin/inhalte?status=pending')->body, 'Gasttour'), 'Admin sieht den Vorschlag');
    preg_match('~konto/bearbeiten/(\d+)~', $admin->body, $m);
    $st = $admin->open('/konto/bearbeiten/' . $m[1]);
    ok(count($st['blocks']) === 2 && $st['blocks'][0]['data']['media'] !== '' && $st['blocks'][1]['data']['media'] === '', 'Fremdes Bild lässt sich nicht einbauen');
    $st['meta']['title'] = 'Gasttour, überarbeitet';
    $admin->api('save', ['type' => 'post', 'id' => $st['id'], 'version' => $st['version'], 'meta' => $st['meta'], 'blocks' => $st['blocks'], 'action' => 'publish']);
    ok($admin->status === 200 && str_contains($guest->req('/touren')->body, 'Gasttour, überarbeitet') && str_contains($guest->body, 'Wanderfuchs (Gast)'), 'Admin überarbeitet und gibt frei');

    /* Nachrichten */
    $mia->form('/konto/einstellungen', ['do' => 'mail', 'email' => 'mia@example.org', 'notify' => 1]);
    $send = function (Client $c, string $mail, string $slug = 'mia-muster') {
        $c->req("/profil/$slug/schreiben");
        preg_match('/name="t" value="([^"]+)"/', $c->body, $t);
        $csrf = $c->csrf();
        sleep(3);
        return $c->req("/profil/$slug/schreiben", http_build_query(['csrf' => $csrf, 't' => $t[1] ?? '', 'email' => $mail, 'body' => 'Hallo Mia, Lust auf eine Tour?', 'consent' => 1]));
    };
    ok(str_contains($send($guest, 'gast@example.org')->body, 'angekommen'), 'Gast schreibt Mitglied');
    ok($send(new Client($base), 'GAST@example.org')->status === 409, 'Zweite Gastnachricht an dieselbe Person abgelehnt');
    ok(str_contains($mia->req('/konto/nachrichten')->body, 'gast@example.org'), 'Mitglied sieht die Nachricht');
    preg_match('~/konto/nachrichten/(\d+)~', $mia->body, $m);
    ok($admin->req($m[0])->status === 404, 'Admin kann fremde Nachrichten nicht öffnen');
    ok(!str_contains($guest->req('/profil/mia-muster')->body, 'mia@example.org'), 'E-Mail-Adresse des Mitglieds bleibt privat');
    usleep(200000);
    $sent = (string) @file_get_contents($mails);
    ok(str_contains($sent, 'mia@example.org') && !str_contains($sent, 'Lust auf eine Tour'), 'Benachrichtigung verschickt, ohne Inhalt');
    ok($guest->req('/profil/jule-test/schreiben')->status === 403, 'Ohne Kontakt-Knopf keine Nachricht');
    $admin->form('/profil/mia-muster/schreiben', ['body' => 'Hallo von Mitglied zu Mitglied']);
    preg_match('~name="do" value="block"~', $admin->body, $m);
    ok((bool) $m, 'Unterhaltung unter Mitgliedern');
    $mia->req('/konto/nachrichten');
    preg_match_all('~/konto/nachrichten/(\d+)~', $mia->body, $m);
    $conv = '/konto/nachrichten/' . max($m[1]);
    ok(str_contains($mia->form($conv, ['do' => 'send', 'body' => 'Antwort von Mia'])->body, 'Antwort von Mia') && str_contains($admin->req($conv)->body, 'Antwort von Mia'), 'Antwort kommt an');
    $mia->form($conv, ['do' => 'block']);
    ok($admin->form('/profil/mia-muster/schreiben', ['body' => 'Noch eine Nachricht bitte'])->status === 403, 'Gesperrte Person kann nicht schreiben');

    /* Papierkorb, Sperren, Löschen, Sicherung */
    $id = $tour['id'];
    $mia->form('/konto', ['do' => 'trash'], "/konto/inhalt/$id");
    ok($guest->req($r2['url'])->status === 404, 'Papierkorb blendet aus');
    $mia->form('/konto', ['do' => 'restore'], "/konto/inhalt/$id");
    $st = $mia->open("/konto/bearbeiten/$id");
    ok($st['status'] === 'draft' && count($st['blocks']) >= 5, 'Aus dem Papierkorb zurückgeholt');
    $mia->api('save', ['version' => $st['version'], 'action' => 'publish'] + $tour);
    $admin->form('/admin/zugaenge', ['do' => 'block', 'id' => 2]);
    ok($guest->req($r2['url'])->status === 404 && $guest->req('/profil/mia-muster')->status === 404 && str_contains($mia->req('/konto')->body, 'Benutzername'), 'Sperren wirkt sofort');
    ok($guest->req($pic['url'])->status === 404, 'Bilder gesperrter Mitglieder sind weg');
    $admin->form('/admin/zugaenge', ['do' => 'unblock', 'id' => 2]);
    ok($guest->req($r2['url'])->status === 200, 'Freischalten bringt alles zurück');
    $admin->form('/admin/sicherung', []);
    file_put_contents("$tmp/s.zip", $admin->body);
    $zip = new ZipArchive();
    ok($zip->open("$tmp/s.zip") === true && $zip->locateName('data/coconut.sqlite') !== false && $zip->count() > 4, 'Sicherung enthält Datenbank und Dateien');
    $zip->extractTo("$tmp/restore");
    $pdo = new PDO("sqlite:$tmp/restore/data/coconut.sqlite");
    ok($pdo->query('PRAGMA integrity_check')->fetchColumn() === 'ok' && (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn() === 3, 'Gesicherte Datenbank ist heil');
    ok(!glob("$tmp/data/sicherung-*"), 'Keine Sicherungsreste auf dem Server');
    $mia = new Client($base);
    ok(str_contains($mia->form('/login', ['username' => 'mia', 'password' => 'falschfalsch'])->body, 'stimmt nicht'), 'Falsches Passwort');
    $mia->form('/login', ['username' => 'mia', 'password' => 'langgenug12', 'weiter' => '//example.org']);
    ok(str_contains($mia->body, 'Mein Bereich'), 'Anmelden klappt, fremdes Ziel ignoriert');
    $mia->form('/konto/einstellungen', ['do' => 'delete', 'password' => 'langgenug12']);
    ok($guest->req($r2['url'])->status === 404 && $admin->req($pic['url'])->status === 404 && !glob("$tmp/data/media/{$pic['id']}*"), 'Zugang gelöscht, Inhalte und Dateien sind weg');
    for ($i = 0; $i < 11; $i++) {
        $guest->form('/login', ['username' => 'chef', 'password' => "falsch$i-falsch"]);
    }
    ok(str_contains($guest->body, 'Zu viele Fehlversuche'), 'Passwortraten wird gebremst');
    ok($guest->req('/gibtsnicht')->status === 404 && $guest->req('/../data/coconut.sqlite')->status === 404, 'Unbekannte Adressen');
    ok(str_contains($guest->head['content-security-policy'] ?? '', "script-src 'self'"), 'Schutz-Kopfzeilen gesetzt');
    $log = (string) @file_get_contents("$tmp/php.log");
    ok($log === '', "PHP-Fehlerprotokoll leer:\n" . substr($log, 0, 1500));
} finally {
    proc_terminate($srv);
    if (!$fails) {
        shell_exec('rm -rf ' . escapeshellarg($tmp));
    } else {
        echo "Daten zum Nachsehen: $tmp\n";
    }
}
echo $fails ? "\n$fails von $count Prüfungen fehlgeschlagen\n" : "Alle $count Prüfungen bestanden\n";
exit($fails ? 1 : 0);
