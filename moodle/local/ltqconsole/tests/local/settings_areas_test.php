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

namespace local_ltqconsole\local;

use core_privacy\local\request\writer;
use local_ltqconsole\privacy\provider;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');

/**
 * Tests of the settings ordered by task and level of detail (US-E14-003).
 *
 * @package    local_ltqconsole
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(settings_areas::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class settings_areas_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $ADMIN;
        parent::setUp();
        $this->resetAfterTest();
        $ADMIN = null;
        $this->setAdminUser();
    }

    #[\Override]
    protected function tearDown(): void {
        global $ADMIN;
        // The administration tree belongs to the user who built it.
        $ADMIN = null;
        parent::tearDown();
    }

    /**
     * The settings of one group as the page shows them, by the name in the address of their link.
     *
     * @param string $area Area.
     * @param string $tier Level of detail.
     * @param string $group Group.
     * @return array[] Settings by short name; empty when the group is not shown.
     */
    private function group(string $area, string $tier, string $group): array {
        $settings = [];
        foreach (settings_areas::view($area, $tier)['groups'] as $shown) {
            if ($shown['id'] === $group) {
                foreach ($shown['settings'] as $setting) {
                    $settings[substr($setting['url'], strpos($setting['url'], '#admin-') + 7)] = $setting;
                }
            }
        }
        return $settings;
    }

    /**
     * One group as the page shows it.
     *
     * @param string $area Area.
     * @param string $tier Level of detail.
     * @param string $group Group.
     * @return array|null
     */
    private function group_data(string $area, string $tier, string $group): ?array {
        foreach (settings_areas::view($area, $tier)['groups'] as $shown) {
            if ($shown['id'] === $group) {
                return $shown;
            }
        }
        return null;
    }

    /**
     * The definition is consistent: known levels, every setting once, names for every area and group, and at most
     * ten settings per group at the first level (AK1).
     */
    public function test_definition(): void {
        $strings = get_string_manager();
        $areas = settings_areas::definition();
        $this->assertContains(settings_areas::DEFAULT_AREA, array_column($areas, 'id'));
        $this->assertSame(array_unique(array_column($areas, 'id')), array_column($areas, 'id'));
        $keys = [];
        $groups = [];
        foreach ($areas as $area) {
            $this->assertMatchesRegularExpression('/^[a-z]+$/', $area['id']);
            $this->assertTrue($strings->string_exists('area_' . $area['id'], 'local_ltqconsole'), $area['id']);
            $this->assertTrue($strings->string_exists('areadesc_' . $area['id'], 'local_ltqconsole'), $area['id']);
            $this->assertNotEmpty($area['groups']);
            foreach ($area['groups'] as $group) {
                $groups[] = $group['id'];
                $this->assertTrue($strings->string_exists('areagroup_' . $group['id'], 'local_ltqconsole'), $group['id']);
                $basic = 0;
                foreach ($group['settings'] as $setting) {
                    $keys[] = $setting['key'];
                    $this->assertMatchesRegularExpression('/^[a-z0-9_]+\|[a-zA-Z0-9_]+$/', $setting['key']);
                    $this->assertContains($setting['tier'], settings_areas::TIERS, $setting['key']);
                    $basic += $setting['tier'] === 'basic' ? 1 : 0;
                    if ($setting['description'] !== '') {
                        $this->assertTrue($strings->string_exists($setting['description'], 'local_ltqconsole'), $setting['key']);
                    }
                }
                $this->assertGreaterThan(0, $basic, $group['id']);
                $this->assertLessThanOrEqual(settings_areas::MAX_BASIC, $basic, $group['id']);
            }
        }
        $this->assertSame(array_unique($groups), $groups);
        $this->assertSame(array_unique($keys), $keys);
    }

    /**
     * Values of the comparison of a stored value with a default.
     *
     * @return array[]
     */
    public static function changed_provider(): array {
        return [
            'never stored' => [null, 8, false],
            'no default' => ['8', null, false],
            'number as text' => ['8', 8, false],
            'other number' => ['9', 8, true],
            'box off, default false' => ['0', false, false],
            'box on, default false' => ['1', false, true],
            'box on, default true' => ['1', true, false],
            'both empty' => ['', '', false],
            'empty against zero' => ['', 0, true],
            'whole float' => [2.0, 2, false],
            'same duration in other units' => [['v' => 120, 'u' => 60], ['v' => 2, 'u' => 3600], false],
            'other duration' => [['v' => 3, 'u' => 3600], ['v' => 2, 'u' => 3600], true],
            'list in other order' => [['b', 'a'], ['a', 'b'], false],
            'shorter list' => [['a'], ['a', 'b'], true],
            'boxes not ticked left out' => [['x' => 1], ['x' => 1, 'y' => 0], false],
            'one more box ticked' => [['x' => '1', 'y' => '1'], ['x' => 1, 'y' => 0], true],
            'nothing ticked' => [[], ['y' => 0], false],
        ];
    }

    /**
     * A value counts as changed only when it really differs from the default.
     *
     * @param mixed $current Stored value.
     * @param mixed $default Default.
     * @param bool $expected Whether it counts as changed.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('changed_provider')]
    public function test_is_changed($current, $default, bool $expected): void {
        $this->assertSame($expected, settings_areas::is_changed($current, $default));
    }

    /**
     * The default is put out in words: choices by their name, boxes as yes and no, durations as time.
     */
    public function test_default_text(): void {
        // The core takes the language of whoever is looking as default of the site language.
        $lang = new \admin_setting_configselect('lang', 'A', 'D', 'de', ['de' => 'Deutsch', 'en' => 'English']);
        $this->assertSame('en', settings_areas::default_value($lang));
        $this->assertSame('English', settings_areas::default_text($lang));

        $this->assertSame('8', settings_areas::default_text(new \admin_setting_configtext('ltqa', 'A', 'D', 8, PARAM_INT)));
        $this->assertSame(
            get_string('areasempty', 'local_ltqconsole'),
            settings_areas::default_text(new \admin_setting_configtext('ltqb', 'A', 'D', ''))
        );
        $this->assertSame(
            get_string('areasnodefault', 'local_ltqconsole'),
            settings_areas::default_text(new \admin_setting_configtext('ltqc', 'A', 'D', null))
        );
        $this->assertSame(get_string('no'), settings_areas::default_text(new \admin_setting_configcheckbox('ltqd', 'A', 'D', 0)));
        $this->assertSame(get_string('yes'), settings_areas::default_text(new \admin_setting_configcheckbox('ltqe', 'A', 'D', 1)));
        $choices = ['a' => 'Apples &amp; pears', 'b' => 'Bananas'];
        $this->assertSame(
            'Apples & pears',
            settings_areas::default_text(new \admin_setting_configselect('ltqf', 'A', 'D', 'a', $choices))
        );
        $this->assertSame(
            'Bananas',
            settings_areas::default_text(new \admin_setting_configmulticheckbox('ltqg', 'A', 'D', ['a' => 0, 'b' => 1], $choices))
        );
        $this->assertSame(
            get_string('areasnothing', 'local_ltqconsole'),
            settings_areas::default_text(new \admin_setting_configmulticheckbox('ltqh', 'A', 'D', [], $choices))
        );
        $duration = settings_areas::default_text(new \admin_setting_configduration('ltqi', 'A', 'D', 2 * HOURSECS));
        $this->assertStringContainsString('2', $duration);
        $this->assertStringNotContainsString('7200', $duration);
    }

    /**
     * Every setting of the first level exists on a site of the core, with a description and a default (AK1).
     * Settings of the own theme are left out: the theme is not installed where this plugin is tested alone.
     */
    public function test_basic_settings_exist_with_description_and_default(): void {
        $keys = [];
        foreach (settings_areas::definition() as $area) {
            foreach ($area['groups'] as $group) {
                foreach ($group['settings'] as $setting) {
                    if ($setting['tier'] === 'basic' && !str_starts_with($setting['key'], 'theme_ltq|')) {
                        $keys[] = $setting['key'];
                    }
                }
            }
        }
        // PHPUnit switches every log store off, and the page of a store that is off is hidden.
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        \core_plugin_manager::reset_caches();
        $found = settings_areas::locate($keys);
        $this->assertSame([], array_values(array_diff($keys, array_keys($found))));

        foreach (settings_areas::definition() as $area) {
            $view = settings_areas::view($area['id'], 'basic');
            $this->assertTrue($view['hasgroups'], $area['id']);
            foreach ($view['groups'] as $group) {
                $this->assertLessThanOrEqual(settings_areas::MAX_BASIC, count($group['settings']), $group['id']);
                foreach ($group['settings'] as $setting) {
                    $this->assertNotSame('', $setting['title'], $setting['url']);
                    $this->assertNotSame('', $setting['description'], $setting['url']);
                    $this->assertNotSame('', $setting['defaulttext'], $setting['url']);
                    $this->assertSame('', $setting['shortname'], $setting['url']);
                    $this->assertSame('', $setting['tierlabel'], $setting['url']);
                }
            }
        }
    }

    /**
     * Each level adds settings; the technical name appears at the last level only; the link leads to the setting.
     */
    public function test_levels(): void {
        $basic = $this->group('accounts', 'basic', 'passwordrules');
        $advanced = $this->group('accounts', 'advanced', 'passwordrules');
        $expert = $this->group('accounts', 'expert', 'passwordrules');
        $this->assertArrayHasKey('minpasswordlength', $basic);
        $this->assertArrayNotHasKey('lockoutthreshold', $basic);
        $this->assertArrayHasKey('lockoutthreshold', $advanced);
        $this->assertArrayNotHasKey('passwordreuselimit', $advanced);
        $this->assertArrayHasKey('passwordreuselimit', $expert);
        $this->assertGreaterThan(count($basic), count($advanced));
        $this->assertGreaterThan(count($advanced), count($expert));

        $this->assertSame(get_string('tier_advanced', 'local_ltqconsole'), $expert['lockoutthreshold']['tierlabel']);
        $this->assertSame('passwordreuselimit', $expert['passwordreuselimit']['shortname']);
        $this->assertSame('', $advanced['lockoutthreshold']['shortname']);
        $this->assertStringContainsString('/admin/settings.php?section=sitepolicies', $basic['minpasswordlength']['url']);
        $this->assertStringContainsString('ltqfocus=1', $basic['minpasswordlength']['url']);
        $this->assertStringEndsWith('#admin-minpasswordlength', $basic['minpasswordlength']['url']);

        // An unknown area or level shows the default area at the first level.
        $view = settings_areas::view('nonsense', 'nonsense');
        $this->assertSame(settings_areas::DEFAULT_AREA, $view['areaid']);
        $this->assertSame(['true', 'false', 'false'], array_column($view['tiers'], 'pressed'));
        $this->assertCount(1, array_filter(array_column($view['areas'], 'current')));
    }

    /**
     * A changed setting is marked; changed settings of a hidden level are counted in a hint (AK3).
     */
    public function test_changed_and_hidden(): void {
        // Start from the defaults, whatever the test site sets.
        $defaults = settings_areas::locate(['core|minpasswordlength', 'core|lockoutthreshold', 'core|passwordreuselimit']);
        foreach ($defaults as $item) {
            set_config($item['setting']->name, $item['setting']->get_defaultsetting());
        }
        $hidden = static function (string $tier): int {
            $count = 0;
            $rank = array_flip(settings_areas::TIERS);
            $all = [];
            foreach (settings_areas::view('accounts', 'expert')['groups'] as $group) {
                if ($group['id'] === 'passwordrules') {
                    $all = $group['settings'];
                }
            }
            $labels = ['' => 0];
            foreach (settings_areas::TIERS as $id) {
                $labels[get_string('tier_' . $id, 'local_ltqconsole')] = $rank[$id];
            }
            foreach ($all as $setting) {
                $count += $setting['changed'] && $labels[$setting['tierlabel']] > $rank[$tier] ? 1 : 0;
            }
            return $count;
        };
        $this->assertFalse($this->group('accounts', 'basic', 'passwordrules')['minpasswordlength']['changed']);
        $before = $hidden('basic');

        set_config('minpasswordlength', (int) $defaults['core|minpasswordlength']['setting']->get_defaultsetting() + 4);
        $setting = $this->group('accounts', 'basic', 'passwordrules')['minpasswordlength'];
        $this->assertTrue($setting['changed']);
        $this->assertSame(get_string('areaschanged', 'local_ltqconsole'), $setting['changedlabel']);
        $this->assertNotSame('', $this->group_data('accounts', 'basic', 'passwordrules')['changedtext']);
        $areas = array_column(settings_areas::view('language', 'basic')['areas'], null, 'id');
        $this->assertNotSame('', $areas['accounts']['changedtext']);

        // One changed setting at the last level.
        set_config('passwordreuselimit', 5);
        $this->assertSame($before + 1, $hidden('basic'));
        $expected = $before === 0
            ? get_string('areashiddenchangedone', 'local_ltqconsole')
            : get_string('areashiddenchanged', 'local_ltqconsole', $before + 1);
        $this->assertSame($expected, $this->group_data('accounts', 'basic', 'passwordrules')['hiddentext']);
        // A second one at the level between.
        set_config('lockoutthreshold', 5);
        $this->assertSame(
            get_string('areashiddenchanged', 'local_ltqconsole', $before + 2),
            $this->group_data('accounts', 'basic', 'passwordrules')['hiddentext']
        );
        // One level up the setting of the level between is shown, the one of the last level stays hidden.
        $this->assertTrue($this->group('accounts', 'advanced', 'passwordrules')['lockoutthreshold']['changed']);
        $this->assertNotSame('', $this->group_data('accounts', 'advanced', 'passwordrules')['hiddentext']);
        // At the last level nothing is hidden.
        $this->assertSame('', $this->group_data('accounts', 'expert', 'passwordrules')['hiddentext']);
        $this->assertTrue($this->group('accounts', 'expert', 'passwordrules')['passwordreuselimit']['changed']);

        // Back at the default the mark is gone, although the value is stored as text.
        set_config('minpasswordlength', (string) $defaults['core|minpasswordlength']['setting']->get_defaultsetting());
        $this->assertFalse($this->group('accounts', 'basic', 'passwordrules')['minpasswordlength']['changed']);
    }

    /**
     * The page compares values, it never puts them out.
     */
    public function test_values_are_not_shown(): void {
        set_config('supportemail', 'secret4711@example.com');
        set_config('allowemailaddresses', 'secret4711.example.com');
        foreach (settings_areas::definition() as $area) {
            $this->assertStringNotContainsString('4711', json_encode(settings_areas::view($area['id'], 'expert')));
        }
        $this->assertTrue($this->group('accounts', 'basic', 'accountcreation')['allowemailaddresses']['changed']);
        // A setting without default is never marked: there is nothing to compare with.
        $this->assertFalse($this->group('communication', 'basic', 'notifications')['supportemail']['changed']);
    }

    /**
     * The level of detail is kept per person (AK2).
     */
    public function test_tier_preference(): void {
        $this->assertSame('basic', settings_areas::tier());
        settings_areas::set_tier('expert');
        $this->assertSame('expert', settings_areas::tier());
        $this->assertSame('expert', get_user_preferences(settings_areas::PREFERENCE));
        settings_areas::set_tier('nonsense');
        $this->assertSame('expert', settings_areas::tier());

        $other = $this->getDataGenerator()->create_user();
        $this->setUser($other);
        $this->assertSame('basic', settings_areas::tier());
        set_user_preference(settings_areas::PREFERENCE, 'nonsense');
        $this->assertSame('basic', settings_areas::tier());
    }

    /**
     * Who may not configure the site sees no settings of the site.
     */
    public function test_only_what_the_user_may_open(): void {
        global $ADMIN, $DB;
        $user = $this->getDataGenerator()->create_user();
        role_assign($DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST), $user->id, SYSCONTEXTID);
        $ADMIN = null;
        $this->setUser($user);
        $this->assertFalse(has_capability('moodle/site:config', \context_system::instance()));

        $this->assertSame([], settings_areas::locate(['core|minpasswordlength', 'core|lang']));
        $view = settings_areas::view('accounts', 'expert');
        $this->assertFalse($view['hasgroups']);
        $this->assertSame([], $view['groups']);
        $this->assertSame([''], array_values(array_unique(array_column($view['areas'], 'changedtext'))));
    }

    /**
     * The level of detail is declared and exported as a preference of the person.
     */
    public function test_privacy(): void {
        global $USER;
        provider::export_user_preferences((int) $USER->id);
        $this->assertSame([], (array) writer::with_context(\context_system::instance())->get_user_preferences('local_ltqconsole'));

        settings_areas::set_tier('advanced');
        provider::export_user_preferences((int) $USER->id);
        $preferences = writer::with_context(\context_system::instance())->get_user_preferences('local_ltqconsole');
        $this->assertSame('advanced', $preferences->{settings_areas::PREFERENCE}->value);
        $this->assertStringContainsString(
            get_string('tier_advanced', 'local_ltqconsole'),
            $preferences->{settings_areas::PREFERENCE}->description
        );
    }
}
