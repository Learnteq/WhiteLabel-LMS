# Entscheidungsvorlage zur Vorabversion

Stand: 24.12.2026. Kurzfassungen aus dem [Register](../offene-punkte/README.md); maßgeblich ist der volle Eintrag dort.
Je Zeile in der letzten Spalte `akzeptiert` oder `umsetzen` eintragen, mit Kürzel und Datum.

## Abweichungen von Abnahmekriterien und Risikoakzeptanzen

| Kennung | Worum es geht | Entscheidung |
|---|---|---|
| OP-7.A02 | Eintrag „Selbsttest“ in der Aktivitätsauswahl (US-E06-005 AK1, Must, MVP): Einträge der Aktivitätsauswahl liefert nur ein Aktivitätsmodul (`<modname>_get_shortcuts`); `local_ltqassessment` 0.1.0 bietet den Selbsttest … | |
| OP-7.G02 | Bewertung in 1 Klick für Foren (US-E02-006 AK2, bis Runde 1 OP-7.N03): Der Bewerter des ganzen Forums ist im Kern ein Dialog, der sich nur über die Schaltfläche „Bewerten“ der Forumsseite öffnet, ohne eigene URL; … | |
| OP-7.E02 | Abweichung von US-E06-016 AK4 und Widerspruch zwischen 05 und 07: Das AK verlangt, dass der Privacy Provider außer den Versuchsdaten des Kerns keine weiteren personenbezogenen Daten ausweist. Umgesetzt ist das … | |
| OP-7.H05 | Abweichung von US-E05-006 AK3 „ein Hinweis bleibt sichtbar“: umgesetzt als Statuszeile während des Schreibens und bei jedem erneuten Öffnen des Editors plus einmalige Benachrichtigung des Kerns auf der Zielseite (nach … | |
| OP-7.L03 | US-E22-002 AK2 (keine neuen Konten bei 100 %) in `local_ltqplatform` 0.1.0 nicht erfüllt, die Instanz warnt nur: 04 Abschnitt 9.2 weist die drei Stellschrauben (Selbstregistrierung aus, automatische Kontoanlage aus, … | |
| OP-7.P04 | Format-Erweiterung um Rollen und Capabilities (US-E19-016 AK1: Nachrichten nur an Lehrende und Gruppenmitglieder; heute begrenzt `messagingallusers` auf Kursteilnehmende), Builder-Seiten und Design-Tokens (US-E14-007 … | |
| OP-7.S09 | Abweichung von US-E01-002 AK3 („ein Klick“) zugunsten des Schutzes vor Kontoübernahme: `auth_oauth2` verknüpft in 5.1 bis 5.3 bei ausgeschalteter Bestätigung die erste SSO-Anmeldung ohne Rückfrage mit einem bestehenden … | |
| OP-7.S11 | Abweichung von US-E01-002 AK2 („Notfallpfad nur für Admins“): „Nur Single Sign-on“ blendet das Anmeldeformular nur aus (`showloginform`); Notfallseite und `/login/index.php` nehmen weiter jedes Konto mit lokalem … | |
| OP-7.T11 | US-E03-007 AK1 verlangt den Satz „Verfügbar, sobald du X abgeschlossen hast“; die Voraussetzungen sind Kern-Strings von `core_availability` (deutsch je nach Sprachpaket „Nicht verfügbar, es sei denn: Die Aktivität X ist … | |
| OP-7.V14 | Abweichung von US-E02-009 AK2 (Titel nach dem Muster „Seite \| Kurs \| Website“): Moodle setzt „Kurs: Kursname \| Website“ auf der Kursseite und „Kurs: Aktivität \| Website“ auf Aktivitätsseiten (Kernverhalten in 5.1 … | |
| OP-7.K06 | Abgrenzung und Abweichungen von `local_ltqcompliance` 0.1.0 zur Risikoakzeptanz: R2-Stories US-E11-009 bis US-E11-011 nicht enthalten; Rollenbedingungen nur im Systemkontext; Fristen am Tagesende in der Zeitzone des … | |
| OP-7.Q03 | Abweichungen von `local_ltqaudit` 0.1.0 zur Risikoakzeptanz: Aufbewahrung als Einstellung statt Tabelle `local_ltqaudit_retention` (folgt mit US-E25-008, R1.5), Grenzen 1095 bis 3650 Tage (Untergrenze nach … | |
| OP-7.X09 | US-E20-002 AK3, „das Protokoll listet die übersprungenen Elemente“: Der Restore des Kerns überspringt Aktivitäten nicht installierter Plugins ohne Meldung und ohne Signal (`restore_plan_builder` prüft … | |
| OP-7.D05 | US-E17-011 AK2, Protokoll: Der Kern lehnt Funktionen außerhalb des Dienstes eines Tokens mit `accessexception` ab und schreibt die Ablehnung nur ins Fehlerprotokoll des Servers (REST-Server, ab Debugging-Stufe MINIMAL); … | |
| OP-7.D07 | US-E17-011 AK4, `local_ltqcontent`: `local_ltqcontent_save_fieldprofile` prüft keinen Feature-Schlüssel und antwortet bei ausgeschaltetem Modul nicht mit „Modul deaktiviert“; außerdem prüfen mehrere Funktionen den … | |
| OP-7.Z16 | Abweichungen von der Umsetzungsvorgabe zur Risikoakzeptanz: Privacy Provider implementiert zusätzlich die Anfrage-Schnittstellen mit leeren Rückgaben (statt nur Metadaten), weil die Prüfung `component_is_compliant()` … | |

## Fachliche Bestätigungen

| Kennung | Worum es geht | Entscheidung |
|---|---|---|
| OP-7.Z03 | Entscheidung D1: US-E10-003 AK1 und AK5 verlangen einen Dashboard-Block, ein `local`-Plugin liefert keine Blöcke. Umgesetzt: Eintrag „Mein Team“ in der Hauptnavigation nur mit wirksamem Schlüssel und Team (erfüllt den … | |
| OP-7.Z04 | Entscheidung D2: Der Schlüssel `local_ltqteamview:relations` (Ableitung, Import, Synchronisation) braucht keine eigene Freigabe, weil er niemandem Daten zeigt; Anzeige (Team-Sicht) und Eskalation haben eigene Freigaben | |
| OP-7.Z05 | Entscheidung D3: Kurse aus Einschreibungen ohne Pflichtschulungsregel haben in der Team-Sicht keine Frist und werden nie überfällig; `user_enrolments.timeend` ist Zugangsende, keine Lernfrist. Fristen nur aus … | |
| OP-7.Z06 | Entscheidung D4: Entzug der Zuweisungen gesperrter Führungskräfte läuft auch bei ausgeschalteten Schlüsseln (Beobachter und `sync_relations`), weil er nur Zugriff entzieht. Abweichung von ADR-0013 Punkt 6 („Beobachter … | |
| OP-7.Z07 | Entscheidung D5: Eine leere Spalte der Führungskraft im CSV-Import entfernt die Zuordnung; kein schreibender Web Service für die Zuordnung in 0.1.0 | |
| OP-7.Z08 | Entscheidung D6 mit Abweichung von der Umsetzungsvorgabe: Die Vorgabe sah für 0.1.0 keine Zählung vor, der Arbeitsauftrag verlangt eine Mindestgruppengröße. Umgesetzt: Zählung je Status („Team im Überblick“) erst ab dem … | |
| OP-7.Z09 | Entscheidung D7: Die Deinstallation entfernt abgeleitete Zuweisungen, behält aber die Rolle `ltqlinemanager` und manuelle Zuweisungen; eine erneute Installation übernimmt die Rolle (lokal geprüft) | |
| OP-7.Z10 | Entscheidung D8: Für Team-Sicht, Transparenzseite und Import gibt es keinen Screen aus Phase 6; Gestaltung mit Kernkomponenten (`generaltable`, Hinweise, Symbole). Abnahme durch Design vor Alpha anhand von … | |
| OP-7.Z11 | Entscheidung D9: Die Transparenzseite nennt für das Bildungsmanagement Rollennamen und Zahl der Personen (Rollen mit `local/ltqcompliance:viewall`), Namen nur für Führungskräfte (US-E19-015 AK3 „welche Personen in … | |
| OP-7.Z12 | Entscheidung D10: Doppelte Einstiege „Mein Team“ und „Team-Compliance“ für Führungskräfte; Vorschlag: Compliance 0.1.1 blendet ihren Eintrag aus, wenn die Team-Sicht wirksam ist, und bleibt über den Link der Team-Sicht … | |
| OP-7.N23-03 | Fachliche Entscheidungen zu `report_ltqprogress`: (1) Grenze der Inaktivität fest bei 14 Tagen (US-E10-002 AK2) oder als Einstellung; wer den Kurs nie geöffnet hat, gilt ab 14 Tagen nach Beginn der Einschreibung als … | |
| OP-7.N24-02 | Fachliche Entscheidungen zu `local_ltqenrol`: (1) Der Assistent fügt Kohortensynchronisationen und Meta-Verknüpfungen nur hinzu; Ändern und Entfernen bleibt auf der Seite des Kerns. Zu entscheiden, ob das Entfernen in … | |
| OP-7.N25-03 | Fachliche Entscheidungen zu `local_ltqterms`: (1) Umfang des Satzes „Corporate“: acht zentrale Zeichenketten der Komponente `core`; die vielen zusammengesetzten Texte des Kerns mit „Kurs“ und „Teilnehmer/innen“ fehlen … | |
| OP-7.N26-02 | Fachliche Entscheidungen und bekannte Grenzen von `local_ltqpaths`: (1) Der Assistent setzt und ersetzt Voraussetzungen, hebt den Pfad aber nicht wieder auf; zu entscheiden, ob ein Knopf zum Aufheben dazugehört. (2) … | |
| OP-7.N27-02 | Fachliche Entscheidungen zur Prüferrolle: (1) Höchstdauer 365 Tage und Vorschlag 14 Tage. (2) Auswahl der Person über den Anmeldenamen statt über eine Suche. (3) Die Rolle bleibt bei der Deinstallation ohne Rechte … | |
| OP-7.N28-02 | Fachliche Entscheidungen zu den Berichtsvorlagen: (0) Abschlussanteil: Die Spalte des Kerns rechnet nur über Teilnehmende mit Abschlussdatensatz (QA-RP0.1.0-001); die Vorlagen zeigen deshalb zusätzlich die Zahl der … | |
| OP-7.N29-02 | Fachliche Entscheidungen zum Änderungsprotokoll: (1) Werte von Einstellungen werden nicht ins Sicherheitsprotokoll übernommen, sondern beim Anzeigen aus `config_log` des Kerns gelesen; sie sind damit nicht Teil der … | |
| OP-7.N30-02 | US-E14-002 AK1 ist nicht abgenommen: Die 30 Referenzaufgaben (`tests/fixtures/reference_tasks.json`) und die Alltagsbegriffe stammen beide aus der Entwicklung; dass 30 von 30 treffen, belegt nur, dass Liste und Begriffe … | |
| OP-7.N31-02 | Fachliche Entscheidungen zu US-E14-003: (1) Zuordnung der Einstellungen zu Bereichen, Gruppen und Stufen (`settingsareas/areas.json`) ist ein Vorschlag der Entwicklung nach dem Prototyp; abzunehmen. (2) Die Seite liest … | |
| OP-7.N34-02 | US-E25-004: (1) AK2 verlangt den Gültigkeitszeitraum je Richtlinienversion, `tool_policy` speichert ihn nicht. Entscheiden: ab Einführung selbst aufzeichnen (eigene Tabelle, Genauigkeit nach Aufgabenintervall, ältere … | |

## Weitere Entscheidungen vor der Vorabversion

| Kennung | Worum es geht | Entscheidung |
|---|---|---|
| OP-7.B09 | Rest aus QA-B0.2.0-006 (lokale Sicherung des Editors): Die Kopie ungespeicherter Änderungen ist an die Person gebunden, verfällt nach 24 Stunden und wird beim Start des Editors (fremde und abgelaufene Kopien) und auf … | |
| OP-7.F02 | Filter der Feedback-Texte in „Mein Feedback“ im Systemkontext statt im Kontext von Kurs oder Aktivität (QA-F0.1.0-004): Der HTML Purifier wirkt immer; Filter, die nur in einem Kurs oder einer Aktivität ein- oder … | |
| OP-7.N22-03 | US-E09-003 nennt als Module `local_ltqcalendar` und `theme_ltq` („Theme vereinfacht den Zugang“). Umgesetzt ist der Zugang ohne Änderung am Theme: Link in der Kopfzeile des Kalenders über einen Hook des Kerns, wirksam … | |
| OP-7.N22-05 | Entscheidung: Der Kalender-Feed enthält wie der Kern-Export "alle" die Termine sämtlicher für die Person sichtbaren Kursbereiche. Trennen Kursbereiche Kunden oder Abteilungen, muss der Feed auf die eigenen Bereiche … | |
| OP-7.N32-01 | US-E19-014 ist mit Inkrement 32 nur in AK5 und nur auf Seite des Plugins umgesetzt: Die Metrik liegt vor, die Alarmregel ist ein Beispiel. Offen beim Plattformbetrieb: Regel einrichten, Label für Instanzen mit KI-Paket … | |
| OP-7.P05 | US-E19-007 AK3 (lokale MathJax-Quelle konfiguriert): Das Preset „Souverän“ schaltet den MathJax-Filter aus; die lokale Quelle ist sicherheitskritisch (`filter_mathjaxloader/httpsurl`) und wird vom Betrieb in … | |
| OP-7.S02 | US-E16-002 AK2 und AK3: `auth_oauth2` des Kerns nutzt in 5.1 bis 5.3 weder PKCE noch `nonce` noch eine Prüfung der ID-Token-Signatur und kein RP-initiated Logout; Vorschlag an Moodle HQ (Upstream first), bis dahin … | |
| OP-7.T06 | Startvorlagen ohne Fragen (US-E05-002, Hinweis „didaktisch begründet: formative Checks, Feedback“): Tests und Feedbacks der fünf Startvorlagen enthalten keine Fragen, weil Fragen fachlich sind; sie sind für Lernende … | |
| OP-7.V15 | Abweichung US-E06-009 AK2 (Filter „verspätet“): Der Kern hat in der Bewertungstabelle keinen Filter für verspätete Abgaben (`assign::get_filters()`: notsubmitted, draft, submitted, requiregrading, graded, … | |
| OP-7.V16 | Abweichung US-E06-017 AK3 (Wortlaut): Unter dem Statusbereich des Themes zeigt die Statustabelle des Kerns weiter Kern-Strings („Submitted for grading“, „No submissions have been made yet“ bzw. Sprachpaket); bei … | |
| OP-7.W03 | Abweichung US-E02-004 AK3 ohne JavaScript: Der aktive Eintrag der Primärnavigation trägt `aria-current="true"` aus dem Kern-Template `core/moremenu` statt `"page"`; mit JavaScript setzt das Modul `theme_ltq/navigation` … | |
| OP-7.X08 | Persona der Story US-E20-002 ist P03 (Kursautorin); `tool/ltqexport:export` gibt es nur im System und in Kategorien (Archetyp Manager). Kursautorinnen sichern einzelne Kurse mit dem Backup des Kerns oder brauchen das … | |
