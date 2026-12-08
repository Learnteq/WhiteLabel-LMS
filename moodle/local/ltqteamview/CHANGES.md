# Änderungen local_ltqteamview

## 0.1.1 (unveröffentlicht)

Version 2026122001, MATURITY_ALPHA, Inkrement 20 der Phase 7. Ohne Datenbankänderung und ohne Upgrade-Schritt.

- Pflichtschulungen mit Status und Frist aus `\local_ltqcompliance\api::get_team_assignments()` (ab `local_ltqcompliance` 0.1.1, Feature Detection unverändert in `compat::compliance_assignments()`); mehrere Regeln in einem Kurs zeigen die dringendste (überfällig zuerst, dann die frühere Frist) statt der zuletzt gelesenen (OP-7.Z02).
- Statusseite: „`local_ltqcompliance` nutzt dieselbe Rolle“ gilt auch, wenn Compliance an dieses Plugin delegiert (`compat::compliance_source()` = `teamview`).
- `styles.css`: Umgehung für den Dateinamen im Dateiauswahlfeld entfernt; die Regel liegt für alle Formulare in `theme_ltq` 0.3.1 (OP-7.Z17). Boost war nicht betroffen.
- Deinstallation: Kommentar und Test berücksichtigen, dass `local_ltqconsole` ab 0.1.1 Freigaben als Nachweis behält (OP-7.Z18); der Test prüft nur noch, dass keine Freigabe gültig bleibt.
- Öffentliche Schnittstelle: `relations::can_view_member()`, `visible_members_of()` und `visible_managers_of()` (`@since` 0.1.1); `status::team()` und `access::can_view_member()` nutzen sie. `local_ltqcompliance` 0.1.1 delegiert an diese Methoden, damit beide Plugins dieselben Personen zeigen (QA-K0.1.1-001).
- Transparenzseite: Die Datenart der Team-Compliance folgt dem Umfang ihrer Freigabe (Status und Frist, nur Status, nur Name), über `compat::compliance_team_fields()` per Feature Detection; neue Sprachstrings `datatype:compliancestateonly` und `datatype:compliancemembership` (QA-TV0.1.1-001).
- Tests aus Review und Nachtest: `relations_test::test_visible_members_and_managers`, `visibility_test::test_compliance_team_follows_scope`; `status_test::test_compliance_assignments_from_installed_plugin` prüft abgelaufene Nachweise (überfällig) und die Quelle von Compliance mit festem Erwartungswert (`''`, nach Einschalten von `relations` `teamview`).
- Tests: PHPUnit `status_test::test_most_urgent_rule_wins` und `test_compliance_assignments_from_installed_plugin` (übersprungen ohne `local_ltqcompliance` 0.1.1); Behat `teamview.feature` „With the team view in effect the entry of the team compliance is hidden and its page stays reachable“ (D10, übersprungen ohne `local_ltqcompliance`); der Schritt zur Team-Compliance erfasst die Freigabe mit „completionstate, duedate“.

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026121900, MATURITY_ALPHA), Inkrement 19 der Phase 7.

- Eine Quelle für Führungsbeziehungen: Rolle `ltqlinemanager` („Führungskraft“ bzw. „Line manager“ je Sprache der Installation) im Nutzerkontext der mitarbeitenden Person, bei der Installation angelegt oder übernommen; abgeleitete Zuweisungen mit `component = 'local_ltqteamview'`, manuelle Zuweisungen bleiben gültig (US-E16-014).
- Ableitung aus einem gesperrten Profilfeld mit Abgleich über Anmeldename, ID-Nummer oder E-Mail-Adresse nach den Sperrregeln von `local_ltqcompliance` (fail closed); Adhoc-Aufgabe nach Anlage, Änderung und Anmeldung eines Kontos, stündliche Synchronisation und CLI (US-E16-014 AK1).
- CSV-Import mit Prüfung ohne Schreiben, Fehlerbericht mit Zeilennummer und Grund, Download der fehlerhaften Zeilen mit Schutz vor Formeln und Ereignis `relations_imported`; nur mit `managerelations` und `moodle/user:update` (AK2, AK4).
- Entzug bei Sperrung der Führungskraft (abgeleitete und, mit `revokemanual`, manuelle Zuweisungen) auch bei ausgeschalteten Schlüsseln; `local_ltqcompliance` 0.1.0 mit Quelle `role` erkennt danach „Eskalation ohne Empfänger“ (AK3).
- Team-Sicht für Führungskräfte mit Status und Frist dienstlich zugewiesener Schulungen, nur Felder der Freigabe, Zählung je Status ab der Mindestgruppengröße, Filter ohne JavaScript, Protokoll verweigerter Zugriffe, Eintrag in der Hauptnavigation nur mit Team (US-E10-003, US-E19-015 AK1, AK4).
- Seite „Wer sieht meine Lerndaten“ im Benutzermenü und im Profil mit Namen der Führungskräfte, Datenarten, Freigabe und Rollen des Bildungsmanagements; Hinweis im Benachrichtigungszentrum nach Freigabe, Widerruf und Schalten der Schlüssel (US-E10-013, US-E19-015 AK3).
- Statusseite für Admins mit Prüfung der Quelle und der Einstellung von `local_ltqcompliance`.
- Web Services `local_ltqteamview_get_team_status` und `local_ltqteamview_get_visibility` (nur AJAX).
- Drei Feature-Schlüssel über den Hook `feature_registration`: `local_ltqteamview` (aus, Freigabe), `:relations` (aus), `:transparency` (an).
- Privacy Provider mit Verknüpfung zu `core_role`, `core_user`, den Profilfeld-Plugins und `core_message`, keine eigenen Tabellen; Deinstallation entfernt abgeleitete Zuweisungen, Konsolendaten und Adhoc-Aufgaben, die Rolle bleibt.
- Sprachpakete Englisch und Deutsch, Behat-Szenarien (Team-Sicht, Transparenz, Import, axe in Boost und `theme_ltq` hell und dunkel bei 1280 und 320 Pixeln), CI-Matrix mit sechs Einträgen.

Reparatur nach den Reviews (Runde 2, QA-TV0.1.0-001 bis -022):

- Ein neues Konto mit Anmeldename, E-Mail-Adresse oder ID-Nummer einer gelöschten Führungskraft erbt das Team nicht mehr (Beobachter `user_deleted`, Einstellung `retiredvalues`, Freigabe über den Import); Anmeldename gilt mit Selbstregistrierung als unsichere Abgleichsspalte.
- Ausschalten von `:relations` entfernt die abgeleiteten Zuweisungen sofort und in `sync_relations`.
- Transparenzseite liest die Führungskräfte der Compliance-Sichten aus deren eigener Quelle, gibt bei unlesbarer Quelle einen neutralen Hinweis und nennt die Zahl der Website-Administration.
- `team_status_viewed` auch im Web Service, in der Einzelansicht mit `relateduserid`; Web Services nicht mehr im Mobil-Dienst.
- Team-Sicht ohne Lehrrollen und ohne künftige Einschreibungen; Namen nach den Regeln der Sprache sortiert.
- CSV-Import liest zeilengenau (physische Zeilennummer, Grund `columncount`, fehlende zweite Spalte gleich leer), neuer Grund `managernovalue`, `user_updated` je geschriebenem Profilfeld.
- Adhoc-Aufgaben werden neu eingereiht, wenn die vorhandene läuft oder fehlgeschlagen ist; `sync_relations` setzt nach der Zeitgrenze fort; CLI mit Fortschritt; Cache „Mein Team“ folgt Sperrung, Reaktivierung und Löschung; Hinweis an Mitarbeitende nach Änderung von `dutyenrolmethods` und `managerroleid`.
