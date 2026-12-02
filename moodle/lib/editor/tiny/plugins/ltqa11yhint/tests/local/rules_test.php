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

namespace tiny_ltqa11yhint\local;

/**
 * Tests of the activation of the check rules by the administration.
 *
 * @package    tiny_ltqa11yhint
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(rules::class)]
final class rules_test extends \advanced_testcase {
    /**
     * After the installation every rule is active; the default of the setting lists all rules.
     */
    public function test_defaults(): void {
        $this->resetAfterTest();
        $this->assertSame(
            ['imagealt', 'headings', 'contrast', 'mediacaptions', 'linktext', 'tableheaders'],
            rules::all()
        );
        $this->assertSame(rules::all(), rules::enabled());
        $this->assertSame(array_fill_keys(rules::all(), 1), rules::defaults());
        unset_config(rules::SETTING, 'tiny_ltqa11yhint');
        $this->assertSame(rules::all(), rules::enabled());
    }

    /**
     * The stored value of the admin setting is read in the order of the rules; unknown names are ignored and an
     * empty value switches every rule off.
     */
    public function test_stored_value(): void {
        $this->resetAfterTest();
        set_config(rules::SETTING, 'tableheaders, unknown,headings', 'tiny_ltqa11yhint');
        $this->assertSame([rules::HEADINGS, rules::TABLEHEADERS], rules::enabled());
        set_config(rules::SETTING, '', 'tiny_ltqa11yhint');
        $this->assertSame([], rules::enabled());
    }

    /**
     * Rules can be stored by scripts; unknown names are rejected.
     */
    public function test_set_enabled(): void {
        $this->resetAfterTest();
        rules::set_enabled([rules::LINKTEXT, rules::IMAGEALT]);
        $this->assertSame('imagealt,linktext', get_config('tiny_ltqa11yhint', rules::SETTING));
        $this->expectException(\coding_exception::class);
        rules::set_enabled(['nosuchrule']);
    }

    /**
     * The admin setting offers every rule with a title and stores the checked rules in the format that is read.
     */
    public function test_admin_setting(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        require_once($CFG->libdir . '/adminlib.php');
        $page = \admin_get_root(true, true)->locate('tiny_ltqa11yhint_settings');
        $this->assertInstanceOf(\admin_settingpage::class, $page);
        $setting = $page->settings->{'tiny_ltqa11yhintrules'};
        $this->assertInstanceOf(\admin_setting_configmulticheckbox::class, $setting);
        $setting->load_choices();
        $this->assertSame(rules::all(), array_keys($setting->choices));
        $this->assertSame('', $setting->write_setting(['contrast' => 1, 'headings' => 1, 'xx' => 0]));
        $this->assertSame([rules::HEADINGS, rules::CONTRAST], rules::enabled());
    }
}
