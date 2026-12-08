# Änderungen local_ltqtemplates

## 0.1.0 (unveröffentlicht)

- Kursvorlagen-Bibliothek (US-E05-001, US-E05-002): Tabellen `local_ltqtemplates_tpl`, `_ver`, `_cat` und `_use` nach 07, Abschnitt 4.7, ergänzt um Alternativtext des Vorschaubilds, Umfang je Version und „Alle Kategorien“.
- „Als Vorlage veröffentlichen“ in der Kursverwaltung (`extend_navigation_course`): Name, Beschreibung, Vorschaubild mit Alternativtext oder dekorativ, Zielkategorien, Status; jede Veröffentlichung ist eine neue, unveränderliche Version als Kurssicherung des Kerns ohne Nutzerdaten mit SHA-256.
- „Kurs aus Vorlage erstellen“ in der Kategorieverwaltung (`extend_navigation_category_settings`) und als Hinweis im Formular „Neuen Kurs anlegen“ (Hook `core_course\hook\after_form_definition`): Vorlage, Titel und Kategorie in einem Formular, Erzeugung synchron mit `create_course()` und der Wiederherstellung des Kerns im Importmodus ohne Nutzerdaten.
- Vorlagenbibliothek für Administration und Kursautorinnen: Liste, Bearbeiten, Freigeben, Zurückziehen, Löschen; Aufbewahrung der Sicherungsdateien über die Einstellung `keepversions` (Standard 10).
- Sicherheit: gesperrte Inhaltseinstellungen der Sicherung bleiben gesperrt, Dateien ohne Personenbezug, Vorschaubilder nur für berechtigte Personen, sichere Einstellungen der Wiederherstellung ausdrücklich gesetzt.
- Fünf Startvorlagen (Seminar mit Hausarbeit, Selbstlernkurs, Pflichtschulung, Schulfach, Blended Learning) in Deutsch und Englisch, Tests und Feedbacks ohne Fragen für Lernende verborgen, erzeugt nach der Installation durch eine Ad-hoc-Aufgabe, aus der Bibliothek oder per `cli/install_starters.php`.
- Web Services `local_ltqtemplates_get_templates`, `_create_course`, `_publish_template`, `_get_job_status`; Ereignisse `template_published`, `template_version_created`, `template_retired`, `course_created_from_template`.
- Rechte `local/ltqtemplates:use` (Kursbereich) und `local/ltqtemplates:manage` (Kurs; Freigabe für eine Kategorie nur mit dem Recht in dieser Kategorie, für alle Kategorien im Systemkontext); Feature-Flag `local_ltqtemplates` (harte Abhängigkeit `local_ltqconsole`).
- Privacy Provider nach Muster P2, Beobachter für gelöschte Kurse, Kategorien und Personen.
- Tests: PHPUnit einschließlich Leistungstest mit Abfragezählung, Behat ohne JavaScript, Barrierefreiheit mit axe in Boost und `theme_ltq` einschließlich aller Aktivitäten der aus den Startvorlagen erzeugten Kurse; CI-Matrix mit sechs Einträgen.
