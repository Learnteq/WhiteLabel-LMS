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

namespace local_ltqfixture\reportbuilder\local\systemreports;

use core_reportbuilder\local\entities\user;
use local_ltqaudit\reportbuilder\local\systemreports\source_report;

/**
 * Report source of the test plugin local_ltqfixture: user names through the core user entity.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class users extends source_report {
    /**
     * Initialise the report.
     */
    protected function initialise(): void {
        $entity = new user();
        $alias = $entity->get_table_alias('user');
        $this->set_main_table('user', $alias);
        $this->add_entity($entity);
        $this->add_column_from_entity('user:username');
        $this->set_downloadable(true);
    }
}

/**
 * Report source whose class name is longer than an identifier of the security log may be.
 */
class users_with_a_class_name_that_is_longer_than_the_security_log_accepts extends users {
}
