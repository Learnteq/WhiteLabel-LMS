# ADR-0021: Open-Source-Strategie: Repository je Komponente, Lizenzen nach Schicht, DCO und Upstream first

- Status: angenommen (SaaS-Schicht nach Entscheidung des Auftraggebers 2026-11-14; Ökosystem-Apps nach Entscheidung 2026-11-18, ADR-0026); Forgejo-Plattform vorgeschlagen (OP-5.SP-06, OP-5.SP-09) · Datum: 2026-11-14 · Stories: US-E29-001, US-E29-002, US-E29-003, US-E29-004, US-E29-005, US-E29-009, US-E29-011, US-E29-012, US-E29-013, US-E29-015, US-E15-013, US-E20-006, US-E12-007 · Anforderungen: R-OS-01, R-OS-04, R-OS-05, R-OS-06, R-OS-07, R-OS-08, R-OS-09, R-PROD-02, R-PROD-10, R-DOD-04 · Grundlage: [Phase 5, Open Source, Sicherheit und Datenschutz](../phase-5/05-open-source-security-privacy.md) Abschnitte 3, 4, 5 und 11, ADR-0010, ADR-0011, ADR-0012, ADR-0019, ADR-0020
- Kontext:
  - Theme und Plugins müssen GPLv3 sein, Abhängigkeiten GPL-kompatibel, alle Repositories öffentlich mit REUSE, SBOM und Changelog (R-OS-01, R-OS-05, R-OS-08). Ob die SaaS-Steuerungsschicht öffentlich wird, ist laut US-E29-004 geschäftsstrategisch offen; ADR-0020 empfahl ursprünglich AGPL-3.0-or-later für Portal, Kontroll-API und Operator und Apache-2.0 für Helm-Chart und Compose-Dateien. Der Auftraggeber hat am 2026-11-14 anders entschieden: Portal intern, Operator und Helm-Chart öffentlich unter Apache-2.0 (OP-5.SD-07, Entscheidung 3).
  - Fakten aus github.com/moodle/moodle (Zweig MOODLE_503_STABLE, Abruf 2026-11-14):
    - Der Kern steht unter GPL Version 3, `composer.json` deklariert `GPL-3.0-or-later` (Pfade COPYING.txt, composer.json).
    - Kerndateien tragen einen Lizenzkopf ohne SPDX-Kennung; `thirdpartylibs.xml` nennt Lizenzen als freie Namen, u. a. „Apache“, „BSD“, „LGPL“, „PHP“ (Pfade public/lib/classes/encryption.php, public/lib/thirdpartylibs.xml).
    - TRADEMARK.txt untersagt „Moodle“ im Namen von Software, Firmen und Domains und stellt klar, dass die GPL kein Markenrecht gewährt.
    - Der Kern nimmt Beiträge über den Moodle-Tracker an, Sicherheitsbefunde nur vertraulich (Pfade CONTRIBUTING.md, .github/SECURITY.md).
  - Die Suite besteht im MVP aus 30 Komponenten (ADR-0011), das KI-Paket aus 7 Komponenten (ADR-0017). Jede Komponente wird einzeln installiert, versioniert und deinstalliert (R-CC-03) und soll ins Moodle-Plugin-Verzeichnis (US-E29-004 AK3).
  - Das Geschäftsmodell beruht auf Betrieb, Support und Dienstleistung, nicht auf Lizenzverkauf (R-OS-09).
- Entscheidung:
  1. **Plattform:** selbst betriebenes Forgejo in Deutschland (ADR-0019) mit einer öffentlichen Organisation `ltq` und einer internen Organisation `ltq-intern`. Öffentliche Repositories werden lesend nach Codeberg gespiegelt. Issues und Merge Requests nur auf der eigenen Instanz.
  2. **Ein Repository je Moodle-Komponente** (Name gleich Komponentenname nach ADR-0011, ohne „moodle“), dazu `ltq-distribution` als Versionsmanifest je Release mit Gesamt-SBOM, THIRD-PARTY-NOTICES und Prüfsummen. Weitere öffentliche Repositories: `ltq-ci`, `ltq-devkit`, `ltq-testdata` (synthetische Testdaten, US-E29-007), `ltq-deploy`, `ltq-operator`, `ltq-portal`, `ltq-control-api`, `ltq-einvoice`, `ltq-starter-sites`, `ltq-docs`, `ltq-advisories`, `ltq-brand`.
  3. **Lizenzen nach Schicht:**
     - Moodle-Komponenten und KI-Paket: GPL-3.0-or-later.
     - SaaS-Portal und kaufmännische Dienste (Kunden- und Partner-Portal, Kontroll-API, Billing-Adapter, E-Rechnung): intern, nicht öffentlich (Entscheidung Auftraggeber 2026-11-14, OP-5.SD-07). Bedingung: kein veränderter AGPL-Code im Portal; unveränderte AGPL-Dienste nur als getrennte Dienste.
     - Eigenständige Ökosystem-Apps außerhalb von Moodle (ADR-0026, Schicht 6): intern, nicht öffentlich, wie das SaaS-Portal (Entscheidung Auftraggeber 2026-11-18, OE-02). Grenzen:
       - Alles, was als Moodle-Plugin oder mit dem Theme ausgeliefert wird (z. B. `local_ltqapps` mit Webhooks, Begleit-Plugins `local_ltq<app>`, `theme_ltq` und die darin genutzten Teile von `ltq-design`), bleibt GPL-3.0-or-later und öffentlich.
       - SDKs, die Dritte für Integrationen brauchen, und die öffentliche API-Beschreibung bleiben öffentlich unter Apache-2.0, damit das Ökosystem für Partner und Selbsthoster offen bleibt.
       - Interne Apps enthalten keinen veränderten AGPL-Code; Software Dritter läuft unverändert als getrennter Dienst.
       - Selbsthosting und Datenexport (R-OS-04) funktionieren vollständig ohne die internen Apps; alle Lern- und Nachweisdaten liegen im LMS.
     - Betriebsschicht für Selbsthosting und Betreiberwechsel (`ltq-operator`, Helm-Chart, Compose, CRD-Schemata, Preset- und Export-Werkzeuge): öffentlich unter Apache-2.0, damit Exit und Selbsthosting ohne das Portal möglich bleiben (R-OS-04, US-E20-006).
     - Deployment-Artefakte (Helm, Compose, Container-Definitionen, CRD-Schemata): Apache-2.0.
     - Dokumentation: CC-BY-SA-4.0; Code-Beispiele darin CC0-1.0.
     - Starter-Site-Inhalte, Manifeste, SBOMs, Advisories, synthetische Testdaten: CC0-1.0.
     - Builder-Schema: `GPL-3.0-or-later OR CC0-1.0`.
     - Marke und Logo: keine Lizenz, Nutzung nach Markenrichtlinie.
  4. **Intern bleiben** nur Instanzdefinitionen, Clusterkonfiguration, Sicherheitsmeldungen unter Embargo, Penetrationstestberichte, interne Runbooks und Geschäftsunterlagen. Geheimnisse liegen in keinem Repository. Dieses Planungsrepository wird mit Beginn von Phase 7 in `ltq-docs` (öffentlich) und `ltq-strategy` (intern) geteilt.
  5. **Lizenzregeln als Code:** Allowlist mit Klasse A (frei), B (Einzelfreigabe mit Begründung und Prüfer) und C (verboten: u. a. GPL-2.0-only, PHP-3.01, BSD-4-Clause, SSPL, BUSL, NC- und ND-Lizenzen, Dateien ohne Lizenz), geprüft gegen jede SBOM in CI (US-E29-003).
  6. **REUSE in jeder Datei:** Moodle-Lizenzkopf bleibt, SPDX-Zeilen kommen hinzu; erzeugte und binäre Dateien über `REUSE.toml`; `thirdpartylibs.xml` mit SPDX-Ausdrücken; `reuse lint` im Repository und im Release-Archiv blockierend (US-E29-001).
  7. **Beiträge:** Developer Certificate of Origin 1.1 mit `Signed-off-by`, geprüft in CI; kein Contributor License Agreement; eingehende gleich ausgehende Lizenz; Verhaltenskodex Contributor Covenant 2.1; erstes Review externer Beiträge in höchstens 10 Werktagen (US-E29-013).
  8. **Governance:** Learnteq ist Verwalterin des Projekts. Mindestens zwei Maintainer je Repository, öffentliche Roadmap, Architekturentscheidungen als öffentliche ADRs mit Kommentarfrist von 10 Werktagen bei Änderungen öffentlicher Schnittstellen (Erweiterungspunkte nach ADR-0016, Preset-Schema nach ADR-0013). Ein Nutzerbeirat aus Kunden und Partnern berät ab R2. Die Übertragung an eine gemeinnützige Trägerorganisation bleibt Option (OP-5.SP-09).
  9. **Release-Kadenz:**
     - SemVer je Komponente in `$plugin->release`, Changelog nach Keep a Changelog (US-E29-005).
     - Distribution mit Kalenderversion je Quartal.
     - Wartungsstand innerhalb von 10 Werktagen nach jedem Kern-Wartungsrelease.
     - Freigabe für eine neue Moodle-Hauptversion spätestens 6 Wochen nach Erscheinen.
     - Sicherheitsstände außerhalb der Kadenz nach den Fristen aus ADR-0022.
  10. **Upstream first:** Kernfehler über den Moodle-Tracker, Fehler gebündelter Drittplugins über die Maintainer; keine Kernpatches, keine Forks (ADR-0010). Bei einer ungepatchten Schwachstelle eines Drittplugins wird es abgeschaltet oder aus der Distribution genommen. Öffentliche Liste der Upstream-Beiträge (US-E29-009); 10 % der Entwicklungskapazität sind dafür reserviert.
  11. **Markenrichtlinie [PRODUKTNAME]:**
      - Code frei, Marke geschützt. Veränderte Fassungen werden umbenannt und ohne Logo weitergegeben; beschreibende Nennung („basiert auf“, „kompatibel mit“) ist frei.
      - Das Theme ist ab Werk markenneutral; die Produktmarke erscheint nur im SaaS-Branding und als abschaltbarer Hinweis.
      - Partner erhalten White-Label-Rechte über den Partnervertrag (R-PROD-02).
      - „Moodle“ nur in freigegebenen beschreibenden Formulierungen (US-E15-013, R-PROD-10).
- Alternativen:
  - (a) Monorepo für Theme, Suite und KI-Paket: atomare Änderungen über Komponenten hinweg, gemeinsame CI. Dagegen: Das Plugin-Verzeichnis, `moodle-plugin-ci` und Composer-Pakete (ADR-0012) arbeiten je Plugin; Versionierung, Rechte und Deinstallation je Komponente würden künstlich; das KI-Paket wäre nicht sichtbar getrennt (ADR-0004). Gemeinsame Änderungen werden über `ltq-devkit`-Vorlagen und automatische Abhängigkeits-Updates abgefedert.
  - (b) Repository je Schicht (ein Repository für alle Suite-Plugins): weniger Repositories, aber gleiche Nachteile wie (a) für Verzeichnis und Release je Komponente.
  - (c) Contributor License Agreement mit Rechteübertragung: erlaubt spätere Doppellizenzierung, schreckt aber Beitragende ab und passt nicht zum Geschäftsmodell ohne Lizenzverkauf.
  - (d) SaaS-Schicht proprietär: schützt Betriebswissen, widerspricht aber der Positionierung „kein Lock-in“ (USP 4) und erschwert Betreiberwechsel und On-Premise mit gleichem Werkzeug (US-E23-012).
  - (e) SaaS-Schicht unter Apache-2.0: maximale Verbreitung, erlaubt aber geschlossene Weiterentwicklungen durch Wettbewerber als Dienst.
  - (f) Plattform GitHub oder GitLab.com: größere Reichweite, aber Betrieb außerhalb der EU-Kontrolle; Reichweite wird über den Codeberg-Spiegel und das Plugin-Verzeichnis erreicht.
- Konsequenzen:
  - Rund 45 öffentliche Repositories im MVP (30 Komponenten, Beispiel-Plugin, Werkzeuge und SaaS-Schicht), ab R2 plus 7 des KI-Pakets. Gemeinsame Pipelines aus `ltq-ci` und Vorlagen aus `ltq-devkit` sind Pflicht, sonst driftet die Konfiguration.
  - Ohne CLA ist ein späterer Lizenzwechsel nur mit Zustimmung aller Beitragenden möglich. Die Klauseln „or later“ halten Aktualisierungen auf neue GPL- und AGPL-Versionen offen.
  - Container-Images für Selbsthosting sind Verbreitung im Sinne der GPL; je Release entsteht ein Quellpaket (R2, US-E20-006).
  - Der Composer-Paketname aus ADR-0012 wird markenrechtlich geprüft (OP-5.SP-04).
  - Aufwand für Repository-Grundlage, REUSE, SBOM für Plugins und Lizenzrichtlinie: 27 PT (Spanne 18 bis 40), Details im Grundlagendokument, Abschnitt 12.
