<?php
declare(strict_types=1);

/* GPX einlesen, Kennzahlen berechnen, Höhenprofil und Streckenform zeichnen. */

const GPX_MAX_BYTES = 25_000_000;

/**
 * Liest Spuren (trk), Routen (rte) und Wegpunkte (wpt).
 * Zeitstempel, Puls und andere persönliche Angaben werden bewusst verworfen.
 */
function gpx_parse(string $file): array
{
    if (filesize($file) > GPX_MAX_BYTES) {
        throw new Halt(400, 'Die GPX-Datei ist zu groß (höchstens 25 MB).');
    }
    $prev = libxml_use_internal_errors(true);
    $x = new XMLReader();
    $segs = [];
    $cur = [];
    $wpts = [];
    $pt = null;
    $n = 0;
    $isGpx = false;
    if (!$x->open($file, null, LIBXML_NONET | LIBXML_COMPACT)) {
        throw new Halt(400, 'Die GPX-Datei lässt sich nicht öffnen.');
    }
    while (@$x->read()) {
        $name = $x->localName;
        if ($x->nodeType === XMLReader::DOC_TYPE) {
            throw new Halt(400, 'Diese GPX-Datei enthält nicht erlaubte Zusätze.');
        }
        if ($x->nodeType === XMLReader::ELEMENT) {
            $isGpx = $isGpx || $name === 'gpx';
            if (in_array($name, ['trkpt', 'rtept', 'wpt'], true)) {
                if (++$n > 300_000) {
                    throw new Halt(400, 'Die GPX-Datei enthält zu viele Punkte.');
                }
                $lat = $x->getAttribute('lat');
                $lon = $x->getAttribute('lon');
                $ok = is_numeric($lat) && is_numeric($lon) && abs((float) $lat) <= 90 && abs((float) $lon) <= 180;
                $pt = ['ok' => $ok, 'lat' => (float) $lat, 'lon' => (float) $lon, 'ele' => null, 'name' => ''];
                if ($x->isEmptyElement) {
                    if ($ok && $name !== 'wpt') {
                        $cur[] = [$pt['lat'], $pt['lon'], null];
                    }
                    $pt = null;
                }
            } elseif ($pt !== null && $name === 'ele') {
                $v = trim($x->readString());
                $pt['ele'] = is_numeric($v) && $v > -500 && $v < 9000 ? (float) $v : null;
            } elseif ($pt !== null && $name === 'name') {
                $pt['name'] = clean($x->readString(), 60);
            }
        } elseif ($x->nodeType === XMLReader::END_ELEMENT) {
            if ($pt !== null && in_array($name, ['trkpt', 'rtept', 'wpt'], true)) {
                if ($pt['ok'] && $name === 'wpt') {
                    if (count($wpts) < 60) {
                        $wpts[] = [round($pt['lat'], 6), round($pt['lon'], 6), $pt['name']];
                    }
                } elseif ($pt['ok']) {
                    $cur[] = [$pt['lat'], $pt['lon'], $pt['ele']];
                }
                $pt = null;
            } elseif (in_array($name, ['trkseg', 'rte'], true)) {
                if (count($cur) > 1) {
                    $segs[] = $cur;
                }
                $cur = [];
            }
        }
    }
    $broken = (bool) libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $x->close();
    if (!$isGpx || $broken) {
        throw new Halt(400, 'Das ist keine gültige GPX-Datei. Exportiere die Tour noch einmal, zum Beispiel aus Komoot, Garmin oder Strava.');
    }
    if (!$segs) {
        throw new Halt(400, 'In dieser GPX-Datei steckt keine Strecke.');
    }
    $stats = gpx_stats($segs);
    // Für die Anzeige ausdünnen: Abweichung höchstens wenige Meter, Form bleibt erhalten.
    $tol = 3.0;
    do {
        $thin = array_map(fn($s) => gpx_simplify($s, $tol), $segs);
        $tol *= 1.8;
    } while (array_sum(array_map('count', $thin)) > 3000 && $tol < 2000);
    $thin = array_map(fn($s) => array_map(fn($p) => [round($p[0], 6), round($p[1], 6), $p[2] === null ? null : round($p[2], 1)], $s), $thin);
    return ['stats' => $stats, 'segs' => $thin, 'wpts' => $wpts];
}

function gpx_dist(array $a, array $b): float
{
    $dLat = deg2rad($b[0] - $a[0]);
    $dLon = deg2rad($b[1] - $a[1]);
    $h = sin($dLat / 2) ** 2 + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLon / 2) ** 2;
    return 12742000 * asin(min(1.0, sqrt($h)));
}

function gpx_stats(array $segs): array
{
    $dist = $up = $down = 0.0;
    $eles = [];
    foreach ($segs as $s) {
        $e = array_values(array_filter(array_column($s, 2), fn($v) => $v !== null));
        array_push($eles, ...$e);
        for ($i = 1, $c = count($s); $i < $c; $i++) {
            $dist += gpx_dist($s[$i - 1], $s[$i]);
        }
        // Höhenmeter: leicht glätten und erst ab 3 m Unterschied zählen, sonst summiert sich Messrauschen.
        $c = count($e);
        if ($c < 2) {
            continue;
        }
        $anchor = null;
        for ($i = 0; $i < $c; $i++) {
            $r = min(2, $i, $c - 1 - $i);
            $v = array_sum(array_slice($e, $i - $r, 2 * $r + 1)) / (2 * $r + 1);
            $anchor ??= $v;
            if (abs($v - $anchor) >= 3 || $i === $c - 1) {
                $v > $anchor ? $up += $v - $anchor : $down += $anchor - $v;
                $anchor = $v;
            }
        }
    }
    return [
        'km' => round($dist / 1000, 1), 'up' => $eles ? (int) round($up) : null, 'down' => $eles ? (int) round($down) : null,
        'high' => $eles ? (int) round(max($eles)) : null, 'low' => $eles ? (int) round(min($eles)) : null,
    ];
}

/** Douglas-Peucker mit Lage und Höhe, ohne Rekursion. */
function gpx_simplify(array $p, float $tol): array
{
    $n = count($p);
    if ($n < 3) {
        return $p;
    }
    $k = cos(deg2rad($p[0][0])) * 111320;
    $xy = array_map(fn($q) => [$q[1] * $k, $q[0] * 110574, $q[2] ?? 0.0], $p);
    $keep = [0 => true, $n - 1 => true];
    $stack = [[0, $n - 1]];
    while ($stack) {
        [$a, $b] = array_pop($stack);
        [$ax, $ay, $az] = $xy[$a];
        [$dx, $dy, $dz] = [$xy[$b][0] - $ax, $xy[$b][1] - $ay, $xy[$b][2] - $az];
        $len = $dx * $dx + $dy * $dy + $dz * $dz;
        $max = -1.0;
        $at = 0;
        for ($i = $a + 1; $i < $b; $i++) {
            [$px, $py, $pz] = [$xy[$i][0] - $ax, $xy[$i][1] - $ay, $xy[$i][2] - $az];
            $t = $len > 0 ? max(0.0, min(1.0, ($px * $dx + $py * $dy + $pz * $dz) / $len)) : 0.0;
            $d = ($px - $t * $dx) ** 2 + ($py - $t * $dy) ** 2 + ($pz - $t * $dz) ** 2;
            if ($d > $max) {
                [$max, $at] = [$d, $i];
            }
        }
        if ($max > $tol * $tol) {
            $keep[$at] = true;
            $stack[] = [$a, $at];
            $stack[] = [$at, $b];
        }
    }
    ksort($keep);
    return array_values(array_intersect_key($p, $keep));
}

function gpx_load(string $id): ?array
{
    $f = DATA . '/media/' . $id . '.json';
    return preg_match('/^[a-f0-9]{24}$/', $id) && is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
}

/** Streckenform ohne Karte: funktioniert ohne fremde Dienste. */
function gpx_shape_svg(array $g): string
{
    $all = array_merge(...$g['segs']);
    $lat = array_column($all, 0);
    $lon = array_column($all, 1);
    $k = cos(deg2rad((min($lat) + max($lat)) / 2));
    $w = max((max($lon) - min($lon)) * $k, 1e-6);
    $h = max(max($lat) - min($lat), 1e-6);
    $f = min(560 / $w, 300 / $h);
    $ox = (640 - $w * $f) / 2;
    $oy = (380 - $h * $f) / 2;
    [$lonMin, $latMax] = [min($lon), max($lat)];
    $at = fn($p) => [round($ox + ($p[1] - $lonMin) * $k * $f, 1), round($oy + ($latMax - $p[0]) * $f, 1)];
    $d = '';
    foreach ($g['segs'] as $s) {
        foreach ($s as $i => $p) {
            [$x, $y] = $at($p);
            $d .= ($i ? 'L' : 'M') . $x . ' ' . $y;
        }
    }
    $a = $at($all[0]);
    $z = $at(end($all));
    return '<svg class="shape" viewBox="0 0 640 380" role="img" aria-label="Verlauf der Strecke, Norden ist oben"><path class="halo" d="' . $d . '"/><path class="trk" d="' . $d . '"/>'
        . "<circle class=\"end\" cx=\"$z[0]\" cy=\"$z[1]\" r=\"7\"/><circle class=\"start\" cx=\"$a[0]\" cy=\"$a[1]\" r=\"7\"/><circle class=\"pos\" r=\"8\" cx=\"-20\" cy=\"-20\"/></svg>";
}

function gpx_profile_svg(array $g): string
{
    $pts = [];
    $x = 0.0;
    foreach ($g['segs'] as $s) {
        foreach ($s as $i => $p) {
            $x += $i ? gpx_dist($s[$i - 1], $p) : 0;
            if ($p[2] !== null) {
                $pts[] = [$x, $p[2]];
            }
        }
    }
    if (count($pts) < 2 || $x < 1) {
        return '';
    }
    $ys = array_column($pts, 1);
    [$lo, $hi] = [min($ys), max($ys)];
    $range = $hi - $lo;
    $step = 1000;
    foreach ([10, 20, 50, 100, 200, 250, 500, 1000] as $s) {
        if ($range / $s <= 4) {
            $step = $s;
            break;
        }
    }
    $y0 = floor($lo / $step) * $step;
    $y1 = max(ceil($hi / $step) * $step, $y0 + $step);
    $px = fn($m) => round(52 + $m / $x * 736, 1);
    $py = fn($m) => round(200 - ($m - $y0) / ($y1 - $y0) * 180, 1);
    $grid = '';
    for ($v = $y0; $v <= $y1; $v += $step) {
        $grid .= '<path class="grid" d="M52 ' . $py($v) . 'H788"/><text x="44" y="' . ($py($v) + 4) . '" text-anchor="end">' . num($v) . '</text>';
    }
    $kmStep = 100;
    foreach ([.5, 1, 2, 5, 10, 20, 50, 100] as $s) {
        if ($x / 1000 / $s <= 8) {
            $kmStep = $s;
            break;
        }
    }
    for ($v = 0; $v <= $x / 1000; $v += $kmStep) {
        $grid .= '<text x="' . $px($v * 1000) . '" y="220" text-anchor="' . ($v ? 'middle' : 'start') . '">' . km($v) . ($v ? '' : ' km') . '</text>';
    }
    $d = '';
    foreach ($pts as $p) {
        $d .= ($d ? 'L' : 'M') . $px($p[0]) . ' ' . $py($p[1]);
    }
    return '<svg class="profile" viewBox="0 0 800 228" role="img" aria-label="Höhenprofil: von ' . num($lo) . ' bis ' . num($hi) . ' Meter über ' . num($x / 1000, 1) . ' Kilometer">'
        . $grid . '<path class="area" d="' . $d . 'V200H' . $px($pts[0][0]) . 'z"/><path class="trk" d="' . $d . '"/><path class="cur" d="M-9 14V200"/><circle class="pos" r="6" cx="-20" cy="-20"/></svg>';
}

function route_gpx_download(string $id): void
{
    $m = row("SELECT * FROM media WHERE id = ? AND type = 'gpx'", [$id]);
    if (!$m || !media_allowed($m) || !$g = gpx_load($id)) {
        not_found();
    }
    header('Content-Type: application/gpx+xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="tour-' . substr($id, 0, 6) . '.gpx"');
    $x = fn($s) => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<gpx version="1.1" creator="' . $x(setting('site_name')) . '" xmlns="http://www.topografix.com/GPX/1/1">';
    foreach ($g['wpts'] as $w) {
        echo "<wpt lat=\"$w[0]\" lon=\"$w[1]\"><name>" . $x($w[2]) . '</name></wpt>';
    }
    echo '<trk>';
    foreach ($g['segs'] as $s) {
        echo '<trkseg>';
        foreach ($s as $p) {
            echo "<trkpt lat=\"$p[0]\" lon=\"$p[1]\">" . ($p[2] === null ? '' : "<ele>$p[2]</ele>") . '</trkpt>';
        }
        echo '</trkseg>';
    }
    echo '</trk></gpx>';
}
