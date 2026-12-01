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

use local_ltqbuilder\builder_setup;
use local_ltqbuilder\local\checks\checker;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\media;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;
use local_ltqbuilder\local\render\page_html;
use local_ltqbuilder\local\render\render_context;
use local_ltqbuilder\local\schema\validator;
use local_ltqbuilder\persistent\page;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of the block types B04, B07, B09 to B16 (OP-7.B02): schema, rendering, facts for the checks.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(base::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(imagetext::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(categorytiles::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(faq::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(testimonial::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(stats::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(video::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(events::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(logos::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(contact::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(loginform::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\local\media::class)]
final class blocks_test extends \advanced_testcase {
    use builder_setup;

    /** @var page Page of the tests. */
    private page $page;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks(null);
        $this->page = $this->create_frontpage();
    }

    #[\Override]
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    /**
     * Store a file in the working area of the page.
     *
     * @param string $filename File name.
     * @param string|null $content Content, a PNG image of the core if null.
     * @return \stored_file
     */
    private function add_file(string $filename, ?string $content = null): \stored_file {
        global $CFG;
        $record = ['contextid' => \context_system::instance()->id, 'component' => 'local_ltqbuilder', 'filearea' => media::FILEAREA,
            'itemid' => (int) $this->page->get('id'), 'filepath' => '/', 'filename' => $filename];
        if ($content === null) {
            return get_file_storage()->create_file_from_pathname($record, $CFG->dirroot . '/lib/tests/fixtures/gd-logo.png');
        }
        return get_file_storage()->create_file_from_string($record, $content);
    }

    /**
     * Save a document so its file references are stamped, and return the stamped document.
     *
     * @param \stdClass[] $blocks Blocks.
     * @return \stdClass
     */
    private function save(array $blocks): \stdClass {
        $revision = page_manager::save_draft($this->page, self::doc($blocks), (int) get_admin()->id);
        page_manager::release_lock($this->page, (int) get_admin()->id);
        return page_manager::load_document($revision);
    }

    /**
     * Render context of the page.
     *
     * @param bool $preview Whether the page is a preview.
     * @return render_context
     */
    private function context(bool $preview = false): render_context {
        $context = \context_system::instance();
        return new render_context(
            $context,
            (int) $this->page->get('id'),
            2,
            'en',
            new media($context, (int) $this->page->get('id')),
            $preview
        );
    }

    /**
     * Render the first block of a document.
     *
     * @param \stdClass $doc Document.
     * @param bool $preview Whether the page is a preview.
     * @return string
     */
    private function render_first(\stdClass $doc, bool $preview = false): string {
        return page_html::render_block($doc->sections[0]->columns[0]->blocks[0], $this->context($preview));
    }

    /**
     * Findings of the checks for a document, as rule and message.
     *
     * @param \stdClass $doc Document.
     * @param string $kind Kind of the page.
     * @return string[]
     */
    private function findings(\stdClass $doc, string $kind = 'frontpage'): array {
        $result = checker::run_document($kind, '', $doc, new media(\context_system::instance(), (int) $this->page->get('id')));
        return array_map(fn($f) => $f['rule'] . ':' . $f['message'], $result->get_findings());
    }

    /**
     * Every new block type has a valid schema, a title, a description and a template of its own.
     */
    public function test_types_are_registered_with_schema_and_strings(): void {
        $names = ['imagetext', 'categorytiles', 'faq', 'testimonial', 'stats', 'video', 'events', 'logos', 'contact', 'loginform'];
        foreach ($names as $name) {
            $type = registry::get($name);
            $this->assertNotNull($type, $name);
            new validator($type->get_props_schema());
            $this->assertNotSame($name, $type->get_title());
            $this->assertNotSame('', $type->get_description());
            $this->assertFileExists(__DIR__ . '/../../templates/block/' . $name . '.mustache');
            $this->assertContains($type->get_category(), base::CATEGORIES);
        }
        $this->assertSame('system', registry::get('loginform')->get_category());
        $this->assertTrue(registry::get('categorytiles')->is_dynamic());
        $this->assertTrue(registry::get('events')->is_dynamic());
        $this->assertSame('local_ltqbuilder/block_stats', registry::get('stats')->get_amd_module());
    }

    /**
     * Properties for the editor: type specific labels and the media type of file fields.
     */
    public function test_editor_metadata(): void {
        $labels = \local_ltqbuilder\external\get_block_types::labels(
            registry::get('faq')->get_props_schema(),
            'local_ltqbuilder',
            'faq'
        );
        $this->assertSame(get_string('prop:faq/items', 'local_ltqbuilder'), $labels['prop:items']);
        $this->assertSame(get_string('prop:question', 'local_ltqbuilder'), $labels['prop:question']);
        $labels = \local_ltqbuilder\external\get_block_types::labels(
            registry::get('cardgrid')->get_props_schema(),
            'local_ltqbuilder',
            'cardgrid'
        );
        $general = get_string('prop:items', 'local_ltqbuilder');
        $this->assertSame($general, $labels['prop:items'], 'Other types keep the general label.');
        $schema = registry::get('video')->get_props_schema();
        $this->assertSame('video/*', $schema['properties']['file']['contentMediaType']);
        $this->assertSame('text/vtt', $schema['properties']['captions']['items']['properties']['file']['contentMediaType']);
        $this->assertSame(['loginform'], registry::get('loginform')->provides());
    }

    /**
     * B04: text before image in the document whatever side the image is shown on; R01 and rich text cleaning.
     */
    public function test_imagetext(): void {
        $this->add_file('campus.png');
        foreach (['start', 'end'] as $side) {
            $doc = $this->save([self::block('imagetext', ['heading' => 'Study with us', 'level' => 2,
                'html' => '<p>Text <script>alert(1)</script><a href="/course/">course catalogue</a></p>',
                'image' => ['file' => 'campus.png', 'alt' => 'Students on the campus', 'decorative' => false],
                'imageside' => $side])]);
            $html = $this->render_first($doc);
            $this->assertStringContainsString('ltq-imagetext-' . $side, $html);
            $this->assertLessThan(strpos($html, '<img'), strpos($html, 'Study with us'), 'The text comes first.');
            $this->assertStringContainsString('alt="Students on the campus"', $html);
            $this->assertStringNotContainsString('<script', $html);
            $this->assertMatchesRegularExpression('~revisionmedia/\d+/[0-9a-f]{40}/campus.png~', $html);
        }
        $doc = self::doc([self::block('imagetext', ['html' => '<p>Text</p>',
            'image' => ['file' => 'campus.png', 'decorative' => false]])]);
        $this->assertContains('R01:r01_missing', $this->findings($doc));
        $doc = self::doc([self::block('imagetext', ['html' => '<p>Text</p>'])]);
        $this->assertNotEmpty(document::validate($doc), 'Image and text are required.');
    }

    /**
     * B07: categories per request, only visible ones, number of courses as text.
     */
    public function test_categorytiles(): void {
        $generator = $this->getDataGenerator();
        $parent = $generator->create_category(['name' => 'Faculties']);
        $visible = $generator->create_category(['name' => 'Engineering', 'parent' => $parent->id]);
        $hidden = $generator->create_category(['name' => 'Secret', 'parent' => $parent->id, 'visible' => 0]);
        $generator->create_course(['category' => $visible->id]);
        $generator->create_course(['category' => $visible->id]);
        $doc = self::doc([self::block('categorytiles', ['heading' => 'Faculties', 'level' => 2, 'source' => 'children',
            'parentid' => (int) $parent->id, 'showcount' => true])]);
        $this->assertSame([], document::validate($doc));

        $html = $this->render_first($doc);
        $this->assertStringContainsString('Engineering', $html);
        $this->assertStringContainsString('Secret', $html, 'Admins see hidden categories.');
        $this->assertStringContainsString(get_string('coursecount', 'local_ltqbuilder', 2), $html);
        $this->assertStringContainsString('<h3 class="ltq-card-title"><a class="ltq-card-link" href="', $html);

        $this->setUser($generator->create_user());
        $html = $this->render_first($doc);
        $this->assertStringContainsString('Engineering', $html);
        $this->assertStringNotContainsString('Secret', $html, 'Hidden categories are checked per request.');

        $selection = self::doc([self::block('categorytiles', ['source' => 'selection',
            'categoryids' => [(int) $hidden->id, (int) $visible->id]])]);
        $html = $this->render_first($selection);
        $this->assertStringNotContainsString('Secret', $html);
        $this->assertStringContainsString('Engineering', $html);
        $this->assertNotEmpty(document::validate(self::doc([self::block('categorytiles', ['source' => 'selection'])])));
    }

    /**
     * B09: details and summary, readable without JavaScript, paragraphs of plain text.
     */
    public function test_faq(): void {
        $doc = self::doc([self::block('faq', ['heading' => 'Questions', 'level' => 2, 'openfirst' => true, 'items' => [
            ['question' => 'How do I log in?', 'answer' => "With your account.\n\nAsk the <b>service</b> desk."],
            ['question' => 'Where are my courses?', 'answer' => 'In My courses.'],
        ]])]);
        $this->assertSame([], document::validate($doc));
        $html = $this->render_first($doc);
        $this->assertSame(2, substr_count($html, '<details class="ltq-faq-item"'));
        $this->assertStringContainsString('<details class="ltq-faq-item" open>', $html);
        $this->assertStringContainsString('<summary class="ltq-faq-question">How do I log in?</summary>', $html);
        $this->assertStringContainsString('<p>With your account.</p>', $html);
        $this->assertStringContainsString('Ask the &lt;b&gt;service&lt;/b&gt; desk.', $html, 'Answers are plain text.');
        $this->assertStringNotContainsString('<script', $html);
        $this->assertNotEmpty(document::validate(self::doc([self::block('faq', ['items' => []])])), 'One question at least.');
    }

    /**
     * B10: blockquote with cite attribute and the name as cite.
     */
    public function test_testimonial(): void {
        $doc = self::doc([self::block('testimonial', ['quote' => 'Great onboarding.', 'name' => 'Alex Example',
            'role' => 'Sales', 'source' => 'https://example.org/stories/alex'])]);
        $this->assertSame([], document::validate($doc));
        $html = $this->render_first($doc);
        $this->assertStringContainsString(
            '<blockquote class="ltq-testimonial-quote" cite="https://example.org/stories/alex">',
            $html
        );
        $this->assertStringContainsString('<cite class="ltq-testimonial-name">Alex Example</cite>', $html);
        $this->assertStringContainsString(', Sales', $html);
        $this->assertNotEmpty(document::validate(self::doc([self::block('testimonial', ['quote' => 'No source'])])));
    }

    /**
     * B11: final value in the document, formatted for the language, animation only declared with reduced motion.
     */
    public function test_stats(): void {
        $doc = self::doc([self::block('stats', ['heading' => 'Figures', 'level' => 2, 'animate' => true, 'items' => [
            ['value' => 1200, 'label' => 'learners'],
            ['value' => 96.5, 'decimals' => 1, 'suffix' => ' %', 'label' => 'completion'],
        ]])]);
        $this->assertSame([], document::validate($doc));
        $html = $this->render_first($doc);
        $this->assertStringContainsString('>1,200</span> <span class="ltq-stat-label">learners</span>', $html);
        $this->assertStringContainsString('>96.5 %</span>', $html);
        $this->assertStringContainsString('data-ltq-animate="1"', $html);
        $this->assertStringContainsString('data-ltq-value="1200"', $html);
        $motion = registry::get('stats')->get_motion($doc->sections[0]->columns[0]->blocks[0]->props);
        $this->assertTrue($motion[0]['reducedmotion']);
        $this->assertLessThanOrEqual(\local_ltqbuilder\local\checks\rules\r07_motion::MAX_SECONDS, $motion[0]['duration']);
        $this->assertNotContains('R07:r07_reducedmotion', $this->findings($doc));
        $this->assertNotContains('R07:r07_pause', $this->findings($doc));

        $doc->sections[0]->columns[0]->blocks[0]->props->animate = false;
        $this->assertStringNotContainsString('data-ltq-animate', $this->render_first($doc));
        $seven = array_fill(0, 7, ['value' => 1, 'label' => 'x']);
        $this->assertNotEmpty(document::validate(self::doc([self::block('stats', ['items' => $seven])])), 'At most six values.');
    }

    /**
     * B12: files of the page only, captions as tracks, no autoplay, transcript link, rule R05.
     */
    public function test_video(): void {
        $this->add_file('welcome.mp4', 'not really a video');
        $this->add_file('welcome.en.vtt', "WEBVTT\n\n00:00.000 --> 00:01.000\nHello\n");
        $doc = $this->save([self::block('video', ['title' => 'Welcome to the academy', 'file' => 'welcome.mp4',
            'captions' => [['file' => 'welcome.en.vtt', 'srclang' => 'en', 'label' => 'English']],
            'transcript' => '/mod/page/view.php?id=4'])]);
        $props = $doc->sections[0]->columns[0]->blocks[0]->props;
        $this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $props->contenthash, 'The video is stamped on saving.');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $props->captions[0]->contenthash, 'Captions are stamped.');
        $this->assertCount(2, media::references($doc));
        $html = $this->render_first($doc);
        $this->assertStringContainsString('<video class="ltq-video-player" controls preload="metadata" playsinline', $html);
        $this->assertStringNotContainsString('autoplay', $html);
        $this->assertStringContainsString('<source src="', $html);
        $this->assertStringContainsString('type="video/mp4"', $html);
        $this->assertStringContainsString('<track kind="captions"', $html);
        $this->assertStringContainsString('srclang="en" label="English" default', $html);
        $this->assertStringContainsString(get_string('videotranscript', 'local_ltqbuilder', 'Welcome to the academy'), $html);
        $this->assertNotContains('R05:r05_captions', $this->findings($doc));

        $nocaptions = self::doc([self::block('video', ['title' => 'Clip', 'file' => 'welcome.mp4'])]);
        $this->assertContains('R05:r05_captions', $this->findings($nocaptions), 'Captions are required (R05).');
        $nospeech = self::doc([self::block('video', ['title' => 'Clip', 'file' => 'welcome.mp4', 'nospeech' => true])]);
        $this->assertNotContains('R05:r05_captions', $this->findings($nospeech));
        $external = self::doc([self::block('video', ['title' => 'Clip', 'file' => 'https://video.example/clip.mp4'])]);
        $this->assertNotEmpty(document::validate($external), 'Only files of the page, no addresses of other services.');
        $twice = self::doc([self::block('video', ['title' => 'Clip', 'file' => 'welcome.mp4', 'captions' => [
            ['file' => 'welcome.en.vtt', 'srclang' => 'en', 'label' => 'English'],
            ['file' => 'welcome.en.vtt', 'srclang' => 'en', 'label' => 'English again']]])]);
        $this->assertNotEmpty(document::validate($twice));

        // A file of another type is not played.
        $this->add_file('notes.txt', 'text');
        $wrong = $this->save([self::block('video', ['title' => 'Clip', 'file' => 'notes.txt', 'nospeech' => true])]);
        $this->assertSame('', $this->render_first($wrong));
    }

    /**
     * B13: events of the core calendar with time element and time zone, only visible sources.
     */
    public function test_events(): void {
        global $CFG;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $generator = $this->getDataGenerator();
        $now = time();
        \calendar_event::create((object) ['name' => 'Welcome day', 'eventtype' => 'site', 'courseid' => SITEID,
            'timestart' => $now + DAYSECS, 'timeduration' => HOURSECS, 'userid' => get_admin()->id], false);
        \calendar_event::create((object) ['name' => 'Far away', 'eventtype' => 'site', 'courseid' => SITEID,
            'timestart' => $now + 200 * DAYSECS, 'timeduration' => 0, 'userid' => get_admin()->id], false);
        \calendar_event::create((object) ['name' => 'Personal note', 'eventtype' => 'user', 'courseid' => 0,
            'timestart' => $now + DAYSECS, 'timeduration' => 0, 'userid' => get_admin()->id], false);
        $course = $generator->create_course(['visible' => 0]);
        \calendar_event::create((object) ['name' => 'Course exam', 'eventtype' => 'course', 'courseid' => $course->id,
            'timestart' => $now + 2 * DAYSECS, 'timeduration' => 0, 'userid' => get_admin()->id], false);

        $doc = self::doc([self::block('events', ['heading' => 'Dates', 'level' => 2, 'source' => 'site', 'days' => 30])]);
        $this->assertSame([], document::validate($doc));
        $html = $this->render_first($doc);
        $this->assertStringContainsString('Welcome day', $html);
        $this->assertStringNotContainsString('Far away', $html, 'Only events in the range of days.');
        $this->assertStringNotContainsString('Personal note', $html, 'Personal events are never listed.');
        $this->assertMatchesRegularExpression('~<time datetime="\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z">~', $html);
        $this->assertStringContainsString(get_string(
            'eventstimezone',
            'local_ltqbuilder',
            \core_date::get_localised_timezone(\core_date::get_user_timezone())
        ), $html);
        $this->assertStringContainsString('<ul class="ltq-events-list">', $html);

        $coursedoc = self::doc([self::block('events', ['source' => 'course', 'courseid' => (int) $course->id])]);
        $this->assertStringContainsString('Course exam', $this->render_first($coursedoc));
        $this->setUser($generator->create_user());
        $this->assertStringNotContainsString('Course exam', $this->render_first($coursedoc), 'The course is checked per request.');
        $this->assertStringContainsString(get_string('noevents', 'local_ltqbuilder'), $this->render_first($coursedoc));
        $this->assertNotEmpty(document::validate(self::doc([self::block('events', ['source' => 'category'])])));
    }

    /**
     * B14: logos are never decorative, links are named by the alternative text, no marquee.
     */
    public function test_logos(): void {
        $this->add_file('partner.png');
        $doc = $this->save([self::block('logos', ['heading' => 'Partners', 'level' => 2, 'items' => [
            ['image' => ['file' => 'partner.png', 'alt' => 'Example foundation', 'decorative' => false],
                'url' => 'https://example.org/'],
        ]])]);
        $html = $this->render_first($doc);
        $this->assertStringContainsString('<a class="ltq-logo-link" href="https://example.org/"><img class="ltq-logo-img"', $html);
        $this->assertStringContainsString('alt="Example foundation"', $html);
        $this->assertStringNotContainsString('marquee', $html);
        $links = registry::get('logos')->get_links($doc->sections[0]->columns[0]->blocks[0]->props);
        $this->assertSame('Example foundation', $links[0]['text']);
        $decorative = self::doc([self::block('logos', ['items' => [
            ['image' => ['file' => 'partner.png', 'decorative' => true]],
        ]])]);
        $this->assertNotEmpty(document::validate($decorative));
        $noalt = self::doc([self::block('logos', ['items' => [['image' => ['file' => 'partner.png', 'decorative' => false]]]])]);
        $this->assertContains('R01:r01_missing', $this->findings($noalt));
    }

    /**
     * B14: a logo whose file is missing (deleted, or a package without the file) gives neither an image nor an empty
     * link without a name (QA-B0.2.0-010).
     */
    public function test_logos_without_file_have_no_empty_link(): void {
        global $OUTPUT;
        $this->add_file('partner.png');
        $doc = $this->save([self::block('logos', ['items' => [
            ['image' => ['file' => 'partner.png', 'alt' => 'Example foundation', 'decorative' => false],
                'url' => 'https://example.org/'],
            ['image' => ['file' => 'missing.png', 'alt' => 'Missing partner', 'decorative' => false],
                'url' => 'https://example.com/'],
        ]])]);
        $html = $this->render_first($doc);
        $this->assertSame(1, substr_count($html, '<a '));
        $this->assertStringNotContainsString('https://example.com/', $html);
        $this->assertDoesNotMatchRegularExpression('~<a [^>]*>\s*</a>~', $html);
        // The template itself never renders a link without the image.
        $template = $OUTPUT->render_from_template('local_ltqbuilder/block/logos', ['hasitems' => true, 'level' => 2,
            'items' => [['image' => null, 'url' => 'https://example.com/', 'link' => 'https://example.com/']]]);
        $this->assertStringNotContainsString('<a ', $template);
    }

    /**
     * B15: address element, telephone and e-mail as links with visible labels, one way of contact at least.
     */
    public function test_contact(): void {
        $doc = self::doc([self::block('contact', ['heading' => 'Service desk', 'level' => 2, 'name' => 'Student service',
            'address' => "Main street 1\n12345 Example town", 'phone' => '+49 (30) 123-4567', 'email' => 'service@example.org',
            'hours' => 'Monday to Friday'])]);
        $this->assertSame([], document::validate($doc));
        $html = $this->render_first($doc);
        $this->assertStringContainsString('<address class="ltq-contact-address">', $html);
        $this->assertStringContainsString('Main street 1<br>12345 Example town', $html);
        $this->assertStringContainsString('<a href="tel:+49301234567">+49 (30) 123-4567</a>', $html);
        $this->assertStringContainsString('<a href="mailto:service@example.org">service@example.org</a>', $html);
        $this->assertStringContainsString(get_string('contactphone', 'local_ltqbuilder'), $html);
        $this->assertStringNotContainsString('<form', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertNotEmpty(document::validate(self::doc([self::block('contact', ['name' => 'Nobody'])])));
        $this->assertNotEmpty(document::validate(self::doc([self::block('contact', ['email' => 'no address'])])));
    }

    /**
     * B16: marker of the core form on the login page, stand-in in previews, rule R10.
     */
    public function test_loginform(): void {
        $doc = self::doc([self::block('text', ['html' => '<p>Welcome</p>']), self::block('loginform', [])]);
        $this->assertSame([], document::validate($doc));
        $block = $doc->sections[0]->columns[0]->blocks[1];
        $this->assertStringContainsString(loginform::MARKER, page_html::render_block($block, $this->context()));
        $preview = page_html::render_block($block, $this->context(true));
        $this->assertStringNotContainsString(loginform::MARKER, $preview);
        $this->assertStringContainsString(get_string('loginform_standin', 'local_ltqbuilder'), $preview);
        $this->assertStringNotContainsString('<form', $preview, 'The block never renders a form of its own.');

        $this->assertNotContains('R10:r10_missing', $this->findings($doc, 'login'));
        $this->assertContains('R10:r10_wrongpage', $this->findings($doc, 'frontpage'), 'Only on the login page.');
        $this->assertContains('R10:r10_missing', $this->findings(self::valid_doc(), 'login'));
        $twice = self::doc([self::block('loginform', []), self::block('loginform', [])]);
        $this->assertContains('R10:r10_multiple', $this->findings($twice, 'login'));
    }

    /**
     * The template of new login pages contains the login block and passes the checks.
     */
    public function test_empty_loginpage(): void {
        $doc = document::empty_loginpage('Welcome', 'en');
        $this->assertSame([], document::validate($doc));
        $result = checker::run_document('login', '', $doc);
        $this->assertSame(0, $result->count_errors());
        $this->assertSame(['text', 'loginform'], array_map(fn($e) => $e['block']->type, document::blocks($doc)));
    }

    /**
     * No block renders style attributes or event handlers.
     */
    public function test_no_style_attributes(): void {
        $this->add_file('campus.png');
        $doc = $this->save([
            self::block('imagetext', ['html' => '<p>Text</p>', 'image' => ['file' => 'campus.png', 'decorative' => true]]),
            self::block('faq', ['items' => [['question' => 'Q', 'answer' => 'A']]]),
            self::block('testimonial', ['quote' => 'Q', 'name' => 'N']),
            self::block('stats', ['items' => [['value' => 3, 'label' => 'x']], 'animate' => true]),
            self::block('contact', ['email' => 'a@example.org']),
            self::block('events', ['source' => 'site']),
            self::block('categorytiles', ['source' => 'children', 'parentid' => 0]),
        ]);
        $html = page_html::render($this->page, page_manager::get_draft($this->page));
        $this->assertSame(7, substr_count($html, 'class="ltq-block ltq-block-'));
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertSame([], document::validate($doc));
    }
}
