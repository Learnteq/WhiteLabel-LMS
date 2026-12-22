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

namespace local_ltqterms\tests;

use local_ltqterms\local\compat;

/**
 * Common set-up of the tests of local_ltqterms: a frozen clock. The data directory with the local language pack and
 * the caches of the string manager are reset by the test framework after every test.
 *
 * @package    local_ltqterms
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class terms_testcase extends \advanced_testcase {
    /** @var int Frozen time of the tests (Monday, 7 December 2026, 08:00 UTC). */
    protected const NOW = 1796630400;

    /**
     * Reset the database and freeze the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(self::NOW);
        compat::override_for_testing(null);
    }

    /**
     * Remove the overrides of the feature detection.
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Write a customisation as an administrator would do it in the language customisation of the core.
     *
     * @param string $lang Language code.
     * @param string $component Normalised name of the component.
     * @param array $changes String id to text, null to remove a customisation.
     * @return void
     */
    protected function customise(string $lang, string $component, array $changes): void {
        $strings = \local_ltqterms\local\localpack::read($lang, $component);
        foreach ($changes as $stringid => $text) {
            if ($text === null) {
                unset($strings[$stringid]);
            } else {
                $strings[$stringid] = $text;
            }
        }
        \local_ltqterms\local\localpack::write($lang, $component, $strings);
        get_string_manager()->reset_caches();
    }
}
