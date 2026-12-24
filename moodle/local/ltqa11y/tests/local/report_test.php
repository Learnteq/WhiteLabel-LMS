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

namespace local_ltqa11y\local;

use local_ltqa11y\event\barrier_report_updated;
use local_ltqa11y\event\barrier_reported;
use local_ltqa11y\tests\a11y_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/a11y_testcase.php');

/**
 * Tests of the reports of barriers: creation without login, protection against open redirects, handling,
 * notifications, events without personal data and retention (US-E18-006).
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(report::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(notifier::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(barrier_reported::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(barrier_report_updated::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqa11y\task\delete_expired_reports::class)]
final class report_test extends a11y_testcase {
    /**
     * Only addresses of this site are kept, without parameters that can carry secrets.
     */
    public function test_clean_page_url(): void {
        global $CFG;
        $root = $CFG->wwwroot;
        $this->assertSame($root . '/course/view.php?id=2', report::clean_page_url($root . '/course/view.php?id=2'));
        $this->assertSame($root . '/course/view.php?id=2', report::clean_page_url('/course/view.php?id=2'));
        $this->assertSame(
            $root . '/mod/forum/view.php?id=5',
            report::clean_page_url($root . '/mod/forum/view.php?id=5&sesskey=abc&token=t&SESSKEY=x')
        );
        foreach (
            [
            'https://evil.example/',
            '//evil.example/x',
            'javascript:alert(1)',
            $root . '.evil.example/x',
            'http://user@' . parse_url($root, PHP_URL_HOST) . '.evil.example/',
            $root . "/x\n/y",
            '/\\evil.example',
            'data:text/html,abc',
            '',
            ] as $url
        ) {
            $this->assertSame('', report::clean_page_url($url), $url);
        }
        $this->assertSame('course-view-topics', report::clean_pagetype('course-view-topics'));
        $this->assertSame('scriptalert1script', report::clean_pagetype('<script>alert(1)</script>'));
    }

    /**
     * A report without login is stored anonymously with a unique reference number; the event holds neither the
     * description nor contact details, and the persons responsible get a message.
     */
    public function test_create_without_login(): void {
        $manager = $this->create_manager();
        $this->setUser(0);
        $messages = $this->redirectMessages();
        $events = $this->redirectEvents();
        $created = report::create($this->report_data(['url' => 'https://evil.example/x']), 0);
        $this->assertMatchesRegularExpression('/^A11Y-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/', $created->reference);
        $this->assertSame(0, (int) $created->userid);
        $this->assertNull($created->url);
        $this->assertSame(report::STATUS_NEW, $created->status);
        $this->assertSame('course-view-topics', $created->pagetype);

        $logged = array_values(array_filter($events->get_events(), fn($event): bool => $event instanceof barrier_reported));
        $this->assertCount(1, $logged);
        $this->assertInstanceOf(barrier_reported::class, $logged[0]);
        $this->assertSame(0, (int) $logged[0]->userid);
        $this->assertSame(['reference' => $created->reference, 'pagetype' => 'course-view-topics'], $logged[0]->other);
        $this->assertStringNotContainsString('captions', json_encode($logged[0]->get_data()));

        $sent = array_values(array_filter(
            $messages->get_messages(),
            fn(\stdClass $m): bool => (int) $m->useridto === (int) $manager->id
        ));
        $this->assertCount(1, $sent);
        $this->assertSame('newreport', $sent[0]->eventtype);
        $this->assertStringContainsString($created->reference, $sent[0]->subject);
        $this->assertStringContainsString('captions', $sent[0]->fullmessage);

        $second = report::create($this->report_data(), 0);
        $this->assertNotSame($created->reference, $second->reference);
    }

    /**
     * Without a person with the capability the main admin is responsible; a further address gets an e-mail.
     */
    public function test_recipients_and_notify_email(): void {
        $this->assertSame([(int) get_admin()->id], array_map('intval', array_column(notifier::recipients(), 'id')));
        $manager = $this->create_manager();
        $this->assertContains((int) $manager->id, array_map('intval', array_column(notifier::recipients(), 'id')));
        set_config('notifyemail', 'a11y-team@example.org', 'local_ltqa11y');
        unset_config('noemailever');
        $mails = $this->redirectEmails();
        $messages = $this->redirectMessages();
        report::create($this->report_data(['contactemail' => 'person@example.org', 'contactname' => 'Pat']), 0);
        $recipients = array_column($mails->get_messages(), 'to');
        sort($recipients);
        $this->assertSame(['a11y-team@example.org', 'person@example.org'], $recipients);
        $this->assertSame([(int) $manager->id], array_map('intval', array_column($messages->get_messages(), 'useridto')));
        foreach ($mails->get_messages() as $mail) {
            if ($mail->to === 'person@example.org') {
                $this->assertStringNotContainsString('captions', $mail->body);
                $this->assertStringContainsString('A11Y-', $mail->subject);
            }
        }
    }

    /**
     * A logged-in person gets the confirmation as message; an anonymous report of a logged-in person keeps no account.
     */
    public function test_confirmation_to_account_and_anonymous(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $messages = $this->redirectMessages();
        $created = report::create($this->report_data(), (int) $user->id);
        $this->assertSame((int) $user->id, (int) $created->userid);
        $received = array_values(array_filter(
            $messages->get_messages(),
            fn(\stdClass $m): bool => (int) $m->useridto === (int) $user->id
        ));
        $this->assertCount(1, $received);
        $this->assertSame('reportreceived', $received[0]->eventtype);
        $this->assertStringContainsString($created->reference, $received[0]->fullmessage);
        $messages->clear();

        $events = $this->redirectEvents();
        $anonymous = report::create($this->report_data(['anonymous' => 1]), (int) $user->id);
        $this->assertSame(0, (int) $anonymous->userid);
        $this->assertSame(0, (int) $anonymous->usermodified);
        $reported = array_values(array_filter($events->get_events(), fn($event): bool => $event instanceof barrier_reported));
        $this->assertSame(0, (int) $reported[0]->userid);
        $this->assertSame(1, (int) $reported[0]->anonymous);
        $this->assertCount(0, array_filter(
            $messages->get_messages(),
            fn(\stdClass $m): bool => (int) $m->useridto === (int) $user->id
        ));
    }

    /**
     * Invalid input is rejected.
     */
    public function test_invalid_input(): void {
        foreach (
            [['description' => ' '], ['description' => str_repeat('a', report::MAX_DESCRIPTION + 1)],
                ['contactemail' => 'no address']] as $changes
        ) {
            try {
                report::create($this->report_data($changes), 0);
                $this->fail('Invalid input must be rejected.');
            } catch (\invalid_parameter_exception $e) {
                $this->assertInstanceOf(\invalid_parameter_exception::class, $e);
            }
        }
        $this->expectException(\invalid_parameter_exception::class);
        report::update((int) report::create($this->report_data(), 0)->id, 'done', '', false, 2);
    }

    /**
     * Handling sets the time of the completion, triggers the event and answers the person only when asked to.
     */
    public function test_update(): void {
        $user = $this->getDataGenerator()->create_user();
        $created = report::create($this->report_data(), (int) $user->id);
        $clock = $this->mock_clock_with_frozen(1_800_000_000);
        $messages = $this->redirectMessages();
        $events = $this->redirectEvents();
        $own = fn(): array => array_values(array_filter(
            $events->get_events(),
            fn($event): bool => $event instanceof barrier_report_updated
        ));

        $updated = report::update((int) $created->id, report::STATUS_INPROGRESS, '', false, 2);
        $this->assertSame(0, (int) $updated->timeresolved);
        $this->assertCount(0, $messages->get_messages());
        $this->assertSame(['reference' => $created->reference, 'status' => 'inprogress'], $own()[0]->other);

        $updated = report::update((int) $created->id, report::STATUS_RESOLVED, 'Captions were added.', true, 2);
        $this->assertSame(1_800_000_000, (int) $updated->timeresolved);
        $this->assertSame(2, (int) $updated->usermodified);
        $sent = $messages->get_messages();
        $this->assertCount(1, $sent);
        $this->assertSame('reportupdated', $sent[0]->eventtype);
        $this->assertStringContainsString('Captions were added.', $sent[0]->fullmessage);
        $this->assertStringNotContainsString('no captions', $sent[0]->fullmessage);

        // The time of the completion stays when the answer changes, and is reset when the report opens again.
        $clock->bump(100);
        $this->assertSame(1_800_000_000, (int) report::update(
            (int) $created->id,
            report::STATUS_REJECTED,
            'x',
            false,
            2
        )->timeresolved);
        $this->assertSame(0, (int) report::update((int) $created->id, report::STATUS_NEW, '', false, 2)->timeresolved);
        $this->assertCount(4, $own());
    }

    /**
     * Completed reports are deleted two years after the completion; reports that were never completed two years after
     * the receipt (QA-Y0.1.0-003). The scheduled task does the same.
     */
    public function test_retention(): void {
        $this->mock_clock_with_frozen(1_700_000_000);
        $old = report::create($this->report_data(), 0);
        report::update((int) $old->id, report::STATUS_RESOLVED, '', false, 2);
        $rejected = report::create($this->report_data(), 0);
        report::update((int) $rejected->id, report::STATUS_REJECTED, '', false, 2);
        $open = report::create($this->report_data(), 0);
        report::update((int) $open->id, report::STATUS_INPROGRESS, '', false, 2);

        $this->mock_clock_with_frozen(1_700_000_000 + 10 * DAYSECS);
        $newer = report::create($this->report_data(['contactemail' => 'pat@example.org', 'contactname' => 'Pat']), 0);

        $this->assertSame(0, report::delete_expired(1_700_000_000 + report::DEFAULT_RETENTION - 1));
        $this->assertSame(3, report::delete_expired(1_700_000_000 + report::DEFAULT_RETENTION + 1));
        $this->assertNull(report::get((int) $old->id));
        $this->assertNull(report::get((int) $open->id));
        $this->assertNotNull(report::get((int) $newer->id));
        $this->assertSame(1, report::delete_expired(1_700_000_000 + 10 * DAYSECS + report::DEFAULT_RETENTION + 1));
        $this->assertNull(report::get((int) $newer->id));

        $this->mock_clock_with_frozen(1_700_000_000);
        $recent = report::create($this->report_data(), 0);
        report::update((int) $recent->id, report::STATUS_RESOLVED, '', false, 2);
        set_config('retention', 30 * DAYSECS, 'local_ltqa11y');
        $this->mock_clock_with_frozen(1_700_000_000 + 31 * DAYSECS);
        ob_start();
        (new \local_ltqa11y\task\delete_expired_reports())->execute();
        $output = ob_get_clean();
        $this->assertStringContainsString('1 reports deleted', $output);
        $this->assertNull(report::get((int) $recent->id));
        $this->assertNotEmpty((new \local_ltqa11y\task\delete_expired_reports())->get_name());
    }

    /**
     * Removing a deleted account keeps open reports anonymous without contact details and description, deletes
     * completed own reports and leaves other reports alone (QA-Y0.1.0-003).
     */
    public function test_anonymise_user(): void {
        $user = $this->getDataGenerator()->create_user();
        $created = report::create(
            $this->report_data(['contactemail' => 'pat@example.org', 'contactname' => 'Pat']),
            (int) $user->id
        );
        $done = report::create($this->report_data(), (int) $user->id);
        report::update((int) $done->id, report::STATUS_RESOLVED, '', false, 2);
        $other = report::create($this->report_data(['contactemail' => 'kim@example.org']), 0);
        report::update((int) $other->id, report::STATUS_INPROGRESS, '', false, (int) $user->id);
        report::anonymise_user((int) $user->id);
        $record = report::get((int) $created->id);
        $this->assertSame(0, (int) $record->userid);
        $this->assertNull($record->contactemail);
        $this->assertNull($record->contactname);
        $this->assertSame(report::DESCRIPTION_REMOVED, $record->description);
        $this->assertSame(get_string('descriptionremoved', 'local_ltqa11y'), report::description_text($record));
        $this->assertSame('/course/view.php?id=2', substr((string) $record->url, -strlen('/course/view.php?id=2')));
        $this->assertNull(report::get((int) $done->id));
        $this->assertSame('The video has no captions.', report::get((int) $other->id)->description);
        $this->assertSame(0, (int) report::get((int) $other->id)->usermodified);
        $this->assertSame('kim@example.org', report::get((int) $other->id)->contactemail);
    }

    /**
     * The list filters by status and pages.
     */
    public function test_search(): void {
        $first = report::create($this->report_data(), 0);
        report::create($this->report_data(), 0);
        report::update((int) $first->id, report::STATUS_RESOLVED, '', false, 2);
        $this->assertSame(1, report::search('open', 0, 50)['total']);
        $this->assertSame(1, report::search(report::STATUS_RESOLVED, 0, 50)['total']);
        $this->assertSame(2, report::search('', 0, 50)['total']);
        $this->assertCount(1, report::search('', 1, 1)['items']);
    }

    /**
     * An address without account gets at most one confirmation of receipt per day, and the e-mail header never
     * carries the name entered in the form (QA-Y0.1.0-002).
     */
    public function test_confirmation_mail_limit(): void {
        $this->mock_clock_with_frozen(1_800_000_000);
        $this->redirectMessages();
        $mails = $this->redirectEmails();
        $data = ['contactemail' => 'Victim@Example.org', 'contactname' => 'Click https://spam.example now'];
        report::create($this->report_data($data), 0);
        $sent = array_values(array_filter($mails->get_messages(), fn($m): bool => $m->to === 'Victim@Example.org'));
        $this->assertCount(1, $sent);
        $this->assertStringNotContainsString('spam.example', (string) ($sent[0]->toname ?? ''));
        $this->assertStringNotContainsString('spam.example', $sent[0]->header);
        $this->assertStringNotContainsString('spam.example', $sent[0]->body);
        $mails->clear();

        $tovictim = fn(): array => array_filter(
            $mails->get_messages(),
            fn($m): bool => strcasecmp($m->to, 'victim@example.org') === 0
        );
        report::create($this->report_data(['contactemail' => 'victim@example.org']), 0);
        $this->assertCount(0, $tovictim());

        $this->mock_clock_with_frozen(1_800_000_000 + spam_guard::MAIL_WINDOW + 1);
        report::create($this->report_data(['contactemail' => 'victim@example.org']), 0);
        $this->assertCount(1, $tovictim());
    }

    /**
     * Above the site limit of reports without login, the persons responsible get one bundled message for the rest of
     * the hour instead of one per report; reports of logged-in persons are notified singly (QA-Y0.1.0-001).
     */
    public function test_bundled_notifications(): void {
        $this->mock_clock_with_frozen(1_800_000_000);
        $manager = $this->create_manager();
        set_config('ratelimitsite', 2, 'local_ltqa11y');
        $messages = $this->redirectMessages();
        $tomanager = fn(): array => array_values(array_filter(
            $messages->get_messages(),
            fn(\stdClass $m): bool => (int) $m->useridto === (int) $manager->id
        ));
        report::create($this->report_data(), 0);
        report::create($this->report_data(), 0);
        $this->assertCount(2, $tomanager());
        $this->assertTrue(spam_guard::site_limit_reached());
        $this->assertTrue(spam_guard::math_enabled(false));
        $this->assertFalse(spam_guard::math_enabled(true));

        report::create($this->report_data(), 0);
        report::create($this->report_data(), 0);
        $received = $tomanager();
        $this->assertCount(3, $received);
        $this->assertSame(get_string('message:many:subject', 'local_ltqa11y'), $received[2]->subject);
        $this->assertSame(4, report::search('', 0, 10)['total']);

        $user = $this->getDataGenerator()->create_user();
        report::create($this->report_data(), (int) $user->id);
        $this->assertCount(4, $tomanager());
    }

    /**
     * Above the site limit, the form sends no confirmation to addresses the sender chooses.
     *
     * @return void
     */
    public function test_no_confirmation_mail_above_site_limit(): void {
        $this->mock_clock_with_frozen(1_800_000_000);
        set_config('ratelimitsite', 2, 'local_ltqa11y');
        $this->redirectMessages();
        $mails = $this->redirectEmails();
        foreach (range(1, 4) as $i) {
            report::create($this->report_data(['contactemail' => "person{$i}@example.org"]), 0);
        }
        $to = array_column($mails->get_messages(), 'to');
        $this->assertContains('person2@example.org', $to);
        $this->assertNotContains('person3@example.org', $to);
        $this->assertNotContains('person4@example.org', $to);
    }
}
