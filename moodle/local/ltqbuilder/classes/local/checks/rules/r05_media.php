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
 * Rule R05 Media: video has captions or is marked as without speech, audio has a transcript (error,
 * US-E13-009, US-E03-008).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class r05_media implements rule {
    #[\Override]
    public function get_id(): string {
        return 'R05';
    }

    #[\Override]
    public function check(check_context $context, result $result): void {
        foreach ($context->blocks as $entry) {
            foreach (check_context::type($entry)->get_media($entry['block']->props) as $media) {
                if ($media['kind'] === 'video' && empty($media['captions']) && empty($media['nospeech'])) {
                    $result->add('R05', result::ERROR, 'r05_captions', [], $entry, $media['field']);
                }
                if ($media['kind'] === 'audio' && empty($media['transcript'])) {
                    $result->add('R05', result::ERROR, 'r05_transcript', [], $entry, $media['field']);
                }
            }
        }
    }
}
