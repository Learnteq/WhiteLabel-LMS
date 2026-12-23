<?php
// Static design checks for theme_ltq. Usage: php check-design.php [theme directory].
//
// 1. US-E12-001 AK1: no hex colour values in the theme SCSS outside the token file. Comments are ignored.
//    rgb(), hsl() and named colours, the styles.css of other plugins and PHP files are not checked.
// 2. US-E12-009 AK1: gzip size budgets for theme CSS and JavaScript. The story allows 60 KB additional theme CSS and
//    40 KB initially loaded theme JavaScript per page. The limits here are lower: current size plus some headroom, so
//    that growth is noticed early. Measured are the SCSS sources (not the compiled CSS) and all JavaScript modules of
//    the theme together (not only those a page loads).

$theme = rtrim(str_replace('\\', '/', $argv[1] ?? 'moodle/theme/ltq'), '/');
$tokenfile = "$theme/scss/ltq/_tokens.scss";

$budgets = [
    'Theme-CSS' => [32 * 1024, glob("$theme/scss/ltq/*.scss")],
    'Theme-JavaScript' => [12 * 1024, array_merge(glob("$theme/amd/build/*.min.js"), glob("$theme/js/*.js"))],
];

$errors = [];
foreach ($budgets as $label => [$limit, $files]) {
    if (!$files) {
        fwrite(STDERR, "$label: keine Dateien unter $theme gefunden.\n");
        exit(2);
    }
    sort($files, SORT_STRING);
    // Line endings are normalised so that Windows checkouts and CI measure the same.
    $content = implode('', array_map(fn($f) => str_replace("\r\n", "\n", file_get_contents($f)), $files));
    $size = strlen(gzencode($content, 9));
    echo "$label: " . count($files) . " Dateien, $size von $limit Byte (gzip).\n";
    if ($size > $limit) {
        $errors[] = "$label überschreitet das Größenbudget: $size Byte, erlaubt sind $limit.";
    }
}

foreach (glob("$theme/scss/ltq/*.scss") as $file) {
    if ($file === $tokenfile) {
        continue;
    }
    // Blank out comments and keep their line breaks, so that line numbers stay right.
    $source = preg_replace_callback(
        '~/\*.*?\*/|(?<![^\s;{}])//[^\n]*~s',
        fn($m) => str_repeat("\n", substr_count($m[0], "\n")),
        file_get_contents($file)
    );
    preg_match_all('~#(?:[0-9a-f]{8}|[0-9a-f]{6}|[0-9a-f]{3,4})(?![\w-])~i', $source, $matches, PREG_OFFSET_CAPTURE);
    foreach ($matches[0] as [$hex, $offset]) {
        $line = substr_count(substr($source, 0, $offset), "\n") + 1;
        $errors[] = "$file:$line: Hex-Farbwert $hex, stattdessen ein Token aus _tokens.scss verwenden.";
    }
}

foreach ($errors as $error) {
    fwrite(STDERR, "$error\n");
}
echo 'Gestaltungsprüfung: ' . count($errors) . " Befunde.\n";
exit($errors ? 1 : 0);
