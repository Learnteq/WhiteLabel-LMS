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

namespace theme_ltq\local;

/**
 * Removes active content from SVG logos (US-E15-001 AK3).
 *
 * Works with an allowlist: only drawing elements of the SVG namespace stay. Scripts, foreignObject, animation
 * elements (set, animate and others, which can rewrite links), links (a, unwrapped, the drawing stays) and every
 * other element are removed. Event handler attributes (on*) are removed, as is every reference that is not a fragment
 * within the file or an embedded raster image. Before values are checked, white space and control characters are
 * removed, so "java&#9;script:" is found as well. Style sheets with @import or external url() are removed.
 * Files that cannot be parsed are replaced by an empty SVG.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class svg_sanitiser {
    /** @var string Namespace of SVG. */
    private const SVG_NS = 'http://www.w3.org/2000/svg';

    /** @var string[] Elements that stay (lower case local names). */
    private const ALLOWED_ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline',
        'polygon', 'text', 'tspan', 'textpath', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask',
        'pattern', 'marker', 'image', 'style', 'filter', 'feblend', 'fecolormatrix', 'fecomponenttransfer',
        'fecomposite', 'feflood', 'fegaussianblur', 'femerge', 'femergenode', 'feoffset', 'fefunca', 'fefuncb',
        'fefuncg', 'fefuncr', 'fedropshadow', 'femorphology', 'fetile',
    ];

    /** @var string[] Elements replaced by their children. */
    private const UNWRAPPED_ELEMENTS = ['a'];

    /** @var string An empty, valid SVG. */
    private const EMPTY_SVG = '<svg xmlns="http://www.w3.org/2000/svg"/>';

    /**
     * Sanitise SVG markup.
     *
     * @param string $svg SVG markup.
     * @return string Sanitised SVG markup.
     */
    public static function sanitise(string $svg): string {
        if (trim($svg) === '' || stripos($svg, '<!ENTITY') !== false) {
            return self::EMPTY_SVG;
        }
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') {
            return self::EMPTY_SVG;
        }
        $remove = [];
        $unwrap = [];
        foreach ($dom->getElementsByTagName('*') as $element) {
            $name = strtolower($element->localName);
            $svgns = $element->namespaceURI === null || $element->namespaceURI === self::SVG_NS;
            if ($svgns && in_array($name, self::UNWRAPPED_ELEMENTS, true)) {
                $unwrap[] = $element;
            } else if (!$svgns || !in_array($name, self::ALLOWED_ELEMENTS, true)) {
                $remove[] = $element;
                continue;
            }
            if ($name === 'style' && self::is_unsafe_value($element->textContent)) {
                $remove[] = $element;
                continue;
            }
            $attributes = [];
            foreach ($element->attributes as $attribute) {
                $attributes[] = $attribute;
            }
            foreach ($attributes as $attribute) {
                $attrname = strtolower($attribute->localName);
                $value = self::normalise($attribute->value);
                $isref = in_array($attrname, ['href', 'src'], true);
                $unsafe = str_starts_with($attrname, 'on')
                    || ($isref && !str_starts_with($value, '#') && !preg_match('#^data:image/(png|jpeg|gif|webp);#i', $value))
                    || self::is_unsafe_value($attribute->value);
                if ($unsafe) {
                    $element->removeAttributeNode($attribute);
                }
            }
        }
        foreach ($remove as $element) {
            $element->parentNode?->removeChild($element);
        }
        foreach ($unwrap as $element) {
            $parent = $element->parentNode;
            if (!$parent) {
                continue;
            }
            while ($element->firstChild) {
                $parent->insertBefore($element->firstChild, $element);
            }
            $parent->removeChild($element);
        }
        return $dom->saveXML($dom->documentElement);
    }

    /**
     * Value without white space and control characters, which browsers ignore in URL schemes.
     *
     * @param string $value Attribute value or style sheet.
     * @return string
     */
    private static function normalise(string $value): string {
        return preg_replace('/[\x00-\x20\x7f]+/', '', $value);
    }

    /**
     * Whether a value contains a script URL, an external url() or an @import.
     *
     * @param string $value Attribute value or style sheet.
     * @return bool
     */
    private static function is_unsafe_value(string $value): bool {
        $value = self::normalise($value);
        return (bool) preg_match('/(javascript|vbscript):|data:text\/html|@import|url\([\'"]?(https?:|\/\/)/i', $value);
    }

    /**
     * Sanitise the SVG file of a theme setting in place.
     *
     * @param string $setting Name of the setting (equals the file area).
     * @return bool Whether a file was sanitised.
     */
    public static function sanitise_setting_file(string $setting): bool {
        $filepath = get_config('theme_ltq', $setting);
        if (empty($filepath)) {
            return false;
        }
        $fs = get_file_storage();
        $context = \context_system::instance();
        $file = $fs->get_file($context->id, 'theme_ltq', $setting, 0, '/', ltrim($filepath, '/'));
        if (!$file || !preg_match('/\.svg$/i', $file->get_filename())) {
            return false;
        }
        $clean = self::sanitise($file->get_content());
        if ($clean === $file->get_content()) {
            return false;
        }
        $record = [
            'contextid' => $context->id, 'component' => 'theme_ltq', 'filearea' => $setting, 'itemid' => 0,
            'filepath' => '/', 'filename' => $file->get_filename(),
        ];
        $file->delete();
        $fs->create_file_from_string($record, $clean);
        return true;
    }
}
