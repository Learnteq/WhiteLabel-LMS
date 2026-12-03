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
 * Language strings for theme_ltq (de).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activitynav:locked'] = 'Nächste Aktivität gesperrt:';
$string['activitynav:next'] = 'Weiter:';
$string['activitynav:previous'] = 'Zurück:';
$string['appearance'] = 'Darstellung';
$string['brandcolour'] = 'Markenfarbe';
$string['brandcolour_desc'] = 'Hauptfarbe Ihrer Organisation als #rrggbb. Das Theme leitet daraus eine vollständige Tonleiter ab und prüft alle Text- und Bedienelementfarben in Hell und Dunkel gegen WCAG 2.2 AA (4,5:1 für Text, 3:1 für Bedienelemente). Erreicht eine Farbe diese Werte nicht, wird sie auf die nächste konforme Stufe verschoben; beide Werte werden angezeigt. Leer lassen für die Standardfarbe.';
$string['brandcolourconformant'] = 'Die Markenfarbe {$a->input} erfüllt alle Kontrastanforderungen. Schaltflächen nutzen im hellen Modus {$a->light} ({$a->lightratio}:1 mit weißer Schrift) und im dunklen Modus {$a->dark}.';
$string['brandcolourcorrected'] = 'Konforme Variante: Ihre Markenfarbe {$a->input} erreicht nicht überall den nötigen Kontrast. Schaltflächen und Links nutzen deshalb im hellen Modus {$a->light} ({$a->lightratio}:1 mit weißer Schrift) und im dunklen Modus {$a->dark}. Ihre Farbe bleibt der Anker der Tonleiter.';
$string['brandcolourinvalid'] = 'Ungültige Farbe „{$a}“. Geben Sie eine hexadezimale Farbe wie #0b5cad ein.';
$string['brandcolournoconformant'] = 'Für die Farbe „{$a}“ wurde keine konforme Variante gefunden. Die bisherige Markenfarbe bleibt aktiv.';
$string['check_colourmode'] = 'Farbmodus von theme_ltq';
$string['check_colourmode_core'] = 'Das Theme nutzt die Farbmodi von Moodle.';
$string['check_colourmode_coreoff'] = 'Moodle bringt eigene Farbmodi mit, sie sind aber ausgeschaltet. Das Theme nutzt seine eigene Farbmodus-Schicht, deshalb funktionieren Umschalter in der Kopfleiste, Benutzermenü und Seite Darstellung weiter. Um den Farbmodus an Moodle zu übergeben, schalten Sie die Farbmodi in den Boost-Einstellungen ein.';
$string['check_colourmode_own'] = 'Das Theme nutzt seine eigene Farbmodus-Schicht.';
$string['check_customscss'] = 'Zusätzliches SCSS von theme_ltq';
$string['check_customscss_error'] = 'Das gespeicherte zusätzliche SCSS wird nicht angewendet, weil es einen Fehler enthält (geprüft {$a}). Theme, Tokens und Markenfarbe werden ohne es kompiliert.';
$string['check_customscss_ok'] = 'Das zusätzliche SCSS wird angewendet oder ist leer.';
$string['choosereadme'] = 'LTQ ist ein Child-Theme von Boost auf Basis der Design-Tokens des Design-Systems: Markenfarbe mit Kontrastprüfung, heller und dunkler Modus, lokale Schriften und barrierefreie Voreinstellungen.';
$string['colourmode'] = 'Farbmodus';
$string['colourmode:auto'] = 'Systemeinstellung folgen';
$string['colourmode:dark'] = 'Dunkel';
$string['colourmode:light'] = 'Hell';
$string['colourmode_help'] = 'Wählen Sie Hell oder Dunkel oder folgen Sie der Einstellung Ihres Geräts. Umschalter in der Kopfleiste, Benutzermenü und diese Seite zeigen immer dieselbe Wahl.';
$string['colourmodesaved'] = 'Ihr Farbmodus wurde gespeichert.';
$string['colourmodesdisabled'] = 'Farbmodi sind auf dieser Website ausgeschaltet.';
$string['configtitle'] = 'LTQ';
$string['corecolourmode'] = 'Farbmodi von Moodle';
$string['corecolourmode_desc'] = 'Diese Moodle-Version bringt eigene Farbmodi mit. Das Theme nutzt sie, damit es nur einen Farbmodus und eine Präferenz gibt. Farbmodi schalten Sie in den <a href="{$a}">Boost-Einstellungen</a> (Reiter Erweiterte Einstellungen) ein oder aus und wählen dort den Standardmodus.';
$string['corecolourmodeoff'] = 'Farbmodi von Moodle sind ausgeschaltet';
$string['corecolourmodeoff_desc'] = 'Diese Moodle-Version bringt eigene Farbmodi mit, sie sind aber ausgeschaltet. Das Theme nutzt deshalb seine eigene Farbmodus-Schicht mit den Einstellungen auf dieser Seite. Um den Farbmodus an Moodle zu übergeben, schalten Sie die Farbmodi in den <a href="{$a}">Boost-Einstellungen</a> (Reiter Erweiterte Einstellungen) ein; bereits gewählte Präferenzen werden übernommen.';
$string['courseheader:continue'] = 'Weiter lernen';
$string['courseheader:count'] = '{$a->completed} von {$a->total} Aktivitäten abgeschlossen';
$string['courseheader:percent'] = '{$a} %';
$string['courseheader:progress'] = 'Kursfortschritt:';
$string['courseheader:start'] = 'Kurs starten';
$string['customscss'] = 'Zusätzliches SCSS';
$string['customscss_desc'] = 'SCSS, das nach dem Theme eingefügt wird. Es wird vor dem Speichern geprüft: zuerst für sich, dann zusammen mit dem ganzen Theme in einem Staging-Lauf. Code mit Fehlern wird nicht gespeichert und nie live geschaltet; das zuletzt gültige CSS bleibt aktiv. Nutzen Sie die Tokens (var(--ltq-...)) statt fester Farben.';
$string['customscssinvalid'] = 'Das SCSS wurde nicht gespeichert, weil es einen Fehler enthält. Das zuletzt gültige CSS bleibt aktiv. Details: {$a}';
$string['customscsstokens'] = 'Das SCSS wurde nicht gespeichert, weil es Farb-Tokens des Themes setzt und damit die Kontrastprüfung der Markenfarbe umgehen würde: {$a}. Nutzen Sie für Farben die Einstellung Markenfarbe oder gestalten Sie Elemente mit den vorhandenen Tokens (var(--ltq-...)).';
$string['darkmode'] = 'Dunkelmodus';
$string['defaultcolourmode'] = 'Standard-Farbmodus';
$string['defaultcolourmode_desc'] = 'Farbmodus für Personen, die keinen gewählt haben. „Systemeinstellung folgen“ nutzt die Einstellung des Geräts.';
$string['font:atkinson'] = 'Atkinson Hyperlegible (SIL OFL 1.1, lokal)';
$string['font:inter'] = 'Inter (SIL OFL 1.1, lokal, Standard)';
$string['font:noto'] = 'Noto Sans (von Moodle ab 5.3 bereitgestellt, sonst Systemschrift)';
$string['font:system'] = 'Systemschrift';
$string['fontfamily'] = 'Schrift';
$string['fontfamily_desc'] = 'Schrift für Text und Überschriften. Alle Schriften werden von dieser Website ausgeliefert; es wird kein externer Schriftdienst genutzt.';
$string['headertoggle'] = 'Farbmodus-Umschalter in der Kopfleiste';
$string['headertoggle_desc'] = 'Zeigt in der Kopfleiste und auf der Login-Seite eine Schaltfläche, die mit einem Klick zwischen hellem und dunklem Modus wechselt. Ist sie ausgeblendet, können Personen den Farbmodus weiterhin im Benutzermenü und in ihren Einstellungen wählen.';
$string['locked'] = 'Gesperrt';
$string['logo'] = 'Logo';
$string['logo_desc'] = 'SVG oder PNG, angezeigt in der Kopfleiste und auf der Login-Seite. Aus SVG-Dateien werden Skripte und externe Verweise entfernt.';
$string['logoalt'] = 'Alternativtext des Logos';
$string['logoalt_desc'] = 'Text, der statt des Logos vorgelesen wird, meist der Name Ihrer Organisation. Pflicht, sobald ein Logo gesetzt ist; ohne Logo wird der Name der Website genutzt.';
$string['logoaltrequired'] = 'Geben Sie einen Alternativtext für das Logo ein.';
$string['ltq:editexpertscss'] = 'Zusätzliches SCSS des Themes bearbeiten';
$string['pluginname'] = 'LTQ';
$string['privacy:metadata:preference:colourmode'] = 'Der von der Person gewählte Farbmodus (Hell, Dunkel oder Systemeinstellung folgen). Derselbe Wert liegt ein Jahr lang in einem technisch notwendigen Browser-Cookie, damit Seiten ohne Anmeldung im gewählten Modus erscheinen. Kein Tracking.';
$string['privacy:preference:colourmode'] = 'Farbmodus: {$a}';
$string['region-side-pre'] = 'Rechts';
$string['settingsadvanced'] = 'Erweitert';
$string['settingsbasics'] = 'Grundlagen';
$string['settingsbasics_desc'] = 'Logo, Markenfarbe und Schrift. Änderungen gelten für alle Seiten, die Login-Seite und beide Farbmodi.';
$string['settingscolourmode'] = 'Farbmodus';
$string['tableregion'] = 'Scrollbare Tabelle: {$a}';
$string['tableregion:default'] = 'Scrollbare Tabelle';
$string['tokenerror'] = 'Fehler in den Design-Tokens.';
$string['tokenfileinvalid'] = 'Die Token-Datei {$a} kann nicht gelesen werden.';
$string['usermenuitem'] = 'Farbmodus: {$a}';
$string['usermenuitemselected'] = 'Farbmodus: {$a} (ausgewählt)';
