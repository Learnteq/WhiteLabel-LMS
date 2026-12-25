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

namespace tool_ltqpresets\output;

use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\preset;
use tool_ltqpresets\local\settings_index;

/**
 * Tests of the output helpers: escaping of preset names (QA-P0.1.0-002) and readable values in the log
 * (QA-P0.1.0-019).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(ui::class)]
final class ui_test extends \advanced_testcase {
    /** @var string Name with markup, as an attacker would choose it. */
    private const NAME = '<img src=x onerror=alert(1)><b>X</b>';

    /**
     * Captions, column headers and cells show preset names as text.
     *
     * @return void
     */
    public function test_names_are_escaped(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $plan = ui::plan_table([[
            'kind' => 'setting', 'target' => 'core/enablegravatar', 'label' => self::NAME, 'current' => '1', 'new' => '0',
            'currentdisplay' => self::NAME, 'newdisplay' => 'No', 'status' => engine::STATUS_CHANGE, 'reason' => '',
            'reasontext' => self::NAME, 'note' => self::NAME, 'warning' => self::NAME,
        ]], get_string('plan_caption', 'tool_ltqpresets', self::NAME));
        $compare = ui::compare_table(
            [['kind' => 'setting', 'target' => 'core/x', 'a' => self::NAME, 'b' => null, 'status' => 'onlya']],
            self::NAME,
            self::NAME
        );
        $preset = preset::from_json(json_encode(['schemaVersion' => '1.0.0',
            'preset' => ['id' => 'xss', 'name' => self::NAME, 'version' => '1.0.0']]), preset::ORIGIN_IMPORTED);
        $presets = ui::presets_table([$preset]);
        foreach ([$plan, $compare, $presets] as $html) {
            $this->assertStringNotContainsString('<img', $html);
            $this->assertStringNotContainsString('<b>X', $html);
            $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        }
        // The region label is escaped once by the attribute writer, not twice.
        $this->assertStringContainsString('aria-label="Planned changes of &lt;img', $plan);
        $this->assertStringNotContainsString('&amp;lt;', $plan);
    }

    /**
     * The scroll region contains the absolutely positioned screen reader texts of the action links, so that they
     * do not widen the page on narrow screens.
     *
     * @return void
     */
    public function test_scroll_region_contains_positioned_texts(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $preset = preset::from_json(json_encode(['schemaVersion' => '1.0.0',
            'preset' => ['id' => 'narrow', 'name' => 'Narrow', 'version' => '1.0.0']]), preset::ORIGIN_IMPORTED);
        $this->assertStringContainsString('class="table-responsive position-relative"', ui::presets_table([$preset]));
    }

    /**
     * The log shows the visible name of a setting and the readable value with the stored value in small print.
     *
     * @return void
     */
    public function test_changes_table_is_readable(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $changes = [
            (object) ['kind' => 'setting', 'target' => 'core/enablegravatar', 'oldvalue' => '1', 'newvalue' => '0',
                'result' => 'applied', 'reason' => null],
            (object) ['kind' => 'setting', 'target' => 'core/removedsetting', 'oldvalue' => '4', 'newvalue' => '1',
                'result' => 'applied', 'reason' => null],
            (object) ['kind' => 'plugin', 'target' => 'filter_mathjaxloader', 'oldvalue' => '-1', 'newvalue' => '0',
                'result' => 'applied', 'reason' => null],
            (object) ['kind' => 'setting', 'target' => 'core/smtppass', 'oldvalue' => '[protected]',
                'newvalue' => '[protected]', 'result' => 'applied', 'reason' => null],
        ];
        $html = ui::changes_table($changes, new settings_index());
        $label = settings_index::label((new settings_index())->get('core', 'enablegravatar'), 'core/enablegravatar');
        $this->assertStringContainsString(s($label), $html);
        $this->assertStringContainsString(get_string('yes'), $html);
        $this->assertStringContainsString('core/removedsetting', $html);
        $this->assertStringContainsString(get_string('value_filteroff', 'tool_ltqpresets'), $html);
        $this->assertStringContainsString(s(get_string('value_protected', 'tool_ltqpresets')), $html);
    }
}
