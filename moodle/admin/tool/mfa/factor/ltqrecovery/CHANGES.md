# Änderungen factor_ltqrecovery

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026121100, MATURITY_ALPHA), Inkrement 13 der Phase 7.

- MFA-Faktor „Wiederherstellungscodes“ als Unterplugin von `tool_mfa` über die Faktor-API des Kerns (US-E16-006 AK2).
- Erzeugung von standardmäßig 10 Codes (5 bis 20) mit rund 59 Bit je Code im Format `XXXX-XXXX-XXXX` ohne verwechselbare Zeichen, nur nach erneuter Bestätigung (Kennwort bzw. frische Anmeldung) und nur mit einem weiteren aktiven Faktor.
- Einmalige Anzeige mit Kopieren, Herunterladen als Textdatei und Drucken; Speicherung nur als bcrypt-Hash, je Code eine Zeile in `tool_mfa`.
- Anmeldung mit Code über die MFA-Seite des Kerns, Verbrauch beim ersten Erfolg, Prüfung mit konstanter Zahl von Hash-Vergleichen, Sperre über `tool_mfa/lockout`.
- Erneuerung ersetzt alle alten Codes unter der Sperre je Person; Warnung ab 3 verbleibenden Codes (Einzahl bei 1, eigener Text nach dem letzten Code); Mitteilungen bei Verwendung und Erneuerung ohne Code, E-Mail erzwungen.
- Anmeldung auch mit dem letzten verbleibenden Code; keine Erzeugung während „Anmelden als“.
- Ereignisse `codes_generated` und `code_used`; Feature-Schlüssel `factor_ltqrecovery`; Privacy über `tool_mfa` (`null_provider`); Deinstallation entfernt alle Zeilen des Faktors.
- Tests: PHPUnit, Behat ohne und mit JavaScript (axe in Boost und `theme_ltq` hell und dunkel, 320 px); CI-Matrix mit sechs Einträgen.
