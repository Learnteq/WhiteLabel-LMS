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

namespace local_ltqpaths\external;

use core_external\external_api;
use local_ltqpaths\local\hook_callbacks;
use local_ltqpaths\local\sequencer;
use local_ltqpaths\tests\paths_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/paths_testcase.php');

/**
 * Tests of the external function local_ltqpaths_apply_sequence (US-E07-004).
 *
 * @package    local_ltqpaths
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(apply_sequence::class)]
final class apply_sequence_test extends paths_testcase {
    /**
     * Call the function and clean the result like the web service layer.
     *
     * @param mixed ...$args Arguments.
     * @return array
     */
    private function call(...$args): array {
        return external_api::clean_returnvalue(
            apply_sequence::execute_returns(),
            apply_sequence::execute(...$args)
        );
    }

    /**
     * A teacher sets the path; other restrictions stay without the confirmation and are replaced with it (AK1, AK2).
     */
    public function test_execute(): void {
        $course = $this->course();
        $one = $this->page($course, 'One');
        $two = $this->page($course, 'Two', true, ['availability' => $this->date_restriction()]);
        $three = $this->page($course, 'Three');
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));

        $this->assertSame(['set' => 1, 'replaced' => 0, 'kept' => 1, 'unchanged' => 0], $this->call((int) $course->id));
        $this->assertSame($this->date_restriction(), $this->availability($two));
        $this->assertSame(sequencer::condition((int) $two->cmid), $this->availability($three));

        $this->assertSame(
            ['set' => 0, 'replaced' => 1, 'kept' => 0, 'unchanged' => 1],
            $this->call((int) $course->id, true)
        );
        $this->assertSame(sequencer::condition((int) $one->cmid), $this->availability($two));
    }

    /**
     * Participants and teachers without editing rights are refused and nothing changes.
     *
     * @param string $role Short name of the role.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('refused_provider')]
    public function test_refused(string $role): void {
        $course = $this->course();
        $this->page($course, 'One');
        $two = $this->page($course, 'Two');
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, $role));

        try {
            $this->call((int) $course->id);
            $this->fail('Exception expected');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $this->assertNull($this->availability($two));
    }

    /**
     * Roles without access.
     *
     * @return array
     */
    public static function refused_provider(): array {
        return [
            'participant' => ['student'],
            'teacher without editing rights' => ['teacher'],
        ];
    }

    /**
     * A person who is not in the course cannot reach it.
     */
    public function test_not_enrolled(): void {
        $course = $this->course();
        $this->page($course, 'One');
        $two = $this->page($course, 'Two');
        $this->setUser($this->getDataGenerator()->create_user());

        try {
            $this->call((int) $course->id);
            $this->fail('Exception expected');
        } catch (\require_login_exception $e) {
            $this->assertNull($this->availability($two));
        }
    }

    /**
     * With the feature switched off the function is refused.
     */
    public function test_feature_switched_off(): void {
        $course = $this->course();
        $this->page($course, 'One');
        $two = $this->page($course, 'Two');
        $this->setAdminUser();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);

        try {
            $this->call((int) $course->id);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
        $this->assertNull($this->availability($two));
    }

    /**
     * A course that is not ready is named, not half changed.
     */
    public function test_course_not_ready(): void {
        $course = $this->course(['enablecompletion' => 0]);
        $this->page($course, 'One', false);
        $this->page($course, 'Two', false);
        $this->setAdminUser();

        try {
            $this->call((int) $course->id);
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('problem_completion', $e->errorcode);
        }
    }
}
