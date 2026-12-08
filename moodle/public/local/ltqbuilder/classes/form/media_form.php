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

use local_ltqbuilder\local\media;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\persistent\page;

/**
 * Modal form of the editor to manage the media of a page (working area media, File API).
 *
 * Uploading changes only the working area. Revisions show immutable copies that saving a draft creates, so a new or
 * replaced file never changes a saved revision (QA-B0.1.0-011). The person must hold the edit lock.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class media_form extends \core_form\dynamic_form {
    /** @var page|null Page of the form. */
    private ?page $page = null;

    /**
     * Page of the submitted form.
     *
     * @return page
     */
    private function get_builder_page(): page {
        if ($this->page === null) {
            $this->page = page_manager::get_page($this->optional_param('pageid', 0, PARAM_INT));
        }
        return $this->page;
    }

    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'pageid');
        $mform->setType('pageid', PARAM_INT);
        $mform->addElement(
            'filemanager',
            'media_filemanager',
            get_string('media', 'local_ltqbuilder'),
            null,
            document_form::media_options()
        );
        $mform->addHelpButton('media_filemanager', 'media', 'local_ltqbuilder');
    }

    /**
     * Context of the page.
     *
     * @return \context
     */
    protected function get_context_for_dynamic_submission(): \context {
        return $this->get_builder_page()->get_context();
    }

    /**
     * Require the edit capability, the feature flag and the edit lock of the person.
     *
     * @return void
     */
    protected function check_access_for_dynamic_submission(): void {
        global $USER;
        $page = $this->get_builder_page();
        require_capability('local/ltqbuilder:edit', $page->get_context());
        \local_ltqbuilder\local\feature::require_enabled($page->get_context());
        $lock = page_manager::get_lock($page);
        if ($lock === null || (int) $lock->get('userid') !== (int) $USER->id) {
            throw $lock !== null ? page_manager::locked_exception($lock) : new \moodle_exception('locknotheld', 'local_ltqbuilder');
        }
    }

    /**
     * Store the files in the working area.
     *
     * @return array Files of the working area, see media::list_working().
     */
    public function process_dynamic_submission() {
        $page = $this->get_builder_page();
        $data = file_postupdate_standard_filemanager(
            $this->get_data(),
            'media',
            document_form::media_options(),
            $page->get_context(),
            'local_ltqbuilder',
            media::FILEAREA,
            (int) $page->get('id')
        );
        unset($data);
        return (new media($page->get_context(), (int) $page->get('id')))->list_working();
    }

    /**
     * Load the files of the working area.
     *
     * @return void
     */
    public function set_data_for_dynamic_submission(): void {
        $page = $this->get_builder_page();
        $data = file_prepare_standard_filemanager(
            (object) ['pageid' => (int) $page->get('id')],
            'media',
            document_form::media_options(),
            $page->get_context(),
            'local_ltqbuilder',
            media::FILEAREA,
            (int) $page->get('id')
        );
        $this->set_data($data);
    }

    /**
     * Address of the editor.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/ltqbuilder/editor.php', ['id' => (int) $this->get_builder_page()->get('id')]);
    }
}
