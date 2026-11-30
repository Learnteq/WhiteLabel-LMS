# Abdeckung der Anforderungen durch Stories (generiert)

Erzeugt durch `tools/check_all.py` aus `anforderungen-checkliste.md` und den Story-Dateien. Nicht von Hand bearbeiten.

Zählung: Stories (ohne Won't), deren Hinweise die Anforderungs-ID nennen.

| ID | Anforderung | MVP | R1.5 | R2 | R3 | Status |
|---|---|---|---|---|---|---|
| R-OS-01 | Theme und eigene Plugins GPLv3, Abhängigkeiten nur GPL-kompatibel | 1 | 0 | 1 | 0 | abgedeckt |
| R-OS-02 | Betriebs-Stack Open Source (Kubernetes, PostgreSQL/MariaDB, Redis, Nextcloud, Collabora, BigBlueButton, offenes Monitoring und Backup) | 6 | 2 | 3 | 1 | abgedeckt |
| R-OS-03 | Offene Standards: LTI 1.3, SCORM, cmi5, xAPI, H5P, QTI, Open Badges 3.0, OneRoster, SAML2, OIDC, CalDAV/iCal | 8 | 4 | 12 | 3 | abgedeckt |
| R-OS-04 | Kein Lock-in: vollständige Datenportabilität (Kurse, Nutzer, Bewertungen, Konfiguration, Branding), selbst hostbar, Betreiberwechsel | 9 | 5 | 4 | 3 | abgedeckt |
| R-OS-05 | Lizenz-Header, REUSE, SBOM je Release, Lizenz-Check in CI, Third-Party-Hinweise | 3 | 0 | 1 | 0 | abgedeckt |
| R-OS-06 | Keine proprietären Drittplugins gebündelt | 2 | 0 | 0 | 1 | abgedeckt |
| R-OS-07 | Upstream first: Beiträge an Moodle und Drittplugins statt lokaler Patches | 3 | 0 | 1 | 0 | abgedeckt |
| R-OS-08 | Öffentliche Repositories, Changelogs, Dokumentation | 4 | 0 | 2 | 0 | abgedeckt |
| R-OS-09 | Geschäftsmodell über Hosting, Betrieb, Support, SLA, Einrichtung, Migration, Beratung | 1 | 0 | 2 | 0 | abgedeckt |
| R-CC-01 | Kein Core-Hack, nur offizielle Erweiterungspunkte | 8 | 5 | 8 | 1 | abgedeckt |
| R-CC-02 | Jede Funktion als Modul mit Feature-Flag, pro Instanz und wo sinnvoll pro Kategorie/Kurs, ohne Datenverlust und Fehler | 12 | 6 | 9 | 1 | abgedeckt |
| R-CC-03 | Deinstallation hinterlässt sauberes Standard-Moodle | 4 | 1 | 3 | 0 | abgedeckt |
| R-VK-01 | Moodle 5.1, 5.2, 5.3 LTS; vorbereitet auf 6.0 (5.0 gestrichen, ADR-0029; Upgrade-Pfad von 5.0 bleibt getestet) | 2 | 0 | 1 | 0 | abgedeckt |
| R-VK-02 | Brüche berücksichtigen: Bootstrap 5, public-Ordner, React, Moodle Design System, Composer, Dark Mode in Boost | 3 | 0 | 0 | 0 | abgedeckt |
| R-VK-03 | Feature Detection mit Fallback | 3 | 1 | 0 | 0 | abgedeckt |
| R-VK-04 | CI-Matrix Moodle x PHP x PostgreSQL/MariaDB/MySQL, Upgrade-Tests zwischen allen Versionen | 3 | 0 | 0 | 0 | abgedeckt |
| R-UX-01 | Kernaufgaben max. 3 Klicks, progressive Disclosure, sinnvolle Defaults | 27 | 17 | 22 | 2 | abgedeckt |
| R-UX-02 | Setup-Assistent, kontextuelle Hilfe, durchsuchbare Einstellungen, Live-Vorschau | 7 | 3 | 3 | 0 | abgedeckt |
| R-UX-03 | SUS ≥ 80, Task-Success-Rate je Persona | 1 | 0 | 1 | 0 | abgedeckt |
| R-SEC-01 | OWASP ASVS L2, Moodle Security Guidelines, Capability-Checks, sesskey, Sanitizing | 17 | 10 | 9 | 2 | abgedeckt |
| R-SEC-02 | CSP ohne Inline-Skripte | 1 | 0 | 0 | 0 | abgedeckt |
| R-SEC-03 | SBOM, automatische Schwachstellenscans, Security-Review vor jedem Release | 5 | 0 | 2 | 1 | abgedeckt |
| R-SEC-04 | Responsible Disclosure, security.txt | 1 | 0 | 0 | 0 | abgedeckt |
| R-DS-01 | Privacy Provider in jedem Plugin, Export und Löschung, Datenminimierung | 12 | 14 | 19 | 7 | abgedeckt |
| R-DS-02 | Keine externen CDNs, Fonts, Tracker; alle Assets lokal | 7 | 0 | 2 | 0 | abgedeckt |
| R-DS-03 | AVV- und TOM-fähige Doku, Hosting nur DE/EU | 6 | 4 | 9 | 3 | abgedeckt |
| R-KI-01 | Ohne KI vollständig nutzbar; KI optionaler Aufsatz | 2 | 0 | 2 | 0 | abgedeckt |
| R-KI-02 | Default aus; Aktivierung pro Funktion, Mandant, optional Kategorie, Kurs, Rolle | 1 | 0 | 4 | 1 | abgedeckt |
| R-KI-03 | Eigenes Paket mit eigenem Präfix; Theme, Builder, Kern-Plugins ohne KI-Code; neutrale Erweiterungspunkte | 3 | 2 | 1 | 1 | abgedeckt |
| R-KI-04 | Nur Moodle AI Subsystem; Provider frei wählbar, bevorzugt selbst gehostete Open-Weight-Modelle | 1 | 0 | 1 | 2 | abgedeckt |
| R-KI-05 | Rückstandsfreies Abschalten und Deinstallieren | 0 | 0 | 4 | 2 | nach MVP (geplant) |
| R-KI-06 | Keine KI-UI, solange aus; wenn an: gekennzeichnet, optional, editierbar, als KI-generiert markiert | 1 | 0 | 4 | 6 | abgedeckt |
| R-KI-07 | Mensch entscheidet: keine automatische Benotung, Zulassung, Prüfungsaufsicht, Verhaltens-/Emotionsanalyse; Freigabe bei Personenauswirkung | 1 | 0 | 2 | 1 | abgedeckt |
| R-KI-08 | EU-AI-Act-Einstufung je Funktion; Hochrisiko nur nach Freigabe des Auftraggebers | 1 | 0 | 1 | 1 | abgedeckt |
| R-KI-09 | Kein Training mit Nutzerdaten, Minimierung, Audit-Log, Kosten-/Nutzungslimits je Mandant, DSFA-Vorlage | 0 | 0 | 7 | 5 | nach MVP (geplant) |
| R-KI-10 | KI-Readiness: Datenstrukturen, Metadaten, Kompetenzmodelle, Events/xAPI, APIs | 4 | 5 | 7 | 1 | abgedeckt |
| R-KI-11 | SaaS: KI als separates Add-on | 1 | 0 | 1 | 1 | abgedeckt |
| R-KI-12 | Testsuite zweimal: ohne und mit KI-Paket | 0 | 0 | 3 | 0 | nach MVP (geplant) |
| R-A11Y-01 | WCAG 2.2 AA, EN 301 549, BITV 2.0, BFSG | 24 | 4 | 6 | 3 | abgedeckt |
| R-A11Y-02 | Tastatur, Screenreader, Kontraste, Fokusführung, reduzierte Bewegung, Zoom 400 % | 25 | 7 | 5 | 3 | abgedeckt |
| R-A11Y-03 | Builder verhindert barrierearme Inhalte (Prüfungen, Pflicht-Alt-Text, Kontrastwarnung) | 3 | 0 | 4 | 1 | abgedeckt |
| R-A11Y-04 | Barrierefreiheitserklärung generierbar | 2 | 1 | 1 | 1 | abgedeckt |
| R-FX-01 | White-Label pro Mandant: Logo, Farben, Fonts, Domain, Login, E-Mail-Templates, Texte | 7 | 7 | 6 | 1 | abgedeckt |
| R-FX-02 | Mehrsprachig inkl. RTL | 1 | 1 | 2 | 3 | abgedeckt |
| R-FX-03 | Konfiguration als Preset (JSON) export-/importierbar, per CLI ausrollbar | 1 | 2 | 3 | 0 | abgedeckt |
| R-PERF-01 | Core Web Vitals grün (LCP < 2,5 s, INP < 200 ms, CLS < 0,1) | 3 | 0 | 1 | 1 | abgedeckt |
| R-PERF-02 | Lighthouse ≥ 95 Performance, Accessibility, Best Practices | 3 | 0 | 0 | 0 | abgedeckt |
| R-PERF-03 | Feste CSS- und JS-Budgets des Themes | 1 | 0 | 0 | 1 | abgedeckt |
| R-DES-01 | Design-System mit Tokens (kompatibel zum Moodle Design System), Light/Dark, Komponentenbibliothek, Motion-Richtlinien | 6 | 0 | 3 | 0 | abgedeckt |
| R-DES-02 | Fonts und Icons nur freie Lizenzen, lokal | 2 | 0 | 1 | 0 | abgedeckt |
| R-PROD-01 | SaaS: Self-Service-Bestellung, automatische Provisionierung, Pakete nach Nutzer-/Kurszahl und Funktionsumfang | 14 | 0 | 3 | 1 | abgedeckt |
| R-PROD-02 | White-Label für Partner/Reseller | 1 | 1 | 9 | 3 | abgedeckt |
| R-PROD-03 | Managed/On-Premise für Enterprise | 0 | 0 | 2 | 2 | nach MVP (geplant) |
| R-PROD-04 | Branding pro Mandant, Billing, Monitoring, Backups, gestaffelte Updates | 19 | 1 | 5 | 4 | abgedeckt |
| R-PROD-05 | Theme: Child von Boost, Builder (Startseite, Landingpages, Dashboard, Kurs-Startseiten, Login), Blockbibliothek, Revisionen, Rollenrechte, strukturierte Daten, Mustache | 6 | 3 | 5 | 1 | abgedeckt |
| R-PROD-06 | Mindestens 10 Layouts/Starter-Sites | 1 | 1 | 2 | 0 | abgedeckt |
| R-PROD-07 | Zentrale Steuerkonsole für Feature-Flags und Presets | 3 | 2 | 1 | 0 | abgedeckt |
| R-PROD-08 | Optionale Schnittstellen zu Learnteq-Vorhaben (Page Builder, Management Console, App, Portal), keine Abhängigkeit | 0 | 0 | 1 | 0 | nach MVP (geplant) |
| R-PROD-09 | Zielgruppen: Hochschulen, Schulen, Unternehmen, Verbände, Bildungsanbieter, öffentliche Hand; DACH zuerst | 3 | 9 | 13 | 1 | abgedeckt |
| R-PROD-10 | Markenrecht: „Moodle“ nicht im Produktnamen | 1 | 0 | 2 | 2 | abgedeckt |
| R-DOD-01 | Alle Versionen, alle Tests grün; ohne KI-Paket vollständig | 1 | 0 | 0 | 0 | abgedeckt |
| R-DOD-02 | WCAG 2.2 AA automatisch und manuell geprüft | 2 | 1 | 1 | 0 | abgedeckt |
| R-DOD-03 | Privacy Provider, Security-Review | 2 | 1 | 0 | 0 | abgedeckt |
| R-DOD-04 | GPLv3, REUSE, SBOM; Feature-Flag; saubere Deinstallation | 2 | 0 | 0 | 0 | abgedeckt |
| R-DOD-05 | Dokumentation für Admins, Lehrende, Entwickler | 2 | 0 | 2 | 0 | abgedeckt |

Nicht abgedeckt: keine

Erst nach dem MVP abgedeckt: keine
