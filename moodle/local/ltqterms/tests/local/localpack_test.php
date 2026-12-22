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

use local_ltqterms\tests\terms_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/terms_testcase.php');

/**
 * Tests of the access to the local language pack.
 *
 * @package    local_ltqterms
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(localpack::class)]
final class localpack_test extends terms_testcase {
    /**
     * The files have the names the string manager of the core reads.
     *
     * @param string $component Component.
     * @param string $file Expected file name.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('path_provider')]
    public function test_path(string $component, string $file): void {
        global $CFG;
        $this->assertSame($CFG->langlocalroot . '/en_local/' . $file, localpack::path('en', $component));
    }

    /**
     * Components and their files.
     *
     * @return array
     */
    public static function path_provider(): array {
        return [
            'core' => ['core', 'moodle.php'],
            'subsystem' => ['core_enrol', 'enrol.php'],
            'activity' => ['mod_assign', 'assign.php'],
            'other plugin' => ['enrol_self', 'enrol_self.php'],
        ];
    }

    /**
     * The core reads what the plugin writes, for the core, a subsystem, an activity and another plugin.
     *
     * @param string $component Component.
     * @param string $stringid String of the component.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('string_provider')]
    public function test_core_reads_the_files(string $component, string $stringid): void {
        localpack::write('en', $component, [$stringid => 'Text of the test']);
        get_string_manager()->reset_caches();
        $this->assertSame('Text of the test', get_string($stringid, $component));
    }

    /**
     * Strings of the core that exist in all supported branches.
     *
     * @return array
     */
    public static function string_provider(): array {
        return [
            'core' => ['core', 'course'],
            'subsystem' => ['core_enrol', 'enrolusers'],
            'activity' => ['mod_assign', 'pluginname'],
            'other plugin' => ['enrol_self', 'pluginname'],
        ];
    }

    /**
     * Texts with quotes, placeholders and line breaks survive writing and reading; other strings of the file stay.
     */
    public function test_round_trip(): void {
        $strings = [
            'course' => "It's a \"training\" for {\$a->name}",
            'courses' => "Line one\nLine two \\ \$a",
        ];
        localpack::write('en', 'core', $strings);
        $this->assertSame($strings, localpack::read('en', 'core'));

        localpack::write('en', 'core', ['course' => 'Training'] + $strings);
        $this->assertSame(['course' => 'Training', 'courses' => $strings['courses']], localpack::read('en', 'core'));
        $this->assertSame([], localpack::read('de', 'core'));
    }

    /**
     * Without strings the file disappears.
     */
    public function test_empty_file_is_removed(): void {
        localpack::write('en', 'core', ['course' => 'Training']);
        $this->assertFileExists(localpack::path('en', 'core'));
        localpack::write('en', 'core', []);
        $this->assertFileDoesNotExist(localpack::path('en', 'core'));
        localpack::write('en', 'core', []);
        $this->assertSame([], localpack::read('en', 'core'));
    }

    /**
     * A string of the site with an id the core would not create survives a change of another string.
     *
     * @return void
     */
    public function test_existing_string_with_invalid_identifier_is_kept(): void {
        $path = localpack::path('en', 'core');
        check_dir_exists(dirname($path));
        file_put_contents($path, "<?php\n\$string['bad id'] = 'Kept by the site';\n");
        localpack::write('en', 'core', ['course' => 'Training'] + localpack::read('en', 'core'));
        $this->assertSame('Kept by the site', localpack::read('en', 'core')['bad id']);
        localpack::write('en', 'core', []);
    }

    /**
     * Invalid string identifiers are not written.
     */
    public function test_invalid_identifier_is_skipped(): void {
        localpack::write('en', 'core', ['course' => 'Training', "x'] = 1; //" => 'bad']);
        $this->assertSame(['course' => 'Training'], localpack::read('en', 'core'));
    }

    /**
     * Language codes and components that could leave the directory are refused.
     *
     * @param string $lang Language code.
     * @param string $component Component.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_provider')]
    public function test_invalid_names_are_refused(string $lang, string $component): void {
        $this->expectException(\coding_exception::class);
        localpack::path($lang, $component);
    }

    /**
     * Invalid language codes and components.
     *
     * @return array
     */
    public static function invalid_provider(): array {
        return [
            'path in the language' => ['../en', 'core'],
            'empty language' => ['', 'core'],
            'path in the component' => ['en', '../core'],
            'empty component' => ['en', ''],
        ];
    }
}
