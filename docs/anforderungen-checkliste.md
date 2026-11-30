# Anforderungs-Checkliste aus dem Auftrag

Stand: 2026-11-09 · Quelle: Auftrag „White-Label-LMS [PRODUKTNAME] auf Basis von Moodle“ (2026-11-07).
Jede Anforderung hat eine ID `R-xx-nn`; Stories und Tests referenzieren sie zur Rückverfolgbarkeit.

## R-OS Open Source
- R-OS-01 Theme und eigene Plugins GPLv3, Abhängigkeiten nur GPL-kompatibel
- R-OS-02 Betriebs-Stack Open Source (Kubernetes, PostgreSQL/MariaDB, Redis, Nextcloud, Collabora, BigBlueButton, offenes Monitoring und Backup)
- R-OS-03 Offene Standards: LTI 1.3, SCORM, cmi5, xAPI, H5P, QTI, Open Badges 3.0, OneRoster, SAML2, OIDC, CalDAV/iCal
- R-OS-04 Kein Lock-in: vollständige Datenportabilität (Kurse, Nutzer, Bewertungen, Konfiguration, Branding), selbst hostbar, Betreiberwechsel
- R-OS-05 Lizenz-Header, REUSE, SBOM je Release, Lizenz-Check in CI, Third-Party-Hinweise
- R-OS-06 Keine proprietären Drittplugins gebündelt
- R-OS-07 Upstream first: Beiträge an Moodle und Drittplugins statt lokaler Patches
- R-OS-08 Öffentliche Repositories, Changelogs, Dokumentation
- R-OS-09 Geschäftsmodell über Hosting, Betrieb, Support, SLA, Einrichtung, Migration, Beratung

## R-CC Clean Core
- R-CC-01 Kein Core-Hack, nur offizielle Erweiterungspunkte
- R-CC-02 Jede Funktion als Modul mit Feature-Flag, pro Instanz und wo sinnvoll pro Kategorie/Kurs, ohne Datenverlust und Fehler
- R-CC-03 Deinstallation hinterlässt sauberes Standard-Moodle

## R-VK Versionskompatibilität
- R-VK-01 Moodle 5.1, 5.2, 5.3 LTS; vorbereitet auf 6.0 (5.0 gestrichen, ADR-0029; Upgrade-Pfad von 5.0 bleibt getestet)
- R-VK-02 Brüche berücksichtigen: Bootstrap 5, public-Ordner, React, Moodle Design System, Composer, Dark Mode in Boost
- R-VK-03 Feature Detection mit Fallback
- R-VK-04 CI-Matrix Moodle x PHP x PostgreSQL/MariaDB/MySQL, Upgrade-Tests zwischen allen Versionen

## R-UX Benutzerfreundlichkeit
- R-UX-01 Kernaufgaben max. 3 Klicks, progressive Disclosure, sinnvolle Defaults
- R-UX-02 Setup-Assistent, kontextuelle Hilfe, durchsuchbare Einstellungen, Live-Vorschau
- R-UX-03 SUS ≥ 80, Task-Success-Rate je Persona

## R-SEC Sicherheit
- R-SEC-01 OWASP ASVS L2, Moodle Security Guidelines, Capability-Checks, sesskey, Sanitizing
- R-SEC-02 CSP ohne Inline-Skripte
- R-SEC-03 SBOM, automatische Schwachstellenscans, Security-Review vor jedem Release
- R-SEC-04 Responsible Disclosure, security.txt

## R-DS Datenschutz
- R-DS-01 Privacy Provider in jedem Plugin, Export und Löschung, Datenminimierung
- R-DS-02 Keine externen CDNs, Fonts, Tracker; alle Assets lokal
- R-DS-03 AVV- und TOM-fähige Doku, Hosting nur DE/EU

## R-KI KI-Paket
- R-KI-01 Ohne KI vollständig nutzbar; KI optionaler Aufsatz
- R-KI-02 Default aus; Aktivierung pro Funktion, Mandant, optional Kategorie, Kurs, Rolle
- R-KI-03 Eigenes Paket mit eigenem Präfix; Theme, Builder, Kern-Plugins ohne KI-Code; neutrale Erweiterungspunkte
- R-KI-04 Nur Moodle AI Subsystem; Provider frei wählbar, bevorzugt selbst gehostete Open-Weight-Modelle
- R-KI-05 Rückstandsfreies Abschalten und Deinstallieren
- R-KI-06 Keine KI-UI, solange aus; wenn an: gekennzeichnet, optional, editierbar, als KI-generiert markiert
- R-KI-07 Mensch entscheidet: keine automatische Benotung, Zulassung, Prüfungsaufsicht, Verhaltens-/Emotionsanalyse; Freigabe bei Personenauswirkung
- R-KI-08 EU-AI-Act-Einstufung je Funktion; Hochrisiko nur nach Freigabe des Auftraggebers
- R-KI-09 Kein Training mit Nutzerdaten, Minimierung, Audit-Log, Kosten-/Nutzungslimits je Mandant, DSFA-Vorlage
- R-KI-10 KI-Readiness: Datenstrukturen, Metadaten, Kompetenzmodelle, Events/xAPI, APIs
- R-KI-11 SaaS: KI als separates Add-on
- R-KI-12 Testsuite zweimal: ohne und mit KI-Paket

## R-A11Y Barrierefreiheit
- R-A11Y-01 WCAG 2.2 AA, EN 301 549, BITV 2.0, BFSG
- R-A11Y-02 Tastatur, Screenreader, Kontraste, Fokusführung, reduzierte Bewegung, Zoom 400 %
- R-A11Y-03 Builder verhindert barrierearme Inhalte (Prüfungen, Pflicht-Alt-Text, Kontrastwarnung)
- R-A11Y-04 Barrierefreiheitserklärung generierbar

## R-FX Flexibilität
- R-FX-01 White-Label pro Mandant: Logo, Farben, Fonts, Domain, Login, E-Mail-Templates, Texte
- R-FX-02 Mehrsprachig inkl. RTL
- R-FX-03 Konfiguration als Preset (JSON) export-/importierbar, per CLI ausrollbar

## R-PERF Performance
- R-PERF-01 Core Web Vitals grün (LCP < 2,5 s, INP < 200 ms, CLS < 0,1)
- R-PERF-02 Lighthouse ≥ 95 Performance, Accessibility, Best Practices
- R-PERF-03 Feste CSS- und JS-Budgets des Themes

## R-DES Design
- R-DES-01 Design-System mit Tokens (kompatibel zum Moodle Design System), Light/Dark, Komponentenbibliothek, Motion-Richtlinien
- R-DES-02 Fonts und Icons nur freie Lizenzen, lokal

## R-PROD Produkt und Betrieb
- R-PROD-01 SaaS: Self-Service-Bestellung, automatische Provisionierung, Pakete nach Nutzer-/Kurszahl und Funktionsumfang
- R-PROD-02 White-Label für Partner/Reseller
- R-PROD-03 Managed/On-Premise für Enterprise
- R-PROD-04 Branding pro Mandant, Billing, Monitoring, Backups, gestaffelte Updates
- R-PROD-05 Theme: Child von Boost, Builder (Startseite, Landingpages, Dashboard, Kurs-Startseiten, Login), Blockbibliothek, Revisionen, Rollenrechte, strukturierte Daten, Mustache
- R-PROD-06 Mindestens 10 Layouts/Starter-Sites
- R-PROD-07 Zentrale Steuerkonsole für Feature-Flags und Presets
- R-PROD-08 Optionale Schnittstellen zu Learnteq-Vorhaben (Page Builder, Management Console, App, Portal), keine Abhängigkeit
- R-PROD-09 Zielgruppen: Hochschulen, Schulen, Unternehmen, Verbände, Bildungsanbieter, öffentliche Hand; DACH zuerst
- R-PROD-10 Markenrecht: „Moodle“ nicht im Produktnamen

## R-DOD Definition of Done je Komponente
- R-DOD-01 Alle Versionen, alle Tests grün; ohne KI-Paket vollständig
- R-DOD-02 WCAG 2.2 AA automatisch und manuell geprüft
- R-DOD-03 Privacy Provider, Security-Review
- R-DOD-04 GPLv3, REUSE, SBOM; Feature-Flag; saubere Deinstallation
- R-DOD-05 Dokumentation für Admins, Lehrende, Entwickler
