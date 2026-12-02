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
 * German language strings of local_ltqassessment.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['affected'] = 'Für {$a->affected} von {$a->graded} Teilnehmenden mit Noten ändert sich die Endnote.';
$string['affectednone'] = 'Im Kurs sind noch keine Noten erfasst. Das Schema ändert keine Endnote.';
$string['applied'] = 'Das Notenschema wurde gespeichert. „Bewertungsbuch einrichten“ zeigt die neuen Kategorien, Aggregationen und Gewichte.';
$string['assignment_desc'] = 'Wählen Sie für jede bewertete Aktivität die Kategorie, in der sie zählt.';
$string['calc_points'] = '({$a->terms}) / {$a->total} = {$a->final} %';
$string['calc_points_part'] = '{$a->percent} % × {$a->points}';
$string['calc_weighted'] = '{$a->terms} = {$a->final} %';
$string['calc_weighted_part'] = '{$a->factor} × {$a->percent} %';
$string['calculation'] = 'Rechenweg';
$string['categories'] = 'Kategorien';
$string['categories_desc'] = 'Bis zu {$a} Kategorien unter der Kurssumme. Leere Felder werden ignoriert; vorhandene Kategorien mit gleichem Namen werden weiterverwendet.';
$string['categoryn'] = 'Kategorie {$a}';
$string['confirmscheme'] = 'Ich habe die Vorschau geprüft und möchte das Schema im Bewertungsbuch speichern.';
$string['error_categoryduplicate'] = 'Der Name „{$a}“ kommt mehrfach vor.';
$string['error_categoryempty'] = 'Die Kategorie „{$a}“ hat eine Höchstpunktzahl von 0. Ordnen Sie ihr mindestens eine Aktivität mit Punkten zu oder entfernen Sie sie.';
$string['error_confirm'] = 'Bestätigen Sie, dass Sie die Vorschau geprüft haben.';
$string['error_itemunassigned'] = 'Ordnen Sie „{$a}“ einer Kategorie zu. Bei gewichteten Kategorien zählt jede Aktivität in einer Kategorie.';
$string['error_maxgrade'] = 'Geben Sie eine Punktzahl von 1 bis {$a} ein.';
$string['error_modname'] = 'Wählen Sie einen Aktivitätstyp.';
$string['error_nocategories'] = 'Gewichtete Kategorien brauchen mindestens eine Kategorie.';
$string['error_noitems'] = 'Der Kurs hat noch keine bewerteten Aktivitäten. Legen Sie zuerst Aktivitäten mit Bewertung an.';
$string['error_passpercent'] = 'Geben Sie eine Bestehensgrenze größer als 0 und höchstens 100 Prozent ein.';
$string['error_presetnotfound'] = 'Das Preset gibt es nicht.';
$string['error_scale'] = 'Wählen Sie eine Skala.';
$string['error_weightrange'] = 'Geben Sie für „{$a}“ ein Gewicht von 0 bis 100 Prozent ein.';
$string['error_weightsum'] = 'Summe {$a->sum} %. Die Gewichte müssen zusammen 100 % ergeben. Passen Sie die Kategorie „{$a->category}“ an.';
$string['eventgradeschemeapplied'] = 'Notenschema angewendet';
$string['eventgradeschemereverted'] = 'Notenschema rückgängig gemacht';
$string['eventpresetapplied'] = 'Bewertungs-Preset angewendet';
$string['example'] = 'Beispiel {$a}';
$string['examplecolumn'] = 'Beispiel';
$string['feature_gradescheme'] = 'Assistent für Notenschema';
$string['feature_gradescheme_desc'] = 'Geführte Einrichtung von Notenschema, Kategorien und Gewichten mit Vorschau der Endnote im Kursmenü. Ausgeschaltet bleibt das gespeicherte Schema wirksam.';
$string['feature_presets'] = 'Bewertungs-Presets';
$string['feature_presets_desc'] = 'Presets der Instanz im Einstellungsformular von Aufgaben und Tests, zum Beispiel Rastervorlagen, anonyme Bewertung und Selbsttests.';
$string['featuredisabled'] = 'Diese Funktion ist ausgeschaltet.';
$string['feedbackduring'] = 'Rückmeldung während des Versuchs zeigen';
$string['feedbackduring_help'] = 'Zeigt der Lernenden direkt nach „Prüfen“, ob die Antwort richtig ist, die Punkte sowie das spezifische und allgemeine Feedback, damit sie es erneut versuchen kann.';
$string['finalgrade'] = 'Endnote';
$string['gradescheme'] = 'Notenschema einrichten';
$string['gradescheme_intro'] = 'Legen Sie Notenschema, Kategorien und deren Gewichte in vier Schritten fest. Die Vorschau zeigt, wie die Endnote berechnet wird, bevor sich im Bewertungsbuch etwas ändert.';
$string['itemlabel'] = '{$a->name} ({$a->points} Punkte)';
$string['itemlabel_excluded'] = '{$a->name} ({$a->points} Punkte, Gewicht 0, zählt nicht für die Endnote)';
$string['letter_failed'] = 'nicht bestanden';
$string['letter_passed'] = 'bestanden';
$string['letters'] = 'Notenbuchstaben';
$string['letters_help'] = 'Notenbuchstaben wandeln den Prozentwert der Kurssumme in eine Note um. „Unverändert lassen“ ändert nichts; „Übernehmen“ entfernt die eigenen Notenbuchstaben des Kurses, dann gelten die der Kategorie oder der Website.';
$string['letters_ihk'] = 'Noten 1 bis 6 (IHK)';
$string['letters_inherit'] = 'Von Kategorie oder Website übernehmen';
$string['letters_keep'] = 'Unverändert lassen';
$string['letters_passfail'] = 'Bestanden oder nicht bestanden';
$string['letters_points15'] = 'Punkte 15 bis 0 (Oberstufe)';
$string['letters_university'] = 'Hochschulnoten 1,0 bis 5,0';
$string['ltqassessment:managegradescheme'] = 'Notenschema eines Kurses einrichten';
$string['ltqassessment:managepresets'] = 'Bewertungs-Presets verwalten';
$string['ltqassessment:usepresets'] = 'Bewertungs-Presets in Aktivitäten verwenden';
$string['nocategory'] = 'Keine Kategorie';
$string['nopresets'] = 'Es gibt noch keine Presets.';
$string['noweights_desc'] = 'Dieses Schema braucht keine Gewichte: Jede Aktivität zählt mit ihren Punkten.';
$string['passpercent'] = 'Bestehensgrenze in Prozent';
$string['passpercent_help'] = 'Ab diesem Prozentwert der Kurssumme ist bestanden. Die Grenze wird an der Kurssumme des Bewertungsbuchs gesetzt.';
$string['percentvalue'] = '{$a} %';
$string['pluginname'] = 'Bewertungs-Presets und Notenschema';
$string['pointsvalue'] = '{$a} Punkte';
$string['preset'] = 'Preset';
$string['preset_essay'] = 'Hausarbeit mit Bewertungsraster';
$string['preset_essay_desc'] = 'Punkte mit der Rastervorlage „Hausarbeit“, Feedback als Kommentar und Feedbackdateien.';
$string['preset_exam'] = 'Anonyme Prüfungsabgabe';
$string['preset_exam_desc'] = 'Anonyme Abgaben, verborgene bewertende Person, Bewertungsworkflow und Zuweisung von Bewertenden für die Zweitkorrektur.';
$string['preset_help'] = 'Presets füllen bewährte Einstellungen zur Bewertung aus. Nach „Preset anwenden“ zeigt das Formular die Einstellungen; gespeichert wird erst, wenn Sie die Aktivität speichern.';
$string['preset_presentation'] = 'Präsentation mit Bewertungsraster';
$string['preset_presentation_desc'] = 'Punkte mit der Rastervorlage „Präsentation“ und Feedback als Kommentar.';
$string['preset_project'] = 'Projekt mit Bewertungsraster';
$string['preset_project_desc'] = 'Punkte mit der Rastervorlage „Projekt“, Feedback als Kommentar und Feedbackdateien.';
$string['preset_selftest'] = 'Selbsttest';
$string['preset_selftest_desc'] = 'Sofortige Rückmeldung, unbegrenzte Versuche und Gewichtung 0 im Bewertungsbuch.';
$string['presetadd'] = 'Preset anlegen';
$string['presetapplied'] = 'Das Preset „{$a}“ wurde eingetragen. Prüfen Sie die Einstellungen und speichern Sie die Aktivität.';
$string['presetapply'] = 'Preset anwenden';
$string['presetassign'] = 'Einstellungen für Aufgaben';
$string['presetassign_desc'] = 'Gilt nur für Presets für Aufgaben.';
$string['presetdelete'] = 'Preset löschen';
$string['presetdeleteconfirm'] = 'Das Preset „{$a}“ löschen? Aktivitäten, die es verwendet haben, behalten ihre Einstellungen.';
$string['presetdeleted'] = 'Das Preset „{$a}“ wurde gelöscht.';
$string['presetdescription'] = 'Beschreibung';
$string['presetdescriptions'] = 'Verfügbare Presets';
$string['presetedit'] = 'Preset „{$a}“ bearbeiten';
$string['presetheader'] = 'Bewertungs-Preset';
$string['presetintro'] = 'Wählen Sie ein Preset, um die Einstellungen zur Bewertung auszufüllen. Vor dem Speichern können Sie jede Einstellung ändern.';
$string['presetmodname'] = 'Aktivitätstyp';
$string['presetname'] = 'Name';
$string['presetnocap_rubric'] = 'Die Bewertungsmethode und die Rastervorlage werden nicht übernommen, weil Sie in diesem Kurs keine Bewertungsformulare verwalten dürfen.';
$string['presetnocap_weightzero'] = 'Das Gewicht 0 im Bewertungsbuch wird nicht gesetzt, weil Sie die Bewertungsbuch-Einstellungen dieses Kurses nicht ändern dürfen.';
$string['presetquiz'] = 'Einstellungen für Tests';
$string['presetquiz_desc'] = 'Gilt nur für Presets für Tests.';
$string['presets'] = 'Bewertungs-Presets';
$string['presets_desc'] = 'Presets füllen die Bewertungseinstellungen von Aufgaben und Tests aus. Lehrende wählen sie im Einstellungsformular der Aktivität.';
$string['presetsaved'] = 'Das Preset „{$a}“ wurde gespeichert.';
$string['previewcaption'] = 'Vorschau der Endnote mit drei Beispielergebnissen';
$string['previewnote'] = 'Die Vorschau nutzt fiktive Ergebnisse und rechnet wie das Bewertungsbuch; Abweichungen liegen unter 0,01 Punkten. Gespeichert wird erst nach Ihrer Bestätigung.';
$string['privacy:metadata'] = 'Das Plugin speichert keine personenbezogenen Daten. Presets sind Einstellungen ohne Personenbezug; der Stand zum Rückgängigmachen des Notenschemas ist eine Datei im Kurs mit dem Aufbau des Bewertungsbuchs, ohne Noten und ohne Personenbezug.';
$string['result'] = 'Ergebnis';
$string['revert'] = 'Letzte Änderung rückgängig machen';
$string['revert_desc'] = 'Der Assistent hat das Bewertungsbuch zuletzt am {$a} geändert. Sie können diese Änderung rückgängig machen.';
$string['revertconfirm'] = 'Die Änderung des Notenschemas vom {$a} rückgängig machen? Kategorien, Aggregationen, Gewichte, Bestehensgrenze und Notenbuchstaben erhalten den Stand von vorher; Noten bleiben erhalten. Änderungen an diesen Einstellungen, die seitdem auf den Seiten „Bewertungsbuch einrichten“ und „Notenbuchstaben“ gemacht wurden, werden ebenfalls überschrieben.';
$string['reverted'] = 'Die letzte Änderung des Notenschemas wurde rückgängig gemacht.';
$string['revertnoletters'] = 'Die Notenbuchstaben bleiben unverändert, weil Sie in diesem Kurs keine Notenbuchstaben verwalten dürfen.';
$string['rubric_essay'] = 'Hausarbeit';
$string['rubric_essay_c1'] = 'Fragestellung und Aufbau';
$string['rubric_essay_c2'] = 'Umgang mit Quellen und Zitierweise';
$string['rubric_essay_c3'] = 'Argumentation und Analyse';
$string['rubric_essay_c4'] = 'Sprache und Form';
$string['rubric_essay_desc'] = 'Geteilte Rastervorlage für Hausarbeiten mit vier Kriterien.';
$string['rubric_level1'] = 'Nicht erfüllt';
$string['rubric_level2'] = 'Teilweise erfüllt';
$string['rubric_level3'] = 'Erfüllt';
$string['rubric_level4'] = 'Übertroffen';
$string['rubric_presentation'] = 'Präsentation';
$string['rubric_presentation_c1'] = 'Inhalt und Richtigkeit';
$string['rubric_presentation_c2'] = 'Aufbau und Zeit';
$string['rubric_presentation_c3'] = 'Vortrag und Medien';
$string['rubric_presentation_c4'] = 'Antworten auf Fragen';
$string['rubric_presentation_desc'] = 'Geteilte Rastervorlage für Präsentationen mit vier Kriterien.';
$string['rubric_project'] = 'Projekt';
$string['rubric_project_c1'] = 'Ziele und Planung';
$string['rubric_project_c2'] = 'Umsetzung und Ergebnis';
$string['rubric_project_c3'] = 'Zusammenarbeit und Prozess';
$string['rubric_project_c4'] = 'Dokumentation und Reflexion';
$string['rubric_project_desc'] = 'Geteilte Rastervorlage für Projekte mit vier Kriterien.';
$string['rubrictemplate'] = 'Rastervorlage';
$string['rubrictemplate_help'] = 'Geteilte Rastervorlage der Instanz. Sie wird beim Speichern in die Aufgabe kopiert, wenn die Aufgabe noch kein Bewertungsraster hat.';
$string['rubrictemplate_none'] = 'Keine, Raster in der Aktivität anlegen';
$string['savescheme'] = 'Schema speichern';
$string['step_assignment'] = 'Zuordnung';
$string['step_preview'] = 'Vorschau';
$string['step_schema'] = 'Schema';
$string['step_weights'] = 'Gewichte';
$string['stepdone'] = ', erledigt';
$string['stepper'] = 'Fortschritt des Assistenten';
$string['stepxofy'] = 'Schritt {$a->step} von {$a->total}: {$a->name}';
$string['type'] = 'Schema';
$string['type_help'] = 'Summe der Punkte: Die Endnote ist die Summe aller Punkte (Standard von Moodle). Gewichtete Kategorien: Jede Kategorie zählt mit ihrem Gewicht in Prozent. Bestanden oder nicht bestanden: Summe der Punkte mit Bestehensgrenze.';
$string['type_natural'] = 'Summe der Punkte';
$string['type_passfail'] = 'Bestanden oder nicht bestanden';
$string['type_weighted'] = 'Gewichtete Kategorien';
$string['weightlabel'] = '{$a->name} ({$a->points} Punkte), Gewicht in Prozent';
$string['weights_desc'] = 'Geben Sie das Gewicht jeder Kategorie in Prozent ein. Zusammen ergeben sie 100 %.';
$string['weightsum'] = 'Summe der Gewichte';
$string['weightsum_value'] = '{$a} %';
$string['weightvalue'] = 'Gewicht {$a} %';
$string['weightzero'] = 'Gewichtung 0 im Bewertungsbuch';
$string['weightzero_help'] = 'Der Test zählt nicht für die Endnote. In der Aggregation „Natürlich“ wird das Gewicht auf 0 gesetzt, in „Gewichteter Mittelwert“ das Gewicht der Bewertung.';
