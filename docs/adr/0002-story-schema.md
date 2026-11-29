# ADR-0002: Persona-, Epic- und Story-Schema mit stabilen IDs

- Status: angenommen · Datum: 2026-11-07
- Kontext: Alle Folgephasen (Plugin-Matrix, Pain Points, Gap-Matrix, Architektur, Tests) müssen Stories referenzieren. Es lagen keine User Stories vom Auftraggeber vor.
- Entscheidung: Personas P01 bis P10, Epics E01 bis E29 entlang der Nutzerreise, Stories `US-Exx-nnn` mit Pflichtfeldern (Persona, Story, MoSCoW, Release, Komponente, Modul, Herkunft, AK Given/When/Then). IDs sind stabil und werden nie neu vergeben. Komponente aus festem Vokabular: Theme, Plugin, KI-Paket, SaaS. Alle Stories als „abgeleitet“ markiert, bis Interviews sie bestätigen.
- Alternativen: Freitext-Backlog (nicht referenzierbar); direkt Jira (Abhängigkeit, Werkzeugwahl offen).
- Konsequenzen: Index wird per Skript aus den Story-Dateien erzeugt (`docs/phase-1/tools/build_index.py`); Import in ein Ticketsystem jederzeit möglich (CSV).
