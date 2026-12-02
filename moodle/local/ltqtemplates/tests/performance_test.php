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

namespace local_ltqtemplates;

use local_ltqtemplates\external\get_templates;
use local_ltqtemplates\form\create_form;
use local_ltqtemplates\local\access;
use local_ltqtemplates\local\repository;
use local_ltqtemplates\tests\templates_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/templates_testcase.php');

/**
 * Performance budget of the selection: the number of queries of the selection (available templates, form with
 * cards, web service) does not grow with the number of templates; no query per template.
 *
 * With the environment variable LOCAL_LTQTEMPLATES_PERF set, the test prints the numbers.
 *
 * @package    local_ltqtemplates
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(repository::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(create_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_templates::class)]
final class performance_test extends templates_testcase {
    /**
     * Queries and time of a call.
     *
     * @param callable $call Call.
     * @return array Queries and milliseconds.
     */
    private function measure(callable $call): array {
        global $DB;
        $queries = $DB->perf_get_queries();
        $start = microtime(true);
        $call();
        return [$DB->perf_get_queries() - $queries, (microtime(true) - $start) * 1000];
    }

    /**
     * Add templates with a version, a release and a preview image directly in the database.
     *
     * @param int $count Number of templates.
     * @param array $categoryids Category ids to spread the releases over.
     * @return void
     */
    private function add_templates(int $count, array $categoryids): void {
        global $DB;
        $fs = get_file_storage();
        $system = \context_system::instance();
        for ($i = 0; $i < $count; $i++) {
            $id = $DB->insert_record(repository::TPL, (object) [
                'uuid' => \core\uuid::generate(),
                'name' => 'Template ' . $i,
                'description' => 'Description ' . $i,
                'descriptionformat' => FORMAT_PLAIN,
                'status' => repository::PUBLISHED,
                'currentversion' => 1,
                'timecreated' => 0,
                'timemodified' => 0,
            ]);
            $DB->insert_record(repository::VER, (object) ['tplid' => $id, 'version' => 1, 'moodlerelease' => '5',
                'sha256' => str_repeat('0', 64), 'sectioncount' => 4, 'activitycount' => 8, 'timecreated' => 0]);
            repository::set_categories($id, [$categoryids[$i % count($categoryids)]], true);
            $fs->create_file_from_string(['contextid' => $system->id, 'component' => repository::COMPONENT,
                'filearea' => repository::AREA_PREVIEW, 'itemid' => $id, 'filepath' => '/', 'filename' => 'p.png'], 'x');
        }
    }

    /**
     * 10 and 100 templates for a course creator with rights in 10 categories: same number of queries.
     */
    public function test_selection_queries_do_not_grow(): void {
        global $PAGE;
        $parent = $this->getDataGenerator()->create_category(['name' => 'Faculty']);
        $categoryids = [0];
        for ($i = 0; $i < 9; $i++) {
            $categoryids[] = (int) $this->getDataGenerator()->create_category(['parent' => $parent->id])->id;
        }
        $user = $this->create_course_creator(\core_course_category::get($parent->id));
        $PAGE->set_url('/local/ltqtemplates/create.php');
        $PAGE->set_context(\context_system::instance());

        $results = [];
        foreach (['small' => 10, 'large' => 100] as $key => $count) {
            $this->setAdminUser();
            $this->add_templates($count - ($key === 'large' ? 10 : 0), $categoryids);
            $this->setUser($user);
            // Warm the caches of the core as on a running site.
            access::available_templates();
            [$available, $availablems] = $this->measure(fn() => access::available_templates());
            [$form, $formms] = $this->measure(function () {
                $form = new create_form(null, [
                    'templates' => access::available_templates(),
                    'categories' => access::target_categories(),
                    'previews' => repository::preview_files(),
                ]);
                $form->render();
            });
            [$service, $servicems] = $this->measure(fn() => get_templates::execute(0));
            $this->assertCount($count, access::available_templates());
            $results[$key] = ['templates' => $count, 'available' => $available, 'form' => $form, 'service' => $service,
                'availablems' => round($availablems, 1), 'formms' => round($formms, 1), 'servicems' => round($servicems, 1)];
        }
        $this->assertLessThanOrEqual($results['small']['available'], $results['large']['available']);
        $this->assertLessThanOrEqual($results['small']['form'], $results['large']['form']);
        $this->assertLessThanOrEqual($results['small']['service'], $results['large']['service']);
        if (getenv('LOCAL_LTQTEMPLATES_PERF')) {
            fwrite(STDERR, json_encode($results) . "\n");
        }
    }
}
