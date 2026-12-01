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

namespace local_ltqbuilder\local;

/**
 * Rich text of builder blocks: cleaning on save, formatting on output, facts for the checks.
 *
 * Cleaning uses the HTML Purifier of the core (clean_text()). Afterwards style attributes and embedded media are
 * removed, because blocks must not carry inline styles (CSP, ADR-0015 decision 8) and images need the image block
 * with its alternative text rule. Output uses format_text() with noclean false, so filters run and the text is
 * cleaned once more.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class richtext {
    /** @var string[] Elements removed with their content. */
    private const REMOVE = ['img', 'picture', 'video', 'audio', 'iframe', 'object', 'embed', 'script', 'style', 'form',
        'input', 'button', 'select', 'textarea', 'svg', 'math'];

    /**
     * Clean rich text before it is stored.
     *
     * @param string $html Submitted HTML.
     * @return string
     */
    public static function clean(string $html): string {
        return self::strip(clean_text($html, FORMAT_HTML));
    }

    /**
     * Format rich text for output.
     *
     * @param string $html Stored HTML.
     * @param \context $context Context of the page, for filters.
     * @return string
     */
    public static function format(string $html, \context $context): string {
        $formatted = format_text($html, FORMAT_HTML, ['context' => $context, 'noclean' => false, 'para' => false]);
        return self::strip($formatted);
    }

    /**
     * Remove style attributes, event handler attributes and embedded media.
     *
     * @param string $html HTML fragment.
     * @return string
     */
    public static function strip(string $html): string {
        if (trim($html) === '') {
            return '';
        }
        [$doc, $root] = self::parse($html);
        $xpath = new \DOMXPath($doc);
        foreach (self::REMOVE as $tag) {
            foreach (iterator_to_array($xpath->query('.//' . $tag, $root)) as $node) {
                $node->parentNode->removeChild($node);
            }
        }
        return self::serialise($doc, $root);
    }

    /**
     * Remove style attributes and event handler attributes, keep all elements.
     *
     * @param string $html HTML fragment.
     * @return string
     */
    public static function remove_attributes(string $html): string {
        if (trim($html) === '') {
            return '';
        }
        [$doc, $root] = self::parse($html);
        return self::serialise($doc, $root);
    }

    /**
     * Remove style and event handler attributes below the root and serialise its children.
     *
     * @param \DOMDocument $doc Document.
     * @param \DOMElement $root Wrapper element.
     * @return string
     */
    private static function serialise(\DOMDocument $doc, \DOMElement $root): string {
        $xpath = new \DOMXPath($doc);
        foreach (iterator_to_array($xpath->query('.//@*', $root)) as $attribute) {
            $name = strtolower($attribute->nodeName);
            if ($name === 'style' || str_starts_with($name, 'on')) {
                $attribute->ownerElement->removeAttributeNode($attribute);
            }
        }
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return $out;
    }

    /**
     * Headings in rich text.
     *
     * @param string $html HTML fragment.
     * @return array[] Entries with keys level and text.
     */
    public static function headings(string $html): array {
        if (trim($html) === '') {
            return [];
        }
        [$doc, $root] = self::parse($html);
        $result = [];
        foreach ((new \DOMXPath($doc))->query('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6', $root) as $node) {
            $result[] = ['level' => (int) substr($node->nodeName, 1), 'text' => trim($node->textContent)];
        }
        return $result;
    }

    /**
     * Links in rich text.
     *
     * @param string $html HTML fragment.
     * @return array[] Entries with keys text, url, newwindow.
     */
    public static function links(string $html): array {
        if (trim($html) === '') {
            return [];
        }
        [$doc, $root] = self::parse($html);
        $result = [];
        foreach ((new \DOMXPath($doc))->query('.//a[@href]', $root) as $node) {
            $text = trim(preg_replace('/\s+/u', ' ', $node->textContent));
            if ($text === '' && $node->hasAttribute('aria-label')) {
                $text = trim($node->getAttribute('aria-label'));
            }
            $result[] = [
                'text' => $text,
                'url' => $node->getAttribute('href'),
                'newwindow' => strtolower($node->getAttribute('target')) === '_blank',
            ];
        }
        return $result;
    }

    /**
     * Parse an HTML fragment into a wrapper element.
     *
     * @param string $html HTML fragment.
     * @return array The DOMDocument and the wrapper element.
     */
    private static function parse(string $html): array {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"?><div id="ltqbuilder-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $doc->getElementById('ltqbuilder-root') ?? $doc->documentElement;
        return [$doc, $root];
    }
}
