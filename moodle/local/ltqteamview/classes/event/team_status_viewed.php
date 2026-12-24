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

namespace local_ltqteamview\event;

/**
 * Event team_status_viewed: a line manager opened the team view or called the web service (US-E10-003; 07, section
 * 7.2). Stored are the size of the team, the way (view or ws) and, for the view of one person, its id as
 * relateduserid (QA-TV0.1.0-004); no names.
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class team_status_viewed extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Kind of change and education level.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Create the event in the system context.
     *
     * @param int $teamsize Size of the team.
     * @param int $userid Viewed person, 0 for the whole team.
     * @param string $via view (page) or ws (web service).
     * @return self
     */
    public static function create_for(int $teamsize, int $userid, string $via): self {
        $data = [
            'context' => \context_system::instance(),
            'other' => ['teamsize' => $teamsize, 'via' => $via],
        ];
        if ($userid > 0) {
            $data['relateduserid'] = $userid;
        }
        return self::create($data);
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:team_status_viewed', 'local_ltqteamview');
    }

    /**
     * Description of the event for the logs.
     *
     * @return string
     */
    public function get_description() {
        $via = ($this->other['via'] ?? 'view') === 'ws' ? 'through the web service' : 'on the page';
        $whom = $this->relateduserid ? "of the member with id '{$this->relateduserid}'" : 'of the own team';
        return "The user with id '{$this->userid}' viewed the status {$whom} {$via} (team of {$this->other['teamsize']} "
            . 'persons).';
    }

    /**
     * Address of the team view.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqteamview/index.php');
    }

    /**
     * Check the data.
     *
     * @return void
     * @throws \coding_exception If the size is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['teamsize'])) {
            throw new \coding_exception('The teamsize must be set in other.');
        }
    }

    /**
     * Mapping of other: no ids.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }

    /**
     * JSON Schema of other (ADR-0024 decision 4).
     *
     * @return array
     */
    public static function get_other_schema(): array {
        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => 'object',
            'required' => ['teamsize', 'via'],
            'properties' => [
                'teamsize' => ['type' => 'integer'],
                'via' => ['type' => 'string', 'enum' => ['view', 'ws']],
            ],
            'additionalProperties' => false,
        ];
    }

    /**
     * Catalogue information.
     *
     * @return array
     */
    public static function get_catalog_info(): array {
        return ['personaldata' => true, 'auditcategory' => 'compliance', 'since' => '0.1.0'];
    }
}
