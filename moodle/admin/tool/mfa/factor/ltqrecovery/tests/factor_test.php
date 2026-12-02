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

namespace factor_ltqrecovery;

use factor_ltqrecovery\local\code_manager;
use factor_ltqrecovery\local\compat;
use factor_ltqrecovery\tests\recovery_testcase;
use tool_mfa\plugininfo\factor as factor_info;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/recovery_testcase.php');

/**
 * Tests of the factor in tool_mfa: switches, state, sign-in, lock, weight and warnings.
 *
 * @package    factor_ltqrecovery
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(factor::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(compat::class)]
final class factor_test extends recovery_testcase {
    /**
     * Get the factor object as tool_mfa does.
     *
     * @return factor
     */
    private function factor(): factor {
        $factor = factor_info::get_factor('ltqrecovery');
        $this->assertInstanceOf(factor::class, $factor);
        return $factor;
    }

    /**
     * The factor is part of tool_mfa and works only with the switch of the core and the feature key on.
     */
    public function test_switches(): void {
        $factor = $this->factor();
        $this->assertTrue($factor->is_enabled());
        $this->assertContains('ltqrecovery', array_map(fn($f) => $f->name, factor_info::get_enabled_factors()));

        compat::override_for_testing(['feature' => false]);
        $this->assertFalse($factor->is_enabled());
        $this->assertNotContains('ltqrecovery', array_map(fn($f) => $f->name, factor_info::get_enabled_factors()));
        compat::override_for_testing(null);

        set_config('enabled', 0, 'factor_ltqrecovery');
        $this->assertFalse($factor->is_enabled());
    }

    /**
     * With the feature key off a valid code is refused at sign-in.
     */
    public function test_flag_off_refuses_codes(): void {
        $codes = $this->generate();
        compat::override_for_testing(['feature' => false]);
        $errors = $this->factor()->login_form_validation(['verificationcode' => $codes[0]]);
        $this->assertArrayHasKey('verificationcode', $errors);
        compat::override_for_testing(null);
        $this->assertSame(10, code_manager::count_remaining((int) $this->user->id));
    }

    /**
     * Without unused codes the factor is neutral and not an active factor of the person; with codes it waits for
     * input and offers revocation of single codes and a button for a new set.
     */
    public function test_state_and_setup(): void {
        global $USER;
        $factor = $this->factor();
        $this->assertSame(factor_info::STATE_NEUTRAL, $factor->get_state());
        $this->assertNotContains('ltqrecovery', array_map(fn($f) => $f->name, factor_info::get_active_user_factor_types()));
        $this->assertTrue($factor->has_setup());
        $this->assertTrue($factor->has_input());
        $this->assertTrue($factor->is_lockable());
        $this->assertTrue($factor->has_revoke());
        $this->assertFalse($factor->has_replace());
        $this->assertTrue($factor->show_additional_setup_button());
        $this->assertSame([factor_info::STATE_PASS, factor_info::STATE_NEUTRAL], $factor->possible_states($USER));
        $this->assertTrue(\tool_mfa\manager::possible_factor_setup());

        $this->generate();
        $this->assertSame(factor_info::STATE_UNKNOWN, $factor->get_state());
        $this->assertCount(10, $factor->get_active_user_factors($USER));
        $this->assertContains('ltqrecovery', array_map(fn($f) => $f->name, factor_info::get_active_user_factor_types()));
        $active = $factor->get_active_user_factors($USER);
        $first = reset($active);
        $this->assertStringContainsString('10', $factor->get_manage_info((int) $first->id));
    }

    /**
     * Sign-in with a valid code passes, uses the code up and warns with few remaining codes.
     */
    public function test_login_with_code(): void {
        $codes = $this->generate();
        $factor = $this->factor();
        $this->assertSame([], $factor->login_form_validation(['verificationcode' => $codes[0]]));
        $this->assertSame(9, code_manager::count_remaining((int) $this->user->id));
        $this->assertSame([], \core\notification::fetch());

        $errors = $factor->login_form_validation(['verificationcode' => $codes[0]]);
        $this->assertSame(get_string('error:wrongcode', 'factor_ltqrecovery'), $errors['verificationcode']);

        foreach ([1, 2, 3, 4, 5] as $index) {
            $this->assertSame([], $factor->login_form_validation(['verificationcode' => $codes[$index]]));
        }
        \core\notification::fetch();
        $this->assertSame([], $factor->login_form_validation(['verificationcode' => $codes[6]]));
        $notifications = \core\notification::fetch();
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString(
            get_string('warnfew', 'factor_ltqrecovery', 3),
            $notifications[0]->get_message()
        );
    }

    /**
     * Wrong codes count for the lock of tool_mfa; a locked factor refuses even a valid code.
     */
    public function test_wrong_codes_lock_the_factor(): void {
        global $SESSION;
        set_config('lockout', 3, 'tool_mfa');
        $codes = $this->generate();
        $factor = $this->factor();
        for ($i = 0; $i < 3; $i++) {
            $this->assertNotEmpty($factor->login_form_validation(['verificationcode' => 'AAAA-BBBB-CCCC']));
            // The page auth.php of tool_mfa raises the counter for every failed validation.
            $factor->increment_lock_counter();
        }
        $this->assertSame(factor_info::STATE_LOCKED, $factor->get_state());
        $this->assertSame(0, $factor->get_remaining_attempts());
        $SESSION = new \stdClass();
        $this->assertNotEmpty($factor->login_form_validation(['verificationcode' => $codes[0]]));
        $this->assertSame(10, code_manager::count_remaining((int) $this->user->id));
    }

    /**
     * With the default weight of 100 a used code alone is enough for the sign-in of tool_mfa.
     */
    public function test_weight(): void {
        $this->assertSame('100', (string) get_config('factor_ltqrecovery', 'weight'));
        set_config('enabled', 0, 'factor_totp');
        $codes = $this->generate();
        $factor = $this->factor();
        $this->assertSame(100, $factor->get_weight());
        $this->assertSame([], $factor->login_form_validation(['verificationcode' => $codes[0]]));
        $factor->set_state(factor_info::STATE_PASS);
        $this->assertGreaterThanOrEqual(100, \tool_mfa\manager::get_total_weight());
        $this->assertSame(\tool_mfa\manager::get_status(), factor_info::STATE_PASS);

        set_config('weight', 50, 'factor_ltqrecovery');
        $this->assertLessThan(100, \tool_mfa\manager::get_total_weight());
    }

    /**
     * Sign-in with the last remaining code passes multi-factor authentication and warns that no code is left
     * (QA-R0.1.0-005, US-E16-006 AK2).
     */
    public function test_last_code_passes(): void {
        global $SESSION;
        set_config('codecount', 5, 'factor_ltqrecovery');
        set_config('enabled', 0, 'factor_totp');
        $codes = $this->generate();
        foreach ([0, 1, 2, 3] as $index) {
            $SESSION = new \stdClass();
            $this->assertSame([], $this->factor()->login_form_validation(['verificationcode' => $codes[$index]]));
        }
        $SESSION = new \stdClass();
        \core\notification::fetch();
        $factor = $this->factor();
        $this->assertSame(factor_info::STATE_UNKNOWN, $factor->get_state());

        // As auth.php of tool_mfa: validate the last code and set the state of the factor to pass.
        $this->assertSame([], $factor->login_form_validation(['verificationcode' => $codes[4]]));
        $this->assertSame(0, code_manager::count_remaining((int) $this->user->id));
        $factor->set_state(factor_info::STATE_PASS);
        $this->assertSame(factor_info::STATE_PASS, $this->factor()->get_state());
        $this->assertContains('ltqrecovery', array_map(fn($f) => $f->name, factor_info::get_active_user_factor_types()));
        $this->assertGreaterThanOrEqual(100, \tool_mfa\manager::get_cumulative_weight());
        $this->assertTrue(\tool_mfa\manager::passed_enough_factors());
        $this->assertSame(factor_info::STATE_PASS, \tool_mfa\manager::get_status());

        $notifications = \core\notification::fetch();
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString(get_string('warnnone', 'factor_ltqrecovery'), $notifications[0]->get_message());

        // In a new session the used set no longer counts.
        $SESSION = new \stdClass();
        $this->assertSame(factor_info::STATE_NEUTRAL, $this->factor()->get_state());
        $this->assertSame([], $this->factor()->get_active_user_factors($this->user));
    }

    /**
     * The warning uses the singular for one remaining code and the card of tool_mfa shows it.
     */
    public function test_warning_for_one_code(): void {
        global $USER;
        set_config('codecount', 5, 'factor_ltqrecovery');
        $codes = $this->generate();
        foreach ([0, 1, 2] as $index) {
            $this->assertSame([], $this->factor()->login_form_validation(['verificationcode' => $codes[$index]]));
        }
        \core\notification::fetch();
        $this->assertSame([], $this->factor()->login_form_validation(['verificationcode' => $codes[3]]));
        $notifications = \core\notification::fetch();
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString(get_string('warnone', 'factor_ltqrecovery'), $notifications[0]->get_message());
        $this->assertStringNotContainsString('codes are left', $notifications[0]->get_message());
        $active = $this->factor()->get_active_user_factors($USER);
        $this->assertStringContainsString(
            get_string('warnone', 'factor_ltqrecovery'),
            $this->factor()->get_manage_info((int) reset($active)->id)
        );
        $this->assertSame('warnnone', code_manager::warning_key(0));
        $this->assertSame('warnone', code_manager::warning_key(1));
        $this->assertSame('warnfew', code_manager::warning_key(2));
    }

    /**
     * The strings that tool_mfa reads for a factor exist, also those of Moodle 5.1.
     */
    public function test_strings_for_tool_mfa(): void {
        $keys = ['action:manage', 'info', 'logindesc', 'loginoption', 'loginsubmit', 'logintitle', 'managefactor',
            'pluginname', 'revokefactorconfirmation', 'settings:shortdescription', 'setupfactor', 'summarycondition'];
        foreach ($keys as $key) {
            $this->assertTrue(get_string_manager()->string_exists($key, 'factor_ltqrecovery'), $key);
        }
    }
}
