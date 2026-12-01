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
 * Persistent of a page revision. The document never changes after creation; only status and check result follow
 * the life cycle (draft, published, archived). The check result is stored on creation and on publication only.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class revision extends \core\persistent {
    /** @var string Table name. */
    public const TABLE = 'local_ltqbuilder_revision';

    /** @var string Draft. */
    public const DRAFT = 'draft';

    /** @var string Published. */
    public const PUBLISHED = 'published';

    /** @var string Formerly published. */
    public const ARCHIVED = 'archived';

    /** @var string Scheduled publication (R2). */
    public const SCHEDULED = 'scheduled';

    /** @var int Author of system revisions (migrations). */
    public const USER_SYSTEM = 0;

    /** @var int Author removed on a privacy request; distinguishes the revision from a system revision. */
    public const USER_REMOVED = -1;

    /**
     * Property definitions.
     *
     * @return array
     */
    protected static function define_properties(): array {
        return [
            'pageid' => ['type' => PARAM_INT],
            'schemaversion' => ['type' => PARAM_RAW_TRIMMED],
            'document' => ['type' => PARAM_RAW],
            'status' => ['type' => PARAM_ALPHA, 'default' => self::DRAFT,
                'choices' => [self::DRAFT, self::PUBLISHED, self::ARCHIVED, self::SCHEDULED]],
            'checkresult' => ['type' => PARAM_RAW, 'null' => NULL_ALLOWED, 'default' => null],
            'checksum' => ['type' => PARAM_ALPHANUM],
            'userid' => ['type' => PARAM_INT, 'default' => 0],
            'restoredfrom' => ['type' => PARAM_INT, 'null' => NULL_ALLOWED, 'default' => null],
            'publishfrom' => ['type' => PARAM_INT, 'null' => NULL_ALLOWED, 'default' => null],
            'publishuntil' => ['type' => PARAM_INT, 'null' => NULL_ALLOWED, 'default' => null],
        ];
    }

    /**
     * Prevent changes of the document of an existing revision.
     *
     * @return void
     * @throws \coding_exception
     */
    protected function before_update() {
        $stored = self::get_record(['id' => $this->get('id')]);
        $changed = $stored && ($stored->get('document') !== $this->get('document')
            || $stored->get('checksum') !== $this->get('checksum'));
        if ($changed) {
            throw new \coding_exception('Revisions are immutable.');
        }
    }
}
