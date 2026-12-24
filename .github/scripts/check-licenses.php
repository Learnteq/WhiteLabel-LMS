<?php
// Fails if a dependency has a licence outside the allowlist of GPLv3 compatible licences (US-E29-003 AK1).
// Sources: thirdpartylibs.xml of the plugins, package-lock.json and composer.lock anywhere in the repository.

$root = rtrim($argv[1] ?? '.', '/');

// SPDX identifiers that may be part of a GPL-3.0-or-later distribution. OFL covers bundled font files.
$allowed = [
    'GPL-2.0-or-later', 'GPL-3.0-only', 'GPL-3.0-or-later', 'LGPL-2.1-only', 'LGPL-2.1-or-later', 'LGPL-3.0-only',
    'LGPL-3.0-or-later', 'MIT', 'BSD-2-Clause', 'BSD-3-Clause', 'ISC', 'Apache-2.0', 'MPL-2.0', 'CC0-1.0', 'CC-BY-4.0',
    'OFL', 'OFL-1.1',
];

// Approved exceptions (AK2): 'package' => 'licence, reason, reviewer, date'.
$exceptions = [];

/**
 * Whether an SPDX expression is allowed: every part of AND, one part of OR.
 *
 * @param string $expression Licence expression.
 * @param string[] $allowed Allowed identifiers.
 * @return bool
 */
function licence_allowed(string $expression, array $allowed): bool {
    $expression = trim($expression, " ()");
    foreach (preg_split('~\s+OR\s+~', $expression) as $alternative) {
        $parts = preg_split('~\s+AND\s+~', trim($alternative, " ()"));
        if (!array_diff(array_map(fn($p) => trim($p, " ()"), $parts), $allowed)) {
            return true;
        }
    }
    return false;
}

$found = [];
$files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    fn($file) => !in_array($file->getFilename(), ['.git', 'node_modules', 'vendor'], true)
));
foreach ($files as $file) {
    $path = str_replace('\\', '/', $file->getPathname());
    if ($file->getFilename() === 'thirdpartylibs.xml') {
        $xml = simplexml_load_file($path);
        if ($xml === false) {
            $found[] = [$path, '(unreadable)', ''];
            continue;
        }
        foreach ($xml->library as $library) {
            $found[] = [$path, (string) $library->name, (string) $library->license];
        }
    } else if (in_array($file->getFilename(), ['package-lock.json', 'composer.lock'], true)) {
        $data = json_decode(file_get_contents($path), true);
        if (!is_array($data)) {
            $found[] = [$path, '(unreadable)', ''];
            continue;
        }
        foreach ($data['packages'] ?? [] as $key => $package) {
            if ($key === '') {
                continue;
            }
            $name = $package['name'] ?? preg_replace('~^.*node_modules/~', '', (string) $key);
            $licence = $package['license'] ?? '';
            $found[] = [$path, $name, is_array($licence) ? implode(' OR ', $licence) : $licence];
        }
        foreach ($data['packages-dev'] ?? [] as $package) {
            $found[] = [$path, $package['name'] ?? '', implode(' OR ', (array) ($package['license'] ?? []))];
        }
    }
}

$errors = 0;
foreach ($found as [$path, $name, $licence]) {
    if (isset($exceptions[$name]) || licence_allowed($licence, $allowed)) {
        continue;
    }
    echo "$path: $name has the licence '" . ($licence !== '' ? $licence : 'none') . "', which is not allowed.\n";
    $errors++;
}
echo count($found) . " dependencies checked, $errors not allowed.\n";
exit($errors ? 1 : 0);
