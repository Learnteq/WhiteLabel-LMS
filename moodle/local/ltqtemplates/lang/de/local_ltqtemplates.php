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
 * German language strings of local_ltqtemplates.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allcategories'] = 'Alle Kategorien';
$string['alltemplates'] = 'Alle Vorlagen anzeigen';
$string['backupfailed'] = 'Die Sicherung des Kurses konnte nicht erstellt werden.';
$string['categorynotallowed'] = 'Sie können nur Kategorien hinzufügen oder entfernen, für die Sie Vorlagen freigeben dürfen.';
$string['changelog'] = 'Änderungen in dieser Version';
$string['choosetemplate'] = 'Wählen Sie eine Vorlage.';
$string['coursecreated'] = 'Kurs aus der Vorlage „{$a->template}“ mit {$a->sections} Abschnitten und {$a->activities} Aktivitäten angelegt. Passen Sie Titel und Termine an; der Kurs enthält keine Daten von Personen.';
$string['createcourse'] = 'Kurs anlegen';
$string['createfromtemplate'] = 'Kurs aus Vorlage erstellen';
$string['createintro'] = 'Wählen Sie eine Vorlage, geben Sie den Namen des Kurses ein und wählen Sie die Kategorie. Abschnitte, Aktivitäten, Abschlusseinstellungen und das Kursbild der Vorlage werden übernommen, Daten von Personen nicht.';
$string['deleteconfirm'] = 'Die Vorlage „{$a}“ mit allen Versionen löschen? Daraus erzeugte Kurse bleiben unverändert.';
$string['deleted'] = 'Die Vorlage „{$a}“ wurde gelöscht.';
$string['deletetemplate'] = 'Vorlage {$a} löschen';
$string['edittemplate'] = 'Vorlage {$a} bearbeiten';
$string['eventcoursecreatedfromtemplate'] = 'Kurs aus Vorlage erstellt';
$string['eventtemplatepublished'] = 'Kursvorlage freigegeben';
$string['eventtemplateretired'] = 'Kursvorlage zurückgezogen';
$string['eventtemplateversioncreated'] = 'Version einer Kursvorlage erstellt';
$string['feature_templates'] = 'Kursvorlagen';
$string['feature_templates_desc'] = 'Kursautorinnen veröffentlichen Kurse als Vorlagen und erstellen neue Kurse aus freigegebenen Vorlagen mit Sicherung und Wiederherstellung des Kerns, ohne Daten von Personen.';
$string['featuredisabled'] = 'Kursvorlagen sind hier ausgeschaltet.';
$string['hinttext'] = 'Abschnitte, Aktivitäten und Abschlusseinstellungen sind sofort eingerichtet. Wählen Sie eine Vorlage:';
$string['hinttitle'] = 'Mit einer Vorlage beginnen';
$string['idnumbertaken'] = 'Diese ID wird bereits von einer anderen Vorlage verwendet.';
$string['includesub'] = 'Unterkategorien';
$string['includesub_label'] = 'Die Vorlage auch für alle Unterkategorien freigeben';
$string['installstarters'] = 'Startvorlagen jetzt erstellen';
$string['invalidaction'] = 'Unbekannte Aktion.';
$string['keepversions'] = 'Aufbewahrte Versionen je Vorlage';
$string['keepversions_desc'] = 'Anzahl der neuesten Versionen einer Vorlage, deren Sicherungsdatei aufbewahrt wird. Ältere Sicherungsdateien werden beim Veröffentlichen einer neuen Version gelöscht; die aktuelle Version bleibt immer erhalten. 0 bewahrt alle Versionen auf. Standard 10.';
$string['lastchange'] = 'Letzte Änderung';
$string['library'] = 'Vorlagenbibliothek';
$string['librarycaption'] = 'Kursvorlagen';
$string['libraryintro'] = 'Freigegebene Vorlagen erscheinen in der Auswahl „Kurs aus Vorlage erstellen“ der Kategorien, für die sie freigegeben sind. Eine neue Version ändert keinen bereits erzeugten Kurs.';
$string['librarynone'] = 'Es gibt noch keine Vorlagen. Öffnen Sie einen Kurs und wählen Sie „Als Vorlage veröffentlichen“.';
$string['lockedcontent'] = 'Die Administration hat einige Inhalte von Kurssicherungen abgeschaltet und gesperrt: {$a}. Die Vorlage enthält diese Inhalte nicht.';
$string['ltqtemplates:manage'] = 'Kurse als Vorlagen veröffentlichen und die Vorlagenbibliothek pflegen';
$string['ltqtemplates:use'] = 'Kurse aus Vorlagen erstellen';
$string['newversion'] = 'Neue Version veröffentlichen';
$string['newversioninfo'] = 'Dieser Kurs ist als Vorlage „{$a->name}“ veröffentlicht. Das Veröffentlichen erzeugt Version {$a->version}; aus früheren Versionen erzeugte Kurse bleiben unverändert.';
$string['nocategories'] = 'Keine Kategorie';
$string['noreleaseright'] = 'Sie können die Vorlage als Entwurf speichern. Nur wer eine Kategorie verwaltet, kann die Vorlage für sie freigeben.';
$string['notemplates'] = 'Für Ihre Kategorien ist noch keine Vorlage freigegeben.';
$string['noversion'] = 'Die Vorlage hat noch keine Version.';
$string['pluginname'] = 'Kursvorlagen';
$string['previewalt'] = 'Alternativtext des Vorschaubilds';
$string['previewalt_help'] = 'Beschreiben Sie, was das Vorschaubild zeigt, für Personen, die es nicht sehen können. Für ein dekoratives Bild nicht nötig.';
$string['previewaltrequired'] = 'Geben Sie einen Alternativtext ein oder markieren Sie das Bild als dekorativ.';
$string['previewdecorative'] = 'Dekoratives Bild';
$string['previewdecorative_label'] = 'Das Vorschaubild ist dekorativ und braucht keinen Alternativtext';
$string['previewimage'] = 'Vorschaubild';
$string['privacy:metadata:core_files'] = 'Sicherungsdateien der Vorlagenversionen und Vorschaubilder, gespeichert ohne Bezug auf eine Person. Die Sicherungsdateien können die Autorennamen enthalten, die Dateien und Fragen des Quellkurses tragen.';
$string['privacy:metadata:tpl'] = 'Kursvorlagen der Bibliothek.';
$string['privacy:metadata:tpl:name'] = 'Name der Vorlage.';
$string['privacy:metadata:tpl:timemodified'] = 'Zeitpunkt der letzten Änderung der Vorlage.';
$string['privacy:metadata:tpl:usermodified'] = 'Person, die die Vorlage zuletzt geändert hat.';
$string['privacy:metadata:use'] = 'Herkunft von Kursen, die aus einer Vorlage erstellt wurden.';
$string['privacy:metadata:use:courseid'] = 'Aus der Vorlage erstellter Kurs.';
$string['privacy:metadata:use:timecreated'] = 'Zeitpunkt der Erstellung des Kurses.';
$string['privacy:metadata:use:userid'] = 'Person, die den Kurs erstellt hat.';
$string['privacy:metadata:ver'] = 'Versionen der Kursvorlagen.';
$string['privacy:metadata:ver:timecreated'] = 'Zeitpunkt der Erstellung der Version.';
$string['privacy:metadata:ver:userid'] = 'Person, die die Version erstellt hat.';
$string['privacy:metadata:ver:version'] = 'Nummer der Version.';
$string['publish'] = 'Veröffentlichen';
$string['publishastemplate'] = 'Als Vorlage veröffentlichen';
$string['published'] = 'Die Vorlage „{$a->name}“ wurde als Version {$a->version} gespeichert.';
$string['publishintro'] = 'Der Kurs wird mit der Sicherung des Kerns als Vorlage gespeichert, ohne Daten von Personen. Später daraus erzeugte Kurse erhalten die Abschnitte, Aktivitäten, Abschlusseinstellungen und das Kursbild.';
$string['release'] = 'Freigeben';
$string['releasenotallowed'] = 'Sie dürfen die Vorlage nicht für alle gewählten Kategorien freigeben. Speichern Sie sie als Entwurf; wer diese Kategorien verwaltet, kann sie freigeben.';
$string['releasetemplate'] = 'Vorlage {$a} freigeben';
$string['restorefailed'] = 'Der Kurs konnte nicht aus der Vorlage erstellt werden.';
$string['retire'] = 'Zurückziehen';
$string['retiretemplate'] = 'Vorlage {$a} zurückziehen';
$string['saved'] = 'Die Vorlage „{$a}“ wurde gespeichert.';
$string['shortnameoptional'] = 'Kurzer Kursname';
$string['shortnameoptional_help'] = 'Optional. Ohne kurzen Kursnamen wird der Kursname verwendet, mit einer Nummer, falls er schon existiert.';
$string['size'] = 'Umfang';
$string['sourcecourse'] = 'Quellkurs';
$string['startersinstalled'] = '{$a} Startvorlagen sind verfügbar.';
$string['starterspending'] = 'Die fünf Startvorlagen (Seminar, Selbstlernkurs, Pflichtschulung, Schulfach, Blended Learning) werden beim nächsten Lauf der geplanten Aufgaben erstellt.';
$string['status'] = 'Status';
$string['status_draft'] = 'Entwurf';
$string['status_help'] = 'Freigegebene Vorlagen erscheinen in der Auswahl. Entwürfe und zurückgezogene Vorlagen sind nur in der Bibliothek sichtbar.';
$string['status_published'] = 'Freigegeben';
$string['status_retired'] = 'Zurückgezogen';
$string['statuschanged'] = 'Status der Vorlage „{$a->name}“: {$a->status}.';
$string['targetcategories'] = 'Freigegeben für Kategorien';
$string['targetcategories_help'] = 'Die Vorlage erscheint in der Auswahl dieser Kategorien, für Personen, die dort Kurse anlegen dürfen. Wählen Sie „Alle Kategorien“ für die ganze Website.';
$string['task_installstarters'] = 'Startvorlagen erstellen';
$string['template'] = 'Vorlage';
$string['templatedescription'] = 'Beschreibung';
$string['templatedescription_help'] = 'Was die Vorlage enthält und für welche Art von Kurs sie geeignet ist. Die Beschreibung erscheint in der Auswahl.';
$string['templatename'] = 'Name der Vorlage';
$string['templatenotavailable'] = 'Diese Vorlage ist für Sie in dieser Kategorie nicht verfügbar.';
$string['templatenotforcategory'] = 'Die gewählte Vorlage ist für diese Kategorie nicht freigegeben.';
$string['templatesize'] = '{$a->sections} Abschnitte, {$a->activities} Aktivitäten, Version {$a->version}';
$string['templatesizeshort'] = '{$a->sections} Abschnitte, {$a->activities} Aktivitäten';
$string['unknowncategory'] = 'Kategorie {$a}';
$string['version'] = 'Version';
