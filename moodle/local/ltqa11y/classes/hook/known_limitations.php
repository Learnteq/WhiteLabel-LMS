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

namespace local_ltqa11y\hook;

/**
 * Hook through which plugins report known limitations of their accessibility for the statement (US-E18-005 AK2).
 *
 * The editor of the statement dispatches the hook when an admin asks for a suggestion. Entries are only a suggestion:
 * the admin checks them and saves the statement; nothing is published automatically. Texts are given in the language
 * of the statement (get_lang()) as plain text.
 *
 * Example callback registered in db/hooks.php of a plugin:
 *
 *     $hook->add_limitation('mod_example', 'Drag and drop task', 'The task needs a pointing device.',
 *         reason: 'noncompliance', alternative: 'Ask the teacher for the written version.');
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to report known accessibility limitations for the accessibility statement.')]
#[\core\attribute\tags('local_ltqa11y', 'accessibility')]
final class known_limitations {
    /** @var array Collected limitations. */
    private array $limitations = [];

    /** @var string Language of the statement. */
    private string $lang;

    /**
     * Constructor.
     *
     * @param string $lang Language of the statement.
     */
    public function __construct(string $lang) {
        $this->lang = $lang;
    }

    /**
     * Language of the statement, for the texts of the limitations.
     *
     * @return string
     */
    public function get_lang(): string {
        return $this->lang;
    }

    /**
     * Add a known limitation.
     *
     * @param string $component Frankenstyle name of the concerned component.
     * @param string $title Short name of the concerned content or function.
     * @param string $description What is not accessible and why.
     * @param string $reason One of noncompliance, disproportionate or outofscope.
     * @param string $alternative Accessible alternative, empty when none exists.
     * @return bool Whether the entry was accepted.
     */
    public function add_limitation(
        string $component,
        string $title,
        string $description,
        string $reason = 'noncompliance',
        string $alternative = '',
    ): bool {
        $title = trim($title);
        $description = trim($description);
        if ($title === '' || $description === '' || !in_array($reason, \local_ltqa11y\local\statement::REASONS, true)) {
            debugging("Invalid accessibility limitation of '{$component}'.", DEBUG_DEVELOPER);
            return false;
        }
        $key = $component . '|' . $title;
        $this->limitations[$key] = [
            'component' => clean_param($component, PARAM_COMPONENT),
            'title' => $title,
            'description' => $description,
            'reason' => $reason,
            'alternative' => trim($alternative),
        ];
        return true;
    }

    /**
     * The collected limitations in the order of their registration.
     *
     * @return array
     */
    public function get_limitations(): array {
        return array_values($this->limitations);
    }
}
