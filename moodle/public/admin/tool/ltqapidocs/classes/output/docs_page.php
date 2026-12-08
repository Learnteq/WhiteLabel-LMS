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

namespace tool_ltqapidocs\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use tool_ltqapidocs\local\catalogue;
use tool_ltqapidocs\local\describer;

/**
 * Admin page with the documentation of the web services of the suite: navigation per component, search, and per
 * function the core definition, the suite metadata and the tables of parameters and return values.
 *
 * @package    tool_ltqapidocs
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class docs_page implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param \stdClass[] $functions All described functions of the suite.
     * @param string $query Search text, empty for all.
     * @param \moodle_url $url Address of the page.
     */
    public function __construct(
        /** @var \stdClass[] All described functions. */
        protected array $functions,
        /** @var string Search text. */
        protected string $query,
        /** @var \moodle_url Address of the page. */
        protected \moodle_url $url
    ) {
    }

    /**
     * Data for the template tool_ltqapidocs/page.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $query = trim($this->query);
        $shown = catalogue::filter($this->functions, $query);
        $hints = 0;
        foreach ($this->functions as $function) {
            $hints += count($function->hints);
        }
        $groups = [];
        foreach ($shown as $function) {
            $groups[$function->component][] = $function;
        }
        ksort($groups, SORT_STRING);
        $components = [];
        foreach ($groups as $component => $functions) {
            $components[] = $this->export_component($component, $functions);
        }
        $downloadurl = new \moodle_url('/admin/tool/ltqapidocs/download.php');
        return [
            'summary' => get_string('summary', 'tool_ltqapidocs', (object) [
                'functions' => count($this->functions),
                'components' => count(array_unique(array_map(fn($f) => $f->component, $this->functions))),
                'undocumented' => catalogue::count_undocumented($this->functions),
                'hints' => $hints,
            ]),
            'downloadurl' => $downloadurl->out(false),
            'searchurl' => $this->url->out_omit_querystring(),
            'query' => $query,
            'hasquery' => $query !== '',
            'resultcount' => get_string('searchresult', 'tool_ltqapidocs', (object) [
                'count' => count($shown),
                'query' => $query,
            ]),
            'showallurl' => $this->url->out_omit_querystring(),
            'hascomponents' => !empty($components),
            'components' => $components,
        ];
    }

    /**
     * Data of one component.
     *
     * @param string $component Component.
     * @param \stdClass[] $functions Its shown functions.
     * @return array
     */
    protected function export_component(string $component, array $functions): array {
        $manager = get_string_manager();
        $first = reset($functions);
        $data = [
            'id' => 'tool-ltqapidocs-c-' . $component,
            'component' => $component,
            'name' => $manager->string_exists('pluginname', $component) ? get_string('pluginname', $component) : $component,
            'count' => get_string('functioncount', 'tool_ltqapidocs', count($functions)),
            'feature' => $first->feature ?? '',
            'hasfeature' => !empty($first->feature),
            'functions' => [],
        ];
        foreach ($functions as $function) {
            $data['functions'][] = $this->export_function($function);
        }
        return $data;
    }

    /**
     * Data of one function.
     *
     * @param \stdClass $function Function.
     * @return array
     */
    protected function export_function(\stdClass $function): array {
        $yes = get_string('yes');
        $no = get_string('no');
        $deprecation = '';
        if ($function->deprecated) {
            $parts = [get_string('deprecated_yes', 'tool_ltqapidocs')];
            $info = $function->deprecation ?? [];
            if (!empty($info['since'])) {
                $parts[] = get_string('deprecated_since', 'tool_ltqapidocs', $info['since']);
            }
            if (!empty($info['replacedBy'])) {
                $parts[] = get_string('deprecated_replacedby', 'tool_ltqapidocs', $info['replacedBy']);
            }
            if (!empty($info['removalNotBefore'])) {
                $parts[] = get_string('deprecated_removal', 'tool_ltqapidocs', $info['removalNotBefore']);
            }
            $deprecation = implode(' ', $parts);
        }
        if ($function->personaldata === null) {
            $personaldata = get_string('personaldata_unknown', 'tool_ltqapidocs');
        } else {
            $personaldata = $function->personaldata ? $yes : $no;
        }
        $params = describer::rows($function->parameters, false);
        $returns = describer::rows($function->returns, true);
        return [
            'id' => 'tool-ltqapidocs-f-' . $function->name,
            'name' => $function->name,
            'description' => $function->description !== '' ? $function->description
                : get_string('nodescription', 'tool_ltqapidocs'),
            'type' => $function->type,
            'capabilities' => $function->capabilities ? implode(', ', $function->capabilities)
                : get_string('nocapabilities', 'tool_ltqapidocs'),
            'ajax' => $function->ajax ? $yes : $no,
            'loginrequired' => $function->loginrequired ? $yes : $no,
            'since' => $function->since !== '' ? $function->since : '-',
            'deprecated' => $function->deprecated,
            'deprecation' => $deprecation !== '' ? $deprecation : $no,
            'feature' => $function->feature ?? get_string('nofeature', 'tool_ltqapidocs'),
            'personaldata' => $personaldata,
            'services' => $function->services ? implode(', ', $function->services)
                : get_string('noservices', 'tool_ltqapidocs'),
            'haserrors' => !empty($function->errors),
            'errors' => array_map(fn($issue) => ['message' => catalogue::issue_message($issue)], $function->errors),
            'hashints' => !empty($function->hints),
            'hints' => array_map(fn($issue) => ['message' => catalogue::issue_message($issue)], $function->hints),
            'paramscaption' => get_string('paramsof', 'tool_ltqapidocs', $function->name),
            'hasparams' => !empty($params),
            'params' => $this->export_rows($params),
            'returnscaption' => get_string('returnsof', 'tool_ltqapidocs', $function->name),
            'hasreturns' => !empty($returns),
            'returns' => $this->export_rows($returns),
        ];
    }

    /**
     * Rows for the template with a class for the indentation.
     *
     * @param array $rows Rows from describer::rows().
     * @return array
     */
    protected function export_rows(array $rows): array {
        foreach ($rows as &$row) {
            $row['depthclass'] = 'tool-ltqapidocs-depth-' . min(4, (int) $row['depth']);
            $row['hasdefault'] = $row['default'] !== '';
            $row['hasdescription'] = $row['description'] !== '';
        }
        return $rows;
    }
}
