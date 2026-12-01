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

use local_ltqbuilder\builder_setup;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/builder_setup.php');

/**
 * Tests of the server side rendering and its cache.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(page_html::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(render_context::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\local\media::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\block\hero::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\block\heading::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\block\text::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\block\image::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\block\button::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\block\cardgrid::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\block\courselist::class)]
final class page_html_test extends \advanced_testcase {
    use builder_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks();
    }

    #[\Override]
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    /**
     * A document with every block type of the builder.
     *
     * @param string $buttonvariant Variant of the button block.
     * @return \stdClass
     */
    private static function full_doc(string $buttonvariant = 'secondary'): \stdClass {
        return self::doc([
            self::block('hero', ['heading' => 'Learn <script>alert(1)</script>', 'text' => 'Courses & more',
                'image' => ['file' => 'hero.png', 'alt' => 'Campus "North"', 'decorative' => false], 'overlay' => 'scrim',
                'actions' => [['label' => 'Browse courses', 'url' => '/course/', 'variant' => 'primary']]]),
            self::block('heading', ['text' => 'Our offer', 'level' => 2]),
            self::block('text', ['html' => '<p>Welcome</p><h3>Details</h3>']),
            self::block('image', ['file' => 'hero.png', 'decorative' => true, 'caption' => 'Our campus', 'ratio' => '16:9']),
            self::block('button', ['label' => 'Register now', 'url' => 'https://example.org/register', 'newwindow' => true,
                'variant' => $buttonvariant], 2),
            self::block('cardgrid', ['heading' => 'Start here', 'level' => 2,
                'items' => [['title' => 'For students', 'text' => 'Find courses', 'url' => '/my/'], ['title' => 'Teachers']]]),
            self::block('courselist', ['source' => 'category', 'categoryid' => 1, 'heading' => 'Courses', 'level' => 2,
                'showsummary' => true]),
        ]);
    }

    /**
     * Store an image in the working area of the media of a page, replacing a file of the same name.
     *
     * @param int $pageid Page id.
     * @param string $fixture Image in lib/tests/fixtures.
     * @return \stored_file
     */
    private function add_image(int $pageid, string $fixture = 'gd-logo.png'): \stored_file {
        global $CFG;
        $record = ['contextid' => \context_system::instance()->id, 'component' => 'local_ltqbuilder', 'filearea' => 'media',
            'itemid' => $pageid, 'filepath' => '/', 'filename' => 'hero.png'];
        $fs = get_file_storage();
        if ($old = $fs->get_file($record['contextid'], 'local_ltqbuilder', 'media', $pageid, '/', 'hero.png')) {
            $old->delete();
        }
        return $fs->create_file_from_pathname($record, $CFG->dirroot . '/lib/tests/fixtures/' . $fixture);
    }

    /**
     * Create the front page with the full document and its image, saved so that the image is stamped.
     *
     * @param string $buttonvariant Variant of the button block.
     * @return \local_ltqbuilder\persistent\page
     */
    private function create_full_page(string $buttonvariant = 'secondary'): \local_ltqbuilder\persistent\page {
        $page = $this->create_frontpage(self::full_doc($buttonvariant));
        $this->add_image((int) $page->get('id'));
        page_manager::save_draft($page, self::full_doc($buttonvariant), (int) get_admin()->id, (int) $page->get('draftrevid'));
        page_manager::release_lock($page, (int) get_admin()->id);
        return $page;
    }

    public function test_render_all_blocks_without_style_attributes(): void {
        $this->getDataGenerator()->create_course(['fullname' => 'Project management', 'summary' => '<p>Basics</p>']);
        $page = $this->create_full_page();
        $html = page_html::render($page, page_manager::get_draft($page));

        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('Learn &lt;script&gt;alert(1)&lt;/script&gt;', $html, 'Plain text is escaped.');
        $this->assertStringContainsString('alt="Campus &quot;North&quot;"', $html);
        $this->assertStringContainsString('<section class="ltq-section ltq-bg-surface ltq-space-m"', $html);
        $this->assertStringContainsString('aria-label="Welcome"', $html);
        $this->assertStringContainsString('<h2 class="ltq-hero-heading">', $html, 'The hero heading starts at headingStart.');
        $this->assertStringContainsString('<h3 class="ltq-card-title">', $html);
        $this->assertStringContainsString('<figcaption class="ltq-figure-caption">Our campus</figcaption>', $html);
        $this->assertStringContainsString('alt=""', $html, 'Decorative images have an empty alternative text.');
        $this->assertStringContainsString('target="_blank" rel="noopener"', $html);
        $this->assertStringContainsString(get_string('opensinnewwindow', 'local_ltqbuilder'), $html);
        $this->assertStringContainsString('Project management', $html);
        $this->assertStringContainsString('width="', $html);
        $this->assertStringContainsString('lang="en"', $html);
        $this->assertSame(7, substr_count($html, 'class="ltq-block ltq-block-'));
    }

    public function test_unknown_blocks_are_left_out(): void {
        $doc = self::doc([
            self::block('heading', ['text' => 'Visible', 'level' => 2]),
            self::block('local_gone_widget', ['x' => 1]),
        ]);
        $page = $this->create_frontpage($doc);
        $html = page_html::render($page, page_manager::get_draft($page));
        $this->assertStringContainsString('Visible', $html);
        $this->assertStringNotContainsString('local_gone_widget', $html);
        $this->assertStringContainsString('local_gone_widget', page_manager::get_draft($page)->get('document'), 'Not deleted.');
    }

    public function test_blocks_of_an_uninstalled_plugin_are_left_out(): void {
        $doc = self::doc([self::block('local_ltqfixture_quote', ['quote' => 'Learning', 'source' => 'Somebody'], 2)]);
        $page = $this->create_frontpage($doc);
        $this->assertStringContainsString('Learning (Somebody)', page_html::render($page, page_manager::get_draft($page)));
        $this->use_hooks(null);
        $html = page_html::render($page, page_manager::get_draft($page));
        $this->assertStringNotContainsString('Learning', $html);
        $this->assertStringContainsString('ltq-section', $html);
    }

    public function test_courses_are_checked_per_request(): void {
        $visible = $this->getDataGenerator()->create_course(['fullname' => 'Open course']);
        $hidden = $this->getDataGenerator()->create_course(['fullname' => 'Secret course', 'visible' => 0]);
        $ids = [(int) $hidden->id, (int) $visible->id];
        $doc = self::doc([self::block('courselist', ['source' => 'selection', 'courseids' => $ids])]);
        $page = $this->create_frontpage($doc);
        $revision = page_manager::get_draft($page);

        $admin = page_html::render($page, $revision);
        $this->assertStringContainsString('Secret course', $admin);
        $this->assertStringContainsString(get_string('coursehidden', 'local_ltqbuilder'), $admin);
        $this->assertLessThan(strpos($admin, 'Open course'), strpos($admin, 'Secret course'), 'Order of the selection.');

        $this->setUser($this->getDataGenerator()->create_user());
        $student = page_html::render($page, $revision);
        $this->assertStringContainsString('Open course', $student);
        $this->assertStringNotContainsString('Secret course', $student);

        $this->setGuestUser();
        $this->assertStringNotContainsString('Secret course', page_html::render($page, $revision));
    }

    public function test_cache_key_parts(): void {
        set_config('themedesignermode', 0);
        $page = $this->create_frontpage();
        $revision = page_manager::get_draft($page);
        $key = page_html::cache_key($page, $revision, 'de', 'g');
        $this->assertMatchesRegularExpression('/^[a-z0-9_]+$/', $key);
        global $PAGE;
        $theme = preg_replace('/[^a-z0-9_]/', '', $PAGE->theme->name);
        $this->assertStringStartsWith('p' . $page->get('id') . '_r' . $revision->get('id') . '_de_g_' . $theme . '_t', $key);
        $this->assertNotSame($key, page_html::cache_key($page, $revision, 'en', 'g'), 'Language.');
        $this->assertNotSame($key, page_html::cache_key($page, $revision, 'de', 'u'), 'Visibility variant.');
        $other = page_manager::save_draft($page, self::valid_doc(), (int) get_admin()->id);
        $this->assertNotSame($key, page_html::cache_key($page, $other, 'de', 'g'), 'Revision.');
        global $CFG;
        $CFG->themerev = theme_get_revision() + 1;
        $this->assertNotSame($key, page_html::cache_key($page, $revision, 'de', 'g'), 'Theme revision.');
        $before = page_html::cache_key($page, $revision, 'de', 'g');
        $this->use_hooks(null);
        $this->assertNotSame($before, page_html::cache_key($page, $revision, 'de', 'g'), 'Block register.');
    }

    public function test_static_part_is_cached_and_invalidated_on_publish(): void {
        $page = $this->create_frontpage();
        $revision = page_manager::publish($page, (int) get_admin()->id);
        $cache = \cache::make('local_ltqbuilder', 'rendered');
        $html = page_html::render($page, $revision);
        $key = page_html::cache_key($page, $revision, current_language(), 'u');
        $entry = $cache->get($key);
        $this->assertIsArray($entry);
        $this->assertSame($html, $entry['html']);

        // A changed cache entry is served, so the cache is used.
        $entry['html'] = str_replace('Learn with us', 'From the cache', $entry['html']);
        $cache->set($key, $entry);
        $this->assertStringContainsString('From the cache', page_html::render($page, $revision));

        // Publishing invalidates all rendered pages.
        page_manager::save_draft($page, self::valid_doc(), (int) get_admin()->id);
        page_manager::publish($page, (int) get_admin()->id);
        $this->assertFalse($cache->get($key));
    }

    public function test_dynamic_blocks_are_not_cached(): void {
        $doc = self::doc([self::block('heading', ['text' => 'Static', 'level' => 2]),
            self::block('courselist', ['source' => 'category', 'categoryid' => 1])]);
        $page = $this->create_frontpage($doc);
        $revision = page_manager::get_draft($page);
        page_html::render($page, $revision);
        $entry = \cache::make('local_ltqbuilder', 'rendered')->get(page_html::cache_key($page, $revision, current_language(), 'u'));
        $this->assertCount(1, $entry['dynamic']);
        $this->assertStringContainsString(array_key_first($entry['dynamic']), $entry['html']);
        $this->getDataGenerator()->create_course(['fullname' => 'Created after caching']);
        $this->assertStringContainsString('Created after caching', page_html::render($page, $revision));
    }

    public function test_preview_is_not_cached(): void {
        $page = $this->create_frontpage();
        $revision = page_manager::get_draft($page);
        $token = \local_ltqbuilder\local\preview_token::create((int) $page->get('id'), (int) $revision->get('id'), 2);
        $this->add_image((int) $page->get('id'));
        $doc = self::doc([self::block('image', ['file' => 'hero.png', 'alt' => 'Campus', 'decorative' => false])]);
        $revision = page_manager::save_draft($page, $doc, (int) get_admin()->id);
        $html = page_html::render($page, $revision, $token);
        $this->assertStringContainsString('ltqtoken=' . $token, $html);
        $this->assertFalse(\cache::make('local_ltqbuilder', 'rendered')->get(
            page_html::cache_key($page, $revision, current_language(), 'u')
        ));
    }

    public function test_visibility_of_blocks(): void {
        $guests = self::block('heading', ['text' => 'For guests', 'level' => 2]);
        $guests->visibility = (object) ['audience' => 'guests'];
        $members = self::block('heading', ['text' => 'For members', 'level' => 2]);
        $members->visibility = (object) ['audience' => 'loggedin'];
        $german = self::block('heading', ['text' => 'Auf Deutsch', 'level' => 2]);
        $german->visibility = (object) ['langs' => ['de']];
        $managers = self::block('heading', ['text' => 'For managers', 'level' => 2]);
        $managers->visibility = (object) ['roles' => ['manager']];
        $page = $this->create_frontpage(self::doc([$guests, $members, $german, $managers]));
        $revision = page_manager::get_draft($page);

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $html = page_html::render($page, $revision);
        $this->assertStringContainsString('For members', $html);
        $this->assertStringNotContainsString('For guests', $html);
        $this->assertStringNotContainsString('Auf Deutsch', $html);
        $this->assertStringNotContainsString('For managers', $html);

        $manager = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign('manager', $manager->id, \context_system::instance()->id);
        $this->setUser($manager);
        $this->assertStringContainsString('For managers', page_html::render($page, $revision));

        $this->setGuestUser();
        $html = page_html::render($page, $revision);
        $this->assertStringContainsString('For guests', $html);
        $this->assertStringNotContainsString('For members', $html);
    }

    public function test_guard_removes_style_attributes(): void {
        $html = page_html::guard('<div style="color:red"><p onclick="x()">A</p></div>');
        $this->assertDebuggingCalled();
        $this->assertSame('<div><p>A</p></div>', $html);
        $this->assertSame('<p>B</p>', page_html::guard('<p>B</p>'));
    }

    public function test_render_published_respects_visibility(): void {
        $context = \context_system::instance();
        $this->assertSame('', page_html::render_published('frontpage', $context));
        $page = $this->create_frontpage();
        $this->assertSame('', page_html::render_published('frontpage', $context), 'Drafts are not shown.');
        page_manager::publish($page, (int) get_admin()->id);
        $this->assertStringContainsString('Learn with us', page_html::render_published('frontpage', $context));
        $page->set('visibility', 'loggedin');
        $page->update();
        $this->setGuestUser();
        $this->assertSame('', page_html::render_published('frontpage', $context));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertNotSame('', page_html::render_published('frontpage', $context));
    }

    public function test_referenced_files(): void {
        $page = $this->create_frontpage(self::full_doc());
        $this->assertSame([], page_html::referenced_files(page_manager::get_draft($page)), 'The file was missing on saving.');
        $file = $this->add_image((int) $page->get('id'));
        page_manager::save_draft($page, self::full_doc(), (int) get_admin()->id, (int) $page->get('draftrevid'));
        $this->assertSame(
            [$file->get_contenthash() . '/hero.png'],
            page_html::referenced_files(page_manager::get_draft($page))
        );
    }

    /**
     * Replacing or deleting a file of the working area changes neither the published page nor older revisions
     * (QA-B0.1.0-011).
     */
    public function test_replacing_a_file_does_not_change_the_published_page(): void {
        $admin = (int) get_admin()->id;
        // The secondary button fails R02 with the fallback tokens of Boost; the primary one passes.
        $page = $this->create_full_page('primary');
        $this->assertSame([], array_column(page_manager::check($page)->get_by_severity('error'), 'message'));
        $published = page_manager::publish($page, $admin, (int) $page->get('draftrevid'));
        $before = page_html::render($page, $published);
        $first = $this->add_image((int) $page->get('id'))->get_contenthash();
        $this->assertStringContainsString('/revisionmedia/' . $page->get('id') . '/' . $first . '/hero.png', $before);

        // Replace the file with another image: the published page keeps the copy it was published with.
        $second = $this->add_image((int) $page->get('id'), '1.jpg')->get_contenthash();
        $this->assertNotSame($first, $second);
        \cache::make('local_ltqbuilder', 'rendered')->purge();
        $this->assertSame($before, page_html::render($page, $published));

        // Saving takes the new file into a new revision; the published revision stays as it was.
        $draft = page_manager::save_draft($page, self::full_doc('primary'), $admin, (int) $page->get('draftrevid'));
        $this->assertStringContainsString('/' . $second . '/hero.png', page_html::render($page, $draft));
        $this->assertSame($before, page_html::render($page, $published));

        // Deleting the working file does not remove the image from the published page either.
        $systemid = \context_system::instance()->id;
        get_file_storage()->get_file($systemid, 'local_ltqbuilder', 'media', $page->get('id'), '/', 'hero.png')->delete();
        \cache::make('local_ltqbuilder', 'rendered')->purge();
        $this->assertSame($before, page_html::render($page, $published));

        // Restoring the published revision brings back its own copy.
        $restored = page_manager::restore($page, (int) $published->get('id'), $admin);
        $this->assertStringContainsString('/' . $first . '/hero.png', page_html::render($page, $restored));
    }

    /**
     * Copies of media that no remaining revision references are removed by the retention.
     */
    public function test_retention_removes_unreferenced_copies(): void {
        $admin = (int) get_admin()->id;
        $page = $this->create_full_page();
        $this->add_image((int) $page->get('id'), '1.jpg');
        page_manager::save_draft($page, self::full_doc(), $admin, (int) $page->get('draftrevid'));
        $fs = get_file_storage();
        $count = fn() => count($fs->get_area_files(
            \context_system::instance()->id,
            'local_ltqbuilder',
            'revisionmedia',
            $page->get('id'),
            'id',
            false
        ));
        $this->assertSame(2, $count());
        page_manager::apply_retention($page);
        $this->assertSame(2, $count(), 'Both copies are referenced.');
        $doc = self::valid_doc();
        for ($i = 0; $i < page_manager::KEEP_REVISIONS; $i++) {
            page_manager::save_draft($page, $doc, $admin, (int) $page->get('draftrevid'));
        }
        page_manager::apply_retention($page);
        $this->assertSame(0, $count(), 'No remaining revision shows an image.');
    }

    /**
     * A block whose type was unknown when the page was published stays hidden after the type is registered, and
     * rendering cleans the properties again (QA-B0.1.0-012).
     */
    public function test_type_registered_after_publication(): void {
        $admin = (int) get_admin()->id;
        $this->use_hooks(null);
        $doc = self::doc([
            self::block('heading', ['text' => 'Visible', 'level' => 2]),
            self::block('local_ltqfixture_richquote', [
                'html' => '<p>Quote</p><script>alert(1)</script><img src="x" onerror="alert(2)">',
            ]),
        ]);
        $page = $this->create_frontpage($doc);
        $published = page_manager::publish($page, $admin, (int) $page->get('draftrevid'));
        $this->assertStringContainsString('<script>', $published->get('document'), 'Unknown types are stored unchanged.');

        $this->use_hooks('hooks_late.php');
        $html = page_html::render($page, $published);
        $this->assertStringContainsString('Visible', $html);
        $this->assertStringNotContainsString('Quote', $html, 'The checks of the published revision did not cover the block.');
        $blockid = page_manager::load_document($published)->sections[0]->columns[0]->blocks[1]->id;
        $this->assertSame([$blockid], array_keys(page_html::unchecked_blocks($published)));

        // Rendering the block itself cleans the stored properties.
        $block = page_manager::load_document($published)->sections[0]->columns[0]->blocks[1];
        $context = new render_context(
            \context_system::instance(),
            (int) $page->get('id'),
            2,
            'en',
            new \local_ltqbuilder\local\media(\context_system::instance(), (int) $page->get('id'))
        );
        $single = page_html::render_block($block, $context);
        $this->assertStringContainsString('Quote', $single);
        $this->assertStringNotContainsString('<script', $single);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $single);

        // Publishing again checks the block with the registered type and shows it.
        $again = page_manager::restore($page, (int) $published->get('id'), $admin);
        page_manager::publish($page, $admin, (int) $again->get('id'));
        $this->assertStringContainsString('Quote', page_html::render($page, page_manager::get_published($page)));
    }

    /**
     * Blocks that do not follow the schema of their type are left out when rendering.
     */
    public function test_invalid_block_properties_are_not_rendered(): void {
        $page = $this->create_frontpage();
        $context = new render_context(
            \context_system::instance(),
            (int) $page->get('id'),
            2,
            'en',
            new \local_ltqbuilder\local\media(\context_system::instance(), (int) $page->get('id'))
        );
        $block = self::block('heading', ['text' => 'Fine', 'level' => 2]);
        $this->assertStringContainsString('Fine', page_html::render_block($block, $context));
        $block->props->level = 9;
        $this->assertDebuggingNotCalled();
        $this->assertSame('', page_html::render_block($block, $context));
        $this->assertDebuggingCalled();
    }

    /**
     * Themes can override block templates, so the cache key names the theme (QA-B0.1.0-019).
     */
    public function test_cache_key_contains_the_theme(): void {
        global $PAGE;
        $page = $this->create_frontpage();
        $revision = page_manager::get_draft($page);
        $key = page_html::cache_key($page, $revision, 'en', 'g');
        $current = preg_replace('/[^a-z0-9_]/', '', $PAGE->theme->name);
        $this->assertStringContainsString('_' . $current . '_t', $key);
        // A second theme is only installed together with other themes (Boost is the only core theme from 5.0).
        $themes = array_diff(array_keys(\core_component::get_plugin_list('theme')), [$PAGE->theme->name]);
        $other = reset($themes);
        if ($other === false) {
            return;
        }
        $PAGE = new \moodle_page();
        $PAGE->force_theme($other);
        $othername = preg_replace('/[^a-z0-9_]/', '', $other);
        $this->assertStringContainsString('_' . $othername . '_t', page_html::cache_key($page, $revision, 'en', 'g'));
        $this->assertNotSame($key, page_html::cache_key($page, $revision, 'en', 'g'));
    }
}
