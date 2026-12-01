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

namespace local_ltqbuilder\local\document;

/**
 * A submitted document does not follow the schema. Carries the list of errors for the editor.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class invalid_document_exception extends \moodle_exception {
    /** @var array[] Errors with keys path and message. */
    public readonly array $errors;

    /**
     * Constructor.
     *
     * @param array[] $errors Errors with keys path and message.
     */
    public function __construct(array $errors) {
        $this->errors = $errors;
        $first = $errors[0] ?? ['path' => '/', 'message' => ''];
        parent::__construct('documentinvalid', 'local_ltqbuilder', '', (object) [
            'count' => count($errors),
            'path' => $first['path'],
            'message' => $first['message'],
        ]);
    }
}
