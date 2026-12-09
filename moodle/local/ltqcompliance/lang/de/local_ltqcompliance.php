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
 * Language strings of local_ltqcompliance (German).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addrule'] = 'Regel anlegen';
$string['allowunlockedfields'] = 'Felder zulassen, die Personen ändern können';
$string['allowunlockedfields_desc'] = 'Ab Werk aus. Regeln dürfen dann nur Felder verwenden, die Personen nicht selbst ändern können: Felder des Kontos, die jede Authentifizierungsart sperrt (Authentifizierung verwalten, Einstellung „Wert sperren“ des Feldes), und benutzerdefinierte Profilfelder mit „Ist dieses Feld gesperrt?“. Sonst könnte eine Person durch eine Änderung des eigenen Profils die Zielgruppe einer Pflichtschulung verlassen oder die Frist verschieben. Schalten Sie das nur ein, wenn alle solchen Felder aus einer Synchronisation stammen, die sie überschreibt.';
$string['asof'] = 'Stichtag';
$string['assignments'] = 'Zuweisungen der Pflichtschulungen';
$string['assignmentscaption'] = 'Zuweisungen (insgesamt {$a})';
$string['belowmin'] = '< {$a}';
$string['cachedef_navigation'] = 'Einträge der Hauptnavigation je Person';
$string['condition:add'] = 'Weitere Bedingung hinzufügen';
$string['condition:cohort'] = 'Bedingung {no}: Kohorte';
$string['condition:field'] = 'Bedingung {no}: Feld';
$string['condition:group'] = 'Bedingung {no}: Gruppe';
$string['condition:none'] = 'Nicht verwendet';
$string['condition:operator'] = 'Bedingung {no}: Vergleich';
$string['condition:role'] = 'Bedingung {no}: Rolle im System';
$string['condition:source'] = 'Bedingung {no}: Quelle';
$string['condition:value'] = 'Bedingung {no}: Wert';
$string['courselocked'] = 'Die Regel hat Zuweisungen, daher kann der Kurs nicht geändert werden. Für einen anderen Kurs deaktivieren Sie diese Regel und legen eine neue an.';
$string['createdat'] = 'Erstellt am';
$string['createdby'] = 'Erstellt von';
$string['currentdeadline'] = 'Aktuelle Frist: {$a}';
$string['cycle'] = 'Wiederholung und Rezertifizierung';
$string['cyclecolumn'] = 'Zyklus';
$string['deadline'] = 'Frist';
$string['deadlinechanged'] = 'Die Frist wurde geändert und die Änderung protokolliert.';
$string['deleterule'] = '{$a} löschen';
$string['deleteruleconfirm'] = 'Die Regel „{$a}“ löschen? Die Regel hat keine Zuweisungen.';
$string['disabled'] = 'Deaktiviert';
$string['due'] = 'Fällig am';
$string['duedate'] = 'Festes Fälligkeitsdatum';
$string['duedateshort'] = 'fällig {$a}';
$string['duemode'] = 'Frist berechnet sich';
$string['duemode:afterassign'] = 'Tage nach der Zuweisung';
$string['duemode:afterhire'] = 'Tage nach dem Eintrittsdatum';
$string['duemode:fixed'] = 'Festes Datum';
$string['dueoffsetdays'] = 'Tage bis zur Frist';
$string['editrule'] = '{$a} bearbeiten';
$string['editrulepage'] = 'Regel bearbeiten';
$string['effectivesource'] = 'Wirksame Quelle der Führungskräfte';
$string['effectivesource:none'] = 'Keine: Niemand hat ein Team, Eskalationen der Stufe 1 gehen an die Ersatzrolle.';
$string['effectivesource:profile'] = 'Das benutzerdefinierte Profilfeld dieses Abschnitts.';
$string['effectivesource:role'] = 'Die Rolle im Nutzerkontext aus diesem Abschnitt.';
$string['effectivesource:teamview'] = 'Die Rolle der Führungskräfte der Team-Sicht (local_ltqteamview mit dem Schlüssel relations). Die Einstellungen dieses Abschnitts werden nicht verwendet. Die Freigaben der Team-Compliance und der Eskalation müssen diese Quelle abdecken.';
$string['enabled'] = 'Aktiv';
$string['error:cohort'] = 'Wählen Sie eine Kohorte.';
$string['error:condition'] = 'Bedingung {$a}:';
$string['error:condvalue'] = 'Geben Sie einen Wert ein.';
$string['error:course'] = 'Wählen Sie einen Kurs.';
$string['error:courseinuse'] = 'Die Regel hat Zuweisungen, die ihren Kurs behalten. Deaktivieren Sie die Regel und legen Sie für den anderen Kurs eine neue Regel an.';
$string['error:days'] = 'Geben Sie eine Anzahl Tage von 0 bis {$a} ein.';
$string['error:field'] = 'Wählen Sie ein Feld.';
$string['error:idnumberused'] = 'Diese ID-Nummer wird bereits von einer anderen Regel verwendet.';
$string['error:months'] = 'Geben Sie eine Anzahl Monate von 0 bis 120 ein.';
$string['error:noconditions'] = 'Fügen Sie mindestens eine Bedingung hinzu.';
$string['error:notinteam'] = 'Diese Person gehört nicht zu Ihrem Team. Es wurden keine Daten angezeigt und keine Erinnerung versendet.';
$string['error:notopen'] = 'Die Zuweisung ist nicht offen.';
$string['error:operator'] = 'Kohorten und Rollen lassen sich nur mit „ist“ oder „ist nicht“ vergleichen.';
$string['error:pastdeadline'] = 'Wählen Sie heute oder einen späteren Tag.';
$string['error:reminderdays'] = 'Geben Sie ganze Tageszahlen durch Kommas getrennt ein, zum Beispiel 14,7,1.';
$string['error:role'] = 'Wählen Sie eine Rolle.';
$string['error:ruleinuse'] = 'Die Regel hat Zuweisungen, die als Nachweis dienen. Deaktivieren Sie die Regel, statt sie zu löschen.';
$string['error:scopenostate'] = 'Die Freigabe der Team-Sicht umfasst den Status der Schulungen (completionstate) nicht. Erinnerungen sind nicht möglich.';
$string['error:unlockedfield'] = 'Personen können dieses Feld selbst ändern. Sperren Sie das Feld (Authentifizierungsarten oder benutzerdefiniertes Profilfeld) oder lassen Sie solche Felder in den Einstellungen des Plugins zu.';
$string['error:value'] = 'Wählen Sie einen gültigen Wert.';
$string['escalation1days'] = 'Eskalationsstufe 1: Tage nach der Frist an die Führungskraft (0 für keine)';
$string['escalation2days'] = 'Eskalationsstufe 2: Tage nach der Frist an die eingestellte Rolle (0 für keine)';
$string['escalationfallbackroleid'] = 'Ersatzrolle für Eskalationen';
$string['escalationfallbackroleid_desc'] = 'Personen mit dieser Rolle im Systemkontext erhalten Eskalationen der Stufe 1, wenn keine Führungskraft bekannt ist. Diese Fälle erscheinen in der Übersicht mit dem Filter „Eskalation ohne Empfänger“.';
$string['escalationnote'] = 'Eskalationen werden nur versendet, wenn die Funktion „Eskalation an Führungskräfte“ in der Steuerkonsole mit dokumentierter Freigabe eingeschaltet ist.';
$string['escalationroleid'] = 'Rolle für Eskalationsstufe 2';
$string['escalationroleid_desc'] = 'Personen mit dieser Rolle im Systemkontext, zum Beispiel das Bildungsmanagement, erhalten Eskalationen der Stufe 2.';
$string['event:assignment_completed'] = 'Pflichtschulung abgeschlossen';
$string['event:assignment_created'] = 'Pflichtschulung zugewiesen';
$string['event:assignment_expired'] = 'Gültigkeit einer Pflichtschulung abgelaufen';
$string['event:assignment_overdue'] = 'Pflichtschulung überfällig';
$string['event:assignment_withdrawn'] = 'Zuweisung einer Pflichtschulung entfallen';
$string['event:escalation_sent'] = 'Überfällige Pflichtschulung eskaliert';
$string['event:reminder_sent'] = 'Erinnerung an eine Pflichtschulung versendet';
$string['event:rule_created'] = 'Regel einer Pflichtschulung angelegt';
$string['event:rule_deleted'] = 'Regel einer Pflichtschulung gelöscht';
$string['event:rule_updated'] = 'Regel einer Pflichtschulung geändert';
$string['event:team_access_denied'] = 'Zugriff auf Teamdaten verweigert';
$string['event:team_reminder_sent'] = 'Erinnerung aus der Team-Sicht versendet';
$string['evidence'] = 'Frühere Nachweise';
$string['evidenceline'] = 'Zyklus {$a->cycle}: abgeschlossen am {$a->completed}, gültig bis {$a->validuntil}';
$string['evidencelinenoexpiry'] = 'Zyklus {$a->cycle}: abgeschlossen am {$a->completed}';
$string['exportcsv'] = 'Als CSV exportieren';
$string['extend'] = 'Frist von {$a} ändern';
$string['extendtitle'] = 'Frist ändern: {$a->name}, {$a->training}';
$string['feature_compliance'] = 'Pflichtschulungen';
$string['feature_compliance_desc'] = 'Regelbasierte Zuweisung von Pflichtschulungen mit Fristen, Wiederholungszyklen, Erinnerungen, eigener Ansicht und Compliance-Matrix.';
$string['feature_escalation'] = 'Eskalation an Führungskräfte';
$string['feature_escalation_desc'] = 'Benachrichtigt Führungskräfte und Bildungsmanagement über überfällige Pflichtschulungen namentlich genannter Personen. Erfordert eine dokumentierte Freigabe, zum Beispiel durch den Betriebsrat.';
$string['feature_team'] = 'Team-Compliance-Status';
$string['feature_team_desc'] = 'Zeigt Führungskräften den Stand der Pflichtschulungen ihres Teams und erlaubt Erinnerungen. Erfordert eine dokumentierte Freigabe, zum Beispiel durch den Betriebsrat.';
$string['featuredisabled'] = 'Pflichtschulungen sind auf dieser Website ausgeschaltet.';
$string['featureoffnotice'] = 'Pflichtschulungen sind in der Steuerkonsole ausgeschaltet.';
$string['filterrule'] = 'Regel';
$string['filterstatus'] = 'Status';
$string['hirefield'] = 'Profilfeld mit dem Eintrittsdatum';
$string['lockedfieldsnote'] = 'Verwendbar sind nur Felder, die Personen nicht selbst ändern können. Sperren Sie die Felder in den Authentifizierungsarten oder in den benutzerdefinierten Profilfeldern.';
$string['ltqcompliance:manageassignments'] = 'Zuweisungen von Pflichtschulungen verwalten';
$string['ltqcompliance:managerules'] = 'Regeln für Pflichtschulungen verwalten';
$string['ltqcompliance:viewall'] = 'Zuweisungen und Compliance-Matrix aller Personen ansehen';
$string['ltqcompliance:viewown'] = 'Eigene Pflichtschulungen ansehen';
$string['ltqcompliance:viewteam'] = 'Team-Compliance-Status ansehen';
$string['managerfield'] = 'Profilfeld mit der Führungskraft';
$string['managerfield_desc'] = 'Benutzerdefiniertes Profilfeld der Mitarbeitenden, das die Führungskraft enthält. Angeboten werden nur gesperrte Profilfelder („Ist dieses Feld gesperrt?“), weil Mitarbeitende sonst eine andere Person als Führungskraft eintragen und Eskalationen an ihr vorbeileiten könnten. Ist das Feld nicht gesperrt, hat niemand ein Team.';
$string['managerheading'] = 'Führungskräfte und Eskalation';
$string['managerheading_desc'] = 'Eskalation und Team-Sicht werden in der Steuerkonsole getrennt eingeschaltet und benötigen eine dokumentierte Freigabe.';
$string['managermatch'] = 'Das Profilfeld enthält';
$string['managermatch_desc'] = 'Feld im Konto der Führungskraft, auf das sich das Profilfeld bezieht. Der Anmeldename wird nur ohne Selbstregistrierung verwendet (registerauth leer). Die ID-Nummer wird nur verwendet, wenn jede Authentifizierungsart sie sperrt, die E-Mail-Adresse nur, wenn Konten keine E-Mail-Adresse teilen dürfen (allowaccountssameemail aus); sonst könnte eine Person durch eine Änderung des eigenen Kontos das Team einer Führungskraft übernehmen, und niemand hat ein Team. Ein Wert muss zu genau einem aktiven Konto gehören.';
$string['managerroleid'] = 'Rolle der Führungskraft im Nutzerkontext';
$string['managerroleid_desc'] = 'Rolle, die Führungskräfte im Nutzerkontext ihrer Mitarbeitenden haben.';
$string['managersource'] = 'Quelle der Führungskraft';
$string['managersource:none'] = 'Keine';
$string['managersource:profile'] = 'Profilfeld der Mitarbeitenden';
$string['managersource:role'] = 'Rolle im Nutzerkontext';
$string['managersource_desc'] = 'Wo das Plugin die Führungskraft einer Person findet. Die Zuordnung bleibt im Kern und wird nicht kopiert. Ist local_ltqteamview installiert, sein Schlüssel „Führungskräfte aus Profilfeld und Import“ (local_ltqteamview:relations) eingeschaltet und seine Quelle sicher, nutzt das Plugin stattdessen die Rollenzuweisungen von local_ltqteamview und ignoriert diese Einstellungen.';
$string['matchmode'] = 'Bedingungsgruppen';
$string['matchmode:all'] = 'Alle Gruppen müssen zutreffen';
$string['matchmode:any'] = 'Eine Gruppe genügt';
$string['matchmode_help'] = 'Bedingungen mit derselben Gruppennummer müssen alle zutreffen. Wählen Sie, ob alle Gruppen oder mindestens eine Gruppe zutreffen müssen.';
$string['matrix'] = 'Compliance-Matrix';
$string['matrixcaption'] = 'Gültige Nachweise und überfällige Personen am {$a}';
$string['matrixhint'] = 'Gruppen mit weniger als {$a} Personen werden nicht ausgewiesen, damit keine Rückschlüsse auf Einzelpersonen möglich sind.';
$string['message:escalation:body'] = "Eskalationsstufe {\$a->level}: {\$a->count} Pflichtschulung(en) sind überfällig.

Aus Gründen des Datenschutzes nennt diese Nachricht keine Personen. Melden Sie sich an, um die Einzelheiten zu sehen: {\$a->url}";
$string['message:escalation:subject'] = 'Überfällige Pflichtschulungen ({$a->count})';
$string['message:reminder:body'] = "Bitte schließen Sie die Pflichtschulung „{\$a->course}“ bis zum {\$a->due} ab.

Kurs: {\$a->url}
Ihre Pflichtschulungen: {\$a->myurl}";
$string['message:reminder:subject'] = 'Erinnerung: Pflichtschulung „{$a->course}“ fällig am {$a->due}';
$string['message:team:body'] = "Ihre Führungskraft erinnert Sie an die Pflichtschulung „{\$a->course}“, fällig am {\$a->due}.

Kurs: {\$a->url}
Ihre Pflichtschulungen: {\$a->myurl}";
$string['message:team:subject'] = 'Erinnerung Ihrer Führungskraft: „{$a->course}“';
$string['messageprovider:escalation'] = 'Überfällige Pflichtschulungen im Team (Eskalation)';
$string['messageprovider:reminder'] = 'Erinnerungen an Pflichtschulungen';
$string['mingroupsize'] = 'Mindestgruppengröße';
$string['mingroupsize_desc'] = 'Aggregierte Werte von Gruppen mit weniger Personen werden unterdrückt (Compliance-Matrix, Quote des Teams).';
$string['mytrainings'] = 'Meine Pflichtschulungen';
$string['newdeadline'] = 'Neue Frist';
$string['noassignments'] = 'Für diesen Filter gibt es keine Zuweisungen.';
$string['nomatrix'] = 'Zu diesem Stichtag gibt es keine Zuweisungen.';
$string['nomytrainings'] = 'Sie haben keine Pflichtschulungen.';
$string['norecipient'] = 'Nur Eskalationen ohne Empfänger';
$string['norules'] = 'Es gibt noch keine Regeln.';
$string['notassigned'] = 'Nicht zugewiesen';
$string['noteam'] = 'Ihnen ist kein Team zugeordnet. Die Team-Sicht zeigt keine personenbezogenen Daten.';
$string['noteamtrainings'] = 'Ihr Team hat keine Pflichtschulungen.';
$string['notifications'] = 'Erinnerungen und Eskalation';
$string['nounit'] = '(ohne Angabe)';
$string['operator:contains'] = 'enthält';
$string['operator:eq'] = 'ist';
$string['operator:in'] = 'ist eines von (durch Kommas getrennt)';
$string['operator:neq'] = 'ist nicht';
$string['orgunit'] = 'Organisationseinheit';
$string['orgunitfield'] = 'Feld der Organisationseinheit';
$string['orgunitfield_desc'] = 'Feld, nach dem die Compliance-Matrix Personen gruppiert, zum Beispiel die Abteilung.';
$string['overduecolumn'] = 'überfällig';
$string['overduecount'] = '{$a} überfällig';
$string['percentvalid'] = '{$a} % gültig';
$string['percentvalidcolumn'] = '% gültig';
$string['person'] = 'Person';
$string['pluginname'] = 'Pflichtschulungen';
$string['preview'] = 'Vorschau';
$string['previewcount'] = 'Vorschau: Die Regel trifft derzeit auf {$a} Person(en) zu.';
$string['previewinvalid'] = 'Vorschau nicht möglich: Vervollständigen Sie zuerst die Bedingungen.';
$string['priority'] = 'Reihenfolge';
$string['privacy:metadata:asg'] = 'Zuweisungen von Pflichtschulungen als Nachweis.';
$string['privacy:metadata:asg:completionsource'] = 'Quelle des Abschlusses.';
$string['privacy:metadata:asg:courseid'] = 'Kurs der Pflichtschulung.';
$string['privacy:metadata:asg:cycle'] = 'Nummer des Zyklus.';
$string['privacy:metadata:asg:evidencecomponent'] = 'Komponente des Nachweises, zum Beispiel ein Zertifikat.';
$string['privacy:metadata:asg:evidenceitemid'] = 'Kennung des Nachweises.';
$string['privacy:metadata:asg:status'] = 'Status der Zuweisung.';
$string['privacy:metadata:asg:timeassigned'] = 'Zeitpunkt der Zuweisung.';
$string['privacy:metadata:asg:timecompleted'] = 'Zeitpunkt des Abschlusses.';
$string['privacy:metadata:asg:timedue'] = 'Frist.';
$string['privacy:metadata:asg:timeexpires'] = 'Ende der Gültigkeit.';
$string['privacy:metadata:asg:timewithdrawn'] = 'Zeitpunkt, an dem die Zuweisung entfiel.';
$string['privacy:metadata:asg:userid'] = 'Person mit der Pflichtschulung.';
$string['privacy:metadata:core_enrol'] = 'Personen mit offener Pflichtschulung werden mit der manuellen Einschreibung des Kerns in den Kurs eingeschrieben.';
$string['privacy:metadata:core_message'] = 'Erinnerungen und Eskalationen werden über die Messaging-API versendet.';
$string['privacy:metadata:hist'] = 'Verlauf der Status einer Zuweisung für Auswertungen zum Stichtag.';
$string['privacy:metadata:hist:cause'] = 'Ursache der Änderung.';
$string['privacy:metadata:hist:note'] = 'Begründung einer manuellen Änderung.';
$string['privacy:metadata:hist:status'] = 'Status.';
$string['privacy:metadata:hist:timedue'] = 'Frist zu diesem Zeitpunkt.';
$string['privacy:metadata:hist:timeexpires'] = 'Ende der Gültigkeit zu diesem Zeitpunkt.';
$string['privacy:metadata:hist:userid'] = 'Person der Zuweisung.';
$string['privacy:metadata:hist:usermodified'] = 'Person, die eine manuelle Änderung vorgenommen hat.';
$string['privacy:metadata:hist:validfrom'] = 'Beginn des Status.';
$string['privacy:metadata:hist:validto'] = 'Ende des Status.';
$string['privacy:metadata:notice'] = 'Versendete Erinnerungen und Eskalationen.';
$string['privacy:metadata:notice:kind'] = 'Art der Benachrichtigung.';
$string['privacy:metadata:notice:offsetdays'] = 'Eingestellter Zeitpunkt in Tagen.';
$string['privacy:metadata:notice:recipientid'] = 'Empfänger der Benachrichtigung.';
$string['privacy:metadata:notice:timesent'] = 'Zeitpunkt des Versands.';
$string['privacy:metadata:rule'] = 'Regeln für Pflichtschulungen.';
$string['privacy:metadata:rule:timemodified'] = 'Zeitpunkt der letzten Änderung.';
$string['privacy:metadata:rule:usermodified'] = 'Person, die die Regel zuletzt geändert hat.';
$string['privacy:recipient:escalationrole'] = 'Rolle für Eskalationsstufe 2';
$string['privacy:recipient:fallbackrole'] = 'Ersatzrolle für Eskalationen';
$string['privacy:recipient:manager'] = 'Führungskraft';
$string['privacy:recipient:none'] = 'Kein Empfänger';
$string['reason'] = 'Begründung';
$string['recurbase'] = 'Gültigkeit zählt ab';
$string['recurbase:completion'] = 'Abschluss';
$string['recurbase:duedate'] = 'Fälligkeit';
$string['recurmonths'] = 'Gültigkeit in Monaten (0 für keine Wiederholung)';
$string['recurmonths_help'] = 'Nach Ablauf der Gültigkeit ist die Schulung erneut fällig und eine neue Frist wird berechnet. Frühere Abschlüsse und Zertifikate bleiben als Nachweis erhalten.';
$string['recurwindowdays'] = 'Wiederholung möglich Tage vor Ablauf';
$string['recurwindowdays_help'] = 'Der nächste Zyklus beginnt so viele Tage vor dem Ende der Gültigkeit. Eine vorher abgeschlossene Wiederholung verlängert die Gültigkeit ab dem regulären Ende, nicht ab dem Abschluss.';
$string['remindall'] = 'Überfällige und bald fällige Personen erinnern';
$string['reminderdays'] = 'Erinnerungen Tage vor der Frist';
$string['reminderdays_help'] = 'Tage durch Kommas getrennt, zum Beispiel 14,7,1. Lernende erhalten zu jedem Zeitpunkt eine Benachrichtigung; abgeschlossene Schulungen erzeugen keine Erinnerung.';
$string['remindersent'] = '{$a} Erinnerung(en) versendet.';
$string['remindperson'] = '{$a} erinnern';
$string['resetonrecert'] = 'Kursfortschritt bei Wiederholung zurücksetzen';
$string['resetonrecert_desc'] = 'Beginnt ein neuer Zyklus, wird der Abschluss der Person im Kurs zurückgesetzt, damit der Kurs erneut abgeschlossen werden kann. Zertifikate und der Verlauf des früheren Zyklus bleiben erhalten.';
$string['retention'] = 'Aufbewahrung beendeter Nachweise';
$string['retention_desc'] = 'Abgelaufene und entfallene Zuweisungen werden nach dieser Frist ab ihrem Ende mit Verlauf und Benachrichtigungen gelöscht. Abschlüsse ohne Gültigkeitsende enden, wenn die Regel für die Person nicht mehr gilt (zum Beispiel nach dem Verlassen der Zielgruppe oder der Sperrung des Kontos).';
$string['ruledeleted'] = 'Die Regel wurde gelöscht.';
$string['ruleenabled'] = 'Automatisch zuweisen';
$string['ruleenabled_help'] = 'Aktive Regeln weisen die Schulung bei der nächsten Neuberechnung allen passenden Personen zu und nehmen sie bei Personen zurück, die nicht mehr passen. Prüfen Sie vor der Aktivierung die Vorschau.';
$string['rulegeneral'] = 'Schulung';
$string['ruleidnumber'] = 'ID-Nummer';
$string['ruleidnumber_help'] = 'Kennung der Regel für Presets und Exporte. Wird erzeugt, wenn sie leer bleibt.';
$string['rulename'] = 'Name der Schulung';
$string['rules'] = 'Regeln für Pflichtschulungen';
$string['rulesaved'] = 'Die Regel „{$a}“ wurde gespeichert.';
$string['scopewarning'] = 'Die aktive Freigabe der Team-Compliance enthält im Umfang das Feld completionstate nicht. Führungskräfte sehen nur die Namen ihres Teams und können nicht erinnern. Die Freigabe mit den Feldern completionstate und duedate neu erfassen.';
$string['settings'] = 'Einstellungen';
$string['show'] = 'Anzeigen';
$string['source:cohort'] = 'Kohorte';
$string['source:profile'] = 'Profilfeld';
$string['source:role'] = 'Rolle im System';
$string['state'] = 'Zustand';
$string['status'] = 'Status';
$string['status:assigned'] = 'Offen';
$string['status:completed'] = 'Abgeschlossen';
$string['status:dueagain'] = 'Erneut fällig';
$string['status:expired'] = 'Abgelaufen';
$string['status:inprogress'] = 'In Bearbeitung';
$string['status:overdue'] = 'Überfällig';
$string['status:withdrawn'] = 'Entfallen';
$string['synctimelimit'] = 'Zeitlimit der Neuberechnung';
$string['synctimelimit_desc'] = 'Nach dieser Zeit beginnt die geplante Neuberechnung keine weitere Regel; der nächste Lauf setzt fort.';
$string['targetgroup'] = 'Zielgruppe';
$string['task:deadlines'] = 'Fristen, Zyklen, Erinnerungen und Eskalationen der Pflichtschulungen verarbeiten';
$string['task:deadlines:result'] = 'Überfällig: {$a->overdue}, abgeschlossen: {$a->completed}, Wiederholungen: {$a->renewed}, abgelaufen: {$a->expired}, Erinnerungen: {$a->reminders}, Eskalationen: {$a->escalations}';
$string['task:purge'] = 'Beendete Nachweise der Pflichtschulungen nach der Aufbewahrungsfrist löschen';
$string['task:purge:result'] = 'Gelöschte Zuweisungen: {$a}';
$string['task:sync'] = 'Zuweisungen der Pflichtschulungen neu berechnen';
$string['task:sync:result'] = 'Regeln: {$a->rules}, zugewiesen: {$a->created}, erneut zugewiesen: {$a->reactivated}, entfallen: {$a->withdrawn}, eingeschrieben: {$a->enrolled}, wegen eines parallelen Laufs übersprungen: {$a->skipped}';
$string['teamcaption'] = 'Pflichtschulungen Ihres Teams ({$a} Personen)';
$string['teamdisabled'] = 'Der Team-Compliance-Status ist nicht eingeschaltet.';
$string['teamintro'] = 'Die Ansicht zeigt nur Status und Frist der Pflichtschulungen, keine Bewertungen, Versuche oder Zugriffszeiten.';
$string['teamintronodue'] = 'Die Ansicht zeigt nur den Status der Pflichtschulungen, keine Fristen, Bewertungen, Versuche oder Zugriffszeiten.';
$string['teamintronostate'] = 'Die Ansicht zeigt nur die Namen der Mitglieder Ihres Teams, keinen Status, keine Fristen, Bewertungen, Versuche oder Zugriffszeiten.';
$string['teammembers'] = 'Mitglieder Ihres Teams ({$a} Personen)';
$string['teamnostate'] = 'Die Freigabe der Team-Sicht umfasst den Status der Schulungen nicht. Die Seite nennt nur die Mitglieder Ihres Teams.';
$string['teamquota'] = 'Quote des Teams: {$a} % abgeschlossen';
$string['teamquotasuppressed'] = 'Die Quote des Teams wird ab {$a} Personen angezeigt.';
$string['teamreminddays'] = 'Bald fällig innerhalb von Tagen';
$string['teamreminddays_desc'] = 'Die Erinnerung der Team-Sicht erreicht überfällige Personen und Personen, deren Frist innerhalb dieser Anzahl Tage endet.';
$string['teamview'] = 'Team-Compliance';
$string['teamviewplugin'] = 'Team-Sicht öffnen';
$string['training'] = 'Schulung';
$string['validuntil'] = 'Gültig bis';
$string['withdrawnprofile'] = 'Nach einer Änderung des Profils';
