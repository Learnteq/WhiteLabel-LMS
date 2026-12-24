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

namespace theme_ltq;

/**
 * Tests for the uninstallation of theme_ltq.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::xmldb_theme_ltq_uninstall
 */
final class uninstall_test extends \advanced_testcase {
    /**
     * The choices of the theme are removed, others stay.
     *
     * @return void
     */
    public function test_removes_only_own_preferences(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/theme/ltq/db/uninstall.php');
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        set_user_preference('theme_ltq_fontscale', '150', $user);
        set_user_preference('theme_ltq_colourmode', 'dark', $user);
        set_user_preference('theme_boost_colourmode', 'dark', $user);
        set_user_preference('themexltq_other', '1', $user);

        $this->assertTrue(xmldb_theme_ltq_uninstall());

        $names = $DB->get_fieldset_select('user_preferences', 'name', 'userid = ?', [$user->id]);
        $this->assertNotContains('theme_ltq_fontscale', $names);
        $this->assertNotContains('theme_ltq_colourmode', $names);
        $this->assertContains('theme_boost_colourmode', $names);
        $this->assertContains('themexltq_other', $names);
    }
}
