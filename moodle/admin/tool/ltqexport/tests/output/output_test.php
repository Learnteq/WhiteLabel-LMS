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

namespace tool_ltqexport\output;

use tool_ltqexport\local\job;
use tool_ltqexport\tests\export_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/export_testcase.php');

/**
 * Tests of the status page and of the list of jobs: content, escaping, live region and package.
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(job_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(jobs_list::class)]
final class output_test extends export_testcase {
    /**
     * Render the status page of a job.
     *
     * @param \stdClass $job Job.
     * @return string HTML.
     */
    private function render_job(\stdClass $job): string {
        global $PAGE;
        $url = new \moodle_url('/admin/tool/ltqexport/job.php', ['id' => $job->id]);
        $PAGE->set_url($url);
        $PAGE->set_context(\context_system::instance());
        $renderer = $PAGE->get_renderer('core');
        return $renderer->render_from_template(
            'tool_ltqexport/job',
            (new job_page(job::get((int) $job->id), 0, $url))->export_for_template($renderer)
        );
    }

    /**
     * While a job runs, the page shows status, progress and the live region; course names and notes are escaped;
     * afterwards it shows the package with checksums and, after the expiry, the notice instead of the link.
     */
    public function test_job_page_states(): void {
        global $DB, $PAGE;
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Bio <script>alert(1)</script>',
            'shortname' => 'B<i>1']);
        $job = $this->start_list([$course->id]);
        $DB->set_field(job::ITEMS, 'message', '<img src=x onerror=alert(2)>', ['jobid' => $job->id]);
        $html = $this->render_job($job);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('<progress id="tool-ltqexport-progressbar" max="100" value="0"', $html);
        $this->assertStringContainsString('0 of 1 courses finished (0 %). Status: Queued.', $html);
        $this->assertStringContainsString('data-running="1"', $html);
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('<i>1', $html);
        $this->assertStringNotContainsString('Download package', $html);

        $DB->set_field(job::ITEMS, 'message', null, ['jobid' => $job->id]);
        $this->run_export_tasks();
        $job = job::get((int) $job->id);
        $html = $this->render_job($job);
        $this->assertStringContainsString('Download package', $html);
        $this->assertStringContainsString('/tool_ltqexport/export/' . $job->id . '/ltq-export-', $html);
        $this->assertStringContainsString($job->sha256, $html);
        $this->assertStringContainsString(job::params($job)['package']['sha256'], $html);
        $this->assertStringContainsString('data-running="0"', $html);
        $this->assertStringContainsString('1 of 1 courses finished (100 %). Status: Done.', $html);

        $DB->set_field(job::TABLE, 'timeexpires', time() - 1, ['id' => $job->id]);
        $html = $this->render_job(job::get((int) $job->id));
        $this->assertStringNotContainsString('Download package', $html);
        $this->assertStringContainsString('The package expired on', $html);

        job::expire($job);
        $html = $this->render_job(job::get((int) $job->id));
        $this->assertStringNotContainsString('Download package', $html);
        $this->assertStringContainsString('The package expired on', $html);

        $renderer = $PAGE->get_renderer('core');
        $list = $renderer->render_from_template('tool_ltqexport/jobs', (new jobs_list(
            (int) get_admin()->id,
            0,
            new \moodle_url('/admin/tool/ltqexport/index.php')
        ))->export_for_template($renderer));
        $this->assertStringContainsString('Your exports (1)', $list);
        $this->assertStringContainsString('Expired', $list);
        $this->assertStringContainsString('<th scope="col">', $list);
    }

    /**
     * The start page of a job in a category leads back to the category page.
     */
    public function test_start_url(): void {
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $job = \tool_ltqexport\local\access::start(
            (object) ['scope' => 'category', 'categoryid' => $category->id],
            (int) get_admin()->id
        );
        $this->assertSame((int) $category->id, (int) job_page::start_url($job)->get_param('categoryid'));
        $list = $this->start_list([$course->id]);
        $this->assertSame((int) $category->id, (int) job_page::start_url($list)->get_param('categoryid'));
    }
}
