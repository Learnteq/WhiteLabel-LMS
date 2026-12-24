# local_ltqenrol: Einschreibe-Assistent

Eine Seite je Kurs, auf der Lehrende und Manager festlegen, wie Personen in den Kurs kommen: Selbsteinschreibung mit Schlüssel, Gastzugang, Kohortensynchronisation und Meta-Einschreibung (US-E16-005). Der Assistent legt ausschließlich Einschreibemethoden der Kern-Plugins `enrol_self`, `enrol_guest`, `enrol_cohort` und `enrol_meta` an und ändert sie. Er speichert nichts Eigenes und hat keine Tabellen.

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `local_ltqenrol`.
- Ordner nach `public/local/ltqenrol` kopieren und `php admin/cli/upgrade.php` ausführen. Keine Einstellungsseite.
- Die vier Einschreibe-Plugins müssen auf der Website eingeschaltet sein (Website-Administration, Plugins, Einschreibung). Der Kern liefert die Meta-Einschreibung ausgeschaltet aus; ein ausgeschaltetes Plugin fehlt im Assistenten ohne Fehler.

## Aufruf und Rechte

- **Kurs:** Eintrag „Einschreibe-Assistent“ in der Kursnavigation (Rückruf `local_ltqenrol_extend_navigation_course()` in `lib.php`), Adresse `/local/ltqenrol/index.php?id=<Kurs>`.
- Die Seite verlangt den eingeschalteten Feature-Schlüssel, `local/ltqenrol:manage` (Archetypen `editingteacher` und `manager`, Kurskontext) und `moodle/course:enrolconfig` des Kerns.
- Je Methode gilt zusätzlich das Recht des Kern-Plugins (`enrol/self:config`, `enrol/guest:config`, `enrol/cohort:config`, `enrol/meta:config`). Ohne dieses Recht fehlt der Abschnitt; gesendete Werte für ihn werden verworfen.
- Ohne Flag oder Recht fehlt der Eintrag; die Seite meldet `featuredisabled` bzw. die Rechte-Ausnahme des Kerns. Die Startseite hat keinen Assistenten.

## Was die Seite tut

Oben steht die Liste der Einschreibemethoden des Kurses mit Zustand „an“ oder „aus“, so wie der Kern sie benennt, und ein Link auf die Seite „Einschreibemethoden“ des Kerns. Darunter ein Formular mit einem Abschnitt je Methode:

| Abschnitt | Felder | Wirkung |
|---|---|---|
| Selbsteinschreibung mit Schlüssel | an oder aus, Einschreibeschlüssel, Rolle | Schaltet die erste Instanz von `enrol_self` des Kurses ein oder aus und setzt Schlüssel und Rolle; ohne Instanz wird eine mit den Vorgaben des Kern-Plugins angelegt |
| Gastzugang | an oder aus, Schlüssel für Gäste | Wie oben für `enrol_guest` |
| Kohortensynchronisation | Kohorte, Rolle | Legt eine neue Instanz von `enrol_cohort` an; der Kern schreibt die Mitglieder sofort ein und hält sie über seine Ereignisse und seine geplante Aufgabe aktuell (AK2) |
| Meta-Einschreibung | Kurs | Legt eine neue Instanz von `enrol_meta` an; der Kern schreibt die Teilnehmenden des verknüpften Kurses ein |

Regeln:

- Selbsteinschreibung einschalten braucht drei Bedienschritte: Kästchen, Schlüssel, „Änderungen speichern“ (AK1).
- Es gelten die Einstellungen der Kern-Plugins: Pflicht zum Schlüssel (`requirepassword`), Kennwortregeln (`usepasswordpolicy`), bei Gruppenschlüsseln kein Schlüssel, der einem Gruppenschlüssel gleicht. Kohorte und Meta-Kurs prüft die Validierung der Kern-Plugins selbst (keine doppelte Synchronisation, nur erlaubte Kohorten, Rollen und Kurse).
- Beim Ausschalten bleibt die Instanz mit Schlüssel erhalten; sie wird nur deaktiviert. Nichts wird gelöscht.
- Bestehende Kohortensynchronisationen und Meta-Verknüpfungen ändert oder entfernt man auf der Seite des Kerns; der Assistent fügt nur hinzu.
- Weitere Einstellungen (Zeitraum, Höchstzahl, Begrüßungsnachricht, Gruppe) bleiben auf der Seite des Kerns. Hat ein Kurs mehrere Instanzen von `enrol_self` oder `enrol_guest`, bearbeitet der Assistent die erste in der Reihenfolge des Kerns.

## Deinstallation

Die Deinstallation entfernt nur die Flags in der Steuerkonsole. Einschreibemethoden und Einschreibungen gehören dem Kern und bleiben unverändert (AK3).

## Datenschutz

Privacy Provider `null_provider` (Muster P0): keine eigenen personenbezogenen Daten. Die Änderungen protokolliert der Kern mit seinen Ereignissen (`enrol_instance_created`, `enrol_instance_updated`).

## Barrierefreiheit

Formular des Kerns (`moodleform`) mit beschrifteten Feldern und Hilfetexten, ohne eigenes JavaScript bedienbar; Überschriften H2 und H3; der Zustand steht als Text.

## Tests

- PHPUnit: `tests/local/assistant_test.php`, `tests/local/access_test.php`, `tests/lifecycle_test.php`.
- Behat: `tests/behat/assistant.feature` (ohne JavaScript), `tests/behat/accessibility.feature` (axe, auch bei 320 Pixeln).

Stand der Ausführung: siehe QA-Bericht `docs/qa/berichte/local_ltqenrol-0.1.0-qa-bericht.md`.

## Lizenz

GPL-3.0-or-later.
