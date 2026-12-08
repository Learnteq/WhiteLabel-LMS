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

use local_ltqtemplates\local\repository;

/**
 * Form "Create course from template": template, course name and category in one form (US-E05-001 AK1).
 *
 * The templates are radio buttons in a group with a legend, each with name, description, size and an optional preview
 * image. Only templates released for one of the target categories of the person are offered; the validation checks
 * the pair of template and category.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class create_form extends \moodleform {
    /**
     * Form definition. Custom data: templates (available templates with targets), categories (id to name),
     * previews (stored files indexed by template id).
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $templates = $this->_customdata['templates'];
        $categories = $this->_customdata['categories'];
        $previews = $this->_customdata['previews'];
        $system = \context_system::instance();

        $radios = [];
        foreach ($templates as $template) {
            $image = '';
            if (isset($previews[$template->id])) {
                $image = \html_writer::empty_tag('img', [
                    'src' => repository::preview_url($previews[$template->id])->out(false),
                    'alt' => (string) ($template->previewalt ?? ''),
                    'class' => 'local-ltqtemplates-card-image',
                    'width' => 160,
                    'height' => 90,
                ]);
            }
            $text = \html_writer::span(
                format_string($template->name, true, ['context' => $system]),
                'local-ltqtemplates-card-title'
            )
                . \html_writer::span(s(shorten_text((string) $template->description, 240)), 'local-ltqtemplates-card-desc')
                . \html_writer::span(get_string('templatesize', 'local_ltqtemplates', (object) [
                    'sections' => (int) $template->sectioncount,
                    'activities' => (int) $template->activitycount,
                    'version' => (int) $template->currentversion,
                ]), 'local-ltqtemplates-card-meta');
            $radios[] = $mform->createElement(
                'radio',
                'template',
                '',
                $image . $text,
                (int) $template->id,
                ['class' => 'local-ltqtemplates-card-input']
            );
        }
        $mform->addGroup(
            $radios,
            'templategroup',
            get_string('template', 'local_ltqtemplates'),
            '',
            false,
            ['class' => 'local-ltqtemplates-cards']
        );
        $mform->setType('template', PARAM_INT);

        $mform->addElement('text', 'fullname', get_string('fullnamecourse'), ['maxlength' => 254, 'size' => 50]);
        $mform->setType('fullname', PARAM_TEXT);
        $mform->addRule('fullname', get_string('missingfullname'), 'required', null, 'client');
        $mform->addRule('fullname', get_string('maximumchars', '', 254), 'maxlength', 254, 'client');

        $mform->addElement('text', 'shortname', get_string('shortnamecourse'), ['maxlength' => 100, 'size' => 20]);
        $mform->setType('shortname', PARAM_TEXT);
        $mform->addHelpButton('shortname', 'shortnameoptional', 'local_ltqtemplates');
        $mform->addRule('shortname', get_string('maximumchars', '', 100), 'maxlength', 100, 'client');

        $mform->addElement('select', 'category', get_string('coursecategory'), $categories);
        $mform->setType('category', PARAM_INT);

        $this->add_action_buttons(true, get_string('createcourse', 'local_ltqtemplates'));
    }

    /**
     * Validation: a template is chosen, released for the category, and the short name is free.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);
        $templates = $this->_customdata['templates'];
        $templateid = (int) ($data['template'] ?? 0);
        $categoryid = (int) ($data['category'] ?? 0);
        if (!$templateid || !isset($templates[$templateid])) {
            $errors['templategroup'] = get_string('choosetemplate', 'local_ltqtemplates');
        } else if (!in_array($categoryid, $templates[$templateid]->targets, true)) {
            $errors['category'] = get_string('templatenotforcategory', 'local_ltqtemplates');
        }
        if (trim((string) ($data['fullname'] ?? '')) === '') {
            $errors['fullname'] = get_string('missingfullname');
        }
        $shortname = trim((string) ($data['shortname'] ?? ''));
        if ($shortname !== '' && $DB->record_exists('course', ['shortname' => $shortname])) {
            $errors['shortname'] = get_string('shortnametaken', '', s($shortname));
        }
        return $errors;
    }
}
