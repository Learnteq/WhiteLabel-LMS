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
 * Tests of the terminology sets.
 *
 * @package    local_ltqterms
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(sets::class)]
final class sets_test extends terms_testcase {
    /**
     * Every set is maintained for German and English with the same strings (AK3), has search words for both and a
     * title and a description.
     */
    public function test_sets_are_complete(): void {
        $stringman = get_string_manager();
        $this->assertNotEmpty(sets::all());
        foreach (sets::all() as $name => $definition) {
            $this->assertEqualsCanonicalizing(sets::LANGUAGES, array_keys($definition['strings']), $name);
            $this->assertEqualsCanonicalizing(sets::LANGUAGES, array_keys($definition['keywords']), $name);
            $reference = null;
            foreach (sets::LANGUAGES as $lang) {
                $ids = [];
                foreach ($definition['strings'][$lang] as $component => $strings) {
                    foreach ($strings as $stringid => $text) {
                        $this->assertNotSame('', trim($text), "$name $lang $stringid");
                        $ids[] = $component . '/' . $stringid;
                    }
                }
                sort($ids);
                $reference ??= $ids;
                $this->assertSame($reference, $ids, "$name $lang");
                $this->assertNotEmpty($definition['keywords'][$lang]);
                foreach ($definition['keywords'][$lang] as $keyword) {
                    $this->assertSame(mb_strtolower($keyword), $keyword);
                }
                $this->assertSame(count($ids), sets::count($definition, $lang));
            }
            $this->assertTrue($stringman->string_exists('set_' . $name, 'local_ltqterms'));
            $this->assertTrue($stringman->string_exists('set_' . $name . '_desc', 'local_ltqterms'));
        }
    }

    /**
     * Every string of every set exists in this version of the core.
     */
    public function test_strings_exist_in_the_core(): void {
        $stringman = get_string_manager();
        foreach (sets::all() as $name => $definition) {
            foreach ($definition['strings']['en'] as $component => $strings) {
                foreach (array_keys($strings) as $stringid) {
                    $this->assertTrue($stringman->string_exists($stringid, $component), "$name $component $stringid");
                }
            }
        }
    }

    /**
     * An unknown set is refused.
     */
    public function test_unknown_set(): void {
        try {
            sets::get('nosuchset');
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('unknownset', $e->errorcode);
        }
    }
}
