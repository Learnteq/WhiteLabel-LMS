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
 * Language strings of local_ltqplatform (German).
 *
 * @package    local_ltqplatform
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['banner_dismiss'] = 'Ausblenden';
$string['banner_dismiss_detail'] = 'Hinweis zu {$a->limit} bei {$a->level} %';
$string['banner_dismissed'] = 'Der Hinweis ist ausgeblendet, bis eine höhere Warnstufe erreicht ist.';
$string['banner_full'] = '{$a->value} von {$a->max} genutzt ({$a->percent} %). Bestehende Konten können sich weiter anmelden und lernen. Erweitern Sie das Paket oder räumen Sie auf, bevor Sie weitere anlegen.';
$string['banner_full_title'] = 'Paketgrenze erreicht: {$a->limit}';
$string['banner_label'] = 'Hinweise der Plattform';
$string['banner_limits_link'] = 'Nutzung anzeigen';
$string['banner_notices'] = 'Ungelesene Hinweise der Plattform: {$a}.';
$string['banner_notices_link'] = 'Hinweise lesen';
$string['banner_notices_title'] = 'Neuigkeiten der Plattform';
$string['banner_portal_link'] = 'Paket im Kundenportal verwalten';
$string['banner_warning'] = '{$a->value} von {$a->max} genutzt ({$a->percent} %). Erweitern Sie das Paket rechtzeitig oder räumen Sie auf.';
$string['banner_warning_title'] = 'Paketgrenze bald erreicht: {$a->limit}';
$string['cli_help'] = 'Berechnet die Nutzung der Paketgrenzen sofort und speichert erreichte Warnstufen.

Optionen:
  --json      Schreibt ein JSON-Objekt nach ltq-cli-result 1.0.0.
  -h, --help  Zeigt diese Hilfe.

Exit-Codes: 0 Erfolg, 1 Problem in der Einstellung limits, 4 ungültiger Aufruf.

Beispiel:
  php local/ltqplatform/cli/refresh.php --json';
$string['error_cancel_failed'] = 'Der Kapazitätsplaner hat die Stornierung der Reservierung nicht bestätigt.';
$string['error_exam_duration'] = 'Geben Sie eine Dauer von 1 bis {$a->max} Minuten ein.';
$string['error_exam_participants_max'] = 'Geben Sie höchstens {$a->max} Teilnehmende ein.';
$string['error_exam_participants_threshold'] = 'Eine Anmeldung ist erst ab {$a->threshold} Teilnehmenden nötig. Geben Sie mindestens {$a->threshold} ein oder schalten Sie die Anmeldung aus; kleinere Prüfungen skaliert die Plattform selbst.';
$string['error_exam_start_past'] = 'Der Beginn der Prüfung muss in der Zukunft liegen.';
$string['error_limit_count'] = 'Grenze {$a}: Die Zählweise ist unbekannt. Erlaubt sind accounts_not_suspended, accounts und active_month.';
$string['error_limit_invalid'] = 'Grenze {$a}: Der Schlüssel oder der Eintrag ist ungültig.';
$string['error_limit_max'] = 'Grenze {$a}: max muss eine Zahl größer als 0 sein.';
$string['error_limit_used'] = 'Grenze {$a}: used muss eine Zahl nicht unter 0 sein.';
$string['error_limit_warnat'] = 'Grenze {$a}: warnAt muss eine Liste ganzer Zahlen von 1 bis 1000 sein.';
$string['error_limits_json'] = 'Die Einstellung limits ist kein JSON-Objekt mit dem Feld limits.';
$string['error_limits_schema'] = 'Die Schemaversion „{$a}“ der Einstellung limits wird nicht unterstützt; erwartet ist 1.x.y.';
$string['error_limits_toomany'] = 'Die Einstellung limits enthält mehr als {$a} Grenzen; die übrigen werden ignoriert.';
$string['error_notconfigured'] = 'Die Verbindung zum Kapazitätsplaner ist nicht eingerichtet.';
$string['error_notice_id'] = 'Ein Hinweis hat eine ungültige oder doppelte Kennung „{$a}“.';
$string['error_notice_invalid'] = 'Der Hinweis „{$a}“ hat einen ungültigen Titel, Text, Datum, Adresse oder Empfängerkreis.';
$string['error_notices_json'] = 'Die Einstellung notices ist kein JSON-Objekt mit einer Liste notices.';
$string['error_notices_schema'] = 'Die Schemaversion „{$a}“ der Einstellung notices wird nicht unterstützt; erwartet ist 1.x.y.';
$string['error_notices_toomany'] = 'Die Einstellung notices enthält mehr als {$a} Hinweise; die übrigen werden ignoriert.';
$string['error_postonly'] = 'Diese Aktion erfordert das Absenden eines Formulars.';
$string['event_exam_capacity_answered'] = 'Prüfungskapazität beantwortet';
$string['event_exam_capacity_requested'] = 'Prüfungskapazität angefragt';
$string['event_limit_reached'] = 'Warnstufe einer Paketgrenze erreicht';
$string['exam_cancelled'] = 'Die Anmeldung des Prüfungstermins wurde zurückgezogen.';
$string['exam_duration'] = 'Dauer in Minuten';
$string['exam_header'] = 'Prüfungskapazität';
$string['exam_intro'] = 'Melden Sie eine Online-Prüfung ab {$a->threshold} Teilnehmenden mindestens {$a->hours} Stunden vor Beginn an. Die Plattform reserviert dann Kapazität von 30 Minuten vor Beginn bis 30 Minuten nach dem Ende. Übermittelt werden nur Termin und Anzahl, keine Namen.';
$string['exam_locked'] = 'Die Prüfung läuft oder beginnt in weniger als 30 Minuten. Bis 30 Minuten nach dem Ende lässt sich die Anmeldung weder ändern noch zurückziehen, damit die reservierte Kapazität erhalten bleibt. Der Test selbst lässt sich speichern.';
$string['exam_notice_rejected'] = 'Der Test wurde gespeichert, aber es wurde keine Kapazität reserviert. {$a}';
$string['exam_notice_unconfirmed'] = 'Der Test wurde gespeichert. {$a}';
$string['exam_over'] = 'Der angemeldete Prüfungstermin ist vorbei. Um einen neuen Termin anzumelden, schalten Sie die Anmeldung wieder ein.';
$string['exam_participants'] = 'Erwartete Teilnehmende';
$string['exam_participants_help'] = 'Die Zahl der Personen, die die Prüfung voraussichtlich gleichzeitig ablegen. Nur diese Zahl wird an die Plattform übermittelt.';
$string['exam_registered'] = 'Angemeldet: {$a->start}, {$a->duration} Minuten, {$a->participants} Teilnehmende.';
$string['exam_reserve_label'] = 'Diese Prüfung beim Kapazitätsplaner anmelden';
$string['exam_start'] = 'Beginn der Prüfung';
$string['exam_status'] = 'Stand der Anmeldung';
$string['feature_examreservation'] = 'Prüfungsanmeldung';
$string['feature_examreservation_desc'] = 'Lehrende melden Online-Prüfungen mit vielen Teilnehmenden in den Testeinstellungen an, damit die Plattform Kapazität reserviert.';
$string['feature_limits'] = 'Warnungen zu Paketgrenzen';
$string['feature_limits_desc'] = 'Warnt die Administration in der Instanz und per E-Mail, wenn die Nutzung eine Warnstufe einer Paketgrenze erreicht.';
$string['feature_notices'] = 'Hinweise der Plattform';
$string['feature_notices_desc'] = 'Zeigt Hinweise, die die Plattform liefert, zum Beispiel zu Änderungen nach einem Update.';
$string['feature_off'] = 'Diese Funktion ist in der Steuerkonsole ausgeschaltet.';
$string['limit_courses'] = 'Kurse';
$string['limit_storagegb'] = 'Speicher in GB';
$string['limit_users'] = 'Konten';
$string['limits_calculated'] = 'Zuletzt berechnet: {$a}.';
$string['limits_caption'] = 'Nutzung der Paketgrenzen';
$string['limits_level'] = 'Warnstufe';
$string['limits_level_none'] = 'Keine';
$string['limits_level_reached'] = '{$a} % erreicht';
$string['limits_limit'] = 'Grenze';
$string['limits_max'] = 'Paketgrenze';
$string['limits_none'] = 'Die Plattform hat keine Paketgrenzen geliefert. Ohne sie gelten keine Grenzen.';
$string['limits_pending'] = 'Eine neue Berechnung ist eingeplant und folgt in wenigen Minuten.';
$string['limits_percent'] = 'Nutzung in %';
$string['limits_portal'] = 'Paket im Kundenportal verwalten';
$string['limits_refresh'] = 'Jetzt berechnen';
$string['limits_refreshed'] = 'Die Nutzung wurde neu berechnet.';
$string['limits_value'] = 'Genutzt';
$string['limitspage'] = 'Paketnutzung';
$string['ltqplatform:reserveexam'] = 'Prüfungstermine beim Kapazitätsplaner anmelden';
$string['ltqplatform:viewlimits'] = 'Warnstufen der Paketgrenzen sehen';
$string['ltqplatform:viewnotices'] = 'Hinweise der Plattform lesen';
$string['message_examlink'] = 'Testeinstellungen öffnen';
$string['message_examrejected'] = 'Der Kapazitätsplaner hat die Prüfung „{$a->name}“ am {$a->start} mit {$a->participants} Teilnehmenden abgelehnt. {$a->status}';
$string['message_examrejected_subject'] = 'Prüfungskapazität abgelehnt: {$a->name}';
$string['message_examunconfirmed'] = 'Die Anmeldung der Prüfung „{$a->name}“ am {$a->start} mit {$a->participants} Teilnehmenden ist nicht bestätigt. {$a->status}';
$string['message_examunconfirmed_subject'] = 'Prüfungskapazität nicht bestätigt: {$a->name}';
$string['message_limitfull'] = 'Die Paketgrenze {$a->limit} von {$a->site} ist erreicht: {$a->value} von {$a->max}. Bestehende Konten können sich weiter anmelden und lernen. Erweitern Sie das Paket oder räumen Sie auf.';
$string['message_limitfull_subject'] = 'Paketgrenze erreicht: {$a->limit}';
$string['message_limitwarning'] = 'Die Nutzung der Paketgrenze {$a->limit} von {$a->site} hat {$a->level} % erreicht: {$a->value} von {$a->max}. Erweitern Sie das Paket rechtzeitig oder räumen Sie auf.';
$string['message_limitwarning_subject'] = 'Paketgrenze bei {$a->level} %: {$a->limit}';
$string['messageprovider:examcapacity'] = 'Probleme bei der Anmeldung von Prüfungsterminen';
$string['messageprovider:limitwarning'] = 'Warnstufen der Paketgrenzen';
$string['notices_markallread'] = 'Alle Hinweise als gelesen markieren';
$string['notices_marked'] = 'Die Hinweise wurden als gelesen markiert.';
$string['notices_markread'] = 'Als gelesen markieren';
$string['notices_more'] = 'Weitere Informationen';
$string['notices_none'] = 'Es gibt keine Hinweise der Plattform.';
$string['notices_read'] = 'Gelesen';
$string['notices_unread'] = 'Ungelesen';
$string['noticespage'] = 'Hinweise der Plattform';
$string['pluginname'] = 'Plattformanbindung';
$string['privacy:metadata:capacityplanner'] = 'Um Kapazität für eine Prüfung zu reservieren, sendet die Instanz eine zufällige Referenz, den Beginn, die Dauer und die Zahl der Teilnehmenden an den Kapazitätsplaner der Plattform. Kurs, Test und Personen werden nicht übermittelt.';
$string['privacy:metadata:capacityplanner:duration'] = 'Dauer der Prüfung in Minuten.';
$string['privacy:metadata:capacityplanner:participants'] = 'Erwartete Zahl der Teilnehmenden.';
$string['privacy:metadata:capacityplanner:reference'] = 'Zufällige Referenz der Anmeldung.';
$string['privacy:metadata:capacityplanner:start'] = 'Beginn der Prüfung.';
$string['privacy:metadata:examres'] = 'Beim Kapazitätsplaner angemeldete Prüfungstermine.';
$string['privacy:metadata:examres:cmid'] = 'Der Test der Prüfung.';
$string['privacy:metadata:examres:duration'] = 'Dauer der Prüfung in Minuten.';
$string['privacy:metadata:examres:participants'] = 'Erwartete Zahl der Teilnehmenden.';
$string['privacy:metadata:examres:status'] = 'Stand der Anmeldung.';
$string['privacy:metadata:examres:timecreated'] = 'Zeitpunkt der ersten Anmeldung.';
$string['privacy:metadata:examres:timemodified'] = 'Zeitpunkt der letzten Änderung.';
$string['privacy:metadata:examres:timestart'] = 'Beginn der Prüfung.';
$string['privacy:metadata:examres:userid'] = 'Die Person, die den Prüfungstermin angemeldet hat.';
$string['privacy:metadata:preference:dismissed'] = 'Warnstufen von Paketgrenzen, deren Hinweis die Person ausgeblendet hat.';
$string['privacy:metadata:preference:noticesread'] = 'Hinweise der Plattform, die die Person als gelesen markiert hat.';
$string['privacy:path:examres'] = 'Prüfungsanmeldung';
$string['settings_capacityapiurl'] = 'Adresse des Kapazitätsplaners';
$string['settings_capacityapiurl_desc'] = 'Basisadresse der Kapazitäts-API ltq-capacity v1, nur HTTPS. Ohne sie können keine Prüfungstermine angemeldet werden.';
$string['settings_connection'] = 'Verbindung zur Plattform';
$string['settings_connection_desc'] = 'Die Plattform setzt diese Werte als erzwungene Einstellungen in config.php. In der Datenbank gespeicherte Werte werden nicht beachtet; deshalb lassen sie sich hier nicht ändern. Ohne sie bleibt das Plugin wirkungslos.';
$string['settings_default'] = 'Nicht von der Plattform gesetzt. Es gilt der Standardwert {$a}.';
$string['settings_empty'] = 'Von der Plattform gesetzt, leer.';
$string['settings_examleadhours'] = 'Vorlaufzeit in Stunden';
$string['settings_examleadhours_desc'] = 'Vorlaufzeit, die Lehrenden angezeigt wird. Der Kapazitätsplaner prüft sie.';
$string['settings_examthreshold'] = 'Schwellwert der Teilnehmenden';
$string['settings_examthreshold_desc'] = 'Ab dieser Zahl erwarteter Teilnehmender ist eine Anmeldung nötig und möglich.';
$string['settings_instanceid'] = 'Instanzkennung';
$string['settings_instanceid_desc'] = 'UUID der Instanz in der Kontrollebene, von der Plattform gesetzt.';
$string['settings_invalid'] = 'Von der Plattform gesetzt, aber ungültig. Der Wert bleibt ohne Wirkung.';
$string['settings_json_set'] = 'Von der Plattform gesetzt.';
$string['settings_limits'] = 'Paketgrenzen';
$string['settings_limits_desc'] = 'Paketgrenzen nach dem Schema ltq-limits 1.0. Leer bedeutet keine Grenzen. Die Seite „Paketnutzung“ zeigt sie.';
$string['settings_notforced'] = 'Nicht von der Plattform gesetzt. Die Funktion bleibt ohne Wirkung.';
$string['settings_notices'] = 'Hinweise';
$string['settings_notices_desc'] = 'Hinweise der Plattform für die Administration. Leer bedeutet keine Hinweise.';
$string['settings_page'] = 'Einstellungen';
$string['settings_portalurl'] = 'Adresse des Kundenportals';
$string['settings_portalurl_desc'] = 'HTTPS-Adresse, unter der die Administration das Paket verwaltet. Der Hinweis und die Nutzungsseite verlinken dorthin.';
$string['settings_token_ok'] = 'Die Token-Datei ist gesetzt und ein Token ist lesbar.';
$string['settings_token_unreadable'] = 'Die Token-Datei ist gesetzt, aber nicht lesbar oder ohne Token.';
$string['settings_token_unset'] = 'Es ist keine Token-Datei gesetzt. Die Plattform setzt den Pfad in config.php.';
$string['settings_tokenfile'] = 'Instanz-Token';
$string['status_cancelled'] = 'Die Anmeldung wurde zurückgezogen.';
$string['status_confirmed'] = 'Für diese Prüfung ist Kapazität reserviert.';
$string['status_earliest'] = 'Der früheste reservierbare Beginn ist {$a}.';
$string['status_maxallowed'] = 'Reservierbar sind höchstens {$a} Teilnehmende.';
$string['status_quizsaved'] = 'Der Test selbst ist gespeichert. Ändern Sie Termin oder Anzahl und speichern Sie erneut.';
$string['status_rejected_capacity'] = 'Die Plattform hat in diesem Zeitfenster keine freie Kapazität.';
$string['status_rejected_leadtime'] = 'Die Anmeldung erfolgt zu kurz vor Beginn.';
$string['status_rejected_quota'] = 'Das Kontingent des Pakets ist in diesem Zeitfenster erschöpft.';
$string['status_requested'] = 'Die Anmeldung wurde gesendet; die Antwort des Kapazitätsplaners steht aus.';
$string['status_unconfirmed_deferred'] = 'Gespeichert, noch nicht gesendet: Die Anmeldung wurde kurz nach der letzten Anfrage geändert. Sie wird in wenigen Minuten an den Kapazitätsplaner gesendet.';
$string['status_unconfirmed_invalid'] = 'Nicht bestätigt: Der Kapazitätsplaner hat unerwartet geantwortet. Die Anmeldung wird automatisch erneut gesendet; die Administration wurde benachrichtigt.';
$string['status_unconfirmed_token'] = 'Nicht bestätigt: Die Instanz konnte sich beim Kapazitätsplaner nicht anmelden. Die Anmeldung wird automatisch erneut gesendet; die Administration wurde benachrichtigt.';
$string['status_unconfirmed_unreachable'] = 'Nicht bestätigt: Der Kapazitätsplaner war nicht erreichbar. Die Anmeldung wird automatisch erneut gesendet; die Administration wurde benachrichtigt.';
$string['statusname_cancelled'] = 'Zurückgezogen';
$string['statusname_confirmed'] = 'Reserviert';
$string['statusname_rejected'] = 'Nicht reservierbar';
$string['statusname_requested'] = 'Angefragt';
$string['statusname_unconfirmed'] = 'Nicht bestätigt';
$string['task_cleanup'] = 'Abgelaufene Prüfungsanmeldungen und Warnstufen löschen';
$string['task_refresh_limits'] = 'Nutzung der Paketgrenzen berechnen';
$string['task_sync_reservations'] = 'Nicht bestätigte Prüfungsanmeldungen erneut senden';
