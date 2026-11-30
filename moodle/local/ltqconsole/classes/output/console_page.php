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

namespace local_ltqconsole\output;

use local_ltqconsole\api\features;
use local_ltqconsole\local\declaration;
use renderer_base;

/**
 * Feature list of the control console for one context.
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class console_page implements \renderable, \templatable {
    /**
     * Constructor.
     *
     * @param \context $context System, category or course context.
     * @param bool $canmanage Whether the user may switch flags in the context.
     */
    public function __construct(
        /** @var \context Context of the page. */
        protected \context $context,
        /** @var bool Whether the user may switch flags. */
        protected bool $canmanage,
    ) {
    }

    /**
     * Data for the template local_ltqconsole/console.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $issystem = $this->context->contextlevel === CONTEXT_SYSTEM;
        $actionurl = new \moodle_url('/local/ltqconsole/index.php');
        $rows = [];
        foreach (features::get_declarations() as $declaration) {
            $rows[] = $this->export_row($declaration);
        }
        $deviations = $issystem ? $this->export_deviations() : [];

        return [
            'issystem' => $issystem,
            'contextname' => $this->context->get_context_name(false),
            'levelname' => get_string('level' . declaration::level_name($this->context->contextlevel), 'local_ltqconsole'),
            'systemurl' => (new \moodle_url('/local/ltqconsole/index.php'))->out(false),
            'actionurl' => $actionurl->out(false),
            'contextid' => $this->context->id,
            'sesskey' => sesskey(),
            'canmanage' => $this->canmanage,
            'features' => $rows,
            'hasfeatures' => !empty($rows),
            'deviations' => $deviations,
            'hasdeviations' => !empty($deviations),
        ];
    }

    /**
     * Export one row of the feature table.
     *
     * @param declaration $declaration Declaration.
     * @return array
     */
    protected function export_row(declaration $declaration): array {
        $key = $declaration->key;
        $own = features::get_own_state($key, $this->context);
        $inherited = features::get_inherited_state($key, $this->context);
        $configured = $own ?? $inherited;
        $enabled = features::enabled($key, $this->context);
        $levelallowed = $declaration->allows_level($this->context->contextlevel);
        $packageallowed = features::is_package_allowed($key);
        $approvalmissing = $declaration->requiresapproval && !features::has_valid_approval($key, $this->context);

        $notes = [];
        if (!$packageallowed) {
            $notes[] = get_string('notinpackage', 'local_ltqconsole');
        } else if (!$levelallowed) {
            $notes[] = get_string('levelnotswitchable', 'local_ltqconsole');
        }
        if ($approvalmissing) {
            $notes[] = get_string('approvalmissing', 'local_ltqconsole');
        }
        $missingdependencies = [];
        $dependencies = [];
        foreach ($declaration->dependencies as $dependency) {
            $dependencydeclaration = features::get_declaration($dependency);
            $dependencyenabled = $dependencydeclaration !== null && features::enabled($dependency, $this->context);
            $dependencies[] = [
                'title' => $dependencydeclaration ? $dependencydeclaration->get_title() : $dependency,
                'enabled' => $dependencyenabled,
            ];
            if (!$dependencyenabled) {
                $missingdependencies[] = $dependencydeclaration ? $dependencydeclaration->get_title() : $dependency;
            }
        }
        if ($configured && $missingdependencies) {
            $notes[] = get_string('dependencymissing', 'local_ltqconsole', implode(', ', $missingdependencies));
        }

        $switchable = $this->canmanage && $levelallowed && $packageallowed && !($approvalmissing && !$configured);
        $title = $declaration->get_title();
        $count = $configured ? $declaration->count_data($this->context) : null;
        // The message is shown as markup in the dialog, the title comes from another component.
        $confirmmessage = $count === null
            ? get_string('confirmoff', 'local_ltqconsole', s($title))
            : get_string('confirmoffcount', 'local_ltqconsole', (object) ['title' => s($title), 'count' => $count]);

        return [
            'key' => $key,
            'domid' => self::dom_id($key),
            'title' => $title,
            'showkey' => $title !== $key,
            'description' => $declaration->get_description(),
            'dependencies' => $dependencies,
            'hasdependencies' => !empty($dependencies),
            'checked' => $configured,
            'statelabel' => get_string($configured ? 'stateon' : 'stateoff', 'local_ltqconsole'),
            'isinherited' => $own === null,
            'sourcelabel' => get_string($this->get_source_identifier($own), 'local_ltqconsole'),
            'enabled' => $enabled,
            'effectivelabel' => get_string($enabled ? 'effectiveon' : 'effectiveoff', 'local_ltqconsole'),
            'switchable' => $switchable,
            'showcontrols' => $this->canmanage && $levelallowed,
            'nextstate' => $configured ? 'off' : 'on',
            'confirm' => $configured,
            'confirmmessage' => $confirmmessage,
            'canreset' => $switchable && $own !== null,
            'notes' => array_map(fn(string $note) => ['text' => $note], $notes),
            'hasnotes' => !empty($notes),
        ];
    }

    /**
     * Id of the table row of a key. The switch has the suffix -switch.
     *
     * @param string $key Feature key.
     * @return string
     */
    public static function dom_id(string $key): string {
        return 'ltq-feature-' . preg_replace('/[^a-z0-9]+/', '-', $key);
    }

    /**
     * String identifier describing where the configured value comes from.
     *
     * @param bool|null $own Value stored in the context itself.
     * @return string
     */
    protected function get_source_identifier(?bool $own): string {
        if ($own !== null) {
            return 'sourceown';
        }
        return $this->context->contextlevel === CONTEXT_SYSTEM ? 'sourcedefault' : 'sourceinherited';
    }

    /**
     * Entries below the instance level, with a link to their context.
     *
     * @return array
     */
    protected function export_deviations(): array {
        $result = [];
        $flags = features::get_deviations();
        // Load all contexts with one query instead of one per entry.
        \core\context_helper::preload_contexts_by_id(array_map(fn($flag) => (int) $flag->get('contextid'), $flags));
        foreach ($flags as $flag) {
            $declaration = features::get_declaration($flag->get('feature'));
            $context = \context::instance_by_id($flag->get('contextid'), IGNORE_MISSING);
            if (!$context) {
                continue;
            }
            $result[] = [
                'title' => $declaration ? $declaration->get_title() : $flag->get('feature'),
                'contextname' => $context->get_context_name(true),
                'statelabel' => get_string($flag->get('state') ? 'stateon' : 'stateoff', 'local_ltqconsole'),
                'url' => (new \moodle_url('/local/ltqconsole/index.php', ['contextid' => $context->id]))->out(false),
            ];
        }
        return $result;
    }
}
