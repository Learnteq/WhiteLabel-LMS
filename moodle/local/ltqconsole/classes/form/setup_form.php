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

namespace local_ltqconsole\form;

use local_ltqconsole\local\setup;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form of one step of the setup wizard (US-E14-001).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $index = (int) $this->_customdata['step'];
        $step = setup::STEPS[$index];
        $method = 'step_' . $step;
        $this->{$method}($mform);
        $mform->addElement('hidden', 'step', $index);
        $mform->setType('step', PARAM_INT);
        $label = $step === 'summary' ? 'setupfinish' : 'setupnext';
        $buttons = [
            $mform->createElement('submit', 'submitbutton', get_string($label, 'local_ltqconsole')),
            $mform->createElement('cancel', 'cancel', get_string('setuplater', 'local_ltqconsole')),
        ];
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * Step 1: type of the organisation.
     *
     * @param \MoodleQuickForm $mform Form.
     */
    private function step_organisation(\MoodleQuickForm $mform): void {
        $options = ['' => get_string('choosedots')];
        foreach (array_keys(setup::ORGTYPES) as $type) {
            $options[$type] = get_string('setuporg:' . $type, 'local_ltqconsole');
        }
        $mform->addElement('select', 'orgtype', get_string('setuporgtype', 'local_ltqconsole'), $options);
        $mform->addRule('orgtype', get_string('required'), 'required');
    }

    /**
     * Step 2: name of the site, brand colour and theme.
     *
     * @param \MoodleQuickForm $mform Form.
     */
    private function step_branding(\MoodleQuickForm $mform): void {
        foreach (['fullname' => 'fullsitename', 'shortname' => 'shortsitename'] as $name => $label) {
            $mform->addElement('text', $name, get_string($label));
            $mform->setType($name, PARAM_TEXT);
            $mform->addRule($name, get_string('required'), 'required');
        }
        if (setup::has_theme()) {
            $mform->addElement('text', 'brandcolour', get_string('setupbrandcolour', 'local_ltqconsole'));
            $mform->setType('brandcolour', PARAM_TEXT);
            $mform->addElement('advcheckbox', 'usetheme', get_string('setupusetheme', 'local_ltqconsole'));
            $this->link('/admin/settings.php', ['section' => 'themesettingltq'], 'setuplogo');
        }
    }

    /**
     * Step 3: default language.
     *
     * @param \MoodleQuickForm $mform Form.
     */
    private function step_language(\MoodleQuickForm $mform): void {
        $mform->addElement('select', 'lang', get_string('setuplanguage', 'local_ltqconsole'),
            get_string_manager()->get_list_of_translations());
        $this->link('/admin/tool/langimport/index.php', [], 'setuplangpacks');
    }

    /**
     * Step 4: accounts and login.
     *
     * @param \MoodleQuickForm $mform Form.
     */
    private function step_login(\MoodleQuickForm $mform): void {
        $mform->addElement('advcheckbox', 'selfregistration', get_string('setupselfregistration', 'local_ltqconsole'));
        $mform->addElement('static', 'selfregistrationinfo', '', get_string('setupselfregistration_desc', 'local_ltqconsole'));
        $this->link('/admin/settings.php', ['section' => 'manageauths'], 'setupauthsettings');
    }

    /**
     * Step 5: modules of the suite.
     *
     * @param \MoodleQuickForm $mform Form.
     */
    private function step_modules(\MoodleQuickForm $mform): void {
        $modules = setup::modules();
        if (!$modules) {
            $mform->addElement('static', 'nomodules', '', get_string('setupnomodules', 'local_ltqconsole'));
        }
        foreach ($modules as $key => $declaration) {
            $mform->addElement('advcheckbox', setup::module_element($key), s($declaration->get_title()));
        }
    }

    /**
     * Step 6: starter site.
     *
     * @param \MoodleQuickForm $mform Form.
     */
    private function step_starter(\MoodleQuickForm $mform): void {
        if (!setup::has_builder()) {
            $mform->addElement('static', 'nobuilder', '', get_string('setupnobuilder', 'local_ltqconsole'));
            return;
        }
        if (\local_ltqbuilder\local\starter\installer::installed() !== null) {
            $mform->addElement('static', 'installed', '', get_string('setupstarterinstalled', 'local_ltqconsole'));
            return;
        }
        $options = ['' => get_string('setupnostarter', 'local_ltqconsole')];
        foreach (\local_ltqbuilder\local\starter\package::all() as $key => $package) {
            $options[$key] = s(\local_ltqbuilder\local\starter\package::text($package->manifest->title));
        }
        $mform->addElement('select', 'starter', get_string('setupstarter', 'local_ltqconsole'), $options);
    }

    /**
     * Step 7: summary of the stored values.
     *
     * @param \MoodleQuickForm $mform Form.
     */
    private function step_summary(\MoodleQuickForm $mform): void {
        global $SITE;
        $orgtype = setup::values('organisation')['orgtype'];
        $languages = get_string_manager()->get_list_of_translations();
        $lang = setup::values('language')['lang'];
        $enabled = [];
        foreach (setup::modules() as $key => $declaration) {
            if (setup::values('modules')[setup::module_element($key)]) {
                $enabled[] = $declaration->get_title();
            }
        }
        $rows = [
            'organisation' => isset(setup::ORGTYPES[$orgtype]) ? get_string('setuporg:' . $orgtype, 'local_ltqconsole') : '',
            'branding' => format_string($SITE->fullname, true, ['escape' => false]),
            'language' => $languages[$lang] ?? $lang,
            'login' => get_string(setup::values('login')['selfregistration'] ? 'yes' : 'no'),
            'modules' => implode(', ', $enabled),
        ];
        foreach ($rows as $step => $value) {
            $mform->addElement('static', 'summary_' . $step, get_string('setupstep:' . $step, 'local_ltqconsole'), s($value));
        }
    }

    /**
     * Link to a page of the core for details the wizard does not cover. Opens in the same window; the wizard
     * continues with this step afterwards.
     *
     * @param string $path Path.
     * @param array $params Parameters.
     * @param string $label Language string of this plugin.
     */
    private function link(string $path, array $params, string $label): void {
        $this->_form->addElement('static', $label, '', \html_writer::link(
            new \moodle_url($path, $params),
            get_string($label, 'local_ltqconsole')
        ));
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!empty($data['brandcolour']) && setup::has_theme()) {
            $setting = new \theme_ltq\admin\setting_brandcolour('theme_ltq/brandcolour', '', '', '');
            $error = $setting->check($data['brandcolour']);
            if ($error !== '') {
                $errors['brandcolour'] = s($error);
            }
        }
        return $errors;
    }
}
