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

namespace tool_ltqapidocs\tests\fixtures;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/webservice/lib.php');

/**
 * Web service server of the tests: runs the token check and the access check of the core base server, which every
 * protocol (REST, SOAP) uses, without sending a response.
 *
 * @package    tool_ltqapidocs
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class testable_server extends \webservice_base_server {
    /**
     * Authenticate with a permanent token and load the function as the core does before every call.
     *
     * @param string $token Token.
     * @param string $functionname Function name.
     * @return \stdClass Function information of the core.
     */
    public function check_call(string $token, string $functionname): \stdClass {
        $this->token = $token;
        $this->functionname = $functionname;
        $user = $this->authenticate_by_token(EXTERNAL_TOKEN_PERMANENT);
        \core\session\manager::set_user($user);
        $this->load_function_info();
        return $this->function;
    }

    /**
     * Not used.
     *
     * @return void
     */
    protected function parse_request() {
    }

    /**
     * Not used.
     *
     * @return void
     */
    protected function send_response() {
    }

    /**
     * Not used.
     *
     * @param \Exception|null $ex Exception.
     * @return void
     */
    protected function send_error($ex = null) {
    }
}
