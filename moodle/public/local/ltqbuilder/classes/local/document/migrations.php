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
 * Migration chain of the page schema between major versions (ADR-0024 decision 5).
 *
 * Version 1 is the first published major version, so the chain is empty. A future major version N adds one
 * step from N - 1 to N here; every major version is read for at least two major releases of the suite.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class migrations {
    /**
     * Steps that bring a document of the given major version to the current major version.
     *
     * @param int $major Major version of the document.
     * @return callable[] Callables with signature function(\stdClass $doc): void, in order.
     */
    public static function page_steps(int $major): array {
        $steps = [];
        $current = document::major(document::SCHEMA_VERSION);
        for ($version = $major; $version < $current; $version++) {
            $method = 'page_from_' . $version;
            if (!method_exists(self::class, $method)) {
                throw new \moodle_exception('schemaversionunsupported', 'local_ltqbuilder', '', $version . '.x');
            }
            $steps[] = [self::class, $method];
        }
        return $steps;
    }
}
