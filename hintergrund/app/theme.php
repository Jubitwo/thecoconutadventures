<?php
declare(strict_types=1);

/* Farben, Symbole und die gezeichneten Berglandschaften. */

function palettes(): array
{
    return [
        'Enzian & Wegweiser' => ['#2F45C5', '#FFC21A'],
        'Bergsee' => ['#0B7285', '#FFD166'],
        'Lärche & Fels' => ['#A8501A', '#F2B632'],
        'Zirbe' => ['#22694A', '#F4B942'],
        'Alpenglühen' => ['#B8324F', '#FFB454'],
        'Gletscher' => ['#1F6FB2', '#FFE066'],
    ];
}

function hex_color(mixed $c, string $default = ''): string
{
    return is_string($c) && preg_match('/^#[0-9a-f]{6}$/i', $c) ? strtoupper($c) : $default;
}

function rgb(string $hex): array
{
    return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
}

function mix(string $a, string $b, float $t): string
{
    [$x, $y] = [rgb($a), rgb($b)];
    return sprintf('#%02X%02X%02X', ...array_map(fn($i) => (int) round($x[$i] + ($y[$i] - $x[$i]) * $t), [0, 1, 2]));
}

function luminance(string $hex): float
{
    [$r, $g, $b] = array_map(function ($v) {
        $v /= 255;
        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }, rgb($hex));
    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
}

function contrast(string $a, string $b): float
{
    [$x, $y] = [luminance($a), luminance($b)];
    return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
}

/** Verschiebt eine Farbe so weit, bis Text in ihr auf dem Grund gut lesbar ist. */
function readable(string $color, string $ground, string $towards): string
{
    for ($t = 0.0; $t <= 1.0; $t += 0.05) {
        $c = mix($color, $towards, $t);
        if (contrast($c, $ground) >= 4.6) {
            return $c;
        }
    }
    return $towards;
}

function ink_on(string $bg): string
{
    return contrast($bg, '#FFFFFF') >= contrast($bg, '#14201D') ? '#FFFFFF' : '#14201D';
}

/** CSS-Variablen für eine frei gewählte Farbe; hell, dunkel und Textfarbe werden passend berechnet. */
function accent_vars(string $accent): string
{
    $fill = $accent;
    // Mitteltöne, auf denen weder Weiß noch Schwarz gut lesbar wäre, leicht abdunkeln.
    while (contrast($fill, ink_on($fill)) < 4.6) {
        $fill = mix($fill, '#000000', 0.06);
    }
    return '--accent:' . $fill . ';--on-accent:' . ink_on($fill)
        . ';--acc-l:' . readable($accent, '#E9EEEF', '#0A1210') . ';--acc-d:' . readable($accent, '#1E2A2D', '#FFFFFF');
}

function theme_css(): string
{
    $c = setting('colors');
    $sign = hex_color($c['sign'] ?? '', '#FFC21A');
    return ':root{' . accent_vars(hex_color($c['accent'] ?? '', '#2F45C5')) . ';--sign:' . $sign . ';--on-sign:' . ink_on($sign) . '}';
}

function icon(string $name, string $class = ''): string
{
    static $p = [
        'boot' => '<path d="M6 3h6v7l6.5 3.2A3 3 0 0 1 20 16v3H5l1-8z"/><path d="M5 19h15v2H5zM9 6h3M9 9h3"/>',
        'peak' => '<path d="M2 20 9.5 6l4 7 2.5-3.5L22 20z"/><path d="m7 10.8 2.4 1.7L12 10.4"/>',
        'carabiner' => '<path d="M9 21a5 5 0 0 1-5-5V8a5 5 0 0 1 10 0"/><path d="M9 21a5 5 0 0 0 5-5v-1M14 8l-2.5 7"/><path d="M17 4v16M20 7h-6M20 17h-6"/>',
        'bike' => '<circle cx="5.5" cy="16.5" r="3.5"/><circle cx="18.5" cy="16.5" r="3.5"/><path d="m5.5 16.5 4-7h6l3 7M9.5 9.5l3.5 7 2.5-7M8 7h3M15.5 9.5 14.5 6H17"/>',
        'run' => '<circle cx="15" cy="4.5" r="1.8"/><path d="m7 10 4-2.5 3 1.5 1.5 3H19M11.5 8l-1.500 5 3.500 2.500-1 5.500M10 13l-2 4H4"/>',
        'ski' => '<path d="M4 21 20 13M8 4v11M16 3v9M6 13.500h4M14 10.500h4"/><path d="m2 18 16-8"/>',
        'snow' => '<path d="M12 2v20M3.300 7l17.400 10M20.700 7 3.300 17M9.500 3.500 12 6l2.500-2.500M9.500 20.500 12 18l2.500 2.500"/>',
        'lake' => '<path d="M3 12 9 5l4 5 2-2 6 4"/><path d="M2 16c2 0 2 1.300 4 1.300S8 16 10 16s2 1.300 4 1.300S16 16 18 16s2 1.300 4 1.300M5 21c2 0 2-1 3.500-1s2 1 3.500 1 2-1 3.500-1 1.500 1 3.500 1"/>',
        'dog' => '<path d="M4 6.500 7 4l3 2h4l3-2 3 2.500-2 4V15a6 6 0 0 1-12 0v-4.500z"/><path d="M9.500 11v.5M14.500 11v.5M10.500 15h3l-1.500 1.500z"/>',
        'group' => '<circle cx="8" cy="8" r="3"/><circle cx="17" cy="9" r="2.500"/><path d="M2 20c0-4 2.500-6 6-6s6 2 6 6M16 14.500c3.500-.5 6 1.500 6 5.500"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
        'up' => '<path d="M4 18 14 8M7 8h7v7M4 21h16"/>',
        'down' => '<path d="M4 6l10 10M14 9v7H7M4 21h16"/>',
        'way' => '<path d="M6 21c-3-4 0-6 4-7s8-2 7-6"/><circle cx="17" cy="5" r="2.500"/><circle cx="6" cy="21" r=".8"/>',
        'time' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.500 2"/>',
        'pin' => '<path d="M12 21c5-5.500 7-8.500 7-11.500a7 7 0 0 0-14 0C5 12.500 7 15.500 12 21z"/><circle cx="12" cy="9.500" r="2.300"/>',
        'cal' => '<path d="M4 6h16v14H4zM4 10h16M8 3v4M16 3v4"/>',
        'mail' => '<path d="M3 5h18v14H3z"/><path d="m3 6 9 7 9-7"/>',
        'plus' => '<path d="M12 4v16M4 12h16"/>', 'x' => '<path d="m5 5 14 14M19 5 5 19"/>',
        'check' => '<path d="m4 12.500 5.500 5.500L20 6.500"/>', 'grip' => '<path d="M9 5v.1M15 5v.1M9 12v.1M15 12v.1M9 19v.1M15 19v.1"/>',
        'left' => '<path d="m15 4-8 8 8 8"/>', 'right' => '<path d="m9 4 8 8-8 8"/>',
        'arrup' => '<path d="M12 20V4M5 11l7-7 7 7"/>', 'arrdown' => '<path d="M12 4v16M5 13l7 7 7-7"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6M14 11v6"/>', 'copy' => '<path d="M8 8h12v12H8z"/><path d="M4 16V4h12"/>',
        'undo' => '<path d="M8 5 4 9l4 4"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>', 'redo' => '<path d="m16 5 4 4-4 4"/><path d="M20 9H10a6 6 0 0 0 0 12h3"/>',
        'heading' => '<path d="M6 4v16M18 4v16M6 12h12"/>', 'text' => '<path d="M4 6h16M4 11h16M4 16h10"/>', 'image' => '<path d="M3 5h18v14H3z"/><path d="m3 17 6-6 4 4 3-3 5 5"/><circle cx="16" cy="9" r="1.300"/>',
        'gallery' => '<path d="M3 4h8v8H3zM13 4h8v5h-8zM13 11h8v9h-8zM3 14h8v6H3z"/>', 'video' => '<path d="M3 5h18v14H3z"/><path d="m10 9 5 3-5 3z"/>', 'quote' => '<path d="M5 17c3-1 4-3 4-6H5V6h5v5M15 17c3-1 4-3 4-6h-4V6h5v5"/>',
        'note' => '<path d="M12 3 2.500 20h19z"/><path d="M12 10v5M12 17.500v.1"/>', 'button' => '<path d="M3 8h13l5 4-5 4H3z"/>', 'list' => '<path d="M9 6h11M9 12h11M9 18h11M4 6v.1M4 12v.1M4 18v.1"/>',
        'facts' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', 'track' => '<path d="M2 18l4-6 4 3 5-10 3 6 4-2"/><path d="M2 21h20"/>', 'line' => '<path d="M3 12h18M7 7h10M7 17h10"/>',
        'signpost' => '<path d="M12 2v20M12 5h7l2.500 2.500L19 10h-7M12 12H5l-2.500 2.500L5 17h7"/>', 'cards' => '<path d="M3 4h8v16H3zM13 4h8v16h-8zM3 13h8M13 13h8"/>', 'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-5 3-8 8-8s8 3 8 8"/>', 'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.500 9.500a2.500 2.500 0 1 1 3.500 2.300c-.8.400-1 .9-1 1.700M12 16.500v.1"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>', 'map' => '<path d="m3 6 6-2 6 2 6-2v14l-6 2-6-2-6 2zM9 4v14M15 6v14"/>', 'save' => '<path d="M12 3v12M7 10l5 5 5-5M4 20h16"/>', 'eye' => '<path d="M2 12c3-5 6-7 10-7s7 2 10 7c-3 5-6 7-10 7s-7-2-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'monitor' => '<path d="M3 4h18v12H3zM8 20h8M12 16v4"/>', 'tablet' => '<path d="M5 3h14v18H5zM11 18h2"/>', 'phone' => '<path d="M7 2h10v20H7zM11 19h2"/>',
    ];
    return '<svg class="i ' . e($class) . '" viewBox="0 0 24 24" aria-hidden="true">' . ($p[$name] ?? $p['peak']) . '</svg>';
}

/** Das Zeichen der Seite: eine halbe Kokosnuss, in der ein Gipfel steht. */
function coconut(string $class = 'mark'): string
{
    return '<svg class="' . e($class) . '" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="31" fill="#5B3A29"/>'
        . '<path d="M8 20 5 18M14 11l-2-3M50 11l2-3M57 21l3-2M58 44l3 1M6 44l-3 1M32 3V1" stroke="#7A5540" stroke-width="2" stroke-linecap="round"/>'
        . '<circle cx="32" cy="32" r="25" fill="#FFFDF7"/><clipPath id="cocoin"><circle cx="32" cy="32" r="18.500"/></clipPath>'
        . '<g clip-path="url(#cocoin)"><path fill="#BFE0EC" d="M0 0h64v64H0z"/><path fill="var(--sign)" d="M43 17a5 5 0 1 1 0 10 5 5 0 0 1 0-10"/>'
        . '<path fill="#24404A" d="m10 50 18-28 9 14 5-6 16 20z"/><path fill="#fff" d="m28 22 5.500 8.500-3 2.500-3-2-3.200 2.300-1.800-1.900z"/><path fill="var(--accent)" d="M8 46c10-6 18 2 27-2s14-3 22 0v14H8z"/></g></svg>';
}

/** Gebirgskamm als Punktfolge; gleicher Startwert ergibt immer die gleiche Landschaft. */
function ridge(int $seed, float $base, float $amp, int $n = 32, float $rough = 0.52): array
{
    $rand = function () use (&$seed) {
        $seed = ($seed * 1103515245 + 12345) & 0x7FFFFFFF;
        return $seed / 0x7FFFFFFF;
    };
    $h = [0 => $rand() - 0.5, $n => $rand() - 0.5];
    for ($step = $n, $a = 1.0; $step > 1; $step = intdiv($step, 2), $a *= $rough) {
        for ($i = 0; $i < $n; $i += $step) {
            $h[$i + intdiv($step, 2)] = ($h[$i] + $h[$i + $step]) / 2 + ($rand() - 0.45) * $a;
        }
    }
    ksort($h);
    [$lo, $hi] = [min($h), max($h)];
    return array_map(fn($v) => $base - ($v - $lo) / max($hi - $lo, 1e-6) * $amp, $h);
}

/** Gezeichnete Landschaft als Ersatz, solange kein Foto da ist. */
function scenery(int $seed, string $mood = '', int $w = 800, int $h = 500, string $class = '', bool $hero = false): string
{
    $seed = ($seed * 7919 + 17) & 0x7FFFFFFF;
    $winter = in_array($mood, ['ski', 'snow'], true);
    $o = '<svg class="scene ' . ($winter ? 'winter ' : '') . e($class) . '" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><path class="s0" d="M0 0h' . $w . 'v' . $h . 'H0z"/>';
    $sx = $w * ($hero ? .8 : .2 + ($seed % 60) / 100);
    $o .= '<circle class="orb" cx="' . round($sx) . '" cy="' . round($h * ($hero ? .3 : .22)) . '" r="' . round($h * .065) . '"/>';
    // Drei Kämme hintereinander: unterer Rand, Höhe der Gipfel, Schroffheit.
    foreach ($hero ? [[.86, .40, .56], [.90, .22, .5], [.97, .15, .46]] : [[.72, .44, .56], [.80, .26, .5], [.94, .20, .46]] as $k => [$b, $a, $rough]) {
        $pts = ridge($seed + $k * 1013, $h * $b, $h * $a, 64, $rough);
        $d = '';
        foreach ($pts as $i => $y) {
            $d .= ($d ? 'L' : 'M') . round($i * $w / 64, 1) . ' ' . round($y, 1);
        }
        $o .= '<path class="s' . ($k + 1) . '" d="' . $d . "V{$h}H0z\"/>";
        if ($k === 0) {
            // Schnee: liegt nur oberhalb der Schneegrenze und läuft in Rinnen unterschiedlich weit hinab.
            $line = $h * ($b - $a * ($winter ? .15 : .56));
            $edge = ridge($seed + 555, $line + $h * .05, $h * .10, 64, .8);
            $snow = $d;
            for ($i = 64; $i >= 0; $i--) {
                $snow .= 'L' . round($i * $w / 64, 1) . ' ' . round(max($pts[$i], $edge[$i]), 1);
            }
            $o .= '<path class="cap" d="' . $snow . 'z"/>';
        }
    }
    if ($mood === 'lake') {
        $o .= '<path class="water" d="M0 ' . $h * .8 . 'h' . $w . 'v' . $h . 'H0z"/><path class="glint" d="M' . round($sx - 60) . ' ' . $h * .86 . 'h120M' . round($sx - 30) . ' ' . $h * .9 . 'h70M' . round($sx - 80) . ' ' . $h * .95 . 'h130"/>';
    }
    return $o . '</svg>';
}
