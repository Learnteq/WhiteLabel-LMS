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

namespace local_ltqbuilder\local\checks\rules;

use local_ltqbuilder\local\checks\check_context;
use local_ltqbuilder\local\checks\result;
use local_ltqbuilder\local\checks\rule;

/**
 * Rule R01 Alternative text: every image has an alternative text or is marked as decorative, and the alternative
 * text is not the file name (error, US-E13-009 AK1).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r01_alt_text implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R01';
    }

    /** @var string[] Alternative texts that say nothing about the image. */
    private const GENERIC = ['image', 'bild', 'foto', 'photo', 'picture', 'grafik', 'graphic', 'img'];

    #[\Override]
    public function check(check_context $context, result $result): void {
        foreach ($context->blocks as $entry) {
            foreach (check_context::type($entry)->get_images($entry['block']->props) as $image) {
                if ($image['decorative']) {
                    continue;
                }
                $alt = trim($image['alt']);
                $field = $image['field'] . '/alt';
                if ($alt === '') {
                    $result->add('R01', result::ERROR, 'r01_missing', [], $entry, $field);
                    continue;
                }
                $file = \core_text::strtolower(trim($image['file']));
                $name = preg_replace("/\.[a-z0-9]{2,5}$/", '', $file);
                $lower = \core_text::strtolower($alt);
                if ($lower === $file || $lower === $name || preg_match("/\.(jpe?g|png|gif|webp|avif|svg)$/i", $alt)) {
                    $result->add('R01', result::ERROR, 'r01_filename', ['alt' => $alt], $entry, $field);
                } else if (in_array($lower, self::GENERIC, true)) {
                    $result->add('R01', result::WARNING, 'r01_generic', ['alt' => $alt], $entry, $field);
                }
            }
        }
    }
}
