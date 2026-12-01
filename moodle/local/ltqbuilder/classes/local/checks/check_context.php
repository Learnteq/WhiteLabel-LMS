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

namespace local_ltqbuilder\local\checks;

use local_ltqbuilder\block\base;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\media;
use local_ltqbuilder\local\registry;

/**
 * Everything a rule needs: kind of the page, document, blocks with their types and the media of the page.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class check_context {
    /** @var array[] Blocks of known types in document order, document entries with keys type and position added. */
    public readonly array $blocks;

    /** @var array[] Blocks of unknown types. */
    public readonly array $unknown;

    /** @var int Level of the first heading of the page. */
    public readonly int $headingstart;

    /**
     * Constructor.
     *
     * @param string $kind Kind of the page.
     * @param string $pagelang Language of the page record, empty for all.
     * @param \stdClass $doc Document in the current version.
     * @param media|null $media Media of the page, null if the page has no files yet.
     */
    public function __construct(
        /** @var string Kind of the page. */
        public readonly string $kind,
        /** @var string Language of the page record. */
        public readonly string $pagelang,
        /** @var \stdClass Document. */
        public readonly \stdClass $doc,
        /** @var media|null Media of the page. */
        public readonly ?media $media = null,
    ) {
        $blocks = [];
        $unknown = [];
        foreach (document::blocks($doc) as $position => $entry) {
            $entry['position'] = $position + 1;
            $type = registry::get((string) $entry['block']->type);
            if ($type === null || (int) $entry['block']->version !== $type->get_version()) {
                $unknown[] = $entry;
                continue;
            }
            $entry['type'] = $type;
            $blocks[] = $entry;
        }
        $this->blocks = $blocks;
        $this->unknown = $unknown;
        $this->headingstart = (int) ($doc->meta->headingStart ?? 1);
    }

    /**
     * Block type of an entry.
     *
     * @param array $entry Block entry.
     * @return base
     */
    public static function type(array $entry): base {
        return $entry['type'];
    }

    /**
     * Background of the section of an entry.
     *
     * @param array $entry Block entry.
     * @return string
     */
    public static function background(array $entry): string {
        return (string) ($entry['sectionobj']->background ?? 'surface');
    }
}
