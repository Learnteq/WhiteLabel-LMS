<?php
// Static check for inline scripts in the own code (US-E19-002 AK1). Usage: php check-inline-script.php [directory].
//
// Finds script tags with content, on* event attributes (also set by setAttribute) and javascript: URLs in PHP, Mustache,
// JavaScript, HTML and SVG files, and the Moodle calls that write inline scripts (html_writer::script and ::tag with
// 'script', js_init_code, js_init_call, js_amd_inline). Comments of PHP and Mustache are ignored, tests and AMD build files are
// skipped. js_call_amd, {{#js}} blocks, script tags with only a src attribute and JSON or text/template data blocks are
// allowed. It reads the source text only: markup or names that are assembled at run time are not found.

$root = rtrim(str_replace('\\', '/', $argv[1] ?? 'moodle'), '/');
if (!is_dir($root)) {
    fwrite(STDERR, "Verzeichnis fehlt: $root\n");
    exit(2);
}

// Inside a literal tag every on* attribute counts; as array key only real event names, so that 'onlyenabled' passes.
$events = 'on(?:abort|animationend|beforeunload|blur|change|click|contextmenu|copy|cut|dblclick|drag|dragend|dragover'
    . '|dragstart|drop|error|focus|focusin|focusout|input|invalid|keydown|keypress|keyup|load|mousedown|mouseenter'
    . '|mouseleave|mousemove|mouseout|mouseover|mouseup|paste|pointerdown|pointerup|reset|resize|scroll|select|submit'
    . '|toggle|touchend|touchstart|transitionend|unload|wheel)';

// What may stand inside a tag: quoted values (they may hold ">"), "->" and "=>" of PHP, any other character but <>.
$intag = '(?:"[^"]*"|\'[^\']*\'|->|=>|[^<>"\'])';

// Start of a literal tag: the name must end there, so that a comparison such as "i<n) { once = 1" in JavaScript passes.
$tag = '<[a-z][\w:-]*(?=[\s"\'/{$])';

$rules = [
    'script-Tag mit Inhalt' =>
        '~<script\b(?![^>]*application/(?:ld\+)?json)(?![^>]*\stype\s*=\s*\\\\?["\']text/template\\\\?["\'])'
        . '[^>]*(?<!/)>(?!\s*<\\\\?/script\s*>)~i',
    // A literal empty content is the form for scripts with only a src attribute.
    'Inline-Skript über die Moodle-API' =>
        '~\bhtml_writer::(?:script\s*\(\s*+(?!(?:\'\'|"")\s*[,)])'
        . '|tag\s*\(\s*["\']script["\']\s*,(?!\s*(?:\'\'|"")\s*[,)])'
        . '|start_tag\s*\(\s*["\']script["\'])'
        . '|(?:->|::)\s*(?:js_init_code|js_init_call|js_amd_inline)\s*\(~i',
    // In a literal tag, as array key of attributes (html_writer), as array element or in setAttribute. The first form
    // does not pair quotes and so also finds tags whose quotes are split over PHP strings.
    'on*-Attribut' =>
        '~' . $tag . '[^<>]*?(?<=[\s"\'/])on[a-z]+\s*=(?!=)|' . $tag . $intag . '*?(?<=[\s"\'/])on[a-z]+\s*=(?!=)'
        . '|[\'"]' . $events . '[\'"]\s*(?:=>|\]\s*=(?!=))|\bsetAttribute\s*\(\s*["\'`]on[a-z]+["\'`]~i',
    'javascript:-URL' => '~["\'=(]\s*javascript:~i',
];

/** Blank out a part of the source and keep its line breaks, so that line numbers stay right. */
function blank(string $text): string {
    return str_repeat("\n", substr_count($text, "\n")) ?: ' ';
}

$errors = [];
$checked = 0;
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    $path = str_replace('\\', '/', $file->getPathname());
    $name = substr($path, strlen($root));
    $type = strtolower($file->getExtension());
    // The directory "public" holds a core checkout in some working copies.
    if (!in_array($type, ['php', 'mustache', 'js', 'html', 'svg']) || preg_match('~/(public|tests|amd/build)/~', $name)) {
        continue;
    }
    $checked++;
    $source = file_get_contents($path);
    if ($type === 'php') {
        $code = '';
        foreach (token_get_all($source) as $token) {
            if (is_array($token)) {
                $code .= in_array($token[0], [T_COMMENT, T_DOC_COMMENT]) ? blank($token[1]) : $token[1];
            } else {
                $code .= $token;
            }
        }
        $source = $code;
    } else if ($type === 'mustache') {
        $source = preg_replace_callback('~\{\{!.*?\}\}~s', fn($m) => blank($m[0]), $source);
    }

    foreach ($rules as $rule => $pattern) {
        $subject = $source;
        // Mustache tags inside an HTML tag may contain ">" (partials); a script body must stay visible.
        if ($type === 'mustache' && $rule === 'on*-Attribut') {
            $subject = preg_replace_callback('~\{\{.*?\}\}~s', fn($m) => blank($m[0]), $source);
        }
        // A failed pattern would look like "no findings".
        if (preg_match_all($pattern, $subject, $matches, PREG_OFFSET_CAPTURE) === false) {
            fwrite(STDERR, ltrim($name, '/') . ": Prüfung abgebrochen, " . preg_last_error_msg() . ".\n");
            exit(2);
        }
        foreach ($matches[0] as [, $offset]) {
            $errors[] = ltrim($name, '/') . ':' . (substr_count(substr($subject, 0, $offset), "\n") + 1) . ": $rule";
        }
    }
}

if (!$checked) {
    fwrite(STDERR, "Keine Dateien unter $root gefunden.\n");
    exit(2);
}
foreach ($errors as $error) {
    fwrite(STDERR, "$error\n");
}
echo "Inline-Skripte: $checked Dateien geprüft, " . count($errors) . " Befunde.\n";
exit($errors ? 1 : 0);
