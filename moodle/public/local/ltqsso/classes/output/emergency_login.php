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

namespace local_ltqsso\output;

/**
 * Login form of the core for the emergency access (US-E01-002 AK2).
 *
 * The class takes the renderable of the core login page and only switches the manual login form on. The form posts to
 * /login/index.php of the core as usual, so login token, lockout, logging and the multi-factor authentication of the
 * core apply unchanged. The template is core/loginform, including overrides of the theme. Values that the renderer of
 * the core adds before rendering (logo, site name, formatted error) are added here when the export of the core does
 * not contain them yet.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class emergency_login extends \core_auth\output\login implements \core\output\named_templatable {
    /**
     * Data for the template with the manual login form switched on.
     *
     * @param \renderer_base $output Renderer.
     * @return \stdClass
     */
    public function export_for_template(\renderer_base $output) {
        global $SITE;
        $data = parent::export_for_template($output);
        $data->showloginform = true;
        if (!property_exists($data, 'errorformatted')) {
            $data->errorformatted = $output->error_text($data->error ?? '');
        }
        if (!property_exists($data, 'logourl')) {
            $logourl = $output->get_logo_url();
            $data->logourl = $logourl ? $logourl->out(false) : null;
        }
        if (!property_exists($data, 'sitename')) {
            $data->sitename = format_string(
                $SITE->fullname,
                true,
                ['context' => \context_course::instance(SITEID), 'escape' => false]
            );
        }
        return $data;
    }

    /**
     * Template of the core login form.
     *
     * @param \renderer_base $renderer Renderer.
     * @return string
     */
    public function get_template_name(\renderer_base $renderer): string {
        return 'core/loginform';
    }
}
