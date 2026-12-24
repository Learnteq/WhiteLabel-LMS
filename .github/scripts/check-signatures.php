<?php
// Signature file per web service function of the suite (ADR-0024 point 3; 07, section 6.3).
// Usage: php .github/scripts/check-signatures.php [--update]
//
// A signature holds type, capabilities, parameters and returns, without description texts. The check fails when a
// signature differs from its file in tests/signatures/, when a file is missing or has no function any more, and when
// a signature cannot be loaded. --update writes the files. No Moodle installation is needed: the definitions are
// loaded with stand-in classes for core_external.

namespace core_external {
    class external_description {
        public function __construct(public int $required, public mixed $default, public bool $null) {
        }
    }

    class external_value extends external_description {
        public function __construct(
            public string $type,
            string $desc = '',
            int $required = VALUE_REQUIRED,
            mixed $default = null,
            bool $null = NULL_ALLOWED
        ) {
            parent::__construct($required, $default, $null);
        }
    }

    class external_single_structure extends external_description {
        public function __construct(
            public array $keys,
            string $desc = '',
            int $required = VALUE_REQUIRED,
            mixed $default = null,
            bool $null = NULL_NOT_ALLOWED
        ) {
            parent::__construct($required, $default, $null);
        }
    }

    class external_multiple_structure extends external_description {
        public function __construct(
            public external_description $content,
            string $desc = '',
            int $required = VALUE_REQUIRED,
            mixed $default = null,
            bool $null = NULL_NOT_ALLOWED
        ) {
            parent::__construct($required, $default, $null);
        }
    }

    class external_function_parameters extends external_single_structure {
    }

    class external_api {
    }
}

namespace {
    const MOODLE_INTERNAL = true;
    const MOODLE_OFFICIAL_MOBILE_SERVICE = 'moodle_mobile_app';
    const VALUE_REQUIRED = 1;
    const VALUE_OPTIONAL = 2;
    const VALUE_DEFAULT = 0;
    const NULL_ALLOWED = true;
    const NULL_NOT_ALLOWED = false;

    $update = in_array('--update', $argv, true);
    $repo = str_replace('\\', '/', dirname(__DIR__, 2));
    $target = "$repo/tests/signatures";

    // Plugins by component, and the PARAM_* constants they use (value as in the core: the lower case suffix).
    $plugins = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$repo/moodle", FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        if ($file->getExtension() !== 'php' || preg_match('~/(public|tests)/~', substr($path, strlen($repo)))) {
            continue;
        }
        $source = file_get_contents($path);
        preg_match_all('~\bPARAM_([A-Z0-9_]+)\b~', $source, $params);
        foreach ($params[1] as $param) {
            defined("PARAM_$param") || define("PARAM_$param", strtolower($param));
        }
        if ($file->getFilename() === 'version.php' && preg_match('~\$plugin->component\s*=\s*\'(\w+)\'~', $source, $match)) {
            $plugins[$match[1]] = dirname($path);
        }
    }

    spl_autoload_register(function (string $class) use ($plugins): void {
        [$component, $rest] = explode('\\', $class, 2) + [1 => ''];
        $file = ($plugins[$component] ?? '') . '/classes/' . str_replace('\\', '/', $rest) . '.php';
        if (isset($plugins[$component]) && is_file($file)) {
            require $file;
        }
    });

    function describe(\core_external\external_description $node): array {
        $required = [VALUE_REQUIRED => 'required', VALUE_OPTIONAL => 'optional', VALUE_DEFAULT => 'default'];
        $result = ['required' => $required[$node->required], 'null' => $node->null];
        if ($node->required === VALUE_DEFAULT) {
            $result['default'] = $node->default;
        }
        if ($node instanceof \core_external\external_value) {
            return ['type' => $node->type] + $result;
        }
        if ($node instanceof \core_external\external_multiple_structure) {
            return ['type' => 'list'] + $result + ['content' => describe($node->content)];
        }
        return ['type' => 'object'] + $result + ['keys' => (object) array_map('describe', $node->keys)];
    }

    // Current signatures as JSON text, by function name.
    $signatures = [];
    $errors = [];
    foreach ($plugins as $component => $dir) {
        if (!is_file("$dir/db/services.php")) {
            continue;
        }
        $functions = [];
        require "$dir/db/services.php";
        foreach ($functions as $name => $function) {
            try {
                $class = $function['classname'];
                $method = $function['methodname'] ?? 'execute';
                $returns = $class::{$method . '_returns'}();
                $signatures[$name] = json_encode([
                    'type' => $function['type'],
                    'capabilities' => $function['capabilities'] ?? '',
                    'parameters' => describe($class::{$method . '_parameters'}())['keys'],
                    'returns' => $returns === null ? null : describe($returns),
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
            } catch (\Throwable $e) {
                $errors[] = "$name: Signatur nicht ladbar ({$e->getMessage()})";
            }
        }
    }
    ksort($signatures);
    if (!$signatures) {
        $errors[] = 'keine Web-Service-Funktion gefunden';
    }

    $stored = [];
    foreach (glob("$target/*.json") as $file) {
        $stored[basename($file, '.json')] = $file;
    }

    if ($update && !$errors) {
        is_dir($target) || mkdir($target, 0777, true);
        foreach ($signatures as $name => $json) {
            file_put_contents("$target/$name.json", $json);
        }
        foreach (array_diff_key($stored, $signatures) as $file) {
            unlink($file);
        }
    } else if (!$update) {
        foreach ($signatures as $name => $json) {
            if (!isset($stored[$name])) {
                $errors[] = "$name: Signaturdatei fehlt";
            } else if (str_replace("\r\n", "\n", file_get_contents($stored[$name])) !== $json) {
                $errors[] = "$name: Signatur weicht von der Signaturdatei ab";
            }
        }
        foreach (array_keys(array_diff_key($stored, $signatures)) as $name) {
            $errors[] = "$name: Signaturdatei ohne Funktion";
        }
    }

    foreach ($errors as $error) {
        fwrite(STDERR, "$error\n");
    }
    echo count($signatures) . ' Web-Service-Funktionen, ' . count($errors) . " Fehler\n";
    if ($errors) {
        fwrite(STDERR, "Bei gewollter Änderung: php .github/scripts/check-signatures.php --update "
            . "und die Dateien mit einchecken (kompatibel nach ADR-0024, Punkt 3).\n");
        exit(1);
    }
}
