# tool_ltqmetrics: Metrik-Endpunkt im Prometheus-Format

Der Endpunkt liefert Kennzahlen einer Instanz im Prometheus-Textformat 0.0.4: Versionen (Versionsmatrix), Cron, geplante Aufgaben, Adhoc-Warteschlange (Eingang der KEDA-Skalierung der Adhoc-Worker), Nutzer- und Kurszahlen ohne Personenbezug, Wartungsmodus, ausstehendes Upgrade und die Feature-Flags der Steuerkonsole. Andere Plugins der Suite können über einen Hook eigene Metriken beisteuern. Er ist einer der drei Wege, über die die SaaS-Schicht mit einer Instanz spricht (Gesamtarchitektur Abschnitt 3; 07 Abschnitt 8.4; US-E23-001, US-E23-006).

Stand: Version 0.2.0 (Inkrement 32), Reifegrad Alpha. Review und Nachtest Runde 2 gelten für 0.1.0; die Teile aus 0.2.0 sind noch nicht in einer Moodle-Instanz getestet und auf 5.2 nicht geprüft.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- Ordner nach `public/admin/tool/ltqmetrics` kopieren und aus dem Wurzelverzeichnis von Moodle `php admin/cli/upgrade.php --non-interactive` ausführen.
- **Keine harte Abhängigkeit.** Die Gesamtarchitektur (Abschnitt 4.1) führte `hart: console`. Entschieden ist eine weiche Kopplung: Der Endpunkt braucht von der Konsole nur die Werte der Feature-Flags. Ist `local_ltqconsole` nicht installiert (Feature Detection in `classes/local/compat.php`, ADR-0012), fehlt nur die Metrik `ltq_feature_enabled`. Gründe: Das Monitoring muss eine Instanz auch dann beobachten können, wenn die Konsole fehlt, defekt ist oder gerade deinstalliert wird; Self-Hosting ohne Konsole bleibt möglich (R-OS-04); die CI weist auf MariaDB die Installation ohne Konsole nach.
- Das Plugin kennt das KI-Paket nicht (ADR-0004) und ändert keine Kerndateien.

## Endpunkt

`GET /admin/tool/ltqmetrics/metrics.php` (in 5.1 bis 5.3 unter `public/`, die Adresse bleibt gleich). Das Skript läuft ohne Sitzung und Cookies (`NO_MOODLE_COOKIES`). Die Prüfungen laufen in dieser Reihenfolge, damit ein Aufrufer ohne Token nichts über den Zustand der Website erfährt:

| Reihenfolge | Situation | Status | Inhalt |
|---|---|---|---|
| 1 | Endpunkt ausgeschaltet (Standard), kein nutzbares Token oder, mit `listeneronly`, nicht über den internen Listener | 404 | leer |
| 2 | Adresse nicht in der Erlaubnisliste | 403 | leer |
| 3 | Token fehlt, falsch oder nicht als Bearer | 401 (`WWW-Authenticate: Bearer realm="ltqmetrics"`) | leer |
| 4 | Methode außer GET und HEAD | 405 (`Allow: GET, HEAD`) | leer |
| 5 | Upgrade läuft (`upgraderunning`) | 503 (`Retry-After: 60`) | leer |
| | unerwarteter Fehler | 500 | leer, Details nur im Server-Log |
| | berechtigt | 200, `Content-Type: text/plain; version=0.0.4; charset=utf-8` | Metriken |

Alle Antworten tragen `Cache-Control: no-store` und `X-Content-Type-Options: nosniff`. Ausgaben anderer Programmteile (Hinweise, Beiträger mit `echo`) werden verworfen und gelangen nie vor die Antwort.

Zwei Fälle beantwortet der Kern, bevor das Plugin läuft:

- **Host weicht von `wwwroot` ab:** `initialise_fullme()` in `lib/setuplib.php` leitet mit 303 und einer HTML-Seite auf `wwwroot` um, solange `$CFG->reverseproxy` nicht gesetzt ist. Ein Abruf über die Kubernetes-Service-Adresse (`Host: web.instance-abc.svc`) erreicht den Endpunkt deshalb nicht. In der Plattform läuft der Abruf über den internen Listener (siehe „Interner Listener“), der den Host von `wwwroot` setzt.
- **Kommandozeilen-Wartungsmodus** (`climaintenance.html`): 503 mit HTML; Prometheus wertet das als fehlgeschlagenen Abruf.

### Token

- **Token-Datei (Plattform):** Die Einstellung `tokenfile` nennt den Pfad einer eingehängten Secret-Datei aus OpenBao (07 Abschnitt 8.2). Sie wird nur in `config.php` gesetzt; die Einstellungsseite zeigt den Pfad an, ändert ihn aber nicht. Die Datei wird bei jedem Abruf gelesen (höchstens 4096 Byte, Leerraum am Rand wird entfernt), das Token steht nie in der Datenbank.

  ```php
  $CFG->forced_plugin_settings['tool_ltqmetrics'] = [
      'enabled' => 1,
      'tokenfile' => '/run/secrets/ltqmetrics/token',
      'listeneronly' => 1,
      'allowedips' => '10.42.0.0/16',
      'suiteversion' => '2027.1',
  ];
  ```

- **Rotation ohne Ausfall:** Die Datei darf zwei Tokens in getrennten Zeilen enthalten, das aktuelle und das nächste. Beide werden zeitkonstant geprüft. Ablauf: neues Token als zweite Zeile in OpenBao ergänzen, Prometheus auf das neue Token umstellen, altes Token entfernen. Mehr als zwei Zeilen oder eine ungültige Zeile schalten den Endpunkt ab (404, die Diagnose nennt den Grund).
- **Ein Token je Instanz:** Die Plattform erzeugt das Token je Instanz in OpenBao (Pfad je Instanz-Namespace) und legt es zusätzlich als Secret im Instanz-Namespace ab, aus dem Prometheus es liest (Beispiel unten). Ein gemeinsames Token für alle Instanzen würde bei einer kompromittierten Instanz die Metriken aller Instanzen offenlegen.
- **Verschlüsselte Einstellung (Self-Hosting):** Ohne Token-Datei gilt die Einstellung „Token“ (`admin_setting_encryptedpassword`, verschlüsselt mit dem Schlüssel der Website).
- Ist eine Token-Datei konfiguriert, aber nicht lesbar, bleibt der Endpunkt aus (404); die Einstellung wird nicht ersatzweise genutzt.
- Tokens brauchen mindestens 16 Zeichen ohne Leerraum. Der Vergleich ist zeitkonstant (`hash_equals` über SHA-256 beider Werte, damit auch die Länge nicht durchscheint). Tokens in der URL werden ignoriert.

### Netz

- `allowedips`: Adressen oder Netze im Format des Kerns (`admin_setting_configiplist`, auch IPv6), eines je Zeile. Leer heißt: nur das Token wird geprüft. Die Adresse ermittelt `getremoteaddr()`; hinter einem Ingress muss `$CFG->reverseproxy` bzw. `getremoteaddrconf` passen. Der interne Listener entfernt `X-Forwarded-For` und `Client-IP`, damit dort immer die Adresse der Verbindung zählt.
- In der Plattform ist der Endpunkt nur intern erreichbar (Risiko M10, 05 Abschnitt 9). Drei Schichten, jede für sich wirksam:
  1. **Eigener Metrik-Port:** Der Web-Pod hat einen internen Listener auf Port 9180, der nur den Endpunkt bedient (siehe unten). Die NetworkPolicy öffnet nur diesen Port und nur für den Monitoring-Namespace.
  2. **Sperre im öffentlichen Server-Block:** nginx beantwortet den Pfad und seine Varianten (doppelte Schrägstriche, angehängter Pfad, andere Groß- und Kleinschreibung) mit 404, unabhängig von Regeln des Ingress.
  3. **`listeneronly` im Plugin:** Mit der erzwungenen Einstellung `listeneronly = 1` antwortet der Endpunkt nur auf Anfragen, für die der Webserver die Server-Variable `LTQMETRICS_LISTENER=1` setzt; alles andere erhält 404. Clients können diese Variable nicht setzen, Anfrage-Header erreichen PHP nur mit dem Präfix `HTTP_`.

#### Interner Listener

nginx im Web-Pod, zusätzlicher Server-Block (Pfade anpassen; der Host ist der aus `wwwroot`):

```nginx
server {
    listen 9180;
    server_name _;
    location = /admin/tool/ltqmetrics/metrics.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME /var/www/moodle/public/admin/tool/ltqmetrics/metrics.php;
        fastcgi_param SCRIPT_NAME /admin/tool/ltqmetrics/metrics.php;
        fastcgi_param PATH_INFO "";
        # Host und Schema wie wwwroot, damit der Kern nicht auf wwwroot umleitet.
        fastcgi_param HTTP_HOST lms.example.org;
        fastcgi_param SERVER_NAME lms.example.org;
        fastcgi_param HTTPS on;
        # Für allowedips zählt nur die Adresse der Verbindung.
        fastcgi_param HTTP_X_FORWARDED_FOR "";
        fastcgi_param HTTP_CLIENT_IP "";
        fastcgi_param LTQMETRICS_LISTENER 1;
        fastcgi_pass 127.0.0.1:9000;
    }
    location / {
        return 404;
    }
}
```

Hat `wwwroot` einen Port, kommt `fastcgi_param SERVER_PORT <port>;` dazu. Im öffentlichen Server-Block steht vor der allgemeinen PHP-Regel (Regex-Regeln gelten in ihrer Reihenfolge):

```nginx
location ~* ^/admin/+tool/+ltqmetrics/+metrics\.php { return 404; }
```

NetworkPolicy nur für den Metrik-Port:

```yaml
apiVersion: networking.k8s.io/v1
kind: NetworkPolicy
metadata:
  name: allow-monitoring-scrape
  namespace: instance-abc
spec:
  podSelector:
    matchLabels: { app.kubernetes.io/component: web }
  policyTypes: [Ingress]
  ingress:
    - from:
        - namespaceSelector:
            matchLabels: { kubernetes.io/metadata.name: monitoring }
      ports:
        - { protocol: TCP, port: 9180 }
```

Der Service des Web-Pods führt Port 9180 unter dem Namen `metrics`. Den öffentlichen Webport (8080) erreicht weiter nur der Ingress-Controller; diese Regel gehört zur NetworkPolicy der Instanz und ist hier nicht wiederholt.

Die lokale Nachstellung des Listeners (eingebauter PHP-Server mit Router, der dieselben Server-Variablen setzt) und die Prüfung mit `curl` liegen unter `docs/qa/berichte/anhang/tool_ltqmetrics-0.1.0/`. Die Sperre im öffentlichen Server-Block und die NetworkPolicy prüft der Plattform-Test (OP-7.M01).

#### Apache und der Header `Authorization`

- nginx mit PHP-FPM reicht den Header als `HTTP_AUTHORIZATION` durch.
- Apache mit mod_php und Apache mit PHP-FPM ohne Weitergabe geben den Header nur an `getallheaders()`. Das Plugin liest diese Quelle als dritte nach `HTTP_AUTHORIZATION` und `REDIRECT_HTTP_AUTHORIZATION`. Für PHP-FPM ist trotzdem eine dieser Zeilen empfehlenswert: `CGIPassAuth On` (ab Apache 2.4.13) oder `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1`.
- Ein interner Listener unter Apache ist ein eigener `VirtualHost` auf dem Metrik-Port mit `ServerName` gleich dem Host aus `wwwroot`, `UseCanonicalName On` und `SetEnv LTQMETRICS_LISTENER 1`.

## Metriken

Präfix `ltq_`, alle vom Typ gauge außer `ltq_metrics_auth_failures_total` (counter). Labels enthalten nie Namen, E-Mail-Adressen, Nutzer- oder Kurs-IDs, Kurs- oder Testnamen oder IP-Adressen (US-E23-001 AK4, P0).

| Metrik | Labels | Bedeutung | Quelle im Kern (5.1 bis 5.3 geprüft) | Zwischenspeicher |
|---|---|---|---|---|
| `ltq_build_info` | `moodle_version`, `moodle_release`, `moodle_branch`, `php_version`, `db_type`, `db_version`, `theme`, `suite_version` | Versionen, immer 1 (US-E23-006) | `$CFG->version`, `release`, `branch`, `dbtype`, `theme`; `$DB->get_server_info()`; `suite_version` aus der erzwungenen Einstellung `suiteversion`, sonst `unknown` | 300 s |
| `ltq_plugin_info` | `component`, `version`, `release`, `source` (`suite`, `addon`) | installierte Version jedes Plugins der Suite (Name beginnt mit `ltq`) und jedes weiteren Plugins, das kein Standard-Plugin des Kerns ist (gebündelte Drittplugins, bei Self-Hosting ergänzte Plugins), immer 1; Plugins der Suite zuerst | `core_plugin_manager::get_plugins()`, `versiondb`, `release`, `is_standard()` | 300 s |
| `ltq_plugin_info_truncated` | keine | Zahl der Plugins, die wegen der Grenze von 200 Reihen fehlen | wie oben | 300 s |
| `ltq_cron_last_start_timestamp_seconds` | keine | Start des letzten Cron-Laufs, 0 wenn nie | Einstellung `tool_task/lastcronstart` (`\core\cron::run_main_process()`) | 30 s |
| `ltq_cron_last_success_timestamp_seconds` | keine | letzter erfolgreicher Abschluss einer geplanten Aufgabe, 0 wenn nie | `MAX(task_scheduled.lastruntime)`; der Kern setzt `lastruntime` nur in `scheduled_task_complete()`, Fehlschläge setzen `faildelay`; Index `lastruntime_nextruntime` | 30 s |
| `ltq_cron_last_success_age_seconds` | keine | Sekunden seit diesem Abschluss, -1 wenn nie | wie oben | 30 s |
| `ltq_scheduled_task_failures` | keine | eingeschaltete geplante Aufgaben mit Fehler im letzten Lauf | `task_scheduled.faildelay > 0 AND disabled = 0` | 30 s |
| `ltq_task_failures` | `component` | dasselbe je Komponente | wie oben, `GROUP BY component` | 30 s |
| `ltq_adhoc_queue_length` | keine | fällige, nicht laufende Adhoc-Aufgaben mit verbleibenden Versuchen (KEDA) | `task_adhoc.nextruntime <= jetzt`, `timestarted` leer, `attemptsavailable` leer oder > 0 (Spalte per Feature Detection); Index `nextruntime_idx` | 15 s |
| `ltq_adhoc_queue_length_by_component` | `component` | dasselbe je Komponente | wie oben | 15 s |
| `ltq_adhoc_oldest_age_seconds` | keine | Sekunden, seit die älteste wartende Aufgabe fällig wurde, 0 bei leerer Warteschlange (KEDA) | `MIN(task_adhoc.nextruntime)` der wartenden | 15 s |
| `ltq_adhoc_failed` | keine | fehlgeschlagene Adhoc-Aufgaben (warten auf Wiederholung oder ohne Versuche) | `task_adhoc.faildelay > 0`, nicht laufend | 15 s |
| `ltq_adhoc_running` | keine | laufende Adhoc-Aufgaben | `task_adhoc.timestarted > 0`; Index `timestarted_idx` | 15 s |
| `ltq_adhoc_scheduled` | keine | für später geplante Adhoc-Aufgaben | `task_adhoc.nextruntime > jetzt` | 15 s |
| `ltq_users_accounts` | `state` (`active`, `suspended`) | Konten ohne Gast und ohne gelöschte | `user.deleted = 0`, `id <> $CFG->siteguest`, `GROUP BY suspended` | 300 s |
| `ltq_users_active` | `window` (`1d`, `7d`, `30d`) | nicht gesperrte Konten mit Zugriff im Zeitfenster, einmal je Stunde erhoben; Werte unter 5 als 0 | `user.lastaccess >= Stundenbeginn - Fenster`, eine Abfrage für alle Fenster (Index `lastaccess` oder, bei geringer Selektivität, Sequenzscan) | bis zum Ende der Stunde |
| `ltq_courses` | `visible` (`1`, `0`) | Kurse ohne Startseite; die Summe ist die Gesamtzahl | `course.visible`, `id <> SITEID` | 300 s |
| `ltq_maintenance_mode` | `mode` (`web`, `cli`) | Wartungsmodus an (1) oder aus (0) | `$CFG->maintenance_enabled`, Datei `climaintenance.html` | keiner |
| `ltq_upgrade_pending` | keine | Code neuer als Datenbank (1) | `moodle_needs_upgrading()` | keiner |
| `ltq_core_ai_provider_instances` | `state` (`enabled`, `disabled`) | Provider-Instanzen des AI Subsystems im Kern; auf einer Instanz ohne KI-Paket muss die Summe 0 sein (US-E19-014 AK5, ab 0.2.0) | `ai_providers.enabled`, `GROUP BY enabled`; Name und Konfiguration der Instanz werden nicht gelesen | 60 s |
| `ltq_core_ai_placement_enabled` | `component` | Placement des Kerns an (1) oder aus (0), je installiertem Plugin des Typs `aiplacement`; in `config.php` erzwungene Werte zählen | `\core\plugininfo\aiplacement::is_plugin_enabled()` | 60 s |
| `ltq_core_ai_placements_enabled` | keine | Zahl der eingeschalteten Placements | wie oben | 60 s |
| `ltq_feature_enabled` | `feature` | Instanzwert jedes Flags der Steuerkonsole, nur mit `local_ltqconsole` | `\local_ltqconsole\api\features::get_declarations()`, `enabled()` | 60 s |
| `ltq_metrics_collector_up` | `collector` | letzter Lauf eines Sammlers erfolgreich (1) oder nicht (0) | | |
| `ltq_metrics_collector_duration_seconds` | `collector` | Dauer des letzten Laufs | | |
| `ltq_metrics_collected_timestamp_seconds` | `collector` | Zeitpunkt der Erhebung (Alter der Werte) | | |
| `ltq_metrics_rejected_samples` | `collector` | abgewiesene Werte eines Beiträgers | | |
| `ltq_metrics_auth_failures_total` | `reason` (`address`, `token`) | Counter der abgewiesenen Abrufe (403 und 401) seit dem letzten Leeren des Caches, ohne Token und Adresse | Anwendungs-Cache | |

Sammler: `build`, `plugins`, `cron`, `adhoc`, `users`, `courses`, `site`, `coreai`, `features` (nur mit Konsole) und `hook:<komponente>` je beitragendem Plugin.

**Kardinalität** (Obergrenzen, im Code erzwungen): `ltq_build_info` 1; `ltq_plugin_info` höchstens 200 (der Rest steht in `ltq_plugin_info_truncated`); `component`-Labels höchstens 50 je Metrik, der Rest wird als `other` zusammengefasst, ungültige Namen ebenfalls (beim Sammler `coreai` entfällt der Rest); `ltq_feature_enabled` höchstens 200; `state`, `window`, `visible`, `mode`, `source`, `reason` feste Werte; Status-Metriken je Sammler eine Reihe; Beiträger höchstens 200 Reihen und 5 Labels je Wert. Eine Instanz liefert typischerweise unter 150 Reihen.

**Nutzerzahlen:** Gezählt wird die ganze Instanz.

- `ltq_users_accounts` ist exakt. Die Zahl ist Grundlage der Paket-Limits (07 Abschnitt 8.3, Zählweise `accounts_not_suspended` entspricht `ltq_users_accounts{state="active"}`) und ändert sich nur durch Anlegen, Sperren und Löschen von Konten.
- `ltq_users_active` beschreibt Nutzungsverhalten. Ein gleitendes Fenster, das alle 30 Sekunden abgefragt und langfristig gespeichert wird, zeigte auf kleinen Instanzen, wann eine bestimmte Person sich nach mehr als einem Tag wieder anmeldet oder wann ihr letzter Zugriff 24 Stunden zurückliegt (Art. 4 Nr. 1 und Art. 25 DSGVO). Deshalb beginnen die Fenster an einer vollen Stunde (Beginn der aktuellen Stunde minus Fenster), die Werte werden einmal je Stunde erhoben und bis zum Beginn der nächsten Stunde unverändert ausgegeben, und Werte unter 5 erscheinen als 0. Ein Zugriff zeigt sich damit frühestens in der nächsten Stunde und nur als Teil einer Gruppe von mindestens fünf Konten. „Alle Werte neu erheben“ in der Diagnose nimmt die Werte der laufenden Stunde neu auf.
- Eine Mindestgruppengröße für Kennzahlen je App verlangt US-E30-015 AK2 (R3); beitragende Plugins wenden sie selbst an.

**Speicherbedarf:** nicht enthalten. moodledata liegt außerhalb der Datenbank, ein Durchlauf des Dateisystems ist nicht billig; die Plattform misst den Speicher selbst (07 Abschnitt 8.3).

### Aktualität und Last

Jeder Sammler läuft in einer eigenen Fehlergrenze. Wirft er eine Ausnahme oder gibt er etwas aus (`echo`, Hinweise, `debugging()` auf der Kommandozeile), fehlen nur seine Metriken, `ltq_metrics_collector_up` ist 0, und der Grund steht in der Diagnose und in der CLI; die Ausgabe selbst wird verworfen. Ein fehlgeschlagener Lauf wird nur 15 Sekunden zwischengespeichert, damit ein kurzer Fehler die Werte nicht für die ganze Zwischenspeicherdauer entfernt. Braucht ein Sammler länger als 2 Sekunden, steht ein Hinweis im Status. Die Werte liegen im Anwendungs-Cache (MUC `tool_ltqmetrics/snapshot`) für die oben genannte Zeit. Die geplante Aufgabe `\tool_ltqmetrics\task\refresh_metrics` läuft jede Minute und erneuert alle Werte, die vor ihrem nächsten Lauf ablaufen; ein Abruf liest dann nur den Cache. Abweichung von 07 Abschnitt 8.4 („der Abruf fragt die Datenbank nicht ab“): Ist ein Wert abgelaufen, weil der Cron steht, erhebt der Abruf ihn selbst neu. Sonst würde der Endpunkt gerade den Stillstand des Crons mit alten Werten verdecken, und die KEDA-Skalierung der Adhoc-Worker hinge am Cron. Die Abfragen sind begrenzt, `logstore` wird nicht gelesen. Der Sammler `users` wächst linear mit der Zahl der Konten: Beim Fenster von 30 Tagen wählt PostgreSQL bei geringer Selektivität einen parallelen Sequenzscan statt des Index `lastaccess`. Gemessen etwa 0,2 Sekunden je Million Konten bei leerem Cache; bei 5 Millionen Konten ist ein Abruf mit leerem Cache von über einer Sekunde zu erwarten. Im Normalbetrieb schützen davor die geplante Aufgabe und die Zwischenspeicherung (Konten 300 Sekunden, aktive Konten eine Stunde).

Messung auf der Entwicklungs-Site (PostgreSQL 17, PHP 8.3, eingebauter PHP-Server) mit bis zu 1 Million Konten: QA-Bericht `docs/qa/berichte/tool_ltqmetrics-0.1.0-qa-bericht.md`, Abschnitt 2.2. Messskript und Testdaten mit Aufräumschritt: `docs/qa/berichte/anhang/tool_ltqmetrics-0.1.0/perf.sh`.

## Beispiele für den Betrieb

Prometheus-Abruf mit einem Token je Instanz: Der Operator legt je Instanz-Namespace das Secret mit dem Token und einen ServiceMonitor (Prometheus Operator) an, der den Metrik-Port des internen Listeners abfragt:

```yaml
apiVersion: monitoring.coreos.com/v1
kind: ServiceMonitor
metadata:
  name: ltqmetrics
  namespace: instance-abc
spec:
  selector:
    matchLabels: { app.kubernetes.io/component: web }
  endpoints:
    - port: metrics
      path: /admin/tool/ltqmetrics/metrics.php
      scheme: http
      interval: 30s
      scrapeTimeout: 10s
      authorization:
        type: Bearer
        credentials:
          name: ltqmetrics-token
          key: token
      relabelings:
        - sourceLabels: [__meta_kubernetes_namespace]
          targetLabel: instance_namespace
```

Ohne Prometheus Operator: ein Abruf-Job je Instanz mit `credentials_file` aus dem Secret der Instanz, `kubernetes_sd_configs` mit `role: endpoints` und `namespaces: { names: [instance-abc] }` und einer `keep`-Regel auf den Port-Namen `metrics`. Ein Job für alle Instanzen mit gemeinsamem Token ist nicht vorgesehen.

Alarm nach US-E23-001 AK2 (Cron länger als 15 Minuten ohne Erfolg). Die Regel greift auch, wenn der Sammler `cron` ausfällt oder seine Reihe fehlt; scheitert der Abruf selbst, meldet `LtqMetricsDown`:

```yaml
groups:
  - name: ltq-instance
    rules:
      - alert: LtqCronStalled
        expr: |
          ltq_cron_last_success_age_seconds > 900
          or ltq_cron_last_success_age_seconds == -1
          or ltq_metrics_collector_up{collector="cron"} == 0
          or (up{job="ltqmetrics"} == 1 unless on (namespace) ltq_cron_last_success_age_seconds)
        for: 5m
      - alert: LtqMetricsDown
        expr: up{job="ltqmetrics"} == 0
        for: 10m
      - alert: LtqMetricsCollectorDown
        expr: ltq_metrics_collector_up == 0
        for: 10m
      - alert: LtqAdhocQueueOld
        expr: ltq_adhoc_oldest_age_seconds > 600
        for: 5m
      - alert: LtqMetricsAuthFailures
        expr: increase(ltq_metrics_auth_failures_total[15m]) > 20
```

Der Job heißt beim ServiceMonitor oben `ltqmetrics` (Name des Service-Monitors; bei anderem Namen anpassen). Mit `for: 5m` und einer Schwelle von 900 Sekunden löst der Alarm spätestens nach 20 Minuten ohne Erfolg aus; für genau 15 Minuten die Schwelle auf 600 setzen.

Betriebsprüfung der Kern-KI nach US-E19-014 AK5 und ADR-0006 (ab 0.2.0). Placements lassen sich in `config.php` sperren, Provider-Instanzen liegen in der Datenbank und nicht. Die Plattform meldet deshalb jede Provider-Instanz und jedes eingeschaltete Placement auf Instanzen ohne KI-Paket. Welche Instanz das KI-Paket gebucht hat, weiß die Plattform, nicht das Plugin: im Beispiel trägt die Reihe dafür das Label `ai_package="1"`, das die Plattform beim Abruf ergänzt (Relabeling wie oben `instance_namespace`). Die Regel nennt bewusst keine Namen von Instanzen oder Anbietern; die Metrik enthält sie nicht.

```yaml
      - alert: LtqCoreAiWithoutPackage
        expr: |
          (sum by (instance_namespace) (ltq_core_ai_provider_instances{ai_package!="1"}) > 0)
          or (sum by (instance_namespace) (ltq_core_ai_placements_enabled{ai_package!="1"}) > 0)
        for: 15m
```

Die Regel setzt voraus, dass alle Instanzen ab 0.2.0 laufen: Eine ältere Instanz liefert die Reihen nicht und bleibt stumm. Mit einer Zwischenspeicherdauer von 60 Sekunden und `for: 15m` liegt die Meldung weit unter den geforderten 24 Stunden. Fällt der Sammler `coreai` aus, meldet das `LtqMetricsCollectorDown`.

KEDA-Skalierung der Adhoc-Worker nach Länge und Alter der Warteschlange (04 Abschnitt 8.1, Ziel 2 Minuten):

```yaml
apiVersion: keda.sh/v1alpha1
kind: ScaledObject
metadata:
  name: adhoc-worker
  namespace: instance-abc
spec:
  scaleTargetRef:
    name: adhoc-worker
  minReplicaCount: 1
  maxReplicaCount: 6
  pollingInterval: 30
  cooldownPeriod: 300
  triggers:
    - type: prometheus
      metadata:
        serverAddress: http://prometheus.monitoring.svc:9090
        query: sum(ltq_adhoc_queue_length{instance_namespace="instance-abc"})
        threshold: "20"
    - type: prometheus
      metadata:
        serverAddress: http://prometheus.monitoring.svc:9090
        query: max(ltq_adhoc_oldest_age_seconds{instance_namespace="instance-abc"})
        threshold: "120"
```

## Hook für eigene Metriken

Plugins der Suite tragen Metriken über `\tool_ltqmetrics\hook\metrics_collection` bei, zum Beispiel in `db/hooks.php`:

```php
$callbacks = [
    [
        'hook' => \tool_ltqmetrics\hook\metrics_collection::class,
        'callback' => [\local_example\metrics::class, 'collect'],
    ],
];
```

```php
public static function collect(\tool_ltqmetrics\hook\metrics_collection $hook): void {
    $hook->gauge('ltq_limit_usage_ratio', 'Usage of a package limit.', 0.42, ['limit' => 'users']);
    $hook->counter('ltq_example_exports_total', 'Exports since installation.', 17);
}
```

Regeln (jeder Wert wird geprüft, ungültige werden mit Debug-Meldung abgewiesen und in `ltq_metrics_rejected_samples` gezählt):

- Namen beginnen mit `ltq_`, nur Kleinbuchstaben, Ziffern und Unterstriche, höchstens 100 Zeichen; die Namen dieses Plugins und alles mit `ltq_metrics_` sind reserviert. `ltq_limit_usage_ratio` und `ltq_exam_reserved_participants` sind für `local_ltqplatform` vorgesehen (07 Abschnitt 8.4) und frei.
- Counter enden auf `_total`, Gauges nicht; Counter sind nicht negativ; Werte sind endliche Zahlen.
- Hilfetext: eine Zeile, 1 bis 200 Zeichen, je Metrik gleich.
- `ltq_limit_usage_ratio` und `ltq_exam_reserved_participants` nimmt der Hook nur von `local_ltqplatform` an.
- Höchstens 5 Labels. Verboten sind Label-Namen, die auf Personen oder einzelne Datensätze zeigen, auch als Teil längerer Namen: alles mit `user`, `person`, `learner`, `student`, `teacher`, `participant`, `mail`, `name`, `course`, `phone`, `session`, `token`, `address`, `account`, `login`, `cohort`, `group` und weiteren, dazu `ip`, `id`, `uid` und `idnumber` als eigenes Wort (`client_ip`, `record_id`); siehe `DENIED_LABELS` und `DENIED_LABEL_PATTERN`. Erlaubt sind fachliche Namen wie `limit`, `window`, `window_start`, `state`, `component`, `feature`. Label-Werte: höchstens 100 Zeichen, kein Leerraum (Personennamen und Kurstitel enthalten welchen), kein `@`, keine IP-Adresse, keine rein numerische Kennung ab drei Ziffern. Kurskurznamen ohne Leerraum erkennt die Prüfung nicht; dafür ist der Beiträger verantwortlich, und das Review jedes Beiträgers prüft es.
- Abgewiesene Werte werden nicht ausgegeben (keine Debug-Meldung, sie würde die Antwort verfälschen); die ersten fünf Gründe stehen als Hinweis in der Diagnose und in der CLI.
- Höchstens 200 Reihen je Beiträger. Wirft ein Beiträger eine Ausnahme oder gibt er etwas aus, fehlen nur seine Metriken (`ltq_metrics_collector_up{collector="hook:<komponente>"} 0`). Beiträge werden 60 Sekunden zwischengespeichert.

## Verwaltung

Website-Administration, Server, Metrik-Endpunkt:

- **Einstellungen des Metrik-Endpunkts:** Endpunkt einschalten (Standard aus), Pfad der Token-Datei (nur Anzeige), Token als verschlüsselte Einstellung, nur über den internen Listener (Standard aus), erlaubte Netze.
- **Metrik-Diagnose** (nur `moodle/site:config`): Konfiguration und Zustand des Tokens (ohne Token-Wert), Sammler mit Zustand, Alter, Zwischenspeicherdauer, Dauer, abgewiesenen Werten und Fehlermeldung, Liste der Metrikfamilien und Vorschau der Ausgabe ohne Token, Knopf „Alle Werte neu erheben“. Die Seite kommt ohne JavaScript aus; Tabellen mit Beschriftung und Kopfzellen. Tabellen und Vorschau sind benannte, per Tastatur erreichbare Scrollbereiche, lange Werte brechen um; die Seite passt auf 320 CSS-Pixel Breite (WCAG 1.4.10).

## Kommandozeile

Aufruf aus dem Wurzelverzeichnis von Moodle. Das Plugin liegt ab 5.1 unter `public/`, die Skripte des Kerns weiter unter `admin/cli`:

```
php public/admin/tool/ltqmetrics/cli/metrics.php [--refresh] [--check] [--json]
```

- Ohne Optionen: Metriken im Textformat auf stdout (für den Pod und für Tests).
- `--refresh` erhebt alle Werte neu, `--check` prüft die Ausgabe streng (siehe Tests), `--json` schreibt ein Objekt nach `ltq-cli-result` 1.0.0 mit `metrics` und `collectors`.
- Exit-Codes (ADR-0013): 0 Erfolg, 1 ein Sammler ist fehlgeschlagen oder `--check` fand einen Fehler (Metriken werden trotzdem ausgegeben, Meldungen auf stderr), 3 unerwarteter Fehler, 4 ungültiger Aufruf. Hinweise (abgewiesene Werte, langsame Sammler) gehen auf stderr und im JSON in `collectors[].warnings`, ohne den Exit-Code zu ändern. stdout enthält nur die Metriken bzw. das JSON-Objekt.

## Datenschutz

Privacy Provider `null_provider`: Das Plugin hat keine Tabellen, Dateien oder Nutzereinstellungen. Ausgegeben und zwischengespeichert werden nur Zählwerte und Zeitstempel der ganzen Instanz (P0, 05 Abschnitt 9). Aktive Konten werden stündlich und erst ab fünf Konten ausgegeben (siehe „Nutzerzahlen“), damit sich aus dem Verlauf keine Zugriffszeiten einzelner Personen ablesen lassen. Die Zähler abgewiesener Abrufe enthalten nur den Grund, weder Token noch Adresse. Ein Test legt eine Person und einen Kurs mit auffälligen Namen, E-Mail-Adresse, Kennungen und IP-Adresse an und prüft, dass nichts davon in Endpunkt, CLI-JSON und Diagnose erscheint. Beiträge über den Hook werden gegen personenbezogene Labels geprüft.

## Tests

- PHPUnit (`vendor/bin/phpunit --testsuite tool_ltqmetrics_testsuite`): Format (Escaping, HELP und TYPE, Namen, strenger Formatprüfer), jeder Sammler mit Testdaten relativ zum Ausgangszustand, Cache und Zeit bis zum Ablauf (auch kurze Zwischenspeicherung von Fehlschlägen), Fehlergrenzen (Ausnahme, Ausgabe), Token (fehlend, falsch, richtig, zwei Tokens, Datei nicht lesbar, ohne Leserecht, zu kurz, verschlüsselt), Header aus `getallheaders()`, Erlaubnisliste, Reihenfolge der Statuscodes, interner Listener, Zähler abgewiesener Abrufe, Hook-Beiträger (gültig, ungültig, Label-Namen, Ausnahme, Ausgabe, Mengengrenze, Namen der Plattform), aktive Konten je Stunde und Mindestgruppe, Plugin-Inventar mit Zusatz-Plugins und Grenze, keine Personendaten, CLI, Privacy, geplante Aufgabe.
- Behat ohne JavaScript: Einstellungen (mit Fehlermeldung bei ungültigem Netz), Diagnose, Abruf des Endpunkts per HTTP mit und ohne Token, Zugriff verweigert für Lehrkraft und Manager. Mit JavaScript: axe auf Einstellungen und Diagnose, die Diagnose zusätzlich bei 320 Pixel Breite ohne waagerechtes Scrollen (`@accessibility`).
- Der Formatprüfer `format::validate()` ist strenger als der Parser von Prometheus (doppelte Reihen, geteilte Familien, Kommentare, Escape-Folgen, Counter-Suffix). Lokal zusätzlich `promtool check metrics` und der Parser von `prometheus_client`.

## Bekannte Grenzen in 0.2.0

- Der Kern leitet Anfragen, deren Host nicht zu `wwwroot` passt, vor dem Plugin mit 303 und HTML um. Ein direkter Abruf über die Service-Adresse funktioniert deshalb nicht; der Abruf läuft über den internen Listener.
- Während des Kommandozeilen-Wartungsmodus antwortet der Kern vor dem Plugin mit 503 und HTML.
- Sperre im öffentlichen Server-Block, internen Listener und NetworkPolicy liefert die Plattform; das Plugin setzt mit `listeneronly` die dritte Schicht durch. Geprüft werden sie im Plattform-Test (OP-7.M01).
- `ltq_limit_usage_ratio` und `ltq_exam_reserved_participants` liefert erst `local_ltqplatform` über den Hook.
- Standard-Plugins des Kerns stehen nicht einzeln in `ltq_plugin_info`; ihre Version ist die des Kerns in `ltq_build_info`. Den Abgleich mit SBOM und CVE-Daten leistet die Versionsmatrix der SaaS-Schicht.
- Kein eigener Speicherbedarf (siehe oben), keine Kennzahlen je App (US-E30-015, R3).
- Der Abruf erhebt abgelaufene Werte selbst (siehe Aktualität); auf sehr großen Instanzen kann ein Abruf nach Stillstand des Crons bis zur Dauer des Sammlers `users` brauchen.
- Die Zähler abgewiesener Abrufe liegen im Anwendungs-Cache: Sie beginnen nach dem Leeren des Caches wieder bei 0 (für Prometheus ein Counter-Reset), und bei gleichzeitigen Abrufen kann ein Zählschritt verloren gehen. Eine Sperre nach Fehlversuchen gibt es nicht; Schutz vor Rateversuchen leisten Token-Länge, Erlaubnisliste, NetworkPolicy und der Alarm auf `ltq_metrics_auth_failures_total`.
- Die Prüfung der Label-Werte von Beiträgern erkennt Kurskurznamen und ähnliche Kennungen ohne Leerraum nicht.
