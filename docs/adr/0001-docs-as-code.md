# ADR-0001: Dokumentation als Docs-as-Code

- Status: angenommen · Datum: 2026-11-07
- Kontext: Ergebnisse aller Phasen müssen versioniert, prüfbar und öffentlich publizierbar sein (Open-Source-Anforderung, öffentliche Doku).
- Entscheidung: Alle Ergebnisdokumente als Markdown unter `docs/`, ADRs unter `docs/adr/`. Später Teil des öffentlichen Repositorys; Lizenz der Doku CC BY-SA 4.0 (vorläufig, final in ADR zur Open-Source-Strategie, Phase 5).
- Alternativen: Wiki (nicht versioniert mit Code), Confluence (proprietär, Lock-in).
- Konsequenzen: Review per Pull Request; Linting (Markdown, verbotene Zeichen) in CI möglich.
