# Änderungen local_ltqconsole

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
