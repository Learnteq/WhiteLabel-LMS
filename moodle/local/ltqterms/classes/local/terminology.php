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

namespace local_ltqterms\local;

/**
 * Activates and removes terminology sets (US-E15-006). The texts go into the local language pack of the core; the
 * table local_ltqterms_owned remembers which strings the plugin wrote, so that it removes only its own.
 *
 * @package    local_ltqterms
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class terminology {
    /** @var string Table of the strings the plugin has customised. */
    public const TABLE = 'local_ltqterms_owned';

    /** @var string The customisation is as the plugin wrote it. */
    public const STATE_ACTIVE = 'active';

    /** @var string Somebody changed the customisation after the plugin wrote it. */
    public const STATE_CHANGED = 'changed';

    /** @var string Somebody removed the customisation. */
    public const STATE_REMOVED = 'removed';

    /** @var string The core no longer has the string. */
    public const STATE_ORPHANED = 'orphaned';

    /**
     * Name of the active set.
     *
     * @return string|null Null without an active set.
     */
    public static function active(): ?string {
        $name = get_config('local_ltqterms', 'activeset');
        return is_string($name) && $name !== '' && isset(sets::all()[$name]) ? $name : null;
    }

    /**
     * Languages of the active set, as stored when it was activated.
     *
     * @return string[]
     */
    public static function active_languages(): array {
        $languages = (string) get_config('local_ltqterms', 'languages');
        return $languages === '' ? [] : explode(',', $languages);
    }

    /**
     * Languages of a set that are installed on the site. English is always installed.
     *
     * @param array $definition Definition of the set.
     * @return string[]
     */
    public static function installed_languages(array $definition): array {
        $installed = get_string_manager()->get_list_of_translations(true);
        return array_values(array_filter(
            array_keys($definition['strings']),
            static fn(string $lang): bool => $lang === 'en' || isset($installed[$lang])
        ));
    }

    /**
     * Activate a set: write its texts into the local language pack. An active set is removed first. A string that
     * already has a customisation of somebody else is left alone and reported as a conflict.
     *
     * @param string $name Name of the set.
     * @param string[]|null $langs Languages to write; null for the installed languages of the set.
     * @return array With the keys applied (number of strings), conflicts and missing (lists of entries with lang,
     *      component and stringid).
     */
    public static function apply(string $name, ?array $langs = null): array {
        global $DB;
        $definition = sets::get($name);
        self::remove();
        $langs = $langs ?? self::installed_languages($definition);
        $stringman = get_string_manager();
        $now = compat::now();
        $result = ['applied' => 0, 'conflicts' => [], 'missing' => []];

        foreach ($langs as $lang) {
            foreach ($definition['strings'][$lang] ?? [] as $component => $strings) {
                $english = $stringman->load_component_strings($component, 'en', true, true);
                $local = localpack::read($lang, $component);
                $written = [];
                foreach ($strings as $stringid => $text) {
                    $entry = ['lang' => $lang, 'component' => $component, 'stringid' => $stringid];
                    if (!array_key_exists($stringid, $english)) {
                        $result['missing'][] = $entry;
                        continue;
                    }
                    if (array_key_exists($stringid, $local)) {
                        $result['conflicts'][] = $entry;
                        continue;
                    }
                    $local[$stringid] = $text;
                    $written[$stringid] = $text;
                    $DB->insert_record(self::TABLE, [
                        'lang' => $lang,
                        'componentname' => $component,
                        'stringid' => $stringid,
                        'texthash' => sha1($text),
                        'timecreated' => $now,
                    ]);
                }
                if ($written) {
                    localpack::write($lang, $component, $local);
                    self::sync_customlang($lang, $component, $written);
                    $result['applied'] += count($written);
                }
            }
        }

        set_config('activeset', $name, 'local_ltqterms');
        set_config('languages', implode(',', $langs), 'local_ltqterms');
        $stringman->reset_caches();
        self::mark_reviewed();
        return $result;
    }

    /**
     * Remove the active set: delete the customisations the plugin wrote and that nobody changed since. Changed
     * customisations stay and belong to the administrator from now on.
     *
     * @return array With the keys removed and kept (numbers of strings).
     */
    public static function remove(): array {
        global $DB;
        $result = ['removed' => 0, 'kept' => 0];
        $groups = [];
        foreach ($DB->get_records(self::TABLE, null, 'lang, componentname, stringid') as $row) {
            $groups[$row->lang][$row->componentname][] = $row;
        }
        foreach ($groups as $lang => $components) {
            foreach ($components as $component => $rows) {
                $local = localpack::read($lang, $component);
                $deleted = [];
                foreach ($rows as $row) {
                    if (array_key_exists($row->stringid, $local) && sha1($local[$row->stringid]) === $row->texthash) {
                        unset($local[$row->stringid]);
                        $deleted[$row->stringid] = null;
                        $result['removed']++;
                    } else {
                        $result['kept']++;
                    }
                }
                if ($deleted) {
                    localpack::write($lang, $component, $local);
                    self::sync_customlang($lang, $component, $deleted);
                }
            }
        }
        $DB->delete_records(self::TABLE);
        foreach (['activeset', 'languages', 'baseline'] as $name) {
            unset_config($name, 'local_ltqterms');
        }
        if ($groups) {
            get_string_manager()->reset_caches();
        }
        return $result;
    }

    /**
     * Keep the working copy of the language customisation of the core in step, if an administrator has opened the
     * language there: without this, saving there would bring back the old state of the strings.
     *
     * @param string $lang Language code.
     * @param string $component Normalised name of the component.
     * @param array $texts String id to the new text, null for a removed customisation.
     * @return void
     */
    private static function sync_customlang(string $lang, string $component, array $texts): void {
        global $DB;
        if (!$DB->get_manager()->table_exists('tool_customlang')) {
            return;
        }
        $componentid = $DB->get_field('tool_customlang_components', 'id', ['name' => $component]);
        if (!$componentid) {
            return;
        }
        $now = compat::now();
        foreach ($texts as $stringid => $text) {
            $conditions = ['lang' => $lang, 'componentid' => $componentid, 'stringid' => $stringid];
            $row = $DB->get_record('tool_customlang', $conditions, 'id, modified');
            // An edit that is not saved to the language pack yet belongs to the person who made it.
            if ($row && empty($row->modified)) {
                $DB->update_record('tool_customlang', (object) ['id' => $row->id, 'local' => $text, 'timecustomized' => $now]);
            }
        }
    }

    /**
     * State of every string the plugin has customised.
     *
     * @return array[] Entries with lang, component, stringid, text (current customisation, empty when removed) and
     *      state (one of the STATE constants).
     */
    public static function status(): array {
        global $DB;
        $stringman = get_string_manager();
        $rows = [];
        $local = [];
        $english = [];
        foreach ($DB->get_records(self::TABLE, null, 'lang, componentname, stringid') as $row) {
            $key = $row->lang . '/' . $row->componentname;
            $local[$key] ??= localpack::read($row->lang, $row->componentname);
            $english[$row->componentname] ??= $stringman->load_component_strings($row->componentname, 'en', true, true);
            $text = $local[$key][$row->stringid] ?? null;
            if (!array_key_exists($row->stringid, $english[$row->componentname])) {
                $state = self::STATE_ORPHANED;
            } else if ($text === null) {
                $state = self::STATE_REMOVED;
            } else if (sha1($text) !== $row->texthash) {
                $state = self::STATE_CHANGED;
            } else {
                $state = self::STATE_ACTIVE;
            }
            $rows[] = [
                'lang' => $row->lang,
                'component' => $row->componentname,
                'stringid' => $row->stringid,
                'text' => (string) $text,
                'state' => $state,
            ];
        }
        return $rows;
    }

    /**
     * Strings of the active set the plugin could not write: the core does not have them, or somebody else has
     * customised them.
     *
     * @return array[] Entries with lang, component, stringid and reason (missing or conflict).
     */
    public static function skipped(): array {
        global $DB;
        $name = self::active();
        if ($name === null) {
            return [];
        }
        $definition = sets::get($name);
        $stringman = get_string_manager();
        $skipped = [];
        foreach (self::active_languages() as $lang) {
            foreach ($definition['strings'][$lang] ?? [] as $component => $strings) {
                $english = $stringman->load_component_strings($component, 'en', true, true);
                $owned = $DB->get_records_menu(
                    self::TABLE,
                    ['lang' => $lang, 'componentname' => $component],
                    '',
                    'stringid, id'
                );
                foreach (array_keys($strings) as $stringid) {
                    if (isset($owned[$stringid])) {
                        continue;
                    }
                    $skipped[] = [
                        'lang' => $lang,
                        'component' => $component,
                        'stringid' => $stringid,
                        'reason' => array_key_exists($stringid, $english) ? 'conflict' : 'missing',
                    ];
                }
            }
        }
        return $skipped;
    }

    /**
     * Strings of the components of a set that contain one of its search words and that the set does not replace.
     *
     * @param array $definition Definition of the set.
     * @param string[] $langs Languages.
     * @return array Language to component to string id to text of the language pack.
     */
    public static function scan(array $definition, array $langs): array {
        $stringman = get_string_manager();
        $found = [];
        foreach ($langs as $lang) {
            $keywords = $definition['keywords'][$lang] ?? [];
            $replaced = $definition['strings'][$lang] ?? [];
            foreach ($replaced + array_fill_keys($definition['scan'] ?? [], []) as $component => $strings) {
                $found[$lang][$component] = [];
                foreach ($stringman->load_component_strings($component, $lang, true, true) as $stringid => $text) {
                    if (isset($strings[$stringid])) {
                        continue;
                    }
                    foreach ($keywords as $keyword) {
                        if (mb_stripos((string) $text, $keyword) !== false) {
                            $found[$lang][$component][$stringid] = (string) $text;
                            break;
                        }
                    }
                }
            }
        }
        return $found;
    }

    /**
     * Strings with a search word of the active set that appeared since the set was activated or the list was
     * reviewed last, for example with an update of Moodle (AK2).
     *
     * @return array[] Entries with lang, component, stringid and text.
     */
    public static function new_strings(): array {
        $name = self::active();
        if ($name === null) {
            return [];
        }
        $baseline = json_decode((string) get_config('local_ltqterms', 'baseline'), true);
        $baseline = is_array($baseline) ? $baseline : [];
        $new = [];
        foreach (self::scan(sets::get($name), self::active_languages()) as $lang => $components) {
            foreach ($components as $component => $strings) {
                $known = array_flip($baseline[$lang][$component] ?? []);
                foreach ($strings as $stringid => $text) {
                    if (!isset($known[$stringid])) {
                        $new[] = ['lang' => $lang, 'component' => $component, 'stringid' => $stringid, 'text' => $text];
                    }
                }
            }
        }
        return $new;
    }

    /**
     * Take the current strings with a search word of the active set as known, so that only later ones are reported.
     *
     * @return void
     */
    public static function mark_reviewed(): void {
        $name = self::active();
        if ($name === null) {
            return;
        }
        $baseline = [];
        foreach (self::scan(sets::get($name), self::active_languages()) as $lang => $components) {
            foreach ($components as $component => $strings) {
                $baseline[$lang][$component] = array_map('strval', array_keys($strings));
            }
        }
        set_config('baseline', json_encode($baseline), 'local_ltqterms');
    }
}
