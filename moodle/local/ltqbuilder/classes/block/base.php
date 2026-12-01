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

namespace local_ltqbuilder\block;

use local_ltqbuilder\local\render\render_context;

/**
 * Base class of a block type (ADR-0015 decision 4).
 *
 * A block type describes its properties with a JSON Schema fragment, renders through one Mustache template, which
 * the theme can override, and exposes facts about its content to the accessibility checks (images, links,
 * headings, media, motion, colour pairs). Block types of other plugins extend this class and are registered
 * through the hook {@see \local_ltqbuilder\hook\block_registration}. Their type names start with the name of
 * their component, for example local_ltqexample_quote.
 *
 * Properties are stdClass objects as decoded from JSON. Field paths in check findings are JSON pointers relative
 * to the properties, for example /image/alt.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {
    /** @var string[] Categories of the block library (US-E13-002). */
    public const CATEGORIES = ['head', 'content', 'media', 'structure', 'data', 'action', 'system'];

    /**
     * Type name, unique in the register, pattern ^[a-z][a-z0-9_]*$.
     *
     * @return string
     */
    abstract public function get_name(): string;

    /**
     * Current version of the properties schema. Every increase needs a migration step in migrate().
     *
     * @return int
     */
    abstract public function get_version(): int;

    /**
     * Category of the block library, one of CATEGORIES.
     *
     * @return string
     */
    abstract public function get_category(): string;

    /**
     * JSON Schema fragment of the properties in the current version, as associative array.
     *
     * @return array
     */
    abstract public function get_props_schema(): array;

    /**
     * Template context for the given properties.
     *
     * Values are escaped by the template, except values whose names end in "html", which the block type has
     * formatted with format_text() before.
     *
     * @param \stdClass $props Properties in the current version.
     * @param render_context $context Render context.
     * @return array
     */
    abstract public function export_for_template(\stdClass $props, render_context $context): array;

    /**
     * Frankenstyle name of the component that provides the type, taken from the namespace.
     *
     * @return string
     */
    public function get_component(): string {
        return explode('\\', static::class)[0];
    }

    /**
     * Localised name of the type for the library.
     *
     * @return string
     */
    public function get_title(): string {
        return $this->get_text('block:' . $this->get_name()) ?? $this->get_name();
    }

    /**
     * Localised description for the library and its search.
     *
     * @return string
     */
    public function get_description(): string {
        return $this->get_text('block:' . $this->get_name() . '_desc') ?? '';
    }

    /**
     * Icon of the type for the library, as pix identifier of the core component.
     *
     * @return string
     */
    public function get_icon(): string {
        return 'i/report';
    }

    /**
     * Mustache template of the type. Themes may override it.
     *
     * @return string
     */
    public function get_template(): string {
        return $this->get_component() . '/block/' . $this->get_name();
    }

    /**
     * AMD module the block needs on the page, loaded only when the block is used. Null for none.
     *
     * The module is initialised with the block element id as only argument.
     *
     * @return string|null
     */
    public function get_amd_module(): ?string {
        return null;
    }

    /**
     * Properties that hold rich text. The editor edits them with the rich text editor of the site; the text is cleaned
     * on saving and on rendering.
     *
     * @return string[] Property names on the top level of the properties.
     */
    public function get_richtext_fields(): array {
        return [];
    }

    /**
     * Whether the block shows data that depends on the viewer. Dynamic blocks are rendered per request with a
     * capability check and never stored in the cache of the page.
     *
     * @return bool
     */
    public function is_dynamic(): bool {
        return false;
    }

    /**
     * Whether the block weighs on the performance budget (rule R11), for example because it queries data.
     *
     * @return bool
     */
    public function is_heavy(): bool {
        return $this->is_dynamic();
    }

    /**
     * Functions the block provides for page checks, for example loginform for the mandatory login block (R10).
     *
     * @return string[]
     */
    public function provides(): array {
        return [];
    }

    /**
     * Identifiers of the accessibility rules that apply to the block, for the library and documentation.
     *
     * @return string[]
     */
    public function get_rules(): array {
        return [];
    }

    /**
     * Migrate properties by one version, from $from to $from + 1.
     *
     * @param int $from Version of the given properties.
     * @param \stdClass $props Properties.
     * @return \stdClass Properties in version $from + 1.
     * @throws \coding_exception If the type has no migration for this version.
     */
    public function migrate(int $from, \stdClass $props): \stdClass {
        throw new \coding_exception("Block type {$this->get_name()} has no migration from version {$from}.");
    }

    /**
     * Checks beyond the schema, for example on the target of a link.
     *
     * @param \stdClass $props Properties in the current version.
     * @return array[] Errors with keys path (JSON pointer relative to the properties) and message.
     */
    public function validate(\stdClass $props): array {
        return [];
    }

    /**
     * Clean the properties before they are stored. Rich text must be cleaned here (US-E13-014 AK2).
     *
     * @param \stdClass $props Properties in the current version.
     * @param \context $context Context of the page.
     * @return \stdClass
     */
    public function sanitise(\stdClass $props, \context $context): \stdClass {
        return $props;
    }

    /**
     * Headings the block renders, in document order.
     *
     * @param \stdClass $props Properties.
     * @param int $headingstart Level of the first heading of the page (1 or 2).
     * @return array[] Entries with keys field, level, text and optionally dynamic (true if the text is filled per
     *     request, for example course names; such headings are not checked for empty text).
     */
    public function get_headings(\stdClass $props, int $headingstart): array {
        return [];
    }

    /**
     * Images the block renders.
     *
     * @param \stdClass $props Properties.
     * @return array[] Entries with keys field (pointer to the image object), file, alt, decorative, hero (bool).
     */
    public function get_images(\stdClass $props): array {
        return [];
    }

    /**
     * File references the block shows: objects with the properties file and contenthash, such as images, videos and
     * caption files. Saving stamps every reference with the content hash of the file and stores an immutable copy.
     *
     * @param \stdClass $props Properties.
     * @return array[] Entries with key field (JSON pointer of the reference object, empty for the properties).
     */
    public function get_files(\stdClass $props): array {
        return array_map(fn(array $image): array => ['field' => (string) $image['field']], $this->get_images($props));
    }

    /**
     * Links the block renders.
     *
     * @param \stdClass $props Properties.
     * @return array[] Entries with keys field, text, url, newwindow.
     */
    public function get_links(\stdClass $props): array {
        return [];
    }

    /**
     * Audio and video the block renders.
     *
     * @param \stdClass $props Properties.
     * @return array[] Entries with keys field, kind (video or audio), captions, nospeech, transcript (bool).
     */
    public function get_media(\stdClass $props): array {
        return [];
    }

    /**
     * Moving content the block renders.
     *
     * @param \stdClass $props Properties.
     * @return array[] Entries with keys field, autoplay (bool), duration (seconds), pausable (bool),
     *     reducedmotion (bool, respects prefers-reduced-motion).
     */
    public function get_motion(\stdClass $props): array {
        return [];
    }

    /**
     * Text the block places on an image.
     *
     * @param \stdClass $props Properties.
     * @return array[] Entries with keys field and overlay (scrim, surface or none).
     */
    public function get_text_on_image(\stdClass $props): array {
        return [];
    }

    /**
     * Colour pairs the block renders, as builder token names (see {@see \local_ltqbuilder\local\tokens}).
     *
     * @param \stdClass $props Properties.
     * @param string $background Background token of the section.
     * @return array[] Entries with keys field, fg, bg, kind (text, large or ui), label.
     */
    public function get_colour_pairs(\stdClass $props, string $background): array {
        return [];
    }

    /**
     * Localised string of the providing component if it exists.
     *
     * @param string $identifier String identifier.
     * @return string|null
     */
    protected function get_text(string $identifier): ?string {
        if (!get_string_manager()->string_exists($identifier, $this->get_component())) {
            return null;
        }
        return get_string($identifier, $this->get_component());
    }

    /**
     * Schema fragment of an image reference, shared by the block types.
     *
     * @return array
     */
    protected static function image_schema(): array {
        return [
            'type' => 'object',
            'required' => ['file', 'decorative'],
            'additionalProperties' => false,
            'properties' => [
                'file' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255, 'pattern' => '^[^/\\\\]+$',
                    'description' => 'File name in the file area media of the page'],
                'alt' => ['type' => 'string', 'maxLength' => 250],
                'decorative' => ['type' => 'boolean'],
                'contenthash' => ['type' => 'string', 'pattern' => '^[0-9a-f]{40}$',
                    'description' => 'SHA-1 of the file content, stamped on saving; selects the immutable copy'],
            ],
        ];
    }

    /**
     * Schema properties of a file reference that is no image, for example a video or a caption file. The editor offers
     * the files of the page whose media type matches.
     *
     * @param string $mediatype Media type or range, for example video/* or text/vtt.
     * @return array Properties file and contenthash.
     */
    protected static function file_properties(string $mediatype): array {
        return [
            'file' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255, 'pattern' => '^[^/\\\\]+$',
                'contentMediaType' => $mediatype, 'description' => 'File name in the file area media of the page'],
            'contenthash' => ['type' => 'string', 'pattern' => '^[0-9a-f]{40}$',
                'description' => 'SHA-1 of the file content, stamped on saving; selects the immutable copy'],
        ];
    }

    /**
     * Schema properties of an optional block heading and its level.
     *
     * @return array Properties heading and level.
     */
    protected static function heading_properties(): array {
        return [
            'heading' => ['type' => 'string', 'maxLength' => 120],
            'level' => ['type' => 'integer', 'minimum' => 2, 'maximum' => 5],
        ];
    }

    /**
     * Levels of the optional block heading and of the item titles below it.
     *
     * @param \stdClass $props Properties with heading and level.
     * @return int[] Level of the heading and level of the items.
     */
    protected static function heading_levels(\stdClass $props): array {
        $level = (int) ($props->level ?? 2);
        return [$level, self::has_heading($props) ? min($level + 1, 6) : $level];
    }

    /**
     * Whether the optional block heading is filled.
     *
     * @param \stdClass $props Properties.
     * @return bool
     */
    protected static function has_heading(\stdClass $props): bool {
        return trim((string) ($props->heading ?? '')) !== '';
    }

    /**
     * Heading entry of the optional block heading for the checks.
     *
     * @param \stdClass $props Properties.
     * @return array[] One entry or none.
     */
    protected static function block_heading(\stdClass $props): array {
        if (!self::has_heading($props)) {
            return [];
        }
        return [['field' => '/level', 'level' => self::heading_levels($props)[0], 'text' => (string) $props->heading]];
    }

    /**
     * Template context of a file reference that is no image.
     *
     * @param \stdClass|null $reference Reference with file and contenthash, or null.
     * @param render_context $context Render context.
     * @return array|null Context with url and mimetype, or null if there is no immutable copy.
     */
    protected static function export_file(?\stdClass $reference, render_context $context): ?array {
        if ($reference === null || !isset($reference->file)) {
            return null;
        }
        $hash = isset($reference->contenthash) && is_string($reference->contenthash) ? $reference->contenthash : null;
        $file = $context->media->get((string) $reference->file, $hash);
        if ($file === null) {
            return null;
        }
        return [
            'url' => $context->media->url((string) $reference->file, $file['contenthash']),
            'mimetype' => $file['mimetype'],
        ];
    }

    /**
     * Schema fragment of a link target.
     *
     * @return array
     */
    protected static function url_schema(): array {
        return [
            'type' => 'string',
            'minLength' => 1,
            'maxLength' => 2000,
            'pattern' => '^(https?://[^\\s]+|/[^\\s]*|#[A-Za-z][A-Za-z0-9_-]*|mailto:[^\\s]+|tel:[+0-9 ()-]+)$',
        ];
    }

    /**
     * Template context of an image reference.
     *
     * @param \stdClass|null $image Image reference or null.
     * @param render_context $context Render context.
     * @param bool $lazy Whether the image may load lazily.
     * @return array|null Context with url, alt, width, height, lazy, or null if there is no image or no immutable copy
     *     of the file stamped with the content hash of the reference.
     */
    protected static function export_image(?\stdClass $image, render_context $context, bool $lazy = true): ?array {
        if ($image === null || !isset($image->file)) {
            return null;
        }
        $hash = isset($image->contenthash) && is_string($image->contenthash) ? $image->contenthash : null;
        $file = $context->media->get((string) $image->file, $hash);
        if ($file === null) {
            return null;
        }
        $decorative = !empty($image->decorative);
        return [
            'url' => $context->media->url((string) $image->file, $file['contenthash']),
            'alt' => $decorative ? '' : (string) ($image->alt ?? ''),
            'width' => $file['width'],
            'height' => $file['height'],
            'hasdimensions' => $file['width'] > 0 && $file['height'] > 0,
            'lazy' => $lazy,
        ];
    }

    /**
     * Target of a link as URL for templates. Local paths are made absolute to the site.
     *
     * @param string $url Target as stored.
     * @return string
     */
    protected static function export_url(string $url): string {
        if (str_starts_with($url, '/')) {
            return (new \moodle_url($url))->out(false);
        }
        return $url;
    }
}
