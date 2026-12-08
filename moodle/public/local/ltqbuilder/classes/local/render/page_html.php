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

use local_ltqbuilder\local\checks\result;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\media;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;
use local_ltqbuilder\local\richtext;
use local_ltqbuilder\local\schema\validator;
use local_ltqbuilder\local\starter\sample;
use local_ltqbuilder\persistent\page;
use local_ltqbuilder\persistent\revision;

/**
 * Server side rendering of builder pages (ADR-0015 decision 3, US-E13-001 AK3).
 *
 * Every block renders through its Mustache template, which the theme can override. Static blocks are cached in the
 * MUC per page, revision, language, visibility variant, theme, theme revision and block register; dynamic blocks are
 * left as placeholders in the cache and rendered per request with their capability checks. Unknown block types are
 * left out, not deleted. Blocks whose type was unknown when the revision was checked stay left out even if a plugin
 * registers the type later, because the accessibility checks never saw them; every block is validated against
 * the schema of its type and cleaned again before it is rendered (QA-B0.1.0-012). The output carries no style
 * attributes; design values are token classes.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page_html {
    /**
     * Published page of a kind in a context for the current viewer, or an empty string.
     *
     * @param string $kind Kind of the page.
     * @param \context $context Context.
     * @return string
     */
    public static function render_published(string $kind, \context $context): string {
        $page = page_manager::find_page($context, $kind, null, true);
        if ($page === null || !self::can_view($page)) {
            return '';
        }
        $revision = page_manager::get_published($page);
        return $revision ? self::render($page, $revision) : '';
    }

    /**
     * Whether the current user may see a published page.
     *
     * @param page $page Page.
     * @return bool
     */
    public static function can_view(page $page): bool {
        return match ($page->get('visibility')) {
            'public' => true,
            'loggedin' => isloggedin() && !isguestuser(),
            default => false,
        };
    }

    /**
     * Render a revision of a page.
     *
     * @param page $page Page.
     * @param revision $revision Revision.
     * @param string|null $previewtoken Token of a preview; previews are never cached.
     * @param array|null $viewer Viewer of a preview (keys loggedin and roles, see preview_document::viewer()), null for
     *     the current person.
     * @return string HTML.
     */
    public static function render(page $page, revision $revision, ?string $previewtoken = null, ?array $viewer = null): string {
        try {
            $doc = page_manager::load_document($revision);
        } catch (\Throwable $e) {
            debugging('Builder page ' . $page->get('id') . ' could not be read: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return '';
        }
        $roles = $viewer !== null ? self::named_roles($doc, $viewer['roles']) : self::viewer_roles($doc, $page->get_context());
        $variant = self::variant_of($viewer !== null ? !empty($viewer['loggedin']) : isloggedin() && !isguestuser(), $roles);
        $cache = \cache::make('local_ltqbuilder', 'rendered');
        $key = self::cache_key($page, $revision, current_language(), $variant);
        $entry = $previewtoken === null ? $cache->get($key) : false;
        if ($entry === false) {
            $entry = self::render_static($page, $doc, $variant, $roles, $previewtoken, self::unchecked_blocks($revision));
            if ($previewtoken === null) {
                $cache->set($key, $entry);
            }
        }
        return self::complete($page, $doc, $entry, $previewtoken);
    }

    /**
     * Render an unsaved document of the editor for the preview (US-E13-010 AK1). Never cached.
     *
     * @param page $page Page.
     * @param \stdClass $doc Prepared document (validated and cleaned).
     * @param string $previewtoken Token of the preview.
     * @param array $viewer Viewer with keys loggedin and roles.
     * @return string HTML.
     */
    public static function render_document(page $page, \stdClass $doc, string $previewtoken, array $viewer): string {
        try {
            $doc = document::copy($doc);
            document::migrate($doc);
        } catch (\Throwable $e) {
            return '';
        }
        $roles = self::named_roles($doc, $viewer['roles'] ?? []);
        $variant = self::variant_of(!empty($viewer['loggedin']), $roles);
        $entry = self::render_static($page, $doc, $variant, $roles, $previewtoken);
        return self::complete($page, $doc, $entry, $previewtoken);
    }

    /**
     * Render a document of a starter site package for the preview before installation (US-E12-011).
     *
     * Media come from the package and data blocks show the example data of the package, so nothing of the site is
     * read or created. All blocks are rendered as for a guest; block modules are not loaded.
     *
     * @param \stdClass $doc Document with preview ids, validated.
     * @param media $media Media of the package.
     * @param sample $sample Example data of the package.
     * @return string HTML.
     */
    public static function render_package(\stdClass $doc, media $media, sample $sample): string {
        $doc = document::copy($doc);
        document::migrate($doc);
        $context = new render_context(
            \context_system::instance(),
            0,
            (int) ($doc->meta->headingStart ?? 1),
            (string) $doc->meta->lang,
            $media,
            true,
            $sample,
        );
        $entry = self::render_sections($doc, $context, document::uuid(), 'g', [], []);
        $replace = [];
        foreach ($entry['dynamic'] as $placeholder => $json) {
            $replace[$placeholder] = self::guard(self::render_block(json_decode($json), $context));
        }
        return strtr($entry['html'], $replace);
    }

    /**
     * Cache key of a rendered page.
     *
     * @param page $page Page.
     * @param revision $revision Revision.
     * @param string $lang Language.
     * @param string $variant Visibility variant.
     * @return string
     */
    public static function cache_key(page $page, revision $revision, string $lang, string $variant): string {
        global $PAGE;
        $parts = [
            'p' . $page->get('id'),
            'r' . $revision->get('id'),
            preg_replace('/[^a-z0-9_]/', '', $lang),
            $variant,
            preg_replace('/[^a-z0-9_]/', '', (string) $PAGE->theme->name),
            't' . theme_get_revision(),
            registry::signature(),
        ];
        return implode('_', $parts);
    }

    /**
     * Ids of the blocks whose type was unknown when the revision was last checked (on saving and on publishing).
     *
     * @param revision $revision Revision.
     * @return array Block ids as keys.
     */
    public static function unchecked_blocks(revision $revision): array {
        $stored = result::from_json($revision->get('checkresult'));
        $ids = [];
        foreach ($stored ? $stored->get_findings() : [] as $finding) {
            if ($finding['rule'] === 'UNAVAILABLE' && $finding['blockid'] !== '') {
                $ids[$finding['blockid']] = true;
            }
        }
        return $ids;
    }

    /**
     * Visibility variant of the current viewer: audience and the matching roles named in the document.
     *
     * @param \stdClass $doc Document.
     * @param \context $context Context of the page.
     * @return string Short alphanumeric key.
     */
    public static function variant(\stdClass $doc, \context $context): string {
        return self::variant_of(isloggedin() && !isguestuser(), self::viewer_roles($doc, $context));
    }

    /**
     * Visibility variant of an audience and roles.
     *
     * @param bool $loggedin Whether the viewer is logged in.
     * @param string[] $roles Roles named in the document that the viewer has, sorted.
     * @return string
     */
    private static function variant_of(bool $loggedin, array $roles): string {
        $audience = $loggedin ? 'u' : 'g';
        return $roles ? $audience . substr(sha1(implode(',', $roles)), 0, 8) : $audience;
    }

    /**
     * Roles of a preview viewer that the document names.
     *
     * @param \stdClass $doc Document.
     * @param string[] $roles Short names.
     * @return string[]
     */
    private static function named_roles(\stdClass $doc, array $roles): array {
        $named = [];
        foreach (document::blocks($doc) as $entry) {
            foreach ($entry['block']->visibility->roles ?? [] as $role) {
                $named[$role] = true;
            }
        }
        $result = array_values(array_filter($roles, fn($role) => isset($named[$role])));
        sort($result);
        return $result;
    }

    /**
     * Short names of the roles named in the document that the viewer has in the context of the page.
     *
     * @param \stdClass $doc Document.
     * @param \context $context Context.
     * @return string[]
     */
    private static function viewer_roles(\stdClass $doc, \context $context): array {
        $named = [];
        foreach (document::blocks($doc) as $entry) {
            foreach ($entry['block']->visibility->roles ?? [] as $role) {
                $named[$role] = true;
            }
        }
        if (!$named || !isloggedin()) {
            return [];
        }
        $has = [];
        foreach (get_user_roles($context, 0, true) as $assignment) {
            if (isset($named[$assignment->shortname])) {
                $has[$assignment->shortname] = true;
            }
        }
        $result = array_keys($has);
        sort($result);
        return $result;
    }

    /**
     * Whether a block is shown to the current viewer.
     *
     * @param \stdClass $block Block.
     * @param string $variant Visibility variant.
     * @param string[] $roles Roles of the viewer named in the document.
     * @return bool
     */
    private static function is_visible(\stdClass $block, string $variant, array $roles): bool {
        $visibility = $block->visibility ?? null;
        if (!$visibility instanceof \stdClass) {
            return true;
        }
        $audience = $visibility->audience ?? 'all';
        $loggedin = $variant[0] === 'u';
        if (($audience === 'guests' && $loggedin) || ($audience === 'loggedin' && !$loggedin)) {
            return false;
        }
        if (!empty($visibility->roles) && !array_intersect($visibility->roles, $roles)) {
            return false;
        }
        if (!empty($visibility->langs) && !in_array(current_language(), $visibility->langs, true)) {
            return false;
        }
        return true;
    }

    /**
     * Render the static part of the page. Dynamic blocks become placeholders.
     *
     * @param page $page Page.
     * @param \stdClass $doc Document.
     * @param string $variant Visibility variant.
     * @param string[] $roles Roles of the viewer named in the document.
     * @param string|null $previewtoken Preview token.
     * @param array $unchecked Ids of blocks the checks of the revision did not cover, as keys.
     * @return array Keys html, dynamic (placeholder => block JSON), amd (list of module and element id).
     */
    private static function render_static(
        page $page,
        \stdClass $doc,
        string $variant,
        array $roles,
        ?string $previewtoken,
        array $unchecked = []
    ): array {
        $context = self::render_context($page, $doc, $previewtoken);
        return self::render_sections($doc, $context, (string) $page->get('uuid'), $variant, $roles, $unchecked);
    }

    /**
     * Render the sections of a document. Dynamic blocks become placeholders.
     *
     * @param \stdClass $doc Document.
     * @param render_context $context Render context.
     * @param string $uuid Portable id of the page.
     * @param string $variant Visibility variant.
     * @param string[] $roles Roles of the viewer named in the document.
     * @param array $unchecked Ids of blocks the checks of the revision did not cover, as keys.
     * @return array Keys html, dynamic (placeholder => block JSON), amd (list of module and element id).
     */
    private static function render_sections(
        \stdClass $doc,
        render_context $context,
        string $uuid,
        string $variant,
        array $roles,
        array $unchecked
    ): array {
        global $OUTPUT;
        $dynamic = [];
        $amd = [];
        $sections = [];
        foreach ($doc->sections as $section) {
            $columns = [];
            foreach ($section->columns as $column) {
                $html = '';
                foreach ($column->blocks as $block) {
                    $type = registry::get($block->type);
                    if (
                        $type === null || $block->version !== $type->get_version() || isset($unchecked[(string) $block->id])
                            || !self::is_visible($block, $variant, $roles)
                    ) {
                        continue;
                    }
                    if ($type->is_dynamic()) {
                        $placeholder = '<!--ltqbuilder:' . random_string(20) . '-->';
                        $dynamic[$placeholder] = json_encode($block);
                        $html .= $placeholder;
                    } else {
                        $html .= self::render_block($block, $context);
                    }
                    if ($type->get_amd_module() !== null) {
                        $amd[] = [$type->get_amd_module(), 'ltq-block-' . $block->id];
                    }
                }
                $columns[] = ['span' => (int) $column->span, 'html' => $html];
            }
            $label = trim((string) ($section->label ?? ''));
            $sections[] = $OUTPUT->render_from_template('local_ltqbuilder/section', [
                'id' => $section->id,
                'landmark' => !empty($section->landmark) && $label !== '',
                'label' => $label,
                'layout' => $section->layout,
                'background' => $section->background ?? 'surface',
                'spacing' => $section->spacing ?? 'm',
                'columns' => $columns,
                'columncount' => count($columns),
            ]);
        }
        $html = $OUTPUT->render_from_template('local_ltqbuilder/page', [
            'uuid' => $uuid,
            'lang' => str_replace('_', '-', (string) $doc->meta->lang),
            'sectionshtml' => implode("\n", $sections),
        ]);
        return ['html' => self::guard($html), 'dynamic' => $dynamic, 'amd' => $amd];
    }

    /**
     * Fill the placeholders of dynamic blocks and initialise block modules.
     *
     * @param page $page Page.
     * @param \stdClass $doc Document.
     * @param array $entry Cache entry.
     * @param string|null $previewtoken Preview token.
     * @return string
     */
    private static function complete(page $page, \stdClass $doc, array $entry, ?string $previewtoken): string {
        global $PAGE;
        $html = $entry['html'];
        if ($entry['dynamic']) {
            $context = self::render_context($page, $doc, $previewtoken);
            $replace = [];
            foreach ($entry['dynamic'] as $placeholder => $json) {
                $replace[$placeholder] = self::guard(self::render_block(json_decode($json), $context));
            }
            $html = strtr($html, $replace);
        }
        foreach ($entry['amd'] as [$module, $elementid]) {
            $PAGE->requires->js_call_amd($module, 'init', [$elementid]);
        }
        return $html;
    }

    /**
     * Render one block inside an error boundary.
     *
     * @param \stdClass $block Block.
     * @param render_context $context Render context.
     * @return string
     */
    public static function render_block(\stdClass $block, render_context $context): string {
        global $OUTPUT;
        $type = registry::get((string) $block->type);
        if ($type === null || ($block->version ?? null) !== $type->get_version() || !($block->props ?? null) instanceof \stdClass) {
            return '';
        }
        try {
            $errors = (new validator($type->get_props_schema()))->validate($block->props);
            $errors = array_merge($errors, $errors ? [] : $type->validate($block->props));
            if ($errors) {
                debugging("Block {$block->id} of type {$block->type} does not follow its schema and is left out.", DEBUG_DEVELOPER);
                return '';
            }
            // Clean again: the stored properties may predate the registration of the type or a stricter cleaning.
            $props = $type->sanitise(document::copy($block->props), $context->context);
            $data = $type->export_for_template($props, $context);
            $inner = $OUTPUT->render_from_template($type->get_template(), $data);
        } catch (\Throwable $e) {
            debugging("Block {$block->id} of type {$block->type} could not be rendered: " . $e->getMessage(), DEBUG_DEVELOPER);
            return '';
        }
        if (trim($inner) === '') {
            return '';
        }
        $attributes = [
            'id' => 'ltq-block-' . $block->id,
            'data-ltq-block' => $block->type,
        ];
        if (!empty($block->lang)) {
            $attributes['lang'] = str_replace('_', '-', $block->lang);
        }
        return \html_writer::div($inner, 'ltq-block ltq-block-' . $block->type, $attributes);
    }

    /**
     * Render context of a page.
     *
     * @param page $page Page.
     * @param \stdClass $doc Document.
     * @param string|null $previewtoken Preview token.
     * @return render_context
     */
    private static function render_context(page $page, \stdClass $doc, ?string $previewtoken): render_context {
        $context = $page->get_context();
        return new render_context(
            $context,
            (int) $page->get('id'),
            (int) ($doc->meta->headingStart ?? 1),
            (string) $doc->meta->lang,
            new media($context, (int) $page->get('id'), $previewtoken),
            $previewtoken !== null,
        );
    }

    /**
     * Remove style attributes and event handlers that a theme override or a filter may have added.
     *
     * @param string $html Rendered HTML.
     * @return string
     */
    public static function guard(string $html): string {
        if (!preg_match('/<[^>]+\s(style|on[a-z]+)\s*=/i', $html)) {
            return $html;
        }
        debugging('Builder output contained style or event handler attributes, they were removed.', DEBUG_DEVELOPER);
        return richtext::remove_attributes($html);
    }

    /**
     * Immutable copies of images a revision shows, as contenthash/filename, for the access check of the file area.
     *
     * Blocks the checks of the revision did not cover are left out, as on the page.
     *
     * @param revision $revision Revision.
     * @return string[]
     */
    public static function referenced_files(revision $revision): array {
        try {
            $doc = page_manager::load_document($revision);
        } catch (\Throwable $e) {
            return [];
        }
        $unchecked = self::unchecked_blocks($revision);
        foreach ($doc->sections ?? [] as $section) {
            foreach ($section->columns ?? [] as $column) {
                $column->blocks = array_values(array_filter(
                    $column->blocks ?? [],
                    fn($block) => $block instanceof \stdClass && !isset($unchecked[(string) ($block->id ?? '')])
                ));
            }
        }
        return media::references($doc);
    }
}
