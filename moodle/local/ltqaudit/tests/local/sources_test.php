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

namespace local_ltqaudit\local;

use core_reportbuilder\exception\report_access_exception;
use core_reportbuilder\system_report_factory;
use local_ltqaudit\hook\report_sources;
use local_ltqaudit\tests\audit_testcase;
use local_ltqfixture\registration;
use local_ltqfixture\reportbuilder\local\systemreports\broken;
use local_ltqfixture\reportbuilder\local\systemreports\users;
// phpcs:ignore moodle.Files.LineLength.TooLong
use local_ltqfixture\reportbuilder\local\systemreports\users_with_a_class_name_that_is_longer_than_the_security_log_accepts as longname;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/audit_testcase.php');

/**
 * Tests of the registrable report sources of the audit centre (US-E28-008).
 *
 * @package    local_ltqaudit
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(sources::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(report_sources::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqaudit\reportbuilder\local\systemreports\source_report::class)]
final class sources_test extends audit_testcase {
    /**
     * Load the report sources of the test plugin and register them.
     */
    protected function setUp(): void {
        global $PAGE;
        parent::setUp();
        $fixtures = __DIR__ . '/../fixtures/';
        require_once($fixtures . 'sources_report.php');
        require_once($fixtures . 'sources_report_long.php');
        require_once($fixtures . 'sources_broken.php');
        require_once($fixtures . 'sources_registration.php');
        $this->install_test_plugin(['local_ltqfixture' => $fixtures . 'sources_hooks.php']);
        $PAGE->set_url('/local/ltqaudit/sources.php');
    }

    /**
     * Replace the hook callbacks, as the installation or uninstallation of a plugin does.
     *
     * @param array $callbackfiles Component to db/hooks.php file.
     * @return void
     */
    private function install_test_plugin(array $callbackfiles): void {
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance($callbackfiles));
    }

    /**
     * A person with a role that holds the given capabilities in the system context, logged in.
     *
     * @param string[] $capabilities Capabilities.
     * @return \stdClass
     */
    private function login_with(array $capabilities): \stdClass {
        $context = \context_system::instance();
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $context->id, true);
        }
        role_assign($roleid, $user->id, $context->id);
        $this->setUser($user);
        return $user;
    }

    /**
     * A registered source is listed with the title of the plugin (AK1); one without an existing capability is rejected
     * with a developer warning that names the plugin (AK3).
     */
    public function test_registration(): void {
        $all = sources::all();
        $messages = implode("\n", array_column($this->getDebuggingMessages(), 'message'));
        $this->resetDebugging();

        $this->assertEquals([users::class, broken::class, longname::class], array_keys($all));
        $this->assertSame(get_string('user'), (string) $all[users::class]['title']);
        $this->assertStringContainsString("nocapability' of 'local_ltqfixture' rejected", $messages);
        $this->assertStringContainsString("unknowncapability' of 'local_ltqfixture' rejected", $messages);
    }

    /**
     * After the uninstallation of the plugin nothing of its sources is left (AK2).
     */
    public function test_uninstalled_plugin(): void {
        $this->install_test_plugin([]);
        $this->assertSame([], sources::all());
        $this->assertSame([], sources::visible());
        $this->assertFalse(sources::can_view(users::class));
    }

    /**
     * Without the declared capability the source is not listed and the report itself refuses, also for an auditor and
     * on the paths of the core that call require_can_view() (AK4).
     */
    public function test_capability_of_the_source(): void {
        $auditor = $this->getDataGenerator()->create_user();
        auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $this->setUser($auditor);

        $this->assertSame([], sources::visible());
        try {
            system_report_factory::create(users::class, \context_system::instance())->require_can_view();
            $this->fail('The report opened without the capability.');
        } catch (report_access_exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }
        $this->assertSame([], $this->entries(catalogue::SOURCE_VIEWED));
        $this->resetDebugging();
    }

    /**
     * The capability of the source alone does not open the audit centre.
     */
    public function test_access_to_the_audit_centre_is_required(): void {
        $this->login_with([registration::CAPABILITY]);
        $this->assertFalse(sources::can_view(users::class));
        $this->login_with([registration::CAPABILITY, auditors::VIEW]);
        $this->assertTrue(sources::can_view(users::class));
        $this->resetDebugging();
    }

    /**
     * A switched off security log or an unknown feature key hides the source.
     */
    public function test_features(): void {
        $this->assertTrue(compat::source_enabled(null));
        $this->assertFalse(compat::source_enabled('local_ltqfixture_unknown'));
        compat::override_for_testing(['feature' => false]);
        $this->assertSame([], sources::visible());
        $this->resetDebugging();
    }

    /**
     * A broken source gives a notice and a log entry, the other report is complete (AK5).
     */
    public function test_broken_source(): void {
        $all = sources::all();
        $this->getDataGenerator()->create_user(['username' => 'ltqsourceuser']);
        $level = ob_get_level();
        $failed = sources::render($all[broken::class]);
        $working = sources::render($all[users::class]);
        $messages = implode("\n", array_column($this->getDebuggingMessages(), 'message'));
        $this->resetDebugging();

        $this->assertSame($level, ob_get_level());
        $this->assertStringContainsString(get_string('source:unavailable', 'local_ltqaudit'), $failed);
        $this->assertStringContainsString("report source '" . broken::class . "' failed", $messages);
        $this->assertStringContainsString('ltqsourceuser', $working);
        $this->assertStringNotContainsString(get_string('source:unavailable', 'local_ltqaudit'), $working);
    }

    /**
     * A view by an auditor is recorded once per request (US-E25-001 AK3).
     */
    public function test_auditor_view_is_recorded(): void {
        $auditor = $this->login_with([registration::CAPABILITY]);
        $this->setAdminUser();
        auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $this->setUser($auditor);

        $report = system_report_factory::create(users::class, \context_system::instance());
        $report->require_can_view();
        $report->require_can_view();

        $this->assertCount(1, $this->entries(catalogue::SOURCE_VIEWED));
        $this->resetDebugging();
    }

    /**
     * A download by an auditor is recorded as a download, not as a view (QA-AU0.2.0-006).
     */
    public function test_auditor_download_is_recorded(): void {
        $auditor = $this->login_with([registration::CAPABILITY]);
        $this->setAdminUser();
        auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $this->setUser($auditor);
        $_POST['download'] = 'csv';

        $report = system_report_factory::create(users::class, \context_system::instance());
        $this->assertTrue($report->can_be_downloaded());

        $this->assertCount(1, $this->entries(catalogue::SOURCE_DOWNLOADED));
        $this->assertSame([], $this->entries(catalogue::SOURCE_VIEWED));
        $this->resetDebugging();
    }

    /**
     * A class name longer than the log accepts is shortened, not dropped (QA-AU0.2.0-005).
     */
    public function test_long_class_name_is_recorded(): void {
        $this->assertGreaterThan(100, strlen(longname::class));
        $auditor = $this->login_with([registration::CAPABILITY]);
        $this->setAdminUser();
        auditors::grant((int) $auditor->id, self::START + DAYSECS);
        $this->setUser($auditor);

        system_report_factory::create(longname::class, \context_system::instance())->require_can_view();

        $entries = $this->entries(catalogue::SOURCE_VIEWED);
        $this->assertCount(1, $entries);
        $name = seclog::decode_payload($entries[0]->payload)['other']['report'] ?? '';
        $this->assertStringStartsWith('local_ltqfixture\\', $name);
        $this->assertStringEndsWith('the_security_log_accepts', $name);
        $this->resetDebugging();
    }
}
