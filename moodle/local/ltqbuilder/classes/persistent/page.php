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

namespace local_ltqbuilder\persistent;

/**
 * Persistent of a builder page.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page extends \core\persistent {
    /** @var string Table name. */
    public const TABLE = 'local_ltqbuilder_page';

    /** @var string[] Kinds of pages. Only frontpage is rendered in this release, login is prepared. */
    public const KINDS = ['frontpage', 'landing', 'login', 'dashboard', 'coursehome'];

    /** @var string[] Visibility of the page. */
    public const VISIBILITIES = ['public', 'loggedin', 'role'];

    /**
     * Property definitions.
     *
     * @return array
     */
    protected static function define_properties(): array {
        return [
            'uuid' => ['type' => PARAM_ALPHANUMEXT],
            'contextid' => ['type' => PARAM_INT],
            'kind' => ['type' => PARAM_ALPHA, 'choices' => self::KINDS],
            'slug' => ['type' => PARAM_ALPHANUMEXT, 'default' => ''],
            'lang' => ['type' => PARAM_LANG, 'default' => ''],
            'visibility' => ['type' => PARAM_ALPHA, 'choices' => self::VISIBILITIES, 'default' => 'public'],
            'publishedrevid' => ['type' => PARAM_INT, 'null' => NULL_ALLOWED, 'default' => null],
            'draftrevid' => ['type' => PARAM_INT, 'null' => NULL_ALLOWED, 'default' => null],
            'provenance' => ['type' => PARAM_ALPHANUMEXT, 'null' => NULL_ALLOWED, 'default' => null],
        ];
    }

    /**
     * Context of the page.
     *
     * @return \context
     */
    public function get_context(): \context {
        return \context::instance_by_id((int) $this->get('contextid'));
    }
}
