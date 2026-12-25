# Änderungen local_ltqaudit

## Unveröffentlicht: Filter des Sicherheitsprotokolls

- Die Filterfelder sind höchstens 16rem breit; die Hilfetexte brechen um. Bisher zog der Hilfetext das Feld „Konto“ über die ganze Zeile, und die beiden Datumsfelder standen in getrennten Zeilen. Nur CSS, keine Versionsänderung.

## Unveröffentlicht: registrierbare Berichtsquellen (US-E28-008)

- Hook `local_ltqaudit\hook\report_sources` und Basisklasse `source_report` für Berichte anderer Plugins mit Pflichtrecht.
- Seite „Berichte der Audit-Zentrale“ (`sources.php`); Menüpunkt nur, wenn eine Quelle sichtbar ist. Fehlerhafte Quellen werden einzeln gemeldet.
- Ansichten durch Prüferinnen und Prüfer stehen als `source_viewed` im Sicherheitsprotokoll.
- Version 2026122310 ohne Upgrade-Schritt. Keine neuen Rechte oder Tabellen. Tests (`sources_test`) geschrieben, noch nicht ausgeführt.

## 0.4.0 (unveröffentlicht)

Version 2026122308, Inkrement 34 der Phase 7: Datenschutznachweise (US-E25-004). 0.3.0 (Änderungsprotokoll) liegt auf einem eigenen Zweig.

- Seite „Datenschutznachweise“ (`dataprotection.php`) unter Website-Administration > Berichte mit Betroffenenanfragen, Richtlinienversionen und Privacy Providern, nur lesend, Recht `local/ltqaudit:viewsecuritylog`; jede Ansicht einer Prüferin wird protokolliert.
- Keine neue Tabelle, kein neues Recht. Den Gültigkeitszeitraum je Richtlinienversion speichert der Kern nicht; er fehlt im Bericht.
- Tests: PHPUnit `dataprotection_test`, Behat `dataprotection.feature`. Bisher nicht ausgeführt.
- Runde 2 nach einem Review (QA-AU0.4.0-001 bis -004): Die Texte zur Prüferrolle nennen auch die Datenschutznachweise; ein Upgrade-Schritt überschreibt die Beschreibung der vorhandenen Rolle (auch eine von Hand geänderte). Ansichten der Datenschutznachweise stehen als eigener Eintrag `dataprotection_viewed` im Protokoll. `tool_dataprivacy` und `tool_policy` sind als Abhängigkeiten eingetragen. Sortierung und Protokollierung der Ansicht liegen in testbaren Methoden. Neue Tests nicht ausgeführt.

## 0.3.0 (unveröffentlicht)

Version 2026122306, Inkrement 29 der Phase 7: Änderungsprotokoll der Konfiguration (US-E25-003). Baut auf 0.2.0 auf.

- Seite „Änderungsprotokoll der Konfiguration“: Einstellungen, Feature-Flags, Rollen und Rechte sowie Plugins mit Zeitpunkt, Person, altem und neuem Wert, Filter nach Art.
- Werte von Einstellungen kommen beim Anzeigen aus dem Konfigurationslog des Kerns; das Sicherheitsprotokoll speichert weiter keine Werte.
- Einstellungen, deren Name nach Passwort, Schlüssel oder Token aussieht, zeigen nur „geändert“.
- Neue Einträge `plugin_installed`, `plugin_updated`, `plugin_removed` über einen Vergleich der Versionen (geplante Aufgabe `detect_plugin_changes` alle 15 Minuten), ohne Person und ohne IP-Adresse.
- Runde 2 (Review): Behat-Szenarien nutzen eine Einstellung, die in 5.1 bis 5.3 auf derselben Seite liegt; Passwortregeln des Kerns werden mit Werten gezeigt; verschlüsselte Werte nie; Versionen als Text, damit auch eine Kern-Aktualisierung in den Nachkommastellen erscheint; Rollennamen mit „&“ richtig; Zeile des Konfigurationslogs wird gegen Name und Plugin geprüft.
- Widerruf einer Freigabe bei einer Deinstallation: Das Sicherheitsprotokoll übernimmt den Grund (`reason`, OP-7.N20-03).
- `seclog::where()` kennt den Filter `eventnames`. Upgrade-Schritt ohne Schemaänderung.
- Tests: PHPUnit (`changelog_test`) und Behat (`changes.feature`, `changes_accessibility.feature`) geschrieben. Bisher nicht ausgeführt (siehe QA-Bericht).

## 0.2.0 (unveröffentlicht)

Version 2026122304, Inkrement 27 der Phase 7: Prüferrolle mit befristetem Lesezugriff (US-E25-001).

- Rolle „Prüferin/Prüfer“ (`ltqauditor`, nur Systemkontext) mit genau dem Leserecht `local/ltqaudit:viewsecuritylog`, angelegt bei Installation und Upgrade.
- Seite „Prüferinnen und Prüfer des Sicherheitsprotokolls“ unter Website-Administration > Berichte: Zugriff bis zu einem Datum erteilen (höchstens 365 Tage), aktive und beendete Zugriffe sehen, widerrufen. Neues Recht `local/ltqaudit:manageauditors`.
- Neue Tabelle `local_ltqaudit_grant` (Upgrade-Schritt); beendete Erteilungen bleiben als Nachweis.
- Der Zugriff endet mit dem Datum beim nächsten Aufruf von Seite oder Web Service und über die geplante Aufgabe `expire_auditor_grants` (alle 15 Minuten).
- Eigene Einträge im Sicherheitsprotokoll: `auditor_granted`, `auditor_ended`, `log_viewed` (jede Ansicht einer Person mit aktiver Erteilung).
- Privacy Provider um die Erteilungen erweitert; Deinstallation entzieht die Rollenzuweisungen.
- Runde 2 nach einem Review (QA-AU0.2.0-001 bis -004): Bei einer Löschanfrage endet der Zugriff vor der Transaktion, damit auch der Eintrag `role_unassigned` des Kerns pseudonymisiert wird; Name in der Erfolgsmeldung maskiert; Protokolleinträge ersetzter Erteilungen erst nach dem Commit; Leerzeile im Dateikopf eines Tests.
- Tests: PHPUnit (`auditors_test`, Erweiterung von `provider_test`) und Behat (`auditors.feature`, `auditors_accessibility.feature`) geschrieben. Bisher nicht ausgeführt (siehe QA-Bericht).

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026121800, MATURITY_ALPHA), Inkrement 18 der Phase 7. Nur die MVP-Teilfunktion Sicherheitsprotokoll (US-E19-010).

- Erfassung von Anmeldungen, Rollen- und Rechteänderungen, Konfigurationsänderungen, Datenexporten sowie Konto- und Authentifizierungsereignissen in der unveränderlichen Tabelle `local_ltqaudit_seclog` mit Akteur, betroffener Person, Kontext, IP-Adresse und Zeit (AK1).
- Erkennung gesperrter und entsperrter Konten über den Hook `before_user_updated`.
- Nutzlast nur mit Kennungen und freigegebenen Feldern, ohne Klartextnamen und Einstellungswerte.
- Weiterleitung jeder Zeile im Format `ltq-seclog` 1.0.0 an stderr, PHP-Fehlerprotokoll oder syslog, JSON-Schema im Plugin.
- Bericht unter Website-Administration > Berichte mit Filtern, Seitenumschaltung, CSV-Export ohne Formeln und Löschprotokoll.
- Lesender Web Service `local_ltqaudit_get_security_log` mit Abruf ab einer ID.
- Keine Änderung oder Löschung über Oberfläche oder Web Services; geplante Aufgabe löscht nach der Aufbewahrungsfrist (Standard 3 Jahre) und protokolliert jeden Lauf (AK2).
- Feature-Schlüssel `local_ltqaudit` in der Steuerkonsole, Privacy Provider mit Pseudonymisierung nach Muster P5, Deinstallation entfernt Konsolendaten.
- Runde 2 nach zwei Reviews (QA-AU0.1.0-001 bis -019): vollständige Pseudonymisierung (Objektkennung und Kontokontext), Löschlauf mit begrenzten Blöcken, Testhilfe für `\core\user::update_user()` ab 5.3, fehlgeschlagene Anmeldungen mit dem Konto als betroffener Person, Privacy-Export ohne fremde IP-Adressen, Mindestfrist 1095 Tage und alte und neue Werte der eigenen Einstellungen im Protokoll, letzte Zeile vor der Deinstallation, Protokollierung von CSV-Download und Web-Service-Abruf, neue Ereignisse (`factor_email` „Das war ich nicht“, Fragenexport, Web-Service-Dienste und -Nutzende), Kontofilter mit `id:` und Hinweis bei Mehrdeutigkeit, MFA-Fehlgrund als Code, Meldung fehlgeschlagener Weiterleitungen einmal je Anfrage, einfache statt doppelter Maskierung, Prüfung des gespeicherten Sperrzustands, Index auf `ip`, Tagesende an Tagen mit Zeitumstellung.
