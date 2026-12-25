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

namespace tool_ltqpresets\output;

use html_table;
use html_table_cell;
use html_table_row;
use html_writer;
use moodle_url;
use tool_ltqpresets\local\engine;
use tool_ltqpresets\local\preset;
use tool_ltqpresets\local\secrets;
use tool_ltqpresets\local\settings_index;

/**
 * Tables and blocks of the admin pages, built from core output components so that the theme styles them.
 *
 * Every table has a caption, column headers with scope and a row header, so screen readers announce the entry of
 * each cell. Captions and column headers are plain text and escaped here, because they can contain preset names.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ui {
    /** @var string Id of the element that receives the focus after an action. */
    public const FOCUS_ID = 'tool-ltqpresets-focus';

    /**
     * Heading that receives the focus after an action.
     *
     * @param string $text Text of the heading.
     * @param int $level Heading level.
     * @return string
     */
    public static function focus_heading(string $text, int $level = 3): string {
        return html_writer::tag('h' . $level, s($text), ['id' => self::FOCUS_ID, 'tabindex' => '-1']);
    }

    /**
     * Ask the browser to move the focus to the focus heading after the page loaded.
     *
     * @return void
     */
    public static function require_focus(): void {
        global $PAGE;
        $PAGE->requires->js_call_amd('tool_ltqpresets/focus', 'init', [self::FOCUS_ID]);
    }

    /**
     * Table of the available presets.
     *
     * @param preset[] $presets Presets.
     * @return string
     */
    public static function presets_table(array $presets): string {
        $table = self::table(get_string('presets_caption', 'tool_ltqpresets'), [
            get_string('col_name', 'tool_ltqpresets'),
            get_string('col_id', 'tool_ltqpresets'),
            get_string('col_version', 'tool_ltqpresets'),
            get_string('col_origin', 'tool_ltqpresets'),
            get_string('col_description', 'tool_ltqpresets'),
            get_string('col_actions', 'tool_ltqpresets'),
        ]);
        $table->attributes['class'] .= ' tool-ltqpresets-presets';
        foreach ($presets as $preset) {
            $name = $preset->get_name();
            $actions = [
                self::action_link(
                    new moodle_url('/admin/tool/ltqpresets/preview.php', ['id' => $preset->get_id()]),
                    get_string('action_preview', 'tool_ltqpresets'),
                    $name
                ),
                self::action_link(new moodle_url('/admin/tool/ltqpresets/export.php', ['id' => $preset->get_id(),
                    'sesskey' => sesskey()]), get_string('action_download', 'tool_ltqpresets'), $name),
            ];
            if ($preset->origin === preset::ORIGIN_IMPORTED) {
                $actions[] = self::action_link(
                    new moodle_url('/admin/tool/ltqpresets/delete.php', ['id' => $preset->get_id()]),
                    get_string('action_delete', 'tool_ltqpresets'),
                    $name
                );
            }
            $table->data[] = new html_table_row([
                self::row_header($name),
                new html_table_cell(html_writer::tag('code', s($preset->get_id()))),
                new html_table_cell(s($preset->get_version())),
                new html_table_cell(get_string('origin_' . $preset->origin, 'tool_ltqpresets')),
                new html_table_cell(s($preset->get_description())),
                new html_table_cell(html_writer::alist($actions, ['class' => 'list-unstyled mb-0'])),
            ]);
        }
        return self::scroll_region($table);
    }

    /**
     * Counts of a plan as a short text.
     *
     * @param array[] $entries Entries of a plan.
     * @return string
     */
    public static function counts_text(array $entries): string {
        $counts = array_count_values(array_column($entries, 'status'));
        return get_string('counts', 'tool_ltqpresets', (object) [
            'changes' => $counts[engine::STATUS_CHANGE] ?? 0,
            'unchanged' => $counts[engine::STATUS_UNCHANGED] ?? 0,
            'skipped' => $counts[engine::STATUS_SKIPPED] ?? 0,
            'invalid' => $counts[engine::STATUS_INVALID] ?? 0,
        ]);
    }

    /**
     * Table of the entries of a plan: current value, new value, result and reason.
     *
     * @param array[] $entries Entries.
     * @param string $caption Caption.
     * @return string
     */
    public static function plan_table(array $entries, string $caption): string {
        $table = self::table($caption, [
            get_string('col_entry', 'tool_ltqpresets'),
            get_string('col_area', 'tool_ltqpresets'),
            get_string('col_current', 'tool_ltqpresets'),
            get_string('col_new', 'tool_ltqpresets'),
            get_string('col_result', 'tool_ltqpresets'),
            get_string('col_note', 'tool_ltqpresets'),
        ]);
        foreach ($entries as $entry) {
            $label = html_writer::span(s($entry['label'])) . html_writer::empty_tag('br')
                . html_writer::tag('code', s($entry['target']), ['class' => 'small']);
            $result = self::status_badge($entry['status']);
            if ($entry['reasontext'] !== '') {
                $result .= html_writer::div(s($entry['reasontext']), 'small');
            }
            if (($entry['warning'] ?? '') !== '' && $entry['status'] === engine::STATUS_CHANGE) {
                $result .= html_writer::div(
                    html_writer::tag('strong', get_string('warning_label', 'tool_ltqpresets')) . ' ' . s($entry['warning']),
                    'small'
                );
            }
            $table->data[] = new html_table_row([
                self::row_header($label, false),
                new html_table_cell(get_string('kind_' . $entry['kind'], 'tool_ltqpresets')),
                new html_table_cell(s($entry['currentdisplay'] !== '' ? secrets::display($entry['currentdisplay']) : '-')),
                new html_table_cell(s(secrets::display($entry['newdisplay']))),
                new html_table_cell($result),
                new html_table_cell(s($entry['note'])),
            ]);
        }
        return self::scroll_region($table);
    }

    /**
     * List of validation errors and warnings.
     *
     * @param array[] $issues Issues with severity, path and message.
     * @return string Empty if there are none.
     */
    public static function issues(array $issues): string {
        if (!$issues) {
            return '';
        }
        $items = [];
        foreach ($issues as $issue) {
            $severity = get_string('severity_' . ($issue['severity'] ?? 'error'), 'tool_ltqpresets');
            $items[] = html_writer::tag('strong', s($severity)) . ' ' . s($issue['message']) . ' '
                . html_writer::tag('code', s($issue['path']), ['class' => 'small']);
        }
        return html_writer::tag('h3', get_string('issues_heading', 'tool_ltqpresets'), ['class' => 'h5'])
            . html_writer::alist($items);
    }

    /**
     * Table of recorded runs.
     *
     * @param \stdClass[] $runs Records of tool_ltqpresets_run.
     * @return string
     */
    public static function runs_table(array $runs): string {
        global $DB;
        $table = self::table(get_string('log_caption', 'tool_ltqpresets'), [
            get_string('col_time', 'tool_ltqpresets'),
            get_string('col_startedby', 'tool_ltqpresets'),
            get_string('col_action', 'tool_ltqpresets'),
            get_string('col_preset', 'tool_ltqpresets'),
            get_string('col_version', 'tool_ltqpresets'),
            get_string('col_status', 'tool_ltqpresets'),
            get_string('col_changes', 'tool_ltqpresets'),
            get_string('col_skipped', 'tool_ltqpresets'),
            get_string('col_details', 'tool_ltqpresets'),
        ]);
        $userids = array_filter(array_unique(array_map(fn($run) => (int) $run->userid, $runs)));
        $users = $userids ? $DB->get_records_list('user', 'id', $userids) : [];
        foreach ($runs as $run) {
            $time = userdate($run->timecreated, get_string('strftimedatetimeshort', 'core_langconfig'));
            $table->data[] = new html_table_row([
                self::row_header($time),
                new html_table_cell(s(self::started_by($run, $users))),
                new html_table_cell(get_string('action_' . $run->action, 'tool_ltqpresets')),
                new html_table_cell(s($run->presetname ?: $run->presetid)),
                new html_table_cell(s((string) $run->presetversion)),
                new html_table_cell(get_string('runstatus_' . $run->status, 'tool_ltqpresets')),
                new html_table_cell((string) (int) $run->changecount),
                new html_table_cell((string) (int) $run->skippedcount),
                new html_table_cell(self::action_link(
                    new moodle_url('/admin/tool/ltqpresets/log.php', ['run' => $run->id]),
                    get_string('action_details', 'tool_ltqpresets'),
                    $time
                )),
            ]);
        }
        return self::scroll_region($table);
    }

    /**
     * Who started a run: the full name, or the command line with the process.
     *
     * @param \stdClass $run Run record.
     * @param \stdClass[] $users Users indexed by id.
     * @return string
     */
    public static function started_by(\stdClass $run, array $users = []): string {
        if ($run->origin === engine::ORIGIN_CLI) {
            return get_string('startedby_cli', 'tool_ltqpresets', (string) $run->processid);
        }
        if ((int) $run->userid > 0 && isset($users[$run->userid])) {
            return fullname($users[$run->userid]);
        }
        if ((int) $run->userid > 0) {
            $user = \core_user::get_user((int) $run->userid);
            if ($user) {
                return fullname($user);
            }
        }
        return get_string('startedby_unknown', 'tool_ltqpresets');
    }

    /**
     * Table of the changes of one run, with the visible names of the settings and readable values.
     *
     * The stored value follows in small print, so that the log stays exact. Settings that no longer exist are shown
     * with their address and stored values.
     *
     * @param \stdClass[] $changes Records of tool_ltqpresets_change.
     * @param settings_index|null $index Index of the admin settings, null to show stored values only.
     * @return string
     */
    public static function changes_table(array $changes, ?settings_index $index = null): string {
        $table = self::table(get_string('changes_caption', 'tool_ltqpresets'), [
            get_string('col_entry', 'tool_ltqpresets'),
            get_string('col_area', 'tool_ltqpresets'),
            get_string('col_old', 'tool_ltqpresets'),
            get_string('col_new', 'tool_ltqpresets'),
            get_string('col_result', 'tool_ltqpresets'),
        ]);
        foreach ($changes as $change) {
            $result = get_string('changeresult_' . $change->result, 'tool_ltqpresets');
            if (!empty($change->reason) && get_string_manager()->string_exists('reason_' . $change->reason, 'tool_ltqpresets')) {
                $result .= html_writer::div(s(get_string('reason_' . $change->reason, 'tool_ltqpresets', '')), 'small');
            }
            [$label, $old, $new] = self::change_texts($change, $index);
            $entry = $label === $change->target ? '' : html_writer::span(s($label)) . html_writer::empty_tag('br');
            $entry .= html_writer::tag('code', s($change->target), ['class' => 'small']);
            $table->data[] = new html_table_row([
                self::row_header($entry, false),
                new html_table_cell(get_string('kind_' . $change->kind, 'tool_ltqpresets')),
                new html_table_cell(self::value_cell($old, $change->oldvalue)),
                new html_table_cell(self::value_cell($new, $change->newvalue)),
                new html_table_cell($result),
            ]);
        }
        return self::scroll_region($table);
    }

    /**
     * Visible name and readable values of a recorded change.
     *
     * @param \stdClass $change Record of tool_ltqpresets_change.
     * @param settings_index|null $index Index of the admin settings.
     * @return string[] Label, old value and new value.
     */
    private static function change_texts(\stdClass $change, ?settings_index $index): array {
        if ($change->kind === 'plugin') {
            $label = get_string_manager()->string_exists('pluginname', $change->target)
                ? get_string('pluginname', $change->target) : $change->target;
            return [$label, engine::plugin_value_display($change->oldvalue), engine::plugin_value_display($change->newvalue)];
        }
        if ($change->kind === 'feature') {
            return [
                $change->target,
                self::state_text($change->oldvalue),
                self::state_text($change->newvalue),
            ];
        }
        $setting = null;
        if ($index !== null && str_contains($change->target, '/')) {
            [$component, $name] = explode('/', $change->target, 2);
            $setting = $index->get($component, $name);
        }
        $display = fn(?string $value) => $value !== null && secrets::is_protected_marker($value)
            ? secrets::display($value) : settings_index::display($setting, $value);
        return [settings_index::label($setting, $change->target), $display($change->oldvalue), $display($change->newvalue)];
    }

    /**
     * Readable state of a feature flag.
     *
     * @param string|null $value on, off, inherit or null.
     * @return string
     */
    private static function state_text(?string $value): string {
        if (in_array($value, ['on', 'off', 'inherit'], true)) {
            return get_string('state_' . $value, 'tool_ltqpresets');
        }
        return self::raw_value($value);
    }

    /**
     * Cell content with the readable value and, if different, the stored value in small print.
     *
     * @param string $readable Readable value.
     * @param string|null $stored Stored value.
     * @return string
     */
    private static function value_cell(string $readable, ?string $stored): string {
        $raw = self::raw_value($stored);
        if ($stored === null || $raw === $readable || secrets::is_protected_marker($stored)) {
            return s($readable);
        }
        return s($readable) . html_writer::empty_tag('br') . html_writer::tag('code', s($stored), ['class' => 'small']);
    }

    /**
     * Table of the comparison of two presets.
     *
     * @param array[] $rows Rows of {@see engine::compare()}.
     * @param string $namea Name of the first preset.
     * @param string $nameb Name of the second preset.
     * @return string
     */
    public static function compare_table(array $rows, string $namea, string $nameb): string {
        $table = self::table(get_string('compare_caption', 'tool_ltqpresets', (object) ['a' => $namea, 'b' => $nameb]), [
            get_string('col_entry', 'tool_ltqpresets'),
            get_string('col_area', 'tool_ltqpresets'),
            get_string('col_valuein', 'tool_ltqpresets', $namea),
            get_string('col_valuein', 'tool_ltqpresets', $nameb),
            get_string('col_result', 'tool_ltqpresets'),
        ]);
        foreach ($rows as $row) {
            $table->data[] = new html_table_row([
                self::row_header(html_writer::tag('code', s($row['target'])), false),
                new html_table_cell(get_string('kind_' . $row['kind'], 'tool_ltqpresets')),
                new html_table_cell(s($row['a'] === null ? '-' : self::raw_value($row['a']))),
                new html_table_cell(s($row['b'] === null ? '-' : self::raw_value($row['b']))),
                new html_table_cell(get_string('comparestatus_' . $row['status'], 'tool_ltqpresets')),
            ]);
        }
        return self::scroll_region($table);
    }

    /**
     * Stored value as text: empty and missing values are named.
     *
     * @param string|null $value Value.
     * @return string
     */
    public static function raw_value(?string $value): string {
        if ($value === null) {
            return get_string('value_notset', 'tool_ltqpresets');
        }
        return $value === '' ? get_string('value_empty', 'tool_ltqpresets') : secrets::display($value);
    }

    /**
     * Badge with the status of an entry; the text carries the meaning, the colour only supports it.
     *
     * @param string $status Status of the entry.
     * @return string
     */
    private static function status_badge(string $status): string {
        // Text in the body colour on the page background keeps its contrast in every theme and colour mode;
        // the border only supports the text.
        $class = match ($status) {
            engine::STATUS_CHANGE => 'border border-primary text-body',
            engine::STATUS_INVALID => 'border border-danger text-body',
            default => 'border text-body fw-normal',
        };
        return html_writer::span(get_string('status_' . $status, 'tool_ltqpresets'), 'badge ' . $class);
    }

    /**
     * Table in a scroll region that keyboard users can focus and scroll, named after the caption.
     *
     * @param html_table $table Table.
     * @return string
     */
    private static function scroll_region(html_table $table): string {
        // The caption is escaped HTML; the attribute writer escapes again, so the label uses the decoded text.
        return html_writer::div(html_writer::table($table), 'table-responsive position-relative', [
            'tabindex' => '0',
            'role' => 'region',
            'aria-label' => html_entity_decode($table->caption, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        ]);
    }

    /**
     * Table with caption and column headers.
     *
     * @param string $caption Caption as plain text.
     * @param string[] $headers Column headers as plain text.
     * @return html_table
     */
    private static function table(string $caption, array $headers): html_table {
        $table = new html_table();
        $table->caption = s($caption);
        $table->attributes['class'] = 'generaltable table-sm';
        $table->head = array_map(fn($header) => s($header), $headers);
        // The scroll region is added by scroll_region() with focus support.
        $table->responsive = false;
        return $table;
    }

    /**
     * Header cell of a row.
     *
     * @param string $content Content, escaped unless $escape is false.
     * @param bool $escape Whether to escape the content.
     * @return html_table_cell
     */
    private static function row_header(string $content, bool $escape = true): html_table_cell {
        $cell = new html_table_cell($escape ? s($content) : $content);
        $cell->header = true;
        $cell->scope = 'row';
        return $cell;
    }

    /**
     * Link whose visible text is short and whose full name for screen readers includes the object.
     *
     * @param moodle_url $url Target.
     * @param string $text Visible text.
     * @param string $object Object the action applies to.
     * @return string
     */
    private static function action_link(moodle_url $url, string $text, string $object): string {
        return html_writer::link($url, s($text) . html_writer::span(' ' . s($object), 'visually-hidden'));
    }
}
