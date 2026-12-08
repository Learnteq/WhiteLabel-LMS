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

namespace local_ltqplatform\local;

use local_ltqplatform\tests\platform_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/platform_testcase.php');

/**
 * Tests of the notices of the platform.
 *
 * @package    local_ltqplatform
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(notices::class)]
final class notices_test extends platform_testcase {
    /**
     * Store notices in the setting.
     *
     * @param array $notices Notices.
     * @return void
     */
    private function set_notices(array $notices): void {
        $this->force('notices', json_encode(['schemaVersion' => '1.0.0', 'notices' => $notices]));
    }

    /**
     * Valid notices with texts per language; invalid ones are reported and left out.
     */
    public function test_parse(): void {
        $parsed = notices::parse(json_encode(['schemaVersion' => '1.0.0', 'notices' => [
            ['id' => 'release-2027-03', 'date' => '2027-03-01', 'title' => ['de' => 'Neu', 'en' => 'New'],
                'body' => ['de' => 'Text', 'en' => 'Text'], 'url' => 'https://docs.example.org/x'],
            ['id' => 'plain', 'title' => 'Plain', 'body' => 'Body'],
            ['id' => 'plain', 'title' => 'Twice', 'body' => 'Body'],
            ['id' => 'Bad Id', 'title' => 'x'],
            ['id' => 'insecure', 'title' => 'x', 'url' => 'http://example.org'],
            ['id' => 'script', 'title' => 'x', 'url' => 'javascript:alert(1)'],
            ['id' => 'longtitle', 'title' => str_repeat('x', notices::MAX_TITLE + 1)],
            ['id' => 'audience', 'title' => 'x', 'audience' => 'students'],
            ['id' => 'date', 'title' => 'x', 'date' => 'tomorrow'],
        ]]));
        $this->assertSame(['release-2027-03', 'plain'], array_column($parsed['notices'], 'id'));
        $this->assertCount(7, $parsed['errors']);
        $this->assertSame('error_notices_json', notices::parse('[]')['errors'][0][0]);
        $this->assertSame('error_notices_schema', notices::parse('{"schemaVersion": "2.0.0", "notices": []}')['errors'][0][0]);
        $this->assertSame([], notices::parse('')['notices']);
    }

    /**
     * The text follows the language of the interface with fallbacks.
     */
    public function test_localised(): void {
        $this->assertSame('English', notices::localised(['de' => 'Deutsch', 'en' => 'English']));
        $this->assertSame('Deutsch', notices::localised(['de' => 'Deutsch']));
        $this->assertSame('Neutral', notices::localised(['' => 'Neutral']));
    }

    /**
     * Read states are stored per person as a preference and pruned to existing notices.
     */
    public function test_read_state(): void {
        $this->set_notices([
            ['id' => 'one', 'title' => 'One'],
            ['id' => 'two', 'title' => 'Two'],
        ]);
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertSame(2, notices::unread_count());
        notices::mark_read(['one', 'unknown']);
        $this->assertSame(['one'], notices::read_ids());
        $this->assertSame(1, notices::unread_count());
        $this->setUser($other);
        $this->assertSame(2, notices::unread_count());
        $this->setUser($user);
        $this->set_notices([['id' => 'two', 'title' => 'Two'], ['id' => 'three', 'title' => 'Three']]);
        notices::mark_read(['three']);
        $this->assertSame(['three'], notices::read_ids());
        notices::mark_read();
        $this->assertSame(0, notices::unread_count());
        $this->assertSame(['three', 'two'], notices::read_ids());
    }

    /**
     * The parsed notices are cached and parsed again after a change.
     */
    public function test_cache(): void {
        $this->set_notices([['id' => 'one', 'title' => 'One']]);
        $this->assertCount(1, notices::all());
        $this->set_notices([['id' => 'one', 'title' => 'One'], ['id' => 'two', 'title' => 'Two']]);
        $this->assertCount(2, notices::all());
        $this->force('notices', '');
        $this->assertSame([], notices::all());
    }

    /**
     * Ids with a dot can be marked as read one by one (QA-L0.1.0-005).
     */
    public function test_mark_read_id_with_dot(): void {
        $this->setAdminUser();
        $this->force('notices', json_encode(['schemaVersion' => '1.0.0', 'notices' => [
            ['id' => 'release-5.3', 'title' => 'Release', 'body' => 'Text'],
            ['id' => 'other', 'title' => 'Other', 'body' => 'Text'],
        ]]));
        $this->assertSame(2, notices::unread_count());
        $this->assertSame('release-5.3', notices::clean_id(' release-5.3 '));
        $this->assertNull(notices::clean_id('Release 5.3'));
        $this->assertNull(notices::clean_id('../x'));
        notices::mark_read([notices::clean_id('release-5.3')]);
        $this->assertSame(1, notices::unread_count());
        $this->assertSame(['release-5.3'], notices::read_ids());
    }
}
