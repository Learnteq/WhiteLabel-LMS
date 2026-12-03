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

namespace theme_ltq\local;

/**
 * Flat primary navigation (US-E02-004 AK1, package 2e).
 *
 * Works on the primary navigation view of the core through the hook core\hook\navigation\primary_extend, which
 * exists on all supported branches; the templates core/moremenu and theme_boost/primary-drawer-mobile and, from 5.3,
 * the React navigation of the core render the result unchanged. With at most five entries no "More" menu is needed
 * at 1280 px.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class primary_navigation {
    /** @var string Key of the help entry. */
    public const HELP = 'ltqhelp';

    /** @var string Default of $CFG->docroot: the public documentation of Moodle, not a help of the platform. */
    public const DEFAULT_DOCROOT = 'https://docs.moodle.org';

    /**
     * Whether the flat primary navigation is switched on (setting flatprimarynav, default on).
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        $value = get_config('theme_ltq', 'flatprimarynav');
        return $value === false || (bool) $value;
    }

    /**
     * Target of the help entry: the setting helpurl, else a documentation that the site set on purpose, else none.
     *
     * The default docroot of the core (docs.moodle.org) is no help of the white-label platform, so it does not create
     * an entry (QA-TH0.3.0-016). local_ltqconsole has no help target of its own yet; when it gets one, it can be
     * added here through feature detection.
     *
     * @return \moodle_url|null
     */
    public static function help_url(): ?\moodle_url {
        global $CFG;
        $url = trim((string) get_config('theme_ltq', 'helpurl'));
        if ($url !== '') {
            return new \moodle_url(clean_param($url, PARAM_URL));
        }
        $docroot = rtrim(trim((string) ($CFG->docroot ?? '')), '/');
        if ($docroot !== '' && strcasecmp($docroot, self::DEFAULT_DOCROOT) !== 0) {
            return new \moodle_url(get_docs_url(''));
        }
        return null;
    }

    /**
     * Reduce the primary navigation to Start, My courses, Calendar, Messages and Help.
     *
     * People who are not logged in and guests keep the navigation of the core.
     *
     * @param \navigation_node $view Primary navigation view of the core.
     * @return void
     */
    public static function flatten(\navigation_node $view): void {
        global $CFG;
        if (!isloggedin() || isguestuser()) {
            return;
        }
        $home = $view->get('home') ?: null;
        $dashboard = $view->get('myhome') ?: null;
        if ($home && $dashboard) {
            // One entry for both: the home page of the person.
            if ((int) get_home_page() === HOMEPAGE_MY) {
                $home->remove();
                $start = $dashboard;
            } else {
                $dashboard->remove();
                $start = $home;
            }
        } else {
            // The site may switch off one of them (from 5.3: enablemyhome); the other one is the start.
            $start = $home ?? $dashboard;
        }
        if ($start) {
            $start->text = get_string('nav:start', 'theme_ltq');
        }

        $entries = [];
        if (!$view->get('calendar')) {
            $entries[] = \navigation_node::create(
                get_string('calendar', 'calendar'),
                new \moodle_url('/calendar/view.php', ['view' => 'month']),
                \navigation_node::TYPE_ROOTNODE,
                null,
                'calendar'
            );
        }
        if (!empty($CFG->messaging)) {
            $entries[] = \navigation_node::create(
                get_string('messages', 'message'),
                new \moodle_url('/message/index.php'),
                \navigation_node::TYPE_ROOTNODE,
                null,
                'messages'
            );
        }
        $help = self::help_url();
        if ($help !== null) {
            $entries[] = \navigation_node::create(
                get_string('nav:help', 'theme_ltq'),
                $help,
                \navigation_node::TYPE_ROOTNODE,
                null,
                self::HELP
            );
        }
        $before = $view->get('siteadminnode') ? 'siteadminnode' : null;
        foreach ($entries as $entry) {
            $view->add_node($entry, $before);
        }
    }
}
