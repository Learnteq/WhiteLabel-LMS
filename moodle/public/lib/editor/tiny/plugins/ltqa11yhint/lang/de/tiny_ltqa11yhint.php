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
 * Language strings of tiny_ltqa11yhint (German).
 *
 * @package    tiny_ltqa11yhint
 * @category   string
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['autohint'] = 'Hinweise beim Schreiben und nach dem Speichern automatisch anzeigen';
$string['autohint_off'] = 'Automatische Hinweise sind ausgeschaltet. Die Prüfung bleibt im Menü Werkzeuge und in der Werkzeugleiste verfügbar; in ihrem Dialog lassen sich die Hinweise wieder einschalten.';
$string['autohint_on'] = 'Automatische Hinweise sind eingeschaltet.';
$string['buttontitle'] = 'Barrierefreiheit prüfen';
$string['corechecker'] = 'Die Barrierefreiheitsprüfung des Editors im Menü Werkzeuge prüft weitere Regeln.';
$string['detail_contrast'] = 'Kontrast {$a->ratio}:1, mindestens {$a->required}:1 ist nötig.';
$string['detail_headings'] = 'Eine Überschrift der Ebene {$a->level} folgt auf eine Überschrift der Ebene {$a->previous}.';
$string['detail_imagealt_empty'] = 'Der Alternativtext ist leer, das Bild ist aber nicht als dekorativ markiert.';
$string['detail_imagealt_filename'] = 'Der Alternativtext ist ein Dateiname.';
$string['detail_imagealt_missing'] = 'Das Bild hat keinen Alternativtext.';
$string['detail_linktext'] = 'Der Link hat keinen Text, den ein Screenreader vorlesen kann.';
$string['detail_mediacaptions_audio'] = 'Die Audiodatei hat keine Untertitelspur.';
$string['detail_mediacaptions_link'] = 'Der Link auf eine Mediendatei wird als Player ohne Untertitel angezeigt.';
$string['detail_mediacaptions_video'] = 'Das Video hat keine Untertitelspur.';
$string['detail_tableheaders'] = 'Die Tabelle hat keine Kopfzellen.';
$string['dialogtitle'] = 'Barrierefreiheitsprüfung';
$string['dismiss'] = 'Nicht mehr anzeigen';
$string['feature_check'] = 'Barrierefreiheitsprüfung im Editor';
$string['feature_check_desc'] = 'Prüfung des Textes im Editor mit Fundstellen und Behebungshinweisen (US-E05-006). Aus: Der Editor lädt nichts von der Prüfung.';
$string['feature_savehint'] = 'Barrierefreiheitshinweis beim Schreiben und nach dem Speichern';
$string['feature_savehint_desc'] = 'Statuszeile unter dem Editor und eine Benachrichtigung nach dem Speichern, wenn der Text Probleme hat. Das Speichern wird nie blockiert (US-E05-006 AK3).';
$string['goto'] = 'Zur Fundstelle';
$string['goto_label'] = 'Zur Fundstelle: {$a}';
$string['limits'] = 'Die Prüfung findet häufige Probleme des Textes. Sie ersetzt keine Durchsicht von Hand, etwa der Lesereihenfolge oder der Aussagekraft von Alternativtexten.';
$string['location'] = 'Fundstelle';
$string['location_image'] = 'Bild {$a}';
$string['ltqa11yhint:use'] = 'Barrierefreiheitsprüfung im Editor verwenden';
$string['noissues'] = 'Keine Probleme gefunden.';
$string['pluginname'] = 'Barrierefreiheitshinweise';
$string['privacy:metadata:preference:dismissed'] = 'Ob die Person die automatischen Barrierefreiheitshinweise im Editor ausgeschaltet hat („Nicht mehr anzeigen“).';
$string['privacy:preference:dismissed'] = 'Automatische Barrierefreiheitshinweise im Editor ausgeschaltet';
$string['rule_contrast'] = 'Textkontrast zu gering';
$string['rule_contrast_fix'] = 'Wählen Sie eine dunklere Textfarbe oder einen helleren Hintergrund, oder umgekehrt, oder entfernen Sie die Farbe. Normaler Text braucht 4,5:1, großer Text (24 Pixel, fett 18,7 Pixel) 3:1.';
$string['rule_headings'] = 'Übersprungene Überschriftenebene';
$string['rule_headings_fix'] = 'Verwenden Sie die nächste Ebene unter der vorigen Überschrift, etwa Überschrift 3 unter Überschrift 2. Die Ebene stellen Sie im Menü Format, Blöcke ein.';
$string['rule_imagealt'] = 'Bild ohne Alternativtext';
$string['rule_imagealt_fix'] = 'Markieren Sie das Bild, öffnen Sie den Bilddialog und beschreiben Sie das Bild, oder markieren Sie es als dekorativ, wenn es keine Information trägt.';
$string['rule_linktext'] = 'Link ohne Text';
$string['rule_linktext_fix'] = 'Geben Sie dem Link einen Text, der sagt, wohin er führt, oder geben Sie einem verlinkten Bild einen Alternativtext.';
$string['rule_mediacaptions'] = 'Medien ohne Untertitel';
$string['rule_mediacaptions_fix'] = 'Markieren Sie das Medium, öffnen Sie den Mediendialog und fügen Sie eine Untertiteldatei (WebVTT) hinzu, oder stellen Sie ein Transkript daneben.';
$string['rule_tableheaders'] = 'Tabelle ohne Kopfzellen';
$string['rule_tableheaders_fix'] = 'Legen Sie in den Eigenschaften der Tabelle oder der Zeile die erste Zeile oder die erste Spalte als Kopfzellen fest.';
$string['savehint'] = 'Anzahl möglicher Barrierefreiheitsprobleme im abgeschickten Text: {$a}. Das Speichern wurde nicht blockiert. Öffnen Sie den Text im Editor und wählen Sie „Barrierefreiheit prüfen“ im Menü Werkzeuge, um Fundstellen und Behebungshinweise zu sehen.';
$string['settings_core'] = 'Funktionen des Kerns';
$string['settings_core_desc'] = 'Einige Anforderungen erfüllt der Kern; sie werden dort konfiguriert und hier nicht nachgebaut. Der Bilddialog des Editors verlangt einen Alternativtext oder die Markierung „dekorativ“ (tiny_media): {$a->mediaalt}. Die Barrierefreiheitsprüfung des Editors (tiny_accessibilitychecker) ist eingeschaltet: {$a->corechecker}. Beide werden in der Plugin-Verwaltung des Editors geschaltet.';
$string['settings_rules'] = 'Aktive Prüfregeln';
$string['settings_rules_desc'] = 'Prüfregeln der Prüfung im Editor für diese Instanz. Ob die Prüfung und der automatische Hinweis eingeschaltet sind, wird über die Feature-Schlüssel in der Steuerkonsole festgelegt, auch je Kategorie und Kurs.';
$string['show'] = 'Probleme anzeigen';
$string['status'] = 'Barrierefreiheit: mögliche Probleme in diesem Text: {$a}';
$string['summary'] = 'Gefundene mögliche Probleme: {$a}';
