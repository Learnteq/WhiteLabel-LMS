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

namespace local_ltqbuilder\form;

use local_ltqbuilder\builder_setup;
use local_ltqbuilder\local\page_manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of the media form of the editor (working area of the page, File API).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(media_form::class)]
final class media_form_test extends \advanced_testcase {
    use builder_setup;

    /**
     * Submit the form with one uploaded image.
     *
     * @param int $pageid Page id.
     * @return media_form
     * @throws \moodle_exception If the person may not upload.
     */
    private function submit(int $pageid): media_form {
        global $USER;
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string(
            ['contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user', 'filearea' => 'draft', 'itemid' => $draftid, 'filepath' => '/', 'filename' => 'team.png'],
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
        $data = media_form::mock_ajax_submit(['pageid' => $pageid, 'media_filemanager' => $draftid]);
        return new media_form(null, null, 'post', '', [], true, $data, true);
    }

    public function test_upload_needs_the_edit_lock(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->use_hooks();
        $this->enable_builder();
        $page = $this->create_frontpage();
        $pageid = (int) $page->get('id');

        // Another person holds the lock.
        $other = $this->getDataGenerator()->create_user();
        page_manager::acquire_lock($page, (int) $other->id);
        try {
            $this->submit($pageid);
            $this->fail('Upload without the lock.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locked', $e->errorcode);
        }
        page_manager::release_lock($page, (int) $other->id);

        // Without any lock.
        try {
            $this->submit($pageid);
            $this->fail('Upload without the lock.');
        } catch (\moodle_exception $e) {
            $this->assertSame('locknotheld', $e->errorcode);
        }

        // With the lock the files land in the working area.
        page_manager::acquire_lock($page, (int) get_admin()->id);
        $files = $this->submit($pageid)->process_dynamic_submission();
        $this->assertSame(['team.png'], array_column($files, 'filename'));
        $this->assertTrue(get_file_storage()->file_exists(
            \context_system::instance()->id,
            'local_ltqbuilder',
            'media',
            $pageid,
            '/',
            'team.png'
        ));
    }
}
