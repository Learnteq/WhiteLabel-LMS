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

namespace factor_ltqrecovery\local;

use factor_ltqrecovery\tests\recovery_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/recovery_testcase.php');

/**
 * Tests of the generation, storage and verification of recovery codes.
 *
 * @package    factor_ltqrecovery
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(code_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(notifier::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\factor_ltqrecovery\event\codes_generated::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\factor_ltqrecovery\event\code_used::class)]
final class code_manager_test extends recovery_testcase {
    /**
     * Codes have at least 50 bits of entropy, a readable format without characters that are easily confused and are
     * different from each other.
     */
    public function test_format_and_entropy(): void {
        $this->assertGreaterThanOrEqual(50, code_manager::entropy_bits());
        foreach (['0', '1', 'I', 'L', 'O'] as $confusable) {
            $this->assertStringNotContainsString($confusable, code_manager::ALPHABET);
        }
        $codes = [];
        for ($i = 0; $i < 500; $i++) {
            $code = code_manager::generate_code();
            $this->assertMatchesRegularExpression('/^[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/', $code);
            $codes[$code] = true;
        }
        $this->assertCount(500, $codes);
    }

    /**
     * Entered codes are normalised; the version for screen readers separates every character.
     */
    public function test_normalise_and_spell(): void {
        $this->assertSame('7KQM2WXRH9TD', code_manager::normalise(' 7kqm 2wxr-h9td '));
        $this->assertSame('7KQM-2WXR-H9TD', code_manager::format('7kqm2wxrh9td'));
        $this->assertSame('7 K Q M, 2 W X R, H 9 T D', code_manager::spell('7KQM-2WXR-H9TD'));
        $this->assertTrue(code_manager::is_well_formed('7KQM2WXRH9TD'));
        $this->assertFalse(code_manager::is_well_formed('7KQM2WXRH9T0'));
        $this->assertFalse(code_manager::is_well_formed('7KQM2WXRH9T'));
    }

    /**
     * Without a renewed confirmation no codes are generated.
     */
    public function test_generation_requires_confirmation(): void {
        global $USER;
        try {
            code_manager::regenerate($USER);
            $this->fail('Codes were generated without confirmation.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:notconfirmed', $e->errorcode);
        }
        $this->assertSame(0, code_manager::count_total((int) $USER->id));

        // A confirmation is valid once and only for a short time.
        reauth::confirm($USER);
        $this->assertCount(10, code_manager::regenerate($USER));
        $this->expectException(\moodle_exception::class);
        code_manager::regenerate($USER);
    }

    /**
     * Codes are only a replacement: without another active factor with input there is no generation.
     */
    public function test_generation_requires_other_factor(): void {
        // The email factor of the core counts as another factor for everybody with an address when it is enabled.
        set_config('enabled', 0, 'factor_email');
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($other);
        $this->assertFalse(code_manager::can_generate($other));
        reauth::confirm($other);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error:nootherfactor', 'factor_ltqrecovery'));
        code_manager::regenerate($other);
    }

    /**
     * The database holds only bcrypt hashes, one row per code with label and revoked flag; no plain code appears in
     * any column.
     */
    public function test_only_hashes_are_stored(): void {
        global $DB, $USER;
        $codes = $this->generate();
        $this->assertCount(code_manager::DEFAULT_COUNT, $codes);
        $rows = array_values(code_manager::get_records((int) $USER->id));
        $this->assertCount(10, $rows);
        $dump = json_encode($DB->get_records('tool_mfa')) . json_encode($DB->get_records('tool_mfa_secrets'));
        foreach ($codes as $index => $code) {
            $this->assertStringNotContainsString($code, $dump);
            $this->assertStringNotContainsString(code_manager::normalise($code), $dump);
            $this->assertStringStartsWith('$2y$10$', $rows[$index]->secret);
            $this->assertTrue(password_verify(code_manager::normalise($code), $rows[$index]->secret));
            $this->assertSame('0', (string) $rows[$index]->revoked);
            $this->assertSame(get_string('codelabel', 'factor_ltqrecovery', $index + 1), $rows[$index]->label);
        }
    }

    /**
     * The number of codes follows the setting within its limits.
     */
    public function test_code_count_setting(): void {
        set_config('codecount', 6, 'factor_ltqrecovery');
        $this->assertCount(6, $this->generate());
        set_config('codecount', 50, 'factor_ltqrecovery');
        $this->assertSame(code_manager::MAX_COUNT, code_manager::get_code_count());
        set_config('codecount', 1, 'factor_ltqrecovery');
        $this->assertSame(code_manager::MIN_COUNT, code_manager::get_code_count());
    }

    /**
     * A new set makes all earlier codes invalid and keeps the lock counter of tool_mfa.
     */
    public function test_regeneration_revokes_old_codes(): void {
        global $DB, $USER;
        $old = $this->generate();
        $DB->set_field('tool_mfa', 'lockcounter', 4, ['userid' => $USER->id, 'factor' => code_manager::FACTOR]);
        $new = $this->generate();
        $this->assertEmpty(array_intersect($old, $new));
        $this->assertSame(10, code_manager::count_total((int) $USER->id));
        foreach ($old as $code) {
            $this->assertNull(code_manager::verify_and_consume($USER, $code));
        }
        $this->assertSame(['4'], array_values(array_unique(array_map('strval', $DB->get_fieldset_select(
            'tool_mfa',
            'lockcounter',
            'userid = ? AND factor = ?',
            [$USER->id, code_manager::FACTOR]
        )))));
        $this->assertSame(9, code_manager::verify_and_consume($USER, $new[3]));
    }

    /**
     * Every code works exactly once, also in another notation; the used row is marked as revoked with the time.
     */
    public function test_code_works_once(): void {
        global $DB, $USER;
        $codes = $this->generate();
        $entered = strtolower(str_replace('-', ' ', $codes[2]));
        $this->assertSame(9, code_manager::verify_and_consume($USER, $entered));
        $this->assertNull(code_manager::verify_and_consume($USER, $codes[2]));
        $used = $DB->get_record('tool_mfa', ['userid' => $USER->id, 'factor' => code_manager::FACTOR, 'revoked' => 1]);
        $this->assertGreaterThan(0, (int) $used->lastverified);
        $this->assertSame(9, code_manager::count_remaining((int) $USER->id));
        $this->assertSame(8, code_manager::verify_and_consume($USER, $codes[0]));
    }

    /**
     * Codes of another person do not work, and wrong or malformed input is refused.
     */
    public function test_wrong_codes(): void {
        global $USER;
        $codes = $this->generate();
        $this->assertNull(code_manager::verify_and_consume($USER, 'AAAA-BBBB-CCCC'));
        $this->assertNull(code_manager::verify_and_consume($USER, ''));
        $this->assertNull(code_manager::verify_and_consume($USER, 'not a code'));
        $other = $this->getDataGenerator()->create_user();
        $this->assertNull(code_manager::verify_and_consume($other, $codes[0]));
        $this->assertSame(10, code_manager::count_remaining((int) $USER->id));
    }

    /**
     * The check has a constant effort: the same number of hash checks for the first, the last, a wrong and a
     * malformed code and with fewer remaining codes.
     */
    public function test_constant_effort(): void {
        global $USER;
        $codes = $this->generate();
        $expected = code_manager::get_code_count();
        code_manager::verify_and_consume($USER, $codes[0]);
        $this->assertSame($expected, code_manager::get_last_check_count());
        code_manager::verify_and_consume($USER, $codes[9]);
        $this->assertSame($expected, code_manager::get_last_check_count());
        code_manager::verify_and_consume($USER, 'AAAA-BBBB-CCCC');
        $this->assertSame($expected, code_manager::get_last_check_count());
        code_manager::verify_and_consume($USER, 'x');
        $this->assertSame($expected, code_manager::get_last_check_count());
        $nobody = $this->getDataGenerator()->create_user();
        code_manager::verify_and_consume($nobody, 'AAAA-BBBB-CCCC');
        $this->assertSame($expected, code_manager::get_last_check_count());
    }

    /**
     * The events name only numbers, never a code or a hash.
     */
    public function test_events_without_codes(): void {
        global $DB, $USER;
        $sink = $this->redirectEvents();
        $codes = $this->generate();
        code_manager::verify_and_consume($USER, $codes[1]);
        $events = $sink->get_events();
        $sink->close();
        $events = array_values(array_filter($events, fn($event) => $event->component === 'factor_ltqrecovery'));
        $this->assertCount(2, $events);
        $this->assertInstanceOf(\factor_ltqrecovery\event\codes_generated::class, $events[0]);
        $this->assertSame(['count' => 10], $events[0]->other);
        $this->assertSame('c', $events[0]->crud);
        $this->assertInstanceOf(\factor_ltqrecovery\event\code_used::class, $events[1]);
        $this->assertSame(['remaining' => 9], $events[1]->other);
        $this->assertSame((int) $USER->id, (int) $events[1]->relateduserid);
        $hashes = $DB->get_fieldset_select('tool_mfa', 'secret', 'factor = ?', [code_manager::FACTOR]);
        $data = json_encode(array_map(fn($event) => $event->get_data(), $events));
        foreach (array_merge($codes, array_map([code_manager::class, 'normalise'], $codes), $hashes) as $secret) {
            $this->assertStringNotContainsString($secret, $data);
        }
        $this->assertNotEmpty(\factor_ltqrecovery\event\code_used::get_name());
        $this->assertSame(['remaining'], \factor_ltqrecovery\event\code_used::get_other_schema()['required']);
        $this->assertSame('auth', \factor_ltqrecovery\event\codes_generated::get_catalog_info()['auditcategory']);
    }

    /**
     * The person receives a message for a new set and for each used code, without the code.
     */
    public function test_notifications(): void {
        global $USER;
        $codes = $this->generate();
        code_manager::verify_and_consume($USER, $codes[4]);
        $messages = $this->messages->get_messages();
        $this->assertCount(2, $messages);
        $this->assertSame('codesgenerated', $messages[0]->eventtype);
        $this->assertSame('codeused', $messages[1]->eventtype);
        foreach ($messages as $message) {
            $this->assertSame('factor_ltqrecovery', $message->component);
            $this->assertSame((int) $USER->id, (int) $message->useridto);
            foreach ($codes as $code) {
                $this->assertStringNotContainsString(code_manager::normalise($code), $message->fullmessage);
                $this->assertStringNotContainsString($code, $message->fullmessage);
            }
        }
        $this->assertStringContainsString('9', $messages[1]->fullmessage);
    }

    /**
     * The email of both security notices is forced, so that it cannot be switched off before an attack
     * (QA-R0.1.0-009).
     */
    public function test_security_email_is_forced(): void {
        $defaults = get_message_output_default_preferences();
        foreach (['codeused', 'codesgenerated'] as $name) {
            $this->assertEquals(1, $defaults->{'email_provider_factor_ltqrecovery_' . $name . '_locked'});
            $this->assertEquals(0, $defaults->{'popup_provider_factor_ltqrecovery_' . $name . '_locked'});
        }
    }

    /**
     * While someone is logged in as the person, codes cannot be generated (QA-R0.1.0-010).
     */
    public function test_no_generation_when_logged_in_as(): void {
        global $USER;
        $this->assertTrue(code_manager::can_generate($USER));
        compat::override_for_testing(['loggedinas' => true]);
        $this->assertFalse(code_manager::can_generate($USER));
        reauth::confirm($USER);
        try {
            code_manager::regenerate($USER);
            $this->fail('Generation while logged in as another person must fail.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:loggedinas', $e->errorcode);
        }
        $this->assertSame(0, code_manager::count_total((int) $USER->id));
    }

    /**
     * Log in as with the core: the session of the target person cannot generate codes.
     */
    public function test_loginas_session_of_core(): void {
        global $USER;
        $this->setAdminUser();
        \core\session\manager::loginas((int) $this->user->id, \context_system::instance(), false);
        $this->assertTrue(\core\session\manager::is_loggedinas());
        $this->assertSame((int) $this->user->id, (int) $USER->id);
        $this->assertFalse(code_manager::can_generate($USER));
    }

    /**
     * Without the lock of the person (another request holds it), a renewal is refused instead of replacing the set,
     * and no code is checked; a code that a renewal removed is no longer accepted (QA-R0.1.0-008).
     */
    public function test_regeneration_uses_the_lock_of_the_person(): void {
        global $USER;
        $codes = $this->generate();
        compat::override_for_testing(['userlock' => false]);
        reauth::confirm($USER);
        try {
            code_manager::regenerate($USER);
            $this->fail('Renewal without the lock must fail.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:busy', $e->errorcode);
        }
        $this->assertNull(code_manager::verify_and_consume($USER, $codes[0]));
        compat::override_for_testing(null);
        $this->assertSame(10, code_manager::count_remaining((int) $USER->id));
        reauth::confirm($USER);
        code_manager::regenerate($USER);
        $this->assertNull(code_manager::verify_and_consume($USER, $codes[0]));
        $this->assertSame(10, code_manager::count_remaining((int) $USER->id));
    }
}
