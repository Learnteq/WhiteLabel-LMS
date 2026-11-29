# ADR-0003: Release-Schnitt MVP/R2/R3 und KI nie im MVP

- Status: angenommen · Datum: 2026-11-07 · Ergänzt durch: [ADR-0025](0025-mvp-kern-und-team.md) (Release R1.5)
- Kontext: Implementierungsreihenfolge laut Auftrag: Theme und Tokens, Builder, Plugins nach MVP, zuletzt KI-Paket. KI ist standardmäßig aus und darf nicht Teil der Basispakete sein.
- Entscheidung: MVP = verkaufsfähiges SaaS-Basispaket DACH, vollständig ohne KI. Stories der Komponente KI-Paket sind frühestens R2. Neutrale Erweiterungspunkte (E28) sind MVP, damit spätere Erweiterungen ohne Umbau andocken. Funktionen mit Hochrisiko- oder Verbotseinstufung nach EU AI Act sind Won't, bis der Auftraggeber ausdrücklich freigibt.
- Alternativen: KI im MVP als Differenzierung (widerspricht Auftrag, erhöht Compliance-Risiko).
- Konsequenzen: Positionierung „ohne KI-Zwang“ ab Tag 1; KI-Add-on als eigene Umsatzquelle ab R2.
- Hinweis (2026-11-14): Mit [ADR-0025](0025-mvp-kern-und-team.md) (MVP-Kern, Option B) liegt zwischen MVP und R2 das Release R1.5 mit 65 Stories. Gültige Release-Werte sind damit MVP, R1.5, R2, R3 und n/a. Die Regel dieser ADR gilt unverändert auch für R1.5: Stories der Komponente KI-Paket sind frühestens R2.
