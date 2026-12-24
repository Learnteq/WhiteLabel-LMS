<?php
// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later

// Contract check of the documented extension points (US-E28-011, ADR-0016 decision 8). Needs PHP only, no Moodle.
//
// Reads the signatures of the documented classes and web services from moodle/ and compares them with the checked-in
// file docs/entwickler/erweiterungspunkte-signaturen.json. It also fails if a hook class or a web service exists that
// the documentation does not name.
//
// php docs/tools/check_extension_points.php            Check, exit code 0 means no difference.
// php docs/tools/check_extension_points.php --update   Write the signature file after an intended change.

// Needed to include db/services.php without Moodle.
define('MOODLE_INTERNAL', true);
define('MOODLE_OFFICIAL_MOBILE_SERVICE', 'moodle_mobile_app');

$root = dirname(__DIR__, 2);
$docfile = "$root/docs/entwickler/erweiterungspunkte.md";
$sigfile = "$root/docs/entwickler/erweiterungspunkte-signaturen.json";

// PHP classes of the extension points, relative to moodle/. Web services are found through db/services.php.
$classes = [
    'theme/ltq/classes/hook/slot_content.php',
    'local/ltqbuilder/classes/hook/block_registration.php',
    'local/ltqbuilder/classes/block/base.php',
    'local/ltqconsole/classes/hook/feature_registration.php',
    'local/ltqconsole/classes/api/features.php',
    'local/ltqconsole/classes/event/documented.php',
    'local/ltqcontent/classes/api/content.php',
    'local/ltqcontent/classes/api/fieldprofile.php',
    'local/ltqcontent/classes/api/metadata.php',
    'local/ltqcontent/classes/api/provenance.php',
    'local/ltqcontent/classes/hook/provenance_values.php',
    'local/ltqa11y/classes/hook/known_limitations.php',
    'blocks/ltqgrading/classes/hook/source_registration.php',
    'blocks/ltqgrading/classes/local/source/source.php',
    'admin/tool/ltqmetrics/classes/hook/metrics_collection.php',
    'admin/tool/ltqpresets/classes/hook/offonly_registration.php',
    'local/ltqcompliance/classes/api.php',
    'local/ltqteamview/classes/api/relations.php',
    'theme/ltq/classes/hook/region_extend.php',
    'local/ltqaudit/classes/hook/report_sources.php',
];

/**
 * Tokens of a file without comments and white space.
 */
function code_tokens(string $file): array {
    $skip = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG];
    // Line ends of multi-line strings must not depend on the checkout.
    $code = str_replace("\r\n", "\n", file_get_contents($file));
    return array_values(array_filter(PhpToken::tokenize($code), fn($t) => !$t->is($skip)));
}

/**
 * One normalised line from tokens.
 */
function line(array $tokens): string {
    return implode(' ', array_map(fn($t) => $t->text, $tokens));
}

/**
 * Members of the class of a file: declaration without body, plus the body of each method. Attributes are left out.
 *
 * @return array List of [declaration tokens, body tokens]; the first entry is the class declaration.
 */
function members(string $file): array {
    $tokens = code_tokens($file);
    $result = [];
    $current = [];
    $depth = 0; // 0 outside the class, 1 inside the class body.
    $nesting = 0; // Parentheses and brackets of the current declaration.
    for ($i = 0, $n = count($tokens); $i < $n; $i++) {
        $text = $tokens[$i]->text;
        if ($tokens[$i]->is(T_ATTRIBUTE)) {
            for ($open = 1; $open > 0 && ++$i < $n;) {
                $open += ($tokens[$i]->text === '[') - ($tokens[$i]->text === ']');
            }
            continue;
        }
        $nesting += ($text === '(' || $text === '[') - ($text === ')' || $text === ']');
        if ($nesting === 0 && $text === ';') {
            if ($depth === 1) {
                $result[] = [$current, []];
            }
            $current = [];
        } else if ($nesting === 0 && $text === '{') {
            if ($depth === 0) {
                $result[] = [$current, []];
                $depth = 1;
            } else {
                $body = [];
                for ($open = 1; ++$i < $n;) {
                    $open += ($tokens[$i]->text === '{' || $tokens[$i]->is([T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES]))
                        - ($tokens[$i]->text === '}');
                    if ($open === 0) {
                        break;
                    }
                    $body[] = $tokens[$i];
                }
                $result[] = [$current, $body];
            }
            $current = [];
        } else if ($nesting === 0 && $text === '}') {
            $depth = 0;
            $current = [];
        } else {
            $current[] = $tokens[$i];
        }
    }
    // Namespace and use statements come before the class and are dropped by the depth check above.
    return $result;
}

/**
 * Name of a method, or an empty string for other members.
 */
function method_name(array $declaration): string {
    foreach ($declaration as $i => $token) {
        if ($token->is(T_FUNCTION)) {
            $next = $declaration[$i + 1];
            return $next->text === '&' ? $declaration[$i + 2]->text : $next->text;
        }
    }
    return '';
}

$current = [];

foreach ($classes as $path) {
    $file = "$root/moodle/$path";
    if (!is_file($file)) {
        continue; // Reported below as removed from the signature file.
    }
    $lines = [];
    foreach (members($file) as [$declaration, $body]) {
        // Only the modifiers before the first parenthesis decide, so that promoted parameters do not hide a constructor.
        $head = array_slice($declaration, 0, array_search('(', array_column($declaration, 'text'), true) ?: null);
        if (!array_filter($head, fn($t) => $t->is([T_PRIVATE, T_USE]))) {
            $lines[] = line($declaration);
        }
    }
    $current["php:$path"] = $lines;
}

$helpers = [];
foreach (['*/*', 'admin/tool/*', 'admin/tool/mfa/factor/*', 'lib/editor/tiny/plugins/*'] as $pattern) {
    foreach (glob("$root/moodle/$pattern/db/services.php") as $servicesfile) {
        $functions = [];
        $services = [];
        include($servicesfile);
        $plugin = dirname($servicesfile, 2);
        foreach ($functions as $name => $definition) {
            unset($definition['description']);
            ksort($definition);
            $lines = ['definition ' . json_encode($definition, JSON_UNESCAPED_SLASHES)];
            $class = substr(strrchr($definition['classname'], '\\'), 1);
            foreach (members("$plugin/classes/external/$class.php") as [$declaration, $body]) {
                $method = method_name($declaration);
                if ($method === 'execute') {
                    $lines[] = line($declaration);
                } else if ($method === 'execute_parameters' || $method === 'execute_returns') {
                    $lines[] = line($declaration) . ' { ' . line($body) . ' }';
                }
            }
            $current["ws:$name"] = $lines;
            $helpers[$plugin] = true;
        }
        foreach ($services as $name => $definition) {
            $current["service:$name"] = [json_encode($definition, JSON_UNESCAPED_SLASHES)];
        }
    }
}

// Shared structures of the web services (files in classes/external that are not a function themselves).
foreach (array_keys($helpers) as $plugin) {
    foreach (['base', 'structures'] as $helper) {
        $file = "$plugin/classes/external/$helper.php";
        if (is_file($file)) {
            $lines = [];
            foreach (members($file) as [$declaration, $body]) {
                $lines[] = trim(line($declaration) . ' ' . line($body));
            }
            $current['php:' . substr(str_replace('\\', '/', $file), strlen("$root/moodle/"))] = $lines;
        }
    }
}
ksort($current);

$errors = [];
$doc = is_file($docfile) ? file_get_contents($docfile) : '';

// Every hook class must be listed above, so that a new one does not stay without documentation.
foreach (['*/*', 'admin/tool/*', 'admin/tool/mfa/factor/*', 'lib/editor/tiny/plugins/*'] as $pattern) {
    foreach (glob("$root/moodle/$pattern/classes/hook/*.php") as $file) {
        $path = substr(str_replace('\\', '/', $file), strlen("$root/moodle/"));
        if (!in_array($path, $classes, true)) {
            $errors[] = "Hook ohne Eintrag in \$classes: moodle/$path";
        }
    }
}

// Every documented class and web service must be named in the documentation.
foreach (array_keys($current) as $key) {
    [$kind, $name] = explode(':', $key, 2);
    if ($kind === 'php') {
        if (!in_array($name, $classes, true)) {
            continue; // Shared structure, part of the web services.
        }
        $name = basename($name, '.php');
    }
    if (!preg_match('/(?<![a-z0-9_])' . preg_quote($name, '/') . '(?![a-z0-9_])/', $doc)) {
        $errors[] = "Nicht dokumentiert in docs/entwickler/erweiterungspunkte.md: $name";
    }
}

if (in_array('--update', $argv, true)) {
    file_put_contents($sigfile, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    echo "Signaturdatei geschrieben: " . count($current) . " Einträge\n";
} else {
    $stored = is_file($sigfile) ? json_decode(file_get_contents($sigfile), true) : [];
    foreach (array_keys($stored + $current) as $key) {
        if (!isset($current[$key])) {
            $errors[] = "Entfallen: $key";
        } else if (!isset($stored[$key])) {
            $errors[] = "Neu und nicht in der Signaturdatei: $key";
        } else if ($stored[$key] !== $current[$key]) {
            $errors[] = "Geändert: $key";
            foreach (array_diff($stored[$key], $current[$key]) as $old) {
                $errors[] = '    - ' . substr($old, 0, 200);
            }
            foreach (array_diff($current[$key], $stored[$key]) as $new) {
                $errors[] = '    + ' . substr($new, 0, 200);
            }
        }
    }
}

echo $errors ? implode("\n", $errors) . "\n" : '';
echo $errors
    ? "FEHLER: Erweiterungspunkte weichen ab. Regeln: docs/entwickler/erweiterungspunkte.md, Abschnitt Änderungen.\n"
    : "OK: " . count($current) . " Signaturen unverändert und dokumentiert.\n";
exit($errors ? 1 : 0);
