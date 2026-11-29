# ADR-0022: Security- und Privacy-Architektur

- Status: vorgeschlagen · Datum: 2026-11-14 · Stories: US-E19-001, US-E19-002, US-E19-003, US-E19-004, US-E19-005, US-E19-006, US-E19-007, US-E19-008, US-E19-009, US-E19-010, US-E19-011, US-E19-013, US-E19-017, US-E20-008, US-E25-008, US-E29-002, US-E29-011, US-E29-016 · Anforderungen: R-SEC-01, R-SEC-02, R-SEC-03, R-SEC-04, R-DS-01, R-DS-02, R-DS-03, R-DOD-03, R-OS-05, R-CC-01 · Grundlage: [Phase 5, Open Source, Sicherheit und Datenschutz](../phase-5/05-open-source-security-privacy.md) Abschnitte 6 bis 10, ADR-0006, ADR-0007, ADR-0013, ADR-0014, ADR-0015, ADR-0017, ADR-0018, ADR-0019, ADR-0020
- Kontext:
  - Verlangt sind ASVS Level 2, eine CSP ohne Inline-Skripte, SBOM und Scans, Security-Review vor jedem Release, Responsible Disclosure mit security.txt, Privacy Provider in jedem Plugin, Datenminimierung sowie AVV- und TOM-fähige Dokumentation (R-SEC-01 bis R-SEC-04, R-DS-01 bis R-DS-03).
  - Fakten aus github.com/moodle/moodle (Abruf 2026-11-14):
    - `page_requirements_manager` erzeugt Inline-Skripte (u. a. `M.cfg` mit `sesskey`, AMD-Initialisierung, `jsenabled`) ohne Nonce; das gilt für 5.0, 5.3 und main (Pfad lib/classes/output/requirements/page_requirements_manager.php bzw. public/lib/classes/output/requirements/page_requirements_manager.php).
    - Die Sicherheitseinstellungen kennen keine CSP (Zweige MOODLE_500_STABLE bis main, Pfad admin/settings/security.php bzw. public/admin/settings/security.php). Der Hook `core\hook\output\before_http_headers` existiert ab 5.0.
    - `config-dist.php` bietet `preventexecpath`, `disableupdateautodeploy`, `disableupdatenotifications`, `secretdataroot`, `nokeygeneration`, `passwordpeppers` und `forced_plugin_settings`; `\core\encryption` nutzt libsodium (Zweig MOODLE_503_STABLE, Pfade config-dist.php, public/lib/classes/encryption.php).
    - Die Privacy API bietet `null_provider`, `plugin\provider`, `core_userlist_provider`, `user_preference_provider` und den Metadatentyp `external_location`; ein Kern-Test prüft alle installierten Komponenten (Pfade public/privacy/classes/local/, public/privacy/tests/privacy/provider_test.php).
    - `logstore_standard/loglifetime` steht ab Werk auf 0 (unbegrenzt), `filter_mathjaxloader` lädt von einem CDN, Push-Nachrichten gehen an `messages.moodle.net` (Pfade public/admin/tool/log/store/standard/settings.php, filter/mathjaxloader/settings.php, public/message/output/airnotifier/classes/manager.php).
  - Die Plattform ist als Zelle je Instanz auf Kubernetes in Deutschland geplant (ADR-0018, ADR-0019), gesteuert über GitOps und `ltq-operator` (ADR-0020).
- Entscheidung:
  1. **ASVS-L2-Mapping:**
     - Maßstab ist OWASP ASVS 5.0.0 (Mai 2025) Level 2 mit den Kapiteln V1 bis V17 (Repository OWASP/ASVS, Tag v5.0.0_release, Pfad 5.0/en; A-5.P01 bestätigt).
     - Jedes Kapitel ist einer Schicht zugeordnet (Kern, Theme und Suite, SaaS) und hat einen Nachweis.
     - Release-blockierend sind die Kapitel V1, V2, V6, V7 und V8. Nach der offiziellen Abbildung (Pfad 5.0/mappings/mapping_v4.0.3_to_v5.0.0.yml) gehen die in US-E19-001 AK2 ursprünglich genannten 4.0.3-Kapitel hauptsächlich dorthin über: V2 Authentication nach V6, V3 Session Management nach V7, V4 Access Control nach V8, V5 Validation, Sanitization and Encoding nach V1 und V2. Einzelne Anforderungen liegen jetzt in V3, V11, V13 oder V15; die Matrix führt die Herkunft je Anforderung ([OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 5).
     - Die Matrix wird je Release aktualisiert und als PDF im Portal bereitgestellt.
  2. **CSP:**
     - Eigencode enthält keine Inline-Skripte, Inline-Eventhandler, `javascript:`-URLs oder `style`-Attribute in Ausgaben; die CI blockiert Verstöße.
     - Das Gateway setzt je Instanz eine Policy mit `default-src 'self'`, `object-src 'none'`, `base-uri 'self'`, `frame-ancestors` aus der Mandantenkonfiguration und ohne externe Skriptquellen.
     - `'unsafe-inline'` für Skripte und Stile bleibt als dokumentierte Kern-Ausnahme, bis der Kern Nonces unterstützt. Hashes sind wegen dynamischer Inhalte nicht möglich.
     - Eine strenge Zielrichtlinie läuft parallel im Report-Only-Modus.
     - Upstream wird eine Nonce-Unterstützung vorgeschlagen (OP-5.SP-03).
     - Weitere Kopfzeilen: HSTS, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`.
  3. **Härtung per config.php** in jeder SaaS-Instanz und als Standard im Helm-Chart:
     - `preventexecpath`, `disableupdateautodeploy`, `disableupdatenotifications` und `cookiesecure` aktiv;
     - `curlsecurityblockedhosts` mit internen Netzen;
     - erzwungene Einstellungen für Kern-KI (ADR-0006), lokale MathJax-Quelle und `loglifetime = 365`;
     - Push-Nachrichten aus, bis OP-5.SP-07 entschieden ist.
  4. **Geheimnisse:**
     - Ablage nur in OpenBao, Auslieferung über External Secrets. Schlüssel von `\core\encryption` über `secretdataroot` mit `nokeygeneration`, Pepper je Instanz.
     - Signaturschlüssel in OpenBao Transit.
     - gitleaks bei jedem Push; ein Fund erzwingt Rotation.
     - Kein Geheimnis in Git, Images, Presets oder Logs.
  5. **Schwachstellen-Scans:**
     - Psalm-Taint, PHPStan, moodle-cs, ESLint und gitleaks bei jedem Merge Request.
     - OSV-Scanner und Grype für Abhängigkeiten, Trivy für Images, ZAP wöchentlich auf Staging.
     - CVSS ab 7,0 blockiert den Merge.
     - Behebungsfristen: kritisch 7 Tage, hoch 30 Tage, mittel 90 Tage.
     - Schwachstellendatenbanken werden gespiegelt; SBOMs verlassen die Plattform nicht.
  6. **SBOM:**
     - CycloneDX JSON (mindestens 1.5) je Plugin-Archiv, Image und Distribution.
     - Kern- und Plugin-`thirdpartylibs.xml` werden auf SPDX abgebildet.
     - Ablage am Release, als cosign-Attestierung, in `ltq-distribution` und in Dependency-Track.
     - Täglicher Abgleich mit ausgerollten Instanzen, betroffene Releases in 24 h.
  7. **security.txt und Responsible Disclosure:**
     - security.txt nach RFC 9116, signiert, für jede Instanz, Kundendomain und Website über das Gateway.
     - Partnerinstanzen nutzen eine neutrale Sicherheitsadresse (OP-5.SP-05).
     - Richtlinie mit Safe Harbor; Bestätigung in 2, Einschätzung in 5 Werktagen; koordinierte Veröffentlichung spätestens nach 90 Tagen.
     - Advisories als CSAF.
     - Kernlücken gehen an Moodle, Drittplugin-Lücken vertraulich an die Maintainer.
     - Prozess für Frühwarnungen binnen 24 h nach Cyber Resilience Act vorbereitet (OP-5.SP-01).
  8. **Bedrohungsmodell:**
     - STRIDE-Modelle für Builder, Steuerkonsole, Presets-Import, Portal und Multi-Instanz-Betrieb sind Teil der Architektur.
     - Daraus folgen 17 Anforderungen N1 bis N17, u. a.:
       - MFA für Admin- und Veröffentlichungsrollen;
       - signierte Paket-Presets und eine Sperrliste sicherheitskritischer Einstellungen im Import (Ergänzung zu ADR-0013);
       - eine Builder-Vorschau ohne `allow-same-origin` über kurzlebige Vorschau-Token (Präzisierung zu ADR-0015);
       - eine zweite Validierung von `LtqInstance` im Operator.
     - Änderungen an Einstiegspunkten aktualisieren das Modell.
  9. **Privacy-Provider-Muster:**
     - Sechs Muster: P0 keine Personendaten, P1 nur Präferenzen, P2 eigene Tabellen mit Nutzerliste, P3 Kern-Subsysteme, P4 Übermittlung nach außen, P5 Aufbewahrungspflicht mit Pseudonymisierung statt Löschung.
     - Jede Komponente ist zugeordnet; der Provider bleibt bei ausgeschaltetem Flag aktiv.
     - Prüfung durch den Kern-Test plus gemeinsamen Export- und Löschtest mit Restdatensuche.
  10. **Datenminimierung:**
      - Keine externen Ressourcen.
      - Kern-Standards mit Datenabfluss im Preset überschrieben.
      - Auswertungen für Dritte nur nach Freigabe (ADR-0007).
      - Kontrollebene ohne Daten Lernender.
      - Plattformlogs mit voller IP 7 Tage, gekürzt bis 30 Tage.
      - Metriken ohne Personenbezug.
      - Testdaten nur synthetisch.
  11. **Löschkonzept** in Anlehnung an DIN 66398 mit Regelfristen je Datenkategorie, u. a.:
      - Standardlog 365 Tage, Audit-Protokoll 3 Jahre, Exporte 7 Tage, Backups 35 Tage;
      - Instanz nach Vertragsende 30 Tage Nur-Lese, dann Löschung mit Protokoll je Datenkategorie;
      - Rechnungen nach gesetzlicher Frist.
  12. **AVV und TOM:**
      - AVV-Vorlage nach Art. 28 DSGVO mit Anlagen TOM, Unterauftragsverarbeiter, Löschkonzept und Standorte.
      - TOM nach den Gewährleistungszielen des Standard-Datenschutzmodells, jede Maßnahme mit Nachweis.
      - Verzeichnis-Vorlage für Kunden, erzeugt aus den Privacy-Metadaten.
      - DSFA-Unterstützungspaket. Rollen im Partnerfall nach SaaS und Betrieb, Abschnitt 10.
  13. **Security-Review vor Release** in vier Gates:
      - G1 Merge: automatische Prüfungen, Review durch Nicht-Autorin, Security-Review bei sensiblen Pfaden per CODEOWNERS.
      - G2 Release-Kandidat: Review-Protokoll, Moodle-Sicherheitscheckliste, ASVS-Matrix, Bedrohungsmodell, DAST, Privacy-Tests, SBOM.
      - G3 Freigabe: Security-Lead und Release-Verantwortliche.
      - G4 nach Release: Dependency-Track und Meldungen.
      - Risikoakzeptanz nur befristet und nie für kritische Befunde.
- Alternativen:
  - (a) CSP mit Nonce, nachträglich über einen Ausgabepuffer in alle Skript-Tags eingesetzt: technisch ohne Kernänderung möglich, würde aber auch eingeschleuste Skripte mit Nonce versehen und damit den Schutz aufheben.
  - (b) CSP ohne `'unsafe-inline'` sofort: Kernseiten funktionieren nicht; Kernänderung widerspricht R-CC-01.
  - (c) CSP aus einem Plugin über `before_http_headers`: gilt nicht für statische Dateien und Fehlerseiten und fällt bei PHP-Fehlern aus; bleibt Option für Selbsthosting ohne eigenes Gateway.
  - (d) ASVS 4.0.3 als Maßstab wie in US-E19-001 formuliert: bekannt, aber veraltet; Kunden und Prüfer fragen den aktuellen Stand nach.
  - (e) Kommerzielle Scanner und SBOM-Plattformen: oft mit Datenübertragung an Anbieter außerhalb der EU und mit Lock-in; widerspricht R-OS-02.
  - (f) Löschanfragen immer als harte Löschung: verletzt Nachweispflichten bei Audit, Freigaben und Schulungsnachweisen; daher Muster P5 mit Pseudonymisierung.
- Konsequenzen:
  - R-SEC-02 ist für Eigencode erfüllt, für Kernseiten nur mit dokumentierter Ausnahme; US-E19-002 AK3 bildet das ab. Die Restrisiken für gespeichertes XSS bleiben mittel, bis der Kern Nonces unterstützt.
  - Builder, Presets, Konsole, Operator und Portal erhalten die Anforderungen N1 bis N17; ADR-0013 und ADR-0015 werden präzisiert (OP-5.SP-12).
  - Je Release fallen 3 bis 6 PT für Review, Matrix und Auswertung an.
  - Aufwand außerhalb des Phase-2-Backlogs (ohne Doppelzählung mit SaaS und Betrieb): Scans, Dependency-Track, DAST, CSP, Disclosure, ASVS-Matrix, Review-Prozess, Maßnahmen aus dem Bedrohungsmodell, Privacy-Testrahmen, Löschkonzept und AVV-Paket zusammen 77 PT (Spanne 54 bis 111) im MVP; R2 13 PT (9 bis 19). Details im Grundlagendokument, Abschnitt 12.
  - Rechtliche Einordnungen (Cyber Resilience Act, NIS2, TDDDG, Aufbewahrungsfristen, Lizenzklassen) sind vorläufig und gehen in die Rechtsprüfung (OP-5.SP-01, OP-1.04).
