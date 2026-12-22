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


/**
 * German strings of local_ltqreports.
 *
 * @package    local_ltqreports
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action'] = 'Aktion';
$string['create'] = 'Bericht erstellen';
$string['created'] = 'Bericht aus der Vorlage erstellt. Sie können Spalten, Bedingungen und Filter ändern; die Vorlage bleibt unverändert.';
$string['createfrom'] = 'Bericht aus der Vorlage {$a} erstellen';
$string['description'] = 'Beschreibung';
$string['disabled'] = 'Die Berichtsvorlagen sind ausgeschaltet. Berichte, die aus Vorlagen erstellt wurden, funktionieren weiter unter „Eigene Berichte“.';
$string['error_sourceunavailable'] = 'Die Berichtsquelle dieser Vorlage ist auf dieser Website nicht verfügbar.';
$string['error_templatebroken'] = 'Die Vorlage {$a} passt nicht zu den Berichtsquellen dieser Website. Es wurde kein Bericht erstellt.';
$string['error_unknowntemplate'] = 'Diese Berichtsvorlage gibt es nicht.';
$string['feature_templates'] = 'Berichtsvorlagen';
$string['feature_templates_desc'] = 'Fertige Vorlagen für eigene Berichte zu Kursabschluss, Aktivität und Einschreibungen. Ein Bericht aus einer Vorlage ist ein gewöhnlicher eigener Bericht.';
$string['heading_completed'] = 'Abgeschlossen';
$string['heading_enrolments'] = 'Einschreibungen';
$string['heading_share'] = 'Anteil abgeschlossen (von denen mit Abschlussdatensatz)';
$string['intro'] = 'Eine Vorlage erstellt einen eigenen Bericht, in dem Spalten, Bedingungen und Filter schon gesetzt sind. Sie können den Bericht danach wie jeden anderen eigenen Bericht bearbeiten.';
$string['limitreached'] = 'Die Website hat die Höchstzahl eigener Berichte erreicht. Ein neuer Bericht lässt sich erst erstellen, wenn ein anderer gelöscht wurde.';
$string['pluginname'] = 'Berichtsvorlagen';
$string['privacy:metadata'] = 'Das Plugin speichert, aus welcher Vorlage ein Bericht erstellt wurde, ohne Bezug zu einer Person. Die Berichte selbst gehören zum Report Builder.';
$string['reportsfrom'] = 'Berichte aus dieser Vorlage';
$string['template'] = 'Vorlage';
$string['template_completionbycategory'] = 'Abschluss je Kategorie';
$string['template_completionbycategory_desc'] = 'Zahl der aktiven Einschreibungen und der Abschlüsse je Kursbereich. Der Anteil zählt nur Teilnehmende, für die die Website einen Abschlussdatensatz führt: wer keinen hat, zählt im Anteil weder als abgeschlossen noch als offen.';
$string['template_completionbycourse'] = 'Abschlussquote je Kurs';
$string['template_completionbycourse_desc'] = 'Zahl der aktiven Einschreibungen und der Abschlüsse je Kurs. Der Anteil zählt nur Teilnehmende, für die die Website einen Abschlussdatensatz führt: wer keinen hat, zählt im Anteil weder als abgeschlossen noch als offen.';
$string['template_courseaccess'] = 'Letzter Kurszugriff';
$string['template_courseaccess_desc'] = 'Wann jede aktive teilnehmende Person ihre Kurse zuletzt geöffnet hat.';
$string['template_coursecompletion'] = 'Kursabschluss je Kurs';
$string['template_coursecompletion_desc'] = 'Alle aktiven Teilnehmenden jedes Kurses mit Abschlussstatus und Abschlussdatum. Der Status bleibt leer, wenn es für die Person keinen Abschlussdatensatz gibt.';
$string['template_enrolmentsbycourse'] = 'Einschreibungen je Kurs, letzte 30 Tage';
$string['template_enrolmentsbycourse_desc'] = 'Zahl der neuen Einschreibungen der letzten 30 Tage je Kurs. Der Zeitraum ist eine Bedingung, die Sie ändern können.';
$string['template_enrolmentsperiod'] = 'Einschreibungen je Zeitraum';
$string['template_enrolmentsperiod_desc'] = 'Jede Einschreibung der letzten 30 Tage mit Kurs, Person und Einschreibemethode. Der Zeitraum ist eine Bedingung, die Sie ändern können.';
$string['template_inactive30'] = 'Inaktive Teilnehmende, 30 Tage';
$string['template_inactive30_desc'] = 'Konten, die seit 30 Tagen nicht auf der Website waren oder sich nie angemeldet haben, ohne gesperrte Konten.';
$string['template_neveraccessed'] = 'Eingeschrieben, nie im Kurs';
$string['template_neveraccessed_desc'] = 'Aktive Teilnehmende, die einen Kurs, in den sie eingeschrieben sind, nie geöffnet haben.';
$string['templates'] = 'Berichtsvorlagen';
$string['toreports'] = 'Zu den eigenen Berichten';
$string['unavailable'] = 'Auf dieser Website nicht verfügbar';
