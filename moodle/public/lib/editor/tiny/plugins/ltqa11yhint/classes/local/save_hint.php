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

namespace tiny_ltqa11yhint\local;

/**
 * Hint after saving (US-E05-006 AK3, US-E03-008 AK3).
 *
 * When a form with an editor is submitted, the editor checks its content and adds the number of issues and the
 * context of the editor as hidden fields to the form. It never stops the submission. This class reads the fields in
 * the same request and queues a notification of the core in the session. The core shows it once on the next page,
 * after the redirect of a saved form or with the form again after a failed validation; after a reload or the next
 * page it is gone. When the editor is opened again, its status line shows the hint again.
 * Only the number is transferred; the content, the findings and the person are not stored (ADR-0007).
 *
 * @package    tiny_ltqa11yhint
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class save_hint {
    /** @var string Name of the hidden field, an array with the number of issues per editor. */
    public const FIELD = 'tiny_ltqa11yhint_issues';

    /** @var string Name of the hidden field with the context id of the editor. */
    public const FIELD_CONTEXT = 'tiny_ltqa11yhint_context';

    /** @var int Upper limit of a single number, protects against manipulated values. */
    public const MAX = 9999;

    /**
     * Queue the notification if the current request is a form submission of a regular page (no command line, no
     * AJAX request) with the hidden fields of the editor.
     *
     * @return bool Whether a notification was queued.
     */
    public static function queue_from_request(): bool {
        if (during_initial_install() || CLI_SCRIPT || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)) {
            return false;
        }
        $data = data_submitted();
        if (!$data || !isset($data->{self::FIELD})) {
            return false;
        }
        return self::queue_from_data($data, confirm_sesskey());
    }

    /**
     * Queue the notification for submitted form data.
     *
     * Requirements: a valid session key, no cancel button, a logged-in person, at least one issue, the automatic hint
     * switched on in the context of the editor and not switched off by the person.
     *
     * @param \stdClass $data Submitted form data.
     * @param bool $sesskeyvalid Whether the session key of the submission is valid.
     * @return bool Whether a notification was queued.
     */
    public static function queue_from_data(\stdClass $data, bool $sesskeyvalid): bool {
        global $USER;
        if (!$sesskeyvalid || !isset($data->{self::FIELD}) || isset($data->cancel)) {
            return false;
        }
        if (!isloggedin() || isguestuser()) {
            return false;
        }
        $counts = is_array($data->{self::FIELD})
            ? clean_param_array(array_filter($data->{self::FIELD}, 'is_scalar'), PARAM_INT)
            : [];
        $total = self::total($counts);
        if ($total < 1) {
            return false;
        }
        $contextid = $data->{self::FIELD_CONTEXT} ?? 0;
        $context = self::context(is_scalar($contextid) ? (int) clean_param($contextid, PARAM_INT) : 0);
        if (!self::applies($context, (int) $USER->id)) {
            return false;
        }
        \core\notification::add(get_string('savehint', 'tiny_ltqa11yhint', $total), \core\notification::WARNING);
        return true;
    }

    /**
     * Sum of the numbers of all editors of a form, each limited to 0 to the constant MAX.
     *
     * @param array $counts Numbers per editor.
     * @return int
     */
    public static function total(array $counts): int {
        $total = 0;
        foreach ($counts as $count) {
            $total += max(0, min(self::MAX, (int) $count));
        }
        return min(self::MAX, $total);
    }

    /**
     * The context of the editor, the system context for unknown ids.
     *
     * @param int $contextid Context id from the form.
     * @return \context
     */
    public static function context(int $contextid): \context {
        $context = $contextid > 0 ? \context::instance_by_id($contextid, IGNORE_MISSING) : false;
        return $context ?: \context_system::instance();
    }

    /**
     * Whether the automatic hint applies to a person in a context.
     *
     * @param \context $context Context of the editor.
     * @param int $userid Person.
     * @return bool
     */
    public static function applies(\context $context, int $userid): bool {
        return compat::feature_enabled(hook_callbacks::FEATURE_SAVEHINT, $context)
            && !preferences::is_dismissed($userid);
    }
}
