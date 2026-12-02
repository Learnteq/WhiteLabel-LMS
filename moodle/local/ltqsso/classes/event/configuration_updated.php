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

namespace local_ltqsso\event;

/**
 * Event triggered when the assistant changed the configuration of the single sign-on (US-E16-001, US-E16-002,
 * US-E01-002). The event names only the changed area and the protocol; it never contains client IDs, secrets,
 * certificates, addresses or attribute names.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *      - string area: oidc, saml or login.
 *      - string protocol: oidc, saml or an empty string.
 * }
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class configuration_updated extends \core\event\base implements \local_ltqconsole\event\documented {
    /** @var string[] Allowed areas. */
    public const AREAS = ['oidc', 'saml', 'login'];

    /**
     * Create the event for a changed area.
     *
     * @param string $area Area: oidc, saml or login.
     * @param string $protocol Protocol: oidc, saml or an empty string.
     * @return self
     */
    public static function create_for_area(string $area, string $protocol): self {
        return self::create([
            'context' => \context_system::instance(),
            'other' => ['area' => $area, 'protocol' => $protocol],
        ]);
    }

    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventconfigurationupdated', 'local_ltqsso');
    }

    /**
     * Description of the event for logs.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' changed the single sign-on configuration (area '{$this->other['area']}').";
    }

    /**
     * Link to the assistant.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/ltqsso/index.php');
    }

    /**
     * Validate the event data.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if (!in_array($this->other['area'] ?? '', self::AREAS, true)) {
            throw new \coding_exception("The 'area' value must be set in other.");
        }
        if (!in_array($this->other['protocol'] ?? null, ['oidc', 'saml', ''], true)) {
            throw new \coding_exception("The 'protocol' value must be set in other.");
        }
        if (array_diff(array_keys($this->other), ['area', 'protocol'])) {
            throw new \coding_exception('Only area and protocol are allowed in other.');
        }
    }

    /**
     * Mapping of the object id for restore: the event has no object.
     *
     * @return array|false
     */
    public static function get_objectid_mapping() {
        return false;
    }

    /**
     * Mapping of ids in other: other holds no ids.
     *
     * @return array|false
     */
    public static function get_other_mapping() {
        return false;
    }

    /**
     * JSON Schema of other.
     *
     * @return array
     */
    public static function get_other_schema(): array {
        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => 'object',
            'required' => ['area', 'protocol'],
            'properties' => [
                'area' => ['type' => 'string', 'enum' => self::AREAS],
                'protocol' => ['type' => 'string', 'enum' => ['oidc', 'saml', '']],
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
        return [
            'personaldata' => false,
            'auditcategory' => 'setting',
            'since' => '0.1.0',
        ];
    }
}
