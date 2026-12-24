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

namespace local_ltqconsole\local;

/**
 * Settings of the site administration ordered by task and level of detail (US-E14-003).
 *
 * The order comes from settingsareas/areas.json: areas, groups and for every setting the level from which it
 * is shown. Titles, descriptions and default values come from the settings of the core. The page only reads:
 * a setting is changed on its page of the classic administration, which stays as it is. Values of settings are
 * compared with their default, they are never put out.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings_areas {
    /** @var string[] Levels of detail, from the essential to everything. */
    public const TIERS = ['basic', 'advanced', 'expert'];

    /** @var string User preference with the chosen level of detail. */
    public const PREFERENCE = 'local_ltqconsole_settingstier';

    /** @var string Area shown when none is asked for. */
    public const DEFAULT_AREA = 'accounts';

    /** @var int Most settings a group may show at the first level (US-E14-003 AK1). */
    public const MAX_BASIC = 10;

    /** @var int Longest text of a default value in characters. */
    private const MAX_DEFAULT = 80;

    /** @var string Default language of the core. Its settings page names the language of whoever is looking instead. */
    private const DEFAULT_LANGUAGE = 'en';

    /** @var array|null Definition of the areas, read once per request. */
    private static ?array $definition = null;

    /**
     * Areas, groups and settings as defined in settingsareas/areas.json.
     *
     * @return array[] Areas with id and groups; groups with id and settings; settings with key, tier and
     *     description (string identifier of an own description, empty for the description of the core).
     */
    public static function definition(): array {
        if (self::$definition === null) {
            $file = __DIR__ . '/../../settingsareas/areas.json';
            $data = json_decode((string) file_get_contents($file), true, 16, JSON_THROW_ON_ERROR);
            $areas = [];
            foreach ($data['areas'] as $area) {
                $groups = [];
                foreach ($area['groups'] as $group) {
                    $settings = [];
                    foreach ($group['settings'] as $setting) {
                        $settings[] = [
                            'key' => (string) $setting['key'],
                            'tier' => (string) $setting['tier'],
                            'description' => (string) ($setting['description'] ?? ''),
                        ];
                    }
                    $groups[] = ['id' => (string) $group['id'], 'settings' => $settings];
                }
                $areas[] = ['id' => (string) $area['id'], 'groups' => $groups];
            }
            self::$definition = $areas;
        }
        return self::$definition;
    }

    /**
     * The level of detail the current user chose, the first level without a choice.
     *
     * @return string One of TIERS.
     */
    public static function tier(): string {
        $tier = (string) get_user_preferences(self::PREFERENCE, self::TIERS[0]);
        return in_array($tier, self::TIERS, true) ? $tier : self::TIERS[0];
    }

    /**
     * Remember the level of detail of the current user.
     *
     * @param string $tier One of TIERS; anything else is ignored.
     * @return void
     */
    public static function set_tier(string $tier): void {
        if (in_array($tier, self::TIERS, true)) {
            set_user_preference(self::PREFERENCE, $tier);
        }
    }

    /**
     * Whether a value differs from the default of its setting.
     *
     * The core hands out stored values as strings and defaults as the type the developer wrote, so 8 and "8"
     * are the same. A setting never stored (null) and a setting without default are not changed.
     *
     * @param mixed $current Value as returned by get_setting().
     * @param mixed $default Value as returned by get_defaultsetting().
     * @return bool
     */
    public static function is_changed($current, $default): bool {
        if ($current === null || $default === null) {
            return false;
        }
        return self::comparable($current) !== self::comparable($default);
    }

    /**
     * A value in a form in which equal settings are identical.
     *
     * @param mixed $value Scalar or array.
     * @return string
     */
    private static function comparable($value): string {
        if (is_array($value)) {
            if (array_key_exists('v', $value) && array_key_exists('u', $value) && count($value) === 2) {
                // A duration: 120 minutes are two hours.
                return 'd:' . ((float) $value['v'] * (float) $value['u']);
            }
            if ($value && array_is_list($value)) {
                $list = array_map('strval', $value);
                sort($list, SORT_STRING);
                return 'l:' . json_encode($list);
            }
            // Boxes that are not ticked are left out by the core when it reads, but not in every default.
            $set = array_filter(array_map(static fn($item): string => self::scalar($item), $value), static function ($item) {
                return $item !== '' && $item !== '0';
            });
            ksort($set, SORT_STRING);
            return $set ? 'a:' . json_encode($set) : 'l:[]';
        }
        return 's:' . self::scalar($value);
    }

    /**
     * A single value as text; true and false as 1 and 0, as the core stores them.
     *
     * @param mixed $value Value.
     * @return string
     */
    private static function scalar($value): string {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_float($value) && floor($value) === $value) {
            return (string) (int) $value;
        }
        return is_scalar($value) ? (string) $value : json_encode($value);
    }

    /**
     * The default a setting is compared with.
     *
     * The default of the site language is fixed, so that the mark is the same for everybody.
     *
     * @param object $setting Setting of the administration tree.
     * @return mixed
     */
    public static function default_value(object $setting) {
        if ($setting->name === 'lang' && (string) ($setting->plugin ?? '') === '') {
            return self::DEFAULT_LANGUAGE;
        }
        return $setting->get_defaultsetting();
    }

    /**
     * The default of a setting in words.
     *
     * @param object $setting Setting of the administration tree.
     * @return string Plain text.
     */
    public static function default_text(object $setting): string {
        $default = self::default_value($setting);
        if ($default === null) {
            return get_string('areasnodefault', 'local_ltqconsole');
        }
        $choices = [];
        if (method_exists($setting, 'load_choices')) {
            $setting->load_choices();
            $choices = is_array($setting->choices ?? null) ? $setting->choices : [];
        }
        if (is_array($default)) {
            if (array_key_exists('v', $default) && array_key_exists('u', $default) && count($default) === 2) {
                $seconds = (int) round((float) $default['v'] * (float) $default['u']);
                return $seconds > 0 ? settings_index::plain(format_time($seconds)) : '0';
            }
            $names = [];
            foreach ($default as $key => $value) {
                $ticked = !in_array(self::scalar($value), ['', '0'], true);
                $id = array_is_list($default) ? $value : ($ticked ? $key : null);
                if ($id !== null) {
                    $names[] = settings_index::plain($choices[$id] ?? $id);
                }
            }
            return $names ? settings_index::plain(implode(', ', $names), self::MAX_DEFAULT)
                : get_string('areasnothing', 'local_ltqconsole');
        }
        $text = self::scalar($default);
        if (!$choices && property_exists($setting, 'yes') && property_exists($setting, 'no')) {
            return get_string($text === (string) $setting->yes ? 'yes' : 'no');
        }
        if (array_key_exists($text, $choices)) {
            return settings_index::plain($choices[$text], self::MAX_DEFAULT);
        }
        return $text === '' ? get_string('areasempty', 'local_ltqconsole') : settings_index::plain($text, self::MAX_DEFAULT);
    }

    /**
     * Find settings in the administration tree of the current user.
     *
     * @param string[] $keys Keys plugin|name, core for the main configuration.
     * @return array[] By key: setting (object) and section (name of the page). Settings the user may not open
     *     or that do not exist on this site are missing.
     */
    public static function locate(array $keys): array {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $found = [];
        self::walk(admin_get_root(false, true), array_fill_keys($keys, true), $found);
        return $found;
    }

    /**
     * Look for wanted settings in a node of the administration tree and below it.
     *
     * Nodes are told apart by what they have, as in settings_index: the classes have other names in Moodle 5.3.
     *
     * @param object $node Node of the tree.
     * @param bool[] $wanted Wanted keys as keys of the array.
     * @param array $found Settings found so far.
     * @return void
     */
    private static function walk(object $node, array $wanted, array &$found): void {
        if (!$node->check_access() || $node->is_hidden()) {
            return;
        }
        if (method_exists($node, 'get_children')) {
            foreach ($node->get_children() as $child) {
                self::walk($child, $wanted, $found);
            }
            return;
        }
        if (!property_exists($node, 'settings')) {
            return;
        }
        foreach ((array) $node->settings as $setting) {
            if (!is_object($setting) || !empty($setting->nosave) || !isset($setting->name)) {
                continue;
            }
            $plugin = (string) ($setting->plugin ?? '');
            $key = ($plugin === '' ? 'core' : $plugin) . '|' . $setting->name;
            if (isset($wanted[$key]) && !isset($found[$key])) {
                $found[$key] = ['setting' => $setting, 'section' => (string) $node->name];
            }
        }
    }

    /**
     * Everything the page shows for one area at one level of detail.
     *
     * @param string $areaid Identifier of the area; an unknown one shows the default area.
     * @param string $tier One of TIERS.
     * @return array Context of the template local_ltqconsole/settings_areas.
     */
    public static function view(string $areaid, string $tier): array {
        $definition = self::definition();
        $ids = array_column($definition, 'id');
        $areaid = in_array($areaid, $ids, true) ? $areaid : self::DEFAULT_AREA;
        $tier = in_array($tier, self::TIERS, true) ? $tier : self::TIERS[0];
        $rank = array_flip(self::TIERS);

        $keys = [];
        foreach ($definition as $area) {
            foreach ($area['groups'] as $group) {
                $keys = array_merge($keys, array_column($group['settings'], 'key'));
            }
        }
        $found = self::locate($keys);
        $changed = [];
        foreach ($found as $key => $item) {
            try {
                $changed[$key] = self::is_changed($item['setting']->get_setting(), self::default_value($item['setting']));
            } catch (\Throwable $e) {
                // A setting that cannot be read is not marked; the page of the core reports the problem.
                $changed[$key] = false;
            }
        }

        $page = new \moodle_url('/local/ltqconsole/areas.php');
        $areas = [];
        $groups = [];
        foreach ($definition as $area) {
            $count = 0;
            foreach ($area['groups'] as $group) {
                $shown = [];
                $hiddenchanged = 0;
                $groupchanged = 0;
                foreach ($group['settings'] as $entry) {
                    if (!isset($found[$entry['key']])) {
                        continue;
                    }
                    $ischanged = $changed[$entry['key']];
                    $count += $ischanged ? 1 : 0;
                    if ($area['id'] !== $areaid) {
                        continue;
                    }
                    if ($rank[$entry['tier']] > $rank[$tier]) {
                        $hiddenchanged += $ischanged ? 1 : 0;
                        continue;
                    }
                    $groupchanged += $ischanged ? 1 : 0;
                    $shown[] = self::export_setting($entry, $found[$entry['key']], $ischanged, $tier);
                }
                if ($area['id'] === $areaid && ($shown || $hiddenchanged)) {
                    $groups[] = [
                        'id' => $group['id'],
                        'name' => get_string('areagroup_' . $group['id'], 'local_ltqconsole'),
                        'settings' => $shown,
                        'hassettings' => (bool) $shown,
                        'changed' => $groupchanged,
                        'changedtext' => $groupchanged ? get_string('areaschangedcount', 'local_ltqconsole', $groupchanged) : '',
                        'hiddentext' => $hiddenchanged ? get_string(
                            $hiddenchanged === 1 ? 'areashiddenchangedone' : 'areashiddenchanged',
                            'local_ltqconsole',
                            $hiddenchanged
                        ) : '',
                    ];
                }
            }
            $areas[] = [
                'id' => $area['id'],
                'name' => get_string('area_' . $area['id'], 'local_ltqconsole'),
                'url' => (new \moodle_url($page, ['area' => $area['id']]))->out(false),
                'current' => $area['id'] === $areaid,
                'changedtext' => $count ? get_string('areaschangedcount', 'local_ltqconsole', $count) : '',
            ];
        }

        $tiers = [];
        foreach (self::TIERS as $id) {
            $tiers[] = [
                'id' => $id,
                'name' => get_string('tier_' . $id, 'local_ltqconsole'),
                'current' => $id === $tier,
                'pressed' => $id === $tier ? 'true' : 'false',
                'buttonclass' => $id === $tier ? 'btn-primary' : 'btn-outline-secondary',
            ];
        }
        return [
            'areas' => $areas,
            'areaid' => $areaid,
            'areaname' => get_string('area_' . $areaid, 'local_ltqconsole'),
            'areadescription' => get_string('areadesc_' . $areaid, 'local_ltqconsole'),
            'tiers' => $tiers,
            'actionurl' => $page->out(false),
            'sesskey' => sesskey(),
            'groups' => $groups,
            'hasgroups' => (bool) $groups,
            'classicurl' => (new \moodle_url('/admin/search.php'))->out(false),
            'searchurl' => (new \moodle_url('/local/ltqconsole/search.php'))->out(false),
        ];
    }

    /**
     * One setting as the template shows it.
     *
     * @param array $entry Entry of the definition with key, tier and description.
     * @param array $item Setting and section as returned by locate().
     * @param bool $changed Whether the value differs from the default.
     * @param string $tier Level of detail shown.
     * @return array
     */
    private static function export_setting(array $entry, array $item, bool $changed, string $tier): array {
        $setting = $item['setting'];
        $title = settings_index::plain($setting->visiblename ?? '');
        $description = $entry['description'] !== ''
            ? get_string($entry['description'], 'local_ltqconsole')
            : settings_index::plain($setting->description ?? '', settings_index::MAX_DESCRIPTION);
        try {
            $default = self::default_text($setting);
        } catch (\Throwable $e) {
            $default = get_string('areasnodefault', 'local_ltqconsole');
        }
        $url = new \moodle_url(
            '/admin/settings.php',
            ['section' => $item['section'], 'ltqfocus' => 1],
            'admin-' . $setting->name
        );
        $title = $title === '' ? (string) $setting->name : $title;
        return [
            'title' => $title,
            'description' => $description,
            'defaulttext' => get_string('areasdefault', 'local_ltqconsole', $default),
            'changed' => $changed,
            'changedlabel' => $changed ? get_string('areaschanged', 'local_ltqconsole') : '',
            'edittext' => get_string('areasedit', 'local_ltqconsole', $title),
            'tierlabel' => $entry['tier'] === self::TIERS[0] ? '' : get_string('tier_' . $entry['tier'], 'local_ltqconsole'),
            'shortname' => $tier === 'expert' ? (string) $setting->name : '',
            'url' => $url->out(false),
        ];
    }
}
