# OP-5.SD-03, OP-5.SD-09, OP-5.SD-10, A-5.P01, A-5.P02: Annahmen des Betriebs geprüft

Stand: 2026-11-23 (Erstprüfung 2026-11-19, Nachprüfung 2026-11-23) · Status: Desk-Prüfung abgeschlossen, Messungen und Spikes in Phase 7 offen · Bezug: ADR-0019, ADR-0020, ADR-0021, ADR-0022, [SaaS und Betrieb](../phase-5/04-saas-und-betrieb.md) Abschnitte 16 und 17, [Open Source, Sicherheit und Datenschutz](../phase-5/05-open-source-security-privacy.md) Abschnitte 6.2, 7.1, 7.5 und 13, US-E01-003, US-E19-001

## Methode und Quellenlage

- **Lizenzen:** Je Werkzeug die Lizenzdatei (`LICENSE`, `LICENSE.md`, `LICENSE.txt` oder `COPYING`) im öffentlichen Repository auf GitHub, Standardzweig, abgerufen am 2026-11-19 über raw.githubusercontent.com. Wo das Repository Teilbereiche anders lizenziert, ist zusätzlich `LICENSING.md` bzw. `NOTICE` ausgewertet. Die Lizenzdatei belegt die Lizenz des Repositorys, nicht jeder einzelnen Datei und nicht vergangener Versionen; die Prüfung per ScanCode und SBOM in CI (05, Abschnitt 6) bleibt nötig.
- **Billing:** Quellcode von getlago/lago-api, getlago/lago und killbill/killbill (flacher Klon des Standardzweigs am 2026-11-19, Tags über `git ls-remote`). Produktseiten und Dokumentation der Hersteller wurden nicht ausgewertet.
- **ACME:** Quellcode und Wiki von acmesh-official/acme.sh (Liste der unterstützten CAs mit ihren kostenlosen Leistungen) sowie Mitteilungen der CAs, soweit über die Websuche auffindbar. Die Websites der CAs waren nicht direkt abrufbar.
- **ASVS:** Repository OWASP/ASVS, Verzeichnis `5.0/en` (Kapiteldateien, `0x00-Header.yaml`, `0x05-For-Users-Of-4.0.md`) und `5.0/mappings/mapping_v4.0.3_to_v5.0.0.yml`; Tag `v5.0.0_release`.
- **Moodle-Kern:** github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE.
- **Nachprüfung am 2026-11-23:** Lizenzdateien von Grafana, Loki, k6, Lago, Kill Bill, Keycloak, Trivy, Valkey und OpenBao, die Kapiteldateien in OWASP/ASVS 5.0/en, die Premium-Prüfungen und E-Rechnungs-Profile in getlago/lago-api, die Vergleichstabelle im acme.sh Wiki (Seite „CA“, Stand 2026-11-22) und die PostgreSQL-Mindestversionen in `environment.xml` erneut abgerufen; keine Abweichung zu den Angaben vom 2026-11-19.
- Rechtliche Bewertungen (AGPL-Pflichten, Drittlandbezug) sind als Annahme markiert und gehen an die Rechtsprüfung (OP-1.04, OP-5.SD-11).

## Ergebnis in Kürze

1. **Lizenzen:** Alle geprüften Angaben zu Betriebs- und CI-Werkzeugen stimmen mit der Lizenzdatei überein, mit drei Präzisierungen: Grafana und Loki sind AGPL-3.0-only (mit Apache-2.0-Teilbereichen), k6 ist AGPL-3.0, moodle-cs deklariert GPL-2.0-or-later. Forgejo (Repository auf Codeberg) ist nur über die Projektmitteilung belegt.
2. **AGPL im Betrieb:** Die AGPL-Komponenten (Grafana, Loki, Lago, Zammad, Scalelite, Nextcloud, k6) sind mit ADR-0020 und ADR-0021 vereinbar, solange sie unverändert und als getrennte Dienste laufen; Abschnitt 13 der AGPL knüpft die Pflicht zum Quellangebot an eine Veränderung.
3. **Billing (OP-5.SD-03):** Lago bleibt die Empfehlung, aber Mahnläufe (`auto_dunning`), Plan-Overrides und mehrere Rechnungssteller sind im Quellcode an eine Premium-Lizenz gebunden; die Mahnstufen gehören deshalb in den Billing-Adapter. Lago erzeugt XRechnung 3.0 (UBL) und Factur-X bzw. ZUGFeRD (CII, EN 16931) für Rechnungssteller in DE ohne Premium-Lizenz. Kill Bill bleibt Rückfalloption.
4. **ACME (OP-5.SD-09):** Belegt ist eine kostenlose ACME-CA mit Sitz in der EU: Actalis (Italien), jedoch ohne Wildcard und mit höchstens zwei Namen je Zertifikat. Buypass hat die Ausstellung im Oktober 2025 eingestellt. Empfehlung: Let's Encrypt bleibt primär; Actalis als kostenlose Ausweichlösung für Kundendomains, für das Wildcard-Zertifikat eine kostenpflichtige EU-CA als Ausweichlösung.
5. **ASVS 5.0:** Kapitelstruktur V1 bis V17 und die Zuordnung der 4.0.3-Kapitel V2, V3, V4, V5 zu V6, V7, V8 sowie V1 und V2 sind belegt; A-5.P01 ist bestätigt. Der Hinweis „V6 Authentifizierung“ in US-E01-003 ist richtig.

## 1 Lizenzen der Betriebs- und CI-Werkzeuge

Erkennung über den Lizenztext in der Datei (z. B. „GNU AFFERO GENERAL PUBLIC LICENSE Version 3“). „Wie dokumentiert“ heißt: die Angabe in ADR-0019 bzw. 05 stimmt.

### 1.1 Plattform und Betrieb (ADR-0019, 04)

| Komponente | Repository (GitHub) | Lizenz laut Lizenzdatei | Befund |
|---|---|---|---|
| Kubernetes | kubernetes/kubernetes | Apache-2.0 | wie dokumentiert |
| CloudNativePG, Plugin Barman Cloud | cloudnative-pg/cloudnative-pg, cloudnative-pg/plugin-barman-cloud | Apache-2.0 | wie dokumentiert |
| Valkey | valkey-io/valkey (`COPYING`) | BSD-3-Clause | wie dokumentiert; README: Fork von Redis „right before the transition to their new source available licenses“ |
| Ceph | ceph/ceph (`COPYING`, Format DEP-5) | Hauptteil „LGPL-2.1 or LGPL-3“, Teile BSD-3-Clause, GPL-3, CC-BY-SA-3.0 (Dokumentation), gemeinfrei | wie dokumentiert; Mischlizenz, für die SBOM je Paket erfassen |
| Rook | rook/rook | Apache-2.0 | wie dokumentiert |
| Envoy Gateway | envoyproxy/gateway | Apache-2.0 | wie dokumentiert |
| cert-manager | cert-manager/cert-manager | Apache-2.0 | wie dokumentiert |
| PowerDNS | PowerDNS/pdns (`COPYING`) | GPL-2.0 (Text „Version 2, June 1991“; ob „only“ oder „or later“, zeigt die Datei nicht) | wie dokumentiert; GPL-2.0-only wäre Klasse C der Allowlist, gilt aber nur für eigene Distributionen; als unveränderter, getrennter Dienst unkritisch (Annahme) |
| external-dns | kubernetes-sigs/external-dns | Apache-2.0 | wie dokumentiert |
| OpenBao | openbao/openbao | MPL-2.0 | wie dokumentiert |
| External Secrets Operator | external-secrets/external-secrets | Apache-2.0 | wie dokumentiert |
| Argo CD | argoproj/argo-cd | Apache-2.0 | wie dokumentiert |
| Flux | fluxcd/flux2 | Apache-2.0 | wie dokumentiert (ADR-0020, Alternative c) |
| Forgejo | Repository auf Codeberg, nicht über GitHub abrufbar | GPL-3.0-or-later ab Version 9.0, ältere Versionen MIT | laut Projektmitteilung forgejo.org/2024-08-gpl; Lizenzdatei nicht geprüft |
| Harbor | goharbor/harbor | Apache-2.0 | wie dokumentiert |
| Trivy | aquasecurity/trivy | Apache-2.0 | wie dokumentiert |
| Kyverno | kyverno/kyverno | Apache-2.0 | wie dokumentiert |
| KEDA | kedacore/keda | Apache-2.0 | wie dokumentiert |
| Prometheus, Alertmanager | prometheus/prometheus, prometheus/alertmanager | Apache-2.0 | wie dokumentiert |
| Thanos | thanos-io/thanos | Apache-2.0 | wie dokumentiert |
| Grafana | grafana/grafana (`LICENSE`, `LICENSING.md`) | AGPL-3.0-only; Apache-2.0 für u. a. `packages/grafana-data/`, `packages/grafana-ui/`, `packages/grafana-runtime/`, `packaging/`, `grafana-mixin/` | präzisiert: „only“, nicht „or later“ |
| Loki | grafana/loki (`LICENSE`, `LICENSING.md`) | AGPL-3.0-only; Apache-2.0 für u. a. `clients/`, `production/`, `pkg/logproto/`, `pkg/push`, `tools/` | präzisiert: „only“; Helm-Chart und Clients unter Apache-2.0 |
| Fluent Bit | fluent/fluent-bit | Apache-2.0 | wie dokumentiert |
| Barman | EnterpriseDB/barman | GPL-3.0 | wie dokumentiert |
| restic | restic/restic | BSD-2-Clause | wie dokumentiert |
| Velero | vmware-tanzu/velero | Apache-2.0 | wie dokumentiert |
| BigBlueButton | bigbluebutton/bigbluebutton | LGPL-3.0 | wie dokumentiert |
| Scalelite | blindsidenetworks/scalelite | AGPL-3.0 | wie dokumentiert |
| Collabora Online | CollaboraOnline/online (`COPYING`) | MPL-2.0 | wie dokumentiert |
| Nextcloud | nextcloud/server (`COPYING`) | AGPL-3.0 | wie dokumentiert |
| Keycloak | keycloak/keycloak | Apache-2.0 | belegt (bisher ohne Lizenzangabe) |
| Zammad | zammad/zammad | AGPL-3.0 | wie dokumentiert |
| Lago | getlago/lago, getlago/lago-api | AGPL-3.0 | wie dokumentiert |
| Kill Bill | killbill/killbill | Apache-2.0 | wie dokumentiert (ADR-0020, Alternative d) |
| Mustang-Projekt | ZUGFeRD/mustangproject | Apache-2.0 | belegt (ADR-0020, Entscheidung 8 nannte es Annahme) |
| KoSIT-Validator | itplr-kosit/validator | Apache-2.0 | belegt |

Vermiedene Komponenten (ADR-0019, Kontext), ebenfalls an der Quelle geprüft:

| Komponente | Befund | Beleg |
|---|---|---|
| HashiCorp Vault | Business Source License, Licensor IBM, „Vault Version 1.15.0 or later“ | hashicorp/vault, `LICENSE` |
| Redis | 7.2 und früher BSD-3-Clause; ab Redis 8 Wahl zwischen RSALv2, SSPLv1 und AGPLv3 | redis/redis, `LICENSE.txt` |
| MinIO | AGPL-3.0; README: „THIS REPOSITORY IS NO LONGER MAINTAINED“, Verweis auf eine eigene Gratis-Edition | minio/minio, `LICENSE` und `README.md` |
| ingress-nginx | README: Einstellung, „Best-effort maintenance will continue until March 2026“, danach keine Releases und Sicherheitskorrekturen mehr | kubernetes/ingress-nginx, `README.md` |

### 1.2 SBOM, Scans und Tests (05, Abschnitte 6.2 und 7.5; ADR-0023)

| Werkzeug | Repository (GitHub) | Lizenz laut Lizenzdatei | Befund |
|---|---|---|---|
| Syft, Grype | anchore/syft, anchore/grype | Apache-2.0 | wie dokumentiert |
| cyclonedx-cli, cyclonedx-php-composer, cyclonedx-npm | CycloneDX/cyclonedx-cli, CycloneDX/cyclonedx-php-composer, CycloneDX/cyclonedx-node-npm | Apache-2.0 | wie dokumentiert |
| ScanCode Toolkit | aboutcode-org/scancode-toolkit (`NOTICE`, `apache-2.0.LICENSE`) | Apache-2.0 für Software, CC-BY-4.0 für Lizenzdaten | wie dokumentiert |
| REUSE-Tool | fsfe/reuse-tool (`pyproject.toml`) | „Apache-2.0 AND CC0-1.0 AND CC-BY-SA-4.0 AND GPL-3.0-or-later“, Quellcode GPL-3.0-or-later | wie dokumentiert, Mischausdruck ergänzt |
| OSS Review Toolkit | oss-review-toolkit/ort | Apache-2.0 | wie dokumentiert |
| OSV-Scanner | google/osv-scanner | Apache-2.0 | wie dokumentiert |
| Composer (`composer audit`) | composer/composer | MIT | wie dokumentiert |
| npm (`npm audit`) | npm/cli | Artistic-2.0 | wie dokumentiert |
| OWASP Dependency-Track | DependencyTrack/dependency-track | Apache-2.0 | wie dokumentiert |
| cosign | sigstore/cosign | Apache-2.0 | wie dokumentiert |
| moodle-cs | moodlehq/moodle-cs | Lizenzdatei GPL Version 3, `composer.json` deklariert „GPL-2.0-or-later“ | präzisiert: GPL-2.0-or-later laut Paketangabe |
| PHP_CodeSniffer | PHPCSStandards/PHP_CodeSniffer (`licence.txt`) | BSD-3-Clause | wie dokumentiert |
| PHPStan | phpstan/phpstan | MIT | wie dokumentiert |
| Psalm | vimeo/psalm | MIT | wie dokumentiert |
| ESLint | eslint/eslint | MIT | wie dokumentiert |
| gitleaks | gitleaks/gitleaks | MIT | wie dokumentiert |
| OWASP ZAP | zaproxy/zaproxy | Apache-2.0 | wie dokumentiert |
| k6 | grafana/k6 (`LICENSE.md`, README) | AGPL-3.0 | neu belegt; nur Testwerkzeug in CI, wird nicht verbreitet und nicht als Dienst für Dritte betrieben |

### 1.3 Folge für ADR-0020 und ADR-0021

- **Wortlaut der AGPL:** Abschnitt 13 („Remote Network Interaction“) lautet: „if you modify the Program, your modified version must prominently offer all users interacting with it remotely through a computer network … an opportunity to receive the Corresponding Source“ (Lizenzdatei grafana/grafana, Zeilen 540 bis 546). Die Pflicht zum Quellangebot an Netzwerknutzer entsteht also mit einer Veränderung [F, Lizenztext].
- **Unveränderte Dienste:** Grafana, Loki, Lago, Zammad, Scalelite und Nextcloud dürfen nach ADR-0021 („unveränderte AGPL-Dienste“) als getrennte Dienste laufen. Der Lizenztext stützt das. Ob Konfiguration, eigene Dashboards, Rechnungsvorlagen oder Themes in diesen Diensten bereits eine Veränderung sind, bewertet die Rechtsprüfung (Annahme: Konfiguration über vorgesehene Schnittstellen ist keine Veränderung des Programms).
- **Portal und Billing-Adapter:** Sie sprechen mit Lago und Zammad nur über deren HTTP-APIs. Dass ein getrenntes Programm, das über eine API kommuniziert, kein abgeleitetes Werk ist, ist Annahme und geht an die Rechtsprüfung (OP-1.04).
- **Patches:** Muss Learnteq einen AGPL-Dienst ändern (z. B. Sicherheitskorrektur vor upstream), wird der geänderte Quellcode für die Nutzer des Dienstes bereitgestellt, am einfachsten als öffentlicher Fork mit Link im Fußbereich des Dienstes. Das Portal selbst bleibt frei von AGPL-Code.
- **„only“ statt „or later“:** Für Grafana und Loki ist die Lizenz AGPL-3.0-only. Für die Allowlist (05, Abschnitt 4.2, Klasse B SaaS-Schicht) ist das bereits abgedeckt („AGPL-3.0-or-later, AGPL-3.0-only“).
- **k6:** AGPL-3.0 betrifft nur die Ausführung in CI. Eigene k6-Skripte sind Eingabedaten des Werkzeugs (Annahme) und können unter der Lizenz von `ltq-ci` stehen.

## 2 Annahmen A-5.S01 bis A-5.S12

| ID | Ergebnis der Desk-Prüfung | Status |
|---|---|---|
| A-5.S01 | Lizenzen aller Betriebskomponenten aus ADR-0019 an der Lizenzdatei geprüft (Abschnitt 1.1); Präzisierung Grafana und Loki AGPL-3.0-only, Forgejo nur über Projektmitteilung belegt | bestätigt, Prüfung über SBOM in CI bleibt |
| A-5.S02 | Valkey ist laut README ein Fork von Redis vor dem Lizenzwechsel; der Kern verbindet sich über die phpredis-Klassen `\Redis` bzw. `\RedisCluster` (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/lib/classes/session/redis.php). Eine Aussage zu Valkey im Kern gibt es nicht | teilweise gestützt, Lasttest in Phase 7 |
| A-5.S03 | ohne Desk-Beleg prüfbar nur über Laufzeittest | offen, Spike Phase 7 |
| A-5.S04 | Lastfrage | offen, Lasttest Phase 7 |
| A-5.S05 | Upgrade-Verhalten | offen, Upgrade-Tests Phase 7 |
| A-5.S06 | Umsetzungsweg | offen, Spike Phase 7 |
| A-5.S07 | Umsetzungsweg | offen, Spike Phase 7 |
| A-5.S08 | Lastmodell | offen, Lasttest Phase 7 |
| A-5.S09 | Kostensätze | offen, Angebote zu OP-4.05 |
| A-5.S10 | Verhalten von CloudNativePG | offen, Phase 7 |
| A-5.S11 | Verhalten von Scalelite; Lizenz AGPL-3.0 belegt | offen, Phase 7 |
| A-5.S12 | `environment.xml` verlangt PostgreSQL 14 für Moodle 5.0, 15 für 5.1, 16 für 5.2 und **17 für 5.3** (Zweig MOODLE_503_STABLE, Pfad public/admin/environment.xml). Eine Höchstversion kennt die Datei nicht. Die Kern-CI testet in MOODLE_500_STABLE mit `postgres:14`, in MOODLE_503_STABLE mit `postgres:17` (Pfad .github/workflows/push.yml) | teilweise bestätigt: PostgreSQL 17 ist für 5.3 Pflicht und erfüllt die Mindestversion von 5.0 bis 5.2; Betrieb von 5.0 bis 5.2 auf 17 ist in der Kern-CI nicht abgedeckt und bleibt in der eigenen CI-Matrix zu prüfen |

## 3 OP-5.SD-03: Billing, Lago gegen Kill Bill (Desk-Analyse)

| Kriterium | Lago | Kill Bill |
|---|---|---|
| Lizenz | AGPL-3.0 (getlago/lago, getlago/lago-api) | Apache-2.0 (killbill/killbill) |
| Offener Kern und Zusatzlizenz | Funktionen hinter `License.premium?`; Prüfung nur, wenn `LAGO_LICENSE` gesetzt ist, dann Abfrage bei `https://license.getlago.com` (lago-api, Pfade lib/lago_utils/lago_utils/license.rb, config/environments/production.rb). Premium sind u. a. `auto_dunning`, `progressive_billing`, `multi_entities_pro`, `multi_entities_enterprise`, `revenue_share`, `custom_roles`, `security_logs` (Pfad app/models/organization.rb); Plan-Overrides bei Abonnements nur mit Premium (Pfad app/services/subscriptions/create_service.rb) | keine Zusatzlizenz im Repository erkennbar |
| Technik und Datenhaltung | Ruby on Rails; PostgreSQL, Redis, optional ClickHouse (Pfad config/database.yml); Docker-Compose mit `redis:7-alpine` und Gotenberg für PDF (getlago/lago, docker-compose.yml) | Java mit Maven; Schemata für MySQL bzw. MariaDB und PostgreSQL (Pfade util/src/main/resources/org/killbill/billing/util/ddl.sql und ddl-postgresql.sql) |
| Mandantenfähigkeit | Organisationen mit Rechnungsstellern (`billing_entities`); ohne Premium genau ein Rechnungssteller je Organisation (`MULTI_ENTITIES_MAX`, default 1) | eigenes Modul `tenant` im Kern (Pfad tenant/) |
| Taggenaue Abrechnung | anteilige Berechnung (`prorated`) im Kern (Pfade app/models/charge.rb, app/services/charge_models/) | Annahme: vorhanden (Modul `invoice`), im Spike prüfen |
| Mahnstufen (US-E22-005 AK3) | Mahnkampagnen (`dunning_campaigns`) nur mit Premium `auto_dunning` (Pfade app/services/dunning_campaigns/*) | Modul `overdue` im Kern (Pfad overdue/) |
| VIES und Reverse Charge | Dienste für VIES-Prüfung und EU-Steuern vorhanden (Pfade app/services/invoices/ensure_completed_vies_check_service.rb, app/services/customers/eu_auto_taxes_service.rb); Rechnungsvermerk für Reverse Charge im Spike prüfen | Annahme: über Steuer-Plugin, im Spike prüfen |
| E-Rechnung XRechnung, ZUGFeRD | ohne Premium: für Rechnungssteller mit Land FR oder DE (`EINVOICING_COUNTRIES`); CII nach EN 16931 als `factur-x.xml` im PDF eingebettet (ZUGFeRD bzw. Factur-X), UBL mit Profil `urn:xeinkauf.de:kosit:xrechnung_3.0` für DE (Pfade app/models/billing_entity.rb, app/services/invoices/generate_pdf_service.rb, app/serializers/e_invoices/) | im Kern keine Fundstelle zu XRechnung, ZUGFeRD oder EN 16931; eigener Dienst nötig (Mustang-Projekt, ADR-0020 Entscheidung 8) |
| Zahlungsanbieter im Kern | Adyen, GoCardless, Stripe, Cashfree, Flutterwave, Moneyhash (Pfad app/models/payment_providers/) | über Plugins (Annahme, Plugin-Repositories nicht geprüft) |
| Aktivität | letzter Commit in getlago/lago-api 2026-11-23, in getlago/lago 2026-11-19; letzter Tag v1.57.0 vom 2026-11-05 | letzter Commit 2026-11-19; letzter Tag killbill-0.25.7 vom 2026-11-19 (Stand 2026-11-23) |
| Betrieb | mehrere Dienste (API, Worker, Frontend, PDF-Dienst, Redis, optional ClickHouse); Redis lässt sich nach A-5.S02 voraussichtlich durch Valkey ersetzen (Annahme) | ein Java-Server mit Datenbank; Betriebswissen für JVM nötig |

**Empfehlung [E]:**
1. **Lago ohne Premium-Lizenz** bleibt das Abrechnungssystem, weil nutzungsbasierte Abrechnung, anteilige Berechnung, VIES-Prüfung und XRechnung bzw. ZUGFeRD für DE im offenen Kern liegen. `LAGO_LICENSE` bleibt leer, damit keine Verbindung zum Lizenzserver des Herstellers entsteht.
2. **Mahnstufen** (3, 10 und 20 Tage, US-E22-005 AK3) und die Sperre bei Zahlungsverzug baut der Billing-Adapter selbst auf Basis der Zahlungsstatus aus Lago. Der Mehraufwand ist Annahme (ca. 5 bis 8 PT) und wird im Spike geschätzt.
3. **E-Rechnung:** Der Spike prüft, ob die von Lago erzeugten Dateien den KoSIT-Validator bestehen. Wenn ja, wird der eigene E-Rechnungsdienst auf Validierung, Archivierung und Versand reduziert; wenn nein, bleibt Entscheidung 8 aus ADR-0020 unverändert.
4. **Partner:** Sammelrechnungen je Partner (US-E24-004, R2) und Provisionen sind in Lago Premium-nah (`revenue_share`, mehrere Rechnungssteller). Bis R2 klärt der Spike, ob Partner als Kunden mit Sammelabonnement abbildbar sind; sonst übernimmt der Billing-Adapter die Sammelrechnung.
5. **Kill Bill** bleibt Rückfalloption, wenn der Spike zeigt, dass Mahnwesen und Partnerabrechnung im Adapter mehr als ca. 15 PT kosten; dann fällt die E-Rechnung vollständig auf den eigenen Dienst.
6. Spike von 5 PT bleibt, mit den Prüfpunkten aus dieser Tabelle, KoSIT-Validierung und Valkey statt Redis.

## 4 OP-5.SD-09: ACME-Zertifizierungsstelle

| CA | Sitz | Kostenlos per ACME | Einschränkungen | Beleg |
|---|---|---|---|---|
| Let's Encrypt (ISRG) | USA (Annahme, Stand der Kenntnis) | ja | Wildcard ja, bis 100 Namen je Zertifikat, Laufzeit 90 Tage (Stand der Vergleichstabelle) | acme.sh Wiki, Seite „CA“ |
| Actalis | Italien (laut Drittquellen, Website der CA nicht abrufbar) | ja, Konto mit EAB-Zugangsdaten nötig | nur eine Domain und deren `www`-Name, keine Wildcards, 90 Tage | acme.sh Wiki, Seiten „Actalis.com-CA“ und „CA“; ACME-Verzeichnis `https://acme-api.actalis.com/acme/directory` (acme.sh, Datei acme.sh) |
| Buypass Go SSL | Norwegen (EWR, nicht EU) | nicht mehr | Ausstellung laut Mitteilung des Anbieters seit Oktober 2025 eingestellt | buypass.com, Mitteilung „Discontinues Issuance of TLS/SSL Certificates“ (über Websuche) |
| HARICA | Griechenland | nicht belegt | Websuche fand nur kostenpflichtige DV-Zertifikate | keine Primärquelle |
| ZeroSSL | Sitz nicht belegt; acme.sh nennt im Code Sectigo als Aussteller | ja, EAB nötig | Wildcard ja | acme.sh, Datei acme.sh; kein EU-Beleg, daher nicht EU-CA |

**Empfehlung [E]:**
1. **Let's Encrypt bleibt primär** für Subdomains (Wildcard-Zertifikat, ADR-0020 Entscheidung 4) und Kundendomains. Übertragen werden nur Domainnamen; diese erscheinen bei jeder CA ohnehin in den öffentlichen Certificate-Transparency-Logs (Annahme: CT-Pflicht der Browser). Die Datenschutzbewertung (OP-5.SD-11) bleibt für die Unterauftragsverarbeiterliste zu dokumentieren.
2. **Ausweichlösung für Kundendomains:** Actalis kostenlos per ACME, als zweiter Issuer in cert-manager hinterlegt. Eine Kundendomain mit `www`-Name passt in die Grenze von zwei Namen.
3. **Ausweichlösung für das Wildcard-Zertifikat:** Keine kostenlose ACME-CA mit EU-Sitz und Wildcards ist belegt. Für den Ausfall von Let's Encrypt wird ein kostenpflichtiges ACME-Konto bei einer EU-CA (Actalis oder HARICA, Angebot einholen) vorgehalten, oder die Subdomains erhalten für die Dauer des Ausfalls Einzelzertifikate von Actalis.
4. Entscheidung durch Datenschutz und DevOps; bis dahin gilt ADR-0019 Entscheidung 6 mit dieser Präzisierung.

## 5 ASVS 5.0: Kapitelstruktur

Version 5.0.0, Mai 2025 (OWASP/ASVS, Pfad 5.0/en/0x00-Header.yaml; Tag `v5.0.0_release`). Stufen Level 1 bis 3 (Pfad 5.0/en/0x03-What-is-the-ASVS.md).

| Kapitel | Titel im Original | Deutsche Bezeichnung in 05 und ADR-0022 |
|---|---|---|
| V1 | Encoding and Sanitization | Kodierung und Bereinigung |
| V2 | Validation and Business Logic | Validierung und Geschäftslogik |
| V3 | Web Frontend Security | Sicherheit im Web-Frontend |
| V4 | API and Web Service | API und Web Services |
| V5 | File Handling | Dateiverarbeitung |
| V6 | Authentication | Authentifizierung |
| V7 | Session Management | Sitzungsverwaltung |
| V8 | Authorization | Autorisierung |
| V9 | Self-contained Tokens | Eigenständige Token |
| V10 | OAuth and OIDC | OAuth und OIDC |
| V11 | Cryptography | Kryptografie |
| V12 | Secure Communication | Sichere Kommunikation |
| V13 | Configuration | Konfiguration |
| V14 | Data Protection | Datenschutz (im Sinne von Schutz der Daten) |
| V15 | Secure Coding and Architecture | Sichere Programmierung und Architektur |
| V16 | Security Logging and Error Handling | Sicherheitsprotokollierung und Fehlerbehandlung |
| V17 | WebRTC | WebRTC |

Quelle: erste Zeile der Kapiteldateien 0x10 bis 0x26 in 5.0/en. Das frühere Kapitel V1 „Architecture“ aus 4.0.3 ist entfallen und auf andere Kapitel verteilt (Pfad 5.0/en/0x05-For-Users-Of-4.0.md).

Zuordnung der 4.0.3-Kapitel aus US-E19-001 AK2 nach der offiziellen Abbildung (Pfad 5.0/mappings/mapping_v4.0.3_to_v5.0.0.yml, Zählung der Zielanforderungen):

| 4.0.3 | Hauptziel in 5.0 | weitere Ziele |
|---|---|---|
| V2 Authentication | V6 (45 Anforderungen) | V11, V13, V12, 8 gestrichen |
| V3 Session Management | V7 (13) | V3, V14, V9, V10 |
| V4 Access Control | V8 (5) | V13, V3, V16 |
| V5 Validation, Sanitization and Encoding | V1 (23) | V2 (3), V3 (3), V15 (2), V4, V5 |

Damit sind A-5.P01 und die release-blockierenden Kapitel V1, V2, V6, V7, V8 in ADR-0022 und US-E19-001 AK2 bestätigt. Die Zuordnung ist keine Eins-zu-eins-Abbildung: Einzelne frühere Anforderungen liegen jetzt in V3, V11, V13 oder V15. Die Matrix (US-E19-001) führt deshalb die Herkunft je Anforderung über diese Mapping-Datei. Der Hinweis „OWASP ASVS 5.0, Kapitel V6 Authentifizierung“ in US-E01-003 ist richtig und erhält den Quellenbeleg.

## 6 Geänderte Dokumente

- `phase-5/04-saas-und-betrieb.md`: Abschnitt 2 (PostgreSQL-Mindestversionen je Moodle-Version), Abschnitte 16 und 17 (Status A-5.S01, A-5.S02, A-5.S12, OP-5.SD-03, OP-5.SD-09, OP-5.SD-10).
- `phase-5/05-open-source-security-privacy.md`: Abschnitte 6.2 und 7.5 (Lizenzen belegt, moodle-cs präzisiert), 7.1 (ASVS belegt, V15 übersetzt), 13 (A-5.P01, A-5.P02).
- `adr/0019-hosting-und-plattform.md`: Lizenzen belegt, Kontext belegt, Entscheidung 6 präzisiert.
- `adr/0020-saas-portal-provisionierung-billing.md`: Entscheidung 7 und 8, Alternative d.
- `adr/0022-security-und-privacy-architektur.md`: Entscheidung 1 mit Beleg.
- `phase-1/stories-E01-E09.md`: Hinweis in US-E01-003 mit Quellenbeleg.

## 7 Offene Fragen

1. **Rechtsprüfung (OP-1.04, OP-5.SD-11):** Gilt Konfiguration, Branding oder eine eigene Vorlage in Lago, Zammad oder Grafana als Veränderung im Sinne von Abschnitt 13 der AGPL? Ist der Billing-Adapter als getrenntes Programm über die API sicher kein abgeleitetes Werk?
2. **Forgejo:** Lizenzdatei im Repository auf Codeberg prüfen, sobald der Host freigegeben ist.
3. **PowerDNS:** „GPL-2.0-only“ oder „GPL-2.0-or-later“ aus den Dateiköpfen bestimmen (nur für die SBOM relevant).
4. **Lago:** KoSIT-Validierung der erzeugten XRechnung und ZUGFeRD-Dateien, Rechnungsvermerk bei Reverse Charge, Abbildung der Partner-Sammelrechnung ohne Premium, Betrieb mit Valkey statt Redis (Spike OP-5.SD-03).
5. **Wildcard-Ausweichlösung:** Angebote für ein kostenpflichtiges ACME-Konto bei einer EU-CA einholen; Sitz und Bedingungen von Actalis an der Primärquelle bestätigen.
6. **PostgreSQL 17 mit Moodle 5.0 bis 5.2:** in der eigenen CI-Matrix prüfen (A-5.S12).
