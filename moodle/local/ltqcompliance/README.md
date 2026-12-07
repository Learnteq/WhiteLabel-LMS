# local_ltqcompliance: Pflichtschulungen und Compliance-Nachweise

Lokales Plugin für Moodle 5.1 bis 5.3 (Epic E11). Es weist Pflichtschulungen regelbasiert nach Profilfeldern, globalen Gruppen und Rollen zu, berechnet Fristen, führt Rezertifizierungszyklen mit Gültigkeit, erinnert und eskaliert über die Messaging API, zeigt Lernenden, Führungskräften und der Compliance-Verantwortlichen den Stand und weist ihn zu einem Stichtag aus der Historie nach.

Version 0.1.0 (2026121700), MATURITY_ALPHA. Harte Abhängigkeit: `local_ltqconsole` ab 2026113001. Schwache Abhängigkeiten nur über Feature Detection in `classes/local/compat.php`: `local_ltqpdfua` (Zertifikatsnachweis, vorbereitet), `local_ltqteamview` (Link zur Teamansicht), `tool_dynamic_cohorts` (Kohorten werden wie alle globalen Gruppen ausgewertet).

Umfang: US-E11-001 bis US-E11-006 und US-E11-008. US-E11-007 (Zertifikat mit Gültigkeit) nur als Schnittstelle `\local_ltqcompliance\api::get_validity()`; R2-Stories US-E11-009 bis 011 sind nicht enthalten.

## Voraussetzungen und Installation

- Moodle 5.1, 5.2 oder 5.3 (`requires` 2025100600, `supported` [501, 503]), Abschlussverfolgung der Website eingeschaltet.
- Ordner nach `local/ltqcompliance` kopieren und das Upgrade ausführen. Die Installation legt fünf Tabellen an (`local_ltqcompliance_rule`, `_cond`, `_asg`, `_hist`, `_notice`), drei geplante Aufgaben, zwei Nachrichtenanbieter (`reminder`, `escalation`, Pop-up und E-Mail), sieben Web Services und den Session-Cache `navigation`.
- Feature-Schlüssel in der Steuerkonsole (ADR-0007):
  - `local_ltqcompliance` (Standard an): Regeln, Zuweisung, Fristen, Erinnerungen, eigene Ansicht, Matrix.
  - `local_ltqcompliance:escalation` (Standard aus, Freigabe nötig, hängt am Hauptschlüssel): Eskalation an Führungskraft und Rolle (Leistungs- und Verhaltenskontrolle, § 87 Abs. 1 Nr. 6 BetrVG).
  - `local_ltqcompliance:team` (Standard aus, Freigabe nötig, hängt am Hauptschlüssel): Team-Compliance-Status für Führungskräfte.
  Ohne dokumentierte Freigabe lässt die Konsole die beiden Unterschlüssel nicht einschalten; das Plugin prüft zusätzlich vor jeder Eskalation und jeder Teamanzeige.

## Sperrpflicht für Felder

Felder, die über Zielgruppe, Frist oder Team entscheiden, dürfen Personen nicht selbst ändern können. Sonst verlässt eine Person durch eine Änderung im eigenen Profil die Zielgruppe einer Pflichtschulung, verschiebt ihre Frist oder übernimmt das Team einer Führungskraft.

- **Regelbedingungen und Einstellungsdatum:** Felder des Kontos (Abteilung, Institution, Ort, Land, ID-Nummer) müssen in jeder aktiven Authentifizierungsart mit Anmeldung gesperrt sein (Website-Administration > Plugins > Authentifizierung > jeweilige Art > „Wert sperren“ = „Gesperrt“; geprüft wird `field_lock_<feld>`). Benutzerdefinierte Profilfelder und das Datumsfeld der Einstellung brauchen „Ist dieses Feld gesperrt?“ (`user_info_field.locked`). Regeln mit ungesperrten Feldern werden nicht gespeichert; die Einstellung `allowunlockedfields` (ab Werk aus) hebt das auf, wenn eine Synchronisation die Felder überschreibt.
- **Führungskraft:** Als Profilfeld werden nur gesperrte Profilfelder angeboten und ausgewertet. Der Abgleich über den Anmeldenamen ist immer zulässig, über die ID-Nummer nur, wenn jede Authentifizierungsart sie sperrt, über die E-Mail-Adresse nur mit ausgeschaltetem `allowaccountssameemail`. Ein Wert muss genau einem aktiven Konto gehören. Ist eine Bedingung nicht erfüllt, hat niemand ein Team und Eskalationen der Stufe 1 gehen an die Rückfallrolle (fail closed).
- Zurücknahmen nach einer Feldänderung einer aktiven Person erhalten in der Historie die Ursache `profile` und sind in den Zuweisungen mit dem Filter „Nicht mehr erforderlich“ als „Nach einer Änderung des Profils“ gekennzeichnet.

## Rechte und Einstiege

| Einstieg | Recht |
|---|---|
| Website-Administration > Plugins > Lokale Plugins > Pflichtschulungen > Regeln (`index.php`, `edit.php`) | `local/ltqcompliance:managerules` (Manager) |
| … > Zuweisungen (`assignments.php`, Fristverlängerung `extend.php`) | `local/ltqcompliance:manageassignments` (Manager) |
| … > Compliance-Matrix (`matrix.php`, CSV-Export) | `local/ltqcompliance:viewall` (Manager) |
| Hauptnavigation „Meine Pflichtschulungen“ (`my.php`), nur mit Zuweisungen | `local/ltqcompliance:viewown` (Nutzer) |
| Hauptnavigation „Team-Compliance“ (`team.php`), nur mit freigegebenem Teamschlüssel und Teammitgliedern | `local/ltqcompliance:viewteam` (Nutzer) |

## Fachlogik

- **Regeln (US-E11-001):** Name, ID-Nummer (Standard UUID), Kurs, Priorität, Bedingungsgruppen (innerhalb einer Gruppe UND, zwischen Gruppen UND oder ODER, höchstens 5 Gruppen). Quellen: Feld des Kontos (Abteilung, Institution, Ort, Land, ID-Nummer), eigenes Profilfeld, globale Gruppe, Rolle im Systemkontext; Vergleich ist, ist nicht, enthält, eine von (ohne Groß- und Kleinschreibung). Vorschau zählt die betroffenen Personen vor dem Speichern. Regeln mit Zuweisungen werden deaktiviert, nicht gelöscht; ihr Kurs ist dann fest (für einen anderen Kurs eine neue Regel anlegen). Wird ein Kurs gelöscht, deaktiviert der Hook `core_course\hook\before_course_deleted` (in 5.1, 5.2 und 5.3 vorhanden) seine Regeln und nimmt offene Zuweisungen zurück; abgeschlossene Nachweise bleiben. Ereignisse `rule_created`, `rule_updated` (mit geänderten Feldern), `rule_deleted`.
- **Zuweisung und Rücknahme:** stündliche Neuberechnung aller Regeln (`sync_assignments`, Zeitgrenze `synctimelimit`) und sofortige Neuberechnung je Person über eine Adhoc-Aufgabe nach Kontoänderung, Kohortenmitgliedschaft, Rollenänderung im System, Einschreibung und Austragung. Zuweisung ist idempotent (eindeutig je Regel, Person und Zyklus; Neuberechnung und Fristen teilen sich eine Sperre je Regel, ein parallel angelegter Zyklus wird übernommen, eine gesperrte Regel wird übersprungen und die Neuberechnung der Person eine Minute später wiederholt); passende Personen werden manuell eingeschrieben (nur wenn noch keine aktive Einschreibung besteht; eine vorhandene, abgeschaltete manuelle Einschreibemethode wird nicht eingeschaltet). Fällt eine Person aus der Regel, wird die offene Zuweisung zurückgenommen („nicht mehr erforderlich“); Einschreibung und erbrachte Nachweise bleiben.
- **Fristen und Status (US-E11-002):** Frist nach Zuweisung (Tage), nach Einstellungsdatum (Datumsprofilfeld, Rückfall auf den Zuweisungszeitpunkt) oder fest. Fristen sind ganze Tage: Gespeichert wird das Ende des Fälligkeitstages (23:59:59), bei relativen Fristen in der Zeitzone des Servers mit Kalendertagen (Sommerzeit verschiebt den Tag nicht), bei festen Fristen und Verlängerungen in der Zeitzone der bearbeitenden Person. Am Fälligkeitstag ist die Zuweisung offen, ab dem Folgetag überfällig; eine Verlängerung auf heute hebt „überfällig“ auf, ein Tag vor heute wird abgelehnt. Status offen, in Bearbeitung (erste abgeschlossene Aktivität über den Hook `after_cm_completion_updated`), abgeschlossen (Ereignis `course_completed`, Nachholen aus `course_completions` durch die Aufgabe), überfällig (Aufgabe `process_deadlines`; die Anzeige zeigt schon vorher überfällig), nicht mehr erforderlich, abgelaufen. Individuelle Fristverlängerung mit Pflichtbegründung, Bearbeiter und Zeitpunkt in der Historie.
- **Zyklen (US-E11-003):** Gültigkeit in Monaten ab Abschluss oder ab Frist. Mit Ablauf wird die Zuweisung abgelaufen, der nächste Zyklus „erneut fällig“ angelegt, der Kursfortschritt zurückgesetzt (Einstellung `resetonrecert`, über `core_completion\privacy\provider::delete_completion` und Leeren der Abschluss-Caches des Kerns) und die Person erneut eingeschrieben; frühere Abschlüsse bleiben als Nachweis. Mit Erneuerungsfenster startet der nächste Zyklus vor dem Ablauf; ein früher Abschluss verlängert ab dem regulären Ende. Monate enden am letzten Tag eines kürzeren Monats (31. Januar plus ein Monat ist der 28. oder 29. Februar). Legt die Neuberechnung einen neuen Zyklus an (zum Beispiel wenn die Regel beim Ablauf deaktiviert war oder die Person später wieder passt), wird ein Kursabschluss aus einem früheren Zyklus ebenfalls zurückgesetzt. Ist `resetonrecert` aus, bleibt der alte Kursabschluss bestehen und zählt nicht für den neuen Zyklus; die Bildungsverwaltung schließt die Wiederholung dann manuell ab (Web Service `local_ltqcompliance_set_completion`) oder setzt den Kursabschluss im Kurs zurück.
- **Erinnerungen (US-E11-004):** Tage vor dem Fälligkeitstag (Standard 14, 7, 1, jeweils ab Beginn des Tages), je Stufe genau einmal (eindeutiger Index; nimmt die Messaging API eine Nachricht nicht an, wird der Eintrag wieder freigegeben und im nächsten Lauf erneut versucht), nur die nächstliegende vergangene Stufe bei später Zuweisung, keine Erinnerung nach Abschluss. Sprache der Empfängerin.
- **Eskalation (US-E11-005):** Stufe 1 an die Führungskraft, Stufe 2 an eine konfigurierte Systemrolle, Tage nach der Frist je Regel (Format `ltq-compliance-escalation` 1.0.0). Eine gesammelte Nachricht je Empfänger und Stufe; sie nennt aus Gründen der Datenminimierung nur die Zahl der überfälligen Schulungen und den Link zur Team-Sicht (Stufe 1) oder zur Übersicht überfälliger Zuweisungen (Stufe 2), keine Namen. Die Empfänger der Stufe 2 brauchen daher `local/ltqcompliance:viewall`. Ohne Führungskraft: Kennzeichnung „Eskalation ohne Empfänger“ (Filter in den Zuweisungen) und Rückfallrolle.
- **Team (US-E11-006):** Führungskraft aus einem gesperrten Profilfeld (Abgleich über Anmeldename, ID-Nummer oder E-Mail, siehe Sperrpflicht) oder aus einer Rolle im Nutzerkontext. Die Teamansicht zeigt nur Status und Frist, keine Bewertungen, Versuche oder Zugriffszeiten; die Quote erst ab der Mindestgruppengröße (3 bis 20, Standard 5). Erinnern einzelner oder aller überfälligen und bald fälligen Mitglieder (höchstens einmal am Tag je Zuweisung). Zugriffe auf Personen außerhalb des Teams werden abgewiesen und mit `team_access_denied` protokolliert.
- **Matrix (US-E11-008):** Anteil gültiger Nachweise und Zahl überfälliger Personen je Schulung und Organisationseinheit (Einstellung `orgunitfield`) zu einem Stichtag aus der Historie (`validfrom <= Stichtag < validto`). Gruppen unter der Mindestgröße werden als „< n“ unterdrückt. CSV-Export mit Stichtag, Erstellungszeitpunkt und Ersteller im Kopf; Textwerte, die mit =, +, -, @, Tabulator oder Wagenrücklauf beginnen, erhalten einen vorangestellten Apostroph (Schutz vor Formeln in Tabellenkalkulationen).

## Web Services

`local_ltqcompliance_get_rules`, `_save_rule`, `_preview_rule`, `_get_my_assignments`, `_get_assignments` (Stichtag, Seiten bis 1000), `_set_completion` (manuell oder Import, nur offene Zuweisungen), `_remind_team`. Alle prüfen Kontext, Recht und Feature-Schlüssel.

## Datenschutz und Aufbewahrung

Privacy Provider für alle vier personenbezogenen Tabellen mit Export (Zuweisungen mit Historie, eigenen Benachrichtigungen und Eskalationen über die Person mit Stufe, Zeitpunkt und Art des Empfängers ohne dessen Identität; empfangene Eskalationen, vorgenommene Änderungen) und Löschung je Person und Kontext; Löschung beim Löschen des Kontos über den Hook `before_user_deleted`. Abgelaufene und zurückgenommene Zuweisungen werden nach der Aufbewahrungsfrist (Standard 3 Jahre, mindestens 1 Jahr) ab ihrem Ende gelöscht. Abgeschlossene Nachweise ohne Gültigkeitsende enden, sobald die Regel für die Person nicht mehr gilt (Verlassen der Zielgruppe, gesperrtes Konto; Zeitpunkt in `timewithdrawn`, ohne Statuswechsel), und werden drei Jahre danach gelöscht; gilt die Regel wieder, ist der Nachweis wieder aktuell. Nachweise gesperrter Konten unter einer deaktivierten Regel werden spätestens drei Jahre nach dem Abschluss gelöscht. Nachweispflichten aus Arbeitsschutz oder Branchenrecht (zum Beispiel § 12 ArbSchG, § 14 GefStoffV, DGUV Vorschrift 1) legt der Betreiber fest und stellt die Frist entsprechend ein; eine Löschung nach Art. 17 DSGVO entfernt auch Nachweise, die der Betreiber gegebenenfalls nach Art. 17 Abs. 3 Buchst. b zurückhalten muss (Abstimmung mit dem Datenschutz).

## Abweichungen vom Datenmodell der Spezifikation

- `local_ltqcompliance_rule.recurwindowdays` (Erneuerungsfenster, US-E11-003 AK3).
- `local_ltqcompliance_hist.note` (Begründung der Fristverlängerung, US-E11-002 AK3).
- Web Service `local_ltqcompliance_remind_team` und Ereignisse `team_reminder_sent` und `team_access_denied` (US-E11-006 AK2 und AK5).

## Bekannte Grenzen

- US-E11-007 ist nur als Schnittstelle umgesetzt; `evidencecomponent` bleibt leer, bis `local_ltqpdfua` ein Zertifikat ausstellt.
- Die Navigation wird je Sitzung fünf Minuten zwischengespeichert; neue Zuweisungen aus der geplanten Aufgabe erscheinen im Menü spätestens nach fünf Minuten.
- Die erste Neuberechnung großer Bestände ist durch die Einschreibungen des Kerns bestimmt (Messung: 1000 Personen und 10 Regeln, 7500 Zuweisungen, rund 37 s); der eingeschwungene Zustand braucht rund 3 Abfragen je Regel.
- Rollenbedingungen werten nur Rollen im Systemkontext aus.
- Zeitzone: Relative Fristen enden am Ende des Tages in der Zeitzone des Servers, feste Fristen in der Zeitzone der Person, die die Regel speichert. Weicht die Zeitzone einer Person davon ab, kann die Anzeige des Fälligkeitstages um einen Tag abweichen.
- Ein Wechsel des Kurses ist nur bei Regeln ohne Zuweisungen möglich.
