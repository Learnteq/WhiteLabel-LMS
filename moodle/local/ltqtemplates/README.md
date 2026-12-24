# local_ltqtemplates: Kursvorlagen-Bibliothek

Plugin der Suite für Kursvorlagen nach US-E05-001 (Kurs aus Vorlage erstellen) und US-E05-002 (Vorlagenbibliothek pflegen). Kursautorinnen veröffentlichen einen Kurs als Vorlage, geben ihn für Kategorien frei und erstellen neue Kurse aus freigegebenen Vorlagen: Vorlage, Titel und Kategorie in einem Formular, der Kurs ist nach höchstens drei Klicks angelegt. Gespeichert und kopiert wird ausschließlich mit der Backup and Restore API des Kerns, ohne Nutzerdaten und ohne eigenes Kopierverfahren.

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `local_ltqtemplates`.
- Ordner nach `public/local/ltqtemplates` kopieren und `php admin/cli/upgrade.php` ausführen. Die Installation legt die Tabellen `local_ltqtemplates_tpl`, `_ver`, `_cat` und `_use` an.
- **Startvorlagen:** Der Kern erlaubt während einer Installation keinen Aufbau von Kursen (`get_fast_modinfo()` bricht während eines Upgrades ab). Die Installation stellt deshalb eine Ad-hoc-Aufgabe ein, die beim nächsten Cron-Lauf die fünf Startvorlagen erzeugt. Sofort geht es in der Bibliothek über „Startvorlagen jetzt erstellen“ oder bei der Bereitstellung einer Instanz mit `php local/ltqtemplates/cli/install_starters.php [--lang=de]`. In PHPUnit- und Behat-Installationen entfällt der Schritt, damit Tests anderer Komponenten keine zusätzlichen Kurse sehen; die Tests dieses Plugins erzeugen die Startvorlagen selbst.

## Rechte

| Recht | Kontext | Archetypen | Zweck |
|---|---|---|---|
| `local/ltqtemplates:use` | Kursbereich | Kursersteller, Lehrende mit Bearbeitungsrecht, Manager | Kurse aus Vorlagen erstellen (zusätzlich `moodle/course:create` in der Zielkategorie) |
| `local/ltqtemplates:manage` | Kurs | Manager | Kurs als Vorlage veröffentlichen (zusätzlich `moodle/backup:backupcourse` im Kurs), Vorlagenbibliothek pflegen; im Kontext einer Kategorie bzw. des Systems: Vorlagen für diese Kategorie bzw. für alle Kategorien freigeben |

**Freigabe getrennt vom Veröffentlichen (QA-T0.1.0-001):** Wer eine Vorlage für eine Kategorie freigibt, braucht `local/ltqtemplates:manage` im Kontext dieser Kategorie (Rollenzuweisung in der Kategorie oder darüber), für „Alle Kategorien“ im Systemkontext. Das gilt für jede Kategorie, die hinzukommt oder wegfällt, und für alle Kategorien einer Vorlage mit dem Status „Freigegeben“. Geprüft wird in `publisher::publish()` (Formular und Web Service), in der Bearbeitung und bei „Freigeben“ in der Bibliothek. Ist eine Vorlage für Kategorien freigegeben, braucht auch jede andere Änderung (neue Version, Bearbeiten, Zurückziehen, Löschen) das Recht in allen diesen Kategorien oder im Systemkontext. Das Formular bietet nur diese Kategorien an (dazu die bisherigen Freigaben der Vorlage, damit sie erhalten bleiben); „Alle Kategorien“ nur mit dem Recht im Systemkontext. Wer das Recht nur im Kurs hat, etwa eine Managerin, der die Rolle nur im Kurs zugewiesen ist, speichert die Vorlage als Entwurf ohne Kategorie; freigeben kann sie danach, wer die Kategorie verwaltet.

**Standardrollen (QA-T0.1.0-009):** `local/ltqtemplates:manage` trägt `RISK_XSS` und `RISK_CONFIG`, weil eine Vorlage Inhalte in viele Kurse verteilt. Der Archetyp ist deshalb nur „Manager“, nicht „Kursersteller“ oder „Lehrende mit Bearbeitungsrecht“. Die Persona P03 aus US-E05-002 (Kursautorin, die veröffentlicht und freigibt) erhält das Recht über eine Rollenzuweisung in ihrer Kategorie, etwa mit einem Rollen-Preset von `tool_ltqpresets`; die Freigabe bleibt so an die Verantwortung für die Kategorie gebunden (siehe Abgrenzungen).

Eine Vorlage ist für eine Person in einer Kategorie sichtbar, wenn sie freigegeben ist, für die Kategorie freigegeben ist (direkt, für „Alle Kategorien“ oder über eine Oberkategorie mit Unterkategorien), das Flag in der Kategorie an ist und die Person dort `local/ltqtemplates:use` und `moodle/course:create` hat (US-E05-002 AK4). Wer die Rechte nicht hat, sieht keinen Menüeintrag und keine Vorlage; ein direkter Aufruf der Seiten oder Web Services endet mit der Berechtigungsmeldung des Kerns.

Die Bibliothek öffnen Personen mit `local/ltqtemplates:manage` auf der Website (alle Vorlagen) oder in mindestens einem Kurs (nur Vorlagen aus ihren Quellkursen).

Feature-Schlüssel `local_ltqtemplates` in der Steuerkonsole: ab Werk an, schaltbar für Website, Kursbereich und Kurs. Ist er aus, fehlen alle Einstiege, das Formular „Neuen Kurs anlegen“ des Kerns bleibt unverändert (US-E05-001 AK4) und alle Seiten und Web Services antworten mit `featuredisabled`. Vorlagen und Versionen bleiben erhalten.

## Einstiege (nur offizielle Erweiterungspunkte)

| Einstieg | Erweiterungspunkt (in 5.1, 5.2 und 5.3 gleich) |
|---|---|
| „Als Vorlage veröffentlichen“ in der Kursverwaltung (Mehr-Menü der Kursnavigation) | Callback `extend_navigation_course` |
| „Kurs aus Vorlage erstellen“ in der Verwaltung eines Kursbereichs | Callback `extend_navigation_category_settings` |
| Hinweis „Mit einer Vorlage beginnen“ oben im Formular „Neuen Kurs anlegen“ mit bis zu fünf Vorlagen als Links | Hook `core_course\hook\after_form_definition` |
| Vorlagenbibliothek unter Website-Administration > Kurse | `admin_externalpage` in `settings.php` |

Der Link „Neuer Kurs“ des Kerns bleibt unverändert. Klickwege für AK1: Kategorie > „Kurs aus Vorlage erstellen“ (1), Vorlage wählen (2), Titel eingeben, „Kurs anlegen“ (3); oder „Neuer Kurs“ (1), Vorlage im Hinweis (2, Vorlage und Kategorie sind vorausgewählt), Titel eingeben, „Kurs anlegen“ (3).

## Veröffentlichen und Versionen (US-E05-002 AK1, AK2)

Formular „Als Vorlage veröffentlichen“: Name, Beschreibung, Vorschaubild (File API, Dateibereich `local_ltqtemplates/preview`), Alternativtext oder Markierung „dekoratives Bild“ (Pflicht, sobald ein Bild hochgeladen ist), Zielkategorien (normale Mehrfachauswahl, nur Kategorien mit Freigaberecht, siehe Rechte), Unterkategorien, Status (freigegeben oder Entwurf; ohne Freigaberecht nur Entwurf), Änderungen dieser Version.

- Jede Veröffentlichung erzeugt mit `backup_controller` (Modus allgemein) eine Kurssicherung. Die Einstellungen mit Nutzerdaten (`users`, `anonymize`, `role_assignments`, `userscompletion`, `logs`, `grade_histories`, `comments`, `xapistate`) werden ausgeschaltet und auch gegen eine Sperre der Website-Vorgaben gesetzt, wie es das Kurskopieren des Kerns tut. Die Inhaltseinstellungen (Aktivitäten, Blöcke, Dateien, Filter, Kalender, Gruppen, Kompetenzen, Inhaltsspeicher, alte Kursdateien, Badges usw.) werden nur eingeschaltet, wenn die Administration sie nicht gesperrt hat; eine gesperrte Einstellung behält den Wert der Administration, und das Formular nennt die so ausgeschlossenen Inhalte (QA-T0.1.0-002).
- Die Datei wird unverändert im Dateibereich `local_ltqtemplates/version` (Systemkontext, `itemid = ver.id`, `template.mbz`) abgelegt, ohne `userid` und ohne Autor; ebenso das Vorschaubild (QA-T0.1.0-006). Die Sicherungsdatei des Kerns wird danach gelöscht. `local_ltqtemplates_ver` speichert Versionsnummer, Änderungen, Kern-Release, SHA-256 der Datei, Zahl der Abschnitte und Aktivitäten, Urheber und Zeit.
- Ein Kurs, der schon als Vorlage veröffentlicht ist, erzeugt beim erneuten Veröffentlichen die nächste Versionsnummer derselben Vorlage. Bereits erzeugte Kurse bleiben unverändert, weil jeder Kurs eine eigene Kopie ist und Versionen nie überschrieben werden.
- **Aufbewahrung (QA-T0.1.0-008):** Website-Administration > Plugins > Lokale Plugins > Kursvorlagen: „Aufbewahrte Versionen je Vorlage“ (`local_ltqtemplates/keepversions`, Standard 10, 0 bewahrt alle auf). Beim Veröffentlichen werden die Sicherungsdateien älterer Versionen gelöscht, die aktuelle Version bleibt immer. Der Versionseintrag bleibt, solange ein Kurs ihn als Herkunft nennt; sonst wird er entfernt.
- **Synchrone Sicherung:** Die Sicherung läuft im Request der veröffentlichenden Person, damit sie sofort die neue Version sieht; bei sehr großen Kursen kann das dauern (Zeit- und Speichergrenze werden wie beim Kurskopieren des Kerns angehoben). Eine Ausführung als Ad-hoc-Aufgabe ist als OP-7.T08 vorgemerkt.
- In der Bibliothek lassen sich Beschreibung, Vorschaubild, Kategorien und Status ohne neue Version ändern; Freigeben, Zurückziehen und Löschen (mit Bestätigung) sind Formulare mit `sesskey`. Löschen entfernt Versionen, Freigaben und Dateien; daraus erzeugte Kurse und ihre Herkunftseinträge bleiben.

## Kurs aus Vorlage erstellen (US-E05-001 AK1, AK2)

- Das Formular zeigt die verfügbaren Vorlagen als Karten (Optionsfelder in einer Gruppe mit Legende; Name, Beschreibung, Umfang, Version und Vorschaubild), dazu Kursname, optionaler Kurzname (sonst aus dem Kursnamen, bei Bedarf mit Nummer) und Kategorie (normale Auswahl).
- Erzeugung: `create_course()` wie das Formular „Neuen Kurs anlegen“ (Standard-Einschreibemethoden, Ereignis und Hook `after_course_created` des Kerns), Einschreibung der Person mit der Rolle für Kursersteller der Website wie in `course/edit.php`, danach `restore_controller` im Modus Import mit Ziel „aktueller Kurs, hinzufügen“ und `overwrite_conf`, wie der Kurs-Upload des Kerns mit Vorlagenkurs. Der Importmodus stellt nie Nutzerdaten wieder her. Zusätzlich setzt der Ablauf die Einstellungen `users`, `enrolments` (nie), `role_assignments`, `permissions`, `comments`, `userscompletion`, `logs`, `grade_histories` und `xapistate` ausdrücklich auf den sicheren Wert, unabhängig von den Vorgaben `restore_general_*` der Website; hat die Administration eine davon mit einem anderen Wert gesperrt, bricht die Erzeugung ab (QA-T0.1.0-007). Rollen-Overrides und Einschreibemethoden der Vorlage, etwa eine Selbsteinschreibung mit Schlüssel, kommen so nie in den neuen Kurs. Abschnitte, Aktivitäten, Abschlusseinstellungen und Kursbild kommen aus der Vorlage, Name, Kurzname und Beginn (heute) aus dem Formular; die Sichtbarkeit folgt der Vorgabe der Website für neue Kurse.
- **Synchron statt Ad-hoc-Aufgabe:** Vorlagen sind Kurse ohne Nutzerdaten; die Wiederherstellung dauert auf der Entwicklungs-Site etwa 0,7 Sekunden (Startvorlage Seminar). Die Person sieht den fertigen Kurs sofort mit der Bestätigung „Kurs aus der Vorlage … mit 8 Abschnitten und 12 Aktivitäten angelegt“. Eine Ad-hoc-Aufgabe hinge vom Cron-Intervall der Website ab und widerspräche AK1. `local_ltqtemplates_get_job_status` liefert deshalb für einen erzeugten Kurs sofort `done`.
- Scheitert die Wiederherstellung, wird der angelegte Kurs wieder gelöscht.
- `local_ltqtemplates_use` hält die Herkunft (Vorlage, Version, Kurs, Person, Zeit); Ereignis `course_created_from_template`.

## Startvorlagen (US-E05-002 AK3)

Fünf Startvorlagen, erzeugt mit `create_course()`, `course_update_section()` und `add_moduleinfo()` in einer verborgenen Kategorie „Startvorlagen“ (ID `ltq_starter_templates`) und veröffentlicht wie jede andere Vorlage, freigegeben für alle Kategorien. Texte in der Standardsprache der Website (Deutsch oder Englisch). Die Quellkurse bleiben verborgen erhalten, damit die Administration eine Startvorlage anpassen und als neue Version veröffentlichen kann.

| Vorlage | Abschnitte | Aktivitäten | Aufbau |
|---|---|---|---|
| Seminar mit Hausarbeit | 8 | 12 | Seminarplan mit Lernzielen, Themenwahl, Leitfaden und Selbsttest Zitieren, Exposé, Peer-Feedback, Referate, Diskussion, Hausarbeit mit Bewertungskriterien, Evaluation |
| Selbstlernkurs | 4 | 10 | drei Module mit Inhalt und wiederholbarem Selbsttest, Abschlusstest, Rückmeldung |
| Pflichtschulung | 3 | 6 | Begründung, Regeln, Wissenscheck, Praxisfälle, Abschlusstest mit Bestehensgrenze 80 Prozent (Abschluss bei Bestehen), Fragen und Feedback |
| Schulfach | 5 | 10 | Fahrplan, drei Unterrichtseinheiten mit Material, Hausaufgabe oder Übung, Projekt, Selbsteinschätzung |
| Blended Learning | 4 | 10 | Ablauf, Terminwahl, Online-Vorbereitung mit Test des Vorwissens, zwei Präsenztreffen, Online-Transfer mit Lerngruppen, Evaluation |

Ohne das Ankündigungsforum, das der Kern in jedem Kurs anlegt.

**Didaktische Begründung:** Jeder Abschnitt beginnt mit einem Lernziel („Ziel: …“). Formative Checks (Selbsttests, Abstimmungen, Peer-Feedback, Test des Vorwissens) liegen vor bewerteten Arbeiten und geben früh Rückmeldung. Jede Vorlage endet mit Feedback oder Selbsteinschätzung. Abschlussregeln machen den Fortschritt sichtbar (Ansicht für Material, Abgabe für Aufgaben, Abstimmungen und Feedback, Bestehen für den Pflichttest). Die Tests und Feedbacks enthalten noch keine Fragen, weil Fragen fachlich sind. Sie sind deshalb für Lernende verborgen (in den Quellkursen und damit in jedem erzeugten Kurs), und die Beschreibung jeder Startvorlage sagt den Lehrenden: „Tests und Feedbacks enthalten noch keine Fragen und sind für Lernende verborgen. Ergänzen Sie die Fragen und schalten Sie die Aktivitäten danach sichtbar.“ So sehen Lernende keinen leeren Test und keine Abschlussbedingung, die sie nicht erreichen können (QA-T0.1.0-003). Ob die Startvorlagen Beispielfragen erhalten sollen, entscheidet die Produktleitung (OP-7.T06).

**Barrierefreiheit:** Klare Sprache, Listen statt Layout-Tabellen, keine Überschriften in Zusammenfassungen (die Überschriftenfolge der Kursseite bleibt intakt), keine Bilder in Texten. Kursbild und Vorschaubild sind dekorativ (leerer Alternativtext). Kein Text enthält den Namen einer Aktivität der eigenen Vorlage, weil der Filter „Automatische Verlinkung von Aktivitätsnamen“ sonst einen Link im Fließtext erzeugt (axe-Regel `link-in-text-block`); ein PHPUnit-Test prüft das für beide Sprachen.

## Web Services (07, Abschnitt 6.2)

Alle Funktionen sind AJAX-fähig, prüfen `validate_context()`, die Rechte und das Flag (`featuredisabled`).

| Funktion | Typ | Rechte | Parameter | Rückgabe |
|---|---|---|---|---|
| `local_ltqtemplates_get_templates` | r | `use` und `moodle/course:create` (Kategorie) | `categoryid` (0 = alle Kategorien der Person) | Liste mit `id`, `uuid`, `idnumber`, `name`, `description`, `version`, `sections`, `activities`, `previewurl`, `previewalt`, `categoryids` |
| `local_ltqtemplates_create_course` | w | `use` und `moodle/course:create` (Kategorie), Freigabe der Vorlage | `templateid`, `categoryid`, `fullname`, `shortname` | `status` (`done`), `courseid`, `shortname`, `version`, `sections`, `activities` |
| `local_ltqtemplates_publish_template` | w | `manage` und `moodle/backup:backupcourse` (Kurs), `manage` in jeder freigegebenen bzw. geänderten Kategorie (System für 0) | `courseid`, `name`, `description`, `categoryids`, `includesub`, `status` (`published`, `draft`), `changelog` | `templateid`, `uuid`, `version`, `status` |
| `local_ltqtemplates_get_job_status` | r | Zugang zum Kurs, `use` in seiner Kategorie oder `moodle/course:update` | `courseid` | `status` (`done` oder `none`), `courseid`, `tpluuid`, `version`, `timecreated` |

Ein Entwurf darf ohne Kategorie veröffentlicht werden, eine freigegebene Vorlage braucht mindestens eine. Unbekannte und nicht zugängliche Kurse ergeben in `publish_template` und `get_job_status` dieselbe Meldung (`requireloginerror`, QA-T0.1.0-011). Das Vorschaubild pflegt nur das Formular. Fehlercodes der Komponente: `featuredisabled`, `templatenotavailable`, `noversion`, `restorefailed`, `backupfailed`, `idnumbertaken`; dazu die Ausnahmen des Kerns für Rechte, Kontext und ungültige Parameter.

## Ereignisse (07, Abschnitt 7.2)

Alle mit `\local_ltqconsole\event\documented`, `other` nur mit `tpluuid` und `version`:

| Ereignis | crud | Kontext | Wann |
|---|---|---|---|
| `template_published` | c | System | Vorlage wird freigegeben (neu oder wieder) |
| `template_version_created` | c | System | neue Version |
| `template_retired` | u | System | Vorlage wird zurückgezogen |
| `course_created_from_template` | c | Kurs | Kurs aus Vorlage erzeugt |

## Datenmodell

Wie 07, Abschnitt 4.7, mit drei Ergänzungen: `tpl.previewalt` (Alternativtext des Vorschaubilds, leer für dekorativ), `ver.sectioncount` und `ver.activitycount` (Umfang für die Auswahl ohne Abfrage je Vorlage) sowie `cat.categoryid = 0` für „Alle Kategorien“. Eindeutig: `tpl.uuid`, `tpl.idnumber`, `ver (tplid, version)`, `cat (tplid, categoryid)`, `use.courseid`.

Beobachter: Löschen des Quellkurses leert `sourcecourseid` (die Vorlage bleibt), Löschen eines erzeugten Kurses entfernt seine Herkunft, Löschen einer Kategorie ihre Freigaben, Löschen einer Person setzt ihre Kennung in allen Tabellen auf 0.

## Datenschutz

Privacy Provider nach Muster P2 (07, Abschnitt 5; 05, Abschnitt 9.3): `tpl.usermodified`, `ver.userid` (Systemkontext) und `use.userid` (Kontext des erzeugten Kurses), dazu der Verweis auf das Subsystem Dateien. Export je Kontext; Löschung setzt die Person auf 0, Vorlagen, Versionen und Herkunft bleiben. 07 sieht für `ver.userid` bei einer Löschanfrage ein Pseudonym vor; umgesetzt ist 0 wie für alle Kennungen des Plugins (OP-7.T04). Die Sicherungsdateien enthalten keine Nutzerdaten; sie und die Vorschaubilder tragen keine `userid` und keinen Autor (QA-T0.1.0-006). Wie jede Kurssicherung des Kerns können die Sicherungsdateien aber die Autorennamen enthalten, die Dateien und Fragen des Quellkurses tragen, und daraus erzeugte Kurse übernehmen sie wie beim Kurskopieren und Importieren des Kerns; der Privacy Provider nennt das in den Metadaten zu `core_files` (OP-7.T07). Keine Verhaltensdaten (ADR-0007).

Vorschaubilder liefert `local_ltqtemplates_pluginfile` nur an Personen, die die Vorlage verwenden (freigegeben für eine ihrer Zielkategorien) oder pflegen dürfen; Gäste, Entwürfe und Vorlagen fremder Kategorien erhalten kein Bild (QA-T0.1.0-005). Die Sicherungsdateien werden nie ausgeliefert.

## Leistung

Die Auswahl braucht eine feste Zahl von Abfragen, unabhängig von der Zahl der Vorlagen: Vorlagen mit aktueller Version (1), Freigaben (1), Vorschaubilder (1); Kategorien und Rechte kommen aus den Caches des Kerns. Gemessen im PHPUnit-Leistungstest mit 10 und 100 Vorlagen in 10 Kategorien: `available_templates()` 2 Abfragen, Formular mit Karten 7 bzw. 6, Web Service 7 bzw. 5.

## Abgrenzungen und offene Punkte

- **US-E05-001 AK3 (OP-7.T02):** Das Usability-Kriterium (5 Personen ohne Vorkenntnisse, Median unter 15 Minuten bis zum gefüllten Kurs) ist nicht automatisierbar. Aufgabenblatt, Messpunkte, Protokoll- und Auswertungsvorlage liegen in `docs/qa/usability/US-E05-001-ak3.md`; die Durchführung durch Menschen steht aus.
- **CI-Lauf (OP-7.T01):** Die Szenarien mit JavaScript laufen nur in der CI; ihr erster grüner Lauf steht aus.
- **Datenmodell 07 (OP-7.T04):** Ergänzungen der Tabellen, `get_job_status` mit Kurs-ID und 0 statt Pseudonym bei Löschanfragen.
- **Screen 05 (OP-7.T05):** Der Zustand „Leer“ der Kursseite mit Vorlagenwahl („Mit Vorlage beginnen“) und die Herkunftsangabe der Vorlage in der Auswahl („freigegeben vom Zentrum für Lehre“) fehlen. Der Leerzustand der Kursseite braucht einen Erweiterungspunkt der Kursseite (Theme-Override in `theme_ltq` oder `before_footer_html_generation` mit Prüfung auf leeren Kurs); umgesetzt sind die Einstiege in der Kategorie und im Formular „Neuen Kurs anlegen“ sowie der Zustand „Erfolg“ mit dem Umfang der eingefügten Inhalte (QA-T0.1.0-010).
- **Fragen in Startvorlagen (OP-7.T06):** siehe Startvorlagen.
- **Autorennamen in Sicherungen (OP-7.T07):** siehe Datenschutz.
- **Asynchrone Sicherung (OP-7.T08):** siehe Veröffentlichen.

## Grenzen

- Die Quellkurse der Startvorlagen und die Kategorie „Startvorlagen“ sind normale Kurse des Kerns. Die Deinstallation entfernt sie nicht, damit angepasste Startvorlagen nicht verloren gehen; die Administration kann sie löschen.
- Abschnittsvorlagen (Screen 05) und das Herkunftsfeld von `local_ltqcontent` sind nicht Teil von 0.1.0.
- Die Starttests und Feedbacks enthalten keine Fragen und sind für Lernende verborgen.
- Der Hook `core_course\hook\after_course_created` wird nicht abonniert: Die Vorlage wird im eigenen Ablauf direkt nach `create_course()` angewendet.

## Tests

- PHPUnit (`local_ltqtemplates_testsuite`): Veröffentlichen und Versionen, Freigaberecht je Kategorie, gesperrte Inhaltseinstellungen der Sicherung, Dateien ohne Personenbezug, Aufbewahrung der Versionen, Zugriff auf Vorschaubilder, sichere Einstellungen der Wiederherstellung, keine Nutzerdaten in der Sicherung, Kurs aus Vorlage (8 Abschnitte, 12 Aktivitäten, Abschlussregeln, Kursbild, keine Nutzerdaten), Kategorie-Freigaben und Rechte, Flag, Kurznamen, Startvorlagen in beiden Sprachen, Hinweis im Kursformular, Navigation, Web Services, Privacy, Beobachter, Installation und Deinstallation, Leistungstest mit Abfragezählung.
- Behat ohne JavaScript (`templates.feature`): Veröffentlichen mit Kategorierecht, Entwurf durch eine Managerin nur im Kurs, Kurs erstellen, neue Version, Rechte und direkte Aufrufe, Kursformular mit und ohne Flag, Bibliothek.
- Behat `@javascript @accessibility` (`accessibility.feature`): Formulare, Bibliothek, Hinweis, Tastaturbedienung, `theme_ltq` hell und dunkel, Kursseite und alle Aktivitäten der aus jeder Startvorlage erzeugten Kurse in Boost sowie in `theme_ltq` hell und dunkel (seit `theme_ltq` 0.1.3, OP-7.T03 erledigt; die Szenarien mit `theme_ltq` werden übersprungen, wenn das Theme nicht installiert ist).
