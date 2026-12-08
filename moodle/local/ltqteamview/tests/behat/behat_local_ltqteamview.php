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

/**
 * Steps of local_ltqteamview.
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps of local_ltqteamview: pages, line managers from the locked profile field, feature keys with approval,
 * completions and theme_ltq.
 *
 * @package    local_ltqteamview
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_ltqteamview extends behat_base {
    /** @var string Short name of the locked profile field used in the scenarios. */
    private const FIELD = 'ltqlinemanager';

    /**
     * Pages without an instance: Team, Visibility, Import, Status.
     *
     * @param string $page Page name.
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'team':
                return new moodle_url('/local/ltqteamview/index.php');
            case 'visibility':
                return new moodle_url('/local/ltqteamview/visibility.php');
            case 'import':
                return new moodle_url('/local/ltqteamview/import.php');
            case 'status':
                return new moodle_url('/local/ltqteamview/status.php');
        }
        throw new Exception('Unrecognised local_ltqteamview page "' . $page . '".');
    }

    /**
     * Pages with an instance: Team member (user name of the person).
     *
     * @param string $type Page type.
     * @param string $identifier Identifier.
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        global $DB;
        switch (strtolower($type)) {
            case 'team member':
                $userid = $DB->get_field('user', 'id', ['username' => $identifier], MUST_EXIST);
                return new moodle_url('/local/ltqteamview/index.php', ['userid' => $userid]);
        }
        throw new Exception('Unrecognised local_ltqteamview page type "' . $type . '".');
    }

    /**
     * Use the locked custom profile field ltqlinemanager (user name of the line manager) as source, set it for a person
     * and derive the role assignment, as the adhoc task after a login does.
     *
     * @Given /^the ltq teamview line manager of "(?P<username_string>[^"]*)" is "(?P<manager_string>[^"]*)"$/
     * @param string $username Person.
     * @param string $manager User name of the line manager.
     * @return void
     */
    public function the_ltq_teamview_line_manager_is(string $username, string $manager): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $this->ensure_field();
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        profile_save_custom_fields($userid, [self::FIELD => $manager]);
        \local_ltqteamview\api\relations::derive($userid);
        \cache::make('local_ltqteamview', 'hasteam')->purge();
    }

    /**
     * Lock the ID number for all enabled authentication methods and select the locked profile field, as the import
     * requires.
     *
     * @Given /^the ltq teamview import is prepared$/
     * @return void
     */
    public function the_ltq_teamview_import_is_prepared(): void {
        $this->ensure_field();
        foreach (get_enabled_auth_plugins() as $auth) {
            set_config('field_lock_idnumber', 'locked', 'auth_' . $auth);
        }
    }

    /**
     * Approve (where needed) and switch on a feature key of the plugin: team view with the given visible fields,
     * relations or transparency (feature name: team view, relations or transparency).
     *
     * @Given /^the ltq teamview feature "(?P<f_string>[^"]*)" is switched on with fields "(?P<s_string>[^"]*)"$/
     * @param string $feature Feature.
     * @param string $fields Visible fields of the approval, separated by commas.
     * @return void
     */
    public function the_ltq_teamview_feature_is_switched_on(string $feature, string $fields): void {
        $key = $this->feature_key($feature);
        $context = \context_system::instance();
        $features = \local_ltqconsole\api\features::class;
        if ($features::get_declaration($key)->requiresapproval) {
            $scope = array_values(array_filter(array_map('trim', explode(',', $fields))));
            $features::record_approval($key, $context, 'Works agreement 2026/4', 'Works council', 'BV-4', time(), $scope);
        }
        $features::set_state($key, $context, true);
        \cache::make('local_ltqteamview', 'hasteam')->purge();
    }

    /**
     * Switch a feature key of the plugin off.
     *
     * @Given /^the ltq teamview feature "(?P<feature_string>team view|relations|transparency)" is switched off$/
     * @param string $feature Feature.
     * @return void
     */
    public function the_ltq_teamview_feature_is_switched_off(string $feature): void {
        \local_ltqconsole\api\features::set_state($this->feature_key($feature), \context_system::instance(), false);
    }

    /**
     * Approve and switch on the team function of local_ltqcompliance with state and deadline as visible fields
     * (US-E19-015 AK4). The scenario is skipped without the plugin.
     *
     * @Given /^the ltq teamview compliance team is approved and switched on$/
     * @return void
     */
    public function the_ltq_teamview_compliance_team_is_switched_on(): void {
        if (
            !core_component::get_component_directory('local_ltqcompliance')
                || !\local_ltqconsole\api\features::is_declared('local_ltqcompliance:team')
        ) {
            throw new SkippedException('local_ltqcompliance is not installed.');
        }
        $context = \context_system::instance();
        \local_ltqconsole\api\features::record_approval(
            'local_ltqcompliance:team',
            $context,
            'Works agreement 2026/4',
            'Works council',
            '',
            0,
            ['completionstate', 'duedate']
        );
        \local_ltqconsole\api\features::set_state('local_ltqcompliance:team', $context, true);
        \cache::make('local_ltqcompliance', 'navigation')->purge();
    }

    /**
     * Mark a course as completed for a person.
     *
     * @Given /^"(?P<username_string>[^"]*)" has completed the ltq teamview course "(?P<shortname_string>[^"]*)"$/
     * @param string $username Person.
     * @param string $shortname Short name of the course.
     * @return void
     */
    public function has_completed_the_course(string $username, string $shortname): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/completion/completion_completion.php');
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $courseid = (int) $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        (new \completion_completion(['userid' => $userid, 'course' => $courseid]))->mark_complete(time());
    }

    /**
     * Use theme_ltq for the site and set the colour mode of a person. The scenario is skipped without theme_ltq.
     *
     * @Given /^the ltq teamview site uses the ltq theme in "(?P<mode_string>light|dark)" mode for "(?P<username_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username Person.
     * @return void
     */
    public function the_ltq_teamview_site_uses_the_ltq_theme(string $mode, string $username): void {
        global $DB;
        if (!class_exists('\theme_ltq\local\colour_mode')) {
            throw new SkippedException('theme_ltq is not installed.');
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = $DB->get_record('user', ['username' => $username], '*', MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Feature key of a feature name.
     *
     * @param string $feature Feature name.
     * @return string
     */
    private function feature_key(string $feature): string {
        return match ($feature) {
            'team view' => \local_ltqteamview\local\compat::FEATURE,
            'relations' => \local_ltqteamview\local\compat::FEATURE_RELATIONS,
            'transparency' => \local_ltqteamview\local\compat::FEATURE_TRANSPARENCY,
            default => throw new Exception('Unknown local_ltqteamview feature "' . $feature . '".'),
        };
    }

    /**
     * Create the locked profile field once and select it in the settings.
     *
     * @return void
     */
    private function ensure_field(): void {
        global $DB;
        if (!$DB->record_exists('user_info_field', ['shortname' => self::FIELD])) {
            $categoryid = (int) $DB->get_field_select('user_info_category', 'MIN(id)', '1 = 1');
            if (!$categoryid) {
                $categoryid = (int) $DB->insert_record('user_info_category', (object) ['name' => 'Other', 'sortorder' => 1]);
            }
            $DB->insert_record('user_info_field', (object) [
                'shortname' => self::FIELD, 'name' => 'Line manager', 'datatype' => 'text', 'categoryid' => $categoryid,
                'sortorder' => 99, 'visible' => PROFILE_VISIBLE_PRIVATE, 'locked' => 1, 'param1' => 30, 'param2' => 100,
                'description' => '', 'descriptionformat' => FORMAT_HTML,
            ]);
        }
        set_config('managerfield', self::FIELD, 'local_ltqteamview');
        set_config('managermatch', 'username', 'local_ltqteamview');
    }
}
