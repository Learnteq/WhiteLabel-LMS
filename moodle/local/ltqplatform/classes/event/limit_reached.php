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

namespace local_ltqplatform\event;

/**
 * A warning level of a package limit was reached (US-E22-002), without personal data.
 *
 * Other data: limitkey, level (percent), value (usage), limitvalue (limit).
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class limit_reached extends \core\event\base implements \local_ltqconsole\event\documented {
    /**
     * Create the event.
     *
     * @param string $limitkey Limit key.
     * @param int $level Level in percent.
     * @param int $value Usage.
     * @param int $limitvalue Limit.
     * @return self
     */
    public static function create_from_limit(string $limitkey, int $level, int $value, int $limitvalue): self {
        $event = self::create([
            'context' => \context_system::instance(),
            'other' => ['limitkey' => $limitkey, 'level' => $level, 'value' => $value, 'limitvalue' => $limitvalue],
        ]);
        return $event;
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_limit_reached', 'local_ltqplatform');
    }

    /**
     * Description of the event, not translated.
     *
     * @return string
     */
    public function get_description() {
        return "The usage of the package limit '{$this->other['limitkey']}' reached the warning level of " .
            "{$this->other['level']} percent ({$this->other['value']} of {$this->other['limitvalue']}).";
    }

    /**
     * Link to the usage of the package limits.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqplatform/limits.php');
    }

    /**
     * Check the data.
     *
     * @return void
     * @throws \coding_exception If a value is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['limitkey', 'level', 'value', 'limitvalue'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * Other data needs no mapping on restore.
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
            'required' => ['limitkey', 'level', 'value', 'limitvalue'],
            'properties' => [
                'limitkey' => ['type' => 'string', 'maxLength' => 32],
                'level' => ['type' => 'integer'],
                'value' => ['type' => 'integer'],
                'limitvalue' => ['type' => 'integer'],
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
        return ['personaldata' => false, 'auditcategory' => '', 'since' => '0.1.0'];
    }
}
