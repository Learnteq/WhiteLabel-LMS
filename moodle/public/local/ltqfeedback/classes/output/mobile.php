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

namespace local_ltqfeedback\output;

use local_ltqfeedback\local\access;
use local_ltqfeedback\local\compat;
use local_ltqfeedback\local\listing;
use local_ltqfeedback\local\seen;

/**
 * "My feedback" in the official Moodle app (US-E04-011, db/mobile.php).
 *
 * The app view shows the same entries as the page, newest first, up to the largest page size of the web service. The
 * template of the app contains no data of persons: entries and texts are passed as other data and bound by the app,
 * so that feedback texts are never compiled as part of the template.
 *
 * @package    local_ltqfeedback
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * Initialisation of the handler: disabled for persons who cannot open "My feedback", for example with the feature
     * switched off; the app then shows no entry and no error (US-E04-011 AK3).
     *
     * @param array $args Arguments of the app.
     * @return array
     */
    public static function mobile_init(array $args): array {
        return [
            'templates' => [],
            'javascript' => '',
            'otherdata' => '',
            'disabled' => !access::can_view(),
        ];
    }

    /**
     * Main view of the app: the entries of the person and the time of the visit.
     *
     * @param array $args Arguments of the app.
     * @return array
     */
    public static function mobile_view(array $args): array {
        global $USER;
        access::require_view();
        $userid = (int) $USER->id;
        $data = listing::get($userid, 0, 0, 0, 0, listing::MAX_PERPAGE);
        seen::set($userid, compat::now());

        $items = [];
        foreach ($data['items'] as $item) {
            $files = [];
            foreach ($item['files'] as $file) {
                $files[] = [
                    'filename' => $file['filename'],
                    'fileurl' => $file['url'],
                    'filesize' => $file['filesize'],
                    'mimetype' => $file['mimetype'],
                    'timemodified' => $file['timemodified'],
                ];
            }
            $items[] = [
                'id' => $item['id'],
                'courseid' => $item['courseid'],
                'cmid' => $item['cmid'],
                'contextlevel' => $item['cmid'] ? 'module' : 'course',
                'contextinstanceid' => $item['cmid'] ?: $item['courseid'],
                'name' => $item['name'],
                'coursename' => $item['coursename'],
                'typename' => $item['typename'],
                'grade' => $item['grade'],
                'feedback' => $item['feedback'],
                'files' => $files,
                'grader' => $item['grader'],
                'time' => userdate($item['time'], get_string('strftimedatetime', 'core_langconfig')),
                'isnew' => $item['isnew'],
                'url' => $item['url'],
            ];
        }
        $strings = [];
        foreach (['course', 'type', 'grade', 'time', 'grader', 'feedback', 'files', 'new', 'empty', 'empty_desc'] as $key) {
            $strings[$key] = get_string($key, 'local_ltqfeedback');
        }
        $strings['summary'] = $data['total'] === 1
            ? get_string('summary_one', 'local_ltqfeedback')
            : get_string('summary', 'local_ltqfeedback', $data['total']);

        return [
            'templates' => [
                [
                    'id' => 'main',
                    'html' => self::template(),
                ],
            ],
            'javascript' => '',
            'otherdata' => [
                'items' => json_encode($items),
                'strings' => json_encode($strings),
            ],
            'files' => [],
        ];
    }

    /**
     * Template of the app (Angular and Ionic). It contains no data; all values come from CONTENT_OTHERDATA.
     *
     * @return string
     */
    public static function template(): string {
        return '<div class="local-ltqfeedback-mobile">'
            . '<p class="ion-padding-horizontal">{{ CONTENT_OTHERDATA.strings.summary }}</p>'
            . '<ion-list *ngIf="CONTENT_OTHERDATA.items.length">'
            . '<ion-item class="ion-text-wrap" *ngFor="let item of CONTENT_OTHERDATA.items">'
            . '<ion-label>'
            . '<h2>{{ item.name }} <ion-badge *ngIf="item.isnew" color="primary">'
            . '{{ CONTENT_OTHERDATA.strings.new }}</ion-badge></h2>'
            . '<p>{{ CONTENT_OTHERDATA.strings.course }}: {{ item.coursename }}</p>'
            . '<p>{{ CONTENT_OTHERDATA.strings.type }}: {{ item.typename }}</p>'
            . '<p *ngIf="item.grade">{{ CONTENT_OTHERDATA.strings.grade }}: {{ item.grade }}</p>'
            . '<p>{{ CONTENT_OTHERDATA.strings.time }}: {{ item.time }}</p>'
            . '<p *ngIf="item.grader">{{ CONTENT_OTHERDATA.strings.grader }}: {{ item.grader }}</p>'
            . '<div *ngIf="item.feedback"><h3>{{ CONTENT_OTHERDATA.strings.feedback }}</h3>'
            . '<core-format-text [text]="item.feedback" [contextLevel]="item.contextlevel" '
            . '[contextInstanceId]="item.contextinstanceid" [courseId]="item.courseid"></core-format-text></div>'
            . '<div *ngIf="item.files.length"><h3>{{ CONTENT_OTHERDATA.strings.files }}</h3>'
            . '<core-files [files]="item.files" component="local_ltqfeedback" [componentId]="item.id"></core-files></div>'
            . '</ion-label>'
            . '</ion-item>'
            . '</ion-list>'
            . '<div class="ion-padding" *ngIf="!CONTENT_OTHERDATA.items.length">'
            . '<h2>{{ CONTENT_OTHERDATA.strings.empty }}</h2>'
            . '<p>{{ CONTENT_OTHERDATA.strings.empty_desc }}</p>'
            . '</div>'
            . '</div>';
    }
}
