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

namespace local_ltqtemplates\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ltqtemplates\local\access;
use local_ltqtemplates\local\publisher;
use local_ltqtemplates\local\repository;

/**
 * Form for the data of a template: "Publish as template" (mode publish, creates a version) and "Edit template" in the
 * library (mode edit, no new version) (US-E05-002 AK1).
 *
 * The categories are a normal multiple selection (no autocomplete) with the categories the person can release for and
 * the current releases of the template (QA-T0.1.0-001). The preview image uses the file manager of the core and needs
 * an alternative text unless it is marked as decorative.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class template_form extends \moodleform {
    /**
     * Form definition. Custom data: mode (publish or edit), template (existing template or null), currentcategories
     * (category ids of the current releases) and lockedcontent (names of locked backup settings, mode publish).
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $mode = $this->_customdata['mode'];
        $template = $this->_customdata['template'] ?? null;
        $current = $this->_customdata['currentcategories'] ?? [];
        $lockedcontent = $this->_customdata['lockedcontent'] ?? [];

        if ($mode === 'publish' && $lockedcontent) {
            $mform->addElement('html', \html_writer::div(get_string(
                'lockedcontent',
                'local_ltqtemplates',
                s(implode(', ', $lockedcontent))
            ), 'alert alert-warning', ['id' => 'local-ltqtemplates-lockedcontent']));
        }
        if ($mode === 'publish' && $template) {
            $mform->addElement('html', \html_writer::div(get_string('newversioninfo', 'local_ltqtemplates', (object) [
                'name' => format_string($template->name, true, ['context' => \context_system::instance()]),
                'version' => (int) $template->currentversion + 1,
            ]), 'alert alert-info', ['id' => 'local-ltqtemplates-versioninfo']));
        }

        $mform->addElement('text', 'name', get_string('templatename', 'local_ltqtemplates'), ['maxlength' => 255, 'size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('required'), 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement(
            'textarea',
            'description',
            get_string('templatedescription', 'local_ltqtemplates'),
            ['rows' => 4, 'cols' => 60]
        );
        $mform->setType('description', PARAM_TEXT);
        $mform->addHelpButton('description', 'templatedescription', 'local_ltqtemplates');

        $mform->addElement(
            'filemanager',
            'preview',
            get_string('previewimage', 'local_ltqtemplates'),
            null,
            publisher::preview_options()
        );
        $mform->addElement('text', 'previewalt', get_string('previewalt', 'local_ltqtemplates'), ['maxlength' => 255,
            'size' => 50]);
        $mform->setType('previewalt', PARAM_TEXT);
        $mform->addHelpButton('previewalt', 'previewalt', 'local_ltqtemplates');
        $mform->addElement(
            'advcheckbox',
            'previewdecorative',
            get_string('previewdecorative', 'local_ltqtemplates'),
            get_string('previewdecorative_label', 'local_ltqtemplates')
        );

        $categories = access::category_options($current);
        if ($categories) {
            $select = $mform->addElement(
                'select',
                'categoryids',
                get_string('targetcategories', 'local_ltqtemplates'),
                $categories,
                ['size' => min(10, max(4, count($categories)))]
            );
            $select->setMultiple(true);
            $mform->addHelpButton('categoryids', 'targetcategories', 'local_ltqtemplates');
            $mform->addElement(
                'advcheckbox',
                'includesub',
                get_string('includesub', 'local_ltqtemplates'),
                get_string('includesub_label', 'local_ltqtemplates')
            );
            $mform->setDefault('includesub', 1);
        } else {
            $mform->addElement(
                'static',
                'norelease',
                get_string('targetcategories', 'local_ltqtemplates'),
                get_string('noreleaseright', 'local_ltqtemplates')
            );
        }

        $statuses = [];
        if ($categories) {
            $statuses[repository::PUBLISHED] = get_string('status_published', 'local_ltqtemplates');
        }
        $statuses[repository::DRAFT] = get_string('status_draft', 'local_ltqtemplates');
        if ($mode === 'edit') {
            $statuses[repository::RETIRED] = get_string('status_retired', 'local_ltqtemplates');
        }
        $mform->addElement('select', 'status', get_string('status', 'local_ltqtemplates'), $statuses);
        $mform->addHelpButton('status', 'status', 'local_ltqtemplates');

        if ($mode === 'publish') {
            $mform->addElement(
                'textarea',
                'changelog',
                get_string('changelog', 'local_ltqtemplates'),
                ['rows' => 3, 'cols' => 60]
            );
            $mform->setType('changelog', PARAM_TEXT);
        }

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $this->add_action_buttons(true, $mode === 'publish'
            ? get_string('publish', 'local_ltqtemplates') : get_string('savechanges'));
    }

    /**
     * Validation: the preview image needs an alternative text unless it is decorative; a released template needs at
     * least one category; added or removed categories and a release need the right to release in the categories
     * (QA-T0.1.0-001).
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        global $USER;
        $errors = parent::validation($data, $files);
        if (trim((string) ($data['name'] ?? '')) === '') {
            $errors['name'] = get_string('required');
        }
        $status = (string) ($data['status'] ?? repository::DRAFT);
        $new = array_map('intval', (array) ($data['categoryids'] ?? []));
        $old = array_map('intval', $this->_customdata['currentcategories'] ?? []);
        if ($status === repository::PUBLISHED && !$new) {
            $errors['categoryids'] = get_string('required');
        } else if (!access::can_release_change($old, $new, repository::DRAFT)) {
            $errors['categoryids'] = get_string('categorynotallowed', 'local_ltqtemplates');
        } else if ($status === repository::PUBLISHED && !access::can_release_all($new)) {
            $errors['status'] = get_string('releasenotallowed', 'local_ltqtemplates');
        }
        $draftid = (int) ($data['preview'] ?? 0);
        $hasimage = false;
        if ($draftid) {
            $usercontext = \context_user::instance($USER->id);
            $hasimage = !empty(get_file_storage()->get_area_files($usercontext->id, 'user', 'draft', $draftid, 'id', false));
        }
        if ($hasimage && empty($data['previewdecorative']) && trim((string) ($data['previewalt'] ?? '')) === '') {
            $errors['previewalt'] = get_string('previewaltrequired', 'local_ltqtemplates');
        }
        return $errors;
    }
}
