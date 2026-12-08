# local_ltqfeedback: Mein Feedback

Seite der Suite für Lernende: alle freigegebenen Bewertungen und Rückmeldungen der Person über alle Kurse an einem Ort, die neuesten zuerst („Mein Feedback an einem Ort“, US-E06-007), auch in der offiziellen Moodle-App (US-E04-011). Das Plugin liest nur Kerndaten (Bewertungsbuch, `mod_assign`) über die Grades API und die Daten von `mod_assign`, kopiert nichts und legt keine Tabellen an.

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `local_ltqfeedback`.
- Ordner nach `public/local/ltqfeedback` kopieren und `php admin/cli/upgrade.php` ausführen. Keine Einstellungsseite; alle Regeln kommen aus dem Kern (Bewertungsbuch, Aufgabe, Kurs).

## Aufruf

- **Benutzermenü:** Eintrag „Mein Feedback“ über den Hook `core_user\hook\extend_user_menu` (1 Klick, AK1). Ab 5.3 als Menüobjekt (`add_menu_item()`), in 5.1 und 5.2 als Eintrag `add_navitem()`; die Auswahl trifft `compat::add_user_menu_link()` per Feature Detection.
- **Eigenes Profil:** Link im Abschnitt „Berichte“ über den Rückruf `local_ltqfeedback_myprofile_navigation()` in `lib.php` (der Kern hat in 5.1 bis 5.3 keinen Hook für den Profilbaum). Auf Profilen anderer Personen fehlt der Link.
- **Seite:** `/local/ltqfeedback/index.php` mit den Parametern `courseid` (Kursfilter), `period` (`all`, `week`, `month`, `quarter`, `year`) und `page`.
- **Moodle-App:** Eintrag „Mein Feedback“ im Hauptmenü der App über `db/mobile.php` (`CoreMainMenuDelegate`) mit denselben Einträgen wie im Web (AK2 von US-E04-011).

Ohne Flag auf Instanzebene, für Gäste und ohne das Recht `local/ltqfeedback:view` (Archetyp `user`, Systemkontext) fehlen Menüeintrag, Profillink und App-Eintrag ohne Fehler (AK4; US-E04-011 AK3); die Seite meldet `featuredisabled` bzw. die Rechte-Ausnahme des Kerns.

## Was angezeigt wird (Regeln)

Quellen: das Bewertungsbuch des Kerns (Bewertungen und Feedback aller Aktivitäten, z. B. Aufgaben, Tests, Foren mit Bewertung, und manueller Notenpositionen) und für Aufgaben die Daten von `mod_assign` (Bewertungsworkflow, anonyme Bewertung, Feedback-Kommentar, Feedback-Dateien, bewertende Person).

- nur Kurse mit **aktiver Einschreibung** (`enrol_get_all_users_courses()` mit `onlyactive`; beendete, gesperrte oder noch nicht begonnene Einschreibungen fehlen), die die Person sehen darf, in denen Noten für Teilnehmende angezeigt werden (Kurseinstellung `showgrades`), in denen sie `moodle/grade:view` hat und in denen das Flag an ist;
- nur Notenpositionen von Aktivitäten und manuelle Notenpositionen, ohne Kurs- und Kategoriesummen und ohne Kompetenzen (Outcomes);
- **manuelle Notenpositionen** nur in Kursen, in denen die Person den eigenen Nutzerbericht des Kerns sehen darf (`gradereport/user:view`), denn nur das Bewertungsbuch zeigt sie; Noten von Aktivitäten bleiben, weil die Aktivität sie selbst zeigt (QA-F0.1.0-003);
- **keine verborgenen Notenpositionen und keine verborgenen Noten**, auch nicht während „verborgen bis“; nach dem Datum erscheint der Eintrag mit diesem Datum als Zeitpunkt (AK3). Das gilt auch für Lehrende, die verborgene Noten im Kern sehen dürften: die Seite zeigt nur, was Teilnehmende sehen. Tests verbergen ihre Notenposition je nach Überprüfungsoptionen selbst (nie oder bis zum Schließen); das wirkt hier ohne eigene Logik. Gesperrte Noten werden wie im Bericht „Teilnehmer/in“ (Nutzerbericht) des Kerns angezeigt;
- **keine Noten in verborgenen Notenkategorien** oder darunter, auch nicht während „verborgen bis“, wie im Nutzerbericht des Kerns, der eine verborgene Kategorie ganz ausblendet. Der Kern gibt das Verbergen einer Kategorie nicht an Notenpositionen von Aktivitäten weiter, die die Sichtbarkeit ihrer Noten selbst steuern (z. B. Tests), und nicht an Positionen, die später in die Kategorie gelegt werden; das Plugin prüft deshalb die Kategorien auf dem Pfad selbst (eine Abfrage für alle Kurse). Nach Ablauf von „verborgen bis“ gilt das Datum als Zeitpunkt des Eintrags (QA-F0.1.0-001);
- Aktivitäten nur, wenn die Person sie sehen und öffnen darf (`cm_info::$uservisible`: Sichtbarkeit, Voraussetzungen, Gruppen); Aktivitäten in Löschung fehlen;
- **Bewertungsworkflow:** Aufgaben mit Workflow nur im Zustand „freigegeben“; **anonyme Bewertung:** erst nach dem Aufdecken der Identitäten;
- nur Einträge mit Note, Feedback-Text oder Feedback-Dateien einer Aufgabe;
- **keine Namen anderer Lernender**; bewertende Personen nur bei Aufgaben und nur, wenn die Aufgabe sie zeigt (nicht bei „Bewertende verbergen“ und nicht bei anonymer Bewertung vor dem Aufdecken);
- Sortierung: neueste zuerst (Zeitpunkt der Note bzw. des Feedbacks oder Ende von „verborgen bis“), dann Kurs, Name.

Darstellung je Eintrag: Aktivität (Link), Kurs, Typ, Note als Text wie im Bewertungsbuch (Anzeigeart und Nachkommastellen aus Notenposition, Kurs oder Website; Punkte „87,00 von 100,00“, Prozent, Notenbuchstaben über die Buchstaben von Kurs, Kursbereich oder Website, Skalen), Datum, ggf. bewertende Person, Feedback-Text (Feedback des Bewertungsbuchs, sonst Feedback-Kommentar der Aufgabe; mit den Filtern der Website und eingebetteten Dateien, siehe Abgrenzungen) und Feedback-Dateien der Aufgabe als Links (Datei-Feedback und kommentierte PDF).

**Neu (AK2):** Einträge, die nach dem letzten Besuch freigegeben wurden, tragen den Text „Neu“ in ihrer Überschrift; die Zusammenfassung nennt die Zahl („2 neu“). Der Zeitpunkt des Besuchs wird nur beim Aufruf der ersten Seite ohne Filter gespeichert (Nutzerpräferenz `local_ltqfeedback_lastseen`), damit neue Einträge anderer Kurse oder Seiten markiert bleiben, bis die Person die ganze Liste gesehen hat. Die App-Ansicht setzt den Zeitpunkt ebenso; der Web Service liest nur.

**Zustände:** Liste mit Zusammenfassung, Leerzustand „Noch keine Rückmeldungen“, Leerzustand für Filter mit Link „Alle Rückmeldungen anzeigen“, Paginierung mit 50 Einträgen je Seite (`paging_bar` des Kerns).

## Darstellung und Barrierefreiheit

- Seitentitel H1 (Kern), Liste mit Überschrift H2 und Zusammenfassung als Text, jeder Eintrag ein `article` mit H3 und einer Beschreibungsliste (`dl`) für Kurs, Typ, Note, Datum, Bewertende, Feedback und Dateien.
- „Neu“ ist Text, nicht nur Farbe; Noten stehen als Text; Datum zusätzlich als `time datetime`.
- Filterformular ohne JavaScript mit beschrifteten Auswahlfeldern (`label for`) und normalen `select`-Elementen (keine Autocomplete-Felder), vollständig per Tastatur bedienbar.
- Farben aus den Tokens von `theme_ltq` (hell und dunkel), sonst aus den Bootstrap-Variablen von Boost, zuletzt statische Werte; Kontrast mindestens 4,5:1; Bedienelemente mindestens 44 Pixel hoch; bis 320 Pixel ohne waagerechtes Scrollen.
- Die Seite braucht kein JavaScript; es gibt kein AMD-Modul.

## Web Service

`local_ltqfeedback_get_my_feedback` (AJAX, lesend, Anmeldung nötig, auch im Dienst der Moodle-App; 07, Abschnitt 6.2):

| Parameter | Bedeutung |
|---|---|
| `courseid` | Kursfilter, 0 für alle Kurse; ein Kurs ohne Zugriff führt zur Ausnahme von `validate_context()` |
| `timefrom`, `timeto` | Zeitraum in Unix-Zeit, 0 ohne Grenze; Anfang nicht nach Ende |
| `page`, `perpage` | Paginierung ab 0, Standard 50, 1 bis 500 Einträge je Seite (ADR-0024; 07, Abschnitt 6.3) |

Rückgabe: `total`, `newcount`, `lastseen`, `courses` (Kurse mit Einträgen für den Filter) und `items` (Note als Text, Feedback als gefiltertes HTML, Dateien mit Links für Web-Service-Clients, Zeitpunkt, `isnew`). Es gibt keinen Parameter für eine andere Person; geliefert werden immer die Daten der aufrufenden Person. Bei ausgeschaltetem Flag Fehler `featuredisabled`, bei ungültigen Werten `invalid_parameter_exception`, für Gäste `require_login_exception`, ohne Recht `required_capability_exception`.

## Leistung und Cache

Das Plugin hat **keinen eigenen MUC-Cache**. Begründung: Die Liste hängt von vielen Ereignissen des Kerns ab (Noten, Freigabe im Workflow, Aufdecken, Verbergen und „verborgen bis“ ohne Ereignis beim Ablauf des Datums, Sichtbarkeit und Voraussetzungen von Aktivitäten, Einschreibungen, Rechte, Flag je Kurs). Ein Cache je Person müsste bei jeder Bewertung alle Teilnehmenden eines Kurses invalidieren und könnte „verborgen bis“ nur über ein Höchstalter abbilden, also für eine Zeit verborgene Noten zu früh oder freigegebene zu spät zeigen. Weil die Ermittlung ohne Cache eine feste, kleine Zahl von Abfragen braucht, ist der Gewinn eines Caches gering und das Risiko falsch gezeigter Noten (AK3) nicht gerechtfertigt.

Abfragen je Aufruf, unabhängig von der Zahl der Bewertungen: Kurse der Person mit ihren Kontexten, Prüfung auf ausstehende Neuberechnung, Noten aller Kurse, Notenkategorien aller Kurse, Kontexte der Aktivitäten, Skalen, Einstellungen des Bewertungsbuchs, Notenbuchstaben, Daten der Aufgaben (Workflow, anonyme Bewertung, letzter Versuch, Feedback-Kommentar, bewertende Person) und aktivierte Feedback-Plugins, Feedback-Dateien der angezeigten Seite. Rechte und Flags kommen aus Caches des Kerns bzw. der Steuerkonsole, die Kursstruktur aus dem Kurs-Cache des Kerns. Nur wenn das Bewertungsbuch eines Kurses auf eine Neuberechnung wartet, rechnet der Kern es wie im Nutzerbericht einmal nach.

**Eine Abfrage je Kurs mit Noten von Aktivitäten bleibt:** `get_fast_modinfo()` des Kerns lädt beim Aufbau der Kursstruktur die Kontexte des Kurses mit `context_helper::preload_course()` (eine Abfrage je Kurs und Anfrage). Das Plugin braucht die Kursstruktur für `cm_info::$uservisible` (Sichtbarkeit, Voraussetzungen, Gruppen) und kann diese Abfrage nicht vermeiden, ohne die Regeln des Kerns nachzubauen. Die Kontexte der Kurse selbst liest das Plugin seit QA-F0.1.0-002 mit der Kursliste (`context_helper::preload_from_record()`), sodass keine weitere Abfrage je Kurs entsteht.

Messung (`tests/performance_test.php`, PostgreSQL 17, PHP 8.3, Moodle 5.3.1; gemessen wie eine neue Anfrage: Application-Caches des Kerns gefüllt, Request-Caches, geladene Kontexte und Rechte leer; Ausgabe mit `LOCAL_LTQFEEDBACK_PERF=1`):

| Fall | Abfragen erste Seite | Zeit erste Seite | Abfragen Ermittlung | Einträge |
|---|---|---|---|---|
| 5 Kurse, 50 Bewertungen | 10 | 20 ms | 9 | 50 |
| 50 Kurse, 500 Bewertungen | 50 | 114 ms | 49 | 500 (50 auf der Seite) |

Je Kurs vier Aufgaben mit Feedback-Kommentar (eine mit Feedback-Datei), ein Forum mit Bewertung und fünf manuelle Notenpositionen mit Feedback. Der Test prüft ein festes Budget von 15 Abfragen zuzüglich höchstens einer Abfrage je Kurs. Vor der Korrektur waren es in einer neuen Anfrage 104 Abfragen bei 50 Kursen (Messung des Reviews); die frühere Angabe „9 Abfragen“ galt nur für einen zweiten Aufruf in derselben Anfrage.

## Feature-Flag

Schlüssel `local_ltqfeedback` (ADR-0013), ab Werk an, schaltbar auf Instanz-, Kursbereichs- und Kursebene. Aus auf Instanzebene: Menüeintrag, Profillink und App-Eintrag fehlen ohne Fehler (AK4), Seite und Web Service melden `featuredisabled`. Aus in einem Kurs oder Kursbereich: dessen Einträge fehlen.

## Datenschutz (Muster P1)

Keine Tabellen, keine Kopie von Noten oder Feedback. Gespeichert wird nur eine Nutzerpräferenz mit dem Zeitpunkt des letzten Besuchs (für die Markierung „Neu“, AK2). Der Privacy Provider beschreibt die Präferenz und die gelesenen Daten (`core_grades`, `assignfeedback`), exportiert sie (`user_preference_provider`) und löscht sie im Nutzerkontext. Der Plan in 05 (Abschnitt 9.1) und 07 (Abschnitt 4.1) war Muster P0; beide führen das Plugin seit Runde 2 als P1 mit dieser Präferenz, weil AK2 eine Ungelesen-Markierung verlangt (QA-F0.1.0-005). Die Deinstallation entfernt die Flags der Steuerkonsole und die Präferenz aller Personen; Recht, Hook-Rückrufe, Web Service und App-Handler entfernt der Kern.

## Versionsunterschiede (ADR-0012)

`classes/local/compat.php`: Eintrag im Benutzermenü (`add_menu_item()` mit `core_user\output\user_action_menu\link` ab 5.3, sonst `add_navitem()`), Lesen der Menüeinträge in Tests, Uhr aus dem DI-Container, Löschen von Aktivitäten in Tests (`cmactions::delete()` ab 5.2, sonst `course_delete_module()`), Flag der Steuerkonsole. Alle genutzten Tabellen und Spalten (`grade_items`, `grade_grades`, `grade_settings`, `grade_letters`, `scale`, `assign`, `assign_grades`, `assign_user_flags`, `assignfeedback_comments`, `assign_plugin_config`, `files`, `user_preferences`) und Funktionen des Kerns (`enrol_get_all_users_courses()`, `get_fast_modinfo()`, `grade_format_gradevalue()`, `grade_get_letters()`, `grade_regrade_final_grades_if_required()`, `file_rewrite_pluginfile_urls()`, `moodle_url::make_webservice_pluginfile_url()`, `core_user\fields`, `myprofile_navigation`) sind in 5.1, 5.2 und 5.3 gleich.

## Abgrenzungen

- **Link „Alle Rückmeldungen ansehen“ auf der Aufgabenseite** (Screen 04): Der Kern bietet in `mod_assign` keinen Erweiterungspunkt für die Statusansicht; der Link folgt mit den Theme-Overrides der Aufgabenseite (`theme_ltq`). Zugang bleibt über Benutzermenü, Profil und App. Register OP-7.F03.
- **Feedback-Texte außerhalb des Bewertungsbuchs** anderer Module (z. B. Gesamtfeedback von Tests nach Notengrenzen, Feedback einzelner Fragen, Bewertungen einzelner Forumsbeiträge über Ratings, Workshop-Beurteilungen) werden nicht gelesen; angezeigt werden deren Noten und das Feedback des Bewertungsbuchs. Weitere Quellen wären ein späterer Erweiterungspunkt.
- **Kommentare zur Abgabe** (`assignsubmission_comments`) sind Gesprächsfäden, keine Bewertung, und fehlen.
- **Ungelesen** gilt je Person über den Zeitpunkt des letzten Besuchs, nicht je Eintrag; eine geänderte Note erscheint erneut als neu.
- Kurssummen und Kategoriesummen fehlen bewusst (Übersicht über Rückmeldungen, nicht über Endnoten); sie stehen im Bericht „Übersicht“ und „Teilnehmer/in“ des Kerns.
- **Filter der Feedback-Texte im Systemkontext** (QA-F0.1.0-004, zurückgestellt): Feedback-Texte werden mit `format_text()` im Systemkontext formatiert, also mit den Filtern der Website. Der HTML Purifier des Kerns bereinigt sie in jedem Fall. Filter, die nur in einem Kurs oder einer Aktivität ein- oder ausgeschaltet sind, wirken hier deshalb nicht wie im Kurs. Das Formatieren im Kontext jedes Eintrags würde je Kurs- und Aktivitätskontext die aktiven Filter laden (Abfragen je Eintrag der Seite, bis zu 500 je Seite im Web Service); der Kern bietet in 5.1 bis 5.3 kein Vorladen der Filter über mehrere Kurse. Die Abweichung ist im Register als OP-7.F02 geführt.
- Keine Funktion mit KI und keine KI-Erweiterungspunkte (03; ADR-0016): das Plugin liest nur.

## Tests

- PHPUnit: `vendor/bin/phpunit --testsuite local_ltqfeedback_testsuite` (Quellen, Rechte, Kursregeln, Sichtbarkeit und Voraussetzungen, verborgene und gesperrte Noten, verborgene Notenkategorien mit Test, Aufgabe und nachträglich hineingelegter Position, Nutzerbericht verboten, Bewertungsworkflow, anonyme Bewertung und bewertende Person, Tests mit Überprüfungsoptionen, Feedback-Kommentare und -Dateien, Notenanzeige, Filter, Paginierung, Neu-Markierung, Leerzustand, Web Service mit ungültigen Eingaben und fremden Kursen, Benutzermenü und Profil, App, Leistung mit Abfragezählung, Privacy, Flag aus, Installation und Deinstallation).
- Behat ohne JavaScript: `my_feedback.feature`; mit JavaScript und axe: `accessibility.feature` (Boost auch bei 320 Pixel, Tastatur, `theme_ltq` hell und dunkel, ohne `theme_ltq` übersprungen).
