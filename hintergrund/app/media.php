<?php
declare(strict_types=1);

/* Hochladen, Prüfen und Ausliefern von Bildern, Kurzvideos und GPX-Dateien. */

const VIDEO_MAX_SECONDS = 15;
const VIDEO_MAX_BYTES = 80_000_000;
const IMAGE_MAX_BYTES = 25_000_000;

function ini_bytes(string $k): int
{
    $v = trim((string) ini_get($k));
    return (int) $v * match (strtolower(substr($v, -1))) { 'g' => 1 << 30, 'm' => 1 << 20, 'k' => 1 << 10, default => 1 };
}

/** Größte Datei, die dieser Server tatsächlich annimmt. */
function upload_limit(): int
{
    return min(array_filter([ini_bytes('upload_max_filesize'), max(0, ini_bytes('post_max_size') - 100_000), VIDEO_MAX_BYTES]));
}

function api_upload(): void
{
    check_csrf();
    $u = user();
    if (!$u) {
        need_guest_tours();
        limit('gastupload', 40, 86400);
    } else {
        limit('upload', 400, 3600);
    }
    $f = $_FILES['file'] ?? null;
    if (!is_array($f) || !is_string($f['tmp_name'] ?? null) || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        $big = in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || !$_FILES;
        throw new Halt(400, $big ? 'Die Datei ist zu groß. Dieser Server nimmt höchstens ' . floor(upload_limit() / 1048576) . ' MB an.' : 'Die Datei kam nicht vollständig an. Bitte versuche es noch einmal.');
    }
    $id = bin2hex(random_bytes(12));
    $tmp = $f['tmp_name'];
    $m = match ($_POST['kind'] ?? '') {
        'image' => store_image($tmp, $id),
        'video' => store_video($tmp, $id),
        'gpx' => store_gpx($tmp, $id),
        default => throw new Halt(400, 'Unbekannte Dateiart.'),
    };
    insert('media', ['id' => $id, 'type' => $m['type'], 'ext' => $m['ext'], 'w' => $m['w'] ?? null, 'h' => $m['h'] ?? null, 'seconds' => $m['seconds'] ?? null,
        'meta' => enc($m['meta'] ?? (object) []), 'owner_id' => $u['id'] ?? null, 'sid' => $u ? '' : sid_hash(), 'created' => now()]);
    json_out(media_info($id));
}

function media_info(string $id): array
{
    $m = media($id);
    return ['id' => $id, 'type' => $m['type'], 'url' => $m['type'] === 'gpx' ? '' : media_url($id), 'thumb' => $m['type'] === 'image' ? media_url($id, true) : '', 'seconds' => $m['seconds'], 'stats' => $m['meta']['stats'] ?? null];
}

function store_image(string $tmp, string $id): array
{
    $info = @getimagesize($tmp);
    $load = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp', IMAGETYPE_GIF => 'imagecreatefromgif'][$info[2] ?? 0] ?? null;
    if (!$load) {
        throw new Halt(400, 'Dieses Bildformat wird nicht unterstützt. Nimm JPG, PNG oder WebP.');
    }
    if (filesize($tmp) > IMAGE_MAX_BYTES || $info[0] * $info[1] > 40_000_000) {
        throw new Halt(400, 'Das Bild ist zu groß (höchstens 40 Megapixel und 25 MB).');
    }
    $img = @$load($tmp);
    if (!$img) {
        throw new Halt(400, 'Das Bild ist beschädigt und lässt sich nicht lesen.');
    }
    $o = $info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (int) (@exif_read_data($tmp)['Orientation'] ?? 1) : 1;
    $scaled = scale_image($img, 2200);
    $deg = [3 => 180, 4 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90][$o] ?? 0;
    if ($deg) {
        $scaled = imagerotate($scaled, $deg, 0);
    }
    if (in_array($o, [2, 4, 5, 7], true)) {
        imageflip($scaled, IMG_FLIP_HORIZONTAL);
    }
    imagesavealpha($scaled, true);
    // Neu speichern entfernt alle Zusatzdaten, auch den GPS-Standort der Aufnahme.
    $ok = imagewebp($scaled, DATA . "/media/$id.webp", 82) && imagewebp(scale_image($scaled, 760), DATA . "/media/$id-s.webp", 78);
    if (!$ok) {
        throw new RuntimeException('Bild konnte nicht gespeichert werden.');
    }
    return ['type' => 'image', 'ext' => 'webp', 'w' => imagesx($scaled), 'h' => imagesy($scaled)];
}

function scale_image(GdImage $src, int $max): GdImage
{
    [$w, $h] = [imagesx($src), imagesy($src)];
    $f = min(1, $max / max($w, $h));
    [$nw, $nh] = [max(1, (int) round($w * $f)), max(1, (int) round($h * $f))];
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    return $dst;
}

/* ---------- Kurzvideos ---------- */

function store_video(string $tmp, string $id): array
{
    if (filesize($tmp) > VIDEO_MAX_BYTES) {
        throw new Halt(400, 'Das Video ist zu groß (höchstens 80 MB).');
    }
    $v = mp4_inspect($tmp);
    if ($v['seconds'] > VIDEO_MAX_SECONDS + 0.5) {
        throw new Halt(400, 'Das Video dauert ' . num($v['seconds']) . ' Sekunden. Erlaubt sind höchstens ' . VIDEO_MAX_SECONDS . '. Kürze es zuerst, zum Beispiel in der Fotos-App.');
    }
    $target = DATA . "/media/$id.mp4";
    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('Video konnte nicht gespeichert werden.');
    }
    mp4_strip_metadata($target, $v['private']);
    return ['type' => 'video', 'ext' => 'mp4', 'seconds' => round($v['seconds'], 1)];
}

/**
 * Liest MP4/MOV direkt (kein ffmpeg nötig): Dauer aus Film und allen Spuren,
 * dazu die Stellen mit Zusatzdaten wie dem Aufnahmeort.
 */
function mp4_inspect(string $file): array
{
    $bad = fn(string $t = 'Dieses Videoformat wird nicht unterstützt. Nimm MP4 oder MOV, zum Beispiel direkt vom Handy.') => throw new Halt(400, $t);
    $fh = fopen($file, 'rb');
    $size = filesize($file);
    $seconds = 0.0;
    $private = [];
    $seen = ['ftyp' => false, 'moov' => false, 'video' => false];
    $u32 = fn(string $s, int $o) => unpack('N', substr($s, $o, 4))[1];
    $walk = function (int $pos, int $end, int $depth) use (&$walk, &$seconds, &$private, &$seen, $fh, $bad, $u32) {
        for ($count = 0; $pos + 8 <= $end; ) {
            if (++$count > 2000 || $depth > 6) {
                $bad();
            }
            fseek($fh, $pos);
            $head = (string) fread($fh, 16);
            $len = $u32($head, 0);
            $type = substr($head, 4, 4);
            $h = 8;
            if ($len === 1 && strlen($head) === 16) {
                $len = $u32($head, 8) * 4294967296 + $u32($head, 12);
                $h = 16;
            } elseif ($len === 0) {
                $len = $end - $pos;
            }
            if ($len < $h || $pos + $len > $end) {
                $bad('Das Video ist unvollständig oder beschädigt.');
            }
            if ($depth === 0 && isset($seen[$type])) {
                $seen[$type] = true;
            }
            if ($type === 'moof' || $type === 'mvex') {
                $bad('Dieses Video ist in Teilstücken gespeichert, deshalb lässt sich die Länge nicht prüfen. Exportiere es bitte als normales MP4.');
            }
            if (in_array($type, ['udta', 'meta', 'uuid'], true)) {
                $private[] = [$pos, $h, $len];
            } elseif (in_array($type, ['moov', 'trak', 'mdia'], true)) {
                $walk($pos + $h, $pos + $len, $depth + 1);
            } elseif ($type === 'mvhd' || $type === 'mdhd') {
                fseek($fh, $pos + $h);
                $b = str_pad((string) fread($fh, 36), 36, "\0");
                [$scale, $dur] = ord($b[0]) === 1 ? [$u32($b, 20), $u32($b, 24) * 4294967296 + $u32($b, 28)] : [$u32($b, 12), $u32($b, 16)];
                $seconds = max($seconds, $scale ? $dur / $scale : 0);
            } elseif ($type === 'hdlr') {
                fseek($fh, $pos + $h + 8);
                $seen['video'] = $seen['video'] || fread($fh, 4) === 'vide';
            }
            $pos += $len;
        }
    };
    $walk(0, $size, 0);
    fclose($fh);
    if (!$seen['moov'] || !$seen['video'] || $seconds <= 0) {
        $bad();
    }
    return ['seconds' => $seconds, 'private' => $private];
}

/** Überschreibt Zusatzdaten (GPS, Gerät) mit Leerraum gleicher Größe; das Video bleibt unverändert. */
function mp4_strip_metadata(string $file, array $boxes): void
{
    $fh = fopen($file, 'r+b');
    foreach ($boxes as [$pos, $h, $len]) {
        fseek($fh, $pos + 4);
        fwrite($fh, 'free');
        fseek($fh, $pos + $h);
        for ($left = $len - $h; $left > 0; $left -= 65536) {
            fwrite($fh, str_repeat("\0", min($left, 65536)));
        }
    }
    fclose($fh);
}

function store_gpx(string $tmp, string $id): array
{
    $g = gpx_parse($tmp);
    file_put_contents(DATA . "/media/$id.json", enc($g), LOCK_EX);
    return ['type' => 'gpx', 'ext' => 'json', 'meta' => ['stats' => $g['stats']]];
}

/* ---------- Zugriff ---------- */

function media(string $id): ?array
{
    static $cache = [];
    if (!array_key_exists($id, $cache)) {
        $m = preg_match('/^[a-f0-9]{24}$/', $id) ? row('SELECT * FROM media WHERE id = ?', [$id]) : null;
        if ($m) {
            $m['meta'] = json_decode($m['meta'], true);
        }
        if (!$m) {
            return null;
        }
        $cache[$id] = $m;
    }
    return $cache[$id];
}

function media_url(string $id, bool $small = false): string
{
    $m = media($id);
    return $m ? url("media/$id" . ($small && $m['type'] === 'image' ? '-s' : '') . '.' . $m['ext']) : '';
}

function img_tag(string $id, string $alt = '', bool $small = false, string $sizes = '100vw', bool $lazy = true): string
{
    $m = media($id);
    if (!$m || $m['type'] !== 'image') {
        return '';
    }
    $sw = (int) round($m['w'] * min(1, 760 / max($m['w'], $m['h'])));
    return '<img src="' . e(media_url($id, $small)) . '" srcset="' . e(media_url($id, true)) . " {$sw}w, " . e(media_url($id)) . " {$m['w']}w\" sizes=\"" . e($sizes)
        . "\" width=\"{$m['w']}\" height=\"{$m['h']}\" alt=\"" . e($alt) . '"' . ($lazy ? ' loading="lazy"' : ' fetchpriority="high"') . ' decoding="async">';
}

/** Darf eine Datei in einen Inhalt übernommen werden? Fremde Uploads lassen sich nicht einbauen. */
function media_usable(string $id, string $type, string $refType, int $refId): bool
{
    $m = media($id);
    if (!$m || $m['type'] !== $type) {
        return false;
    }
    $u = user();
    return is_admin() || ($u && (int) $m['owner_id'] === (int) $u['id']) || (!$u && $m['sid'] !== '' && $m['sid'] === sid_hash())
        || val('SELECT 1 FROM media_refs WHERE media = ? AND type = ? AND ref = ?', [$id, $refType, $refId]);
}

/** Dateien sind nur öffentlich, wenn ein veröffentlichter Inhalt sie benutzt. */
function media_allowed(array $m): bool
{
    $u = user();
    if (is_admin() || ($u && (int) $m['owner_id'] === (int) $u['id']) || ($m['sid'] !== '' && $m['sid'] === sid_hash())) {
        return true;
    }
    foreach (rows('SELECT type, ref FROM media_refs WHERE media = ?', [$m['id']]) as $r) {
        $ok = match ($r['type']) {
            'post' => val("SELECT 1 FROM posts p LEFT JOIN users u ON u.id = p.author_id WHERE p.id = ? AND (p.author_id = ? OR (p.status = 'published' AND (p.author_id IS NULL OR u.status = 'active')))", [$r['ref'], $u['id'] ?? 0]),
            'page' => val("SELECT 1 FROM pages WHERE id = ? AND status = 'published'", [$r['ref']]),
            'user' => val("SELECT 1 FROM users WHERE id = ? AND status = 'active'", [$r['ref']]),
            'site' => true,
            default => false,
        };
        if ($ok) {
            return true;
        }
    }
    return false;
}

function set_media_refs(string $type, int $ref, array $ids): void
{
    q('DELETE FROM media_refs WHERE type = ? AND ref = ?', [$type, $ref]);
    foreach (array_unique(array_filter($ids)) as $id) {
        if (media($id)) {
            q('INSERT INTO media_refs (media, type, ref) VALUES (?, ?, ?)', [$id, $type, $ref]);
        }
    }
}

function route_media(string $id, string $small, string $ext): void
{
    $m = row('SELECT * FROM media WHERE id = ?', [$id]);
    $file = DATA . "/media/$id$small.$ext";
    if (!$m || $m['type'] === 'gpx' || $m['ext'] !== $ext || !is_file($file) || !media_allowed($m)) {
        http_response_code(404);
        header('Content-Type: text/plain');
        return;
    }
    $size = filesize($file);
    $etag = "\"$id$small\"";
    header('Content-Type: ' . ($ext === 'mp4' ? 'video/mp4' : 'image/webp'));
    header('Cache-Control: private, max-age=86400');
    header("ETag: $etag");
    header('Accept-Ranges: bytes');
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        return;
    }
    [$from, $to] = [0, $size - 1];
    // Safari spielt Videos nur ab, wenn der Server Teilabrufe beherrscht.
    if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $r) && ($r[1] !== '' || $r[2] !== '')) {
        if ($r[1] === '') {
            $from = max(0, $size - (int) $r[2]);
        } else {
            $from = (int) $r[1];
            $to = $r[2] === '' ? $to : min($to, (int) $r[2]);
        }
        if ($from > $to) {
            http_response_code(416);
            header("Content-Range: bytes */$size");
            return;
        }
        http_response_code(206);
        header("Content-Range: bytes $from-$to/$size");
    }
    header('Content-Length: ' . ($to - $from + 1));
    if (method() === 'HEAD') {
        return;
    }
    while (ob_get_level()) {
        ob_end_clean();
    }
    $fh = fopen($file, 'rb');
    fseek($fh, $from);
    for ($left = $to - $from + 1; $left > 0 && !feof($fh) && !connection_aborted(); $left -= strlen($chunk)) {
        $chunk = (string) fread($fh, min(262144, $left));
        if ($chunk === '') {
            break;
        }
        echo $chunk;
        flush();
    }
    fclose($fh);
}

/** Löscht Uploads, die nirgends eingebaut sind: von Gästen nach 2, von Mitgliedern nach 60 Tagen. */
function media_cleanup(): void
{
    $old = rows('SELECT id FROM media m WHERE NOT EXISTS (SELECT 1 FROM media_refs r WHERE r.media = m.id) AND created < CASE WHEN owner_id IS NULL THEN ? ELSE ? END LIMIT 50', [now() - 2 * 86400, now() - 60 * 86400]);
    foreach ($old as $m) {
        // Frühere Fassungen dürfen ihre Bilder behalten.
        if (!val('SELECT 1 FROM revisions WHERE instr(blocks, ?) > 0', [$m['id']])) {
            delete_media($m['id']);
        }
    }
}

function delete_media(string $id): void
{
    q('DELETE FROM media WHERE id = ?', [$id]);
    foreach (glob(DATA . "/media/$id*") ?: [] as $f) {
        @unlink($f);
    }
}
