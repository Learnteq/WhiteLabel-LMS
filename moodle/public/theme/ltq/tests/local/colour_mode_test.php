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

namespace theme_ltq\local;

/**
 * Tests of the colour mode (US-E12-003): preference, cookie, takeover after login, migration.
 *
 * Each test runs with the own layer (5.1, 5.2) and, where the core has a colour mode, with the core layer.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(colour_mode::class)]
final class colour_mode_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/theme/ltq/lib.php');
        $this->resetAfterTest();
        if (class_exists('\theme_boost\colour_mode')) {
            set_config('enablecolourmodes', 1, 'theme_boost');
            set_config('defaultcolourmode', colour_mode::AUTO, 'theme_boost');
        }
    }

    #[\Override]
    protected function tearDown(): void {
        compat::override_for_testing(null);
        unset($_COOKIE[compat::OWN_COLOUR_PREFERENCE], $_COOKIE['theme_boost_colourmode']);
        parent::tearDown();
    }

    /**
     * Layers to test.
     *
     * @return array
     */
    public static function layer_provider(): array {
        return ['own layer' => [false], 'core layer' => [true]];
    }

    /**
     * Use a layer or skip when this core has no colour mode.
     *
     * @param bool $core Whether to use the core layer.
     */
    private function use_layer(bool $core): void {
        if ($core && !class_exists('\theme_boost\colour_mode')) {
            $this->markTestSkipped('No core colour mode in this version.');
        }
        compat::override_for_testing(['corecolourmode' => $core]);
    }

    /**
     * Store and read the preference; the current mode follows it.
     *
     * @param bool $core Whether to use the core layer.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('layer_provider')]
    public function test_store_and_read_preference(bool $core): void {
        $this->use_layer($core);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertNull(colour_mode::get_user_mode());
        $this->assertSame(colour_mode::AUTO, colour_mode::get_current_mode());
        colour_mode::set_user_mode(colour_mode::DARK);
        $this->assertSame(colour_mode::DARK, colour_mode::get_user_mode());
        $this->assertSame(colour_mode::DARK, get_user_preferences(compat::colour_preference(), null, $user->id));
        $this->assertSame(colour_mode::DARK, colour_mode::get_current_mode());
        $this->assertSame('dark', colour_mode::rendered_theme(colour_mode::get_current_mode()));
        $this->assertSame('light', colour_mode::rendered_theme(colour_mode::AUTO));
    }

    /**
     * Unknown modes are rejected.
     */
    public function test_invalid_mode_rejected(): void {
        $this->setAdminUser();
        $this->expectException(\InvalidArgumentException::class);
        colour_mode::set_user_mode('purple');
    }

    /**
     * Not logged in: the cookie decides, invalid cookie values are ignored (AK7).
     *
     * @param bool $core Whether to use the core layer.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('layer_provider')]
    public function test_browser_mode_for_visitors(bool $core): void {
        $this->use_layer($core);
        $this->setUser(null);
        $_COOKIE[compat::colour_preference()] = 'dark';
        $this->assertSame(colour_mode::DARK, colour_mode::get_browser_mode());
        $this->assertSame(colour_mode::DARK, colour_mode::get_current_mode());
        $_COOKIE[compat::colour_preference()] = '<script>';
        $this->assertNull(colour_mode::get_browser_mode());
        $this->assertSame(colour_mode::AUTO, colour_mode::get_current_mode());
    }

    /**
     * After login, the browser mode is taken over only without an existing preference (AK7).
     *
     * @param bool $core Whether to use the core layer.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('layer_provider')]
    public function test_adopt_browser_mode_after_login(bool $core): void {
        $this->use_layer($core);
        $_COOKIE[compat::colour_preference()] = 'dark';
        $new = $this->getDataGenerator()->create_user();
        $this->assertTrue(colour_mode::adopt_browser_mode((int) $new->id));
        $this->assertSame('dark', colour_mode::get_user_mode((int) $new->id));

        $existing = $this->getDataGenerator()->create_user();
        set_user_preference(compat::colour_preference(), 'light', $existing);
        $this->assertFalse(colour_mode::adopt_browser_mode((int) $existing->id));
        $this->assertSame('light', colour_mode::get_user_mode((int) $existing->id));
    }

    /**
     * After an upgrade to a core with colour mode, the own preference moves to the core preference once.
     */
    public function test_migration_to_core_preference(): void {
        $this->use_layer(true);
        $user = $this->getDataGenerator()->create_user();
        set_user_preference(compat::OWN_COLOUR_PREFERENCE, 'dark', $user);
        $this->assertTrue(colour_mode::migrate_own_preference((int) $user->id));
        $this->assertSame('dark', get_user_preferences('theme_boost_colourmode', null, $user->id));
        $this->assertNull(get_user_preferences(compat::OWN_COLOUR_PREFERENCE, null, $user->id));
        $this->assertFalse(colour_mode::migrate_own_preference((int) $user->id));

        // An existing core preference wins.
        $other = $this->getDataGenerator()->create_user();
        set_user_preference('theme_boost_colourmode', 'light', $other);
        set_user_preference(compat::OWN_COLOUR_PREFERENCE, 'dark', $other);
        colour_mode::migrate_own_preference((int) $other->id);
        $this->assertSame('light', get_user_preferences('theme_boost_colourmode', null, $other->id));
    }

    /**
     * The header toggle can be hidden by the admin (AK8); default is shown.
     */
    public function test_header_toggle_setting(): void {
        $this->assertTrue(colour_mode::header_toggle_enabled());
        set_config('headertoggle', 0, 'theme_ltq');
        $this->assertFalse(colour_mode::header_toggle_enabled());
    }

    /**
     * The preference is allowed for the web service of the core (AK5) on the own layer.
     */
    public function test_preference_definition(): void {
        $definition = \core_user::get_preference_definition(compat::OWN_COLOUR_PREFERENCE);
        $this->assertSame(colour_mode::MODES, $definition['choices']);
    }

    /**
     * Applies only to pages with theme_ltq.
     */
    public function test_applies_to_page(): void {
        global $PAGE;
        $PAGE->force_theme('boost');
        $this->assertFalse(colour_mode::applies_to_page());
        $PAGE = new \moodle_page();
        $PAGE->force_theme('ltq');
        $this->assertTrue(colour_mode::applies_to_page());
    }

    /**
     * While the core colour mode is switched off, the own preference stays and is not migrated; once it is
     * switched on, the preference is taken over (QA-T0.1.0-004).
     */
    public function test_own_preference_kept_while_core_mode_off(): void {
        if (!class_exists('\theme_boost\colour_mode')) {
            $this->markTestSkipped('No core colour mode in this version.');
        }
        set_config('enablecolourmodes', 0, 'theme_boost');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        colour_mode::set_user_mode(colour_mode::DARK);
        $this->assertSame('dark', get_user_preferences(compat::OWN_COLOUR_PREFERENCE));
        $this->assertSame(colour_mode::DARK, colour_mode::get_current_mode());
        $this->assertFalse(colour_mode::migrate_own_preference());

        set_config('enablecolourmodes', 1, 'theme_boost');
        $this->assertSame(colour_mode::DARK, colour_mode::get_current_mode());
        $this->assertSame('dark', get_user_preferences('theme_boost_colourmode'));
        $this->assertNull(get_user_preferences(compat::OWN_COLOUR_PREFERENCE));
    }

    /**
     * A one click choice needs the session key and a known mode (colourmode.php, QA-T0.1.0-014).
     */
    public function test_store_choice(): void {
        compat::override_for_testing(['corecolourmode' => false]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $_POST['sesskey'] = sesskey();
        try {
            colour_mode::store_choice('dark');
            $this->assertSame('dark', colour_mode::get_user_mode());
            try {
                colour_mode::store_choice('purple');
                $this->fail('Unknown mode accepted');
            } catch (\moodle_exception $e) {
                $this->assertSame('invalidparameter', $e->errorcode);
            }
            $_POST['sesskey'] = 'wrong';
            try {
                colour_mode::store_choice('light');
                $this->fail('Wrong session key accepted');
            } catch (\moodle_exception $e) {
                $this->assertSame('invalidsesskey', $e->errorcode);
            }
            unset($_POST['sesskey']);
            try {
                colour_mode::store_choice('light');
                $this->fail('Missing session key accepted');
            } catch (\moodle_exception $e) {
                $this->assertContains($e->errorcode, ['invalidsesskey', 'missingparam']);
            }
        } finally {
            unset($_POST['sesskey']);
        }
        $this->assertSame('dark', colour_mode::get_user_mode());
    }

    /**
     * Only local return URLs are followed (QA-T0.1.0-014).
     */
    public function test_return_url(): void {
        global $CFG;
        $default = new \moodle_url('/theme/ltq/colourmode.php');
        $this->assertSame($CFG->wwwroot . '/my/', colour_mode::return_url('/my/', $default)->out(false));
        $this->assertSame($default->out(false), colour_mode::return_url('https://evil.example/x', $default)->out(false));
        $this->assertSame($default->out(false), colour_mode::return_url('javascript:alert(1)', $default)->out(false));
        $this->assertSame($default->out(false), colour_mode::return_url('', $default)->out(false));
    }

    /**
     * The appearance page is added to the own preferences only, not for other users or guests (QA-T0.1.0-014).
     */
    public function test_navigation_user_settings(): void {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->force_theme('ltq');
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $build = function (\stdClass $target): \navigation_node {
            $node = \navigation_node::create('Preferences');
            theme_ltq_extend_navigation_user_settings(
                $node,
                $target,
                \context_user::instance($target->id),
                get_site(),
                \context_course::instance(SITEID)
            );
            return $node;
        };
        $this->setUser($user);
        $this->assertNotEmpty($build($user)->find('theme_ltq_appearance', \navigation_node::TYPE_SETTING));
        $this->assertEmpty($build($other)->find('theme_ltq_appearance', \navigation_node::TYPE_SETTING));
        $this->setGuestUser();
        $guest = guest_user();
        $this->assertEmpty($build($guest)->find('theme_ltq_appearance', \navigation_node::TYPE_SETTING));
    }
}
