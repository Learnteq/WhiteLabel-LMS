# Änderungen local_ltqcompliance

## 0.1.1 (unveröffentlicht)

Version 2026122000, MATURITY_ALPHA, Inkrement 20 der Phase 7 (OP-7.Z02, OP-7.Z12). Additiv, ohne Datenbankänderung und ohne Upgrade-Schritt; einzige Verhaltensänderung für bestehende Installationen ist der Umfang der Team-Freigabe (siehe „Geändert“).

### Neu

- `\local_ltqcompliance\api::get_team_assignments(array $userids, int $now)`: aktueller Zyklus je Person und Regel mit Status (überfällig wie angezeigt, abgelaufene Nachweise als überfällig) und Frist, ohne zurückgenommene Zuweisungen; leer mit ausgeschaltetem Hauptschlüssel. Die Team-Sicht von `local_ltqteamview` liest darüber Pflichtschulungen mit Frist (US-E10-003 AK1).
- Delegation: `team::managers_of()` und `team::members_of()` nutzen `\local_ltqteamview\api\relations` (ab 0.1.1: `visible_managers_of()`, `visible_members_of()`), wenn das Plugin installiert ist, sein Schlüssel `local_ltqteamview:relations` eingeschaltet ist, seine Quelle sicher ist (oder nur die Rolle ohne Profilfeld genutzt wird) und die Rolle mindestens eine Zuweisung hat; `team::source()` liefert dann `teamview` (Feature Detection in `compat::teamview_relations()`).
- Umfang der Freigabe in `report::team_matrix()` (US-E19-015 AK4): nur `completionstate` und `duedate` aus dem Feld `scope` der aktiven Freigabe von `local_ltqcompliance:team`; ohne Status nur die Mitglieder mit Hinweis, ohne Quote und ohne Erinnern (Seite und Web Service `local_ltqcompliance_remind_team`, Fehler `error:scopenostate`); ohne Frist keine Frist.
- Entscheidung D10 mit dem vorgeschlagenen Standard: Der Eintrag „Team-Compliance“ der Hauptnavigation fehlt, wenn die Team-Sicht von `local_ltqteamview` für die Person wirksam ist (Delegation an die Team-Sicht, Schlüssel mit Freigabe, Recht `local/ltqteamview:view`, sichtbare Teammitglieder); die Seite bleibt über den Link der Team-Sicht erreichbar (`compat::teamview_effective()`).

### Geändert

- Profilfeld-Zweig wie `local_ltqteamview` nach QA-TV0.1.0-001: Der Anmeldename gilt nur ohne Selbstregistrierung als sicher (`registerauth` leer). Werte gelöschter Führungskräfte werden im Hook `before_user_deleted` gemerkt (Einstellung `retiredvalues`) und nicht an später angelegte Konten mit demselben Wert gebunden; `sync_assignments` vergisst sie, sobald kein Profilfeld sie mehr nennt.
- Verhaltensänderung beim Update von 0.1.0: Freigaben ohne Umfang machen in der Team-Compliance nichts mehr sichtbar (fail closed); Führungskräfte sehen dann nur Namen und können nicht erinnern. Die Einstellungsseite warnt (QA-K0.1.1-009). Beim Update die Freigabe des Schlüssels `local_ltqcompliance:team` mit „completionstate, duedate“ neu erfassen.
- Deinstallation: `lifecycle::purge()` von `local_ltqconsole` ab 0.1.1 behält die Freigaben als Nachweis (OP-7.Z18); Kommentar in `db/uninstall.php` angepasst, keine harte Abhängigkeit auf die neue Version nötig.
- Sprachstrings: `error:scopenostate`, `teamnostate`, `teamintronostate`, `teamintronodue`, `teammembers`, `effectivesource*`, `scopewarning` neu; `managersource_desc` und `managermatch_desc` beschreiben Delegation und Selbstregistrierung.

### Tests

- PHPUnit: neu `tests/local/team_test.php` (10 Tests: Team-Zuweisungen mit Zyklen und Ablauf, Delegation mit Stellvertreter-Klasse und mit installiertem `local_ltqteamview`, übersprungen ohne das Plugin, Umfang der Freigabe mit Vorlage und Web Service, Eintrag D10, gelöschte Führungskraft, Selbstregistrierung), Fixture `tests/fixtures/relations_fixture.php`; angepasst `report_test` (Umfang), `lifecycle_test` (Freigaben nach der Deinstallation nicht mehr aktiv, unabhängig von der Version der Konsole), `compliance_testcase::enable_with_approval()` mit Umfang.
- Behat ohne JavaScript: zwei Szenarien in `learner.feature` (nur Status; nur Mitglieder ohne Status), neuer Schritt „the ltq compliance feature … is approved with the fields … and switched on“.

### Korrekturen aus Review A und B (Runde 2, QA-Bericht `docs/qa/berichte/local_ltqcompliance-0.1.1-qa-bericht.md`)

- QA-K0.1.1-001: Bei Delegation gelten Mitglieder und Führungskräfte nur mit `local/ltqteamview:viewmember` im Nutzerkontext der Person, über `relations::visible_members_of()` und `visible_managers_of()` (ab `local_ltqteamview` 0.1.1). Eine in der Team-Sicht ausgeblendete Person fehlt damit auch in Team-Compliance, Erinnerung (Seite und Web Service), `is_member()` und Eskalation.
- QA-K0.1.1-002: D10 blendet „Team-Compliance“ nur noch aus, wenn Compliance an die Team-Sicht delegiert und die Person dort sichtbare Mitglieder hat; mit eigener Quelle bleibt der Eintrag. Delegiert wird auch, wenn `local_ltqteamview` nur die Rolle ohne Profilfeld nutzt (`source_problem()` = `nofield`).
- QA-K0.1.1-003: Delegation erst, wenn die Rolle mindestens eine Zuweisung hat (keine Eskalation ohne Empfänger direkt nach dem Einschalten). Die Einstellungsseite zeigt die wirksame Quelle (`team::settings_notice()`, Sprachstrings `effectivesource*`).
- QA-K0.1.1-004: `get_team_assignments()` liefert nur `userid`, `courseid`, `ruleid`, `status` und `timedue` (ohne `cycle`, `timecompleted`, `timeexpires`, Datenminimierung).
- QA-K0.1.1-005: Abgelaufene Nachweise (Status `expired` oder abgeschlossen mit verstrichenem Gültigkeitsende) meldet `get_team_assignments()` als `overdue` mit dem Gültigkeitsende als Frist; die Team-Sicht zeigt sie nicht mehr als abgeschlossene Einschreibung.
- QA-K0.1.1-006: Einleitung und Listenbeschriftung der Team-Compliance folgen dem Umfang der Freigabe (`teamintronostate`, `teamintronodue`, `teammembers`).
- QA-K0.1.1-007: Profilwerte werden überall getrimmt und ohne Groß- und Kleinschreibung verglichen (`retire_account()`, `prune_retired()`, `members_of()`); der Privacy Provider nennt `retiredvalues`.
- QA-K0.1.1-008: README nennt die Grenze des gemerkten Werts beim Abgleich über die E-Mail-Adresse.
- QA-K0.1.1-009: Warnung auf der Einstellungsseite, wenn die aktive Freigabe von `local_ltqcompliance:team` kein `completionstate` enthält (Sprachstring `scopewarning`).
- QA-K0.1.1-010: Testqualität (Kommentar, Positivfall D10 mit installiertem `local_ltqteamview`, Abgleich über E-Mail-Adresse).
- Tests: `team_test` mit 14 Tests (neu `test_teamview_effective_with_installed_teamview`, `test_profile_values_with_spaces`, `test_deleted_manager_matched_by_email`, `test_settings_notice`; erweitert Delegation, abgelaufene Nachweise, Vorlage).

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026121700, MATURITY_ALPHA), Inkrement 17 der Phase 7.

- Regeln mit Bedingungsgruppen über Konto- und Profilfelder, globale Gruppen und Systemrollen, Vorschau, Ereignisse und Web Services (US-E11-001).
- Idempotente Zuweisung, Einschreibung und Rücknahme durch stündliche Neuberechnung und sofortige Neuberechnung je Person über Adhoc-Aufgaben.
- Fristen nach Zuweisung, Einstellungsdatum oder fest, Statusübergänge mit Historie und Stichtag, individuelle Fristverlängerung mit Begründung (US-E11-002).
- Rezertifizierungszyklen mit Gültigkeit, Erneuerungsfenster, Zurücksetzen des Kursfortschritts und Erhalt früherer Nachweise (US-E11-003).
- Erinnerungen 14, 7 und 1 Tag vor der Frist ohne Doppelversand (US-E11-004).
- Eskalation an Führungskraft und Rolle mit gesammelter Nachricht und Rückfallrolle, nur mit freigegebenem Feature-Schlüssel (US-E11-005).
- Team-Compliance-Status mit Mindestgruppengröße, Erinnern und Protokoll unberechtigter Zugriffe, nur mit freigegebenem Feature-Schlüssel (US-E11-006).
- Compliance-Matrix je Organisationseinheit zum Stichtag mit Unterdrückung kleiner Gruppen und CSV-Export (US-E11-008).
- Schnittstelle `api::get_validity()` für Zertifikate mit Gültigkeit (US-E11-007, vorbereitet).
- Privacy Provider, Löschung beim Löschen des Kontos, Aufbewahrungsfrist mit geplanter Aufgabe, Deinstallation entfernt Konsolendaten und Adhoc-Aufgaben.
- Nachbesserung nach der Qualitätssicherung: Führungskraft nur aus gesperrten Quellen (QA-K0.1.0-001), Regeln nur mit gesperrten Feldern und Kennzeichnung von Zurücknahmen nach Profiländerungen (002), Sperre je Regel und idempotente Anlage von Zyklen (003), Aufbewahrungsende für Nachweise ohne Gültigkeit (004), Eskalationen im Datenexport (005), Fristen als ganze Tage über Sommerzeit und Zeitzonen (006), fester Kurs bei Regeln mit Zuweisungen (007), Kurslöschung deaktiviert Regeln (008), Zurücksetzen alter Kursabschlüsse bei neuem Zyklus durch die Neuberechnung (009), axe-Szenarien für alle Seiten (010), Freigabe nicht zugestellter Benachrichtigungen (011), Eskalationsnachricht ohne Namen (012), CSV ohne Formeln (013), eingeschränkte Behat-Schritte (014), Tests in mehreren Zeitzonen und Monatsende bei Zyklen (015), Überschriftenebene auf „Meine Pflichtschulungen“ (016), Filter nach angezeigtem Status (017).
