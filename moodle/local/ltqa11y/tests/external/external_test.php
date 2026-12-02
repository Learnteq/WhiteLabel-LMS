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

namespace local_ltqa11y\external;

use core_external\external_api;
use local_ltqa11y\local\compat;
use local_ltqa11y\local\report;
use local_ltqa11y\local\spam_guard;
use local_ltqa11y\tests\a11y_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/a11y_testcase.php');

/**
 * Tests of the web services local_ltqa11y_submit_report (without login) and local_ltqa11y_update_report.
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(submit_report::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(update_report::class)]
final class external_test extends a11y_testcase {
    /**
     * Call submit_report.
     *
     * @param array $params Parameters.
     * @return array
     */
    private function submit(array $params): array {
        $result = submit_report::execute(...($params + [
            'token' => spam_guard::issue_token(),
            'description' => 'The menu cannot be used with the keyboard.',
        ]));
        return external_api::clean_returnvalue(submit_report::execute_returns(), $result);
    }

    /**
     * A person without login can report; the protection of the form applies.
     */
    public function test_submit_without_login(): void {
        global $CFG;
        $this->setUser(0);
        $result = $this->submit(['page' => $CFG->wwwroot . '/my/', 'pagetype' => 'my-index']);
        $created = \local_ltqa11y\local\report::search('', 0, 1)['items'][0];
        $this->assertSame($created->reference, $result['reference']);
        $this->assertSame(0, (int) $created->userid);
        $this->assertSame($CFG->wwwroot . '/my/', $created->url);

        foreach (
            [
            ['website' => 'filled'],
            ['token' => 'invalid'],
            ] as $params
        ) {
            try {
                $this->submit($params);
                $this->fail('The report must be rejected.');
            } catch (\moodle_exception $e) {
                $this->assertSame('reportrejected', $e->errorcode);
            }
        }
        foreach ([['page' => 'https://evil.example/'], ['contactemail' => 'pat@example.org']] as $params) {
            try {
                $this->submit($params);
                $this->fail('The report must be rejected.');
            } catch (\invalid_parameter_exception $e) {
                $this->assertInstanceOf(\invalid_parameter_exception::class, $e);
            }
        }
        $this->submit(['contactemail' => 'pat@example.org', 'consent' => true]);
        $this->assertSame(2, report::search('', 0, 10)['total']);
    }

    /**
     * The rate limit per network address applies to the web service.
     */
    public function test_submit_rate_limit(): void {
        set_config('ratelimitip', 1, 'local_ltqa11y');
        $this->setUser(0);
        $this->submit([]);
        $this->expectExceptionMessage(get_string('limitreached', 'local_ltqa11y'));
        $this->submit([]);
    }

    /**
     * A token of the web service works once, also without a session (QA-Y0.1.0-001).
     */
    public function test_submit_token_once(): void {
        $this->setUser(0);
        $token = spam_guard::issue_token();
        $this->submit(['token' => $token]);
        try {
            $this->submit(['token' => $token]);
            $this->fail('A used token must be rejected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('reportrejected', $e->errorcode);
        }
        $this->assertSame(1, report::search('', 0, 10)['total']);
    }

    /**
     * With the feature off nothing is accepted.
     */
    public function test_feature_off(): void {
        compat::override_for_testing(['feature' => false]);
        $this->expectExceptionMessage(get_string('featuredisabled', 'local_ltqa11y'));
        $this->submit([]);
    }

    /**
     * Only persons with the capability can handle reports.
     */
    public function test_update_report(): void {
        $created = report::create($this->report_data(), 0);
        $manager = $this->create_manager();
        $this->setUser($manager);
        $result = external_api::clean_returnvalue(
            update_report::execute_returns(),
            update_report::execute((int) $created->id, report::STATUS_RESOLVED, 'Fixed.', true)
        );
        $this->assertSame('resolved', $result['status']);
        $this->assertGreaterThan(0, $result['timeresolved']);

        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        update_report::execute((int) $created->id, report::STATUS_NEW);
    }
}
