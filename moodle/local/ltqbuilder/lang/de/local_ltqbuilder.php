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
 * Language strings of local_ltqbuilder (German).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alllanguages'] = 'Alle Sprachen';
$string['background:brand'] = 'Marke';
$string['background:brand-subtle'] = 'Marke, dezent';
$string['background:surface'] = 'Fläche';
$string['background:surface-alt'] = 'Fläche, alternativ';
$string['block:button'] = 'Schaltfläche oder Link';
$string['block:button_desc'] = 'Handlungsaufforderung mit eindeutigem Linktext.';
$string['block:cardgrid'] = 'Kachelraster';
$string['block:cardgrid_desc'] = 'Bis zu zwölf Karten mit Titel, Text, Bild und je einem Link.';
$string['block:courselist'] = 'Kurskarten';
$string['block:courselist_desc'] = 'Kurse einer Kategorie oder einer Auswahl, nur die für Besuchende sichtbaren.';
$string['block:heading'] = 'Überschrift';
$string['block:heading_desc'] = 'Überschrift mit einer Ebene, die zur Seitenstruktur passt.';
$string['block:hero'] = 'Kopfbereich';
$string['block:hero_desc'] = 'Kopfbereich mit Überschrift, Kurztext, Bild und Aktionen.';
$string['block:image'] = 'Bild';
$string['block:image_desc'] = 'Bild mit Alternativtext und optionaler Bildunterschrift.';
$string['block:text'] = 'Text';
$string['block:text_desc'] = 'Formatierter Text mit Absätzen, Listen, Links und Überschriften.';
$string['blockversionunsupported'] = 'Version {$a->version} des Blocktyps {$a->type} ist neuer als die installierte Version {$a->current}.';
$string['cachedef_rendered'] = 'Gerenderte Builder-Seiten';
$string['changes'] = 'Änderungen';
$string['check:r01_filename'] = 'Der Alternativtext „{$a->alt}“ ist der Dateiname. Beschreiben Sie, was das Bild zeigt.';
$string['check:r01_generic'] = 'Der Alternativtext „{$a->alt}“ sagt nichts über das Bild aus.';
$string['check:r01_missing'] = 'Das Bild hat keinen Alternativtext und ist nicht als dekorativ markiert.';
$string['check:r02_block'] = '„{$a->label}“: Der Kontrast beträgt {$a->ratio}:1 im Modus {$a->mode}, nötig sind mindestens {$a->min}:1. Wählen Sie eine andere Variante oder einen anderen Hintergrund.';
$string['check:r02_section'] = 'Abschnitt {$a->section}: Der Text erreicht auf diesem Hintergrund im Modus {$a->mode} nur {$a->ratio}:1, nötig sind mindestens {$a->min}:1. Vorschlag: {$a->suggestion}.';
$string['check:r03_empty'] = 'Eine Überschrift hat keinen Text. Geben Sie einen Text ein oder entfernen Sie die Überschrift.';
$string['check:r03_h1layout'] = 'Das Layout stellt die Überschrift der ersten Ebene bereits. Verwenden Sie Ebene {$a->suggestion} für „{$a->text}“.';
$string['check:r03_h1multiple'] = 'Die Seite hat mehr als eine Überschrift der ersten Ebene. Verwenden Sie Ebene {$a->suggestion} für „{$a->text}“.';
$string['check:r03_layoutstart'] = 'Das Layout dieser Seite stellt die Überschrift der ersten Ebene bereits. Setzen Sie die erste Überschriftenebene der Seite auf {$a->suggestion}.';
$string['check:r03_skipped'] = 'Die Überschrift „{$a->text}“ überspringt eine Ebene (Ebene {$a->level}). Vorgeschlagene Ebene: {$a->suggestion}.';
$string['check:r04_ambiguous'] = 'Der Linktext „{$a->text}“ führt zu verschiedenen Zielen.';
$string['check:r04_empty'] = 'Der Link hat keinen Text.';
$string['check:r04_generic'] = 'Der Linktext „{$a->text}“ sagt nicht, wohin der Link führt.';
$string['check:r04_newwindow'] = 'Der Link „{$a->text}“ öffnet ein neues Fenster, ohne es anzukündigen.';
$string['check:r05_captions'] = 'Das Video hat keine Untertitel und ist nicht als „ohne Sprache“ gekennzeichnet.';
$string['check:r05_transcript'] = 'Die Audiodatei hat kein Transkript.';
$string['check:r06_contrast'] = 'Text auf der Abdunklung erreicht im Modus {$a->mode} nur {$a->ratio}:1.';
$string['check:r06_nooverlay'] = 'Text auf dem Bild braucht eine Abdunklung oder eine Fläche.';
$string['check:r07_pause'] = 'Bewegung länger als {$a->seconds} Sekunden braucht eine Pausensteuerung.';
$string['check:r07_reducedmotion'] = 'Die Bewegung startet automatisch, auch wenn reduzierte Bewegung gewünscht ist.';
$string['check:r08_mismatch'] = 'Die Seitensprache {$a->lang} weicht von der Sprache der Seitenzuordnung {$a->pagelang} ab.';
$string['check:r08_missing'] = 'Die Seitensprache ist nicht gesetzt.';
$string['check:r08_notinstalled'] = 'Die Seitensprache {$a->lang} ist nicht installiert.';
$string['check:r08_redundant'] = 'Die Blocksprache {$a->lang} ist die Seitensprache. Kennzeichnen Sie nur Teile in anderen Sprachen.';
$string['check:r09_duplicate'] = 'Abschnitt {$a->section}: Der Landmarken-Name „{$a->label}“ ist mehrfach vergeben.';
$string['check:r09_noname'] = 'Abschnitt {$a->section} ist eine Landmarke ohne Namen.';
$string['check:r10_missing'] = 'Die Login-Seite braucht den Block mit Anmeldeformular und Single Sign-on.';
$string['check:r10_multiple'] = 'Der Login-Block darf nur einmal vorkommen.';
$string['check:r10_wrongpage'] = 'Der Login-Block ist nur auf der Login-Seite erlaubt.';
$string['check:r11_blocks'] = 'Die Seite hat mehr als {$a->max} Blöcke.';
$string['check:r11_heavy'] = 'Mehr als {$a->max} Daten- oder Skriptblöcke verlangsamen die Seite.';
$string['check:r11_image'] = 'Das Bild {$a->file} hat {$a->size}, das Budget beträgt {$a->max}.';
$string['check:r11_missingfile'] = 'Die Datei {$a->file} fehlt in den Medien der Seite.';
$string['check:unavailable'] = 'Der Blocktyp {$a->type} ist nicht verfügbar. Der Block wird nicht angezeigt; entfernen Sie ihn oder installieren Sie sein Plugin.';
$string['checkandpublish'] = 'Prüfen und veröffentlichen';
$string['checkdone'] = 'Die Prüfung wurde ausgeführt.';
$string['checkresult'] = 'Barrierefreiheitsprüfung';
$string['checksummary'] = 'Fehler: {$a->errors}, Warnungen: {$a->warnings}.';
$string['conflict'] = 'Die Seite wurde inzwischen geändert. Laden Sie die neueste Revision und übernehmen Sie Ihre Änderungen erneut.';
$string['coursehidden'] = 'Für Teilnehmende verborgen';
$string['createfrontpage'] = 'Startseite aus Vorlage anlegen (leere Startseite)';
$string['diff:added'] = '{$a} hinzugefügt';
$string['diff:changed'] = '{$a} geändert';
$string['diff:none'] = 'Keine Blockänderungen';
$string['diff:removed'] = '{$a} entfernt';
$string['document'] = 'Seitendokument (JSON)';
$string['document_help'] = 'Die Seite als JSON-Dokument nach dem Schema ltq-page 1.0.0 (schema/ltq-page-1.0.0.schema.json im Plugin). Gestaltungswerte sind Token-Namen, Rich-Text wird beim Speichern bereinigt. Diese Ansicht ist ein Übergang bis zum visuellen Editor.';
$string['document_intro'] = 'Speichern legt eine neue Entwurfsrevision an. Die veröffentlichte Seite ändert sich erst beim Veröffentlichen.';
$string['documentinvalid'] = 'Das Dokument entspricht nicht dem Schema (Fehler: {$a->count}). Erster Fehler bei {$a->path}: {$a->message}';
$string['documentinvalidheading'] = 'Das Dokument wurde nicht gespeichert. Fehler: {$a}.';
$string['documentinvalidshort'] = 'Das Dokument entspricht nicht dem Schema (Fehler: {$a}, siehe Liste oben).';
$string['documenttoolarge'] = 'Das Dokument ist größer als {$a} Byte.';
$string['draftsaved'] = 'Entwurf als Revision {$a} gespeichert.';
$string['editdocument'] = 'Dokument bearbeiten';
$string['editdocumentof'] = 'Dokument bearbeiten: {$a}';
$string['enabled'] = 'Seitenbaukasten einschalten';
$string['enabled_desc'] = 'Schaltet den Seitenbaukasten für diese Website ein. Ohne Steuerkonsole ist diese Einstellung das Feature-Flag local_ltqbuilder.';
$string['enabledinconsole'] = 'Der Seitenbaukasten wird in der Steuerkonsole geschaltet (Funktion local_ltqbuilder).';
$string['errors'] = 'Fehler';
$string['eventpagecreated'] = 'Builder-Seite angelegt';
$string['eventpagepublished'] = 'Builder-Seite veröffentlicht';
$string['eventrevisioncreated'] = 'Builder-Seite geändert';
$string['eventrevisionrestored'] = 'Builder-Revision wiederhergestellt';
$string['feature'] = 'Seitenbaukasten';
$string['feature_desc'] = 'Startseite und Seiten aus Blöcken mit Revisionen und Barrierefreiheitsprüfung. Ausschalten behält alle Seiten.';
$string['featuredisabled'] = 'Der Seitenbaukasten ist ausgeschaltet.';
$string['featuredisabled_page'] = 'Der Seitenbaukasten ist ausgeschaltet. Seiten und Revisionen bleiben erhalten. Er kann in der Steuerkonsole oder in den Plugin-Einstellungen eingeschaltet werden.';
$string['invalidjson'] = 'Das Dokument ist kein gültiges JSON: {$a}';
$string['invalidpage'] = 'Die Seite existiert nicht.';
$string['invalidrevision'] = 'Die Revision existiert nicht.';
$string['kind'] = 'Art';
$string['kind:coursehome'] = 'Kurs-Startseite';
$string['kind:dashboard'] = 'Dashboard';
$string['kind:frontpage'] = 'Startseite';
$string['kind:landing'] = 'Landingpage';
$string['kind:login'] = 'Login-Seite';
$string['location:block'] = 'Abschnitt {$a->section}, Block {$a->position} ({$a->type})';
$string['location:page'] = 'Seite';
$string['locked'] = '{$a->name} bearbeitet diese Seite seit {$a->time}. Sie können sie nur lesend öffnen.';
$string['locktimeout'] = 'Gerade läuft eine andere Änderung dieser Seite. Versuchen Sie es gleich noch einmal.';
$string['ltqbuilder:edit'] = 'Entwürfe von Builder-Seiten speichern';
$string['ltqbuilder:managepages'] = 'Builder-Seiten verwalten';
$string['ltqbuilder:managetemplates'] = 'Blockvorlagen und Starter-Sites verwalten';
$string['ltqbuilder:publish'] = 'Builder-Seiten veröffentlichen und wiederherstellen';
$string['media'] = 'Medien der Seite';
$string['media_help'] = 'Bilder der Seite. Das Dokument verweist über den Dateinamen auf sie, zum Beispiel im Bildblock: "file": "campus.webp". Budgets: Kopfbild 150 KB, andere Bilder 100 KB.';
$string['mode:dark'] = 'dunkel';
$string['mode:light'] = 'hell';
$string['nocourses'] = 'Es sind keine Kurse verfügbar.';
$string['nopages'] = 'Es gibt noch keine Builder-Seiten.';
$string['opensinnewwindow'] = '(öffnet in neuem Fenster)';
$string['page'] = 'Seite';
$string['pagecreated'] = 'Die Startseite wurde als Entwurf angelegt.';
$string['pageexists'] = 'Für diese Sprache gibt es bereits eine Seite dieser Art.';
$string['pagepublished'] = 'Die Seite wurde veröffentlicht.';
$string['pages'] = 'Seitenbaukasten';
$string['pages_intro'] = 'Seiten aus Blöcken. Jede Änderung ist eine neue Revision; veröffentlicht wird nur, wenn die Barrierefreiheitsprüfung keine Fehler meldet.';
$string['pagetitle'] = 'Seitenbaukasten: {$a}';
$string['passedrules'] = 'Bestandene Regeln: {$a}';
$string['person'] = 'Person';
$string['pluginname'] = 'Seitenbaukasten';
$string['preview'] = 'Vorschau der neuesten Revision';
$string['previewexpired'] = 'Die Vorschauadresse ist abgelaufen. Öffnen Sie die Vorschau erneut.';
$string['previewtitle'] = 'Vorschau der Seite {$a}';
$string['privacy:metadata:core_files'] = 'Bilder von Builder-Seiten liegen im Arbeitsbereich media mit der Person, die sie hochgeladen hat, und als unveränderliche Kopien ohne Personenbezug im Dateibereich revisionmedia.';
$string['privacy:metadata:lock'] = 'Bearbeitungssperren von Builder-Seiten.';
$string['privacy:metadata:lock:pageid'] = 'Gesperrte Seite';
$string['privacy:metadata:lock:timeacquired'] = 'Zeitpunkt der Sperre';
$string['privacy:metadata:lock:timeexpires'] = 'Ablauf der Sperre';
$string['privacy:metadata:lock:userid'] = 'Person, die die Sperre hält';
$string['privacy:metadata:lock:usermodified'] = 'Person, die die Sperre zuletzt geändert hat';
$string['privacy:metadata:page'] = 'Builder-Seiten. Der Inhalt gehört der Organisation.';
$string['privacy:metadata:page:contextid'] = 'Kontext der Seite';
$string['privacy:metadata:page:kind'] = 'Art der Seite';
$string['privacy:metadata:page:timemodified'] = 'Zeitpunkt der letzten Änderung';
$string['privacy:metadata:page:usermodified'] = 'Person, die die Seite zuletzt geändert hat';
$string['privacy:metadata:revision'] = 'Revisionen von Builder-Seiten.';
$string['privacy:metadata:revision:pageid'] = 'Seite der Revision';
$string['privacy:metadata:revision:status'] = 'Status der Revision';
$string['privacy:metadata:revision:timecreated'] = 'Zeitpunkt der Revision';
$string['privacy:metadata:revision:userid'] = 'Urheberin oder Urheber der Revision';
$string['privacy:metadata:revision:usermodified'] = 'Person, die den Status der Revision zuletzt geändert hat';
$string['privacy:metadata:starter'] = 'Installierte Starter-Sites.';
$string['privacy:metadata:starter:installedat'] = 'Zeitpunkt der Installation';
$string['privacy:metadata:starter:starterkey'] = 'Schlüssel der Starter-Site';
$string['privacy:metadata:starter:usermodified'] = 'Person, die die Starter-Site installiert hat';
$string['privacy:path'] = 'Seitenbaukasten';
$string['publish'] = 'Veröffentlichen';
$string['publishblocked'] = 'Veröffentlichen ist gesperrt, solange Fehler offen sind (Fehler: {$a}).';
$string['publishblockedfirst'] = 'Veröffentlichen ist gesperrt, solange Fehler offen sind (Fehler: {$a->count}). Erster Fehler: {$a->rule} {$a->message} ({$a->location})';
$string['publishconflict'] = 'Nach Ihrer Prüfung wurde eine andere Revision gespeichert. Prüfen Sie die neueste Revision und veröffentlichen Sie erneut.';
$string['publishedrevision'] = 'Revision {$a->id} ist veröffentlicht seit {$a->time}.';
$string['removedperson'] = 'Person entfernt (Datenschutzanfrage)';
$string['restore'] = 'Wiederherstellen';
$string['restoredfrom'] = 'Wiederhergestellt aus Revision {$a}';
$string['revision'] = 'Revision';
$string['revisionrestored'] = 'Revision {$a->from} wurde als neue Revision {$a->id} wiederhergestellt.';
$string['revisions'] = 'Revisionen';
$string['revisionsof'] = 'Revisionen: {$a}';
$string['runchecks'] = 'Prüfen';
$string['savedraft'] = 'Entwurf speichern';
$string['schemaversionunsupported'] = 'Die Schemaversion {$a} wird nicht unterstützt.';
$string['severity:error'] = 'Fehler';
$string['severity:warning'] = 'Warnung';
$string['status'] = 'Status';
$string['status:archived'] = 'Archiviert';
$string['status:draft'] = 'Entwurf';
$string['status:published'] = 'Veröffentlicht';
$string['status:publishedchanged'] = 'Veröffentlicht, Entwurf mit Änderungen';
$string['status:scheduled'] = 'Geplant';
$string['system'] = 'System';
$string['systemrevision'] = 'Systemrevision nach einer Migration';
$string['taskcleanup'] = 'Alte Builder-Revisionen und abgelaufene Sperren entfernen';
$string['taskmigrate'] = 'Migrierte Builder-Dokumente als Systemrevisionen schreiben';
$string['warnings'] = 'Warnungen';
