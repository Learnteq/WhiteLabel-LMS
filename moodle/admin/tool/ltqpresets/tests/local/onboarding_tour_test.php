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

/**
 * Tests of the onboarding tour (US-E01-005).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_ltqpresets\local;

use tool_usertours\helper;
use tool_usertours\manager;
use tool_usertours\tour;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/presets_setup.php');

/**
 * Tests of the onboarding tour: import, texts, position, repetition and feature flag (US-E01-005).
 *
 * Keyboard and screen reader handling (AK3) belong to tool_usertours; the tests only check the backdrop, which the
 * core needs to keep the focus inside a step.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(onboarding_tour::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(onboarding_filter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class onboarding_tour_test extends \advanced_testcase {
    use \tool_ltqpresets\presets_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        onboarding_tour::install();
    }

    #[\Override]
    protected function tearDown(): void {
        $this->reset_presets_state();
        parent::tearDown();
    }

    /**
     * The tour of this plugin among the tours of the dashboard, null if it does not match.
     *
     * @return tour|null
     */
    private function dashboard_tour(): ?tour {
        foreach (manager::get_matching_tours(new \moodle_url('/my/index.php')) as $tour) {
            if ($tour->get_config(onboarding_tour::MARKER) !== null) {
                return $tour;
            }
        }
        return null;
    }

    /**
     * At most five steps with a backdrop, texts of this plugin, first place on the dashboard only (AK1).
     *
     * @return void
     */
    public function test_tour_on_dashboard(): void {
        $tour = $this->dashboard_tour();
        $this->assertNotNull($tour);
        $this->assertSame(0, (int) $tour->get_sortorder());
        $this->assertGreaterThan(0, $tour->count_steps());
        $this->assertLessThanOrEqual(5, $tour->count_steps());
        $this->assertNotEmpty($tour->get_config('backdrop'));
        $strings = [$tour->get_name(), $tour->get_description()];
        foreach ($tour->get_steps() as $step) {
            array_push($strings, $step->get_title(), $step->get_content());
        }
        foreach ($strings as $string) {
            $this->assertStringEndsWith(',tool_ltqpresets', $string);
            $this->assertNotSame($string, helper::get_string_from_input($string), $string);
        }
        foreach (manager::get_matching_tours(new \moodle_url('/my/courses.php')) as $other) {
            $this->assertNull($other->get_config(onboarding_tour::MARKER));
        }
    }

    /**
     * The tour starts once and can be started again (AK2).
     *
     * @return void
     */
    public function test_shown_once_and_on_request(): void {
        $tour = $this->dashboard_tour();
        $this->assertTrue($tour->should_show_for_user());
        $this->waitForSecond();
        $tour->mark_user_completed();
        $this->assertFalse($tour->should_show_for_user());
        $this->waitForSecond();
        $tour->request_user_reset();
        $this->assertTrue($tour->should_show_for_user());
    }

    /**
     * A second installation adds nothing, removing deletes the tour.
     *
     * @return void
     */
    public function test_install_is_idempotent_and_removable(): void {
        onboarding_tour::install();
        $this->assertCount(1, onboarding_tour::find());
        onboarding_tour::remove();
        $this->assertSame([], onboarding_tour::find());
    }

    /**
     * With the flag off the tour does not match, with the flag on it does again (AK4).
     *
     * @return void
     */
    public function test_feature_flag(): void {
        $this->require_console();
        $context = \context_system::instance();
        $this->assertTrue(\local_ltqconsole\api\features::enabled(onboarding_tour::FEATURE));
        \local_ltqconsole\api\features::set_state(onboarding_tour::FEATURE, $context, false);
        $this->assertNull($this->dashboard_tour());
        \local_ltqconsole\api\features::set_state(onboarding_tour::FEATURE, $context, true);
        $this->assertNotNull($this->dashboard_tour());
    }

    /**
     * Without the control console the tour is shown.
     *
     * @return void
     */
    public function test_without_console(): void {
        compat::override_for_testing(['console' => false]);
        $this->assertNotNull($this->dashboard_tour());
    }
}
