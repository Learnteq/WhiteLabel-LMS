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

namespace tool_ltqmetrics\local;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/metrics_setup.php');

/**
 * The output contains no personal data (P0, US-E23-001 AK4).
 *
 * @package    tool_ltqmetrics
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class personal_data_test extends \advanced_testcase {
    use \tool_ltqmetrics\metrics_setup;

    /**
     * Reset caches and overrides.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->reset_metrics();
    }

    /**
     * Reset overrides.
     */
    protected function tearDown(): void {
        $this->reset_metrics();
        parent::tearDown();
    }

    /**
     * Persons and courses with conspicuous values leave no trace in the output, the CLI JSON or the diagnostics.
     */
    public function test_no_personal_data_in_output(): void {
        global $DB, $PAGE;
        $generator = $this->getDataGenerator();
        $markers = [
            'Zacharias', 'Quellenbrunner', 'zq.marker@example.invalid', 'zqmarker', 'ZQ-4711-ID', 'Quellenstadt',
            '203.0.113.77', 'Geheimkurs Quellenbrunner', 'ZQGEHEIM', 'ZQ-KURS-ID', 'Quellenbrunner-Kategorie',
        ];
        $user = $generator->create_user([
            'firstname' => 'Zacharias',
            'lastname' => 'Quellenbrunner',
            'email' => 'zq.marker@example.invalid',
            'username' => 'zqmarker',
            'idnumber' => 'ZQ-4711-ID',
            'city' => 'Quellenstadt',
            'lastip' => '203.0.113.77',
        ]);
        $DB->set_field('user', 'lastaccess', time() - 60, ['id' => $user->id]);
        $category = $generator->create_category(['name' => 'Quellenbrunner-Kategorie']);
        $course = $generator->create_course([
            'fullname' => 'Geheimkurs Quellenbrunner',
            'shortname' => 'ZQGEHEIM',
            'idnumber' => 'ZQ-KURS-ID',
            'category' => $category->id,
        ]);
        $generator->enrol_user($user->id, $course->id);
        // An adhoc task of the person, its user id must not appear either.
        $task = new \core\task\asynchronous_backup_task();
        $task->set_userid($user->id);
        $task->set_custom_data(['marker' => 'Quellenbrunner']);
        \core\task\manager::queue_adhoc_task($task);

        $outputs = [];
        $outputs['endpoint'] = registry::render(true)['text'];
        $outputs['json'] = cli::run(['json' => true])['output'];
        $this->setAdminUser();
        $PAGE->set_url('/admin/tool/ltqmetrics/index.php');
        $result = registry::collect();
        $outputs['diagnostics'] = json_encode(
            (new \tool_ltqmetrics\output\diagnostics($result, time()))->export_for_template($PAGE->get_renderer('core'))
        );
        foreach ($outputs as $kind => $output) {
            foreach ($markers as $marker) {
                $this->assertStringNotContainsStringIgnoringCase($marker, $output, "{$marker} in {$kind}");
            }
            $this->assertDoesNotMatchRegularExpression('/(user|userid|email|username|course|courseid|ip)="/', $output, $kind);
        }
        // Counts are aggregated: the person only changes numbers.
        $this->assertMatchesRegularExpression('/^ltq_users_active\{window="1d"\} [0-9]+$/m', $outputs['endpoint']);
    }
}
