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

namespace local_ltqbuilder\output;

use local_ltqbuilder\builder_setup;
use local_ltqbuilder\local\page_manager;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of the helpers of the administration pages.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(admin::class)]
final class admin_test extends \advanced_testcase {
    use builder_setup;

    /** @var string Title with markup, as somebody with local/ltqbuilder:edit may save it. */
    private const HOSTILE_TITLE = 'T"><img src=x onerror=alert(11)><script>alert(12)</';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks(null);
        $this->enable_builder();
    }

    /**
     * Create the front page with a title that contains markup.
     *
     * @return \local_ltqbuilder\persistent\page
     */
    private function create_hostile_page(): \local_ltqbuilder\persistent\page {
        $doc = self::valid_doc();
        $doc->meta->title = self::HOSTILE_TITLE;
        return $this->create_frontpage($doc);
    }

    /**
     * The title of the document is plain text; the HTML variant is escaped (QA-B0.1.0-007).
     */
    public function test_page_title_is_escaped_for_html(): void {
        $page = $this->create_hostile_page();
        $this->assertSame(self::HOSTILE_TITLE, admin::page_title($page));
        $html = admin::page_title_html($page);
        $this->assertSame(s(self::HOSTILE_TITLE), $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    /**
     * Headings, title and breadcrumb of the administration pages carry the title as text (QA-B0.1.0-007).
     */
    public function test_setup_and_heading_do_not_output_markup_of_the_title(): void {
        global $PAGE, $OUTPUT;
        $page = $this->create_hostile_page();
        $url = new \moodle_url('/local/ltqbuilder/view.php', ['id' => $page->get('id')]);
        $this->assertTrue(admin::setup($url, $page));
        $this->assertStringNotContainsString('<img', $PAGE->title);
        $this->assertStringNotContainsString('<script', $PAGE->title);
        $breadcrumb = $OUTPUT->navbar();
        $this->assertStringNotContainsString('<img', $breadcrumb);
        $this->assertStringNotContainsString('<script', $breadcrumb);
        foreach (['pagetitle', 'revisionsof', 'editdocumentof'] as $identifier) {
            $heading = $OUTPUT->heading(get_string($identifier, 'local_ltqbuilder', admin::page_title_html($page)));
            $this->assertStringNotContainsString('<img', $heading);
            $this->assertStringNotContainsString('<script', $heading);
            $this->assertStringContainsString('&lt;img src=x onerror=alert(11)&gt;', $heading);
        }
    }

    /**
     * The view template escapes the title it receives as plain text.
     */
    public function test_view_template_escapes_the_title(): void {
        global $OUTPUT;
        $page = $this->create_hostile_page();
        $html = $OUTPUT->render_from_template('local_ltqbuilder/admin/view', [
            'title' => admin::page_title($page),
            'status' => 'Draft',
            'checkhtml' => '',
            'actionurl' => 'https://example.org/',
            'sesskey' => 'x',
            'revisionsurl' => 'https://example.org/',
            'previewurl' => 'https://example.org/preview',
            'previewtitle' => get_string('previewtitle', 'local_ltqbuilder', admin::page_title($page)),
        ]);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertNotEmpty(page_manager::get_draft($page));
    }

    /**
     * The tables of pages and revisions scroll in a container of their own, so a narrow screen does not scroll the page.
     */
    public function test_tables_scroll_in_their_own_container(): void {
        global $OUTPUT;
        $pages = $OUTPUT->render_from_template('local_ltqbuilder/admin/pages', [
            'haspages' => true,
            'pages' => [['id' => 1, 'title' => 'Home', 'kind' => 'Front page', 'lang' => 'All languages',
                'status' => 'Published', 'statusclass' => 'success', 'modified' => '1 December 2026',
                'viewurl' => 'https://example.org/']],
            'createurl' => 'https://example.org/',
            'sesskey' => 'x',
        ]);
        $revisions = $OUTPUT->render_from_template('local_ltqbuilder/admin/revisions', [
            'revisions' => [['id' => 1, 'number' => 1, 'time' => '1 December 2026', 'person' => 'Sandra Admin',
                'status' => 'Draft', 'origin' => '', 'changes' => '', 'canrestore' => false]],
            'actionurl' => 'https://example.org/',
            'sesskey' => 'x',
        ]);
        foreach (['ltq-builder-pages' => $pages, 'ltq-builder-revisions' => $revisions] as $id => $html) {
            $this->assertMatchesRegularExpression(
                '~<div class="table-responsive">\s*<table class="table generaltable" id="' . $id . '">~',
                $html
            );
        }
    }
}
