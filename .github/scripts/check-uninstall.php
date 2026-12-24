<?php
// Uninstalls one plugin with the core CLI and fails if anything is left (US-E14-009 AK1).
// Usage, from the Moodle root with an installed site: php check-uninstall.php <plugin source directory>.

define('CLI_SCRIPT', true);
// Resolved before config.php: setting up Moodle changes the working directory.
$source = realpath($argv[1] ?? '');
$root = getcwd();
require($root . '/config.php');
// The CLI scripts are addressed relative to the Moodle root, not to the public directory.
chdir($root);

$plugin = new stdClass();
require($source . '/version.php');
$component = $plugin->component;
[$type, $name] = explode('_', $component, 2);

/** Number of entries per category of AK1 that belong to the component. */
function leftovers(string $component, string $type, string $name): array {
    global $DB;
    $like = fn(string $column, string $prefix): array =>
        [$DB->sql_like($column, '?'), [$DB->sql_like_escape($prefix) . '%']];
    // Core also drops tables of blocks and activities that are named without the type.
    $prefixes = in_array($type, ['block', 'mod']) ? [$component, $name] : [$component];
    $tables = array_filter($DB->get_tables(false), function (string $table) use ($prefixes): bool {
        foreach ($prefixes as $prefix) {
            if ($table === $prefix || str_starts_with($table, $prefix . '_')) {
                return true;
            }
        }
        return false;
    });
    $bycomponent = ['component' => $component];
    return [
        'tables' => count($tables),
        'config' => $DB->count_records('config_plugins', ['plugin' => $component])
            + $DB->count_records_select('config', ...$like('name', $component . '_')),
        'files' => $DB->count_records('files', $bycomponent),
        'tasks' => $DB->count_records('task_scheduled', $bycomponent) + $DB->count_records('task_adhoc', $bycomponent),
        'capabilities' => $DB->count_records('capabilities', $bycomponent)
            + $DB->count_records_select('role_capabilities', ...$like('capability', "$type/$name:")),
    ];
}

/** Whether the component is installed, read without the config cache. */
function installed(string $component): bool {
    global $DB;
    return $DB->record_exists('config_plugins', ['plugin' => $component, 'name' => 'version']);
}

if (!installed($component)) {
    fwrite(STDERR, "$component ist nicht installiert.\n");
    exit(1);
}
// Data that the installation creates only through adhoc tasks, such as starter content, must exist first.
// The command ends with 0 even if a task fails, so its output is checked too.
exec(escapeshellarg(PHP_BINARY) . ' admin/cli/adhoc_task.php --execute', $output, $status); // nosemgrep: php.lang.security.exec-use.exec-use -- no input.
echo implode("\n", $output) . "\n";
if ($status !== 0 || str_contains(implode("\n", $output), 'Adhoc task failed')) {
    fwrite(STDERR, "Die wartenden Aufgaben konnten nicht ausgeführt werden.\n");
    exit(1);
}

$before = leftovers($component, $type, $name);

// The CLI exits with 0 even if it refuses to uninstall, so the result is checked in the database.
passthru(escapeshellarg(PHP_BINARY) . ' admin/cli/uninstall_plugins.php --run --plugins=' . escapeshellarg($component), $status); // nosemgrep: php.lang.security.exec-use.exec-use -- escaped, repo-only input.

$after = leftovers($component, $type, $name);
foreach ($after as $category => $count) {
    echo "$category: {$before[$category]} vorher, $count nachher\n";
}
if ($status !== 0 || installed($component) || array_sum($after) > 0) {
    fwrite(STDERR, "Deinstallation von $component ist nicht vollständig (US-E14-009 AK1).\n");
    exit(1);
}
echo "Deinstallation von $component ohne Reste.\n";
