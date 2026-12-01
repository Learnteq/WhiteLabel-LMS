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

namespace local_ltqbuilder\output;

use local_ltqbuilder\local\checks\result;
use local_ltqbuilder\local\feature;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;
use local_ltqbuilder\persistent\page;
use local_ltqbuilder\persistent\revision;

/**
 * Shared set up and template contexts of the administration pages.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class admin {
    /**
     * Set up an administration page of the builder: login, capability, navigation, feature flag.
     *
     * @param \moodle_url $url Address of the page.
     * @param page|null $page Builder page shown, null for the list.
     * @param string $capability Capability required in the context of the page.
     * @return bool False if the feature is off; a notice was printed and the caller must stop.
     */
    public static function setup(\moodle_url $url, ?page $page, string $capability = 'local/ltqbuilder:edit'): bool {
        global $PAGE, $OUTPUT, $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $context = $page ? $page->get_context() : \context_system::instance();
        require_login();
        require_capability('local/ltqbuilder:edit', $context);
        require_capability($capability, $context);
        admin_externalpage_setup('local_ltqbuilder_pages', '', null, $url, ['pagelayout' => 'admin']);
        $PAGE->set_url($url);
        if ($page !== null) {
            $title = self::page_title_html($page);
            $PAGE->navbar->add($title, new \moodle_url('/local/ltqbuilder/view.php', ['id' => $page->get('id')]));
            $PAGE->set_title(get_string('pagetitle', 'local_ltqbuilder', $title));
        } else {
            $PAGE->set_title(get_string('pages', 'local_ltqbuilder'));
        }
        if (!feature::enabled($context)) {
            echo $OUTPUT->header();
            echo $OUTPUT->heading(get_string('pages', 'local_ltqbuilder'));
            echo $OUTPUT->notification(get_string('featuredisabled_page', 'local_ltqbuilder'), 'info', false);
            echo $OUTPUT->footer();
            return false;
        }
        return true;
    }

    /**
     * Title of a page from its latest document.
     *
     * @param page $page Page.
     * @return string Plain text.
     */
    public static function page_title(page $page): string {
        $draft = page_manager::get_draft($page);
        if ($draft) {
            $doc = json_decode($draft->get('document'));
            if (isset($doc->meta->title) && is_string($doc->meta->title)) {
                return $doc->meta->title;
            }
        }
        return get_string('kind:' . $page->get('kind'), 'local_ltqbuilder');
    }

    /**
     * Title of a page escaped for HTML output: headings, notifications, breadcrumb and the title element.
     *
     * The title comes from the document, which anybody with local/ltqbuilder:edit may change, so it is never
     * passed to HTML unescaped (QA-B0.1.0-007).
     *
     * @param page $page Page.
     * @return string HTML.
     */
    public static function page_title_html(page $page): string {
        return s(self::page_title($page));
    }

    /**
     * Status of a page.
     *
     * @param page $page Page.
     * @return array Text and badge class.
     */
    public static function page_status(page $page): array {
        $published = (int) $page->get('publishedrevid');
        if (!$published) {
            return [get_string('status:draft', 'local_ltqbuilder'), 'secondary'];
        }
        if ($published === (int) $page->get('draftrevid')) {
            return [get_string('status:published', 'local_ltqbuilder'), 'success'];
        }
        return [get_string('status:publishedchanged', 'local_ltqbuilder'), 'warning'];
    }

    /**
     * Context of the template check_result.
     *
     * @param result $result Check result.
     * @return array
     */
    public static function check_context(result $result): array {
        $map = function (array $finding): array {
            return [
                'rule' => $finding['rule'] === 'UNAVAILABLE' ? '' : $finding['rule'],
                'message' => result::message($finding),
                'location' => self::location($finding),
                'pointer' => $finding['pointer'],
            ];
        };
        $errors = array_map($map, $result->get_by_severity(result::ERROR));
        $warnings = array_map($map, $result->get_by_severity(result::WARNING));
        $summary = get_string('checksummary', 'local_ltqbuilder', (object) [
            'errors' => count($errors),
            'warnings' => count($warnings),
        ]);
        return [
            'errorcount' => count($errors),
            'warningcount' => count($warnings),
            'summary' => $summary,
            'haserrors' => $errors !== [],
            'errors' => $errors,
            'haswarnings' => $warnings !== [],
            'warnings' => $warnings,
            'passed' => implode(', ', $result->get_passed_rules()),
        ];
    }

    /**
     * Location of a finding for people: section, block and block type.
     *
     * @param array $finding Finding.
     * @return string
     */
    public static function location(array $finding): string {
        if ($finding['blockid'] === '') {
            return get_string('location:page', 'local_ltqbuilder');
        }
        $type = registry::get($finding['blocktype']);
        return get_string('location:block', 'local_ltqbuilder', (object) [
            'section' => $finding['section'],
            'position' => $finding['position'],
            'type' => $type ? $type->get_title() : $finding['blocktype'],
        ]);
    }

    /**
     * Text explaining why publication is blocked, naming the first error (US-E13-009 AK1).
     *
     * @param result $result Check result.
     * @return string
     */
    public static function blocked_message(result $result): string {
        $errors = $result->get_by_severity(result::ERROR);
        // The first error in the order of the document, page level findings first.
        usort($errors, fn($a, $b) => [$a['position'], $a['rule']] <=> [$b['position'], $b['rule']]);
        $first = $errors[0] ?? null;
        if ($first === null) {
            return '';
        }
        return get_string('publishblockedfirst', 'local_ltqbuilder', (object) [
            'count' => $result->count_errors(),
            'rule' => $first['rule'],
            'message' => result::message($first),
            'location' => self::location($first),
        ]);
    }

    /**
     * Status of a revision.
     *
     * @param revision $revision Revision.
     * @return string
     */
    public static function revision_status(revision $revision): string {
        return get_string('status:' . $revision->get('status'), 'local_ltqbuilder');
    }

    /**
     * Short text of a block level comparison.
     *
     * @param array $diff Result of page_manager::diff().
     * @return string
     */
    public static function diff_text(array $diff): string {
        $parts = [];
        foreach (['added', 'removed', 'changed'] as $kind) {
            if ($diff[$kind]) {
                $parts[] = get_string('diff:' . $kind, 'local_ltqbuilder', count($diff[$kind]));
            }
        }
        return $parts ? implode(', ', $parts) : get_string('diff:none', 'local_ltqbuilder');
    }
}
