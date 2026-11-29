# Phase 3: Ergebnis Pain Points

Stand: 2026-11-14 · Status: abgeschlossen, Validierung durch Admin-Interviews offen

> Hinweis: Stand bei Phasenabschluss; aktuelle Zahlen in [../00-zusammenfassung.md](../00-zusammenfassung.md).

## Ergebnis
- **Hauptdokument:** [01-pain-points-top30.md](01-pain-points-top30.md) mit Methodik, Kennzahlen, Heatmap Rolle x Kategorie, Top 30 mit Ursache, Lösung und Story-IDs, Gegenbefunden, „in 5.x gelöst“, Positionierung und Prüfprotokoll.
- **Rohdaten:** `data/quellen-*.json`. Das sind 469 Einträge aus 301 unterschiedlichen URLs von sechs Quellentypen: Bewertungsportale, Peer-Plattformen, Communities, Tracker-Themen über Sekundärquellen, Studien, Betrieb. Dazu kommt `data/cluster.json` mit 45 Themen, 75 Clustern und der Gewichtung.
- **Gewichtung:** unabhängige Quellen x mittlere Schwere x Aktualität. Aktuelle Punkte zählen 1,0, teilweise gelöste 0,6, in 5.x gelöste 0,2.

## Kernbefunde
1. **Die Kritik richtet sich gegen Betrieb und Bedienung, nicht gegen fehlende Funktionen.**
   - Die Funktionen werden zu 93 % positiv bewertet.
   - Die Oberfläche gilt als „veraltet und verwirrend“ (52 % negativ, Capterra-Themenanalyse, Quelle reviews-06).
   - Benutzerfreundlichkeit ist auf allen Plattformen der schwächste Teilwert, zum Beispiel 4,1 bei Capterra und Software Advice.
2. **Die vier gewichtigsten Pain Points sind Betriebsthemen:**
   - Lastausfälle in Prüfungen (PP-01)
   - riskante Upgrades (PP-02)
   - Plugin-Brüche (PP-03)
   - der Wechsel auf den public-Ordner in 5.1 (PP-09)
3. **Im direkten Hochschulvergleich bei Gartner Peer Insights** liegt Moodle bei 4,0 Sternen (75 Reviews) und Canvas bei 4,5 (84 Reviews). Das ist ein Such-Snippet, nicht direkt verifiziert.
4. **Kein Top-30-Pain-Point braucht KI zur Lösung.** Das bestätigt ADR-0003.

## Entscheidungen
- **ADR-0009:** Betriebsstabilität ist MVP-Kern. US-E23-010 „Automatische Skalierung“ ist von Could/R2 auf Must/MVP hochgestuft.
- **10 neue Stories** schließen die Backlog-Lücken:
  - US-E06-015 Notenschema-Assistent
  - US-E06-016 Prüfungsmodus mit Sitzungsschutz, ohne Überwachung
  - US-E06-017 Abgabestatus
  - US-E05-013 Qualitätscheckliste
  - US-E05-014 MINT-Editorprofil
  - US-E02-012 Sekundärnavigation
  - US-E12-015 SCSS-Validierung
  - US-E23-014 Prüfungskapazität
  - US-E23-015 Support mit Reaktionszeiten
  - US-E23-016 Neuerungshinweise
  
  Dazu kommt US-E29-007/AK4 (Upgrade-Test über den public-Ordner). Der Backlog umfasst jetzt 369 Stories, der Validator meldet 0 Fehler.
- **Positionierung für Phase 8:** „Volle Moodle-Funktionalität, moderne Oberfläche, ohne Upgrade- und Ausfallrisiko“. In Demos zeigen wir zuerst Bewertung, Analytics, Mobile und Stabilität.

## Grenzen der Quellenlage
- **Sperren:** G2, Capterra, Gartner, TrustRadius, PeerSpot und OMR waren per Abruf nicht erreichbar. moodle.org, Tracker und Foren sind ebenfalls gesperrt. Alle Belege stammen aus Suchmaschinen-Snippets und sind so gekennzeichnet.
- **Datierung:** Viele Reviews sind undatiert. Bewertungswerte unterscheiden sich je nach Snapshot.
- **Unterbelegte Rollen:** Admins und Entwickler sind schwächer belegt, weil Foren und Tracker fehlen.
- **Prüfung:** Die Prüfung lief gegen die erfassten Snippets, nicht gegen die Originalseiten. Das Kontingent an Websuchen war am Ende aufgebraucht.

## Offene Punkte

| ID | Punkt | Verantwortlich |
|---|---|---|
| OP-3.01 | Belege gegen die Originalseiten prüfen. Dafür die Hosts g2.com, capterra.com, gartner.com, trustradius.com, peerspot.com, omr.com, moodle.org und tracker.moodle.org in der Netzwerkfreigabe zulassen, oder manuell prüfen. | Betreiber der Umgebung / UX-Research |
| OP-3.02 | Admin- und Betreiber-Interviews (P06, P08) zu PP-02, PP-03, PP-23 vor der Priorisierung der Steuerkonsole | UX-Research |
| OP-3.03 | Lastprofil für Prüfungen (gleichzeitige Testteilnahmen je Paket) und Kosten der Skalierung | DevOps, Phase 5 |
| OP-3.04 | Messung der Ausgangslage: SUS auf Standard-Moodle 5.3 mit Testpersonen. Die veröffentlichten Werte liegen bei 57,57 bis 76,98 und sind uneinheitlich. | UX-Research |

## Nächster Schritt
Phase 2 abschließen, sie läuft noch. Danach folgt Phase 4 (Wettbewerbsvergleich). Für Phase 4 ist das Kontingent an Websuchen zu klären, siehe OP-3.01.
