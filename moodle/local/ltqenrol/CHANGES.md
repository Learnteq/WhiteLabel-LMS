# Änderungen local_ltqenrol

## 0.1.0 (unveröffentlicht)

- Seite „Einschreibe-Assistent“ je Kurs (US-E16-005): Selbsteinschreibung mit Schlüssel und Rolle, Gastzugang mit Schlüssel, Kohortensynchronisation mit Rolle und Meta-Einschreibung in einem Formular; Liste der Einschreibemethoden des Kurses mit Zustand und Link auf die Seite des Kerns.
- Nur Einschreibemethoden der Kern-Plugins `enrol_self`, `enrol_guest`, `enrol_cohort` und `enrol_meta`; keine Tabellen, keine eigenen Daten; die Deinstallation lässt Einschreibemethoden und Einschreibungen unverändert.
- Prüfung mit den Einstellungen und der Validierung der Kern-Plugins (Pflicht zum Schlüssel, Kennwortregeln, Gruppenschlüssel, doppelte Kohorte, erlaubte Kurse).
- Recht `local/ltqenrol:manage` zusätzlich zu `moodle/course:enrolconfig` und dem Recht des jeweiligen Kern-Plugins; Eintrag in der Kursnavigation.
- Feature-Schlüssel `local_ltqenrol` (harte Abhängigkeit `local_ltqconsole`), Privacy Provider `null_provider`.
- Tests: PHPUnit und Behat ohne JavaScript sowie Barrierefreiheit mit axe geschrieben; CI-Matrix mit sechs Einträgen. Bisher nicht ausgeführt (siehe QA-Bericht).
