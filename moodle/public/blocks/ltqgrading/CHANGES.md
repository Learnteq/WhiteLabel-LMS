# Änderungen block_ltqgrading

## 0.1.0 (unveröffentlicht)

- Block „Zu bewerten“ für das Dashboard von Lehrenden (US-E02-006): Aktivitäten mit offenen Bewertungen über alle Kurse, Zahl offener Abgaben je Aktivität, älteste Abgabe und Frist, sortiert nach der ältesten offenen Abgabe; Zusammenfassung und Leerzustand „Alles bewertet“; kein Block für Personen ohne Bewertungsrecht, für Gäste und bei ausgeschaltetem Flag.
- Quellen für Aufgaben (auch Teamabgaben, weitere Versuche, anonyme Bewertung), Tests mit von Hand zu bewertenden Fragen und Foren mit Bewertung des ganzen Forums; weitere Module über den Hook `source_registration`.
- Rechte je Aktivität, verborgene Aktivitäten nur mit Recht, getrennte Gruppen mit Gruppierung, nur aktive Einschreibungen, keine Bewertenden als Teilnehmende, keine Namen von Teilnehmenden.
- `open.php` öffnet bei Aufgaben und Tests die Bewertungsansicht der ersten offenen Abgabe in einem Klick; Foren öffnen die Forumsseite mit dem Bewerter des Kerns (zweiter Klick, OP-7.G02).
- MUC-Cache je Person mit Kurs-Signatur und Stempeln je Kurs über Ereignis-Beobachter; Höchstalter 5 Minuten; je Quelle eine Abfrage für alle Aktivitäten.
- Web Service `block_ltqgrading_get_items` (AJAX, nur eigene Daten, Paginierung, `featuredisabled`).
- Barrierefreie Darstellung ohne JavaScript: geordnete Liste mit vollständigen Linktexten, `details` für weitere Einträge, Farben aus den Tokens von `theme_ltq`.
- Feature-Flag `block_ltqgrading` (harte Abhängigkeit `local_ltqconsole`), Privacy `null_provider` (Muster P0), Deinstallation mit Entfernen der Flags.
- Tests: PHPUnit einschließlich Leistungstest mit 50 Kursen, Behat ohne JavaScript und Barrierefreiheit mit axe; CI-Matrix mit sechs Einträgen.
- Reparatur nach QA-Runde 1 (QA-Bericht `docs/qa/berichte/block_ltqgrading-0.1.0-qa-bericht.md`): Stempel je Kurs bei Overrides, Rollendefinitionen, gelöschten Gruppen, Gruppierungen und geänderten Konten (Sperrung); Zustand des Feature-Flags je Kurs in der Signatur; Aufgaben mit Punktbewertung und Feedback ohne Note zählen wie im Kern als bewertet; Teamabgaben ohne aktives Mitglied zählen nicht; Forenquelle prüft Einschreibung, Rolle und Gruppen je Person statt je Beitrag; Kontexte in einer Anweisung; `perpage` Standard 50, höchstens 500.
