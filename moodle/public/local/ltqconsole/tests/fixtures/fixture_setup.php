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

namespace local_ltqconsole;

use local_ltqconsole\api\features;

/**
 * Common set up for tests that use the declarations of the test fixture.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait fixture_setup {
    /**
     * Replace the hook manager so that only the given fixture callbacks are known.
     *
     * @param array $files Map of component name to hook callback file.
     * @return void
     */
    protected function use_fixture_hooks(array $files = []): void {
        require_once(__DIR__ . '/feature_fixture.php');
        $files = $files ?: ['local_ltqfixture' => __DIR__ . '/hooks.php'];
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance($files));
        features::reset_caches();
    }

    /**
     * Create the table that holds the records of the fixture plugin.
     *
     * @return void
     */
    protected function create_fixture_table(): void {
        global $DB;
        $dbman = $DB->get_manager();
        $table = new \xmldb_table(feature_fixture::TABLE);
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('name', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL);
        $table->add_field('value', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
    }

    /**
     * Drop the table of the fixture plugin.
     *
     * @return void
     */
    protected function drop_fixture_table(): void {
        global $DB;
        $dbman = $DB->get_manager();
        $table = new \xmldb_table(feature_fixture::TABLE);
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }
    }
}
