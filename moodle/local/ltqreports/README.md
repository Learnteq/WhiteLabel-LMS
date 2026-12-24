# local_ltqreports: Berichtsvorlagen

Acht fertige Vorlagen für die eigenen Berichte des Moodle Report Builders zu Kursabschluss, Aktivität und Einschreibungen (US-E10-001). Ein Klick auf eine Vorlage erstellt einen gewöhnlichen eigenen Bericht des Kerns, in dem Spalten, Bedingungen und Filter schon gesetzt sind. Das Plugin bringt keine eigenen Datenquellen mit und ändert den Kern nicht.

Stand: Version 0.1.0, Reifegrad Alpha. Enthalten ist nur die Teilfunktion Berichtsvorlagen. Aggregation mit Mindestgruppengröße (US-E10-004), Exportprotokoll (US-E10-005) und Empfängerregeln (US-E10-006) sind nicht enthalten.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `local_ltqreports`.
- Ordner nach `public/local/ltqreports` kopieren und `php admin/cli/upgrade.php` ausführen. Keine Einstellungsseite.
- Die eigenen Berichte des Kerns müssen eingeschaltet sein (`enablecustomreports`, Standard: ein).

## Aufruf und Rechte

- Auf der Seite „Eigene Berichte“ des Kerns (`/reportbuilder/index.php`) steht im Seitenkopf der Knopf „Berichtsvorlagen“ (Hook `\core\hook\output\before_http_headers`, Kopfaktion der Seite).
- Zusätzlich: Website-Administration > Berichte > Report Builder > Berichtsvorlagen, Adresse `/local/ltqreports/index.php`.
- Das Plugin hat kein eigenes Recht. Es gelten die Regeln des Kerns für das Erstellen eigener Berichte: `moodle/reportbuilder:edit` oder `moodle/reportbuilder:editall` im Systemkontext.
- Mit ausgeschaltetem Feature-Schlüssel fehlen Knopf und Menüeintrag; die Seite zeigt einen Hinweis und keine Knöpfe. Berichte, die schon erstellt wurden, bleiben unverändert nutzbar (AK3).

## Vorlagen

| Schlüssel | Name | Quelle des Kerns | Inhalt |
|---|---|---|---|
| `coursecompletion` | Kursabschluss je Kurs | Kursteilnehmer/innen | Kurs, Person, abgeschlossen, Abschlussdatum; nur aktive Einschreibungen, ohne gesperrte Konten |
| `completionbycourse` | Abschlussquote je Kurs | Kursteilnehmer/innen | Kurs, Zahl der Einschreibungen, Zahl der Abschlüsse, Anteil abgeschlossen |
| `completionbycategory` | Abschluss je Kategorie | Kursteilnehmer/innen | Kursbereich, Zahl der Einschreibungen, Anteil abgeschlossen |
| `inactive30` | Inaktive Teilnehmende, 30 Tage | Nutzer/innen | Person, E-Mail, letzter Zugriff; letzter Zugriff vor mehr als 30 Tagen oder nie, ohne gesperrte Konten |
| `enrolmentsperiod` | Einschreibungen je Zeitraum | Kursteilnehmer/innen | Kurs, Person, Einschreibemethode, Zeitpunkt; Bedingung „letzte 30 Tage“ |
| `enrolmentsbycourse` | Einschreibungen je Kurs, letzte 30 Tage | Kursteilnehmer/innen | Kurs, Zahl der Einschreibungen; Bedingung „letzte 30 Tage“ |
| `courseaccess` | Letzter Kurszugriff | Kursteilnehmer/innen | Kurs, Person, letzter Zugriff auf den Kurs |
| `neveraccessed` | Eingeschrieben, nie im Kurs | Kursteilnehmer/innen | Kurs, Person, Zeitpunkt der Einschreibung; Bedingung „kein Kurszugriff“ |

- Eine Vorlage ist eine JSON-Datei in `reporttemplates/` (07, Abschnitt 4.8): `version`, `order`, `source` (Klasse der Datenquelle), `columns` (Kennung, optional `aggregation`, `heading` als Sprachschlüssel, `sort`), `conditions`, `conditionvalues`, `filters`. Name und Beschreibung sind die Sprachschlüssel `template_<Schlüssel>` und `template_<Schlüssel>_desc`.
- **Abschlussanteil:** Die Spalte des Kerns rechnet nur über Teilnehmende mit einem Abschlussdatensatz (`course_completions`). Wer eingeschrieben ist und noch keinen Datensatz hat (Kurs ohne Abschlussverfolgung, oder die geplante Aufgabe des Kerns ist noch nicht gelaufen), zählt bei den Einschreibungen, aber nicht im Anteil. Deshalb zeigen die beiden Vorlagen mit Anteil daneben die Zahl der Abschlüsse; in der Liste je Person bleibt der Status dann leer. Ein Anteil über alle Einschreibungen bräuchte eine eigene Spalte und ist nicht umgesetzt.
- „Einschreibungen“ zählt Einschreibungen, nicht Personen: wer über zwei Methoden in einem Kurs eingeschrieben ist, zählt zweimal.
- Eigene Spaltenüberschriften (Einschreibungen, Abgeschlossen, Anteil) und der Name des Berichts werden beim Erstellen in der Sprache der erstellenden Person gespeichert und danach nicht mehr übersetzt.
- Ist die Höchstzahl eigener Berichte der Website erreicht, weist die Seite darauf hin.
- Der erstellte Bericht trägt den Namen der Vorlage in der Sprache der erstellenden Person und ist danach frei bearbeitbar. Die Vorlage bleibt unverändert; mehrere Berichte aus derselben Vorlage sind unabhängig (AK2).
- Passt eine Vorlage nicht zur Datenquelle der Website (unbekannte Spalte, unzulässige Aggregation), entsteht kein Bericht; die Seite meldet die Vorlage.
- Die Tabelle `local_ltqreports_origin` merkt sich je Bericht Schlüssel und Version der Vorlage. Die Seite zeigt daraus die Zahl der Berichte je Vorlage. Wird ein Bericht gelöscht, verschwindet der Eintrag (Ereignis `report_deleted`).

## Grenzen und Abweichungen

- AK1 nennt die Seite „Benutzerdefinierte Berichte“ als Ort der Vorlagen. Der Kern bietet dort keinen Erweiterungspunkt für eine Auswahl. Die Seite bekommt deshalb einen Knopf im Seitenkopf, die Auswahl steht auf einer eigenen Seite.
- Die Quoten zählen Einschreibungen, nicht Personen: Wer über zwei Einschreibemethoden in einem Kurs ist, zählt doppelt. Das entspricht den Zeilen der Datenquelle des Kerns.
- „Inaktiv“ bezieht sich in `inactive30` auf den letzten Zugriff auf die Website, nicht auf einen einzelnen Kurs. Für Kurse gibt es `courseaccess` und `neveraccessed`; der Filter des Kerns für den letzten Kurszugriff kennt „vor mehr als N Tagen“ nicht.
- Die Berichte zeigen Personen ohne Mindestgruppengröße. Wer sie sieht, regeln die Zielgruppen des Report Builders. Die Unterdrückung kleiner Gruppen (US-E10-004) ist nicht Teil dieser Version.
- Eine neue Version einer Vorlage ändert bestehende Berichte nicht.

## Deinstallation

Entfernt die Tabelle `local_ltqreports_origin` und über `\local_ltqconsole\api\lifecycle::purge` die Konsolendaten des Feature-Schlüssels. Die erstellten Berichte sind Berichte des Kerns und bleiben.

## Datenschutz

Privacy Provider `null_provider` (Muster P0): Die Tabelle enthält keinen Personenbezug. Die Berichte gehören zum Report Builder des Kerns und zu dessen Privacy Provider.

## Barrierefreiheit

Tabelle mit Beschriftung, Spalten- und Zeilenköpfen; jeder Knopf nennt im zugänglichen Namen seine Vorlage. `tests/behat/accessibility.feature` prüft die Seite mit axe, auch bei 320 Pixeln und mit ausgeschaltetem Feature.

## Tests

- PHPUnit: `tests/local/creator_test.php` (jede Vorlage wird gebaut und ausgeführt, Inhalte, Rechte, Feature-Schlüssel, fehlerhafte Definitionen), `tests/lifecycle_test.php`.
- Behat: `tests/behat/templates.feature`, `tests/behat/accessibility.feature`.
- Stand der Ausführung: siehe QA-Bericht `docs/qa/berichte/local_ltqreports-0.1.0-qa-bericht.md`.

## Lizenz

GPL-3.0-or-later.
