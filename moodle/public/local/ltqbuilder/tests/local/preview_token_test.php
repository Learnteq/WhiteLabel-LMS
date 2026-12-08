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

namespace local_ltqbuilder\local;

/**
 * Tests of the preview tokens (requirement N5).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(preview_token::class)]
final class preview_token_test extends \advanced_testcase {
    public function test_create_and_verify(): void {
        $this->resetAfterTest();
        $now = time();
        $token = preview_token::create(5, 7, 3, $now);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $token);
        $payload = preview_token::verify($token, $now);
        $this->assertSame(['page' => 5, 'revision' => 7, 'user' => 3, 'expires' => $now + preview_token::LIFETIME], $payload);
        $this->assertNotSame($token, preview_token::create(5, 7, 3, $now), 'Tokens are not predictable.');
        $this->assertStringContainsString('/local/ltqbuilder/preview.php?token=', preview_token::url($token)->out(false));
    }

    /**
     * The person of the token is checked on every use (QA-B0.1.0-018).
     */
    public function test_authorise_checks_the_person(): void {
        $this->resetAfterTest();
        $context = \context_system::instance();
        $page = new \local_ltqbuilder\persistent\page(0, (object) ['uuid' => \core\uuid::generate(), 'contextid' => $context->id,
            'kind' => 'frontpage', 'slug' => '', 'lang' => '', 'visibility' => 'public', 'provenance' => 'human']);
        $page->create();
        $editor = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('local/ltqbuilder:edit', CAP_ALLOW, $roleid, $context->id);
        role_assign($roleid, $editor->id, $context->id);
        $token = fn(int $userid, int $pageid = 0) => preview_token::verify(
            preview_token::create($pageid ?: (int) $page->get('id'), 1, $userid)
        );

        $this->assertTrue(preview_token::authorise($token((int) $editor->id), $page));
        $this->assertFalse(preview_token::authorise(null, $page));
        $this->assertFalse(preview_token::authorise($token((int) $editor->id, (int) $page->get('id') + 1), $page), 'Other page.');
        $this->assertFalse(preview_token::authorise($token((int) $this->getDataGenerator()->create_user()->id), $page));

        // Withdrawn capability.
        role_unassign($roleid, $editor->id, $context->id);
        $this->assertFalse(preview_token::authorise($token((int) $editor->id), $page));
        role_assign($roleid, $editor->id, $context->id);

        // Suspended and deleted people.
        $payload = $token((int) $editor->id);
        $this->assertTrue(preview_token::authorise($payload, $page));
        global $DB;
        $DB->set_field('user', 'suspended', 1, ['id' => $editor->id]);
        $this->assertFalse(preview_token::authorise($payload, $page));
        $DB->set_field('user', 'suspended', 0, ['id' => $editor->id]);
        delete_user($DB->get_record('user', ['id' => $editor->id]));
        $this->assertFalse(preview_token::authorise($payload, $page));
    }

    public function test_expired_and_tampered_tokens(): void {
        $this->resetAfterTest();
        $now = time();
        $token = preview_token::create(5, 7, 3, $now);
        $this->assertNull(preview_token::verify($token, $now + preview_token::LIFETIME + 1));
        [$payload, $signature] = explode('.', $token);
        $other = explode('.', preview_token::create(6, 7, 3, $now));
        $this->assertNull(preview_token::verify($other[0] . '.' . $signature, $now), 'Signature of another payload.');
        $this->assertNull(preview_token::verify($payload . '.' . strrev($signature), $now));
        $this->assertNull(preview_token::verify('', $now));
        $this->assertNull(preview_token::verify('a.b.c', $now));
        set_config('previewsecret', str_repeat('x', 64), 'local_ltqbuilder');
        $this->assertNull(preview_token::verify($token, $now), 'A new secret invalidates all tokens.');
    }
}
