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

namespace factor_ltqrecovery\tests;

use factor_ltqrecovery\local\compat;
use factor_ltqrecovery\local\reauth;

/**
 * Base class of the tests: multi-factor authentication on, the factor and the authenticator app enabled, a person
 * with an authenticator app as current user.
 *
 * @package    factor_ltqrecovery
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class recovery_testcase extends \advanced_testcase {
    /** @var \stdClass Person with an authenticator app. */
    protected \stdClass $user;

    /** @var \phpunit_message_sink Messages of the Messaging API. */
    protected \phpunit_message_sink $messages;

    /**
     * Prepare the site and the person.
     *
     * @return void
     */
    protected function setUp(): void {
        global $SESSION;
        parent::setUp();
        $this->resetAfterTest();
        set_config('enabled', 1, 'tool_mfa');
        set_config('lockout', 10, 'tool_mfa');
        set_config('enabled', 1, 'factor_totp');
        set_config('enabled', 1, 'factor_ltqrecovery');
        $this->user = $this->getDataGenerator()->create_user(['username' => 'learner', 'password' => 'Secret-1234!']);
        $this->getDataGenerator()->get_plugin_generator('tool_mfa')->create_user_factors([
            'username' => 'learner',
            'factor' => 'totp',
            'label' => 'Phone',
        ]);
        $this->setUser($this->user);
        $SESSION = new \stdClass();
        $this->messages = $this->redirectMessages();
    }

    /**
     * Reset overrides of the feature detection.
     *
     * @return void
     */
    protected function tearDown(): void {
        compat::override_for_testing(null);
        $this->messages->close();
        parent::tearDown();
    }

    /**
     * Confirm the action for the current person and generate a set.
     *
     * @return array New codes.
     */
    protected function generate(): array {
        global $USER;
        reauth::confirm($USER);
        return \factor_ltqrecovery\local\code_manager::regenerate($USER);
    }
}
