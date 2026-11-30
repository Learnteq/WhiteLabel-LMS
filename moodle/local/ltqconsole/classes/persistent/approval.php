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

namespace local_ltqconsole\persistent;

/**
 * Persistent of a documented approval for a personal evaluation (ADR-0007).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class approval extends \core\persistent {
    /** @var string Table name. */
    public const TABLE = 'local_ltqconsole_approval';

    /**
     * Property definitions.
     *
     * @return array
     */
    protected static function define_properties(): array {
        return [
            'feature' => [
                'type' => PARAM_RAW_TRIMMED,
            ],
            'contextid' => [
                'type' => PARAM_INT,
            ],
            'legalbasis' => [
                'type' => PARAM_TEXT,
            ],
            'responsible' => [
                'type' => PARAM_TEXT,
            ],
            'documentref' => [
                'type' => PARAM_TEXT,
                'null' => NULL_ALLOWED,
                'default' => null,
            ],
            'approvedat' => [
                'type' => PARAM_INT,
                'default' => 0,
            ],
            'revokedat' => [
                'type' => PARAM_INT,
                'null' => NULL_ALLOWED,
                'default' => null,
            ],
            'scope' => [
                'type' => PARAM_RAW,
                'null' => NULL_ALLOWED,
                'default' => null,
            ],
        ];
    }

    /**
     * Identifiers of the fields the approval makes visible (US-E19-015 AK2).
     *
     * @return string[]
     */
    public function get_visible_fields(): array {
        $scope = json_decode((string) $this->get('scope'), true);
        return is_array($scope) ? self::normalise_scope($scope) : [];
    }

    /**
     * Clean a list of field identifiers: trimmed, unique, in the given order.
     *
     * @param array $scope Field identifiers.
     * @return string[]
     * @throws \invalid_parameter_exception If an identifier is not a string of letters, digits, hyphens or underscores.
     */
    public static function normalise_scope(array $scope): array {
        $result = [];
        foreach ($scope as $field) {
            $field = is_string($field) ? trim($field) : null;
            if ($field === '') {
                continue;
            }
            if ($field === null || $field !== clean_param($field, PARAM_ALPHANUMEXT) || strlen($field) > 100) {
                throw new \invalid_parameter_exception('Invalid field identifier in scope');
            }
            $result[$field] = $field;
        }
        return array_values($result);
    }

    /**
     * Whether the approval is still valid.
     *
     * @return bool
     */
    public function is_active(): bool {
        return empty($this->get('revokedat'));
    }
}
