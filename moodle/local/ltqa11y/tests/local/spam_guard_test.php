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

namespace local_ltqa11y\local;

use local_ltqa11y\tests\a11y_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/a11y_testcase.php');

/**
 * Tests of the spam protection of the report form: signed token, minimum filling time, honeypot, arithmetic task and
 * rate limit per network address and per site.
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(spam_guard::class)]
final class spam_guard_test extends a11y_testcase {
    /**
     * The signing key is created once and is long enough.
     */
    public function test_secret(): void {
        $secret = spam_guard::ensure_secret();
        $this->assertSame(64, strlen($secret));
        $this->assertSame($secret, spam_guard::ensure_secret());
    }

    /**
     * Tokens are signed; a changed token is invalid.
     */
    public function test_token_signature(): void {
        $token = spam_guard::issue_token(1_800_000_000);
        $parts = spam_guard::parse_token($token);
        $this->assertSame(1_800_000_000, $parts['time']);
        $this->assertGreaterThanOrEqual(1, $parts['a']);
        $this->assertLessThanOrEqual(9, $parts['b']);
        $tampered = preg_replace('/^\d+/', '1700000000', $token);
        $this->assertNull(spam_guard::parse_token($tampered));
        $this->assertNull(spam_guard::parse_token('abc'));
        set_config('secret', str_repeat('b', 64), 'local_ltqa11y');
        $this->assertNull(spam_guard::parse_token($token));
    }

    /**
     * Honeypot, minimum filling time, age and arithmetic task.
     */
    public function test_check_submission(): void {
        $now = 1_800_000_000;
        $token = spam_guard::issue_token($now);
        $this->assertNull(spam_guard::check_submission($token, '', '', $now));
        $this->assertSame('error:spam', spam_guard::check_submission($token, 'https://spam.example', '', $now + 10));
        $this->assertSame('error:tokeninvalid', spam_guard::check_submission('x', '', '', $now));
        $this->assertSame('error:tokenexpired', spam_guard::check_submission($token, '', '', $now + spam_guard::MAX_AGE + 1));
        $this->assertSame('error:tokenexpired', spam_guard::check_submission($token, '', '', $now - 3600));

        unset_config('minfilltime', 'local_ltqa11y');
        $this->assertSame('error:toofast', spam_guard::check_submission($token, '', '', $now + 1));
        $this->assertNull(spam_guard::check_submission($token, '', '', $now + spam_guard::DEFAULT_MINTIME));

        set_config('mathchallenge', 1, 'local_ltqa11y');
        $parts = spam_guard::parse_token($token);
        $sum = (string) ($parts['a'] + $parts['b']);
        $this->assertSame('error:mathwrong', spam_guard::check_submission($token, '', '', $now + 10));
        $this->assertSame('error:mathwrong', spam_guard::check_submission($token, '', $sum . '1', $now + 10));
        $this->assertNull(spam_guard::check_submission($token, '', " {$sum} ", $now + 10));
        $this->assertTrue(spam_guard::math_enabled());
    }

    /**
     * The limit per network counts only the last hour and does not store the address; 0 switches it off. The site
     * limit no longer refuses reports (QA-Y0.1.0-001).
     */
    public function test_rate_limit(): void {
        $now = 1_800_000_000;
        set_config('ratelimitip', 2, 'local_ltqa11y');
        $this->assertNull(spam_guard::check_rate('192.0.2.1', $now));
        spam_guard::record('192.0.2.1', $now);
        spam_guard::record('192.0.2.1', $now + 1);
        $this->assertSame('error:ratelimit', spam_guard::check_rate('192.0.2.1', $now + 2));
        $this->assertNull(spam_guard::check_rate('192.0.2.2', $now + 2));
        $this->assertNull(spam_guard::check_rate('192.0.2.1', $now + spam_guard::WINDOW + 2));
        set_config('ratelimitip', 0, 'local_ltqa11y');
        $this->assertNull(spam_guard::check_rate('192.0.2.1', $now + 2));

        $this->mock_clock_with_frozen($now);
        set_config('ratelimitsite', 2, 'local_ltqa11y');
        report::create($this->report_data(), 0);
        $this->assertFalse(spam_guard::site_limit_reached($now));
        report::create($this->report_data(), 0);
        $this->assertTrue(spam_guard::site_limit_reached($now));
        $this->assertNull(spam_guard::check_rate('192.0.2.3', $now));
        $this->assertFalse(spam_guard::site_limit_reached($now + spam_guard::WINDOW + 1));
        $user = $this->getDataGenerator()->create_user();
        report::create($this->report_data(), (int) $user->id);
        $this->assertSame(2, spam_guard::count_site_reports($now));
    }

    /**
     * Addresses of one IPv6 /64 network count together; IPv4 addresses and IPv4 addresses mapped into IPv6 count
     * per address (QA-Y0.1.0-001).
     */
    public function test_ipv6_networks(): void {
        $this->assertSame('2001:db8:1:2::/64', spam_guard::network_of('2001:db8:1:2:aaaa:bbbb:cccc:dddd'));
        $this->assertSame('2001:db8:1:2::/64', spam_guard::network_of('2001:0db8:0001:0002::1'));
        $this->assertSame('192.0.2.7', spam_guard::network_of('::ffff:192.0.2.7'));
        $this->assertSame('192.0.2.7', spam_guard::network_of('192.0.2.7'));

        $now = 1_800_000_000;
        set_config('ratelimitip', 2, 'local_ltqa11y');
        $this->assertNull(spam_guard::admit(spam_guard::issue_token($now), '2001:db8:1:2::1', $now));
        $this->assertNull(spam_guard::admit(spam_guard::issue_token($now), '2001:db8:1:2:ffff::9', $now));
        $this->assertSame('error:ratelimit', spam_guard::admit(spam_guard::issue_token($now), '2001:db8:1:2:1234::5', $now));
        $this->assertNull(spam_guard::admit(spam_guard::issue_token($now), '2001:db8:1:3::1', $now));
    }

    /**
     * A token works for one report only; check_submission and admit refuse a used token (QA-Y0.1.0-001).
     */
    public function test_token_once(): void {
        $now = 1_800_000_000;
        $token = spam_guard::issue_token($now);
        $this->assertNull(spam_guard::check_submission($token, '', '', $now + 5));
        $this->assertNull(spam_guard::admit($token, '192.0.2.1', $now + 5));
        $this->assertSame('error:tokenused', spam_guard::check_submission($token, '', '', $now + 6));
        $this->assertSame('error:tokenused', spam_guard::admit($token, '192.0.2.9', $now + 6));
        $this->assertSame('error:tokeninvalid', spam_guard::admit('x', '192.0.2.9', $now + 6));
        compat::override_for_testing(['lock' => false]);
        $this->assertSame('error:ratelimit', spam_guard::admit(spam_guard::issue_token($now), '192.0.2.9', $now + 6));
    }

    /**
     * The error of the limit per network names the e-mail address of the published statement as a further way.
     */
    public function test_error_text(): void {
        $this->assertSame(get_string('error:ratelimit', 'local_ltqa11y'), spam_guard::error_text('error:ratelimit'));
        $this->publish_statement();
        $this->assertSame(
            get_string('error:ratelimitemail', 'local_ltqa11y', 'accessibility@example.org'),
            spam_guard::error_text('error:ratelimit')
        );
        $this->assertSame(get_string('error:spam', 'local_ltqa11y'), spam_guard::error_text('error:spam'));
    }
}
