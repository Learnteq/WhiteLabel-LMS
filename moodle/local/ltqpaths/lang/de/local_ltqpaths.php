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
 * German strings of local_ltqpaths.
 *
 * @package    local_ltqpaths
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action_first'] = 'Erster Schritt, bleibt offen';
$string['action_keep'] = 'Behält die eigene Voraussetzung';
$string['action_locked'] = 'Bleibt ohne Voraussetzung, Sie dürfen sie nicht bearbeiten';
$string['action_replace'] = 'Voraussetzung wird ersetzt, verlangt: {$a}';
$string['action_replacefirst'] = 'Voraussetzung wird entfernt, erster Schritt bleibt offen';
$string['action_set'] = 'Verlangt: {$a}';
$string['action_unchanged'] = 'Verlangt bereits: {$a}';
$string['applied'] = 'Lernpfad gesetzt: {$a->set} Aktivitäten mit Voraussetzung versehen, {$a->replaced} Voraussetzungen ersetzt, {$a->kept} behalten, {$a->unchanged} schon vorhanden.';
$string['apply'] = 'Linear freischalten';
$string['currentrestriction'] = 'Voraussetzung jetzt';
$string['feature_paths'] = 'Lernpfad-Assistent';
$string['feature_paths_desc'] = 'Macht die Aktivitäten eines Kurses in einem Schritt zu einem linearen Lernpfad, mit den Voraussetzungen des Kerns.';
$string['intro'] = 'Der Assistent macht die Aktivitäten dieses Kurses zu einem Pfad: Jede Aktivität öffnet sich, wenn die Aktivität davor abgeschlossen ist. Er nutzt die Voraussetzungen von Moodle; Sie können jede Aktivität danach wie gewohnt ändern.';
$string['keptinfo'] = 'Einige Aktivitäten haben schon eine eigene Voraussetzung. Sie behalten sie, außer Sie wählen unten das Ersetzen.';
$string['ltqpaths:manage'] = 'Lernpfad-Assistenten verwenden';
$string['noactivities'] = 'Dieser Kurs hat noch keine Aktivitäten.';
$string['norestriction'] = 'Keine';
$string['overwrite'] = 'Voraussetzungen von Aktivitäten ersetzen, die schon eine eigene haben';
$string['overwrite_help'] = 'Ohne diese Auswahl behalten Aktivitäten mit eigener Voraussetzung diese und gehören nicht zum Pfad. Mit ihr wird ihre Voraussetzung durch die des Pfads ersetzt; die alte Voraussetzung geht verloren.';
$string['planned'] = 'Mit dem Pfad';
$string['pluginname'] = 'Lernpfad-Assistent';
$string['position'] = 'Schritt';
$string['previewheader'] = 'Aktivitäten des Kurses und was der Pfad ändert';
$string['privacy:metadata'] = 'Der Lernpfad-Assistent speichert keine personenbezogenen Daten. Er setzt Voraussetzungen des Kerns für Aktivitäten.';
$string['problem_activities'] = 'Ein Pfad braucht mindestens zwei Aktivitäten, und die frühere braucht die Abschlussverfolgung.';
$string['problem_availability'] = 'Voraussetzungen sind auf dieser Website ausgeschaltet.';
$string['problem_completion'] = 'Die Abschlussverfolgung ist auf dieser Website oder in diesem Kurs ausgeschaltet.';
$string['untracked'] = 'Ohne Abschlussverfolgung: Der nächste Schritt wartet nicht auf diese Aktivität.';
