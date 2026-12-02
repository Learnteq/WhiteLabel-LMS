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

namespace tool_ltqexport;

use tool_ltqexport\external\get_jobs;
use tool_ltqexport\local\access;
use tool_ltqexport\local\job;
use tool_ltqexport\output\job_page;
use tool_ltqexport\tests\export_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/export_testcase.php');

/**
 * Performance of the export of 100 courses (US-E20-002 AK1): starting does not run any backup and needs a fixed number
 * of queries per course; the status page and the web service need the same number of queries for 10 and 100
 * courses; the export of 100 courses by the ad-hoc tasks finishes with 100 backups in one package, with bounded memory.
 *
 * With the environment variable TOOL_LTQEXPORT_PERF set, the test prints the numbers.
 *
 * @package    tool_ltqexport
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(job::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(job_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(get_jobs::class)]
final class performance_test extends export_testcase {
    /**
     * Queries, milliseconds and result of a call.
     *
     * @param callable $call Call.
     * @return array Queries, milliseconds and the result.
     */
    private function measure(callable $call): array {
        global $DB;
        $queries = $DB->perf_get_queries();
        $start = microtime(true);
        $result = $call();
        return [$DB->perf_get_queries() - $queries, round((microtime(true) - $start) * 1000, 1), $result];
    }

    /**
     * Start an export of a category, render the status page and call the web service.
     *
     * @param int $categoryid Category.
     * @return array Measurements.
     */
    private function measure_job(int $categoryid): array {
        [$startq, $startms, $job] = $this->measure(fn() => access::start((object) ['scope' => 'category',
            'categoryid' => $categoryid, 'includesub' => 1], (int) get_admin()->id));
        $url = new \moodle_url('/admin/tool/ltqexport/job.php', ['id' => $job->id]);
        $page = new \moodle_page();
        $page->set_url($url);
        $page->set_context(\context_system::instance());
        $renderer = $page->get_renderer('core');
        $renderer->render_from_template('tool_ltqexport/job', (new job_page($job, 0, $url))->export_for_template($renderer));
        [$pageq, $pagems] = $this->measure(fn() => $renderer->render_from_template(
            'tool_ltqexport/job',
            (new job_page(job::get((int) $job->id), 0, $url))->export_for_template($renderer)
        ));
        [$serviceq, $servicems] = $this->measure(fn() => get_jobs::execute((int) $job->id));
        return ['job' => $job, 'start' => $startq, 'startms' => $startms, 'page' => $pageq, 'pagems' => $pagems,
            'service' => $serviceq, 'servicems' => $servicems];
    }

    /**
     * 10 and 100 courses: the start needs at most 12 queries per course, status page and web service need the same
     * number of queries; 100 courses are exported completely.
     */
    public function test_hundred_courses(): void {
        $small = $this->getDataGenerator()->create_category();
        $large = $this->getDataGenerator()->create_category();
        for ($i = 0; $i < 10; $i++) {
            $this->getDataGenerator()->create_course(['category' => $small->id]);
        }
        for ($i = 0; $i < 100; $i++) {
            $this->create_course_with_content(['category' => $large->id]);
        }
        set_config('maxactivejobs', 5, 'tool_ltqexport');
        $warm = $this->measure_job((int) $small->id);
        job::delete((int) $warm['job']->id);
        $s = $this->measure_job((int) $small->id);
        $l = $this->measure_job((int) $large->id);
        job::delete((int) $s['job']->id);

        $this->assertLessThanOrEqual(12 * 100 + 40, $l['start']);
        $this->assertLessThanOrEqual(($s['start'] / 10 + 2) * 100, $l['start']);
        $this->assertSame($s['service'], $l['service']);
        $this->assertSame($s['page'], $l['page']);

        $memory = memory_get_usage();
        $peakbefore = memory_get_peak_usage();
        [$runq, $runms] = $this->measure(fn() => $this->run_export_tasks());
        $peak = memory_get_peak_usage();
        $job = job::get((int) $l['job']->id);
        $this->assertSame(job::STATUS_DONE, $job->status);
        $this->assertSame(100, (int) $job->filecount);
        $dir = $this->unpack_package($job);
        $this->assertCount(100, glob($dir . '/courses/*.mbz'));
        $this->assertLessThan(256 * 1024 * 1024, $peak - $memory);
        // In a cron process every ad-hoc task runs in the same process: the memory kept per course must stay small, so
        // that a job with 500 courses does not exhaust the memory of the process.
        $this->assertLessThan(512 * 1024, (memory_get_usage() - $memory) / 100);

        if (getenv('TOOL_LTQEXPORT_PERF')) {
            fwrite(STDERR, json_encode([
                'small' => array_diff_key($s, ['job' => 1]),
                'large' => array_diff_key($l, ['job' => 1]),
                'run' => ['queries' => $runq, 'ms' => $runms, 'queriespercourse' => round($runq / 100, 1),
                    'mspercourse' => round($runms / 100, 1)],
                'memory' => ['peakdelta' => $peak - $memory, 'peakbefore' => $peakbefore, 'peak' => $peak,
                    'retained' => memory_get_usage() - $memory],
                'package' => (int) job::package($job)->get_filesize(),
            ]) . "\n");
        }
    }
}
