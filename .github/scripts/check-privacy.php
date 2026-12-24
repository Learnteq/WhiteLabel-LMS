<?php
// Static privacy check for every plugin of this repository (US-E19-006 AK1). Usage: php check-privacy.php [directory].
//
// Mirrors the rule of the core test privacy/tests/privacy/provider_test.php (test_table_coverage): a table with a
// column "userid" or a foreign key to the user table has to be declared by the privacy provider. In addition, such a
// column has to be listed in the declaration of its table. The core test in PHPUnit stays the authoritative check;
// this one needs no Moodle installation.

$root = rtrim(str_replace('\\', '/', $argv[1] ?? 'moodle'), '/');
if (!is_dir($root)) {
    fwrite(STDERR, "Verzeichnis fehlt: $root\n");
    exit(2);
}

/** All PHP files below a directory, joined; used to resolve class constants. */
function sources(string $dir): array {
    $sources = [];
    if (is_dir($dir)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $sources[] = file_get_contents($file->getPathname());
            }
        }
    }
    return $sources;
}

$errors = [];
$plugins = 0;
$columns = 0;
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    $path = str_replace('\\', '/', $file->getPathname());
    // The directory "public" holds a core checkout in some working copies; fixtures of tests are not plugins.
    if ($file->getFilename() !== 'version.php' || preg_match('~/(public|tests)/~', substr($path, strlen($root)))) {
        continue;
    }
    $dir = dirname($path);
    $name = ltrim(substr($dir, strlen($root)), '/');
    $plugins++;
    $provider = @file_get_contents("$dir/classes/privacy/provider.php");
    if ($provider === false) {
        $errors[] = "$name: classes/privacy/provider.php fehlt";
        continue;
    }
    if (!preg_match('~\bimplements\b[^{]*(null_provider|metadata\\\\provider|metadata_provider)~', $provider)) {
        $errors[] = "$name: der Provider ist weder metadata-Provider noch null_provider";
        continue;
    }

    // The declared tables with their columns; the table may be named by a literal or by a class constant.
    $declared = [];
    preg_match_all('~add_database_table\(\s*([^,]+?)\s*,\s*\[(.*?)\]~s', $provider, $calls, PREG_SET_ORDER);
    $classes = null;
    foreach ($calls as [, $table, $list]) {
        if (preg_match('~^[\'"](\w+)[\'"]$~', $table, $m)) {
            $table = $m[1];
        } else if (preg_match('~(\w+)::(\w+)$~', $table, $m)) {
            $classes ??= sources("$dir/classes");
            foreach ($classes as $source) {
                if (
                    preg_match('~\bclass\s+' . $m[1] . '\b~', $source)
                    && preg_match('~\bconst\s+(?:string\s+)?' . $m[2] . '\s*=\s*[\'"](\w+)[\'"]~', $source, $value)
                ) {
                    $table = $value[1];
                    break;
                }
            }
        }
        preg_match_all('~[\'"](\w+)[\'"]\s*=>~', $list, $keys);
        $declared[$table] = array_merge($declared[$table] ?? [], $keys[1]);
    }

    if (!is_file("$dir/db/install.xml")) {
        continue;
    }
    $personal = false;
    foreach (simplexml_load_file("$dir/db/install.xml")->TABLES->TABLE as $table) {
        $user = [];
        foreach ($table->FIELDS->FIELD as $field) {
            // Beyond the core rule: the usual name of the last editor counts even without a foreign key.
            if (in_array((string) $field['NAME'], ['userid', 'usermodified'], true)) {
                $user[(string) $field['NAME']] = true;
            }
        }
        foreach ($table->KEYS->KEY as $key) {
            if ((string) $key['REFTABLE'] === 'user') {
                $user[(string) $key['FIELDS']] = true;
            }
        }
        $tablename = (string) $table['NAME'];
        $personal = $personal || $user;
        foreach (array_keys($user) as $column) {
            $columns++;
            if (!isset($declared[$tablename])) {
                $errors[] = "$name: Tabelle $tablename ($column) ist im Privacy Provider nicht deklariert";
            } else if (!in_array($column, $declared[$tablename], true)) {
                $errors[] = "$name: Spalte $tablename.$column fehlt in der Deklaration der Tabelle";
            }
        }
    }
    // Declaring is not enough: the data has to be exported and deleted as well (US-E19-006 AK1). Only the list of
    // interfaces of the class counts, not the imports above it.
    preg_match('~\bclass\s+provider\b[^{]*\bimplements\b([^{]*)~', $provider, $class);
    $interfaces = $class[1] ?? '';
    $required = [
        'der Export und die Löschung je Person (request plugin provider)' => '~(?<![a-z_])(plugin\\\\provider|plugin_provider|subplugin)~',
        'die Nutzerliste je Kontext (core_userlist_provider)' => '~core_userlist_provider~',
    ];
    foreach ($personal ? $required : [] as $label => $pattern) {
        if (!preg_match($pattern, $interfaces)) {
            $errors[] = "$name: Personenbezug in der Datenbank, aber dem Provider fehlt $label";
        }
    }
}
if ($plugins === 0) {
    $errors[] = "Kein Plugin unter $root gefunden";
}
foreach ($errors as $error) {
    echo "$error\n";
}
echo "Privacy-Prüfung: $plugins Plugins, $columns Spalten mit Personenbezug, " . count($errors) . " Befunde\n";
exit($errors ? 1 : 0);
