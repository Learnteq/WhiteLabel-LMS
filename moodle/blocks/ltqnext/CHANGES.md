# Änderungen block_ltqnext

## 0.1.0 (unveröffentlicht)

- Block „Als Nächstes“ für Dashboard und Kursseite (US-E02-001, US-E03-001): Fristen aus den Aktionsereignissen des Kalenders zuerst, sortiert nach Frist mit überfälligen oben, danach je Kurs die Aktivität zum Weitermachen in der Reihenfolge der Kurse; nur sichtbare, verfügbare und offene Aktivitäten in sichtbaren Kursen mit aktiver Einschreibung als Lernende.
- „Weiter lernen“ zur zuletzt besuchten offenen Aktivität (Log-Store, nur lesend), sonst zur nächsten offenen in der Reihenfolge der Kursseite mit Unterabschnitten; „Kurs starten“ mit der ersten Aktivität; Fortschritt in Prozent nur mit Aktivitätsabschluss.
- Leerzustände „Alles erledigt“ und „Noch keine Kurse“ mit Link zum Kurskatalog; Block ohne Inhalt bei ausgeschaltetem Flag, für Gäste und in Kursen ohne Aktivitäten.
- Barrierefreie Darstellung: Überschriftenstruktur, Linkbeschriftung aus Aktivität, Kurs und Frist, Fristen als Text, Schaltfläche mit `aria-expanded`, 320 px; Farben aus den Tokens von `theme_ltq`.
- Persönlicher Fortschritt (US-E08-005): einmalige Meilenstein-Mitteilung bei 25, 50, 75 und 100 % auf der Kursseite; freiwilliges eigenes Zieldatum je Kurs im Block mit „Im Plan“ bzw. „x Aktivitäten hinter Ihrem Plan“, als private Nutzerpräferenz mit Privacy Provider und Deinstallation.
- Nutzerpräferenzen für eingeklappte Liste und Anzahl weiterer Einträge, mit und ohne JavaScript; AMD-Modul `block_ltqnext/preferences`.
- MUC-Cache je Person mit Signatur der Kurse, Hook `after_cm_completion_updated`, Ereignis-Beobachtern und Höchstalter; Fristen getrennt von den Besuchen zwischengespeichert.
- Web Service `block_ltqnext_get_items` (AJAX, nur eigene Daten, Paginierung, `featuredisabled`).
- Feature-Flag `block_ltqnext` (harte Abhängigkeit `local_ltqconsole`), Privacy Provider (Muster P1), Deinstallation mit Entfernen von Präferenzen und Flags.
- Tests: PHPUnit einschließlich Leistungstest mit 50 Kursen und 500 Aktivitäten, Behat ohne JavaScript und Barrierefreiheit mit axe; CI-Matrix mit sechs Einträgen.
- Reparatur nach QA-Runde 1 (QA-Bericht `docs/qa/berichte/block_ltqnext-0.1.0-qa-bericht.md`): Feature-Flag je Kurs und Kursbereich auch auf dem Dashboard und im Web Service; Cache-Stempel je Kurs bei Overrides, Rollendefinitionen, gelöschten Gruppen und Gruppierungen; Gäste im Web Service abgewiesen und nicht zwischengespeichert; letzte Besuche über den Index `user-module`; Fortschritt ohne Abfragen je Aktivität bei Voraussetzungen auf Abschluss oder Datum; weitere Seiten von Aktionsereignissen, wenn Ereignisse verworfen werden; Zustand `nolearning` statt „Alles erledigt“ für Personen ohne Lernkurs; Kurse ohne Abschluss auf dem Dashboard; Quelle `next` statt `continue` für nie besuchte Aktivitäten; `perpage` Standard 50, höchstens 500.
