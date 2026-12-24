<?php
// Self test of check-inline-script.php. Usage: php test-check-inline-script.php.

$cases = [
    // File name, content, whether it must be reported.
    ['tag.html', '<a href="x" onclick="go()">x</a>', true],
    ['attributes.php', '<?php $s = "<a $attributes onclick=\'go()\'>";', true],
    ['initcall.php', '<?php $PAGE->requires->js_init_call("M.mod_x.init");', true],
    ['compare.js', 'for (i = 0; i<n; i++) {} if (i<n) { once = 1; }', false],
    ['equals.js', 'if (a<b && online === true) {}', false],
];

$errors = 0;
foreach ($cases as $number => [$name, $content, $expected]) {
    $dir = sys_get_temp_dir() . '/ltq-inline-' . getmypid() . '-' . $number;
    mkdir($dir);
    file_put_contents("$dir/$name", $content . "\n");
    $output = [];
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/check-inline-script.php') . ' '
        . escapeshellarg($dir) . ' 2>&1', $output, $status);
    unlink("$dir/$name");
    rmdir($dir);
    if ($status !== ($expected ? 1 : 0)) {
        fwrite(STDERR, "$name: " . ($expected ? 'nicht gemeldet' : 'fälschlich gemeldet') . ".\n");
        $errors++;
    }
}
echo 'Selbsttest Inline-Skript-Prüfung: ' . count($cases) . " Fälle, $errors Fehler.\n";
exit($errors ? 1 : 0);
