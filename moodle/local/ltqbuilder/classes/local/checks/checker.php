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

use local_ltqbuilder\local\media;
use local_ltqbuilder\persistent\page;

/**
 * Runs the eleven accessibility rules before publication (ADR-0015 decision 9, Phase 5 section 5.7).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class checker {
    /**
     * Rule classes in the order of their identifiers.
     *
     * @return rule[]
     */
    public static function rules(): array {
        return [
            new rules\r01_alt_text(),
            new rules\r02_contrast(),
            new rules\r03_headings(),
            new rules\r04_link_text(),
            new rules\r05_media(),
            new rules\r06_text_on_image(),
            new rules\r07_motion(),
            new rules\r08_language(),
            new rules\r09_landmarks(),
            new rules\r10_login_block(),
            new rules\r11_budget(),
        ];
    }

    /**
     * Check a document of a page.
     *
     * @param page $page Page.
     * @param \stdClass $doc Document in the current version.
     * @return result
     */
    public static function run(page $page, \stdClass $doc): result {
        $media = $page->get('id') ? new media($page->get_context(), (int) $page->get('id')) : null;
        return self::run_document((string) $page->get('kind'), (string) $page->get('lang'), $doc, $media);
    }

    /**
     * Check a document.
     *
     * @param string $kind Kind of the page.
     * @param string $pagelang Language of the page record.
     * @param \stdClass $doc Document.
     * @param media|null $media Media of the page.
     * @return result
     */
    public static function run_document(string $kind, string $pagelang, \stdClass $doc, ?media $media = null): result {
        $context = new check_context($kind, $pagelang, $doc, $media);
        $result = new result();
        foreach ($context->unknown as $entry) {
            $result->add('UNAVAILABLE', result::WARNING, 'unavailable', ['type' => $entry['block']->type], $entry);
        }
        foreach (self::rules() as $rule) {
            $rule->check($context, $result);
        }
        return $result;
    }
}
