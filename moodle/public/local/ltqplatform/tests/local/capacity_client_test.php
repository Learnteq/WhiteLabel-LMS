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

namespace local_ltqplatform\local;

use local_ltqplatform\tests\platform_testcase;
use local_ltqplatform\tests\test_transport;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/platform_testcase.php');

/**
 * Tests of the client of the capacity API ltq-capacity v1 and of the platform settings.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(capacity_client::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(platform::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(simulated_transport::class)]
final class capacity_client_test extends platform_testcase {
    /**
     * A registration record.
     *
     * @return \stdClass
     */
    private function record(): \stdClass {
        return (object) ['id' => 7, 'uuid' => '6f1c6a2e-1d7b-4c55-9c8e-2a3b4c5d6e7f', 'cmid' => 12345,
            'timestart' => 1803456000, 'duration' => 90, 'participants' => 450, 'userid' => 42, 'status' => 'requested'];
    }

    /**
     * The request carries exactly reference, start, duration and number, the instance id in the path and the token
     * in the header.
     */
    public function test_request_content(): void {
        $transport = $this->configure_planner();
        $result = capacity_client::reserve($this->record());
        $this->assertSame(reservations::STATUS_CONFIRMED, $result['status']);
        $request = $transport->requests[0];
        $this->assertSame([
            'reference' => '6f1c6a2e-1d7b-4c55-9c8e-2a3b4c5d6e7f',
            'start' => gmdate('Y-m-d\TH:i:s\Z', 1803456000),
            'durationMinutes' => 90,
            'participants' => 450,
        ], json_decode($request['body'], true));
        $this->assertStringNotContainsString('12345', $request['body']);
        $this->assertStringNotContainsString('"42"', $request['body']);
        $this->assertContains('Authorization: Bearer ' . self::TOKEN, $request['headers']);
        $this->assertStringContainsString('/v1/instances/' . self::INSTANCE . '/exam-reservations', $request['url']);
        $this->assertSame(5, capacity_client::TIMEOUT);
    }

    /**
     * Answers of the planner and their meaning.
     *
     * @param array $answer Answer.
     * @param string $status Expected state.
     * @param string $reason Expected reason.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('answer_provider')]
    public function test_answers(array $answer, string $status, string $reason): void {
        $this->configure_planner(new test_transport($answer));
        $result = capacity_client::reserve($this->record());
        $this->assertSame($status, $result['status']);
        $this->assertSame($reason, $result['reason']);
        if ($status !== reservations::STATUS_CONFIRMED) {
            $this->assertNull($result['remoteid']);
        }
    }

    /**
     * Answers.
     *
     * @return array
     */
    public static function answer_provider(): array {
        return [
            'confirmed' => [['status' => 201, 'body' => ['reservationId' => 'r-1', 'status' => 'confirmed']], 'confirmed', ''],
            'confirmed with bad id' => [['status' => 201, 'body' => ['reservationId' => 'r 1/2', 'status' => 'confirmed']],
                'unconfirmed', 'invalid'],
            'rejected quota' => [['status' => 409, 'body' => ['status' => 'rejected', 'maxParticipants' => 300,
                'earliestStart' => '2030-01-01T08:00:00Z', 'reason' => 'quota']], 'rejected', 'quota'],
            'rejected unknown reason' => [['status' => 409, 'body' => ['status' => 'rejected', 'reason' => 'other']],
                'rejected', 'capacity'],
            'token' => [['status' => 401, 'body' => ['status' => 'error', 'reason' => 'token']], 'unconfirmed', 'token'],
            'forbidden' => [['status' => 403], 'unconfirmed', 'token'],
            'timeout' => [['status' => 0], 'unconfirmed', 'unreachable'],
            'server error' => [['status' => 503], 'unconfirmed', 'invalid'],
            'no json' => [['status' => 201, 'body' => '<html>'], 'unconfirmed', 'invalid'],
        ];
    }

    /**
     * A refusal reports the largest number and the earliest start.
     */
    public function test_rejection_details(): void {
        $this->configure_planner(new test_transport(test_transport::rejected(250, '2030-01-01T08:00:00Z', 'capacity')));
        $result = capacity_client::reserve($this->record());
        $this->assertSame(250, $result['maxallowed']);
        $this->assertSame(strtotime('2030-01-01T08:00:00Z'), $result['earliest']);
    }

    /**
     * Cancellation uses DELETE on the reservation; a gone reservation counts as cancelled.
     */
    public function test_cancel(): void {
        $transport = $this->configure_planner(new test_transport(['status' => 204], ['status' => 404], ['status' => 500]));
        $this->assertTrue(capacity_client::cancel('res-1'));
        $this->assertTrue(capacity_client::cancel('res-2'));
        $this->assertFalse(capacity_client::cancel('res-3'));
        $this->assertFalse(capacity_client::cancel('../other'));
        $this->assertCount(3, $transport->requests);
        $this->assertSame('DELETE', $transport->requests[0]['method']);
        $this->assertStringEndsWith('/exam-reservations/res-1', $transport->requests[0]['url']);
    }

    /**
     * Without configuration nothing is sent.
     */
    public function test_not_configured(): void {
        $transport = new test_transport();
        capacity_client::set_transport_for_testing($transport);
        $this->assertFalse(platform::is_capacity_configured());
        $this->assertSame(reservations::STATUS_UNCONFIRMED, capacity_client::reserve($this->record())['status']);
        $this->assertFalse(capacity_client::cancel('res-1'));
        $this->assertSame([], $transport->requests);
    }

    /**
     * Settings are checked; the token is read from the first line of the file and never shown.
     */
    public function test_platform_settings(): void {
        $this->assertSame(platform::TOKEN_UNSET, platform::token_state());
        $this->assertSame(platform::DEFAULT_THRESHOLD, platform::threshold());
        $this->configure_planner();
        $this->assertTrue(platform::is_capacity_configured());
        $this->assertSame(platform::TOKEN_OK, platform::token_state());
        $this->assertSame(self::TOKEN, platform::read_token());
        $this->assertSame('https://planner.example.org/api', platform::capacity_url());
        $this->force('instanceid', 'not-a-uuid');
        $this->assertSame('', platform::instance_id());
        $this->assertFalse(platform::is_capacity_configured());
        $this->force('capacityapiurl', 'javascript:alert(1)');
        $this->assertSame('', platform::capacity_url());
        $this->force('portalurl', 'http://insecure.example.org');
        $this->assertSame('', platform::portal_url());
        $this->force('examthreshold', 'abc');
        $this->assertSame(platform::DEFAULT_THRESHOLD, platform::threshold());
        $dir = make_request_directory();
        file_put_contents($dir . '/token', "\n\n  second-token-0123456789  \nthird\n");
        $this->force('tokenfile', $dir . '/token');
        $this->assertSame('second-token-0123456789', platform::read_token());
        file_put_contents($dir . '/token', str_repeat('x', platform::MAX_TOKEN_FILE_SIZE + 1));
        $this->assertNull(platform::read_token());
    }

    /**
     * Only values forced in config.php take effect; a value stored in the database is ignored, and the planner is
     * only reached over HTTPS (QA-L0.1.0-004).
     */
    public function test_only_forced_https_settings(): void {
        global $CFG;
        $this->configure_planner();
        $this->assertTrue(platform::is_capacity_configured());
        $this->assertTrue(platform::is_forced('capacityapiurl'));
        // An administrator of the customer stores another address in the database: without effect.
        set_config('capacityapiurl', 'https://attacker.example.net', 'local_ltqplatform');
        $this->assertSame('https://planner.example.org/api', platform::capacity_url());
        unset($CFG->forced_plugin_settings['local_ltqplatform']['capacityapiurl']);
        $this->assertFalse(platform::is_forced('capacityapiurl'));
        $this->assertSame('', platform::capacity_url());
        $this->assertFalse(platform::is_capacity_configured());
        $this->assertSame(
            s(get_string('settings_notforced', 'local_ltqplatform')),
            platform::describe('capacityapiurl')
        );
        foreach (['instanceid', 'limits', 'notices', 'portalurl', 'examthreshold', 'examleadhours'] as $name) {
            unset($CFG->forced_plugin_settings['local_ltqplatform'][$name]);
            set_config($name, '1', 'local_ltqplatform');
            $this->assertSame('', platform::get($name), $name);
        }
        $this->assertSame(platform::DEFAULT_THRESHOLD, platform::threshold());
        // HTTP and addresses with credentials are refused.
        $this->force('capacityapiurl', 'http://planner.example.org');
        $this->assertSame('', platform::capacity_url());
        $this->assertSame(s(get_string('settings_invalid', 'local_ltqplatform')), platform::describe('capacityapiurl'));
        $this->force('capacityapiurl', 'https://user@planner.example.org');
        $this->assertSame('', platform::capacity_url());
        $this->force('capacityapiurl', 'https://planner.example.org');
        $this->assertStringContainsString('https://planner.example.org', platform::describe('capacityapiurl'));
        $this->assertStringNotContainsString(self::TOKEN, platform::describe('tokenfile'));
        $this->force('instanceid', self::INSTANCE);
        $this->assertTrue(platform::is_capacity_configured());
    }

    /**
     * The simulated planner of the Behat site answers like the contract.
     */
    public function test_simulated_transport(): void {
        $transport = new simulated_transport();
        $body = json_encode(capacity_client::payload($this->record()));
        $this->force('behatplanneranswer', 'confirm');
        $this->assertSame(201, $transport->send('POST', 'https://x', [], $body)['status']);
        $this->force('behatplanneranswer', 'reject');
        $answer = json_decode($transport->send('POST', 'https://x', [], $body)['body'], true);
        $this->assertSame(simulated_transport::MAX_PARTICIPANTS, $answer['maxParticipants']);
        $this->force('behatplanneranswer', 'unreachable');
        $this->assertSame(0, $transport->send('POST', 'https://x', [], $body)['status']);
    }
}
