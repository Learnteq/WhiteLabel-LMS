# Änderungen local_ltqaudit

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
