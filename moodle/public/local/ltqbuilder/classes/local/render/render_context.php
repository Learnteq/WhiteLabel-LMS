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

namespace local_ltqbuilder\local\render;

use local_ltqbuilder\local\media;
use local_ltqbuilder\local\starter\sample;

/**
 * Values a block type needs while it exports its template context.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class render_context {
    /**
     * Constructor.
     *
     * @param \context $context Context of the page.
     * @param int $pageid Page id.
     * @param int $headingstart Level of the first heading (1 or 2).
     * @param string $lang Language of the page.
     * @param media $media Media of the page.
     * @param bool $preview Whether the page is rendered as preview of an unpublished revision.
     * @param sample|null $sample Example data of a starter site package; data blocks then show it instead of the data
     *     of the site (preview of a starter site before installation, US-E12-011).
     */
    public function __construct(
        /** @var \context Context of the page. */
        public readonly \context $context,
        /** @var int Page id. */
        public readonly int $pageid,
        /** @var int Level of the first heading. */
        public readonly int $headingstart,
        /** @var string Language of the page. */
        public readonly string $lang,
        /** @var media Media of the page. */
        public readonly media $media,
        /** @var bool Whether this is a preview. */
        public readonly bool $preview = false,
        /** @var sample|null Example data of a starter site package. */
        public readonly ?sample $sample = null,
    ) {
    }
}
