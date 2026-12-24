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
 * Output regions of the theme to which plugins add content (EP-01, ADR-0016, US-E28-001).
 *
 * Unlike {@see slot_content}, a region never replaces output of the core. A callback registers a factory; the theme
 * calls every factory on its own and renders the returned renderable. A failing factory only loses its own output,
 * so all work belongs into the factory, not into the callback. The callback checks capability and feature switch
 * itself. Without contributions the page has no additional element.
 *
 * Regions: course_after_sections (course page, below the list of sections).
 *
 * Example callback:
 *
 *     public static function region_extend(\theme_ltq\hook\region_extend $hook): void {
 *         if ($hook->region === \theme_ltq\hook\region_extend::COURSE_AFTER_SECTIONS
 *                 && has_capability('local/example:view', $hook->context)) {
 *             $hook->add('local_example', 100, fn() => new \local_example\output\panel($hook->context));
 *         }
 *     }
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Allows plugins to add content to an output region of theme_ltq, for example the course page.')]
#[\core\attribute\tags('theme_ltq', 'output')]
final class region_extend {
    /** @var string Region on the course page, below the list of sections. */
    public const COURSE_AFTER_SECTIONS = 'course_after_sections';

    /** @var string[] Known region names. */
    public const REGIONS = [self::COURSE_AFTER_SECTIONS];

    /** @var array[] Contributions, each with component, priority and factory. */
    private array $contributions = [];

    /**
     * Constructor.
     *
     * @param string $region Region name, one of REGIONS.
     * @param \context $context Context of the page.
     * @param string $pagetype Page type.
     */
    public function __construct(
        /** @var string Region name. */
        public readonly string $region,
        /** @var \context Context of the page. */
        public readonly \context $context,
        /** @var string Page type. */
        public readonly string $pagetype,
    ) {
        if (!in_array($region, self::REGIONS, true)) {
            throw new \coding_exception('Unknown region: ' . $region);
        }
    }

    /**
     * Add content to the region.
     *
     * @param string $component Frankenstyle name of the component that adds the content.
     * @param int $priority Contributions with a higher priority come first.
     * @param callable $factory Returns a renderable that the core renderer can render (usually templatable), or null.
     * @return void
     */
    public function add(string $component, int $priority, callable $factory): void {
        $this->contributions[] = ['component' => $component, 'priority' => $priority, 'factory' => $factory];
    }

    /**
     * Contributions in output order, stable for equal priorities.
     *
     * @return array[]
     */
    public function get_contributions(): array {
        $contributions = $this->contributions;
        usort($contributions, fn(array $a, array $b) => $b['priority'] <=> $a['priority']);
        return $contributions;
    }
}
