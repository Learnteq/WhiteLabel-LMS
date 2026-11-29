# Phase 1: Personas

Stand: 2026-11-07 · Herkunft: **abgeleitet** (keine User Stories vom Auftraggeber beigefügt).
Grundlage: Zielgruppen und Anforderungen aus dem Auftrag, Erfahrungswerte aus dem Moodle-Hosting.
Validierung in Interviews (je Persona mindestens 5) ist offener Punkt OP-1.01.

Kennzeichnung: **[F]** Fakt aus Auftrag · **[A]** Annahme, zu validieren

| ID | Persona | Kontext | Ziele | Pain Points (Ausgangslage Moodle) | Erfolgsmaß |
|---|---|---|---|---|---|
| P01 | **Lea, Lernende** (Studentin, Azubi, Mitarbeitende) | nutzt die Plattform mobil und am Laptop, 2 bis 10 Kurse parallel | schnell sehen, was als Nächstes zu tun ist; Fortschritt verstehen; Nachweise erhalten | unübersichtliches Dashboard, lange Kursseiten, unklare Fristen [A] | nächste Aufgabe in 1 Klick, SUS ≥ 80 |
| P02 | **Tobias, Lehrender/Trainer** | betreut 3 bis 15 Kurse, wenig Zeit, mittlere Technikaffinität | Abgaben bewerten, Feedback geben, Teilnehmende im Blick | verschachtelte Bewertungsansichten, viele Klicks, Einstellungsflut [A] | Bewertung einer Abgabe in ≤ 3 Klicks |
| P03 | **Mira, Kursautorin** (Instructional Designerin) | erstellt Kurse und Vorlagen für viele Lehrende | attraktive, barrierefreie Kurse schnell bauen und wiederverwenden | Bearbeitungsmodus umständlich, wenig Gestaltungsfreiheit, keine Vorlagen [A] | Kurs aus Vorlage in < 15 min |
| P04 | **Dr. Kaya, Bildungsmanagerin** (L&D, Studiendekanat, Schulleitung) | verantwortet Programme, Kompetenzen, Budgets | Lernpfade steuern, Wirkung belegen, Pflichtschulungen sicherstellen | Reporting fragmentiert, Export nötig [A] | Programmstatus ohne Export |
| P05 | **Jens, Führungskraft** | Teamleitung, nutzt die Plattform selten | Status seines Teams bei Pflichtschulungen sehen, erinnern | kein Teambezug in Standard-Moodle [A] | Teamstatus in 1 Ansicht |
| P06 | **Sandra, Instanz-Admin** (IT oder E-Learning-Team beim Kunden) | betreut eine Instanz neben anderen Aufgaben | einrichten, branden, Funktionen schalten, Nutzer anbinden | hunderte Einstellungen, Plugin-Wildwuchs, riskante Updates [A] | Ersteinrichtung in < 1 h per Assistent |
| P07 | **Marco, Partner-/Reseller-Admin** | Bildungsanbieter oder IT-Dienstleister mit eigenen Kunden | Instanzen unter eigener Marke verkaufen, verwalten, abrechnen | kein White-Label-Betrieb ohne eigenes Hosting-Know-how [A] | neue Kundeninstanz in < 10 min |
| P08 | **Learnteq Ops, Plattformbetreiber** | betreibt hunderte Instanzen auf Kubernetes in DE/EU | sicher, automatisiert, gestaffelt aktualisieren; SLAs einhalten | manuelle Updates, Drift zwischen Instanzen [A] | Update-Welle ohne manuellen Eingriff |
| P09 | **Frau Albers, Auditorin** (Datenschutz, Compliance, interne Revision, Prüfstelle) | prüft periodisch | Nachweise zu Schulungen, Datenschutz, Barrierefreiheit, KI-Nutzung | Nachweise verstreut, nicht prüffähig [A] | prüffähiger Bericht ohne IT-Hilfe |
| P10 | **Deniz, Entwickler/Integrator** (zusätzlich, abgeleitet) | Partner- oder Kunden-IT, Community | Schnittstellen nutzen, beitragen, selbst hosten | proprietäre Lücken, fehlende Doku [A] | Selbsthosting nach Doku in < 1 Tag |
