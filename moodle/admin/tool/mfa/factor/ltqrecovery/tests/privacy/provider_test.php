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

namespace factor_ltqrecovery\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use factor_ltqrecovery\local\code_manager;
use factor_ltqrecovery\tests\recovery_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/recovery_testcase.php');

/**
 * Tests of the privacy handling: the plugin stores nothing itself, the provider of tool_mfa exports and deletes the
 * hashed codes (A-5.D04, P2).
 *
 * @package    factor_ltqrecovery
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends recovery_testcase {
    /**
     * The plugin is a null provider with a reason.
     */
    public function test_null_provider(): void {
        $manager = new \core_privacy\manager();
        $this->assertTrue($manager->component_is_compliant('factor_ltqrecovery'));
        $this->assertSame('privacy:metadata', provider::get_reason());
        $this->assertTrue(get_string_manager()->string_exists('privacy:metadata', 'factor_ltqrecovery'));
    }

    /**
     * The provider of tool_mfa exports the rows of the codes without plain codes and deletes them with the person.
     */
    public function test_export_and_delete_by_tool_mfa(): void {
        global $DB;
        $codes = $this->generate();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($other);
        $this->getDataGenerator()->get_plugin_generator('factor_ltqrecovery')->create_codes([
            'userid' => $other->id,
            'codes' => ['AAAA-BBBB-CCCC'],
        ]);

        $context = \context_system::instance();
        $contexts = \tool_mfa\privacy\provider::get_contexts_for_userid($this->user->id);
        $this->assertContains((int) $context->id, array_map('intval', $contexts->get_contextids()));

        $approved = new approved_contextlist($this->user, 'tool_mfa', [$context->id]);
        \tool_mfa\privacy\provider::export_user_data($approved);
        $path = [get_string('privacy:metadata:tool_mfa', 'tool_mfa')];
        $exported = json_encode(writer::with_context($context)->get_data($path));
        $this->assertStringContainsString('ltqrecovery', $exported);
        foreach ($codes as $code) {
            $this->assertStringNotContainsString(code_manager::normalise($code), $exported);
        }

        \tool_mfa\privacy\provider::delete_data_for_user($approved);
        $this->assertSame(0, code_manager::count_total((int) $this->user->id));
        $this->assertSame(1, code_manager::count_total((int) $other->id));
        $this->assertFalse($DB->record_exists('tool_mfa', ['userid' => $this->user->id]));
    }
}
