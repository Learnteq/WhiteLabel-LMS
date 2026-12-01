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

namespace theme_ltq\hook;

/**
 * Hook through which plugins fill a slot of the theme (ADR-0015 decision 1, ADR-0014).
 *
 * The theme dispatches the hook while it renders a layout that has a slot. A callback adds HTML that it rendered
 * and escaped itself. When no callback adds content, the theme shows the core output unchanged. The theme does not
 * know which plugin fills a slot.
 *
 * Slots: frontpage (active), login (prepared, not dispatched yet), dashboard and coursehome (R2).
 *
 * Example callback in db/hooks.php of a plugin:
 *
 *     ['hook' => \theme_ltq\hook\slot_content::class, 'callback' => [hook_callbacks::class, 'slot_content']]
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to fill a slot of theme_ltq, for example the front page.')]
#[\core\attribute\tags('theme_ltq', 'output')]
final class slot_content {
    /** @var string Slot on the site front page, above the core front page content. */
    public const FRONTPAGE = 'frontpage';

    /** @var string Slot on the login page; the output of the core (login form) is placed at CORE_MARKER. */
    public const LOGIN = 'login';

    /**
     * @var string Marker in the content of the slot login where the theme places the output of the core: the login
     *     form with identity providers and messages. The core form is never replaced. Without the marker the content
     *     is placed before the output of the core.
     */
    public const CORE_MARKER = '<!--ltq-slot:core-->';

    /** @var string[] Known slot names. */
    public const SLOTS = [self::FRONTPAGE, self::LOGIN];

    /** @var array[] Added fragments, each with html, component and priority. */
    private array $fragments = [];

    /**
     * Constructor.
     *
     * @param string $slot Slot name, one of SLOTS.
     * @param \moodle_page $page Page that is rendered.
     */
    public function __construct(
        /** @var string Slot name. */
        public readonly string $slot,
        /** @var \moodle_page Page that is rendered. */
        public readonly \moodle_page $page,
    ) {
        if (!in_array($slot, self::SLOTS, true)) {
            throw new \coding_exception('Unknown slot: ' . $slot);
        }
    }

    /**
     * Add rendered HTML to the slot. The caller is responsible for escaping and for the capability checks.
     *
     * @param string $html Rendered HTML.
     * @param string $component Frankenstyle name of the component that adds the content.
     * @param int $priority Fragments with a higher priority come first.
     * @return void
     */
    public function add_content(string $html, string $component, int $priority = 100): void {
        if (trim($html) === '') {
            return;
        }
        $this->fragments[] = ['html' => $html, 'component' => $component, 'priority' => $priority];
    }

    /**
     * Whether any callback added content.
     *
     * @return bool
     */
    public function has_content(): bool {
        return $this->fragments !== [];
    }

    /**
     * Components that added content, in output order.
     *
     * @return string[]
     */
    public function get_components(): array {
        return array_column($this->sorted(), 'component');
    }

    /**
     * Content of the slot in output order.
     *
     * @return string
     */
    public function get_content(): string {
        return implode("\n", array_column($this->sorted(), 'html'));
    }

    /**
     * Fragments sorted by priority, stable for equal priorities.
     *
     * @return array[]
     */
    private function sorted(): array {
        $fragments = $this->fragments;
        $order = array_keys($fragments);
        array_multisort(array_column($fragments, 'priority'), SORT_DESC, $order, SORT_ASC, $fragments);
        return $fragments;
    }
}
