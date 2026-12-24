# Phase 7: Stand der Must-Stories

Stand: 2026-12-23 · Bezug: [Story-Liste](../phase-1/stories.csv), [Stand Phase 7](README.md), [Register offener Punkte](../offene-punkte/README.md)

Einordnung aller 177 Stories mit Priorität Must (alle Releases). Jede Story hat genau eine Einordnung. Zahlen und Rangfolge stehen am Ende.

## Lesart

| Einordnung | Bedeutung |
|---|---|
| gebaut (main) | Umsetzung auf `main` mit Fundstelle. Keine Abnahme: Die Akzeptanzkriterien (AK) wurden nicht einzeln geprüft. |
| in offenem PR (Zweig) | Die Umsetzung liegt nur in einem offenen Pull Request. |
| teilweise | Ein Teil ist vorhanden; die Spalte nennt, was fehlt oder offen ist. |
| Kern/Konfiguration | Moodle bringt die Funktion mit, gegebenenfalls mit Preset. |
| braucht Entscheidung | Ohne Entscheidung nicht weiter; die Spalte nennt Frage und Zuständige. |
| braucht Betrieb/Portal/SaaS | Liegt überwiegend außerhalb dieses Repositorys. |
| jetzt baubar | Nur Plugin, Skript oder Test; ohne Entscheidung, ohne externen Dienst, höchstens auf einem offenen Zweig. |

Fehlt bei einer umgesetzten Story nur eine Messung, ein manueller Test, ein Usability-Test oder eine externe Prüfung, bleibt sie gebaut und trägt einen Vermerk. Ist die Funktion schon auf `main` und ein PR ergänzt oder korrigiert nur einzelne AK, gilt "teilweise".

Grundlage sind `origin/main` und die Zweige der offenen Pull Requests, durchsucht vor allem nach Story-IDs und Dateinamen. Es wurde kein Test ausgeführt. Die Commits vieler offener Zweige vermerken selbst, dass PHPUnit, Behat oder die CI nicht gelaufen sind. "Nicht belegt" und "nicht gefunden" bedeuten: gesucht, aber kein Nachweis gefunden.

## Einordnung je Story

### E01

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E01-001 | Gebrandete, barrierefreie Login-Seite | teilweise | `moodle/theme/ltq/templates/theme_boost/login.mustache`. Fehlt: Hintergrundbild (AK1; das Theme zeigt stattdessen eine Markenfläche). AK2 bis AK4 nicht gegen AK geprüft |
| US-E01-002 | Single Sign-on als Hauptweg | teilweise | `moodle/local/ltqsso/classes/form/oidc_form.php`. Fehlt: SSO-Schaltfläche oberhalb des lokalen Logins (AK1) und Meldung bei IdP-Ausfall (AK4), OP-7.S06; Abweichungen AK2 und AK3 offen (OP-7.S09, S11) |
| US-E01-003 | Passwort zurücksetzen ohne Hürden | Kern/Konfiguration | Kern: „Passwort vergessen“ und Passwortrichtlinie. Kein Preset auf main setzt die Gültigkeit von 30 Minuten (AK1); gebrandete E-Mail nicht geprüft |
| US-E01-004 | Einwilligungen bei der Selbstregistrierung | Kern/Konfiguration | `moodle/admin/tool/ltqpresets/presets/self-registration-consent.json`. Kern: auth_email und tool_policy, mit diesem Preset; nicht gegen AK geprüft |
| US-E01-005 | Einführungstour beim ersten Login | jetzt baubar | Kern tool_usertours ist vorhanden; Touren je Rolle fehlen. Das Preset-Format trägt keine Touren, der Import muss im Plugin geschehen; tool_ltqpresets wird in PR 40 geändert |

### E02

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E02-001 | „Als Nächstes“ auf dem Dashboard | gebaut (main) | `moodle/blocks/ltqnext/classes/external/get_items.php`. nicht gegen AK geprüft |
| US-E02-002 | Fristen der nächsten 7 Tage | braucht Entscheidung | Offen (OP-7.V02): AK3 braucht das Dashboard-Layout (R2), block_timeline ist ab 5.3 eine React-Oberfläche; Vorziehen und Weg entscheiden Produktleitung und Architektur |
| US-E02-003 | Kursübersicht mit Fortschritt | gebaut (main) | `moodle/theme/ltq/templates/block_myoverview/view-cards.mustache`. Filter und Suche aus dem Kern; nicht gegen AK geprüft |
| US-E02-004 | Flache Primärnavigation | teilweise | `moodle/theme/ltq/classes/local/primary_navigation.php`. Offen: aria-current ohne JavaScript (AK3, OP-7.W03); übrige AK nicht geprüft |
| US-E02-006 | Lehrenden-Dashboard mit offenen Bewertungen | teilweise | `moodle/blocks/ltqgrading/classes/external/get_items.php`. Offen: Bewertung in 1 Klick für Foren (AK2, OP-7.G02) |
| US-E02-009 | Konsistente Orientierung und Sprunglinks | teilweise | `moodle/theme/ltq/templates/core/skip_links.mustache`. Offen: Seitentitel nach Muster (AK2, OP-7.V14) |

### E03

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E03-001 | Kursstart mit „Weiter lernen“ | gebaut (main) | `moodle/theme/ltq/classes/local/course_header.php`. nicht gegen AK geprüft |
| US-E03-002 | Einklappbare Abschnitte mit gemerktem Zustand | gebaut (main) | `moodle/theme/ltq/classes/local/course_sections.php`. nicht gegen AK geprüft |
| US-E03-003 | Aktivitätsabschluss verständlich anzeigen | gebaut (main) | `moodle/theme/ltq/templates/core_courseformat/local/content/cm/completion.mustache`. nicht gegen AK geprüft |
| US-E03-005 | H5P-Inhalte responsiv und barrierefrei | Kern/Konfiguration | Kern: mod_h5pactivity. Freigabe der Inhaltstypen im Preset (AK2) ist nicht belegt |
| US-E03-006 | SCORM-Pakete abspielen und fortsetzen | Kern/Konfiguration | Kern: mod_scorm. Fokusansicht (AK3) ist nicht belegt |
| US-E03-007 | Verständliche Zugangsvoraussetzungen | teilweise | `moodle/theme/ltq/templates/core_courseformat/local/content/cm/availability.mustache`. Offen: Wortlaut des Satzes mit Link (AK1, OP-7.T11) |
| US-E03-009 | Vor und zurück zwischen Aktivitäten | gebaut (main) | `moodle/theme/ltq/templates/core_course/activity_navigation.mustache`. nicht gegen AK geprüft |

### E04

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E04-001 | Vollständig responsive Oberfläche | gebaut (main) | `moodle/theme/ltq/scss/ltq/_responsive.scss`. Messung LCP offen (AK3, OP-7.V03); nicht gegen AK geprüft |
| US-E04-002 | Ausreichend große Bedienelemente | gebaut (main) | `moodle/theme/ltq/classes/local/primary_actions.php`. nicht gegen AK geprüft |
| US-E04-003 | Branding der offiziellen Moodle-App | jetzt baubar | R1.5. Kein Stylesheet für die Moodle-App vorhanden (OP-7.V11); Sichtprüfung braucht die App |
| US-E04-011 | Kernfunktionen der Lernenden in der App | teilweise | `moodle/local/ltqfeedback/db/mobile.php`. Mein Feedback in der App vorhanden. Fehlt: Block „Als Nächstes“ in der App (AK1; block_ltqnext hat keine db/mobile.php) |

### E05

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E05-001 | Kurs aus Vorlage erstellen | gebaut (main) | `moodle/local/ltqtemplates/classes/event/course_created_from_template.php`. Usability-Test AK3 offen (OP-7.T02); nicht gegen AK geprüft |
| US-E05-002 | Vorlagenbibliothek pflegen | teilweise | `moodle/local/ltqtemplates/classes/local/access.php`. Offen: Rechteprüfung bei Freigaben (AK4), Korrektur in PR 45 (Zweig fix/vorlagen-rechte-bei-freigaben) |
| US-E05-003 | Aktivitäten schnell hinzufügen | gebaut (main) | `moodle/theme/ltq/templates/core_courseformat/local/activitychooser/item.mustache`. Dialog und Suche aus dem Kern; nicht gegen AK geprüft |
| US-E05-004 | Direkt auf der Kursseite bearbeiten | gebaut (main) | `moodle/theme/ltq/scss/ltq/_editor.scss`. Bearbeiten auf der Kursseite aus dem Kern; nicht gegen AK geprüft |
| US-E05-005 | Umsortieren per Maus und Tastatur | gebaut (main) | `moodle/theme/ltq/amd/src/course_editor.js`. Verschieben aus dem Kern mit Ansage aus dem Theme; nicht gegen AK geprüft |
| US-E05-006 | Barrierefreiheitsprüfung beim Schreiben | teilweise | `moodle/lib/editor/tiny/plugins/ltqa11yhint/amd/src/rules.js`. Offen: dauerhaft sichtbarer Hinweis (AK3, OP-7.H05) |

### E06

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E06-001 | Abgabe in höchstens 3 Klicks bewerten | gebaut (main) | `moodle/theme/ltq/templates/mod_assign/grading_actions.mustache`. Nachweis AK2 mit PDF nur eingeschränkt (OP-7.W02); nicht gegen AK geprüft |
| US-E06-003 | Bewertungsraster mit Vorlagen | gebaut (main) | `moodle/local/ltqassessment/classes/local/presets/form_integration.php`. nicht gegen AK geprüft |
| US-E06-005 | Formative Selbsttests mit sofortigem Feedback | teilweise | `moodle/local/ltqassessment/classes/local/presets/form_integration.php`. Fehlt: Eintrag „Selbsttest“ in der Aktivitätsauswahl (AK1, OP-7.A02, braucht Risikoakzeptanz) |
| US-E06-007 | Mein Feedback an einem Ort | gebaut (main) | `moodle/local/ltqfeedback/classes/external/get_my_feedback.php`. nicht gegen AK geprüft |
| US-E06-009 | Bewertungsfortschritt sichtbar | teilweise | `moodle/theme/ltq/classes/local/assign_progress.php`. Offen: Filter „verspätet“ (AK2, OP-7.V15) |
| US-E06-015 | Assistent für Notenschema und Gewichtung | gebaut (main) | `moodle/local/ltqassessment/classes/event/gradescheme_applied.php`. nicht gegen AK geprüft |
| US-E06-016 | Prüfungsmodus mit Sitzungsschutz und sichtbarer Speicherung | teilweise | `moodle/local/ltqexam/classes/local/session_guard.php`. Offen: Abweichung AK4 beim Protokoll (OP-7.E02, braucht Risikoakzeptanz) |
| US-E06-017 | Eindeutiger Abgabestatus mit Eingangsbestätigung | teilweise | `moodle/theme/ltq/classes/local/assign_status.php`. Fehlt: Status auf Kursseite und Fristenübersicht (AK1, OP-7.V04); Wortlaut AK3 (OP-7.V16) |

### E07

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E07-003 | Lernpfad im Kurs sichtbar | jetzt baubar | R1.5. Keine Darstellung des Lernpfads vorhanden (OP-7.V10) |
| US-E07-004 | Lernpfad per Assistent konfigurieren | in offenem PR (Zweig) | Zweig `phase-7-inkrement-26-ltqpaths`, PR 33: `moodle/local/ltqpaths/classes/local/sequencer.php`. nicht gegen AK geprüft |
| US-E07-005 | Programme über mehrere Kurse | braucht Entscheidung | Ergebnis des Spikes zu tool_muprog (OP-5.DA-04), Architektur |

### E08

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E08-001 | Badges automatisch bei Abschluss vergeben | Kern/Konfiguration | Kern: core_badges. Standardbild aus dem Preset (AK3) ist nicht belegt |
| US-E08-002 | Zertifikat als PDF mit Prüfcode | braucht Entscheidung | Wahl der PDF-Bibliothek für local_ltqpdfua und Aufnahme des Drittplugins mod_customcert mit Auflagen (OP-2.05), Architektur und Produktleitung |
| US-E08-005 | Persönlicher Fortschritt statt Vergleich | jetzt baubar | R1.5. Meilensteine und eigenes Zieldatum fehlen (OP-7.V05) |

### E09

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E09-001 | Online-Sitzung mit BigBlueButton | Kern/Konfiguration | Kern: mod_bigbluebuttonbn; Server siehe US-E09-002 |
| US-E09-002 | BigBlueButton-Server in der EU bereitstellen | braucht Betrieb/Portal/SaaS | BigBlueButton-Server in der EU, ltq-operator |
| US-E09-003 | Termine im eigenen Kalender abonnieren | in offenem PR (Zweig) | Zweig `phase-7-inkrement-22-ltqcalendar`, PR 28: `moodle/local/ltqcalendar/classes/local/feed.php`. nicht gegen AK geprüft |
| US-E09-005 | Ankündigungen an alle Kursteilnehmenden | jetzt baubar | R1.5. Schaltfläche und Hinweis im Kurs-Header fehlen (OP-7.V09) |

### E10

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E10-001 | Berichtsvorlagen im Report Builder | in offenem PR (Zweig) | Zweig `phase-7-inkrement-28-ltqreports`, PR 35: `moodle/local/ltqreports/classes/local/creator.php`. nicht gegen AK geprüft |
| US-E10-002 | Kursfortschritt für Lehrende | in offenem PR (Zweig) | Zweig `phase-7-inkrement-23-ltqprogress`, PR 30: `moodle/report/ltqprogress/classes/local/collector.php`. nicht gegen AK geprüft |
| US-E10-003 | Team-Sicht für Führungskräfte | teilweise | `moodle/local/ltqteamview/classes/external/get_team_status.php`. Fehlt: Block auf dem Dashboard (AK1, AK5; Entscheidung D1, OP-7.Z03, Produktleitung) |
| US-E10-004 | Datenschutzkonforme Aggregation mit Mindestgruppengröße | teilweise | `moodle/local/ltqcompliance/classes/local/report.php`. Unterdrückung nur in der Compliance-Matrix. Fehlt: Berichte des Report Builders (AK2) und Schutz vor Differenzabfragen (AK3) |
| US-E10-005 | Offener Export und Berichts-API | Kern/Konfiguration | Kern: Report Builder (Export, core_reportbuilder_retrieve_report). Ein Exportprotokoll (AK3) fehlt in der Suite; Protokollierung im Kern nicht geprüft |
| US-E10-011 | Lernanalytics des Moodle-Kerns im Standard abgeschaltet | teilweise | `moodle/admin/tool/ltqpresets/presets/sovereign.json`. Preset schaltet die Analytics ab. Fehlt: erzwungene Konfiguration (AK2, Betrieb) und Upgrade-Test (AK3) |

### E11

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E11-001 | Regelbasierte Zuweisung nach Rolle und Abteilung | gebaut (main) | `moodle/local/ltqcompliance/classes/external/preview_rule.php`. nicht gegen AK geprüft |
| US-E11-002 | Fristen je Zuweisung | gebaut (main) | `moodle/local/ltqcompliance/classes/local/assignment.php`. nicht gegen AK geprüft |
| US-E11-003 | Wiederholungszyklen und Rezertifizierung | gebaut (main) | `moodle/local/ltqcompliance/classes/local/assignment.php`. nicht gegen AK geprüft |
| US-E11-004 | Erinnerungen an Lernende | gebaut (main) | `moodle/local/ltqcompliance/classes/local/notifier.php`. nicht gegen AK geprüft |
| US-E11-005 | Eskalation an Führungskraft | gebaut (main) | `moodle/local/ltqcompliance/classes/external/save_rule.php`. Freigabe durch Betriebsrat und Datenschutz offen (OP-7.K05); nicht gegen AK geprüft |
| US-E11-006 | Team-Compliance-Status | gebaut (main) | `moodle/local/ltqcompliance/classes/event/team_access_denied.php`. Freigabe wie US-E11-005; nicht gegen AK geprüft |
| US-E11-007 | Gültigkeitsdatum auf Pflichtschulungszertifikaten | teilweise | `moodle/local/ltqcompliance/classes/api.php`. Nur Schnittstelle get_validity(). Fehlt: Zertifikat mit Gültig-bis (AK1 bis AK3, OP-7.K02, hängt an US-E08-002) |

### E25

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E25-001 | Prüferrolle mit befristetem Lesezugriff | in offenem PR (Zweig) | Zweig `phase-7-inkrement-27-ltqaudit-pruefer`, PR 34: `moodle/local/ltqaudit/classes/local/auditors.php`. nicht gegen AK geprüft |
| US-E25-002 | Stichtagsbericht Schulungsnachweise | teilweise | `moodle/local/ltqcompliance/classes/local/report.php`. Compliance-Matrix zum Stichtag vorhanden. Fehlt: Prüferbericht je Zuweisung mit Kopfangaben und Änderungskennzeichen (AK1 bis AK5) |
| US-E25-003 | Änderungsprotokoll der Konfiguration | in offenem PR (Zweig) | Zweig `phase-7-inkrement-29-ltqaudit-aenderungsprotokoll`, PR 36: `moodle/local/ltqaudit/classes/local/changelog.php`. Basis ist PR 34; nicht gegen AK geprüft |
| US-E25-004 | Datenschutznachweise | jetzt baubar | R1.5. Kein Bericht zu Datenschutzanfragen, Richtlinienversionen und Privacy Providern in local_ltqaudit |

### E26

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E26-001 | Separates Paket, standardmäßig aus | braucht Entscheidung | Vorziehen des KI-Pakets (laut Reihenfolge zuletzt), Auftraggeber |
| US-E26-002 | Feingranulare Aktivierung | braucht Entscheidung | wie US-E26-001 |
| US-E26-003 | Provider-Wahl mit EU-Voreinstellung | braucht Entscheidung | wie US-E26-001; zusätzlich Provider-Dienst außerhalb des Repositorys |
| US-E26-004 | Datenminimierung und kein Training | braucht Entscheidung | wie US-E26-001; zusätzlich AV-Vertrag und Provider |
| US-E26-005 | Audit-Log jeder KI-Nutzung | braucht Entscheidung | wie US-E26-001 |
| US-E26-006 | Kosten- und Nutzungslimits pro Mandant | braucht Entscheidung | wie US-E26-001 |
| US-E26-007 | Kennzeichnung KI-generierter Inhalte | braucht Entscheidung | wie US-E26-001 |
| US-E26-008 | Menschliche Freigabe bei Personenauswirkung | braucht Entscheidung | wie US-E26-001 |
| US-E26-009 | Rückstandsfreie Abschaltung und Deinstallation | braucht Entscheidung | wie US-E26-001 |

### E28

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E28-001 | Neutrale Ausgabe-Hooks im Theme | teilweise | `moodle/theme/ltq/classes/hook/slot_content.php`. Ausgabepunkte nur für Startseite und Login. Fehlt: Punkt auf der Kursseite nach der Abschnittsliste (AK1, OP-7.C02) |
| US-E28-002 | Ereignisse für alle Eigenentwicklungen | teilweise | `moodle/local/ltqconsole/classes/event/documented.php`. Ereignisse mit Kataloginformationen vorhanden. Fehlt: abrufbarer Katalog (AK2) und Vertragstest mit Abkündigung (AK3) |
| US-E28-003 | Lesende Web Services für Kursstruktur und Inhalte | gebaut (main) | `moodle/local/ltqcontent/classes/external/get_course_structure.php`. nicht gegen AK geprüft |
| US-E28-004 | Feldfilter und Datenminimierung in Schnittstellen | gebaut (main) | `moodle/local/ltqcontent/classes/api/fieldprofile.php`. nicht gegen AK geprüft |
| US-E28-008 | Registrierbare Datenquellen für Berichte | jetzt baubar | R1.5. Keine Registrierung von Datenquellen in local_ltqaudit |
| US-E28-011 | Dokumentation und Vertragstests der Erweiterungspunkte | jetzt baubar | Keine Dokumentation der Erweiterungspunkte mit Beispiel-Plugin und keine gemeinsamen Vertragstests |

### E12

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E12-001 | Design Tokens als Grundlage aller Komponenten | teilweise | `moodle/theme/ltq/tokens/ltq.tokens.json`. Fehlt: Stylelint-Regel gegen Hex-Werte (AK1) und Screenshot-Vergleich (AK3) |
| US-E12-003 | Light- und Dark-Modus | gebaut (main) | `moodle/theme/ltq/classes/local/colour_mode.php`. nicht gegen AK geprüft |
| US-E12-006 | Seitenlayouts für Kernseiten | teilweise | `moodle/theme/ltq/config.php`. Layouts von Boost geerbt. Fehlt: Fokusansicht (AK3) und Lighthouse-Nachweis (AK4) |
| US-E12-007 | Starter-Sites für fünf Kernzielgruppen | gebaut (main) | `moodle/local/ltqbuilder/classes/local/starter/installer.php`. Lighthouse nicht gemessen (OP-7.B08); nicht gegen AK geprüft |
| US-E12-009 | Performance-Budgets für CSS und JavaScript | teilweise | `moodle/local/ltqbuilder/classes/local/checks/rules/r11_budget.php`. Nur Seitenbudget im Builder. Fehlt: CSS- und JavaScript-Budget in der CI (AK1) und Messung (AK2) |
| US-E12-010 | Versionskompatibilität über Feature Detection | teilweise | `moodle/theme/ltq/classes/local/compat.php`. Kompatibilitätsschicht vorhanden. Fehlt: statische Prüfung in der CI (AK1, AK5) |
| US-E12-015 | SCSS- und Token-Validierung mit sicherem Fallback vor dem Kompilieren | gebaut (main) | `moodle/theme/ltq/classes/local/scss_validator.php`. nicht gegen AK geprüft |

### E13

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E13-001 | Startseite visuell gestalten | gebaut (main) | `moodle/local/ltqbuilder/classes/local/render/page_html.php`. nicht gegen AK geprüft |
| US-E13-002 | Blockbibliothek | gebaut (main) | `moodle/local/ltqbuilder/classes/block/base.php`. nicht gegen AK geprüft |
| US-E13-007 | Revisionen und Wiederherstellung | gebaut (main) | `moodle/local/ltqbuilder/classes/event/revision_created.php`. nicht gegen AK geprüft |
| US-E13-008 | Rollenrechte im Builder | gebaut (main) | `moodle/local/ltqbuilder/db/access.php`. nicht gegen AK geprüft |
| US-E13-009 | Barrierefreiheit durch den Builder erzwingen | gebaut (main) | `moodle/local/ltqbuilder/classes/local/checks/result.php`. nicht gegen AK geprüft |
| US-E13-011 | Builder vollständig per Tastatur und Screenreader bedienbar | gebaut (main) | `moodle/local/ltqbuilder/amd/src/editor.js`. Manueller Test mit NVDA und VoiceOver offen (AK3); nicht gegen AK geprüft |

### E14

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E14-001 | Setup-Assistent für die Ersteinrichtung | jetzt baubar | Kein Setup-Assistent in local_ltqconsole. Von main aus baubar, PR 37 und 38 sind nicht Voraussetzung (Konflikte in version.php und settings.php möglich); Usability-Test (AK2) danach |
| US-E14-002 | Durchsuchbare Einstellungen | in offenem PR (Zweig) | Zweig `phase-7-inkrement-30-ltqconsole-einstellungssuche`, PR 37: `moodle/local/ltqconsole/classes/local/settings_search.php`. AK1 nicht abgenommen, AK3 nicht gemessen (OP-7.N30-02, N30-03) |
| US-E14-003 | Einstellungen mit progressive Disclosure | in offenem PR (Zweig) | Zweig `phase-7-inkrement-31-ltqconsole-aufgabenbereiche`, PR 38: `moodle/local/ltqconsole/classes/local/settings_areas.php`. Basis ist PR 37; Zuordnung der Bereiche unbestätigt (OP-7.N31-02) |
| US-E14-004 | Feature-Flags pro Instanz | gebaut (main) | `moodle/local/ltqconsole/classes/api/features.php`. nicht gegen AK geprüft |
| US-E14-005 | Deaktivieren ohne Datenverlust | gebaut (main) | `moodle/local/ltqconsole/index.php`. Bestätigung mit Datensatzzahl vorhanden; nicht gegen AK geprüft |
| US-E14-007 | Presets als JSON exportieren und importieren | teilweise | `moodle/admin/tool/ltqpresets/classes/local/engine.php`. Fehlt: Builder-Seiten und Design-Tokens im Preset (AK1, OP-7.P04) |
| US-E14-009 | Saubere Deinstallation | teilweise | `moodle/local/ltqconsole/classes/api/lifecycle.php`. Deinstallationsregeln je Plugin vorhanden. Datenexport und Datensatzzahl im Deinstallationsdialog (AK2) nicht belegt |

### E15

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E15-001 | Logo, Favicon und Markenfarben | teilweise | `moodle/theme/ltq/classes/admin/setting_brandcolour.php`. Logo, Farbe und Alternativtext vorhanden. Eigene Anpassung der E-Mails (AK1) nicht gefunden; Favicon nur über den Kern |
| US-E15-002 | Schriften lokal einbinden | teilweise | `moodle/theme/ltq/settings.php`. Nur mitgelieferte Schriften. Fehlt: Hochladen einer WOFF2-Datei mit Budgetprüfung (AK2) |
| US-E15-004 | Login-Seite branden | teilweise | `moodle/theme/ltq/templates/theme_boost/login.mustache`. Fehlt: Hintergrundbild in WebP mit drei Größen (AK1, AK2) |
| US-E15-013 | Markenrechtskonforme Produkt-, Paket- und Instanznamen | braucht Betrieb/Portal/SaaS | Portal (Namensprüfung der Kunden, AK2); das Prüfskript für AK1 wäre hier baubar, ltq-ci |

### E17

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E17-001 | LTI 1.3 als Tool und Plattform | Kern/Konfiguration | Kern: mod_lti, enrol_lti. Kein Preset auf main; Referenztest (AK3) nicht belegt |
| US-E17-002 | SCORM-Pakete abspielen und auswerten | Kern/Konfiguration | Kern: mod_scorm. Referenzpakete (AK1) nicht belegt |
| US-E17-003 | H5P-Inhalte erstellen und nutzen | Kern/Konfiguration | Kern: mod_h5pactivity, core_contentbank. Kuratierte Liste (AK3) nicht belegt |
| US-E17-008 | BigBlueButton-Anbindung in der Integrationsübersicht nachweisen | braucht Betrieb/Portal/SaaS | Server in DE/EU und Integrationsübersicht der SaaS |
| US-E17-011 | Dokumentierte Web Services | teilweise | `moodle/admin/tool/ltqapidocs/classes/local/openapi.php`. Offen: Modul-aus-Meldung in local_ltqexam und save_fieldprofile (AK4, OP-7.D04, D07), Protokoll abgelehnter Aufrufe (AK2, D05), Versionierung (AK3, PR 53) |

### E16

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E16-001 | Single Sign-on über SAML2 | teilweise | `moodle/local/ltqsso/classes/event/configuration_updated.php`. Hängt am Drittplugin auth_saml2; Gruppe zu Kohorte (AK2) und Prüfung der Einstellungsnamen offen (OP-7.S03) |
| US-E16-002 | Single Sign-on über OpenID Connect | teilweise | `moodle/local/ltqsso/classes/form/oidc_form.php`. Fehlt im Kern: PKCE, nonce, Signaturprüfung (AK2) und Abmeldung beim Anbieter (AK3), OP-7.S02 |
| US-E16-004 | Selbstregistrierung mit Double-Opt-in und Domain-Regeln | teilweise | `moodle/admin/tool/ltqpresets/presets/self-registration-consent.json`. Preset für die Registrierung vorhanden. Link 24 Stunden (AK1) in PR 40; Ratenbegrenzung und Feldumfang (AK3, AK5) nicht per Konfiguration erfüllbar (OP-7.N33-02) |
| US-E16-006 | Mehr-Faktor-Authentifizierung für privilegierte Rollen | teilweise | `moodle/admin/tool/mfa/factor/ltqrecovery/classes/event/code_used.php`. Wiederherstellungscodes vorhanden. Fehlt: erzwungene MFA im Preset (AK1, OP-7.P08) und Auswertung der IdP-MFA (AK3, OP-7.S04) |
| US-E16-012 | Altersgrenze für die digitale Einwilligung | teilweise | `moodle/admin/tool/ltqpresets/presets/youth-protection.json`. Preset schaltet die Altersprüfung ein. Nachweis in PR 40; AK1 gegen die Starter-Site Schule offen (OP-7.N33-01) |
| US-E16-014 | Führungsbeziehung aus der Nutzerquelle übernehmen | gebaut (main) | `moodle/local/ltqteamview/classes/local/importer.php`. nicht gegen AK geprüft |

### E18

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E18-001 | WCAG 2.2 AA im Theme | gebaut (main) | `moodle/theme/ltq/tests/behat/accessibility.feature`. Lighthouse (AK2) und externe BITV-Prüfung (AK4) offen; nicht gegen AK geprüft |
| US-E18-002 | Vollständige Tastaturbedienung | gebaut (main) | `moodle/theme/ltq/tests/behat/primary_navigation.feature`. Bedienung überwiegend aus Boost; nicht gegen AK geprüft |
| US-E18-003 | Screenreader-Kompatibilität | gebaut (main) | `moodle/theme/ltq/templates/core/full_header.mustache`. Manuelle Prüfung mit Screenreadern (AK1) nicht belegt; nicht gegen AK geprüft |
| US-E18-004 | Zoom 400 % und Reflow | gebaut (main) | `moodle/theme/ltq/scss/ltq/_responsive.scss`. Textabstände (AK2) nicht belegt; nicht gegen AK geprüft |
| US-E18-005 | Generierbare Barrierefreiheitserklärung | teilweise | `moodle/local/ltqa11y/classes/event/statement_published.php`. Offen: Prüfbericht des Releases (AK1, OP-7.Y04), Selbstmeldung des Themes (AK2, Y06) |
| US-E18-010 | Barrierefreiheitstests für jedes Plugin in CI | teilweise | `.github/workflows/moodle-ci.yml`. Behat je Plugin in der CI. Tastaturszenario nicht in jedem Plugin gefunden (AK2); AK3 und AK4 nicht belegt |

### E19

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E19-001 | OWASP ASVS Level 2 als Abnahmekriterium | braucht Entscheidung | Bewertung je ASVS-Kontrolle durch eine benannte Security-Prüferin, Produktleitung; PDF im Portal (AK3) |
| US-E19-002 | Content Security Policy ohne Inline-Skripte im Eigencode | teilweise | `moodle/theme/ltq/classes/local/hook_callbacks.php`. Fehlt: CI-Linter gegen Inline-Skripte (AK1); CSP-Header und Report-Endpunkt sind Betrieb (AK2, AK3) |
| US-E19-003 | sesskey und Capability-Prüfung in allen Plugins | teilweise | `moodle/local/ltqteamview/tests/external/external_test.php`. Vollständiger Nachweis je Endpunkt (AK1, AK2) und statische DML-Prüfung (AK3) nicht belegt; PR 46 ergänzt die Team-Sicht |
| US-E19-004 | security.txt und Responsible Disclosure | braucht Betrieb/Portal/SaaS | security.txt und Meldeprozess auf der Plattform, ltq-advisories |
| US-E19-005 | Kontinuierliche Schwachstellenscans | in offenem PR (Zweig) | Zweig `ci/gestufte-test-pipeline`, PR 29: `.github/workflows/security.yml`. Tägliche Scans der Produktions-Images (AK2) sind Betrieb |
| US-E19-006 | Privacy Provider in jedem Plugin | teilweise | `moodle/local/ltqconsole/classes/privacy/provider.php`. Privacy Provider auf main. Fehlt: Prüfung in der CI (AK1, PR 29, Zweig ci/gestufte-test-pipeline); Export und Löschung (AK2, AK3) nicht geprüft |
| US-E19-007 | Keine externen CDNs, Fonts und Tracker | teilweise | `moodle/admin/tool/ltqpresets/presets/sovereign.json`. Fehlt: Prüfung der Kernseiten auf externe Anfragen (AK1); lokale MathJax-Quelle (AK3, OP-7.P05) |
| US-E19-008 | Mandantentrennung und Verschlüsselung | braucht Betrieb/Portal/SaaS | Mandantentrennung und Verschlüsselung, ltq-operator |
| US-E19-009 | AVV und TOM im Kundenportal | braucht Betrieb/Portal/SaaS | AVV und TOM im Portal |
| US-E19-013 | Security-Review vor jedem Release | braucht Entscheidung | Benannte Security-Reviewerin und Branch-Regel (AK1, AK3), Produktleitung |
| US-E19-014 | Kern-KI ohne KI-Paket deaktiviert und gesperrt | teilweise | `moodle/admin/tool/ltqpresets/classes/local/restrictions.php`. Kern-KI in Presets nur abschaltbar. Fehlt: Betriebsprüfung (AK5, PR 39, Zweig phase-7-inkrement-32-ltqmetrics-kern-ki), erzwungene Konfiguration (AK2, Betrieb), Rollenpreset (AK4) |
| US-E19-015 | Personenbezogene Auswertungen erst nach dokumentierter Freigabe | gebaut (main) | `moodle/local/ltqconsole/classes/persistent/approval.php`. Rangliste existiert nicht; Prüfung durch Betriebsrat und Datenschutz offen; nicht gegen AK geprüft |

### E20

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E20-001 | Vollexport der Instanz per Self-Service | teilweise | `moodle/admin/tool/ltqexport/classes/local/cli/manifest_command.php`. Nur Manifest und Downloadregeln. Fehlt: Vollexport mit Datenbank und moodledata (AK1, AK3, OP-7.X03, Betrieb) |
| US-E20-002 | Massenexport von Kursen als Moodle-Backup | teilweise | `moodle/admin/tool/ltqexport/classes/local/exporter.php`. Offen: Recht für Kursautorinnen (OP-7.X08) und Protokoll übersprungener Elemente (AK3, OP-7.X09) |
| US-E20-005 | Betreiberwechsel mit getestetem Exit-Pfad | braucht Betrieb/Portal/SaaS | Exit-Handbuch und Exit-Test, ltq-docs, ltq-operator |
| US-E20-008 | Löschung nach Vertragsende mit Löschprotokoll | braucht Betrieb/Portal/SaaS | Löschung nach Vertragsende, ltq-operator |
| US-E20-011 | Plugin-Mapping bei Migration einer bestehenden Moodle-Instanz | braucht Betrieb/Portal/SaaS | Vorabanalyse im Portal, Migrationsjob, Mapping in ltq-distribution |

### E21

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E21-001 | Self-Service-Bestellung | braucht Betrieb/Portal/SaaS | Portal |
| US-E21-002 | Testphase ohne Zahlungsdaten | braucht Betrieb/Portal/SaaS | Portal |
| US-E21-003 | Automatische Provisionierung in unter 10 Minuten | braucht Betrieb/Portal/SaaS | ltq-operator |
| US-E21-004 | Subdomain mit automatischem TLS | braucht Betrieb/Portal/SaaS | Plattform-Grundlage |
| US-E21-005 | Eigene Domain mit Validierung | braucht Betrieb/Portal/SaaS | Portal, ltq-operator |
| US-E21-006 | Übergabe an den Setup-Assistenten | braucht Betrieb/Portal/SaaS | Provisionierung mit Einmal-Link; Vorbelegung setzt US-E14-001 voraus |

### E22

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E22-001 | Paketdefinition über Feature-Flags | teilweise | `moodle/local/ltqconsole/classes/api/features.php`. Paketsperre und Paket-Presets vorhanden. Fehlt: versionierter Paketkatalog (AK1, SaaS) und Kennzeichnung „im Paket enthalten“ (AK2) |
| US-E22-002 | Limits mit Warnstufen durchsetzen | teilweise | `moodle/local/ltqplatform/classes/event/limit_reached.php`. Warnstufen vorhanden. Offen: Anlegen bei 100 % verhindern (AK2, OP-7.L03, Risikoakzeptanz) |
| US-E22-003 | Upgrade sofort und ohne Unterbrechung | braucht Betrieb/Portal/SaaS | Portal, Billing-Adapter |
| US-E22-004 | Downgrade ohne Datenverlust | teilweise | `moodle/local/ltqconsole/classes/api/lifecycle.php`. Daten bleiben beim Abschalten erhalten. Fehlt: Vorschau und Ablauf im Portal (AK1, AK3) |
| US-E22-005 | Abrechnung mit Rechnungen im Portal | braucht Betrieb/Portal/SaaS | Billing-Adapter, Portal |
| US-E22-007 | Zahlung über EU-Zahlungsanbieter | braucht Betrieb/Portal/SaaS | Zahlungsanbieter, Billing-Adapter |

### E23

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E23-001 | Monitoring und Alarmierung | teilweise | `moodle/admin/tool/ltqmetrics/classes/local/collectors/cron.php`. Metriken vorhanden. Fehlt: Monitoring und Alarmierung der Plattform (AK1 bis AK4) |
| US-E23-002 | Backups mit definiertem RPO und RTO | braucht Betrieb/Portal/SaaS | Backup der Plattform |
| US-E23-003 | Automatisierter Restore-Test | braucht Betrieb/Portal/SaaS | Restore-Test der Plattform |
| US-E23-004 | Gestaffelte Update-Wellen | braucht Betrieb/Portal/SaaS | ltq-operator |
| US-E23-005 | Automatischer Rollback | braucht Betrieb/Portal/SaaS | ltq-operator |
| US-E23-010 | Automatische Skalierung bei Lastspitzen | braucht Betrieb/Portal/SaaS | ltq-operator |
| US-E23-015 | Supportanfragen im Kundenportal mit zugesagten Reaktionszeiten je Paket | braucht Betrieb/Portal/SaaS | Portal, Support-Anbindung |

### E24

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E24-002 | Partner-Portal | braucht Betrieb/Portal/SaaS | Portal |
| US-E24-003 | Kundeninstanz unter Partnermarke in unter 10 Minuten | braucht Betrieb/Portal/SaaS | Portal, ltq-operator |
| US-E24-004 | Partnerabrechnung | braucht Betrieb/Portal/SaaS | Billing-Adapter |
| US-E24-005 | Partner-E-Mails und Absenderdomain | braucht Betrieb/Portal/SaaS | Mail-Relay, Portal |

### E29

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E29-001 | REUSE-Konformität aller Repositories | in offenem PR (Zweig) | Zweig `chore/reuse-grundlage`, PR 43: `REUSE.toml`. Unfertig (WIP): Lizenztexte und Zuordnungen fehlen, reuse lint nicht gelaufen |
| US-E29-002 | SBOM je Release | in offenem PR (Zweig) | Zweig `ci/gestufte-test-pipeline`, PR 29: `.github/workflows/security.yml`. SBOM-Job; Veröffentlichung mit dem Release nicht geprüft |
| US-E29-003 | Lizenzprüfung von Abhängigkeiten in CI | in offenem PR (Zweig) | Zweig `ci/gestufte-test-pipeline`, PR 29: `.github/scripts/check-licenses.php`. AK1 und AK3; Distributionsprüfung (AK4) außerhalb |
| US-E29-004 | Öffentliche Repositories | braucht Betrieb/Portal/SaaS | Öffentliche Repositories je Komponente (ADR-0021) |
| US-E29-006 | CI-Matrix über Moodle, PHP und Datenbanken | teilweise | `.github/workflows/moodle-ci.yml`. Matrix vorhanden. Offen: Pflicht-Check und Branch Protection (AK3, PR 29, OP-7.PL-03), Laufzeit (AK4) |
| US-E29-007 | Upgrade-Tests | jetzt baubar | Kein Upgrade-Test und kein Referenzdatensatz; Versionspaare nach ADR-0029 |
| US-E29-008 | Doppelte Testsuite ohne und mit KI-Paket | braucht Entscheidung | wie US-E26-001 (braucht das KI-Paket) |
| US-E29-009 | Beiträge an Moodle und gebündelte Drittplugins upstream | braucht Entscheidung | Wer reicht im Moodle-Tracker ein, Produktleitung; Entwurf in PR 52 |
| US-E29-010 | Deinstallationstest ohne Datenreste | teilweise | `moodle/local/ltqconsole/tests/lifecycle_test.php`. Tests nicht für jedes Plugin belegt (tool_ltqmetrics, tool_ltqpresets); PR 42 (theme_ltq) und PR 54 (local_ltqbuilder) offen |
| US-E29-014 | Usability-Messung mit SUS und Task-Success je Persona | braucht Entscheidung | Durchführung der Usability-Tests mit Testpersonen, Produktleitung |
| US-E29-015 | Dokumentation für Admins, Lehrende und Entwickler je Komponente | teilweise | `moodle/local/ltqconsole/README.md`. README je Komponente auf Deutsch. Fehlt: englische, veröffentlichte Doku und Anwenderdoku (AK1 bis AK4, ltq-docs) |
| US-E29-016 | Clean-Core-Prüfung in CI und Betrieb | braucht Betrieb/Portal/SaaS | Image-Vergleich und Integritätsprüfung im Betrieb; die statische Prüfung (AK3) wäre hier baubar |
| US-E29-017 | Sicherheitsmeldungen gebündelter Plugins überwachen und Mindestversionen erzwingen | braucht Betrieb/Portal/SaaS | ltq-distribution, ltq-advisories |

### E30

| Story | Titel | Einordnung | Nachweis, Lücke oder Grund |
|---|---|---|---|
| US-E30-001 | App-Registrierung je Instanz mit Freigabe der Datenflüsse | braucht Entscheidung | Vorziehen von R2, Auftraggeber; local_ltqapps fehlt |
| US-E30-002 | Eine Anmeldung für LMS und alle Apps des Mandanten | braucht Betrieb/Portal/SaaS | OIDC-Konfiguration je Zelle, ltq-operator |
| US-E30-005 | Nutzerbezogener API-Zugriff für Apps mit Feldprofil | braucht Entscheidung | wie US-E30-001 |
| US-E30-009 | Export und Löschung über alle gebuchten Apps | braucht Betrieb/Portal/SaaS | Export und Löschung über die Apps, ltq-operator |
| US-E30-010 | Datenschutz- und Barrierefreiheitsangaben je App | braucht Betrieb/Portal/SaaS | Portal |

## Baubare Reste in teilweise eingeordneten Stories

Diese Arbeiten schließen jeweils nur einen Teil der Story und zählen nicht zu "jetzt baubar". Reihenfolge nach grober Einschätzung, kleinste zuerst.

| Rang | Story | Rest | Aufwand |
|---|---|---|---|
| 1 | US-E17-011 | featuredisabled in local_ltqexam und save_fieldprofile (OP-7.D04, D07) | klein |
| 2 | US-E12-001 | Stylelint-Regel gegen Hex-Werte | klein |
| 3 | US-E12-010 | statische Prüfung auf Versionsvergleiche und Bootstrap-4-Klassen | klein |
| 4 | US-E19-002 | Linter gegen Inline-Skripte | klein |
| 5 | US-E12-009 | Größenbudget für CSS und JavaScript in der CI | klein |
| 6 | US-E29-010 | Deinstallationstests für tool_ltqmetrics und tool_ltqpresets | klein |
| 7 | US-E18-010 | fehlende Tastaturszenarien ergänzen | klein |
| 8 | US-E28-001 | Ausgabepunkt auf der Kursseite | klein bis mittel |
| 9 | US-E01-001, US-E15-004 | Hintergrundbild der Login-Seite | klein bis mittel |
| 10 | US-E01-002 | SSO-Schaltfläche oben und Meldung bei Ausfall | klein bis mittel |
| 11 | US-E04-011 | Block Als Nächstes in der App | mittel |
| 12 | US-E12-006 | Fokusansicht | mittel |
| 13 | US-E15-002 | Schrift hochladen mit Budgetprüfung | mittel |
| 14 | US-E06-017 | Status auf Kursseite und Fristenübersicht | mittel |
| 15 | US-E25-002 | Stichtagsbericht auf PR 34 | mittel |
| 16 | US-E10-004 | Aggregation auf PR 35 | mittel bis groß |

## Zahlen

| Einordnung | MVP | R1.5 | R2 | R3 | Summe |
|---|---|---|---|---|---|
| gebaut (main) | 34 | 7 | 0 | 0 | 41 |
| in offenem PR (Zweig) | 6 | 6 | 0 | 0 | 12 |
| teilweise | 46 | 5 | 0 | 0 | 51 |
| Kern/Konfiguration | 7 | 3 | 0 | 0 | 10 |
| braucht Entscheidung | 5 | 1 | 13 | 0 | 19 |
| braucht Betrieb/Portal/SaaS | 25 | 2 | 5 | 2 | 34 |
| jetzt baubar | 4 | 6 | 0 | 0 | 10 |
| Summe | 127 | 30 | 18 | 2 | 177 |

## Rangfolge: jetzt baubar, kleinste zuerst

PT-Werte stammen aus dem [Eigenentwicklungs-Backlog](../phase-2/03-eigenentwicklungs-backlog.md) und aus den Resten im [Register](../offene-punkte/README.md). Sie gelten je Paket, das mehr als diese Story umfassen kann. "klein", "mittel" und "groß" sind eine grobe Einschätzung ohne Schätzgrundlage.

| Rang | Story | Release | Aufwand | Hinweis |
|---|---|---|---|---|
| 1 | US-E01-005 Einführungstour | MVP | klein | Touren je Rolle ausliefern, Feature-Schlüssel, Behat; auf PR 40 aufsetzen, falls in tool_ltqpresets |
| 2 | US-E04-003 Branding der Moodle-App | R1.5 | 5 PT | Prüfung in der App ist hier nicht möglich |
| 3 | US-E07-003 Lernpfad sichtbar | R1.5 | 7 PT | Theme |
| 4 | US-E08-005 Persönlicher Fortschritt | R1.5 | 8 PT | Theme, Zieldatum als private Präferenz |
| 5 | US-E25-004 Datenschutznachweise | R1.5 | mittel | auf PR 34 aufsetzen, sonst Konflikte in local_ltqaudit |
| 6 | US-E28-008 Datenquellen für Berichte | R1.5 | mittel | wie Rang 5 |
| 7 | US-E09-005 Ankündigungen | R1.5 | Teil von 16 PT (OP-7.V09) | Theme |
| 8 | US-E28-011 Erweiterungspunkte dokumentieren und testen | MVP | mittel | Stabilitätsstatus je Punkt mit festhalten |
| 9 | US-E29-007 Upgrade-Tests | MVP | mittel bis groß | Datensatzgenerator und CI-Job |
| 10 | US-E14-001 Setup-Assistent | MVP | 17 PT | local_ltqconsole |
