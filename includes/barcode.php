<?php
// Offline dependency-free Code 39 SVG barcode generator.
// Used on printable appointment token slips so they work with zero internet access.

function render_code39_svg(string $text, int $height = 56, int $barUnit = 2): string
{
    static $patterns = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn',
        '4' => 'nnnwwnnnw', '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw',
        '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn', 'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw',
        'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn', 'F' => 'nnwnwwnnn',
        'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
        'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww',
        'O' => 'wnnnwnnwn', 'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn',
        'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn', 'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw',
        'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn', 'Z' => 'nwwnwnnnn',
        '-' => 'nwnnnnwnw', '.' => 'wwnnnnwnn', ' ' => 'nwwnnnwnn', '*' => 'nwnnwnwnn',
    ];

    $clean = strtoupper(preg_replace('/[^0-9A-Z\-. ]/', '', $text));
    $encoded = '*' . $clean . '*';

    $rects = [];
    $x = 8; // quiet zone left
    $wide = $barUnit * 3;
    $narrow = $barUnit;

    $len = strlen($encoded);
    for ($i = 0; $i < $len; $i++) {
        $ch = $encoded[$i];
        $pat = $patterns[$ch] ?? $patterns[' '];
        for ($j = 0; $j < 9; $j++) {
            $w = ($pat[$j] === 'w') ? $wide : $narrow;
            if ($j % 2 === 0) {
                $rects[] = '<rect x="' . $x . '" y="0" width="' . $w . '" height="' . $height . '" fill="#0f2b3d"/>';
            }
            $x += $w;
        }
        $x += $narrow; // inter-character gap
    }

    $totalWidth = $x + 8; // quiet zone right
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $totalWidth . ' ' . $height
        . '" width="100%" height="' . $height . '" style="max-width:' . $totalWidth . 'px" role="img" aria-label="Barcode ' . h($clean) . '">'
        . '<rect width="' . $totalWidth . '" height="' . $height . '" fill="#ffffff"/>'
        . implode('', $rects)
        . '</svg>';
}
