<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_ltqterms\local;

/**
 * Reads and writes the local language pack of the core, the files the language customisation (tool_customlang)
 * keeps in the data directory. Language packs themselves are never touched (US-E15-006 AK1).
 *
 * The plugin changes single strings and keeps all others, so customisations of administrators stay. The format of
 * the files is the one of tool_customlang_utils::dump_strings().
 *
 * @package    local_ltqterms
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class localpack {
    /**
     * Path of the file of a component in the local language pack, as the string manager of the core reads it.
     *
     * @param string $lang Language code.
     * @param string $component Normalised name of the component, for example core or mod_assign.
     * @return string
     * @throws \coding_exception For an invalid language code or component.
     */
    public static function path(string $lang, string $component): string {
        global $CFG;
        if ($lang === '' || $lang !== clean_param($lang, PARAM_SAFEDIR)) {
            throw new \coding_exception('Invalid language code');
        }
        if ($component === '' || $component !== clean_param($component, PARAM_COMPONENT)) {
            throw new \coding_exception('Invalid component name');
        }
        [$type, $name] = \core_component::normalize_component($component);
        if ($type === 'core') {
            $file = $name === null ? 'moodle' : $name;
        } else if ($type === 'mod') {
            $file = $name;
        } else {
            $file = $type . '_' . $name;
        }
        return $CFG->langlocalroot . '/' . $lang . '_local/' . $file . '.php';
    }

    /**
     * Local customisations of a component.
     *
     * @param string $lang Language code.
     * @param string $component Normalised name of the component.
     * @return string[] String id to text.
     */
    public static function read(string $lang, string $component): array {
        $path = self::path($lang, $component);
        $string = [];
        if (is_readable($path)) {
            include($path);
        }
        return is_array($string) ? $string : [];
    }

    /**
     * Write the local customisations of a component. Without strings the file is removed.
     *
     * @param string $lang Language code.
     * @param string $component Normalised name of the component.
     * @param string[] $strings String id to text; all customisations of the component, not only changed ones.
     * @return void
     * @throws \moodle_exception When the file cannot be written.
     */
    public static function write(string $lang, string $component, array $strings): void {
        global $CFG;
        $path = self::path($lang, $component);
        if (!$strings) {
            if (file_exists($path)) {
                unlink($path);
            }
            self::invalidate($path);
            return;
        }
        [$package, $subpackage] = \core_component::normalize_component($component);
        $packageinfo = " * @package    $package";
        if ($subpackage !== null) {
            $packageinfo .= "\n * @subpackage $subpackage";
        }
        $content = "<?php\n\n"
            . "// This file is part of Moodle - http://moodle.org/\n"
            . "//\n"
            . "// Moodle is free software: you can redistribute it and/or modify\n"
            . "// it under the terms of the GNU General Public License as published by\n"
            . "// the Free Software Foundation, either version 3 of the License, or\n"
            . "// (at your option) any later version.\n"
            . "//\n"
            . "// Moodle is distributed in the hope that it will be useful,\n"
            . "// but WITHOUT ANY WARRANTY; without even the implied warranty of\n"
            . "// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the\n"
            . "// GNU General Public License for more details.\n"
            . "//\n"
            . "// You should have received a copy of the GNU General Public License\n"
            . "// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.\n\n"
            . "/**\n * Local language pack from $CFG->wwwroot\n *\n$packageinfo\n"
            . " * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later\n */\n\n"
            . "defined('MOODLE_INTERNAL') || die();\n\n\n";
        // A string that the site already has stays, whatever its id looks like; new ones need a valid id.
        $existing = self::read($lang, $component);
        foreach ($strings as $stringid => $text) {
            $valid = (string) $stringid === clean_param((string) $stringid, PARAM_STRINGID);
            if (!$valid && !array_key_exists($stringid, $existing)) {
                continue;
            }
            $content .= '$string[' . var_export((string) $stringid, true) . '] = ' . var_export((string) $text, true) . ";\n";
        }
        check_dir_exists(dirname($path));
        if (file_put_contents($path, $content, LOCK_EX) === false) {
            throw new \moodle_exception('cannotwritefile', 'error', '', $path);
        }
        @chmod($path, $CFG->filepermissions);
        self::invalidate($path);
    }

    /**
     * Drop a compiled copy of a file, so that the next request reads the new content.
     *
     * @param string $path Path of the file.
     * @return void
     */
    private static function invalidate(string $path): void {
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }
    }
}
