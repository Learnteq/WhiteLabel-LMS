# ADR-0019: Hosting und Plattform: Kubernetes ohne Anbieterbindung in Rechenzentren in Deutschland

- Status: vorgeschlagen, Hosting bewusst offen (Entscheidung vor Phase 7) · Datum: 2026-11-14 · Stories: US-E19-008, US-E21-004, US-E21-008, US-E23-001, US-E23-002, US-E23-007, US-E23-008, US-E23-010, US-E23-012, US-E23-013, US-E25-009, US-E19-017, US-E29-002 · Anforderungen: R-OS-02, R-OS-04, R-DS-02, R-DS-03, R-SEC-01, R-SEC-03, R-PROD-03, R-PROD-04 · Grundlage: [SaaS und Betrieb](../phase-5/04-saas-und-betrieb.md) Abschnitte 4, 7, 12 und 14, ADR-0009, ADR-0018
- Kontext:
  - Phase 4 zeigt Hosting in den USA und Drittlandübermittlungen bei mehreren Wettbewerbern; digitale Souveränität ist USP 1. R-DS-03 verlangt Hosting nur in DE/EU, R-OS-02 einen offenen Betriebs-Stack.
  - Die Hosting-Entscheidung (OP-4.05) liegt beim Auftraggeber und bleibt bewusst offen; sie fällt vor Phase 7. Bis dahin gilt die Vorgabe: Kubernetes ohne Bindung an einen Anbieter, Rechenzentren in Deutschland, keine US-Hyperscaler, nur offene Komponenten.
  - US-E23-002 AK3 verlangt Backups in einem zweiten Rechenzentrum mindestens 5 km entfernt, unveränderlich für 35 Tage. US-E23-007 verlangt eine Statusseite getrennt vom Produktionscluster.
  - Der Moodle-Kern bringt alles für den Clusterbetrieb mit PostgreSQL und Redis-Protokoll mit: Sitzungen über `\core\session\redis`, MUC-Store `cachestore_redis`, Locks über `postgres_lock_factory`, Lesereplikate über `$CFG->dboptions['readonly']`, alternative Dateiablage über `$CFG->alternative_file_system_class` (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade config-dist.php, public/lib/classes/lock/, public/cache/stores/redis).
  - Lizenzänderungen bei verbreiteten Komponenten (geprüft 2026-11-19 an Lizenzdatei und README, [OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 1.1): Redis nur bis 7.2 unter BSD-3-Clause, ab Redis 8 wahlweise RSALv2, SSPLv1 oder AGPLv3 (redis/redis, LICENSE.txt); HashiCorp Vault ab 1.15.0 unter Business Source License (hashicorp/vault, LICENSE); das Repository minio/minio wird laut README nicht mehr gepflegt; ingress-nginx ist eingestellt, Wartung nur bis März 2026 (kubernetes/ingress-nginx, README.md).
- Entscheidung:
  1. **Plattform:** CNCF-konforme Kubernetes-Distribution ohne anbieterspezifische Dienste. Alles, was eine Instanz braucht, läuft im Cluster oder auf eigenen VMs (BigBlueButton). Der Wechsel des Infrastrukturanbieters erfordert nur neue Knoten und Speicher, keine Änderung an Anwendungen.
  2. **Standort:** zwei Rechenzentren in Deutschland mit mindestens 5 km Abstand. RZ 1 betreibt Produktion und Kontrollebene, RZ 2 hält Backups mit Object Lock und Wiederanlauf-Kapazität. Betreiber ist entweder die Learnteq-Cloud (Colocation mit eigener Hardware) oder ein deutscher Anbieter mit IaaS- oder Kubernetes-Angebot. Weitere Standorte (CH, EU) erst mit US-E21-008 (R2).
  3. **Auswahlkriterien für Anbieter:** Sitz und Konzernmutter in der EU (rechtliche Bewertung von Zugriffen aus Drittländern in OP-5.SD-11), Rechenzentren in Deutschland, ISO 27001 (nativ oder auf Basis IT-Grundschutz), BSI-C5-Testat Typ 2, AVV nach Art. 28 DSGVO, Exit-Regelung, offene Schnittstellen (S3-kompatibel, Standard-Kubernetes).
  4. **Nachweise von Learnteq als Ziel:** ISO 27001 für den Geltungsbereich „Betrieb der SaaS-Plattform“ innerhalb von 18 Monaten nach dem ersten zahlenden Kunden; danach BSI C5 Typ 1, dann Typ 2. Bis dahin stützen sich die Nachweise auf die Testate des Infrastrukturanbieters plus eigene TOM und Restore-Protokolle (US-E25-009).
  5. **Komponenten (Lizenzen an der Lizenzdatei des jeweiligen Repositorys auf GitHub geprüft am 2026-11-19, laufende Prüfung in CI):**

| Aufgabe | Komponente | Lizenz (geprüft) | Ersetzt bzw. vermeidet |
|---|---|---|---|
| Datenbank | PostgreSQL mit CloudNativePG | PostgreSQL-Lizenz, Apache-2.0 | verwaltete Datenbanken von Hyperscalern |
| Cache und Sitzungen | Valkey | BSD-3-Clause | Redis ab 7.4 |
| Block-, Datei- und Objektspeicher | Ceph mit Rook (RBD, CephFS, RGW mit S3 und Object Lock) | LGPL-2.1 oder LGPL-3 mit Teilen unter weiteren Lizenzen (Ceph), Apache-2.0 (Rook) | MinIO, proprietäre Speicher |
| Eingang | Gateway API mit Envoy Gateway | Apache-2.0 | ingress-nginx |
| Zertifikate | cert-manager mit ACME | Apache-2.0 | |
| DNS | PowerDNS (autoritativ, eigene Server) mit external-dns | GPL-2.0, Apache-2.0 | DNS-Dienste von US-Anbietern |
| Geheimnisse | OpenBao mit External Secrets Operator | MPL-2.0, Apache-2.0 | Vault unter BSL |
| GitOps | Argo CD | Apache-2.0 | |
| Git und CI | Forgejo mit eigenen Runnern in DE | GPL-3.0-or-later ab Version 9.0 (laut Projektmitteilung; Repository auf Codeberg nicht geprüft) | |
| Registry | Harbor mit Trivy | Apache-2.0 | |
| Richtlinien | Kyverno | Apache-2.0 | |
| Skalierung | HPA, KEDA | Apache-2.0 | |
| Metriken, Alarme | Prometheus, Alertmanager, Thanos, Grafana | Apache-2.0, AGPL-3.0-only mit Apache-2.0-Teilbereichen (Grafana) | |
| Logs | Fluent Bit, Loki | Apache-2.0, AGPL-3.0-only mit Apache-2.0-Teilbereichen (Loki) | |
| Backup | Barman Cloud über CloudNativePG, restic, Velero | GPL-3.0, BSD-2-Clause, Apache-2.0 | |
| Videokonferenz | BigBlueButton mit Scalelite | LGPL-3.0, AGPL-3.0 | US-Videodienste |
| Office | Collabora Online, Nextcloud (optional) | MPL-2.0, AGPL-3.0 | |
| Statusseite | Open-Source-Statusseite bei einem zweiten Anbieter in DE/EU | offen | |

  6. **Zertifizierungsstelle:** Let's Encrypt über ACME für Subdomains und Kundendomains, weil nur Domainnamen übertragen werden und keine Personendaten. Ausweichlösung: Actalis (Italien) kostenlos über ACME für Kundendomains; Actalis stellt kostenlos keine Wildcards und höchstens zwei Namen je Zertifikat aus (acmesh-official/acme.sh, Wiki „Actalis.com-CA“). Für das Wildcard-Zertifikat wird ein kostenpflichtiges ACME-Konto bei einer EU-CA vorgehalten. Buypass hat die Ausstellung 2025 eingestellt. Endgültige Wahl mit dem Datenschutz (OP-5.SD-09, [OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 4).
  7. **Ein Cluster je Standort in R1**, Kontrollebene in eigenem Cluster oder eigener Knotengruppe. Mehrere Cluster erst mit Standortwahl (R2) oder Enterprise-Stufe 2, gesteuert über dieselbe Kontrollebene.
- Alternativen:
  - (a) US-Hyperscaler mit EU-Region: einfache Elastizität, aber gegen die Vorgabe und gegen USP 1; Drittlandfragen bleiben trotz EU-Region.
  - (b) Verwaltete Dienste eines deutschen Anbieters (Datenbank, Objektspeicher als Dienst): weniger Betriebsaufwand, aber Bindung an anbieterspezifische Schnittstellen; zulässig nur für S3-kompatiblen Objektspeicher in RZ 2, weil das Protokoll offen ist.
  - (c) Klassische VMs ohne Kubernetes: einfacher Einstieg, aber Provisionierung unter 10 Minuten, Wellen und Skalierung (ADR-0009) wären Eigenbau.
  - (d) Nur ein Rechenzentrum: billiger, widerspricht US-E23-002 AK3.
- Konsequenzen:
  - Learnteq braucht ein Betriebsteam mit Bereitschaft (Kostenmodell: 4 Vollzeitstellen bei 300 Instanzen) und Kenntnisse in Ceph und PostgreSQL.
  - Auf eigener Hardware gibt es keine unbegrenzte Elastizität: Prüfungskapazität entsteht über einen vorgehaltenen Reservepool und Reservierungen (US-E23-014).
  - Die Unterauftragsverarbeiterliste (US-E19-017) nennt Rechenzentrums- und Infrastrukturanbieter, Anbieter der Statusseite, Zahlungsanbieter und gegebenenfalls die CA.
  - Selbsthosting (US-E20-006) und Betreiberwechsel (US-E20-005) nutzen denselben Stack; Kunden können jede Komponente durch eine gleichwertige ersetzen.
  - Wird OP-4.05 anders entschieden (z. B. ein Anbieter mit eigenem Kubernetes-Angebot), bleiben Entscheidungen 1, 3 und 5 gültig; nur Speicher und Knoten-Provisionierung ändern sich.

## Nachtrag: Pilot- und Testumgebung

Stand: 2026-12-07. Der Status dieses ADR bleibt unverändert, OP-4.05 bleibt offen.

- Für den Pilotbetrieb mit echten Testpersonen und für Installationstests (Neuinstallation, Upgrade 5.1 auf 5.3, Plugin-Installation) liegt eine eigene Entscheidungsvorlage vor: [Hosting für Pilot und Installationstests](../phase-7/pilot-hosting.md).
- Empfehlung dort: Pilot über das Start-up-Programm von IONOS Cloud (Stufe SPARK, Rechenzentren in Deutschland), Ausweichoption OVHcloud Startup Program (Stufe START, Region DE1); Installationstests außerhalb der Startup-Programme auf Hetzner Cloud in Deutschland. Über F6S ist kein Vorteil belegt.
- Die Kriterien aus Entscheidung 2 und 3 gelten auch für den Pilot. Der Pilot betreibt PostgreSQL mit CloudNativePG und Valkey im Cluster wie in Entscheidung 5; eine verwaltete Datenbank des Anbieters wäre eine dokumentierte Ausnahme nach Alternative b.
- Die Entscheidung des Auftraggebers zur Pilotumgebung steht im Register als OP-7.U01; sie präjudiziert OP-4.05 nicht.
