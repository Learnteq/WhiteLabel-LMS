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

namespace block_ltqgrading\output;

use block_ltqgrading\local\compat;
use block_ltqgrading\tests\grading_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/grading_testcase.php');

/**
 * Tests of the content of the block.
 *
 * @package    block_ltqgrading
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(main::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\block_ltqgrading::class)]
final class block_test extends grading_testcase {
    /**
     * Content of a block instance on the dashboard of the current person.
     *
     * @return string
     */
    private function content(): string {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
        require_once($CFG->dirroot . '/blocks/ltqgrading/block_ltqgrading.php');
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_pagetype('my-index');
        $page->set_url(new \moodle_url('/my/'));
        $block = new \block_ltqgrading();
        $block->page = $page;
        return (string) $block->get_content()->text;
    }

    /**
     * Teachers see the summary and the entries with text for numbers and dates; the list contains no names of
     * participants; entries after the fifth are in a disclosure element.
     */
    public function test_entries(): void {
        $course = $this->create_course(['fullname' => 'Accounting & Tax']);
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $student = $this->create_user_in([$course], 'student', ['firstname' => 'Lea', 'lastname' => 'Learner']);
        for ($i = 1; $i <= 7; $i++) {
            $record = $i === 1 ? ['duedate' => self::NOW - DAYSECS, 'visible' => 0] : [];
            $this->submit($this->create_assign($course, "Task {$i} & co", $record), $student, self::NOW - (10 - $i) * HOURSECS);
        }
        $this->setUser($teacher);
        $html = $this->content();
        $this->assertStringContainsString('7 to grade in 7 activities', $html);
        $this->assertStringContainsString('1 submission to grade', $html);
        $this->assertStringContainsString('Course Accounting &amp; Tax', $html);
        $this->assertStringContainsString('Task 1 &amp; co', $html);
        $this->assertStringContainsString('Hidden from students', $html);
        $this->assertStringContainsString('Due date passed', $html);
        $this->assertStringContainsString('Oldest submission', $html);
        $this->assertStringContainsString('<details', $html);
        $this->assertStringContainsString('Show 2 more activities', $html);
        $this->assertStringContainsString('start="6"', $html);
        $this->assertStringNotContainsString('Lea', $html);
        $this->assertStringNotContainsString('Learner', $html);
        $this->assertSame(7, substr_count($html, '/blocks/ltqgrading/open.php?cmid='));
    }

    /**
     * Teacher without open grading: "All graded"; persons without grading capability, guests and the switched off
     * feature: no content (AK3, AK4).
     */
    public function test_states(): void {
        $course = $this->create_course();
        $teacher = $this->create_user_in([$course], 'editingteacher');
        $student = $this->create_user_in([$course]);
        $this->create_assign($course, 'Nothing');
        $this->setUser($teacher);
        $this->assertStringContainsString('All graded', $this->content());
        $this->setUser($student);
        $this->assertSame('', $this->content());
        $this->setGuestUser();
        $this->assertSame('', $this->content());
        $this->setUser($teacher);
        compat::override_for_testing(['feature:block_ltqgrading' => false]);
        $this->assertSame('', $this->content());
    }
}
