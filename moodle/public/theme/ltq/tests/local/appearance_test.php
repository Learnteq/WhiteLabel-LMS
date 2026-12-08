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
 * Tests of the personal appearance (US-E01-008, US-E18-008 AK1, US-E12-004 AK1, package 2d).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(appearance::class)]
final class appearance_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Without a choice the defaults apply and nothing is stored (AK2).
     */
    public function test_defaults(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertSame([
            appearance::PREF_FONTSCALE => '100',
            appearance::PREF_READABLEFONT => '0',
            appearance::PREF_MOTION => 'system',
        ], appearance::get());
        $this->assertSame([
            'data-ltq-fontscale' => '100',
            'data-ltq-font' => 'theme',
            'data-ltq-motion' => 'system',
        ], appearance::html_attributes());
        appearance::set(appearance::PREF_FONTSCALE, '100');
        $this->assertNull(get_user_preferences(appearance::PREF_FONTSCALE));
    }

    /**
     * Choices are user preferences, so they apply in every session and on every device (AK3).
     */
    public function test_set_and_get(): void {
        $user = $this->getDataGenerator()->create_user();
        appearance::set(appearance::PREF_FONTSCALE, '150', (int) $user->id);
        appearance::set(appearance::PREF_READABLEFONT, '1', (int) $user->id);
        appearance::set(appearance::PREF_MOTION, 'reduce', (int) $user->id);
        $this->assertSame('150', get_user_preferences(appearance::PREF_FONTSCALE, null, $user->id));
        $this->setUser($user);
        $this->assertSame([
            'data-ltq-fontscale' => '150',
            'data-ltq-font' => 'readable',
            'data-ltq-motion' => 'reduce',
        ], appearance::html_attributes());
        // Back to the default removes the preference.
        appearance::set(appearance::PREF_MOTION, 'system', (int) $user->id);
        $this->assertNull(get_user_preferences(appearance::PREF_MOTION, null, $user->id));
    }

    /**
     * Unknown values are refused and stored invalid values are ignored.
     */
    public function test_invalid(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        set_user_preference(appearance::PREF_FONTSCALE, '400');
        $this->assertSame('100', appearance::get()[appearance::PREF_FONTSCALE]);
        $this->expectException(\InvalidArgumentException::class);
        appearance::set(appearance::PREF_FONTSCALE, '200');
    }

    /**
     * Guests and people who are not logged in get the defaults.
     */
    public function test_guest(): void {
        $this->setGuestUser();
        $this->assertSame('100', appearance::get()[appearance::PREF_FONTSCALE]);
    }

    /**
     * The preferences are registered for the web service of the core, only for the current user.
     */
    public function test_user_preferences(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/ltq/lib.php');
        $definitions = theme_ltq_user_preferences();
        foreach ([appearance::PREF_FONTSCALE, appearance::PREF_READABLEFONT, appearance::PREF_MOTION] as $name) {
            $this->assertArrayHasKey($name, $definitions);
            $this->assertSame([\core_user::class, 'is_current_user'], $definitions[$name]['permissioncallback']);
        }
        $this->assertSame(appearance::FONTSCALES, $definitions[appearance::PREF_FONTSCALE]['choices']);
        $this->assertArrayHasKey(compat::OWN_COLOUR_PREFERENCE, $definitions);
    }

    /**
     * The tokens react to the attributes: text size, font and reduced motion (AK1, US-E18-008 AK1, US-E12-004 AK1).
     */
    public function test_scss_rules(): void {
        $base = file_get_contents(dirname(__DIR__, 2) . '/scss/ltq/_base.scss');
        $this->assertStringContainsString(':root[data-ltq-fontscale="125"]', $base);
        $this->assertStringContainsString(':root[data-ltq-fontscale="150"]', $base);
        $this->assertMatchesRegularExpression(
            '/:root\[data-ltq-font="readable"\] \{[^}]*--ltq-font-family-body: var\(--ltq-g-font-family-readable\)/',
            $base
        );
        $motion = file_get_contents(dirname(__DIR__, 2) . '/scss/ltq/_motion.scss');
        $this->assertStringContainsString(':root[data-ltq-motion="reduce"]', $motion);
        $this->assertStringContainsString('transition-duration: 0.01s', $motion);
        $this->assertContains('appearance', scss::partials());
    }
}
