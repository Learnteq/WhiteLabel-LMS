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
 * Language strings of tool_ltqpresets (German).
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action_apply'] = 'Anwenden';
$string['action_delete'] = 'Löschen';
$string['action_details'] = 'Details';
$string['action_download'] = 'Herunterladen';
$string['action_preview'] = 'Vorschau';
$string['action_undo'] = 'Rückgängig';
$string['actions_label'] = 'Aktionen für Presets';
$string['apply'] = 'Preset anwenden';
$string['apply_changed'] = 'Das Preset wurde nach der Vorschau geändert. Prüfen Sie die Vorschau erneut, bevor Sie es anwenden.';
$string['apply_confirm'] = 'Das Preset „{$a->name}“ jetzt anwenden? {$a->changes} Werte ändern sich, {$a->skipped} Einträge werden übersprungen. Der Lauf wird protokolliert und lässt sich rückgängig machen.';
$string['apply_confirm_warnings'] = 'Das Preset „{$a->name}“ jetzt anwenden? {$a->changes} Werte ändern sich, {$a->skipped} Einträge werden übersprungen. Der Lauf wird protokolliert, aber Rückgängig kann nicht alles zurücknehmen: {$a->warnings}';
$string['apply_title'] = 'Preset anwenden: {$a}';
$string['backtolog'] = 'Zurück zum Protokoll';
$string['backtopresets'] = 'Zurück zu den Presets';
$string['backtopreview'] = 'Zurück zur Vorschau';
$string['changeresult_applied'] = 'Angewendet';
$string['changeresult_reverted'] = 'Wiederhergestellt';
$string['changeresult_skipped'] = 'Übersprungen';
$string['changes_caption'] = 'Änderungen dieses Laufs';
$string['cli_cannotwrite'] = 'Die Datei {$a} kann nicht geschrieben werden.';
$string['cli_compared'] = '{$a} Einträge unterscheiden sich.';
$string['cli_confirm_apply'] = 'Das Preset „{$a->name}“ mit {$a->changes} Änderungen anwenden?';
$string['cli_confirm_undo'] = 'Diese Werte wiederherstellen?';
$string['cli_heading'] = 'Per Kommandozeile ausrollen';
$string['cli_help_apply'] = 'Ein Preset anwenden.

Optionen:
--preset=ID        Mitgeliefertes oder importiertes Preset
--file=PFAD        Preset-Datei
--signature=PFAD   Signatur der Datei (Standard: PFAD.sig neben der Datei)
--dry-run          Geplante Änderungen zeigen, nichts schreiben
--yes              Ohne Rückfrage anwenden
--json             Ein JSON-Objekt ausgeben (ltq-cli-result 1.0.0)
-h, --help         Diese Hilfe zeigen

Exit-Codes: 0 erfolgreich, 1 ungültiges Preset oder ungültige Signatur, 2 Konflikt oder anderer Lauf aktiv, 3 Fehler mit Rückabwicklung, 4 ungültiger Aufruf.

Beispiel:
$ php admin/tool/ltqpresets/cli/apply.php --preset=sovereign --dry-run --json';
$string['cli_help_diff'] = 'Ein Preset mit der Instanz (Trockenlauf) oder mit einem zweiten Preset vergleichen.

Optionen:
--preset=ID           Mitgeliefertes oder importiertes Preset
--file=PFAD           Preset-Datei
--signature=PFAD      Signatur der Datei (Standard: PFAD.sig neben der Datei)
--against=ID          Mit diesem Preset statt mit der Instanz vergleichen
--against-file=PFAD   Mit dieser Preset-Datei statt mit der Instanz vergleichen
--json                Ein JSON-Objekt ausgeben (ltq-cli-result 1.0.0)
-h, --help            Diese Hilfe zeigen

Werte geschützter Einstellungen werden nie angezeigt.

Exit-Codes: 0 erfolgreich, 1 ungültiges Preset oder ungültige Signatur, 2 Konflikt, 4 ungültiger Aufruf.';
$string['cli_help_export'] = 'Die aktuelle Konfiguration als Preset exportieren (nur Erlaubnisliste, nie Geheimnisse).

Optionen:
--output=PFAD        Preset in diese Datei statt auf die Standardausgabe schreiben
--id=ID              Kennung des Presets (Standard export-JJJJMMTT)
--name=NAME          Name des Presets
--version=X.Y.Z      Version des Presets (Standard 1.0.0)
--description=TEXT   Beschreibung
--json               Ein JSON-Objekt mit dem Preset ausgeben (ltq-cli-result 1.0.0)
-h, --help           Diese Hilfe zeigen

Exit-Codes: 0 erfolgreich, 4 ungültiger Aufruf.';
$string['cli_help_list'] = 'Mitgelieferte und importierte Presets auflisten.

Optionen:
--json       Ein JSON-Objekt ausgeben (ltq-cli-result 1.0.0)
-h, --help   Diese Hilfe zeigen';
$string['cli_help_show'] = 'Metadaten und Einträge eines Presets zeigen. Werte geschützter Einstellungen werden nie angezeigt.

Optionen:
--preset=ID        Mitgeliefertes oder importiertes Preset
--file=PFAD        Preset-Datei
--signature=PFAD   Signatur der Datei (Standard: PFAD.sig neben der Datei)
--json             Ein JSON-Objekt ausgeben (ltq-cli-result 1.0.0)
-h, --help         Diese Hilfe zeigen

Exit-Codes: 0 gültiges Preset, 1 ungültiges Preset oder ungültige Signatur, 4 ungültiger Aufruf.';
$string['cli_help_undo'] = 'Den letzten Preset-Lauf rückgängig machen.

Optionen:
--dry-run    Wiederherzustellende Werte zeigen, nichts schreiben
--yes        Ohne Rückfrage rückgängig machen
--json       Ein JSON-Objekt ausgeben (ltq-cli-result 1.0.0)
-h, --help   Diese Hilfe zeigen

Gibt es nichts rückgängig zu machen, meldet der Befehl 0 Änderungen mit Exit-Code 0.

Exit-Codes: 0 erfolgreich, 2 Werte seit dem Lauf geändert oder anderer Lauf aktiv, 3 Fehler mit Rückabwicklung, 4 ungültiger Aufruf.';
$string['cli_help_validate'] = 'Ein Preset gegen Schema, Erlaubnisliste und Sperrliste für Geheimnisse prüfen.

Optionen:
--preset=ID        Mitgeliefertes oder importiertes Preset
--file=PFAD        Preset-Datei
--signature=PFAD   Signatur der Datei (Standard: PFAD.sig neben der Datei)
--json             Ein JSON-Objekt ausgeben (ltq-cli-result 1.0.0)
-h, --help         Diese Hilfe zeigen

Exit-Codes: 0 gültig, 1 ungültiges Preset oder ungültige Signatur, 4 ungültiger Aufruf.';
$string['cli_invalidid'] = 'Die Kennung darf nur Kleinbuchstaben, Ziffern und Bindestriche enthalten.';
$string['cli_invalidversion'] = 'Die Version muss die Form 1.2.3 haben.';
$string['cli_notconfirmed'] = 'Nicht bestätigt, nichts wurde geändert. Mit --yes läuft der Befehl ohne Rückfrage.';
$string['cli_presetorfile'] = 'Bitte entweder --preset oder --file angeben.';
$string['cli_text'] = 'Für den Betrieb: Trockenlauf ohne Schreiben, Ergebnis als JSON, bei Fehlern Rückfall auf den vorherigen Stand. Ein zweiter Lauf meldet 0 Änderungen.';
$string['cli_unknownoption'] = 'Unbekannte Option: {$a}';
$string['cli_written'] = 'Preset nach {$a} geschrieben.';
$string['col_action'] = 'Aktion';
$string['col_actions'] = 'Aktionen';
$string['col_area'] = 'Bereich';
$string['col_changes'] = 'Änderungen';
$string['col_current'] = 'Aktueller Wert';
$string['col_description'] = 'Beschreibung';
$string['col_details'] = 'Details';
$string['col_entry'] = 'Eintrag';
$string['col_error'] = 'Fehler';
$string['col_id'] = 'Kennung';
$string['col_name'] = 'Name';
$string['col_new'] = 'Neuer Wert';
$string['col_note'] = 'Begründung im Preset';
$string['col_old'] = 'Bisheriger Wert';
$string['col_origin'] = 'Herkunft';
$string['col_preset'] = 'Preset';
$string['col_result'] = 'Ergebnis';
$string['col_sha256'] = 'SHA-256-Prüfsumme';
$string['col_skipped'] = 'Übersprungen';
$string['col_startedby'] = 'Ausgelöst von';
$string['col_status'] = 'Status';
$string['col_time'] = 'Zeitpunkt';
$string['col_uuid'] = 'Kennung des Laufs';
$string['col_valuein'] = 'Wert in {$a}';
$string['col_version'] = 'Version';
$string['compare'] = 'Presets vergleichen';
$string['compare_a'] = 'Erstes Preset';
$string['compare_b'] = 'Zweites Preset';
$string['compare_caption'] = 'Vergleich von {$a->a} und {$a->b}';
$string['compare_counts'] = '{$a->different} unterschiedlich, {$a->onlya} nur im ersten Preset, {$a->onlyb} nur im zweiten Preset, {$a->same} gleich.';
$string['compare_intro'] = 'Wählen Sie zwei Presets, um zu sehen, welche Einträge sich unterscheiden. Ein Preset vergleichen Sie mit dieser Instanz über seine Vorschau.';
$string['compare_result'] = 'Ergebnis des Vergleichs';
$string['compare_submit'] = 'Vergleichen';
$string['comparestatus_different'] = 'Unterschiedlich';
$string['comparestatus_onlya'] = 'Nur im ersten Preset';
$string['comparestatus_onlyb'] = 'Nur im zweiten Preset';
$string['comparestatus_same'] = 'Gleich';
$string['conflict_dependency'] = 'Das erforderliche Plugin {$a} fehlt oder ist zu alt.';
$string['conflict_undo'] = '{$a->target}: {$a->reason}';
$string['consolemissing_notice'] = 'Die Steuerkonsole (local_ltqconsole) ist nicht installiert. Feature-Flags in Presets werden übersprungen und gemeldet.';
$string['counts'] = '{$a->changes} Änderungen, {$a->unchanged} unverändert, {$a->skipped} übersprungen, {$a->invalid} abgelehnt.';
$string['delete_confirm'] = 'Das importierte Preset „{$a}“ löschen? Das Protokoll seiner Läufe bleibt erhalten.';
$string['delete_done'] = 'Das Preset „{$a}“ wurde gelöscht.';
$string['delete_title'] = 'Preset löschen: {$a}';
$string['error_filenotfound'] = 'Die Datei {$a} kann nicht gelesen werden.';
$string['error_filetoolarge'] = 'Die Datei ist größer als {$a}.';
$string['error_idreserved'] = 'Die Kennung {$a} gehört zu einem mitgelieferten Preset. Bitte ändern Sie die Kennung in der Datei.';
$string['error_invalidjson'] = 'Die Datei ist kein gültiges JSON: {$a}';
$string['error_invalidpreset'] = 'Das Preset ist ungültig: {$a}';
$string['error_locked'] = 'Ein anderer Preset-Lauf ist gerade aktiv. Versuchen Sie es gleich noch einmal.';
$string['error_notanobject'] = 'Die Datei muss ein JSON-Objekt enthalten.';
$string['error_pluginfailed'] = 'Das Plugin {$a} ließ sich nicht schalten.';
$string['error_presetnotfound'] = 'Das Preset {$a} existiert nicht.';
$string['error_testfailure'] = 'Von einem Test ausgelöster Fehler.';
$string['error_unexpected'] = 'Unerwarteter Fehler; Details stehen im Serverprotokoll.';
$string['error_writefailed'] = 'Die Einstellung {$a->setting} hat den Wert abgelehnt: {$a->error}';
$string['event_preset_applied'] = 'Preset angewendet';
$string['event_preset_deleted'] = 'Importiertes Preset gelöscht';
$string['event_preset_exported'] = 'Preset exportiert';
$string['event_preset_failed'] = 'Preset-Lauf fehlgeschlagen';
$string['event_preset_imported'] = 'Preset importiert';
$string['event_preset_undone'] = 'Preset-Lauf rückgängig gemacht';
$string['export_description'] = 'Export der Konfiguration dieser Instanz (nur Erlaubnisliste).';
$string['export_name'] = 'Export vom {$a}';
$string['export_noidnumber'] = '{$a}: Ein Flag einer Kategorie oder eines Kurses ohne idnumber wurde ausgelassen.';
$string['export_notallowedvalue'] = '{$a} hat einen Wert, den Presets nicht setzen dürfen; der Eintrag wurde ausgelassen.';
$string['export_offonly'] = '{$a} ist eingeschaltet, darf per Preset aber nur ausgeschaltet werden; der Eintrag wurde ausgelassen.';
$string['export_secretvalue'] = '{$a} enthält einen Wert, der wie ein Schlüssel oder Token aussieht; der Eintrag wurde ausgelassen.';
$string['exportcurrent'] = 'Aktuelle Konfiguration exportieren';
$string['feature_onboardingtour'] = 'Onboarding-Touren';
$string['feature_onboardingtour_desc'] = 'Zeigt beim ersten Login eine kurze Tour durch das Dashboard. Aus: Die Tour startet nicht und wird auch nicht in der Fußzeile angeboten.';
$string['flagreason'] = 'Durch ein Konfigurations-Preset gesetzt';
$string['import'] = 'Preset importieren';
$string['import_done'] = 'Das Preset „{$a}“ wurde importiert. Prüfen Sie die Vorschau, bevor Sie es anwenden.';
$string['import_file'] = 'Preset-Datei';
$string['import_hint'] = 'JSON-Datei im Format ltq-preset, höchstens {$a}. Passwörter, Schlüssel und Tokens werden abgelehnt.';
$string['import_invalid'] = 'Das Preset ist ungültig: {$a}';
$string['import_nosource'] = 'Bitte wählen Sie eine Datei oder fügen Sie den JSON-Text ein.';
$string['import_replaced'] = 'Das Preset „{$a}“ hat das importierte Preset mit derselben Kennung ersetzt. Prüfen Sie die Vorschau, bevor Sie es anwenden.';
$string['import_signature'] = 'Signatur';
$string['import_signature_help'] = 'Abgetrennte Ed25519-Signatur der Datei, Base64-kodiert. Ob Importe eine Signatur brauchen, legt der Betrieb in config.php fest.';
$string['import_submit'] = 'Importieren';
$string['import_text'] = 'Oder JSON-Text einfügen';
$string['import_text_help'] = 'Statt einer Datei können Sie den Inhalt einer Preset-Datei einfügen. Der Text wird wie eine Datei geprüft.';
$string['import_warnings'] = '{$a} Einträge werden übersprungen, weil sie nicht auf der Erlaubnisliste stehen oder unbekannt sind; siehe Vorschau.';
$string['intro'] = 'Ein Preset bündelt Kern-Einstellungen, Plugin-Schalter, Feature-Flags und Theme-Einstellungen. Vor dem Anwenden zeigt eine Vorschau jede Änderung, jeder Lauf wird protokolliert, und der letzte Lauf lässt sich rückgängig machen.';
$string['invalid_checkbox'] = 'Erlaubt sind die Werte {$a->yes} und {$a->no}.';
$string['invalid_choice'] = '{$a->value} ist keine Auswahl. Erlaubt: {$a->allowed}';
$string['invalid_nochoices'] = 'Die Einstellung bietet keine Auswahl.';
$string['invalid_notstored'] = 'Die Einstellung hat einen anderen Wert gespeichert.';
$string['invalid_number'] = 'Der Wert muss eine ganze Zahl sein.';
$string['invalid_value'] = 'Der Wert ist ungültig.';
$string['invalid_weakens'] = 'Das Preset würde {$a} entfernen. Presets dürfen dieser Liste Einträge hinzufügen, aber keine entfernen, weil das den Schutz senken würde.';
$string['issues_heading'] = 'Hinweise zur Datei';
$string['kind_feature'] = 'Feature-Flag';
$string['kind_plugin'] = 'Plugin';
$string['kind_setting'] = 'Einstellung';
$string['kind_theme'] = 'Theme';
$string['lastrun_heading'] = 'Letzter Lauf';
$string['lastrun_none'] = 'Es gibt keinen Lauf, der sich rückgängig machen lässt.';
$string['lastrun_text'] = '{$a->name} {$a->version}, angewendet am {$a->time} mit {$a->changes} Änderungen.';
$string['log'] = 'Protokoll';
$string['log_caption'] = 'Preset-Läufe, neueste zuerst';
$string['log_empty'] = 'Bisher wurde kein Preset angewendet.';
$string['log_intro'] = 'Jede Anwendung und jedes Rückgängigmachen mit Zeitpunkt, Person oder Kommandozeile, Preset und Änderungen. Werte geschützter Einstellungen werden nie gespeichert.';
$string['ltqpresets:manage'] = 'Konfigurations-Presets verwalten';
$string['nosecrets'] = 'Presets enthalten nie Passwörter, Schlüssel, Tokens oder personenbezogene Daten.';
$string['note_itemsdropped'] = 'In dieser Version nicht angeboten und ausgelassen: {$a}';
$string['origin_file'] = 'Datei';
$string['origin_imported'] = 'Importiert';
$string['origin_shipped'] = 'Mitgeliefert';
$string['plan_caption'] = 'Geplante Änderungen von {$a}';
$string['pluginname'] = 'Konfigurations-Presets';
$string['presets_caption'] = 'Verfügbare Presets';
$string['presets_heading'] = 'Presets';
$string['preview_meta'] = 'Kennung {$a->id}, Version {$a->version}, Herkunft: {$a->origin}';
$string['preview_nothing'] = 'Diese Instanz hat bereits alle Werte des Presets. Es gibt nichts anzuwenden.';
$string['preview_result'] = 'Ergebnis des Trockenlaufs';
$string['preview_title'] = 'Vorschau: {$a}';
$string['privacy:metadata:core_files'] = 'Die Preset-Datei jedes Laufs wird 90 Tage aufbewahrt. Sie enthält Konfigurationswerte, keine personenbezogenen Daten.';
$string['privacy:metadata:preset'] = 'In die Instanz importierte Presets.';
$string['privacy:metadata:preset:presetid'] = 'Kennung des importierten Presets.';
$string['privacy:metadata:preset:timemodified'] = 'Zeitpunkt des Imports.';
$string['privacy:metadata:preset:userid'] = 'Person, die das Preset importiert hat.';
$string['privacy:metadata:run'] = 'Protokoll der Preset-Läufe.';
$string['privacy:metadata:run:action'] = 'Anwenden oder Rückgängig.';
$string['privacy:metadata:run:presetid'] = 'Kennung des Presets.';
$string['privacy:metadata:run:status'] = 'Ergebnis des Laufs.';
$string['privacy:metadata:run:timecreated'] = 'Zeitpunkt des Laufs.';
$string['privacy:metadata:run:userid'] = 'Person, die den Lauf ausgelöst hat.';
$string['reason_approvalmissing'] = 'Keine dokumentierte Freigabe (ADR-0007); die Funktion wird nicht eingeschaltet.';
$string['reason_changedsince'] = 'Der Wert wurde nach dem Lauf geändert.';
$string['reason_consolemissing'] = 'Die Steuerkonsole (local_ltqconsole) ist nicht installiert; Feature-Flags werden übersprungen.';
$string['reason_contextmissing'] = 'Keine Kategorie und kein Kurs mit der idnumber {$a}.';
$string['reason_dependencymissing'] = 'Das optionale Plugin {$a} ist nicht installiert.';
$string['reason_featureunknown'] = 'Kein installiertes Plugin deklariert diese Funktion.';
$string['reason_forced'] = 'Vom Betrieb in config.php festgelegt.';
$string['reason_levelnotallowed'] = 'Die Funktion lässt sich auf dieser Ebene nicht schalten.';
$string['reason_notallowed'] = 'Nicht auf der Erlaubnisliste der Presets.';
$string['reason_notswitchable'] = 'Plugins dieses Typs lassen sich nicht schalten.';
$string['reason_offonlyundo'] = 'Darf von einem Preset nur ausgeschaltet werden; Rückgängig schaltet es nicht wieder ein. Bei Bedarf in der Website-Administration einschalten.';
$string['reason_packagerestricted'] = 'Im gebuchten Paket nicht enthalten.';
$string['reason_pluginmissing'] = 'Das Plugin {$a} ist nicht installiert.';
$string['reason_protected'] = 'Geschützte Werte lassen sich nicht wiederherstellen.';
$string['reason_sideeffect'] = 'Vom Kern geändert, weil eine Authentifizierungsmethode geschaltet wurde.';
$string['reason_thememissing'] = 'theme_ltq ist nicht installiert.';
$string['reason_unknownsetting'] = 'Die Einstellung gibt es in dieser Version nicht.';
$string['result_applied'] = 'Preset angewendet: {$a->changes} Änderungen, {$a->skipped} übersprungen, {$a->unchanged} unverändert.';
$string['result_conflict'] = '{$a} Werte werden abgelehnt; das Preset lässt sich nicht anwenden.';
$string['result_failed'] = 'Das Anwenden ist fehlgeschlagen, alle Änderungen wurden zurückgenommen: {$a}';
$string['result_invalid'] = 'Das Preset hat {$a} Fehler und kann nicht verwendet werden.';
$string['result_planned'] = 'Trockenlauf: {$a->changes} Änderungen, {$a->skipped} übersprungen, {$a->unchanged} unverändert. Nichts wurde geschrieben.';
$string['result_undone'] = 'Der Lauf von „{$a->name}“ wurde rückgängig gemacht: {$a->changes} Werte wiederhergestellt.';
$string['result_valid'] = 'Das Preset ist gültig ({$a} Hinweise).';
$string['run_nochanges'] = 'Dieser Lauf hat nichts geändert.';
$string['run_presetfile'] = 'Preset-Datei dieses Laufs herunterladen';
$string['run_summary'] = 'Zusammenfassung';
$string['run_title'] = 'Lauf vom {$a}';
$string['runstatus_applied'] = 'Angewendet';
$string['runstatus_failed'] = 'Fehlgeschlagen, zurückgenommen';
$string['runstatus_undone'] = 'Rückgängig gemacht';
$string['severity_error'] = 'Fehler:';
$string['severity_warning'] = 'Hinweis:';
$string['signature_invalid'] = 'Die Signatur passt nicht zur Datei oder stammt nicht von einem vertrauenswürdigen Schlüssel.';
$string['signature_missing'] = 'Diese Instanz nimmt nur signierte Presets an. Geben Sie die Signatur der Datei an.';
$string['signature_nokeys'] = 'Eine Signatur wurde angegeben, aber in config.php ist kein vertrauenswürdiger Schlüssel eingetragen.';
$string['startedby_cli'] = 'Kommandozeile ({$a})';
$string['startedby_unknown'] = 'Unbekannte Person';
$string['state_inherit'] = 'Erben';
$string['state_off'] = 'Aus';
$string['state_on'] = 'An';
$string['status_change'] = 'Änderung';
$string['status_invalid'] = 'Abgelehnt';
$string['status_skipped'] = 'Übersprungen';
$string['status_unchanged'] = 'Unverändert';
$string['task_cleanup'] = 'Preset-Protokoll aufräumen';
$string['tour_onboarding_courses_content'] = 'Unter Meine Kurse finden Sie die Kurse, in die Sie eingeschrieben sind.';
$string['tour_onboarding_courses_title'] = 'Ihre Kurse';
$string['tour_onboarding_deadlines_content'] = 'Die Zeitleiste auf dem Dashboard und der Kalender zeigen, was als Nächstes fällig ist.';
$string['tour_onboarding_deadlines_title'] = 'Ihre Fristen';
$string['tour_onboarding_desc'] = 'Kurze Tour durch das Dashboard beim ersten Login: Kurse, Fristen und Hilfe';
$string['tour_onboarding_help_content'] = 'Die Schaltfläche mit dem Fragezeichen unten auf der Seite öffnet Hilfe und Support. Dort können Sie diese Tour auch erneut starten.';
$string['tour_onboarding_help_title'] = 'Hilfe';
$string['tour_onboarding_name'] = 'Onboarding: Dashboard';
$string['tour_onboarding_welcome_content'] = 'Diese kurze Tour zeigt Ihnen, wo Sie Kurse, Fristen und Hilfe finden.';
$string['tour_onboarding_welcome_title'] = 'Willkommen';
$string['undo'] = 'Letzten Lauf rückgängig machen';
$string['undo_caption'] = 'Wiederherzustellende Werte';
$string['undo_confirmtitle'] = 'Lauf rückgängig machen?';
$string['undo_nothing'] = 'Es gibt keinen Lauf, der sich rückgängig machen lässt.';
$string['undo_preview'] = 'Den Lauf von „{$a->name}“ rückgängig machen: {$a->changes} Werte werden wiederhergestellt.';
$string['undo_skipped'] = '{$a} Einträge werden nicht wiederhergestellt; den Grund nennt die Tabelle.';
$string['undo_title'] = 'Letzten Lauf rückgängig machen';
$string['validation_critical'] = '{$a} ist sicherheitskritisch und darf nur in config.php gesetzt werden.';
$string['validation_duplicate'] = '{$a} kommt mehrfach vor.';
$string['validation_engineversion'] = 'Das Preset braucht Version {$a->required} der Preset-Engine; installiert ist {$a->current}.';
$string['validation_htmlnotallowed'] = '{$a}: Texte eines Presets dürfen kein HTML enthalten.';
$string['validation_idnumbernotallowed'] = '{$a}: Eine idnumber ist nur für die Ebenen Kategorie und Kurs erlaubt.';
$string['validation_idnumberrequired'] = '{$a}: Die Ebenen Kategorie und Kurs brauchen eine idnumber.';
$string['validation_notallowed'] = '{$a} steht nicht auf der Erlaubnisliste und wird übersprungen.';
$string['validation_offonly'] = '{$a} darf per Preset nur ausgeschaltet werden.';
$string['validation_schema'] = '{$a->path}: {$a->detail}';
$string['validation_schema_additionalproperties'] = '{$a->path}: Die Eigenschaft {$a->property} ist nicht erlaubt.';
$string['validation_schema_const'] = '{$a->path}: Der Wert muss {$a->allowed} sein.';
$string['validation_schema_enum'] = '{$a->path}: Der Wert gehört nicht zu den erlaubten Werten: {$a->allowed}';
$string['validation_schema_false'] = '{$a->path}: Hier ist kein Wert erlaubt.';
$string['validation_schema_format'] = '{$a->path}: Der Wert muss das Format {$a->format} haben.';
$string['validation_schema_maximum'] = '{$a->path}: Der Wert darf höchstens {$a->limit} sein.';
$string['validation_schema_maxitems'] = '{$a->path}: Höchstens {$a->limit} Einträge sind erlaubt.';
$string['validation_schema_maxlength'] = '{$a->path}: Der Text darf höchstens {$a->limit} Zeichen haben.';
$string['validation_schema_minimum'] = '{$a->path}: Der Wert muss mindestens {$a->limit} sein.';
$string['validation_schema_minitems'] = '{$a->path}: Mindestens {$a->limit} Einträge sind nötig.';
$string['validation_schema_minlength'] = '{$a->path}: Der Text muss mindestens {$a->limit} Zeichen haben.';
$string['validation_schema_pattern'] = '{$a->path}: Der Wert hat ein ungültiges Format.';
$string['validation_schema_required'] = '{$a->path}: Die Eigenschaft {$a->property} fehlt.';
$string['validation_schema_type'] = '{$a->path}: Falscher Typ, erwartet {$a->expected}, gefunden {$a->actual}.';
$string['validation_schema_uniqueitems'] = '{$a->path}: Die Einträge müssen eindeutig sein.';
$string['validation_schemaversionunsupported'] = 'Die Schemaversion {$a} wird nicht unterstützt; diese Instanz liest Version 1.x.';
$string['validation_secret'] = '{$a} enthält ein Passwort, einen Schlüssel oder ein Token und darf nicht Teil eines Presets sein.';
$string['validation_secretvalue'] = 'Der Wert von {$a} sieht wie ein Schlüssel oder Token aus und darf nicht Teil eines Presets sein.';
$string['validation_themeinsettings'] = '{$a}: Einstellungen von theme_ltq gehören in den Abschnitt theme.';
$string['validation_unknownproperty'] = 'Die Angabe {$a} ist unbekannt und wird ignoriert.';
$string['validation_valuenotallowed'] = '{$a->setting}: Presets dürfen nur die schützenden Werte setzen: {$a->allowed}';
$string['value_disabled'] = 'Deaktiviert';
$string['value_empty'] = '(leer)';
$string['value_enabled'] = 'Aktiviert';
$string['value_filteroff'] = 'Aus, aber verfügbar';
$string['value_notset'] = '(nicht gesetzt)';
$string['value_protected'] = '[geschützt]';
$string['warning_authsessions'] = 'Das Ausschalten einer Authentifizierungsmethode beendet die Sitzungen aller, die sich damit angemeldet haben, und schaltet die Selbstregistrierung aus, die sie nutzt. Rückgängig schaltet die Methode wieder ein, stellt die Sitzungen aber nicht wieder her.';
$string['warning_deleteunconfirmed'] = 'Der nächste Cron-Lauf löscht unbestätigte Konten, die die eingestellte Frist überschritten haben. Rückgängig stellt die Einstellung wieder her, aber nicht die gelöschten Konten.';
$string['warning_label'] = 'Warnung:';
$string['warning_loglifetime'] = 'Eine kürzere Aufbewahrung löscht ältere Logeinträge beim nächsten Cron-Lauf. Rückgängig stellt die Einstellung wieder her, aber nicht die gelöschten Einträge.';
