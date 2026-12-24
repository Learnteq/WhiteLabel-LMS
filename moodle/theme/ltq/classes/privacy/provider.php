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

namespace theme_ltq\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use theme_ltq\local\announcement;
use theme_ltq\local\appearance;
use theme_ltq\local\colour_mode;
use theme_ltq\local\compat;

/**
 * Privacy provider of theme_ltq.
 *
 * The theme stores the colour mode as a user preference (theme_ltq_colourmode for its own layer, that is on 5.1 and 5.2
 * and on 5.3 while the core colour mode is switched off; otherwise the core preference theme_boost_colourmode, which
 * Boost reports). For visitors who are not logged in it stores the same value
 * in a technically necessary cookie without tracking (US-E12-003 AK7).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe the stored data.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference(compat::OWN_COLOUR_PREFERENCE, 'privacy:metadata:preference:colourmode');
        $collection->add_user_preference(appearance::PREF_FONTSCALE, 'privacy:metadata:preference:fontscale');
        $collection->add_user_preference(appearance::PREF_READABLEFONT, 'privacy:metadata:preference:readablefont');
        $collection->add_user_preference(appearance::PREF_MOTION, 'privacy:metadata:preference:motion');
        $collection->add_user_preference(announcement::PREFERENCE_PREFIX, 'privacy:metadata:preference:announcement');
        return $collection;
    }

    /**
     * Export the preferences of the theme: text size, font, motion and the colour mode of the own layer.
     *
     * @param int $userid The user id.
     */
    public static function export_user_preferences(int $userid) {
        $keys = [
            appearance::PREF_FONTSCALE => 'fontscale',
            appearance::PREF_READABLEFONT => 'readablefont',
            appearance::PREF_MOTION => 'motion',
        ];
        foreach ($keys as $preference => $key) {
            $value = get_user_preferences($preference, null, $userid);
            if (appearance::is_valid($preference, $value)) {
                writer::export_user_preference(
                    'theme_ltq',
                    $preference,
                    $value,
                    get_string('privacy:preference:' . $key, 'theme_ltq', appearance::label($preference, $value))
                );
            }
        }
        foreach (get_user_preferences(null, null, $userid) as $name => $value) {
            if (!str_starts_with($name, announcement::PREFERENCE_PREFIX)) {
                continue;
            }
            $courseid = substr($name, strlen(announcement::PREFERENCE_PREFIX));
            writer::export_user_preference(
                'theme_ltq',
                $name,
                $value,
                get_string('privacy:preference:announcement', 'theme_ltq', $courseid)
            );
        }
        $mode = get_user_preferences(compat::OWN_COLOUR_PREFERENCE, null, $userid);
        if (!colour_mode::is_valid($mode)) {
            return;
        }
        writer::export_user_preference(
            'theme_ltq',
            compat::OWN_COLOUR_PREFERENCE,
            $mode,
            get_string('privacy:preference:colourmode', 'theme_ltq', get_string('colourmode:' . $mode, 'theme_ltq'))
        );
    }
}
