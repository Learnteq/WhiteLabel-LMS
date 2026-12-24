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
 * Language strings of block_ltqnext (German).
 *
 * @package    block_ltqnext
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alldone'] = 'Alles erledigt';
$string['alldone_desc'] = 'In Ihren Kursen ist gerade nichts offen. Neue Aktivitäten erscheinen hier, sobald Lehrende sie freigeben.';
$string['apply'] = 'Übernehmen';
$string['cachedef_courses'] = 'Stempel der Kurse nach Änderungen an Rechten oder Gruppen';
$string['cachedef_items'] = 'Nächste Aktivitäten je Person (Dashboard und Kursseiten)';
$string['continuelearning'] = 'Weiter lernen';
$string['countlabel'] = 'Angezeigte weitere Aktivitäten';
$string['coursealldone_desc'] = 'Sie haben alle Aktivitäten dieses Kurses abgeschlossen.';
$string['coursetitle'] = 'Weiter lernen';
$string['details'] = '{$a->name}, Kurs {$a->course}';
$string['detailsdue'] = '{$a->name}, Kurs {$a->course}, {$a->due}';
$string['dueon'] = 'Frist {$a}';
$string['feature_next'] = 'Als Nächstes und Weiter lernen';
$string['feature_next_desc'] = 'Block mit den nächsten offenen Aktivitäten auf dem Dashboard und dem Fortschritt mit „Weiter lernen“ auf der Kursseite.';
$string['furtheractivities'] = 'Weitere Aktivitäten';
$string['incourse'] = 'Kurs {$a}';
$string['ltqnext:addinstance'] = 'Neuen Block Als Nächstes hinzufügen';
$string['ltqnext:myaddinstance'] = 'Neuen Block Als Nächstes zum Dashboard hinzufügen';
$string['milestone'] = 'Meilenstein erreicht: Sie haben {$a} % dieses Kurses abgeschlossen.';
$string['nextdeadline'] = 'Nächste Frist:';
$string['nocourses'] = 'Noch keine Kurse';
$string['nocourses_desc'] = 'Sie sind noch in keinem Kurs eingeschrieben. Offene Kurse können Sie im Kurskatalog selbst belegen.';
$string['opencatalogue'] = 'Kurskatalog öffnen';
$string['overduesince'] = 'Überfällig seit {$a}';
$string['percent'] = '{$a} %';
$string['planbehind'] = '{$a} Aktivitäten hinter Ihrem Plan';
$string['planbehindone'] = '1 Aktivität hinter Ihrem Plan';
$string['planontrack'] = 'Im Plan';
$string['pluginname'] = 'Als Nächstes';
$string['privacy:metadata:core_cache'] = 'Die berechnete Liste der nächsten Aktivitäten einer Person liegt höchstens zehn Minuten im Anwendungs-Cache und wird entfernt, sobald sich Abschluss, Einschreibung oder Besuche der Person ändern.';
$string['privacy:metadata:core_calendar'] = 'Der Block liest die Aktionsereignisse des Kalenders, um Fristen zu finden; er speichert nichts im Kalender.';
$string['privacy:metadata:core_completion'] = 'Der Block liest den Abschluss von Aktivitäten und die zuletzt besuchte Aktivität aus den Logdaten; er speichert keine Kopie.';
$string['privacy:metadata:preference:collapsed'] = 'Ob die Liste der weiteren Aktivitäten eingeklappt ist.';
$string['privacy:metadata:preference:count'] = 'Anzahl der weiteren Aktivitäten, die der Block zeigt.';
$string['privacy:metadata:preference:milestone'] = 'Je Kurs: der höchste Fortschritts-Meilenstein, der Ihnen schon gemeldet wurde.';
$string['privacy:metadata:preference:target'] = 'Je Kurs: Ihr eigenes Zieldatum, der Zeitpunkt der Festlegung und die damals offenen Aktivitäten.';
$string['privacy:preference:collapsed'] = 'Liste der weiteren Aktivitäten im Block Als Nächstes eingeklappt';
$string['privacy:preference:count'] = 'Anzahl der weiteren Aktivitäten im Block Als Nächstes';
$string['privacy:preference:milestone'] = 'Höchster gemeldeter Meilenstein im Kurs mit der ID {$a}';
$string['privacy:preference:target'] = 'Eigenes Zieldatum für den Kurs mit der ID {$a}';
$string['progresscount'] = '{$a->completed} von {$a->total} Aktivitäten abgeschlossen';
$string['progresslabel'] = 'Kurs {$a->course}: zu {$a->percent} % abgeschlossen, {$a->completed} von {$a->total} Aktivitäten';
$string['source_continue'] = 'Weiter, wo Sie aufgehört haben';
$string['source_deadline'] = 'Frist';
$string['source_next'] = 'Nächste offene Aktivität';
$string['source_start'] = 'Start des Kurses';
$string['startcourse'] = 'Kurs starten';
$string['targetdate'] = 'Ihr Zieldatum: {$a}';
$string['targetedit'] = 'Zieldatum ändern';
$string['targetinvalid'] = 'Das Zieldatum wurde nicht gespeichert. Wählen Sie heute oder ein späteres Datum.';
$string['targetlabel'] = 'Zieldatum';
$string['targetownonly'] = 'Ein Zieldatum kann nur die betroffene Person selbst festlegen.';
$string['targetprivate'] = 'Ihr Zieldatum sehen hier nur Sie. Lehrende und Berichte zeigen es nicht.';
$string['targetremove'] = 'Zieldatum entfernen';
$string['targetsave'] = 'Zieldatum speichern';
$string['targetset'] = 'Eigenes Zieldatum festlegen';
