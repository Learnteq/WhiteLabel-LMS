# Phase 5: SaaS-Schicht und Betrieb

Stand: 2026-11-14, fortgeschrieben 2026-11-19 · Verantwortlich: SaaS- und DevOps-Architektur · Status: Entwurf zur Freigabe mit dem Phasenergebnis 5

Dieses Dokument beschreibt Schicht 5 von [PRODUKTNAME]: Mandantenmodell, Deployment auf Kubernetes, Provisionierung, Update-Wellen mit Rollback, Backups, Skalierung und Prüfungskapazität, Pakete und Limits, Partnerbetrieb, Managed- und On-Premise-Betrieb sowie ein Kostenmodell je Instanzgröße. Zugehörige Entscheidungen: [ADR-0018](../adr/0018-mandantenstrategie.md) (Mandantenstrategie), [ADR-0019](../adr/0019-hosting-und-plattform.md) (Hosting und Plattform, vorgeschlagen), [ADR-0020](../adr/0020-saas-portal-provisionierung-billing.md) (SaaS-Portal, Provisionierung und Billing). Verbindliche Grundlagen: [ADR-0009](../adr/0009-betrieb-vor-oberflaeche.md) (Betrieb ist MVP-Kern), [ADR-0012](../adr/0012-versionsstrategie.md) (Versionsstrategie), [ADR-0013](../adr/0013-feature-flags-und-presets.md) (Flags und Presets), [Gesamtarchitektur](01-gesamtarchitektur.md).

## 0 Lesart

- **[F] Fakt:** im Moodle-Kern belegt, zitiert als „github.com/moodle/moodle, Zweig X, Pfad Y“ (Abruf 2026-11-14). Ab 5.1 liegt der Web-Code unter `public/`, die Kommandozeilenskripte unter `admin/cli/` bleiben im Wurzelverzeichnis.
- **[A] Annahme:** nicht belegt oder außerhalb des Moodle-Kerns (z. B. Lizenz- und Funktionsangaben zu Betriebskomponenten, Lastwerte, Preise). Alle Annahmen stehen gesammelt in Abschnitt 16.
- **[E] Empfehlung:** Entscheidung oder Vorschlag der SaaS- und DevOps-Architektur.
- Stories per ID, Anforderungen per `R-xx-nn`. Aufwände in Personentagen (PT) als Schätzung mit Spanne, ohne QA-Zuschlag (ca. 30 %) und ohne Design, wie in Phase 2.

## 1 Zusammenfassung

1. **Eine Instanz je Kunde in einer eigenen Zelle** (ADR-0018): eigener Namespace, eigene PostgreSQL-Datenbank als eigener Cluster, eigener Valkey, eigenes Volume für moodledata, eigene Zugangsdaten. Geteilt werden nur Plattformdienste ohne Kundendaten in Ruhe (Gateway, Operator, Monitoring) sowie optionale Dienste mit Mandantentrennung (BigBlueButton-Pool). Mandanten innerhalb einer Moodle-Instanz gibt es nicht.
2. **Hosting-Annahme bis OP-4.05** (ADR-0019, vorgeschlagen): Kubernetes ohne Anbieterbindung in zwei Rechenzentren in Deutschland, nur offene Komponenten. Ziel für Nachweise: ISO 27001 für den Betrieb von Learnteq, BSI C5 Typ 2 beim Rechenzentrums- bzw. Infrastrukturanbieter.
3. **Kontrollebene mit GitOps** (ADR-0020): Das Portal schreibt eine Instanzdefinition in ein Git-Repository, Argo CD gleicht sie mit dem Cluster ab, ein eigener Operator `ltq-operator` setzt sie um. Dasselbe Helm-Chart dient der SaaS und dem Selbsthosting.
4. **Provisionierung unter 10 Minuten** (US-E21-003): Wildcard-Zertifikat und Wildcard-DNS für Subdomains, vorgebaute Images und eine „Golden-Datenbank“ je Release und Moodle-Version statt Neuinstallation. Zeitbudget im 95. Perzentil ca. 6 Minuten.
5. **Update-Wellen nach ADR-0009:** intern, 5 %, 25 %, 100 % mit Beobachtung und automatischem Halt. Weil der Kern ein Zurückgehen auf ältere Codestände verweigert [F], heißt Rollback immer: Datenbank-Snapshot zurück und vorheriges Image.
6. **Prüfungskapazität:** reaktive Skalierung (US-E23-010) plus vorab reservierte Kapazität (US-E23-014) über erhöhte Mindestreplikate und Platzhalter-Pods in einem Reservepool. Prüfungsfenster sperren Update-Wellen.
7. **Aufwand der SaaS-Schicht:** MVP 383 PT (Spanne 276 bis 535), R2 177 PT (121 bis 248), R3 56 PT (39 bis 84), jeweils ohne QA. Nichts davon steht im Phase-2-Backlog.
8. **Selbstkosten je Instanz** (Annahme, 300 Instanzen): ca. 40 Euro (Testphase XS) bis ca. 1.260 Euro (L) im Monat, dedizierte Enterprise-Instanz ca. 4.000 Euro. Größter Posten ab Größe S ist das Betriebspersonal, nicht die Infrastruktur.

## 2 Randbedingungen

| Thema | Festlegung | Quelle |
|---|---|---|
| Hosting | Kubernetes ohne Anbieterbindung, Rechenzentren in Deutschland, keine US-Hyperscaler, nur offene Komponenten; Entscheidung beim Auftraggeber | Vorgabe Phase 5, OP-4.05, ADR-0019 |
| Moodle-Versionen | 5.0.12, 5.1.9, 5.2.5, 5.3.1; 6.0 vorbereitet | [Versionsfakten](data/moodle-versionsfakten.md) [F] |
| Datenbank | PostgreSQL als einzige Datenbank im SaaS; Mindestversion 14 für 5.0, 15 für 5.1, 16 für 5.2 und 17 für 5.3 [F] github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/admin/environment.xml; eine Höchstversion nennt die Datei nicht. Betrieb einheitlich auf PostgreSQL 17, weil 5.3 es verlangt; für 5.0 bis 5.2 testet die Kern-CI nur die Mindestversion (Zweig MOODLE_500_STABLE, Pfad .github/workflows/push.yml), deshalb prüft die eigene CI-Matrix 17 auch für diese Versionen (A-5.S12) | Versionsfakten, [E] |
| Schnittstelle zur Instanz | nur Kern-CLI, CLI von `tool_ltqpresets`, Web Services mit Dienstkonto, Metrik-Endpunkt von `tool_ltqmetrics`; Datenbankzugriff nur für Backup und Restore | Gesamtarchitektur Abschnitt 3 |
| SaaS-Brücke in der Instanz | `local_ltqplatform`, bei Selbsthosting nicht installiert | Gesamtarchitektur Abschnitt 4.2 |
| Paketsperren | `$CFG->forced_plugin_settings['local_ltqconsole']['packagefeatures']` | ADR-0013 |
| KI | KI-Paket ist ein separates Add-on, Basispakete enthalten kein KI-Flag | ADR-0003, ADR-0006, US-E22-001, US-E22-009 |
| Betriebsstabilität | Skalierung, Prüfungskapazität, Upgrade-Test über den public-Wechsel und Hersteller-Support im MVP | ADR-0009 |

## 3 Mandantenmodell und Kontrollebene

Begriffe **[E]**: Ein **Kunde** ist eine Organisation mit Vertrag. Eine **Instanz** ist genau eine Moodle-Installation mit eigener Datenbank und eigenem moodledata. Ein **Partner** ist ein Reseller mit genau einer Ebene zwischen Learnteq und Kunde (US-E24-001, US-E24-011 ist Won't). Die Hierarchie lebt in der Kontrollebene, nicht in Moodle.

```mermaid
erDiagram
  PARTNER ||--o{ KUNDE : "betreut (optional)"
  KUNDE ||--o{ VERTRAG : "schließt"
  VERTRAG }o--|| PAKETVERSION : "bezieht sich auf"
  VERTRAG ||--o{ ADDON : "enthält"
  VERTRAG ||--|{ INSTANZ : "umfasst"
  INSTANZ ||--o{ DOMAIN : "erreichbar unter"
  INSTANZ ||--o{ PRUEFUNGSRESERVIERUNG : "meldet an"
  INSTANZ }o--|| WELLE : "gehört zu"
  INSTANZ }o--|| CLUSTER : "läuft in"
  PARTNER ||--o| BRANDINGPAKET : "hinterlegt"
  KUNDE {
    uuid id
    string name
    string ustid
    string leitwegid
    uuid partner_id
  }
  INSTANZ {
    uuid id
    string slug
    string moodleversion
    string suiteversion
    string groesse
    string status
  }
  PRUEFUNGSRESERVIERUNG {
    uuid id
    datetime start
    int dauer_min
    int teilnehmende
    string status
  }
```

Regeln **[E]**:
- Eine Partnerzuordnung lässt sich nachträglich setzen, ohne Vertrag, Daten oder URL zu ändern (US-E24-001 AK2): Die Instanz-ID ist unabhängig vom Partner, der Partner ist nur ein Fremdschlüssel am Kunden.
- Die Kontrollebene speichert keine personenbezogenen Daten der Lernenden. Sie kennt Vertragskontakte, Rechnungsdaten, Zählwerte (aktive Nutzer, Speicher) und Prüfungsreservierungen als reine Anzahl (US-E23-014, Hinweis).
- Prüfungsreservierungen gehören zur Instanz, nicht zum Kurs: Die Kontrollebene erfährt keine Kurs- oder Testnamen, nur Zeitfenster und Anzahl.

## 4 Deployment

### 4.1 Übersicht

```mermaid
flowchart TB
  user["Browser, Moodle-App"]
  subgraph RZ1["Rechenzentrum 1 (DE), Produktionscluster"]
    gw["Gateway (Gateway API), cert-manager, WAF-Regeln, security.txt"]
    subgraph NS["Namespace inst-slug (je Instanz)"]
      web["Moodle-Web: nginx und PHP-FPM, Deployment mit HPA"]
      cron["Cron: admin/cli/cron.php mit keep-alive, 1 Replikat"]
      adhoc["Adhoc-Worker: admin/cli/adhoc_task.php mit keep-alive, KEDA"]
      jobs["Jobs: Setup, Upgrade, Preset, Export"]
      pg[("PostgreSQL-Cluster (CloudNativePG), Primär und optional Standby")]
      vk[("Valkey: Sitzungen, MUC, Locks optional")]
      md[("moodledata: CephFS-Volume RWX")]
      lc["localcachedir: lokales Volume je Pod"]
    end
    subgraph SHARED["Plattformdienste (geteilt, ohne Kundendaten in Ruhe)"]
      op["ltq-operator, Wellen-Controller, Kapazitätsplaner"]
      argo["Argo CD"]
      mon["Prometheus, Alertmanager, Grafana"]
      logs["Fluent Bit, Loki"]
      mail["Mail-Relay mit DKIM"]
      egress["Egress-Proxy mit Protokoll"]
      ceph["Ceph (Rook): Block, CephFS, S3"]
      bao["OpenBao, External Secrets"]
      reg["Harbor (Images, SBOM, Signaturen)"]
    end
    subgraph OPT["Optionale Dienste"]
      bbb["BigBlueButton-Pool hinter Scalelite (VMs)"]
      cool["Collabora Online"]
      nc["Nextcloud je Kunde (Add-on)"]
    end
  end
  subgraph CP["Kontrollebene (eigener Cluster oder Namespace-Gruppe)"]
    portal["Kunden- und Partner-Portal"]
    api["Kontroll-API (OpenAPI 3.1)"]
    git["Forgejo: Repository der Instanzdefinitionen"]
    bill["Billing (Lago) und E-Rechnung"]
    kc["Keycloak (Portal-Konten, MFA)"]
    zam["Zammad (Support)"]
  end
  subgraph RZ2["Rechenzentrum 2 (DE, mindestens 5 km entfernt)"]
    s3b[("S3 mit Object Lock: WAL, Basis-Backups, restic")]
    standby["Wiederanlauf-Kapazität"]
  end
  status["Statusseite bei anderem Anbieter (DE/EU)"]
  bbx["Blackbox-Prüfung von außen"]

  user --> gw --> web
  user -.-> bbb
  web --> pg
  web --> vk
  web --> md
  web --> lc
  cron --> pg
  adhoc --> pg
  cron --> md
  adhoc --> md
  web --> mail
  web --> egress
  web -.-> bbb
  web -.-> cool
  web -.-> nc
  portal --> api --> git --> argo --> op
  op --> NS
  api --> bill
  portal --> kc
  portal --> zam
  pg -->|"WAL-Archiv, Basis-Backup"| s3b
  md -->|"restic täglich"| s3b
  mon --> web
  logs --> web
  bbx --> gw
  bbx --> status
  md --- ceph
  pg --- ceph
```

### 4.2 Bausteine je Instanz

| Baustein | Umsetzung | Moodle-Bezug |
|---|---|---|
| Web | Pod mit zwei Containern: nginx (statische Dateien, `X-Accel-Redirect`) und PHP-FPM; Image je Moodle-Version und Suite-Release; Web-Root `public/` ab 5.1 (ADR-0012); Dateisystem des Codes schreibgeschützt [E] | `$CFG->xsendfile = 'X-Accel-Redirect'` für nginx [F] github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad config-dist.php |
| Cron | eigenes Deployment mit 1 Replikat, `admin/cli/cron.php --keep-alive=N` | Option `--keep-alive` hält das Skript N Sekunden am Leben und fragt neue Tasks ab [F] Zweig MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad admin/cli/cron.php |
| Adhoc-Worker | eigenes Deployment, `admin/cli/adhoc_task.php --execute --keep-alive=N`, skaliert über KEDA nach Länge der Adhoc-Warteschlange aus `tool_ltqmetrics` | Optionen `--execute`, `--keep-alive`, `--ignorelimits`; Grenze `task_adhoc_concurrency_limit` wird beim Abholen ausgewertet [F] Pfade admin/cli/adhoc_task.php und public/lib/classes/task/manager.php (`get_next_adhoc_task()`) |
| Datenbank | CloudNativePG-Cluster je Instanz; Größen S ein Knoten, ab M Primär und Standby; WAL-Archivierung nach RZ 2 | Lesereplikat über `$CFG->dboptions['readonly']` möglich [F] config-dist.php; ab Größe L für Berichte nutzbar [E] |
| Locks | PostgreSQL Advisory Locks | `$CFG->lock_factory = '\core\lock\postgres_lock_factory'` [F] config-dist.php, public/lib/classes/lock/postgres_lock_factory.php |
| Sitzungen | Valkey je Instanz | `$CFG->session_handler_class = '\core\session\redis'` mit TLS-Optionen `session_redis_encrypt` [F] config-dist.php; Valkey-Kompatibilität [A] |
| MUC | Valkey als Anwendungs- und Sitzungs-Store | Store `cachestore_redis` im Kern; Kern-Stores in 5.0 und 5.3: apcu, file, redis, session, static [F] Pfade cache/stores/ bzw. public/cache/stores/ |
| moodledata | CephFS-Volume mit `ReadWriteMany`, Quote je Instanz | `tempdir`, `cachedir` und `backuptempdir` müssen für alle Knoten geteilt sein, `localcachedir` ist knotenlokal [F] config-dist.php |
| Lokaler Cache | `emptyDir` je Pod für `localcachedir` | wie oben |
| Proxy-Kopf | Gateway terminiert TLS | `$CFG->sslproxy = true`, `reverseproxy` nur bei abweichender Basis-URL [F] config-dist.php |
| Sperren für Selbstinstallation | Plugin-Installation und Update-Hinweise im SaaS aus | `$CFG->disableupdateautodeploy = true`, `$CFG->disableupdatenotifications = true` [F] config-dist.php; Kernwerkzeug `tool_installaddon` vorhanden [F] public/admin/tool/installaddon |
| Konfiguration | `config.php` liest Datenbank-, Valkey- und Pfadwerte aus Umgebungsvariablen und Paket- und Sperrwerte aus einer eingehängten JSON-Datei [E] | `$CFG->forced_plugin_settings` [F] config-dist.php |
| Theme-CSS | nach Setup und Upgrade vorab bauen | `admin/cli/build_theme_css.php` [F] Zweig MOODLE_503_STABLE, Pfad admin/cli/ |

**[E]** Ressourcen je Instanzgröße stehen in Abschnitt 14. Alle Pods laufen nach Pod Security Standard „restricted“, ohne Root, mit schreibgeschütztem Wurzel-Dateisystem für den Code. Ob der Kern im Betrieb nie in `dirroot` schreibt, wenn Selbstinstallation abgeschaltet ist, ist Annahme A-5.S03.

### 4.3 Dateiablage (Antwort auf OP-5.MA-03)

| Option | Bewertung |
|---|---|
| (a) Geteiltes moodledata auf CephFS (RWX) | erfüllt die Kernvorgabe für geteilte Verzeichnisse [F]; Restore und Exit einfach (eine Verzeichnisstruktur wie bei jedem Moodle); Last auf dem Dateisystem steigt mit Web-Pods |
| (b) `tool_objectfs` mit S3-kompatiblem Speicher | entlastet das geteilte Dateisystem, Dateiinhalte im Objektspeicher; Drittplugin, in Phase 2 erst nach dem MVP (B-Kandidat); Kern bietet dafür `$CFG->alternative_file_system_class` [F] config-dist.php und public/lib/filestorage/file_storage.php |

**[E] Entscheidung für das MVP: Option (a).** `tempdir`, `cachedir` und `backuptempdir` bleiben auch bei Option (b) auf einem geteilten Volume, weil der Kern das verlangt [F]. Option (b) wird in R2 für Instanzen ab Größe L geprüft, sobald `tool_objectfs` die Kriterien aus ADR-0010 erfüllt. Für US-E23-010 heißt das: Lasttests im MVP messen ausdrücklich die Latenz des CephFS bei 10 und mehr Web-Pods (A-5.S04).

### 4.4 Netz und Isolation (US-E19-008)

- **Standardmäßig alles verboten:** Jede Instanz-Namespace hat eine NetworkPolicy „deny all“. Erlaubt sind nur: Gateway zu Web, Web und Worker zu eigener Datenbank und eigenem Valkey, Mail-Relay, Egress-Proxy, Monitoring-Scrape auf den Metrik-Port, DNS. Querverbindungen zu anderen Instanz-Namespaces sind nicht erlaubt. Der automatisierte Isolationstest aus US-E19-008 AK1 läuft in jeder Update-Welle.
- **Eigene Zugangsdaten:** Datenbank-, Valkey- und Bucket-Zugangsdaten sind je Instanz einmalig, erzeugt vom Operator, gespeichert in OpenBao, ausgeliefert über External Secrets. Kein Zugangswert steht im Git-Repository.
- **Verschlüsselung:** TLS 1.2 oder höher an allen externen Endpunkten (US-E19-008 AK2), TLS auch intern zu Datenbank und Valkey. Ceph-Datenträger verschlüsselt (OSD-Verschlüsselung), S3 mit serverseitiger Verschlüsselung und Schlüsseln aus OpenBao, restic verschlüsselt clientseitig; Schlüssel liegen getrennt von den Daten (US-E19-008 AK3) [A, Funktionsumfang der Komponenten in Phase 7 belegen].
- **Ausgehender Verkehr:** über einen Egress-Proxy mit Protokoll (Moodle-Einstellungen `proxyhost` und `proxyport`), damit LTI-Werkzeuge, SAML- und OIDC-Metadaten und Repository-Anbindungen erreichbar bleiben, interne Netze aber nicht.
- **Kopfzeilen:** Das Gateway entfernt Server- und Produktkennungen aus Antworten; nötig für Partnerinstanzen (US-E24-003 AK2).
- **security.txt** je Instanz und Website über eine Gateway-Route (US-E19-004).

### 4.5 Optionale Dienste

| Dienst | Betrieb | Mandantentrennung | Bezug |
|---|---|---|---|
| BigBlueButton | Pool aus BBB-Servern auf VMs (BBB setzt eigene Server voraus [A]), davor Scalelite als Lastverteiler; Aufzeichnungen im S3-Speicher in DE | je Instanz eigenes Geheimnis über die Mandantenfunktion von Scalelite [A]; Enterprise optional eigener Server | Kernmodul `mod_bigbluebuttonbn` mit Einstellungen `server_url` und `shared_secret`. Beide Werte sind ab Werk leer; die Konstante `DEFAULT_SERVER_URL` nennt einen Testserver eines Drittanbieters und dient nur dazu, dessen Zugangsdaten als ungültig zu erkennen (`config::server_credentials_invalid()`) [F] github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad mod/bigbluebuttonbn/classes/local/config.php bzw. public/mod/bigbluebuttonbn/classes/local/config.php. **[E]** Die Provisionierung setzt beide Werte als erzwungene Einstellungen; ohne gebuchten Pool bleibt das Modul aus. |
| Collabora Online | geteilter, zustandsloser Dienst im Cluster | keine Daten in Ruhe; Zugriff per WOPI-Token | Drittplugins `mod_collabora`, `assignsubmission_collabora` sind B-Kandidaten nach dem MVP (Gesamtarchitektur 4.5) |
| Nextcloud | je Kunde eigene Nextcloud-Instanz als Add-on, gleiche Zellenlogik wie Moodle | eigene Datenbank und eigener Speicher | Kern-Repository `repository_nextcloud` [F] public/repository/nextcloud |

## 5 Provisionierung

### 5.1 Ablauf

**[E]** Der kritische Pfad wird nicht von einer Moodle-Neuinstallation bestimmt. Je Release und Moodle-Version erzeugt die Release-Pipeline eine **Golden-Datenbank**: einen Dump einer frisch installierten Instanz mit Suite, Theme und Standard-Preset, ohne Nutzer außer einem gesperrten Platzhalter-Admin. Die Provisionierung spielt diesen Dump ein, statt `admin/cli/install_database.php` laufen zu lassen. Subdomains nutzen einen Wildcard-DNS-Eintrag und ein Wildcard-Zertifikat, sodass weder DNS-Ausbreitung noch eine ACME-Prüfung im kritischen Pfad liegt (US-E21-004).

```mermaid
sequenceDiagram
  autonumber
  actor K as Kundin (Admin)
  participant P as Portal
  participant B as Billing
  participant A as Kontroll-API
  participant G as Git (Instanzdefinitionen)
  participant CD as Argo CD
  participant O as ltq-operator
  participant C as Cluster (Namespace)
  participant I as Instanz (Jobs, CLI)
  participant M as Mail-Relay
  K->>P: Paket, Laufzeit, Rechnungsdaten, Subdomain (höchstens 5 Schritte)
  P->>P: Subdomain frei und markenkonform? (US-E21-001 AK2, US-E15-013)
  P->>B: Abonnement anlegen (Testphase ohne Zahlungsart)
  B-->>P: Abonnement-ID
  P->>A: Bestellung bestätigt
  A->>G: Commit LtqInstance (Paket, Größe, Version, Welle)
  G-->>CD: Webhook
  CD->>C: LtqInstance anlegen
  C-->>O: Ereignis
  O->>C: Namespace, Quoten, NetworkPolicies, Secrets
  par parallel
    O->>C: PostgreSQL-Cluster
  and
    O->>C: Valkey
  and
    O->>C: CephFS-Volume, Bucket, Backup-Plan
  end
  O->>I: Job: Golden-Datenbank einspielen
  O->>I: Job: Website-Name, wwwroot, Admin-Konto, Paket-Preset (tool_ltqpresets cli/apply.php)
  O->>I: Job: Theme-CSS bauen, Caches leeren
  O->>C: Web, Cron, Adhoc-Worker, Route, Monitoring
  O->>I: Smoke-Test (Login-Seite, Kursseite, Cron-Lauf)
  O->>A: Status bereit, Dauer
  A->>M: Willkommens-E-Mail mit Einmal-Link, 24 h gültig (US-E21-006)
  M-->>K: E-Mail
  K->>I: Erste Anmeldung, Setup-Assistent startet (US-E14-001)
```

### 5.2 Zeitbudget (Ziel: 95. Perzentil unter 10 Minuten, US-E21-003 AK1)

| Schritt | Ziel (Annahme) | Bemerkung |
|---|---|---|
| Bestellung bis Commit | 10 s | Portal und Kontroll-API |
| Commit bis Ressource im Cluster | 30 s | Webhook statt Abfrageintervall |
| Namespace, Secrets, Quoten | 30 s | |
| PostgreSQL, Valkey, Volume parallel | 120 s | längster Teil: Datenbank-Cluster startklar |
| Golden-Datenbank einspielen | 60 s | Dump einer leeren Instanz [A: Größe unter 100 MB] |
| Setup-Job mit Preset | 90 s | idempotente CLI-Aufrufe |
| Theme-CSS, Web-Pods bereit | 60 s | Images vorab auf allen Knoten gezogen |
| Smoke-Test und Mail | 30 s | |
| **Summe** | **ca. 7 min, 95. Perzentil ca. 6 bis 8 min** | Reserve für US-E21-009 (Starter-Site, R2) |

**[E]** Für 50 gleichzeitige Bestellungen (US-E21-003 AK4) begrenzt der Operator parallele Datenbank-Starts je Speicherklasse und hält einen kleinen **Warm-Pool** von vorbereiteten, leeren Zellen (Namespace, Datenbank, Volume, Golden-Datenbank eingespielt). Eine Bestellung übernimmt eine Zelle aus dem Pool und durchläuft nur noch den Setup-Job; das senkt die Dauer auf ca. 2 bis 3 Minuten. Poolgröße nach Lasttest, Startwert 10.

### 5.3 Fehlerbehandlung (US-E21-003 AK2, AK3)

- Jeder Schritt ist idempotent und trägt einen Status in der Ressource `LtqInstance`. Fehlerhafte Schritte werden bis zu 3-mal wiederholt, danach setzt der Operator die Instanz auf `Failed`, entfernt alle angelegten Ressourcen in umgekehrter Reihenfolge (Finalizer), alarmiert Ops und meldet dem Portal den Abbruch, das die Kundin informiert.
- Ein nächtlicher Abgleich vergleicht alle Instanzdefinitionen mit dem Git-Stand (Argo CD meldet Drift) und alle Namespaces mit `inst-`-Präfix mit der Kontrollebene: verwaiste Ressourcen werden gemeldet, nicht automatisch gelöscht.

### 5.4 Eigene Domain (US-E21-005)

Asynchron, außerhalb des 10-Minuten-Pfads: Das Portal zeigt den erwarteten CNAME- oder TXT-Eintrag, prüft alle 5 Minuten, und nach erfolgreicher Prüfung stellt cert-manager ein Zertifikat per HTTP-01 aus. Der Operator stellt danach `wwwroot` um, führt das Kernwerkzeug für URL-Ersetzung in Inhalten aus (`tool_replace` [F] public/admin/tool/replace) und setzt eine 301-Weiterleitung von der Subdomain. SAML- und OIDC-Rückrufadressen ändern sich mit `wwwroot`; das Portal zeigt der Admin vorher, welche Identitätsanbieter sie informieren muss.

### 5.5 Deprovisionierung (US-E20-008, US-E21-002 AK4)

```mermaid
stateDiagram-v2
  [*] --> Aktiv
  Aktiv --> NurLesen: Vertragsende, Testphase abgelaufen, Zahlungsverzug über 30 Tage
  NurLesen --> Aktiv: Verlängerung oder Zahlung
  NurLesen --> Loeschung: nach 30 Tagen
  Loeschung --> Geloescht: alle Schritte erfolgreich
  Loeschung --> Teilweise: Schritt nach 3 Versuchen fehlgeschlagen, Ops alarmiert
  Teilweise --> Geloescht: Nacharbeit erfolgreich
  Geloescht --> [*]
```

- **Nur-Lese-Modus:** Der Kern hat keinen instanzweiten Nur-Lese-Modus [A, in config-dist.php nicht vorhanden, nur Lesereplikate und schreibgeschützte Sitzungen]. **[E]** `local_ltqplatform` erhält dafür eine Teilfunktion, die schreibende Anfragen außer Export und Anmeldung mit Hinweis ablehnt (US-E20-008 AK5). Dieselbe Funktion dient dem Zahlungsverzug (US-E22-005 AK3). Ein Spike in Phase 7 klärt den technischen Weg (A-5.S06).
- **Löschprotokoll:** Löschschritte in fester Reihenfolge (Route und DNS, Zertifikat, Workloads, Datenbank, Volume, Bucket, Namespace, Secrets in OpenBao) mit Zeitstempel je Datenkategorie. Backups laufen über Object Lock nach 35 Tagen aus; das Protokoll weist den Ablaufzeitpunkt aus und wird nach Ablauf als „vollständig“ abgeschlossen (US-E20-008 AK2 bis AK4).

## 6 Update-Wellen und Rollback (ADR-0009)

### 6.1 Wellen

```mermaid
flowchart LR
  rel["Release freigegeben: CI-Matrix grün, Upgrade-Tests 5.0 bis 5.3, Exit-Test, Security-Review"] --> img["Images je Moodle-Version, signiert, SBOM"]
  img --> w0["Welle 0: interne Instanzen und Vorschau-Instanzen"]
  w0 -->|"24 h, Gates grün"| w1["Welle 1: 5 %"]
  w1 -->|"24 h, Gates grün"| w2["Welle 2: 25 %"]
  w2 -->|"24 h, Gates grün"| w3["Welle 3: 100 %"]
  w1 -.->|"Gate rot"| halt["Halt, Alarm, Analyse"]
  w2 -.->|"Gate rot"| halt
  w3 -.->|"Gate rot"| halt
```

- **Zuordnung:** Jede Instanz trägt in `LtqInstance` ihre Welle. Neue Kundinnen starten nie in Welle 1. Enterprise-Instanzen liegen standardmäßig in Welle 3 und können ein Wartungsfenster haben (US-E23-009, R2).
- **Gates (US-E23-004 AK2):** Fehlerrate (HTTP 5xx) und 95. Perzentil der Antwortzeit der aktualisierten Instanzen gegen den Vortag; Anstieg über 20 % hält die Welle an. Zusätzlich: Anteil fehlgeschlagener Upgrade-Jobs über 0, Cron-Alarme, fehlgeschlagene Smoke-Tests.
- **Sicherheitsupdates der Stufe kritisch:** Beobachtung auf 2 h je Welle verkürzt (US-E23-004 AK4).
- **Sperren:** Eine Instanz wird nicht aktualisiert, solange ein angemeldetes Prüfungsfenster (Abschnitt 8) oder ein Wartungsfenster es ausschließt; kritische Sicherheitsupdates nur nach vorheriger Information (US-E23-014 AK3). Gesperrte Instanzen rücken automatisch in den nächsten möglichen Termin.
- **Vorschau-Instanz (US-E23-016, R2):** 10 Werktage vor dem Termin erzeugt der Operator eine Instanz aus dem Preset-Export der Produktivinstanz (Konfiguration, Branding, Flags) mit Demo-Inhalten und der neuen Version, ohne Nutzerdaten.

### 6.2 Ablauf je Instanz

```mermaid
sequenceDiagram
  autonumber
  participant W as Wellen-Controller
  participant O as ltq-operator
  participant I as Instanz
  participant D as PostgreSQL
  participant S as Snapshot-Speicher
  W->>O: Zielversion setzen (Commit in Git)
  O->>I: Prüf-Job mit neuem Image: upgrade.php --is-pending und --is-maintenance-required
  O->>I: cron.php --disable-wait=600
  O->>I: maintenance.php --enable
  O->>D: konsistenter Snapshot (Volume-Snapshot und Backup-Marke)
  O->>S: Image-Digest und Konfiguration des Ist-Stands sichern
  O->>I: Upgrade-Job: upgrade.php --non-interactive
  alt Upgrade erfolgreich
    O->>I: Preset-Migration (tool_ltqpresets), build_theme_css.php, purge_caches.php
    O->>I: Web-Pods mit neuem Image ausrollen
    O->>I: Smoke-Tests (Login, Kurs, Test starten, Datei, Cron)
    alt Smoke-Tests grün
      O->>I: maintenance.php --disable, cron.php --enable
      O->>W: Erfolg, Dauer, Kennzahlen
    else Smoke-Tests rot
      O->>D: Snapshot zurückspielen
      O->>I: vorheriges Image, maintenance.php --disable, cron.php --enable
      O->>W: Rollback, Bericht an Ops und Instanz-Admin
    end
  else Upgrade-Fehler
    O->>D: Snapshot zurückspielen
    O->>I: vorheriges Image, Wartung aus, Cron an
    O->>W: Rollback, Welle anhalten
  end
```

Belege und Begründungen:
- `admin/cli/upgrade.php` bietet `--non-interactive`, `--is-pending` (Exit-Code 2, wenn ein Upgrade aussteht) und `--is-maintenance-required` (Exit-Code 2 mit, 3 ohne Wartungsbedarf) [F] github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad admin/cli/upgrade.php.
- `admin/cli/cron.php` bietet `--disable-wait` (Cron abschalten und auf laufende Tasks warten) und `--enable` [F] Zweig MOODLE_503_STABLE, Pfad admin/cli/cron.php. `admin/cli/maintenance.php` bietet `--enable`, `--enablelater` und `--disable` [F] ebenda.
- **Rollback nur über den Datenbank-Snapshot:** `upgrade.php` bricht mit dem Fehler `downgradedcore` ab, wenn der Code älter ist als die Datenbank [F] Zweig MOODLE_503_STABLE, Pfad admin/cli/upgrade.php. Das vorherige Image allein genügt daher nie.
- **Datenverlust 0 (US-E23-005 AK3):** Zwischen Snapshot und Rollback ist die Instanz im Wartungsmodus und der Cron aus, es entstehen keine neuen Daten. moodledata wird nicht zurückgesetzt, weil Upgrade-Schritte dort nur Caches berühren [A-5.S05]; zur Sicherheit wird vor dem Upgrade ein CephFS-Snapshot angelegt und 7 Tage behalten.
- **Dauer:** Wartungszeit je Instanz unter 10 Minuten (US-E23-004 AK3), Rollback unter 30 Minuten (US-E23-005 AK2). Bei Moodle-Hauptversionen (z. B. 5.0 nach 5.1 mit public-Wechsel) gilt der Upgrade-Test aus US-E29-007 AK4 als Pflicht vor Welle 0; Hauptversionswechsel laufen nachts.

## 7 Backups, RPO und RTO (US-E23-002, US-E23-003)

| Datenart | Verfahren | Häufigkeit | Ort | Aufbewahrung |
|---|---|---|---|---|
| Datenbank | kontinuierliche WAL-Archivierung (Barman Cloud über CloudNativePG; pgBackRest als Alternative) plus tägliches Basis-Backup | WAL spätestens alle 5 min | S3 in RZ 2, Object Lock | 35 Tage |
| moodledata | restic-Snapshot (clientseitig verschlüsselt, dedupliziert) | täglich | S3 in RZ 2, Object Lock | 35 Tage |
| moodledata lokal | CephFS-Snapshot | stündlich | RZ 1 | 48 h (kein Schutz gegen RZ-Ausfall) |
| Vor Updates | Volume-Snapshot der Datenbank, CephFS-Snapshot | je Update | RZ 1 | 7 Tage |
| Clusterobjekte und Kontrollebene | Velero, Git ist führend für Instanzdefinitionen | täglich | S3 in RZ 2 | 35 Tage |
| Kontrollebene (Portal, Billing, Zammad) | Datenbank-PITR wie oben | WAL alle 5 min | S3 in RZ 2 | 35 Tage, Rechnungen nach gesetzlicher Aufbewahrung |

| Kennzahl | Standard (alle Pakete) | Enterprise (Annahme, vertraglich) | Story |
|---|---|---|---|
| RPO Datenbank | Anforderung höchstens 60 min; Auslegung 5 min | 5 min, optional asynchrone Replik in RZ 2 | US-E23-002 AK1 |
| RPO moodledata | höchstens 24 h aus RZ 2, 1 h bei Ausfall nur eines Volumes | 4 h (restic alle 4 h) | US-E23-002 AK1 |
| RTO je Instanz bis 50 GB | 4 h | 2 h | US-E23-002 AK2 |
| RTO darüber | 4 h plus 1 h je weitere 100 GB [A] | vertraglich | |
| Wiederanlauf aller Instanzen bei Totalausfall RZ 1 | 24 bis 72 h, priorisiert nach Paket [A] | warmer Standby möglich | offener Punkt OP-5.SD-04 |

Restore-Test **[E]**: Ein wöchentlicher Job wählt mindestens 5 % aller Instanzen, mindestens 3, sodass jede Instanz einmal im Quartal dran ist (US-E23-003 AK1). Er stellt in einen isolierten Namespace ohne ausgehende Verbindungen wieder her, auf einen zufälligen Zeitpunkt der letzten 7 Tage, prüft Login, Kursaufruf, Dateiabruf, Datensatzzahlen gegen zeitgestempelte Prüfdatensätze und misst die Dauer gegen das RTO. Ergebnis als Protokoll für die Audit-Zentrale und den Betriebsnachweis (US-E25-009, R2). Ein fehlgeschlagener Test eröffnet einen Vorfall mit Priorität hoch.

## 8 Skalierung und Prüfungskapazität (ADR-0009, US-E23-010, US-E23-014)

### 8.1 Reaktive Skalierung

- **Web:** Horizontal Pod Autoscaler auf CPU (Ziel 60 %) und belegte PHP-FPM-Prozesse (Ziel 70 %, über Exporter). Hochskalieren sofort, Herunterskalieren mit Stabilisierungsfenster 15 Minuten (US-E23-010 AK2). Mindest- und Höchstwerte je Größe (Abschnitt 14).
- **Adhoc-Worker:** KEDA nach Länge der Adhoc-Warteschlange und Alter der ältesten Aufgabe aus `tool_ltqmetrics`. Der Kern warnt bei Adhoc-Aufgaben ab 10 Minuten Alter und meldet ab 4 Stunden einen Fehler (`adhoctaskagewarn`, `adhoctaskageerror`) [F] config-dist.php; das Ziel der Skalierung liegt deutlich darunter (2 Minuten).
- **Datenbank:** vertikal, nicht automatisch. Größenwechsel bedeuten bei CloudNativePG einen Neustart mit Umschaltung [A] und werden deshalb nur geplant ausgeführt.
- **Cluster:** Ein **Reservepool** freier Knotenkapazität (Startwert 64 vCPU, 256 GiB) ist vorgehalten. Platzhalter-Pods mit niedriger Priorität belegen ihn und werden von Instanz-Pods verdrängt. Auf eigener Hardware ist das die einzige Elastizität; bei einem Anbieter mit Knoten-Provisionierung kommt ein Cluster-Autoscaler hinzu [A].

### 8.2 Kapazitätsprofil (Annahme, durch Lasttest zu kalibrieren)

Lastmodell [A]: Eine Testteilnahme erzeugt im Mittel einen Seitenwechsel je 45 Sekunden und eine automatische Zwischenspeicherung je 60 Sekunden; der Standardwert der Zwischenspeicherung ist 60 Sekunden [F] github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/mod/quiz/settings.php (`quiz/autosaveperiod`). Daraus folgen ca. 0,04 Anfragen je Sekunde und Teilnahme, bei 1.000 Teilnahmen ca. 40 Anfragen je Sekunde im Mittel und ca. 100 in den Spitzen bei Start und Abgabe (Faktor 2,5). Bei 0,12 s CPU je Anfrage und 60 % Zielauslastung braucht das ca. 20 vCPU im Web.

| Summe angemeldeter Teilnehmender der Instanz im Fenster | Web-Pods (je 2 vCPU, 4 GiB), Minimum | Adhoc-Worker | PostgreSQL (Primär) | Valkey |
|---|---|---|---|---|
| bis 300 (Schwellwert) | Paketstandard, reaktiv | Paketstandard | Paketstandard | Paketstandard |
| 301 bis 500 | 6 | 2 | 4 vCPU, 16 GiB | 1 GiB |
| 501 bis 1.000 | 10 | 3 | 8 vCPU, 32 GiB | 2 GiB |
| 1.001 bis 2.000 | 20 | 4 | 16 vCPU, 64 GiB, Lesereplikat für Berichte | 4 GiB |
| über 2.000 | Einzelfall, dedizierte Knoten (US-E23-013) | | | |

Abnahme: Lasttest mit 1.000 gleichzeitigen Testteilnahmen, 95. Perzentil unter 1,5 Sekunden (US-E23-010 AK1, US-E23-014 AK1). Werkzeug nach ADR-0023: k6 für das eigene Prüfungsszenario (Anmeldung, Teststart, Seitenwechsel, Zwischenspeicherung, Abgabe) mit Schwellen als Code ([Qualität und CI](06-qualitaet-und-ci.md), Abschnitt 11); der JMeter-Testplan-Generator des Kerns (`tool_generator`, `cli/maketestplan.php`, `testplan.template.jmx` [F] Zweig MOODLE_503_STABLE, Pfad public/admin/tool/generator/) bleibt Grundlast. Lauf je Release auf einer Referenzinstanz und vierteljährlich auf der Produktionsplattform außerhalb der Geschäftszeiten.

### 8.3 Reservierung

```mermaid
sequenceDiagram
  autonumber
  actor L as Lehrende
  participant F as Testformular (local_ltqplatform)
  participant K as Kapazitätsplaner (Kontroll-API)
  participant O as ltq-operator
  participant C as Cluster
  L->>F: Startzeit, Dauer, erwartete Teilnehmerzahl (ab 300)
  F->>K: Anfrage: Instanz, Fenster, Anzahl (ohne Kurs- und Personenbezug)
  K->>K: Vorlauf mindestens 48 h? Paketkontingent? freie Reserve im Fenster?
  alt reservierbar
    K-->>F: bestätigt, Reservierungs-ID
    F-->>L: Hinweis „Kapazität reserviert“
  else nicht reservierbar
    K-->>F: maximal reservierbare Zahl, frühester Zeitpunkt
    F-->>L: verständliche Fehlermeldung, Test bleibt speicherbar (US-E23-014 AK2)
    F->>F: Benachrichtigung an Instanz-Admin
  end
  Note over K,O: Nacht vor dem Termin
  K->>O: Datenbankgröße nach Profil anheben (geplante Umschaltung)
  Note over K,C: 60 min vor Start
  K->>O: Platzhalter-Pods im Reservepool
  Note over K,C: 30 min vor Start bis 30 min nach Ende
  O->>C: Mindestreplikate Web und Worker nach Profil, Update-Sperre
  Note over K,C: 30 min nach Ende
  O->>C: Mindestreplikate zurück, Datenbankgröße in der Folgenacht zurück
```

**[E]** Die Anfrage an den Kapazitätsplaner ist die einzige Verbindung, die eine Instanz von sich aus zur Kontrollebene aufbaut (Ausnahme zur Regel der Gesamtarchitektur, Abschnitt 3; ADR-0020). Sie trägt nur Instanz-ID, Zeitfenster und Anzahl, authentifiziert mit einem Instanz-Token. Ist der Planer nicht erreichbar, speichert das Formular den Test, markiert die Reservierung als „nicht bestätigt“ und benachrichtigt die Admin; es entsteht keine stillschweigende Teilreservierung. Bei Selbsthosting ohne `local_ltqplatform` zeigt das Formular nur den Hinweis auf Lastspitzen (US-E23-014, Hinweis).

Seit ADR-0009 ist US-E23-010 Must und MVP; der Hinweis von US-E23-014 ist entsprechend aktualisiert (OP-5.SD-08, erledigt).

## 9 Pakete und Limitdurchsetzung (E22)

### 9.1 Paketkatalog

**[E]** Pakete sind versionierte Dateien im Git-Repository der Kontrollebene (US-E22-001 AK1). Eine CI-Prüfung stellt sicher, dass kein Basispaket ein Flag des KI-Pakets enthält (US-E22-001 AK3). Beispiel (Namen und Werte sind Platzhalter, Paketzuschnitt und Preise entscheidet Phase 8):

```yaml
apiVersion: pakete.ltq/v1
kind: Paket
metadata:
  name: professional
  version: 3
spec:
  groesse: M
  features:
    - local_ltqcompliance
    - local_ltqreports
    - local_ltqreports:aggregation
    - local_ltqbuilder
  limits:
    aktiveNutzer: 1000
    speicherGB: 200
    pruefungsTeilnehmendeJeFenster: 1000
    bbbGleichzeitig: 100
  support:
    erstreaktion: {kritisch: "2h", hoch: "8h", normal: "2d"}
  backup:
    rpoDatenbankMin: 60
    rtoStunden: 4
```

### 9.2 Durchsetzung

| Limit oder Recht | Ort der Durchsetzung | Mechanismus | Story |
|---|---|---|---|
| Funktionsumfang | Instanz | `packagefeatures` als erzwungene Einstellung (ADR-0013); Konsole zeigt „im Paket … enthalten“, nicht schaltbar | US-E22-001 |
| Upgrade | Kontrollebene und Instanz | Commit der neuen Paketversion, Operator schreibt JSON-Datei und wendet Paket-Preset per CLI an, Größe und HPA-Grenzen ändern sich ohne Neustart der Datenbank; Ziel unter 5 min | US-E22-003 |
| Downgrade | Kontrollebene und Instanz | Vorschau im Portal (welche Flags fallen weg, welche Limits sind überschritten); Flags werden deaktiviert, nie deinstalliert | US-E22-004 |
| Nutzerzahl | Instanz (`local_ltqplatform`) und Kontrollebene (Zählung) | Warnstufen 80 % und 100 % im System und per E-Mail; bei 100 % keine neuen Konten, bestehende melden sich weiter an | US-E22-002 |
| Speicher | Kontrollebene | Warnstufen 80 % und 100 %; CephFS-Quote erst bei 120 % als Schutz gegen Fehlbedienung; Zusatzkontingent als Add-on (R2) | US-E22-002, US-E22-010 |
| Prüfungskapazität | Kapazitätsplaner | Kontingent je Fenster | US-E23-014 |
| KI-Add-on | Operator | Installation des KI-Pakets nur bei Buchung, Deinstallation bei Kündigung | US-E22-009 |
| Kein hartes Aussperren | alle | Lernende können sich immer anmelden | US-E22-012 (Won't) |

**Nutzeranlage bei 100 %:** Der Kern hat in 5.0 und 5.3 keinen Hook vor dem Anlegen eines Kontos; die Hooks in `user/classes/hook/` sind `after_login_completed`, `before_user_deleted`, `before_user_updated`, `extend_bulk_user_actions`, `extend_default_homepage` und `extend_user_menu` [F] Zweige MOODLE_500_STABLE und MOODLE_503_STABLE. **[E]** `local_ltqplatform` setzt bei 100 % drei Stellschrauben über erzwungene Einstellungen und Rollen: Selbstregistrierung aus, automatische Kontoanlage der Authentifizierungs-Plugins aus, Capability `moodle/user:create` für Nicht-Admins verboten; Admins sehen einen Hinweis. Ob alle Wege der Kontoanlage (Upload, Web Services, SSO, Einschreibung mit Kontoanlage) damit abgedeckt sind, prüft ein Spike (A-5.S07).

**Zählweise:** US-E22-002 setzt ein Limit für aktive Nutzer, verhindert aber die Anlage neuer Konten. Technisch zählt die Durchsetzung angelegte, nicht gesperrte Konten, die Abrechnung aktive Nutzer im Monat (AK3). Die Zählweise ist geschäftsstrategisch (OP-5.SD-06).

## 10 Partnerbetrieb (E24)

| Thema | Umsetzung | Story | Rel. |
|---|---|---|---|
| Datenmodell | Partner als optionaler Fremdschlüssel am Kunden, eine Ebene | US-E24-001, US-E24-011 | MVP |
| Partner-Portal | gleiche Anwendung wie das Kundenportal mit Rolle „Partner“; Autorisierung über Partner-ID in jeder Abfrage, Autorisierungstests nach ASVS 5.0, Kapitel V8 (Autorisierung; ADR-0022) | US-E24-002 | R2 |
| Instanz unter Partnermarke | Partnerdomain mit Wildcard-Eintrag und Wildcard-Zertifikat (DNS-01 bei Delegation einer Subzone, sonst HTTP-01 je Instanz); Branding-Paket als Preset | US-E24-003, US-E15-007 | R2 |
| Branding-Verteilung | Änderung am Branding-Paket löst einen Preset-Job in allen Instanzen des Partners ohne eigenes Branding aus; Ziel unter 15 min | US-E24-003 AK3 | R2 |
| Keine Anbieterkennung | Theme, E-Mail-Vorlagen (`local_ltqterms`), Zertifikate, HTTP-Kopfzeilen ohne Learnteq; automatisierte Suche in Oberflächen und E-Mails je Release | US-E24-003 AK2, US-E15-007 AK2 | R2 |
| Absenderdomain | Mail-Relay signiert mit DKIM-Schlüssel je Partnerdomain; Portal prüft SPF, DKIM, DMARC | US-E24-005 | R2 |
| Endkundenpakete | Partnerpaket referenziert ein Basispaket und darf nur Teilmengen enthalten (Validierung im Katalog) | US-E24-006 | R2 |
| Abrechnung | Learnteq rechnet mit dem Partner ab (Sammelrechnung, Positionen je Instanz, taggenau); der Partner rechnet selbst mit seinen Kunden ab | US-E24-004 | R2 |
| Delegierter Support | Partnerkonto im Portal-Identitätsdienst mit MFA; zeitlich begrenzte Rolle in der Instanz über Web Service von `local_ltqplatform`; Widerruf beendet Sitzungen über `\core\session\manager::kill_user_sessions()` [F] Zweig MOODLE_503_STABLE, Pfad public/lib/classes/session/manager.php | US-E24-007 | R2 |
| Partner-API | dieselbe Kontroll-API wie das Portal, OpenAPI 3.1, Scopes, 6 Monate Übergangsfrist | US-E24-008 | R2 |
| Partner-Akademie | eigene Instanz der Plattform | US-E24-010 | R2 |

**[E]** Die Abrechnung des Partners mit seinen Endkunden bleibt beim Partner. Learnteq tritt gegenüber Endkunden eines Partners nicht als Rechnungssteller auf; das vermeidet Haftungs- und AVV-Ketten (Begründung analog US-E24-011). Die AVV-Kette lautet: Endkunde (Verantwortlicher), Partner (Auftragsverarbeiter), Learnteq (Unterauftragsverarbeiter).

## 11 Managed und On-Premise

| Variante | Isolation | Betrieb | Story |
|---|---|---|---|
| SaaS Standard | Zelle je Instanz im gemeinsamen Cluster | Learnteq | E21 bis E23 |
| Managed dediziert, Stufe 1 | eigene Knoten (Taints und Tolerations), eigenes Gateway, eigene Datenbank mit 3 Knoten, eigener Valkey; geteilt nur Kontrollebene, Monitoring mit Mandantenkennung, Backup-Ziel mit eigenem Bucket | Learnteq, gleicher Provisionierungsweg | US-E23-013 |
| Managed dediziert, Stufe 2 | eigener Kubernetes-Cluster (Cluster API) | Learnteq | US-E23-013 (auf Anfrage) |
| On-Premise mit Learnteq-Betrieb | Kundencluster, Argo CD im Kundencluster zieht die Instanzdefinition (nur ausgehende Verbindung), Agent meldet Kennzahlen | Learnteq aus der Ferne | US-E23-012 (R3) |
| On-Premise ohne Internet | signiertes Offline-Paket mit Images, Helm-Chart, SBOM | Kunde oder Partner | US-E23-012 AK2 (R3) |
| Selbsthosting | öffentliches Helm-Chart und Compose-Datei, keine Kontrollebene, kein `local_ltqplatform` | Kunde | US-E20-006 (R2), US-E20-005 |

**[E]** Isolationstest für US-E23-013 AK1: automatischer Nachweis, dass kein Pod der dedizierten Instanz auf einem geteilten Knoten läuft und keine NetworkPolicy Verkehr aus fremden Namespaces zulässt. SLA-Bericht im Portal (US-E23-013 AK3) aus Blackbox-Verfügbarkeit, Zammad-Reaktionszeiten und Backup-Protokollen. Sicherheitsupdates lassen sich nicht zurückstellen (AK2). Für AK4 gilt: Dieselben Artefakte wie beim Selbsthosting, kein proprietärer Bestandteil.

## 12 Monitoring, Logs, Statusseite, Support

| Bereich | Umsetzung | Story |
|---|---|---|
| Metriken | Prometheus je Cluster, Langzeitspeicher mit Thanos [A]; Exporter für PHP-FPM, nginx, PostgreSQL, Valkey, Ceph; Instanzkennzahlen aus `tool_ltqmetrics` (Cron-Lauf, Adhoc-Warteschlange, Nutzerzahlen ohne Personenbezug, Versionen) | US-E23-001, US-E23-006 |
| Alarme | Alertmanager an die Bereitschaft; externe Blackbox-Prüfung alle 30 s, Alarm nach 2 Fehlschlägen innerhalb von 2 Minuten; Cron länger als 15 Minuten ohne Erfolg | US-E23-001 AK1, AK2 |
| Dashboards | Standard-Dashboards je Instanz automatisch über Label des Operators | US-E23-001 AK3 |
| Versionsmatrix | Inventar aus `LtqInstance` und `tool_ltqmetrics`, Abgleich mit SBOM und CVE-Daten | US-E23-006, US-E29-002 AK3 |
| Logs | Fluent Bit nach Loki; zwei Ströme: vollständig mit IP für 7 Tage, danach nur der Strom mit gekürzter IP bis 30 Tage; Suche nach Request-ID (nginx setzt sie, PHP schreibt sie mit) | US-E23-008 |
| Datensparsamkeit | keine Klarnamen und E-Mail-Adressen in Metriken und Logs; Daten in DE | US-E23-001 AK4 |
| Statusseite | eigene Open-Source-Statusseite bei einem anderen Anbieter in DE/EU, E-Mail- und RSS-Abo | US-E23-007 |
| Support | Zammad mit SSO aus dem Portal, Mandantentrennung über Organisationen, Eskalation bei 80 % der Reaktionszeit, Monatsbericht | US-E23-015 |

## 13 Sicherheit und Datenschutz im Betrieb

- **Lieferkette:** Images aus der eigenen Registry (Harbor), signiert (cosign, R2 Pflicht nach US-E29-011), SBOM je Image (US-E29-002), Schwachstellenscan bei Build und täglich im Betrieb (US-E19-005). Richtlinien (Kyverno) lassen nur Images der eigenen Registry zu.
- **Clean-Core-Integrität im Betrieb (US-E29-016):** Code liegt im Image, Dateisystem schreibgeschützt; ein täglicher Job vergleicht Prüfsummen der laufenden Pods mit dem Release-Manifest.
- **Zugriff von Learnteq auf Instanzen:** nur mit Zustimmung der Kundin (US-E23-015, Hinweis), über persönliches Konto mit MFA, zeitlich begrenzt, protokolliert; kein geteiltes Admin-Konto. Notfallzugriff (Break-Glass) mit Vier-Augen-Prinzip und Nachmeldung.
- **AVV und TOM (US-E19-009):** Die TOM-Beschreibung leitet sich aus diesem Dokument ab (Abschnitte 4.4, 7, 12); Unterauftragsverarbeiter mit Sitz und Zweck auf der Trust-Seite (US-E19-017).
- **Kern-KI:** Im SaaS gesperrt nach ADR-0006; die Provisionierung setzt die Sperre über erzwungene Einstellungen, der Wellen-Controller prüft sie nach jedem Update.

## 14 Kostenmodell je Instanzgröße (Annahme)

Alle Werte sind Annahmen für die Planung und durch Angebote der Rechenzentrums- bzw. Infrastrukturanbieter zu ersetzen (OP-5.SD-02). Bewertet werden Ressourcenanforderungen (Requests), nicht Obergrenzen.

**Kostensätze [A]:** vCPU 15 Euro im Monat, RAM 4 Euro je GiB im Monat, replizierter verschlüsselter Block- und CephFS-Speicher 0,15 Euro je GB im Monat, Objektspeicher mit Object Lock in RZ 2 0,03 Euro je GB im Monat; Backup-Volumen 2,5-fach der Nutzdaten.

| Größe | Typischer Einsatz (Annahme) | Web (min bis max) | Cron, Adhoc | PostgreSQL | Valkey | moodledata |
|---|---|---|---|---|---|---|
| XS | Testphase, bis 50 Nutzer | 1 × 0,25 vCPU, 1 GiB | Cron 0,1 vCPU (verarbeitet auch Adhoc) | 1 × 0,25 vCPU, 0,5 GiB, 5 GB | 0,05 vCPU, 128 MiB | 5 GB |
| S | bis 250 aktive Nutzer | 2 bis 4 × 0,5 vCPU, 1,5 GiB | 0,25 vCPU; 1 bis 3 × 0,25 vCPU | 1 × 0,5 vCPU, 1 GiB, 20 GB | 0,1 vCPU, 256 MiB | 50 GB |
| M | bis 1.000 aktive Nutzer | 2 bis 8 × 1 vCPU, 2 GiB | 0,25 vCPU; 1 bis 4 × 0,5 vCPU | 2 × 1 vCPU, 4 GiB, 50 GB | 0,25 vCPU, 512 MiB | 200 GB |
| L | bis 5.000 aktive Nutzer | 3 bis 16 × 2 vCPU, 4 GiB | 0,5 vCPU; 2 bis 8 × 1 vCPU | 2 × 4 vCPU, 16 GiB, 200 GB | 0,5 vCPU, 2 GiB | 1.000 GB |
| XL | dediziert, Enterprise | 3 dedizierte Knoten × 16 vCPU, 64 GiB | auf den Knoten | 3 × 8 vCPU, 32 GiB, 500 GB | 1 vCPU, 4 GiB | 3.000 GB |

Gemeinkosten [A] bei 300 Instanzen (Mix: 40 XS, 150 S, 80 M, 25 L, 5 XL): Plattformdienste und Kontrollebene ca. 5.200 Euro, Reservepool für Prüfungen ca. 2.000 Euro, zusammen ca. 7.200 Euro im Monat; Betriebsteam mit Bereitschaft (4 Vollzeitstellen zu je 9.000 Euro Vollkosten) ca. 36.000 Euro im Monat. Verteilung nach Gewicht (XS 0,25, S 1, M 2, L 6, XL 10).

| Größe | Infrastruktur direkt | Plattformanteil | Betriebspersonal | Selbstkosten je Monat |
|---|---|---|---|---|
| XS | ca. 20 Euro | ca. 3 Euro | ca. 17 Euro | **ca. 40 Euro** |
| S | ca. 70 Euro | ca. 14 Euro | ca. 69 Euro | **ca. 150 Euro** |
| M | ca. 195 Euro | ca. 28 Euro | ca. 138 Euro | **ca. 360 Euro** |
| L | ca. 760 Euro | ca. 83 Euro | ca. 415 Euro | **ca. 1.260 Euro** |
| XL | ca. 3.200 Euro | ca. 138 Euro | ca. 690 Euro | **ca. 4.030 Euro** |

Weitere Positionen (nicht enthalten) [A]: BigBlueButton-Pool (z. B. 4 Server mit je 16 vCPU und 32 GiB, ca. 1.500 Euro im Monat, als Add-on nach gleichzeitigen Teilnehmenden abzurechnen), Collabora (ca. 200 Euro im Monat geteilt), Nextcloud je Kunde wie Größe S, Zertifizierungen (ISO 27001, Audits), Software-Supportverträge für Betriebskomponenten, Lizenzkosten fallen nicht an. Eine Prüfungsreservierung für 1.000 Teilnehmende über 4 Stunden kostet bei Stundenabrechnung nur wenige Euro; auf eigener Hardware liegt der Aufwand im vorgehaltenen Reservepool.

Folgerungen **[E]**: Ab Größe S bestimmt das Betriebspersonal die Selbstkosten. Automatisierung (Abschnitte 5 bis 8) ist daher der wichtigste Kostenhebel; bei 1.000 Instanzen mit 6 Stellen sinkt der Personalanteil je Gewichtseinheit um etwa die Hälfte. Preise und Pakete legt Phase 8 fest.

## 15 Aufwände der SaaS-Schicht

Keiner der folgenden Bausteine steht im Phase-2-Backlog. Nicht enthalten, weil bereits geschätzt: `tool_ltqmetrics` (6 PT, Phase 2), `tool_ltqexport` (20 PT, Phase 2), `local_ltqplatform` Grundumfang (15 PT, Gesamtarchitektur Abschnitt 11), `ltq-ci` (Gesamtarchitektur Abschnitt 11).

### 15.1 MVP

| Baustein | Inhalt | Stories | PT (Spanne) |
|---|---|---|---|
| Plattform-Grundlage | Infrastruktur als Code, Ceph (Rook), Gateway, cert-manager, DNS-Automatisierung, OpenBao, External Secrets, Kyverno, Harbor, Netzrichtlinien, security.txt | US-E19-008, US-E21-004, US-E19-004 | 30 (22 bis 45) |
| Images und Helm-Chart | Image je Moodle-Version mit public-Weiche, nginx und PHP-FPM, schreibgeschützter Code, `config.php` aus Umgebung, CLI-Jobs, SBOM | US-E29-002, US-E29-016, US-E20-006 | 18 (12 bis 25) |
| `ltq-operator` | CRD `LtqInstance`, Abgleich aller Ressourcen, Fehlerbehandlung, Finalizer, Deprovisionierung mit Löschprotokoll | US-E21-003, US-E20-008, US-E19-008 | 45 (35 bis 60) |
| GitOps | Repository der Instanzdefinitionen, Argo CD, Drift-Meldung | US-E21-003 AK3 | 6 (4 bis 8) |
| Golden-Datenbank und Warm-Pool | Erzeugung je Release, Pool-Verwaltung, Lasttest 50 Bestellungen | US-E21-003 AK1, AK4 | 8 (5 bis 12) |
| Kundenportal | Konto, Bestellstrecke, Testphase, Domainverwaltung, Kündigung, AVV und TOM, Trust-Seite, Nutzungsübersicht, Paketwechsel, Exportstart, Namensprüfung, Partner-Feld | US-E21-001, US-E21-002, US-E21-005, US-E21-007, US-E19-009, US-E19-017, US-E22-003, US-E22-004, US-E22-008, US-E15-013, US-E24-001 | 55 (40 bis 75) |
| Billing-Anbindung | Abonnements, taggenaue Abrechnung, Mahnstufen, VIES, Zahlungsanbieter mit SEPA, Webhooks, Adapter | US-E22-005, US-E22-007 | 30 (22 bis 42) |
| E-Rechnung | XRechnung und ZUGFeRD (EN 16931), Validierung in CI | US-E22-006 | 8 (6 bis 12) |
| Paketkatalog und Limit-Dienst | Paketdateien, Validierung ohne KI-Flags, Zählwerte, Warnstufen | US-E22-001, US-E22-002 | 12 (8 bis 16) |
| Monitoring und Logs | Prometheus, Alertmanager, Grafana, Blackbox, Loki mit IP-Kürzung, Versionsmatrix | US-E23-001, US-E23-006, US-E23-008 | 20 (15 bis 28) |
| Statusseite | getrennt gehostet, Abo | US-E23-007 | 3 (2 bis 5) |
| Backup und Restore-Test | PITR, restic, Object Lock in RZ 2, wöchentlicher Restore-Test mit Protokoll | US-E23-002, US-E23-003 | 20 (15 bis 28) |
| Wellen-Controller | Wellen, Gates, Snapshot, Upgrade-Job, Smoke-Tests, Rollback, Sperrfenster | US-E23-004, US-E23-005, US-E23-014 | 30 (22 bis 40) |
| Skalierung und Kapazitätsplaner | HPA-Profile, KEDA, Reservepool, Kapazitäts-API, Durchführung und Kalibrierung der Lasttests (Skript und Schwellen des k6-Szenarios: Qualität und CI, Abschnitt 17) | US-E23-010, US-E23-014 | 22 (16 bis 30) |
| Support-Anbindung | Zammad, SSO, SLA-Eskalation, Monatsbericht | US-E23-015 | 10 (7 bis 14) |
| Mail und DNS | Mail-Relay mit DKIM, Rückläufer, DNS-Einträge | US-E21-004, US-E21-006 | 6 (4 bis 9) |
| Vollexport und Exit-Test | Export-Job (Dump, moodledata, Manifest, Prüfsumme), Exit-Test je Release | US-E20-001, US-E20-005 | 10 (7 bis 14) |
| Erweiterung `local_ltqplatform` | Nur-Lese-Modus, Einmal-Link für Erstzugang, Sperre der Kontoanlage, Web Service für Support-Rollen | US-E20-008, US-E22-005, US-E22-004, US-E21-006 | 12 (8 bis 18) |
| Sicherheitsbetrieb | Scans im Betrieb, Isolationstest je Welle, TLS-Prüfung, Pod-Sicherheit | US-E19-005, US-E19-008 | 10 (7 bis 14) |
| Betriebsdokumentation | Runbooks, Bereitschaft, TOM, Exit-Handbuch | US-E19-009, US-E20-005 | 10 (7 bis 14) |
| Migrationsanalyse | Plugin-Bericht aus Backup, Mapping (z. B. `mod_hvp` nach `mod_h5pactivity`), Migrationsbericht | US-E20-011 | 18 (12 bis 26) |
| **Summe MVP** | | | **383 (276 bis 535)** |

### 15.2 R2 und R3

| Baustein | Stories | Rel. | PT (Spanne) |
|---|---|---|---|
| Partner-Portal und Branding-Verteilung | US-E24-002, US-E24-003, US-E24-006, US-E15-007 | R2 | 30 (22 bis 40) |
| Partner-API | US-E24-008 | R2 | 12 (8 bis 16) |
| Partnerabrechnung | US-E24-004 | R2 | 10 (7 bis 14) |
| Partner-Absenderdomains | US-E24-005 | R2 | 5 (3 bis 8) |
| Delegierter Support-Zugang | US-E24-007 | R2 | 8 (6 bis 12) |
| Partner-Akademie | US-E24-010 | R2 | 3 (2 bis 5) |
| Dedizierte Managed-Instanz | US-E23-013 | R2 | 15 (10 bis 20) |
| Selbsthosting-Artefakte öffentlich | US-E20-006 | R2 | 12 (8 bis 16) |
| Wartungsfenster und Vorschau-Instanz | US-E23-009, US-E23-016 | R2 | 12 (8 bis 16) |
| Migration bestehender Instanzen | US-E20-007 | R2 | 15 (10 bis 22) |
| Standortwahl, zweiter Cluster | US-E21-008 | R2 | 15 (10 bis 20) |
| Starter-Site bei Bestellung | US-E21-009 | R2 | 4 (3 bis 6) |
| KI-Add-on buchen | US-E22-009 | R2 | 6 (4 bis 8) |
| Zusatzkontingente | US-E22-010 | R2 | 4 (3 bis 6) |
| Kursrestore durch Kunden-Admin | US-E23-011 | R2 | 8 (5 bis 12) |
| Betriebsnachweise | US-E25-009 | R2 | 6 (4 bis 9) |
| Manipulationsgeschützter Audit-Speicher | US-E25-010 | R2 | 8 (5 bis 12) |
| Signierte Releases | US-E29-011 | R2 | 4 (3 bis 6) |
| **Summe R2** | | | **177 (121 bis 248)** |
| Agent und Offline-Pakete | US-E23-012 | R3 | 20 (15 bis 30) |
| Kundeneigene Schlüssel | US-E19-012 | R3 | 15 (10 bis 22) |
| Export in kundeneigenen Speicher | US-E20-009 | R3 | 5 (3 bis 8) |
| Nutzungsbasierte KI-Abrechnung | US-E22-011 | R3 | 8 (6 bis 12) |
| Partner-Dashboard | US-E24-009 | R3 | 8 (5 bis 12) |
| **Summe R3** | | | **56 (39 bis 84)** |

Einordnung: Mit QA-Zuschlag (ca. 30 %) ergibt das MVP der SaaS-Schicht rund 500 PT (Spanne ca. 360 bis 700). Die Gesamtschätzung über alle Schichten steht in [Aufwand und Releaseplan](08-aufwand-und-releaseplan.md). Laufender Betrieb (Bereitschaft, Pflege der Plattform) ist nicht als Projektaufwand gezählt, sondern im Kostenmodell (Abschnitt 14).

## 16 Annahmen

| ID | Annahme | Prüfung bis |
|---|---|---|
| A-5.S01 | bestätigt (2026-11-19): Lizenzen der Betriebskomponenten aus ADR-0019 an der Lizenzdatei des jeweiligen Repositorys geprüft; Grafana und Loki sind AGPL-3.0-only mit Apache-2.0-Teilbereichen, Forgejo nur über die Projektmitteilung belegt ([OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 1). Laufende Prüfung über SBOM und Allowlist bleibt | Phase 7, Aufbau der Plattform |
| A-5.S02 | Valkey ist für `\core\session\redis` und `cachestore_redis` protokollkompatibel; gestützt: Valkey ist laut README ein Fork von Redis vor dem Lizenzwechsel, der Kern nutzt die phpredis-Klassen `\Redis` und `\RedisCluster` (Zweig MOODLE_503_STABLE, Pfad public/lib/classes/session/redis.php) | Phase 7, Lasttest |
| A-5.S03 | Der Kern schreibt im Betrieb nicht in `dirroot`, wenn Selbstinstallation und Update-Verteilung abgeschaltet sind; schreibgeschütztes Code-Dateisystem ist möglich | Phase 7, Spike 2 PT |
| A-5.S04 | CephFS trägt die Last von bis zu 20 Web-Pods einer Instanz mit Antwortzeiten im Ziel | Phase 7, Lasttest |
| A-5.S05 | Upgrade-Schritte ändern in moodledata nur Caches und temporäre Dateien, Rollback der Datenbank allein ist konsistent | Phase 7, Upgrade-Tests |
| A-5.S06 | Ein instanzweiter Nur-Lese-Modus ist über `local_ltqplatform` ohne Kernänderung umsetzbar | Phase 7, Spike 3 PT |
| A-5.S07 | Die Sperre der Kontoanlage bei 100 % lässt sich über erzwungene Einstellungen und Capabilities für alle Anlagewege durchsetzen | Phase 7, Spike 2 PT |
| A-5.S08 | Lastmodell der Prüfungen (Seitenwechsel je 45 s, 0,12 s CPU je Anfrage, Spitzenfaktor 2,5) | Phase 7, Lasttest mit 1.000 Teilnahmen |
| A-5.S09 | Kostensätze und Personalkosten in Abschnitt 14 | Angebote zu OP-4.05 |
| A-5.S10 | Größenwechsel der Datenbank bei CloudNativePG erfolgt mit kurzer Umschaltung ohne Datenverlust | Phase 7 |
| A-5.S11 | Scalelite trennt BigBlueButton-Mandanten mit eigenem Geheimnis je Instanz | Phase 7 |
| A-5.S12 | teilweise bestätigt (2026-11-19): PostgreSQL 17 ist Mindestversion für 5.3 und erfüllt die Mindestversionen 14 bis 16 von 5.0 bis 5.2; eine Höchstversion kennt `environment.xml` nicht; ob 5.0 bis 5.2 auf 17 fehlerfrei laufen, ist in der Kern-CI nicht abgedeckt (Abschnitt 2) | Phase 7, CI-Matrix |

## 17 Offene Punkte

| ID | Punkt | Art | Verantwortlich |
|---|---|---|---|
| OP-5.SD-01 | Hosting-Entscheidung (Learnteq-Cloud oder deutscher Anbieter), Rechenzentren 1 und 2, Nachweise (ADR-0019) | **geschäftsstrategisch, Entscheidung Auftraggeber** (OP-4.05) | Auftraggeber |
| OP-5.SD-02 | Angebote einholen und Kostenmodell (Abschnitt 14) ersetzen | Einkauf | DevOps, Produktleitung |
| OP-5.SD-03 | Billing-System: Desk-Analyse erledigt (2026-11-19, [OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 3): Lago ohne Premium-Lizenz bleibt Empfehlung, Mahnstufen im Billing-Adapter, weil Mahnkampagnen in Lago an die Premium-Lizenz gebunden sind; offen sind der Spike (5 PT) mit KoSIT-Validierung der Lago-E-Rechnung und die Wahl des EU-Zahlungsanbieters | Technik und Einkauf | DevOps, Finanzen |
| OP-5.SD-04 | Wiederanlaufziel bei Totalausfall von RZ 1 (kalter oder warmer Standby in RZ 2) | **geschäftsstrategisch** (Kosten) | Auftraggeber |
| OP-5.SD-05 | RPO, RTO und Reaktionszeiten je Paket | **geschäftsstrategisch** (Phase 8) | Auftraggeber |
| OP-5.SD-06 | Zählweise des Nutzerlimits (angelegt oder aktiv), Dauer und Limits der Testphase, Schwellwert und Vorlauf der Prüfungsreservierung | **geschäftsstrategisch** (Phase 8) | Auftraggeber |
| OP-5.SD-07 | erledigt (2026-11-14): Portal, Kontroll-API, Billing und E-Rechnung intern; Operator, Helm-Chart und Compose-Dateien öffentlich unter Apache-2.0 (ADR-0020, ADR-0021). Ursprüngliche Empfehlung: AGPL-3.0-or-later für Portal, Kontroll-API und Operator | **geschäftsstrategisch** | Auftraggeber |
| OP-5.SD-08 | erledigt: Hinweis in US-E23-014 nennt US-E23-010 jetzt als Must, MVP | Backlog-Pflege | Produktleitung |
| OP-5.SD-09 | Wahl der ACME-Zertifizierungsstelle laut Hinweis zu US-E21-004 (ADR-0019). Empfehlung (2026-11-19, [OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 4): Let's Encrypt primär; Actalis (Italien) als kostenlose Ausweichlösung für Kundendomains (keine Wildcards, höchstens zwei Namen); für das Wildcard-Zertifikat ein kostenpflichtiges ACME-Konto bei einer EU-CA. Freigabe durch den Datenschutz offen | Technik und Datenschutz | DevOps, Datenschutz |
| OP-5.SD-10 | Annahmen A-5.S01 bis A-5.S12 prüfen; Desk-Prüfung erledigt (2026-11-19): A-5.S01 bestätigt, A-5.S02 gestützt, A-5.S12 teilweise bestätigt; übrige Annahmen nur durch Messung, Spike oder Angebot prüfbar | Prüfung | DevOps, Phase 7 |
| OP-5.SD-11 | Rechtliche Prüfung: Pflichten zur E-Rechnung und Aufbewahrung, AVV-Kette im Partnerfall, Bewertung von Anbietern mit Konzernsitz außerhalb der EU | Recht | Compliance (OP-1.04) |

## 18 Nächster Schritt

Entscheidung des Auftraggebers zu OP-4.05 (ADR-0019), danach Angebote und Kostenmodell. In Phase 7 zuerst Plattform-Grundlage, Images mit Helm-Chart und `ltq-operator` mit Golden-Datenbank, weil Provisionierung, Wellen und Lasttests darauf aufbauen. Die Spikes A-5.S03, A-5.S06 und A-5.S07 laufen parallel zum Aufbau von `local_ltqplatform`.
