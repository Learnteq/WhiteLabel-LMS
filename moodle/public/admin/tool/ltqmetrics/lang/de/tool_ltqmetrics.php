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
 * Language strings of tool_ltqmetrics (German).
 *
 * @package    tool_ltqmetrics
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['cli_collectorfailed'] = 'Sammler {$a->name} fehlgeschlagen: {$a->error}';
$string['cli_collectorwarning'] = 'Sammler {$a->name}: {$a->warning}';
$string['cli_failed'] = 'Die Metriken konnten nicht erhoben werden: {$a}';
$string['cli_formatproblem'] = 'Formatfehler: {$a}';
$string['cli_help'] = 'Gibt die Metriken dieser Website im Prometheus-Textformat 0.0.4 aus.

Optionen:
--refresh     Alle Werte neu erheben statt zwischengespeicherte Werte zu nutzen.
--check       Ausgabe streng prüfen; Fehler führen zu Exit-Code 1.
--json        Ein JSON-Objekt im Format ltq-cli-result 1.0.0 mit Metriken und Sammlern ausgeben.
-h, --help    Diese Hilfe ausgeben.

Exit-Codes: 0 Erfolg, 1 ein Sammler ist fehlgeschlagen oder die Prüfung fand einen Fehler (Metriken werden
trotzdem ausgegeben), 3 unerwarteter Fehler, 4 ungültiger Aufruf. Hinweise von Sammlern gehen auf die
Standardfehlerausgabe und ändern den Exit-Code nicht.

Beispiel:
$ sudo -u www-data /usr/bin/php public/admin/tool/ltqmetrics/cli/metrics.php --check

Aufruf aus dem Wurzelverzeichnis von Moodle; das Plugin liegt unter public/, die Skripte des Kerns unter admin/cli.';
$string['cli_unknownoption'] = 'Unbekannte Option: {$a}';
$string['diag_allnetworks'] = 'Alle Netze (nur das Token wird geprüft)';
$string['diag_col_age'] = 'Alter (s)';
$string['diag_col_collector'] = 'Sammler';
$string['diag_col_duration'] = 'Dauer (ms)';
$string['diag_col_error'] = 'Fehler oder Hinweise';
$string['diag_col_help'] = 'Bedeutung';
$string['diag_col_name'] = 'Metrik';
$string['diag_col_rejected'] = 'Abgewiesene Werte';
$string['diag_col_series'] = 'Reihen';
$string['diag_col_state'] = 'Zustand';
$string['diag_col_ttl'] = 'Zwischengespeichert für (s)';
$string['diag_col_type'] = 'Typ';
$string['diag_collector_failed'] = 'Fehlgeschlagen';
$string['diag_collector_ok'] = 'OK';
$string['diag_collectors'] = 'Sammler';
$string['diag_collectors_caption'] = 'Zustand der Sammler';
$string['diag_config'] = 'Konfiguration';
$string['diag_enabled'] = 'Endpunkt eingeschaltet';
$string['diag_families'] = 'Metriken';
$string['diag_families_caption'] = 'Metrikfamilien des Endpunkts';
$string['diag_families_summary'] = '{$a->families} Metrikfamilien mit insgesamt {$a->series} Reihen.';
$string['diag_notready'] = 'Der Endpunkt antwortet nicht: Er ist ausgeschaltet oder es ist kein nutzbares Token konfiguriert. Anfragen erhalten den Status 404.';
$string['diag_notset'] = 'Nicht gesetzt';
$string['diag_preview'] = 'Vorschau der Ausgabe';
$string['diag_preview_desc'] = 'So sieht die Antwort auf eine berechtigte Anfrage aus. Die Vorschau braucht kein Token und ist nur für Administratoren der Website sichtbar.';
$string['diag_ready'] = 'Der Endpunkt beantwortet Anfragen mit dem konfigurierten Token.';
$string['diag_refresh'] = 'Alle Werte neu erheben';
$string['diag_refreshed'] = 'Die zwischengespeicherten Werte wurden verworfen und neu erhoben.';
$string['diag_suiteversion'] = 'Version der Suite (Einstellung suiteversion)';
$string['diag_token'] = 'Zustand des Tokens';
$string['diag_token_ok'] = 'Konfiguriert und nutzbar';
$string['diag_tokensource'] = 'Herkunft des Tokens';
$string['diag_tokensource_file'] = 'Token-Datei';
$string['diag_tokensource_none'] = 'Keine';
$string['diag_tokensource_setting'] = 'Verschlüsselte Einstellung';
$string['diag_url'] = 'Adresse des Endpunkts';
$string['diagnostics'] = 'Metrik-Diagnose';
$string['pluginname'] = 'Metrik-Endpunkt';
$string['privacy:metadata'] = 'Der Metrik-Endpunkt speichert keine personenbezogenen Daten. Er gibt nur Zählwerte und Zeitstempel für die ganze Website aus, zum Beispiel die Zahl der Konten oder die Länge der Aufgaben-Warteschlange. Aktive Konten werden einmal je Stunde gezählt, Zahlen unter 5 werden als 0 ausgegeben, damit die Werte nicht zeigen, wann eine einzelne Person die Website nutzt.';
$string['settings_allowedips'] = 'Erlaubte Netze';
$string['settings_allowedips_desc'] = 'Adressen oder Netze, die den Endpunkt abrufen dürfen, eines je Zeile, zum Beispiel 10.42.0.0/16. Leer lassen, um alle Adressen zuzulassen; das Token ist immer erforderlich. In der Plattform begrenzt zusätzlich eine NetworkPolicy den Metrik-Port auf den Monitoring-Namespace.';
$string['settings_enabled'] = 'Endpunkt einschalten';
$string['settings_enabled_desc'] = 'Der Endpunkt admin/tool/ltqmetrics/metrics.php antwortet nur, wenn er eingeschaltet und ein Token konfiguriert ist. Sonst antwortet er mit Status 404.';
$string['settings_listeneronly'] = 'Nur über den internen Listener';
$string['settings_listeneronly_desc'] = 'Nur Anfragen beantworten, die über den internen Listener des Webservers kommen; er setzt die Server-Variable {$a} auf 1. Anfragen über den öffentlichen Webserver erhalten dann Status 404, auch wenn eine Pfadregel des Ingress fehlt. In der Plattform wird dies in config.php gesetzt; ohne einen solchen Listener ausgeschaltet lassen.';
$string['settings_page'] = 'Einstellungen des Metrik-Endpunkts';
$string['settings_token'] = 'Token';
$string['settings_token_desc'] = 'Token für Anfragen mit dem Header "Authorization: Bearer ...", mindestens {$a} Zeichen. Es wird verschlüsselt gespeichert und nur genutzt, wenn keine Token-Datei konfiguriert ist.';
$string['settings_tokenfile'] = 'Token-Datei';
$string['settings_tokenfile_set'] = 'Das Token wird aus der Datei <code>{$a}</code> gelesen. Der Pfad wird in config.php gesetzt und kann hier nicht geändert werden. Für eine Rotation darf die Datei zwei Tokens in getrennten Zeilen enthalten, das aktuelle und das nächste.';
$string['settings_tokenfile_unset'] = 'Es ist keine Token-Datei konfiguriert. In der Plattform wird der Pfad in config.php gesetzt: <code>$CFG->forced_plugin_settings[\'tool_ltqmetrics\'][\'tokenfile\'] = \'/run/secrets/ltqmetrics/token\';</code>';
$string['task_refresh'] = 'Werte des Metrik-Endpunkts erheben';
$string['token_fileunreadable'] = 'Die Token-Datei kann nicht gelesen werden. Der Endpunkt bleibt aus; die verschlüsselte Einstellung wird nicht ersatzweise genutzt.';
$string['token_none'] = 'Es ist kein Token konfiguriert.';
$string['token_toomany'] = 'Die Token-Datei enthält mehr als zwei Tokens. Sie darf das aktuelle und das nächste Token in getrennten Zeilen enthalten.';
$string['token_tooshort'] = 'Das Token ist kürzer als {$a} Zeichen oder enthält Leerraum.';
$string['token_undecryptable'] = 'Das gespeicherte Token kann nicht entschlüsselt werden, zum Beispiel weil sich der Verschlüsselungsschlüssel der Website geändert hat.';
