<?php
// Static design checks for theme_ltq. Usage: php check-design.php [theme directory].
//
// 1. US-E12-001 AK1: no hex colour values in the SCSS and CSS files of the theme outside the token file. Comments and
//    ID selectors are ignored, tests are skipped.
//    rgb(), hsl() and named colours, the styles.css of other plugins and PHP files are not checked.
// 2. US-E12-009 AK1: gzip size budgets for theme CSS and JavaScript. The story allows 60 KB additional theme CSS and
//    40 KB initially loaded theme JavaScript per page. The limits here are lower: current size plus some headroom, so
//    that growth is noticed early. Measured are the SCSS and CSS sources (not the compiled CSS) and all JavaScript
//    modules of the theme together (not only those a page loads).

$theme = rtrim(str_replace('\\', '/', $argv[1] ?? 'moodle/theme/ltq'), '/');
$tokenfile = "$theme/scss/ltq/_tokens.scss";

/** All files of the theme, including subfolders, whose path below the theme matches the pattern. */
function theme_files(string $theme, string $pattern): array {
    if (!is_dir($theme)) {
        return [];
    }
    $found = [];
    $all = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($theme, FilesystemIterator::SKIP_DOTS));
    foreach ($all as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        $name = substr($path, strlen($theme) + 1);
        if (preg_match($pattern, $name) && !preg_match('~(^|/)tests/~', $name)) {
            $found[] = $path;
        }
    }
    sort($found, SORT_STRING);
    return $found;
}

$styles = theme_files($theme, '~\.s?css$~i');
$budgets = [
    'Theme-CSS' => [32 * 1024, $styles],
    'Theme-JavaScript' => [12 * 1024, theme_files($theme, '~^(amd/build/.*\.min\.js|js/.*\.js)$~')],
];

$errors = [];
foreach ($budgets as $label => [$limit, $files]) {
    if (!$files) {
        fwrite(STDERR, "$label: keine Dateien unter $theme gefunden.\n");
        exit(2);
    }
    // Line endings are normalised so that Windows checkouts and CI measure the same.
    $content = implode('', array_map(fn($f) => str_replace("\r\n", "\n", file_get_contents($f)), $files));
    $size = strlen(gzencode($content, 9));
    echo "$label: " . count($files) . " Dateien, $size von $limit Byte (gzip).\n";
    if ($size > $limit) {
        $errors[] = "$label überschreitet das Größenbudget: $size Byte, erlaubt sind $limit.";
    }
}

foreach ($styles as $file) {
    if ($file === $tokenfile) {
        continue;
    }
    // Blank out comments and keep their line breaks, so that line numbers stay right. Strings are matched first and
    // kept, so that "/*" inside a string does not start a comment.
    $string = '"(?:[^"\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\n]|\\\\.)*\'';
    $source = preg_replace_callback(
        "~($string)|/\*.*?\*/|(?<![^\s;{}])//[^\\n]*~s",
        fn($m) => isset($m[1]) ? $m[0] : str_repeat("\n", substr_count($m[0], "\n")),
        file_get_contents($file)
    );
    // Same length as the source, but without the braces and semicolons of strings and interpolations.
    $structure = preg_replace_callback("~$string|#\{[^{}]*\}~", fn($m) => str_repeat('x', strlen($m[0])), $source);
    preg_match_all('~#(?:[0-9a-f]{8}|[0-9a-f]{6}|[0-9a-f]{3,4})(?![\w-])~i', $source, $matches, PREG_OFFSET_CAPTURE);
    foreach ($matches[0] as [$hex, $offset]) {
        // An ID selector such as "#add {": a block follows, and what precedes it is neither a declaration nor an at-rule.
        $parts = preg_split('~[;{}]~', substr($structure, 0, $offset));
        $before = ltrim(end($parts));
        $next = substr($structure, $offset + strcspn($structure, ';{}', $offset), 1);
        if ($next === '{' && !preg_match('~^[$@]|:(\s|$)~', $before)) {
            continue;
        }
        $line = substr_count(substr($source, 0, $offset), "\n") + 1;
        $errors[] = "$file:$line: Hex-Farbwert $hex, stattdessen ein Token aus _tokens.scss verwenden.";
    }
}

foreach ($errors as $error) {
    fwrite(STDERR, "$error\n");
}
echo 'Gestaltungsprüfung: ' . count($errors) . " Befunde.\n";
exit($errors ? 1 : 0);
