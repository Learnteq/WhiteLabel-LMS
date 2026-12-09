# Testinstanz der Learnteq-Suite

Das Skript [`install.sh`](install.sh) richtet auf einem frischen Linux-Server eine Testinstanz ein: unverändertes Moodle 5.3 (Clean Core) mit nginx, PHP-FPM, PostgreSQL 17, Cron als systemd-Timer und TLS über Let's Encrypt. Danach installiert es die Plugins der Suite aus diesem Repository (Verzeichnis `moodle/`). Ein erneuter Aufruf aktualisiert Suite und Moodle-Kern und führt das Upgrade aus.

Die Instanz ist nur für Testdaten ohne Personenbezug gedacht (siehe [Grenzen](#grenzen)).

## Voraussetzungen

| Was | Anforderung |
|---|---|
| Server | Hetzner Cloud oder vergleichbar, mindestens 4 GB RAM (das Skript legt zusätzlich 2 GB Swap an), 40 GB Platte |
| Betriebssystem | Ubuntu 24.04 LTS (empfohlen), Debian 12 oder Debian 13, frisch installiert |
| Zugang | SSH als `root` mit Schlüssel. Bei Hetzner den öffentlichen Schlüssel beim Anlegen des Servers hinterlegen. |
| Netz | Ports 22, 80 und 443 aus dem Internet erreichbar. Der Server braucht ausgehend Zugriff auf apt-Spiegel, apt.postgresql.org, download.moodle.org, getcomposer.org, packagist.org, github.com, acme-v02.api.letsencrypt.org und sslip.io (DNS). |
| Windows | Windows 10 oder 11 mit dem eingebauten OpenSSH-Client (`ssh` und `scp` in PowerShell) |
| GitHub | Adminrecht am Repository Learnteq/WhiteLabel-LMS, um einen Deploy Key einzutragen |

## Ablauf

Beide Befehle in Windows PowerShell im Wurzelverzeichnis des Repositorys ausführen. `<IP>` durch die IPv4-Adresse des Servers ersetzen.

```powershell
scp .\deploy\testinstanz\install.sh root@<IP>:/root/
ssh -t root@<IP> "bash /root/install.sh"
```

OpenSSH nutzt den Schlüssel unter `C:\Users\<Name>\.ssh\` (zum Beispiel `id_ed25519`) automatisch. Liegt er unter einem anderen Namen, mit `-i C:\Users\<Name>\.ssh\<datei>` angeben. Beim ersten Verbinden fragt `ssh` nach dem Fingerprint des Servers; mit `yes` bestätigen. Wurde der Server neu aufgebaut und meldet `ssh` einen geänderten Hostschlüssel, den alten Eintrag mit `ssh-keygen -R <IP>` entfernen.

`-t` ist nötig, weil das Skript beim ersten Lauf auf den Deploy Key wartet (nächster Abschnitt). Der erste Lauf dauert etwa 10 bis 20 Minuten.

Optionale Variablen werden vor `bash` gesetzt, zum Beispiel `ssh -t root@<IP> "LTQ_REF=v0.3.1 bash /root/install.sh"`:

| Variable | Standard | Bedeutung |
|---|---|---|
| `LTQ_DOMAIN` | `<ip-mit-bindestrichen>.sslip.io` | Hostname, dessen DNS-Eintrag auf den Server zeigt |
| `LTQ_REF` | `main` | Branch oder Tag der Suite |
| `LTQ_REPO` | `git@github.com:Learnteq/WhiteLabel-LMS.git` | Git-URL des Repositorys |
| `LTQ_TLS` | `1` | `0` nur für Versuche ohne Zertifikat (dann nur HTTP) |
| `LTQ_PROXY_LISTEN` | leer | Adresse:Port, auf der nginx hinter einem vorhandenen Reverse Proxy lauscht, zum Beispiel `172.31.250.128:8088` |
| `LTQ_PROXY_FROM` | leer | Netz des Reverse Proxys (Pflicht mit `LTQ_PROXY_LISTEN`), zum Beispiel `172.31.250.0/24` |

### Betrieb hinter einem vorhandenen Reverse Proxy

Belegt schon ein anderer Dienst die Ports 80 und 443 (auf dev-4gb-hel1-2 der Caddy-Edge von Projektrack), setzt man `LTQ_PROXY_LISTEN` und `LTQ_PROXY_FROM`. Dann gilt:

- nginx lauscht nur auf der angegebenen Adresse, certbot wird nicht verwendet. TLS und Zertifikat übernimmt der Proxy.
- ufw erlaubt den Port nur aus `LTQ_PROXY_FROM`.
- Moodle erhält `$CFG->sslproxy = true`, liest die Besucher-IP aus `X-Forwarded-For` (`getremoteaddrconf`) und vertraut dabei nur dem Proxy-Netz (`reverseproxyignore`).
- nginx sendet HSTS, weil Besucher die Seite nur über HTTPS erreichen.

Beispiel für Caddy, eine Datei im eingebundenen Verzeichnis `sites/`:

```
http://lms-test.learnteq.de {
	header -Server
	redir https://{host}{uri} 308
}

lms-test.learnteq.de {
	header -Server
	request_body {
		max_size 256MB
	}
	reverse_proxy 172.31.250.128:8088 {
		header_up -X-Forwarded-Port
		header_up -X-Forwarded-Prefix
	}
}
```

Vor dem Neustart die Konfiguration prüfen (`caddy validate`). Ist die Admin-Schnittstelle abgeschaltet (`admin off`), braucht es einen Neustart des Containers; die anderen Seiten hinter dem Proxy sind dabei einige Sekunden nicht erreichbar.

Der DNS-Eintrag muss bei dem Anbieter angelegt werden, dessen Nameserver für die Domain eingetragen sind (`dig +short NS <domain>`). Ein Eintrag in einer anderen Verwaltungsoberfläche wird nicht wirksam.

## Deploy Key eintragen (nur lesen)

Beim ersten Lauf erzeugt das Skript auf dem Server den Schlüssel `/root/.ssh/ltq_deploy`, gibt den öffentlichen Teil aus und wartet.

1. Auf GitHub: Learnteq/WhiteLabel-LMS, Settings, Deploy keys, Add deploy key.
2. Titel zum Beispiel `testinstanz dev-4gb-hel1-2`, den ausgegebenen Schlüssel (eine Zeile, beginnt mit `ssh-ed25519`) einfügen.
3. **Allow write access nicht anhaken.** Das Skript prüft das und bricht ab, wenn der Schlüssel Schreibrecht hat.
4. Add key, dann im Terminal Enter drücken.

Den Hostschlüssel von github.com bringt das Skript fest mit (veröffentlichter ed25519-Schlüssel), es übernimmt keinen Schlüssel ungeprüft aus dem Netz.

## Ergebnis

Am Ende zeigt das Skript Adresse, Admin-Benutzer und Versionsstände, zum Beispiel:

```text
Adresse:       https://5-222-107-114.sslip.io
Anmeldung:     Benutzer ltqadmin, Passwort in /root/ltq-testinstanz.txt (nur für root lesbar)
```

Die Zugangsdaten stehen nur auf dem Server. Anzeigen aus PowerShell:

```powershell
ssh root@<IP> "cat /root/ltq-testinstanz.txt"
```

Die Datei enthält `URL`, `ADMIN_USER`, `ADMIN_PASS` und `DB_PASS`. Das Admin-Passwort nach der ersten Anmeldung in Moodle ändern; das Skript überschreibt es später nicht. Weitere Testkonten in Moodle anlegen, nur mit erfundenen Namen und Adressen.

Was die Instanz außerdem tut:

- nur Anmeldung mit Schlüssel per SSH (wenn `/root/.ssh/authorized_keys` gefüllt ist), Firewall `ufw` mit 22, 80 und 443, fail2ban für SSH, automatische Sicherheitsupdates von Ubuntu oder Debian
- Moodle: Anmeldung erzwungen (`forcelogin`), keine Selbstregistrierung, Kontosperre nach 10 Fehlversuchen, Anmeldeseite in nginx gedrosselt, Suchmaschinen ausgesperrt, Webservices aus, kein E-Mail-Versand, Theme `ltq`
- Router von Moodle 5 über nginx (`try_files ... /r.php`, `$CFG->routerconfigured = true`), Dateiauslieferung über `X-Accel-Redirect`
- HSTS nur im HTTPS-Block; das Zertifikat erneuert certbot selbst (systemd-Timer), nginx lädt danach neu

## Aktualisieren

Neuen Stand der Suite einspielen: denselben Befehl erneut ausführen. Wenn sich `install.sh` geändert hat, vorher wieder mit `scp` kopieren.

```powershell
scp .\deploy\testinstanz\install.sh root@<IP>:/root/
ssh -t root@<IP> "bash /root/install.sh"
```

Bei jedem weiteren Lauf:

1. holt das Skript den Stand `LTQ_REF` der Suite und die aktuelle Moodle-Version 5.3.x (Sicherheitsupdates, Prüfsumme von download.moodle.org wird geprüft). Der neue Kern wird zuerst in `/srv/ltq/moodle.new` vorbereitet.
2. schaltet es den Wartungsmodus ein, hält den Cron an und sichert die Datenbank (`/var/backups/ltq/ltq-vor-upgrade-<datum>.dump`).
3. tauscht es den Kern (der alte bleibt als `/srv/ltq/moodle.prev`), spielt die Plugins ein und führt `admin/cli/upgrade.php` aus.
4. schaltet es den Wartungsmodus wieder aus.

Bricht ein Lauf ab, nennt das Skript den Grund und ob der Wartungsmodus noch aktiv ist. Nach Behebung der Ursache den Lauf einfach wiederholen. Eine abgebrochene Erstinstallation erkennt das Skript und setzt Datenbank und `moodledata` dafür neu auf. Plugins, die aus dem Repository entfernt wurden, bleiben installiert; das Skript nennt sie und den Befehl zum Deinstallieren (`admin/cli/uninstall_plugins.php`).

Admin-Passwort vergessen (E-Mails gehen nicht raus):

```powershell
ssh -t root@<IP> "runuser -u www-data -- php /srv/ltq/moodle/admin/cli/reset_password.php"
```

## Sicherung

- Täglich um 03:15 Uhr sichert ein systemd-Timer die Datenbank nach `/var/backups/ltq/` (7 Tage), zusätzlich vor jedem Upgrade.
- Die Sicherungen liegen **auf demselben Server**. Sie helfen bei einem misslungenen Upgrade, nicht bei Verlust des Servers. Für mehr Schutz in der Hetzner Console einen Snapshot anlegen oder Backups für den Server einschalten.
- `moodledata` (hochgeladene Dateien) sichert das Skript nicht automatisch. Bei Bedarf von Hand:

```powershell
ssh root@<IP> 'tar -czf /var/backups/ltq/moodledata-$(date +%F).tgz -C /srv/ltq moodledata'
scp root@<IP>:/var/backups/ltq/*.dump .\
```

Wiederherstellen der Datenbank (überschreibt den aktuellen Stand):

```powershell
ssh -t root@<IP> "runuser -u www-data -- php /srv/ltq/moodle/admin/cli/maintenance.php --enable; cd / && runuser -u postgres -- pg_restore --clean --if-exists -d ltq /var/backups/ltq/<datei>.dump; runuser -u www-data -- php /srv/ltq/moodle/admin/cli/maintenance.php --disable"
```

## Grenzen

- **Nur Testdaten ohne Personenbezug.** Der Server steht in Helsinki (Finnland). Das ist EU, aber kein Rechenzentrum in Deutschland. Nach [docs/phase-7/pilot-hosting.md](../../docs/phase-7/pilot-hosting.md), Kriterium K1, ist ein Rechenzentrum in Deutschland Pflicht für Pilotdaten und für reine Installationstests ohne Personenbezug nur wünschenswert. Diese Instanz ist damit für Installations- und Funktionstests zulässig, **nicht für Pilotdaten** und nicht für echte Testpersonen (dafür fehlt zusätzlich der AVV nach K2).
- **Keine E-Mails.** `noemailever` ist gesetzt. Passwort vergessen, Benachrichtigungen und Einschreibebestätigungen funktionieren nicht per Mail.
- **sslip.io als Hostname.** Ohne eigene Domain löst der öffentliche Dienst sslip.io `5-222-107-114.sslip.io` auf `5.222.107.114` auf. Fällt sslip.io aus, ist die Instanz unter dem Namen nicht erreichbar. Der Name verrät die IP-Adresse und ist leicht zu finden; deshalb sind Anmeldung erzwungen und Anmeldeversuche begrenzt. Für eine eigene Domain einen A-Eintrag anlegen und `LTQ_DOMAIN` setzen. Let's Encrypt begrenzt die Zahl der Zertifikate je Name und Woche; häufiges Neuaufsetzen kann daran scheitern.
- **Ein Server, keine Hochverfügbarkeit.** Kein Valkey, kein Objektspeicher, Sicherungen nur lokal. Die Instanz bildet den Zielstack aus ADR-0019 nicht ab.
- **Nur Moodle 5.3.x.** Ein Wechsel auf 5.4 ist im Skript nicht vorgesehen. Upgrade-Tests 5.1 auf 5.3 brauchen eine eigene Instanz.
- **Debian 12** bezieht PHP 8.3 von packages.sury.org (Drittanbieter). Ubuntu 24.04 braucht das nicht.
- Das DB-Passwort steht zwangsläufig auch in `/srv/ltq/moodle/config.php` (lesbar für root und www-data). `config.php` schreibt das Skript bei jedem Lauf neu; Änderungen darin gehen verloren.

## Quellen

- Moodle-Doku nginx (Sperrliste, X-Accel-Redirect, PATH_INFO): <https://docs.moodle.org/en/Nginx>
- Moodle-Doku Installation und Installation per Kommandozeile: <https://docs.moodle.org/en/Installing_Moodle>, <https://docs.moodle.org/en/Administration_via_command_line>
- Moodle-Doku Router (Moodle 5): <https://docs.moodle.org/en/Configuring_the_Router>
- Moodle-Pakete und Prüfsummen: <https://download.moodle.org/releases/latest/>
- Composer, Download und Prüfsummen: <https://getcomposer.org/download/>
- PostgreSQL-Repository PGDG für Ubuntu und Debian: <https://www.postgresql.org/download/linux/ubuntu/>, <https://wiki.postgresql.org/wiki/Apt>
- Let's Encrypt: <https://letsencrypt.org/docs/>, Grenzen: <https://letsencrypt.org/docs/rate-limits/>
- certbot, Verfahren webroot: <https://eff-certbot.readthedocs.io/en/stable/using.html#webroot>
- GitHub, Deploy Keys: <https://docs.github.com/en/authentication/connecting-to-github-with-ssh/managing-deploy-keys>
- GitHub, veröffentlichte SSH-Hostschlüssel: <https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/githubs-ssh-key-fingerprints>
- PHP-Pakete für Debian (packages.sury.org): <https://packages.sury.org/php/README.txt>
- sslip.io: <https://sslip.io/>
- Windows OpenSSH: <https://learn.microsoft.com/de-de/windows-server/administration/openssh/openssh_install_firstuse>
