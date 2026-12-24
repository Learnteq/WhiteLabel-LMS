# Änderungen local_ltqconsole

## 0.4.0 (unveröffentlicht)

Version 2026122400: Setup-Assistent für die Ersteinrichtung (US-E14-001). Ohne Datenbankänderung und ohne neue Rechte.

### Neu

- Seite `setup.php` (Website-Administration, „Einrichtungsassistent“, `moodle/site:config`) mit sieben Schritten: Organisationstyp, Branding, Sprache, Anmeldung, Module, Starter-Site, Zusammenfassung. Gespeichert wird über die Kerneinstellungen, die Feature-Flags und die Starter-Sites von `local_ltqbuilder`.
- Nach der Neuinstallation einer Website (Plugin Teil der Moodle-Installation) führt die Anmeldung einer Administratorin oder eines Administrators in den Assistenten, bis er einmal geöffnet wurde. Wird das Plugin einer bestehenden Website hinzugefügt, leitet nichts um.
- Vorbelegung ohne Nebenwirkung: Das Design ist nur angehakt, wenn es schon aktiv ist, eine Starter-Site ist nicht vorausgewählt, eine gewählte Markenfarbe bleibt auch bei Installation einer Starter-Site.
- Durch `config.php` erzwungene Einstellungen sind gesperrt und werden beim Speichern übergangen.
- Der Assistent setzt beim ersten nicht abgeschlossenen Schritt fort.

### Offen

- Der Usability-Test mit 5 Personen (US-E14-001 AK2) hat nicht stattgefunden.

### Tests

- PHPUnit: `tests/setup_test.php`.

## 0.3.0 (unveröffentlicht)

Version 2026122308, Inkrement 31 der Phase 7: Einstellungen nach Aufgaben (US-E14-003). Ohne Datenbankänderung; Upgrade-Schritt nur als Sicherungspunkt. Baut auf 0.2.0 auf.

### Neu

- Seite „Einstellungen nach Aufgaben“: sechs Aufgabenbereiche mit Gruppen, Stufen Basis, Erweitert und Experte (`settingsareas/areas.json`), je Einstellung Beschreibung und Standardwert aus dem Kern.
- Marke „Geändert“ für Werte, die vom Standard abweichen; Hinweis auf geänderte Einstellungen in ausgeblendeten Stufen.
- Nutzerpräferenz `local_ltqconsole_settingstier`; im Datenschutz-Provider deklariert und exportiert.
- Die Seite liest nur: geändert wird auf der Seite der klassischen Administration, zu der ein Klick führt.

### Geändert

- Der Datenschutz-Provider implementiert zusätzlich `user_preference_provider`; `provider_test::test_get_metadata` erwartet drei statt zwei Einträge.

### Tests

- PHPUnit und Behat geschrieben, bisher nicht ausgeführt. Lokal ausgeführt: der Vergleich von Wert und Standard als reine Funktion mit PHP auf der Kommandozeile (siehe QA-Bericht).
## 0.2.0 (unveröffentlicht)

Version 2026122307, Inkrement 30 der Phase 7: Einstellungssuche (US-E14-002). Ohne Datenbankänderung; Upgrade-Schritt nur als Sicherungspunkt.

### Neu

- Seite „Einstellungen suchen“ in der Steuerkonsole: findet Einstellungen und Seiten der Website-Administration sowie Feature-Schlüssel, auch über Alltagsbegriffe (`settingsterms/de.json`, `en.json`).
- Treffer führen mit einem Klick zur Einstellung, die markiert und fokussiert wird (Module `settingsearch` und `focussetting`, Hook `before_footer_html_generation`).
- Marke „Modul aus“ mit Link zum Feature-Schlüssel.
- Web Service `local_ltqconsole_search_settings` (lesend, AJAX, Recht `local/ltqconsole:view`).
- Cache `settingsindex`: Index je Person und Sprache, ohne Werte von Einstellungen.
- `styles.css` (Suchfeld und Markierung der gefundenen Einstellung).

### Nach dem Review (Runde 2)

- „Zum Feature-Flag“ führt zu einem Schlüssel, der sich ohne anderen Schlüssel und ohne Freigabe einschalten lässt.
- Texte und Anfragen mit spitzen Klammern lassen die Suche beim Tippen nicht mehr scheitern.
- Alltagsbegriffe mit Füllwörtern gewinnen als ganzer Begriff.
- Der Index wird beim Schalten eines Feature-Schlüssels verworfen; Rechte werden im Kontext der Seite geprüft.
- Der Sprung öffnet auf Seiten mit Reitern den richtigen Reiter und fokussiert Einstellungen ohne Feld als Zeile.

### Unverändert

- Flag-Dienst, Freigaben und die bestehenden Seiten und Web Services. Neu ist dort nur ein Beobachter für `feature_state_updated`.

### Tests

- PHPUnit und Behat geschrieben, bisher nicht ausgeführt. Lokal ausgeführt: Rangfolge über einen Näherungsindex aus dem Quelltext von Moodle 5.1 und 5.3, Build und Lint der JavaScript-Module und des CSS mit den Werkzeugen des Kerns (siehe QA-Bericht).
## 0.1.1 (unveröffentlicht)

Version 2026122003, Inkrement 20 der Phase 7 (OP-7.Z18, QA-TV0.1.0-010, Review A S-09). Ohne Datenbankänderung und ohne Upgrade-Schritt; neue geplante Aufgabe `pseudonymise_approvals` (wird beim Update registriert).

### Geändert

- `lifecycle::purge()` löscht bei der Deinstallation eines Plugins nur noch dessen Flags. Die Freigaben in `local_ltqconsole_approval` bleiben als Nachweis (Muster P5, `docs/phase-5/05-open-source-security-privacy.md` Abschnitt 9.1), wie bisher schon bei `purge_context()`; noch gültige Freigaben erhalten als `revokedat` den Zeitpunkt der Deinstallation, damit eine erneute Installation eine neue Freigabe braucht. Rückgabe: Zahl der entfernten Flags und geschlossenen Freigaben. Jede geschlossene Freigabe hält die Person, die deinstalliert (`usermodified`, 0 ohne Sitzung), und löst `approval_revoked` mit `other.reason` = `uninstall` aus, im Kontext der Freigabe bzw. im Systemkontext, wenn dieser gelöscht ist; Flags und Freigaben in einer Transaktion (QA-C0.1.1-001).
- Ereignis `approval_revoked`: optionales Feld `reason` (nur `uninstall`) in Validierung, JSON Schema und Beschreibung. `local_ltqaudit` übernimmt aus `other` weiterhin nur `feature`; das Standardprotokoll des Kerns enthält `reason`.
- Neue geplante Aufgabe `\local_ltqconsole\task\pseudonymise_approvals` (täglich, 2 Uhr) und `lifecycle::pseudonymise_revoked(int $now)`: Freigaben, deren Widerruf drei Jahre zurückliegt, verlieren den Bezug zur Person (`usermodified` = 0); Rechtsgrundlage, Dokumentverweis, Funktion der verantwortlichen Stelle, Daten und Umfang bleiben (Muster P5, Frist aus `docs/phase-5/05-open-source-security-privacy.md` Abschnitt 9.3, QA-C0.1.1-002). Bestätigung der Frist offen (OP-7.N20-01).
- Privacy Provider: Beschreibung um P5 mit Frist ergänzt; Sprachstrings `privacy:metadata:approval`, `privacy:metadata:approval:revokedat` und `privacy:metadata:approval:usermodified` nennen den Verbleib nach der Deinstallation, die Pseudonymisierung nach drei Jahren und die deinstallierende Person; neue Sprachstrings `task:pseudonymiseapprovals` und `task:pseudonymiseapprovals:result`. Export und Pseudonymisierung (`usermodified` = 0) gelten für diese Freigaben unverändert.
- Abhängige Plugins: Keine Anpassung der Versionsabhängigkeiten (2026113001) nötig, weil sich die Signatur nicht ändert und kein Plugin die gelöschten Freigaben voraussetzt. Die Tests von `local_ltqcompliance` und `local_ltqteamview`, die das Löschen geprüft haben, prüfen jetzt nur, dass keine Freigabe gültig bleibt.

### Tests

- PHPUnit: `lifecycle_test::test_purge_removes_flags_and_keeps_approvals_of_component` (ersetzt den Test des Löschens; Umfang und Dokumentverweis bleiben, `usermodified` ist die deinstallierende Person, genau ein Ereignis `approval_revoked` mit `reason` = `uninstall`, widerrufene Freigaben behalten Datum und Bearbeiter, Freigaben anderer Komponenten bleiben unberührt, zweiter Lauf ohne Wirkung und ohne Ereignis), `lifecycle_test::test_pseudonymise_revoked_after_retention` (feste Testzeit, Grenze genau drei Jahre, Aufgabe registriert), `events_test::test_revocation_reason`, `privacy/provider_test::test_approvals_after_purge` (Export an die deinstallierende Person mit Widerrufsdatum, Pseudonymisierung).
- Weitere Plugins: Kommentar in `local_ltqplatform/db/uninstall.php` angeglichen (QA-C0.1.1-003), ohne Versionsänderung.

## 0.1.0 (2026-11-30, Alpha)

### Korrekturen aus der QA-Runde 1 (Version 2026113001)

- `packagefeatures` wird als JSON-Liste gelesen; leer oder `[]` erlaubt alle Schlüssel, ungültige Werte sperren alle mit Debug-Meldung (QA-0.1.0-001).
- Anwendungscache `flags` mit Generation je Schlüssel, damit kein veralteter Stand nach parallelem Schreiben gilt (QA-0.1.0-002).
- Freigaben gelöschter Kurse und Kategorien lassen sich widerrufen (QA-0.1.0-003).
- `local_ltqconsole_record_approval` verlangt `local/ltqconsole:approve` im Systemkontext; die Freigabeseite zeigt den Kontext (QA-0.1.0-004).
- Neues Feld `scope` (sichtbare Felder) in `local_ltqconsole_approval`, Formular, Web Service und Privacy-Metadaten, mit Upgrade-Schritt (QA-0.1.0-005).
- Paralleler Erst-Insert eines Flags wird als Aktualisierung wiederholt (QA-0.1.0-006).
- Titel fremder Komponenten werden im Bestätigungsdialog maskiert (QA-0.1.0-009); Schalter mit Titel als Namen und Rücksprung zum Schalter (QA-0.1.0-010).
- Konsole lehnt Personen ohne `local/ltqconsole:view` mit `required_capability_exception` ab (QA-0.1.0-014).
- Testfixture wird nur geladen, wenn sie vorhanden ist (QA-0.1.0-015); Kontexte der Abweichungsliste werden gesammelt geladen (QA-0.1.0-016); Abhängigkeiten auf fehlende Plugins gelten still als nicht erfüllt (QA-0.1.0-017).

Inkrement 1 der Steuerkonsole.

### Neu

- Flag-Dienst `\local_ltqconsole\api\features` mit Auflösung Kurs, Kategorien, Instanz, Standardwert; Abhängigkeiten mit Zykluserkennung; Paketsperre über die erzwungene Einstellung `packagefeatures`.
- Anwendungscache `flags` je Schlüssel und Request-Cache `resolved`; beim Schreiben wird nur der geschriebene Schlüssel invalidiert.
- Hook `\local_ltqconsole\hook\feature_registration` zur Deklaration von Schlüsseln mit Standardwert, Ebenen, Abhängigkeiten, Sprachstrings, Freigabepflicht und Datenzähler; jeder Rückruf läuft in einer eigenen Fehlergrenze.
- Freigaben nach ADR-0007: `record_approval()`, `revoke_approval()`, Seite „Freigaben“ mit Formular und Widerruf.
- Tabellen `local_ltqconsole_flag` und `local_ltqconsole_approval`.
- Rechte `local/ltqconsole:view`, `local/ltqconsole:manageflags`, `local/ltqconsole:approve`.
- Ereignisse `feature_state_updated`, `approval_recorded`, `approval_revoked` mit Schnittstelle `documented`.
- Web Services `local_ltqconsole_get_features`, `local_ltqconsole_set_feature_state`, `local_ltqconsole_record_approval`, `local_ltqconsole_revoke_approval`.
- Steuerkonsole „Funktionen schalten“ für Instanz, Kategorie und Kurs mit Übersicht der Abweichungen und Bestätigungsdialog beim Ausschalten.
- Privacy Provider mit Metadaten, Export und Löschung je Nutzer, Kontext und Nutzerliste.
- Beobachter für gelöschte Kurse und Kategorien, Bereinigung bei Deinstallation, `lifecycle::purge()` für Fach-Plugins.
- Sprachpakete Englisch und Deutsch.
