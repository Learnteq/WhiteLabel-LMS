# Änderungen local_ltqexam

## 0.1.0 (unveröffentlicht)

- Prüfungsmodus je Test (US-E06-016): Abschnitt „Prüfungsmodus“ im Einstellungsformular mit Speicherintervall (15 bis 120 Sekunden) und Sitzungsschutz nach Versuchsende (5 oder 10 Minuten, Standard 10); Tabelle `local_ltqexam_quiz`; Kopie der Einstellungen über die Backup API.
- Speicherstatus auf Versuchs- und Zusammenfassungsseite als polite Live-Region: „Gespeichert um hh:mm“ und „Nicht gespeichert: Verbindung unterbrochen“, gestützt auf die automatische Speicherung von `mod_quiz`, ohne eigene Speicherung von Antworten.
- Sitzungsschutz bis Versuchsende plus Minuten über `\core\session\manager::touch_session()` mit Prüfung auf eigenen laufenden Versuch, Rechte, Kontext, Zeitgrenze und Restzeit der Sitzung; höchstens ein Protokolleintrag je Art und Versuch in 5 Minuten; Warnung bei höchstens 5 Minuten Restzeit mit der Schaltfläche „Sitzung verlängern“; Timeout der Website unverändert.
- `Cache-Control: no-store` für Ansicht, Start, Versuch, Zusammenfassung und Überprüfung von Tests im Prüfungsmodus über `$PAGE->set_cacheable(false)`.
- Web Service `local_ltqexam_extend_session` (AJAX), Ereignis `session_extended`, Protokoll `local_ltqexam_log` nur für Warnungen und Verlängerungen.
- Hooks `before_footer_html_generation`, `before_http_headers`, `mod_quiz\hook\attempt_state_changed` und `feature_registration`; Feature-Flag `local_ltqexam` (harte Abhängigkeit `local_ltqconsole`).
- Privacy Provider nach Muster P2, Aufbewahrung 365 Tage über die geplante Aufgabe `cleanup`, keine Verhaltensdaten (ADR-0007).
- Tests: PHPUnit einschließlich Leistungstest mit Abfragezählung, Behat ohne JavaScript, Barrierefreiheit mit axe in Boost und `theme_ltq`; CI-Matrix mit sechs Einträgen.
- US-E17-011 AK4 (OP-7.D04): `local_ltqexam_extend_session` meldet bei ausgeschaltetem Feature-Schlüssel `featuredisabled` (`local_ltqconsole`) statt `notexammode`.
