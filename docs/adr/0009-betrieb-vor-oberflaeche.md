# ADR-0009: Betriebsstabilität ist MVP-Kern (Ergebnis Phase 3)

- Status: angenommen · Datum: 2026-11-14 · Stories: US-E23-010 (hochgestuft), US-E23-014, US-E23-015, US-E29-007/AK4 · Grundlage: Phase 3, PP-01, PP-02, PP-03, PP-09, PP-21
- Kontext: Die vier gewichtigsten Moodle-Pain-Points nach Phase 3 sind Betriebsprobleme: Lastausfälle in Prüfungen, riskante Upgrades, Plugin-Brüche, der Strukturwechsel auf den public-Ordner in 5.1. Automatische Skalierung stand bisher nur auf Could/R2.
- Entscheidung: Automatische Skalierung (US-E23-010) ist Must/MVP. Prüfungskapazität lässt sich vorab reservieren (US-E23-014). Der Upgrade-Test über den public-Wechsel ist Pflicht (US-E29-007/AK4). Hersteller-Support mit zugesagten Reaktionszeiten ist Teil jedes Pakets (US-E23-015). Die Positionierung stellt „Moodle ohne Upgrade- und Ausfallrisiko“ gleichrangig neben das neue Design.
- Alternativen: Skalierung erst in R2 (würde den häufigsten Abwanderungsgrund im MVP unbeantwortet lassen).
- Konsequenzen: Höherer Infrastrukturaufwand im MVP (Lasttests, HPA, Kapazitätsplanung). Phase 5 muss Lastprofile und Kosten je Paket berechnen; Phase 8 nutzt Stabilität als Verkaufsargument.
