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
use local_ltqbuilder\local\media;

/**
 * Rule R11 Budget: image sizes and the number of heavy and of all blocks stay within the budgets of Phase 5,
 * section 8 (warnings, US-E12-009).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r11_budget implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R11';
    }

    /** @var int Maximum size of a hero image in bytes. */
    public const HERO_BYTES = 153600;

    /** @var int Maximum size of other images in bytes. */
    public const IMAGE_BYTES = 102400;

    /** @var int Maximum number of heavy blocks (data blocks, blocks with scripts). */
    public const HEAVY_BLOCKS = 3;

    /** @var int Maximum number of blocks on a page. */
    public const BLOCKS = 40;

    #[\Override]
    public function check(check_context $context, result $result): void {
        $heavy = 0;
        foreach ($context->blocks as $entry) {
            $type = check_context::type($entry);
            if ($type->is_heavy() || $type->get_amd_module() !== null) {
                $heavy++;
                if ($heavy === self::HEAVY_BLOCKS + 1) {
                    $result->add('R11', result::WARNING, 'r11_heavy', ['max' => self::HEAVY_BLOCKS], $entry, '');
                }
            }
            if ($context->media === null) {
                continue;
            }
            foreach ($type->get_images($entry['block']->props) as $image) {
                $hash = media::image_hash($entry['block']->props, (string) $image['field']);
                $file = $context->media->get((string) $image['file'], $hash);
                $max = $image['hero'] ? self::HERO_BYTES : self::IMAGE_BYTES;
                if ($file === null) {
                    $result->add(
                        'R11',
                        result::WARNING,
                        'r11_missingfile',
                        ['file' => $image['file']],
                        $entry,
                        $image['field'] . '/file'
                    );
                } else if ($file['size'] > $max) {
                    $result->add('R11', result::WARNING, 'r11_image', [
                        'file' => $image['file'],
                        'size' => display_size($file['size']),
                        'max' => display_size($max),
                    ], $entry, $image['field'] . '/file');
                }
            }
        }
        if (count($context->blocks) + count($context->unknown) > self::BLOCKS) {
            $result->add('R11', result::WARNING, 'r11_blocks', ['max' => self::BLOCKS], null, '/sections');
        }
    }
}
