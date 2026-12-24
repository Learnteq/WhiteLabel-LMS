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

namespace local_ltqterms\local;

use local_ltqterms\tests\terms_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/terms_testcase.php');

/**
 * Tests of the access to the terminology.
 *
 * @package    local_ltqterms
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
final class access_test extends terms_testcase {
    /**
     * Managers of the site may change the terminology, other persons not.
     */
    public function test_capability(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $manager = $generator->create_user();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($roleid, $manager->id, \context_system::instance()->id);

        $this->setUser($manager);
        access::require_manage();

        $this->setUser($generator->create_user());
        try {
            access::require_manage();
            $this->fail('Exception expected');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
    }

    /**
     * With the feature switched off nobody changes the terminology.
     */
    public function test_feature_switched_off(): void {
        $this->setAdminUser();
        access::require_manage();
        \local_ltqconsole\api\features::set_state(hook_callbacks::FEATURE, \context_system::instance(), false);
        try {
            access::require_manage();
            $this->fail('Exception expected');
        } catch (\moodle_exception $e) {
            $this->assertSame('featuredisabled', $e->errorcode);
        }
    }
}
