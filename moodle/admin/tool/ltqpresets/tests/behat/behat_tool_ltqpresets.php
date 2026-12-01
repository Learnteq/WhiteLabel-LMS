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
 * Behat steps of tool_ltqpresets.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

use Moodle\BehatExtension\Exception\SkippedException;

/**
 * Steps for the configuration presets.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_tool_ltqpresets extends behat_base {
    /**
     * Use theme_ltq in the given colour mode if it is installed. Without theme_ltq the light mode runs with the
     * default theme and the dark mode is skipped, because only theme_ltq offers it.
     *
     * @Given /^the ltq presets colour mode is "(?P<mode_string>light|dark)" for "(?P<username_string>[^"]*)"$/
     * @param string $mode Colour mode.
     * @param string $username User name.
     */
    public function the_presets_pages_use_the_ltq_theme_if_installed(string $mode, string $username): void {
        $installed = get_config('theme_ltq', 'version') !== false && class_exists('\theme_ltq\local\colour_mode');
        if (!$installed) {
            if ($mode === 'dark') {
                throw new SkippedException('theme_ltq is not installed; the default theme has no dark mode.');
            }
            return;
        }
        set_config('theme', 'ltq');
        theme_reset_all_caches();
        $user = \core_user::get_user_by_username($username, '*', null, MUST_EXIST);
        \theme_ltq\local\colour_mode::set_user_mode($mode, (int) $user->id);
    }

    /**
     * Store an imported preset directly in the database, bypassing the import checks, to prove that pages escape
     * names that an older version or a direct database change could have stored.
     *
     * @Given /^an imported ltq preset "(?P<id_string>[a-z0-9-]+)" is named "(?P<name_string>(?:[^"]|\\")*)"$/
     * @param string $id Identifier.
     * @param string $name Name, may contain markup.
     */
    public function an_imported_preset_is_named(string $id, string $name): void {
        global $DB;
        $name = str_replace('\\"', '"', $name);
        $json = json_encode([
            'schemaVersion' => '1.0.0',
            'preset' => ['id' => $id, 'name' => $name, 'version' => '1.0.0'],
            'settings' => [['component' => 'core', 'name' => 'enablegravatar', 'value' => '0']],
        ]);
        $DB->insert_record('tool_ltqpresets_preset', (object) [
            'presetid' => $id,
            'version' => '1.0.0',
            'name' => $name,
            'content' => $json,
            'sha256' => hash('sha256', $json),
            'userid' => 0,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
    }

    /**
     * Send a confirmation of a presets page without the session key and check that it is refused. The step returns
     * to the home page afterwards, like the check of denied access.
     *
     * @Then /^the presets page "(?P<page_string>[a-z]+\.php(?:\?[a-z0-9=&-]*)?)" should require a session key$/
     * @param string $page Page of the plugin with query, without sesskey.
     */
    public function the_presets_page_should_require_a_session_key(string $page): void {
        $this->getSession()->visit($this->locate_path('/admin/tool/ltqpresets/' . $page));
        $text = $this->getSession()->getPage()->getText();
        // Without the parameter the core reports it as missing; with a wrong value as invalid session key.
        $refused = str_contains($text, get_string('invalidsesskey', 'error'))
            || str_contains($text, get_string('missingparam', 'error', 'sesskey'));
        $this->getSession()->visit($this->locate_path('/'));
        if (!$refused) {
            throw new \Behat\Mink\Exception\ExpectationException("{$page} worked without session key.", $this->getSession());
        }
    }

    /**
     * Open a page of the presets and check that access is denied. The step returns to the home page afterwards,
     * because the error page would otherwise fail the check for exceptions after the step.
     *
     * @Then /^the presets page "(?P<page_string>[a-z]+\.php(?:\?[a-z0-9=&-]*)?)" should deny access$/
     * @param string $page Page of the plugin with optional query.
     */
    public function the_presets_page_should_deny_access(string $page): void {
        // Visit directly: the wrapped core step would fail on the error page before the text can be checked.
        $this->getSession()->visit($this->locate_path('/admin/tool/ltqpresets/' . $page));
        $text = $this->getSession()->getPage()->getText();
        $denied = str_contains($text, get_string('accessdenied', 'admin'))
            || str_contains($text, get_string('nopermissions', 'error', get_string('ltqpresets:manage', 'tool_ltqpresets')));
        $this->getSession()->visit($this->locate_path('/'));
        if (!$denied) {
            throw new \Behat\Mink\Exception\ExpectationException("Access to {$page} was not denied.", $this->getSession());
        }
    }
}
