<?php
// Writes THIRD-PARTY-NOTICES for the shipped third party files, from the thirdpartylibs.xml of the plugins (US-E29-003 AK3).
// Build tools under package-lock.json are not shipped and therefore not listed.

$root = rtrim($argv[1] ?? '.', '/');

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$paths = [];
foreach ($files as $file) {
    if ($file->getFilename() === 'thirdpartylibs.xml') {
        $paths[] = str_replace('\\', '/', $file->getPathname());
    }
}
sort($paths);

$entries = [];
foreach ($paths as $path) {
    $xml = simplexml_load_file($path);
    if ($xml === false) {
        fwrite(STDERR, "$path cannot be read.\n");
        exit(1);
    }
    $plugin = ltrim(substr(dirname($path), strlen($root)), '/');
    foreach ($xml->library as $library) {
        $holders = [];
        foreach ($library->copyrights->copyright ?? [] as $copyright) {
            $holders[] = trim((string) $copyright);
        }
        // A notice without its holder would not satisfy the licence, so it fails instead of writing a gap.
        if (!$holders || trim((string) $library->license) === '' || trim((string) $library->version) === '') {
            fwrite(STDERR, "$path: {$library->name} lacks a copyright holder, licence or version.\n");
            exit(1);
        }
        $licence = trim($library->license . ' ' . $library->licenseversion);
        $entries[] = implode("\n", array_merge(
            [(string) $library->name, "  Version: {$library->version}", "  Licence: $licence", "  Files: $plugin/{$library->location}"],
            array_map(fn($h) => "  Copyright: $h", $holders)
        ));
    }
}
echo "THIRD-PARTY-NOTICES\n\n" . implode("\n\n", $entries) . "\n";
