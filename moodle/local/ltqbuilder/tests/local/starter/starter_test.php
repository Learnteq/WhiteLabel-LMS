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

namespace local_ltqbuilder\local\starter;

use local_ltqbuilder\builder_setup;
use local_ltqbuilder\local\checks\checker;
use local_ltqbuilder\local\compat;
use local_ltqbuilder\local\feature;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;
use local_ltqbuilder\local\render\page_html;
use local_ltqbuilder\persistent\page;
use local_ltqbuilder\persistent\starter;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/builder_setup.php');

/**
 * Tests of the starter sites SS01 to SS05: packages, checks, preview without data, installation and removal.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(package::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(package_media::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(sample::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(installer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\event\starter_installed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\local\render\page_html::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\local\page_manager::class)]
final class starter_test extends \advanced_testcase {
    use builder_setup;

    /** @var string[] Keys of the starter sites of the MVP. */
    private const KEYS = ['ss01_university', 'ss02_school', 'ss03_corporate', 'ss04_provider', 'ss05_compliance'];

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks(null);
        package::reset();
    }

    #[\Override]
    protected function tearDown(): void {
        registry::reset();
        compat::override_for_testing(null);
        package::reset();
        parent::tearDown();
    }

    /**
     * Rule and message of every finding.
     *
     * @param \local_ltqbuilder\local\checks\result $result Result.
     * @return string[]
     */
    private static function findings(\local_ltqbuilder\local\checks\result $result): array {
        return array_map(fn($f) => $f['rule'] . ':' . $f['message'], $result->get_findings());
    }

    /**
     * The five packages of the MVP are valid, bilingual and licensed.
     */
    public function test_packages_are_valid(): void {
        $packages = package::all();
        $this->assertSame(self::KEYS, array_keys($packages));
        foreach ($packages as $key => $package) {
            $manifest = $package->manifest;
            $this->assertSame('ltq-starter', $manifest->format);
            $this->assertMatchesRegularExpression('/^SS0[1-5]$/', $manifest->number);
            $this->assertGreaterThanOrEqual(2, count($manifest->courses), "$key has at least two example courses.");
            $this->assertNotEmpty($manifest->categories);
            $license = file_get_contents($package->path . '/' . $manifest->license->file);
            // Example content is meant to be overwritten: CC0, so the site needs no attribution (QA-B0.2.0-011).
            $this->assertSame('CC0-1.0', $manifest->license->content);
            $this->assertStringNotContainsString('CC BY-SA', $license);
            $this->assertStringContainsString('CC0 1.0', $license);
            foreach ($manifest->media as $media) {
                $this->assertStringContainsString('media/' . $media->file, $license, 'Every image is listed in the licence file.');
                $this->assertSame('CC0-1.0', $media->license);
            }
            foreach ($manifest->pages as $entry) {
                foreach (['en', 'de'] as $lang) {
                    $doc = page_manager::prepare(
                        $package->get_document($entry->key, $package->preview_ids(), $lang),
                        \context_system::instance()
                    );
                    $this->assertSame($lang, $doc->meta->lang);
                }
            }
        }
    }

    /**
     * A broken package is rejected with the reason.
     */
    public function test_invalid_package_is_rejected(): void {
        $dir = make_request_directory() . '/ss99_broken';
        mkdir($dir);
        file_put_contents($dir . '/manifest.json', json_encode(['format' => 'ltq-starter']));
        try {
            package::load($dir);
            $this->fail('An invalid manifest is rejected.');
        } catch (\moodle_exception $e) {
            $this->assertSame('starterinvalid', $e->errorcode);
        }
        $this->expectException(\moodle_exception::class);
        package::resolve((object) ['categoryid' => '@category:unknown'], []);
    }

    /**
     * Every page of every package passes the rules R01 to R11, with the fallback tokens and, when theme_ltq is
     * installed, with the tokens of the theme in the brand colour of the package.
     */
    public function test_every_package_passes_all_checks(): void {
        $installed = get_string_manager()->get_list_of_translations(true);
        $variants = [false];
        if (compat::has_theme_palette() && compat::has_theme_brand_colour()) {
            $variants[] = true;
        }
        foreach ($variants as $themed) {
            compat::override_for_testing($themed ? ['themeinuse' => true] : null);
            foreach (package::all() as $key => $package) {
                if ($themed) {
                    set_config('brandcolour', $package->manifest->tokens->brandColour, 'theme_ltq');
                    \theme_ltq\api\palette::reset();
                }
                foreach ($package->manifest->pages as $entry) {
                    foreach (['en', 'de'] as $lang) {
                        $doc = page_manager::prepare(
                            $package->get_document($entry->key, $package->preview_ids(), $lang),
                            \context_system::instance()
                        );
                        $result = checker::run_document($entry->kind, '', $doc, new package_media($package));
                        $findings = self::findings($result);
                        if (!isset($installed[$lang])) {
                            $findings = array_values(array_diff($findings, ['R08:r08_notinstalled']));
                        }
                        $label = "$key/{$entry->key}/$lang" . ($themed ? ' with theme_ltq' : '');
                        $this->assertSame(0, $result->count_errors(), $label);
                        $this->assertSame([], $findings, $label . ' has no warnings either.');
                    }
                }
            }
        }
    }

    /**
     * The preview renders pages and course page of every package without creating data (US-E12-011 AK1).
     */
    public function test_preview_creates_no_data(): void {
        global $DB, $OUTPUT, $PAGE;
        $PAGE->set_url('/local/ltqbuilder/starterpreview.php');
        $tables = ['course', 'course_categories', 'event', 'files', 'local_ltqbuilder_page', 'local_ltqbuilder_revision',
            'local_ltqbuilder_starter', 'config', 'config_plugins'];
        $before = array_map(fn($table) => $DB->count_records($table), array_combine($tables, $tables));
        foreach (package::all() as $package) {
            $sample = new sample($package);
            foreach ($package->manifest->pages as $entry) {
                $raw = $package->get_document($entry->key, $package->preview_ids());
                $doc = page_manager::prepare($raw, \context_system::instance());
                $html = page_html::render_package($doc, new package_media($package), $sample);
                $this->assertStringContainsString('ltq-builder', $html);
                $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
                $this->assertStringContainsString('startermedia.php?key=' . $package->get_key(), $html);
            }
            $courses = array_map(fn($course) => (array) $course + ['id' => 'c'], $sample->all_courses());
            $html = $OUTPUT->render_from_template('local_ltqbuilder/admin/starter_course', ['title' => 'x', 'courses' => $courses]);
            foreach ($package->manifest->courses as $course) {
                $this->assertStringContainsString(s(package::text($course->fullname)), $html);
            }
        }
        $university = package::get('ss01_university');
        $raw = $university->get_document('frontpage', $university->preview_ids());
        $doc = page_manager::prepare($raw, \context_system::instance());
        $html = page_html::render_package($doc, new package_media($university), new sample($university));
        $this->assertStringContainsString('Faculty of Engineering', $html, 'Category tiles show the categories of the package.');
        $this->assertStringContainsString('Introduction days for first-year students', $html, 'Events of the package.');
        $after = array_map(fn($table) => $DB->count_records($table), array_combine($tables, $tables));
        $this->assertSame($before, $after, 'The preview creates no records.');
    }

    /**
     * Installation in less than 60 seconds; removal deletes only the listed objects and keeps own content
     * (US-E12-007 AK1 and AK3).
     */
    public function test_install_and_remove(): void {
        global $CFG, $DB;
        $this->enable_builder();
        $generator = $this->getDataGenerator();
        $owncategory = $generator->create_category(['name' => 'Own category']);
        $owncourse = $generator->create_course(['fullname' => 'Own course', 'category' => $owncategory->id]);
        set_config('custommenuitems', 'Own entry|/own.php');
        $courses = $DB->count_records('course');
        $categories = $DB->count_records('course_categories');

        $package = package::get('ss01_university');
        $sink = $this->redirectEvents();
        $starter = installer::install($package, (int) get_admin()->id);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($event) => $event instanceof \local_ltqbuilder\event\starter_installed
        ));
        $this->assert_other_matches_schema($sink->get_events(), \local_ltqbuilder\event\starter_installed::class);
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertSame((int) $starter->get('id'), (int) $events[0]->objectid);
        $this->assertSame(['starterkey' => $package->get_key(), 'version' => $package->get_version()], $events[0]->other);
        $this->assertLessThan(60, installer::seconds($starter));
        $this->assertSame($starter->get('id'), installer::installed()->get('id'));
        $this->assertSame($courses + 2, $DB->count_records('course'));
        $this->assertSame($categories + 7, $DB->count_records('course_categories'));
        $this->assertSame(3, $DB->count_records('event', ['eventtype' => 'site']));
        $this->assertStringContainsString('Own entry|/own.php', $CFG->custommenuitems);
        $this->assertStringContainsString('Course catalogue|/course/index.php', $CFG->custommenuitems);
        $manifest = json_decode($starter->get('manifest'));
        $this->assertSame(installer::FORMAT, $manifest->format);
        $this->assertCount(7, $manifest->created->categories);
        $this->assertCount(2, $manifest->created->courses);
        $this->assertCount(3, $manifest->created->events);
        $this->assertCount(1, $manifest->created->pages);
        $lecture = $DB->get_record('course', ['shortname' => 'SS01-VLUEB'], '*', MUST_EXIST);
        $this->assertStringContainsString('Example course', $lecture->summary, 'Course shells carry a description.');

        $frontpage = page_manager::find_page(\context_system::instance(), 'frontpage', '', true);
        $this->assertNotNull($frontpage, 'The front page is published.');
        $published = page_manager::get_published($frontpage);
        $this->assertSame(0, page_manager::check($frontpage, $published)->count_errors());
        $html = page_html::render_published('frontpage', \context_system::instance());
        $this->assertStringContainsString('University learning platform', $html);
        $this->assertStringContainsString('Faculty of Engineering', $html);
        $this->assertStringContainsString('Introduction days for first-year students', $html);
        $this->assertMatchesRegularExpression('~revisionmedia/\d+/[0-9a-f]{40}/ss01-university-illustration.png~', $html);

        try {
            installer::install(package::get('ss02_school'), (int) get_admin()->id);
            $this->fail('Only one starter site at a time.');
        } catch (\moodle_exception $e) {
            $this->assertSame('starterinstalled', $e->errorcode);
        }

        // Own content inside the example content: a course in a starter category and an activity in an example course.
        $library = \core_course_category::get($manifest->created->categories[6]->id);
        $mine = $generator->create_course(['fullname' => 'My research course', 'category' => $library->id]);
        $generator->create_module('page', ['course' => $lecture->id]);

        $report = installer::remove($starter, (int) get_admin()->id);
        $this->assertNull(installer::installed());
        $this->assertSame(8, $report['deleted'], 'Page, three events, one course and three empty categories.');
        $this->assertCount(5, $report['kept']);
        $this->assertTrue($DB->record_exists('course', ['id' => $lecture->id]), 'A course with own content stays.');
        $this->assertTrue($DB->record_exists('course', ['id' => $mine->id]));
        $this->assertFalse($DB->record_exists('course', ['shortname' => 'SS01-WISSARB']));
        $this->assertTrue($DB->record_exists('course_categories', ['id' => $library->id]));
        $this->assertTrue($DB->record_exists('course', ['id' => $owncourse->id]), 'Own content stays unchanged.');
        $this->assertTrue($DB->record_exists('course_categories', ['id' => $owncategory->id]));
        $this->assertSame(0, $DB->count_records('event', ['eventtype' => 'site']));
        $this->assertSame('Own entry|/own.php', get_config('core', 'custommenuitems'));
        $this->assertNull(page_manager::find_page(\context_system::instance(), 'frontpage', ''));
        $this->assertSame(0, $DB->count_records('files', ['component' => 'local_ltqbuilder', 'itemid' => $frontpage->get('id')]));
    }

    /**
     * A front page that existed before gets its previous revision back; a page edited after the installation stays.
     */
    public function test_existing_front_page(): void {
        $this->enable_builder();
        $admin = (int) get_admin()->id;
        $page = $this->create_frontpage();
        page_manager::publish($page, $admin);
        $starter = installer::install(package::get('ss03_corporate'), $admin);
        $this->assertStringContainsString('Learning in the academy', page_html::render_published(
            'frontpage',
            \context_system::instance()
        ));
        installer::remove($starter, $admin);
        $this->assertTrue(page::record_exists($page->get('id')), 'The page that existed before stays.');
        $html = page_html::render_published('frontpage', \context_system::instance());
        $this->assertStringContainsString('Learn with us', $html, 'The previous revision is published again.');
        $this->assertStringNotContainsString('Learning in the academy', $html);

        $starter = installer::install(package::get('ss05_compliance'), $admin);
        page_manager::save_draft($page, self::valid_doc(), $admin);
        page_manager::release_lock($page, $admin);
        $report = installer::remove($starter, $admin);
        $this->assertSame(
            [get_string('starterkeptpage', 'local_ltqbuilder', get_string('kind:frontpage', 'local_ltqbuilder'))],
            $report['kept']
        );
    }

    /**
     * Installing and removing change the site configuration (custom menu, brand colour), so a manager without
     * moodle/site:config may do neither (QA-B0.2.0-002).
     */
    public function test_installation_requires_site_config(): void {
        global $CFG, $DB;
        $manager = $this->getDataGenerator()->create_user();
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $system = \context_system::instance();
        role_assign($roleid, (int) $manager->id, $system->id);
        foreach (installer::CAPABILITIES as $capability) {
            if ($capability !== 'moodle/site:config') {
                assign_capability($capability, CAP_ALLOW, $roleid, $system->id, true);
            }
        }
        assign_capability('moodle/site:config', CAP_PROHIBIT, $roleid, $system->id, true);
        set_config('custommenuitems', 'Own entry|/own.php');
        $this->setUser($manager);
        $this->assertContains('moodle/site:config', installer::CAPABILITIES);
        try {
            installer::install(package::get('ss01_university'), (int) $manager->id);
            $this->fail('A manager without moodle/site:config may not install a starter site.');
        } catch (\required_capability_exception $e) {
            $this->assertSame(get_capability_string('moodle/site:config'), $e->a);
        }
        $this->assertNull(installer::installed());
        $this->assertSame('Own entry|/own.php', $CFG->custommenuitems);

        $this->setAdminUser();
        $starter = installer::install(package::get('ss01_university'), (int) get_admin()->id);
        $this->setUser($manager);
        try {
            installer::remove($starter, (int) $manager->id);
            $this->fail('A manager without moodle/site:config may not remove a starter site.');
        } catch (\required_capability_exception $e) {
            $this->assertSame(get_capability_string('moodle/site:config'), $e->a);
        }
        $this->assertNotNull(installer::installed());

        assign_capability('moodle/site:config', CAP_ALLOW, $roleid, $system->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        installer::require_capabilities((int) $manager->id);
        installer::remove($starter, (int) $manager->id);
        $this->assertNull(installer::installed());
    }

    /**
     * A front page with an unpublished draft newer than the published revision gets both back on removal, and the
     * retention keeps both while the starter site is installed (QA-B0.2.0-012).
     */
    public function test_existing_front_page_with_newer_draft(): void {
        $this->enable_builder();
        $admin = (int) get_admin()->id;
        $page = $this->create_frontpage();
        $published = page_manager::publish($page, $admin);
        $draftdoc = self::valid_doc();
        $draftdoc->sections[0]->columns[0]->blocks[0]->props->heading = 'My unpublished draft';
        $draft = page_manager::save_draft($page, $draftdoc, $admin);
        page_manager::release_lock($page, $admin);

        $starter = installer::install(package::get('ss03_corporate'), $admin);
        $this->assertEqualsCanonicalizing(
            [(int) $published->get('id'), (int) $draft->get('id')],
            installer::kept_revisions((int) $page->get('id'))
        );
        installer::remove($starter, $admin);
        $page->read();
        $this->assertSame([], installer::kept_revisions((int) $page->get('id')));
        $html = page_html::render_published('frontpage', \context_system::instance());
        $this->assertStringContainsString('Learn with us', $html, 'The previous revision is published again.');
        $current = page_manager::load_document(page_manager::get_draft($page));
        $this->assertSame('My unpublished draft', $current->sections[0]->columns[0]->blocks[0]->props->heading);
        $this->assertNotSame((int) $page->get('draftrevid'), (int) $page->get('publishedrevid'));
        $this->assertNull(page_manager::get_lock($page));

        // While a starter site is installed, the retention keeps the revisions its removal restores, even after many
        // later revisions and long after their publication.
        $published = page_manager::get_published($page);
        $draft = page_manager::get_draft($page);
        installer::install(package::get('ss03_corporate'), $admin);
        $page->read();
        $doc = page_manager::load_document(page_manager::get_draft($page));
        for ($i = 0; $i <= page_manager::KEEP_REVISIONS; $i++) {
            $doc->meta->title = 'Revision ' . $i;
            page_manager::save_draft($page, $doc, $admin);
        }
        page_manager::release_lock($page, $admin);
        $this->assertGreaterThan(0, page_manager::apply_retention($page, time() + 1000 * DAYSECS));
        $ids = array_map(fn($revision) => (int) $revision->get('id'), page_manager::get_revisions($page));
        $this->assertContains((int) $published->get('id'), $ids);
        $this->assertContains((int) $draft->get('id'), $ids);
    }

    /**
     * A failing installation leaves nothing behind.
     */
    public function test_failed_installation_is_undone(): void {
        global $DB;
        $page = $this->create_frontpage();
        $other = $this->getDataGenerator()->create_user();
        page_manager::acquire_lock($page, (int) $other->id);
        $counts = [$DB->count_records('course'), $DB->count_records('course_categories'), $DB->count_records('event')];
        try {
            installer::install(package::get('ss04_provider'), (int) get_admin()->id);
            $this->fail('The lock of another person stops the installation.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locked', $e->errorcode);
        }
        $this->assertSame($counts, [$DB->count_records('course'), $DB->count_records('course_categories'),
            $DB->count_records('event')]);
        $this->assertNull(installer::installed());
        $this->assertSame(1, page::count_records(), 'Only the page that existed before.');
        $this->assertSame(0, $DB->count_records_select('files', "component = 'local_ltqbuilder' AND filearea = 'media'
            AND itemid = :itemid AND filename <> '.'", ['itemid' => $page->get('id')]), 'Copied media are removed again.');
    }

    /**
     * Every starter site installs in less than 60 seconds, passes the checks on the site and is removed completely.
     */
    public function test_all_starter_sites_install_and_remove(): void {
        global $DB;
        $admin = (int) get_admin()->id;
        $courses = $DB->count_records('course');
        foreach (package::all() as $key => $package) {
            $starter = installer::install($package, $admin);
            $this->assertLessThan(60, installer::seconds($starter), $key);
            foreach (json_decode($starter->get('manifest'))->created->pages as $item) {
                $page = page_manager::get_page((int) $item->pageid);
                $result = page_manager::check($page, page_manager::get_published($page));
                $this->assertSame(0, $result->count_errors(), $key);
                $this->assertSame([], self::findings($result), $key . ' has no warnings on the site.');
            }
            $report = installer::remove($starter, $admin);
            $this->assertSame([], $report['kept'], $key);
            $this->assertSame($courses, $DB->count_records('course'), $key);
            $this->assertSame(0, page::count_records(), $key);
        }
    }

    /**
     * The brand colour of the token set is set through theme_ltq and restored on removal.
     */
    public function test_brand_colour(): void {
        if (!compat::has_theme_brand_colour()) {
            $this->markTestSkipped('theme_ltq is not installed.');
        }
        set_config('brandcolour', '#0f6cbf', 'theme_ltq');
        $starter = installer::install(package::get('ss02_school'), (int) get_admin()->id);
        $this->assertNotSame('#0f6cbf', get_config('theme_ltq', 'brandcolour'));
        $this->assertSame($starter->get('starterkey'), 'ss02_school');
        installer::remove($starter, (int) get_admin()->id);
        $this->assertSame('#0f6cbf', get_config('theme_ltq', 'brandcolour'));
    }

    /**
     * Example events start on the given day and time in the time zone of the person.
     */
    public function test_event_time(): void {
        $this->setTimezone('Europe/Berlin');
        $now = make_timestamp(2026, 12, 1, 15, 30);
        $time = installer::event_time((object) ['days' => 14, 'time' => '09:00'], $now);
        $this->assertSame(make_timestamp(2026, 12, 15, 9, 0), $time);
    }
}
