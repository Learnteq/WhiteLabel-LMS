#!/usr/bin/env bash
# Testinstanz der Learnteq-Suite auf einem frischen Server (Ubuntu 24.04 LTS oder Debian 12/13).
#
# Installiert unverändertes Moodle 5.3 (Clean Core) mit nginx, PHP-FPM, PostgreSQL 17,
# Cron per systemd-Timer und TLS über Let's Encrypt, danach die Plugins der Suite aus dem
# Repository.
#
# Erneuter Aufruf: holt den Stand LTQ_REF der Suite und die aktuelle Moodle-Version 5.3.x
# (Sicherheitsupdates des Kerns), sichert die Datenbank, schaltet den Wartungsmodus ein,
# tauscht Kern und Plugins aus und führt das Upgrade aus.
#
# Aufruf als root:  bash install.sh
# Variablen (optional):
#   LTQ_DOMAIN   Hostname mit DNS-Eintrag auf diesen Server (Standard: <ip>.sslip.io)
#   LTQ_REF      Branch oder Tag des Repositorys (Standard: main)
#   LTQ_REPO     Git-URL des Repositorys (Standard: git@github.com:Learnteq/WhiteLabel-LMS.git)
#   LTQ_TLS      1 = Zertifikat von Let's Encrypt holen (Standard), 0 = nur HTTP (nicht empfohlen)
#   LTQ_PROXY_LISTEN  Adresse:Port, auf der nginx ohne TLS hinter einem vorhandenen Reverse Proxy lauscht,
#                zum Beispiel 172.31.250.128:8088 (Gateway des Docker-Netzes des Proxys). Dann holt der Proxy
#                das Zertifikat; certbot und die Ports 80/443 bleiben unberührt (Standard: leer = eigener nginx auf 80/443)
#   LTQ_PROXY_FROM    Netz des Reverse Proxys, nur von dort ist der Port erreichbar, zum Beispiel 172.31.250.0/24
#   LTQ_WAIT_KEY Sekunden, die ein Lauf ohne Terminal auf den Deploy Key wartet (Standard 0 = sofort abbrechen)
#
# Daten: nur Testdaten ohne Personenbezug (docs/phase-7/pilot-hosting.md, Abschnitt 2).
# Geheimnisse:
#   /root/ltq-testinstanz.txt (600)               Adresse, Admin-Zugang, DB-Passwort
#   /srv/ltq/moodle/config.php (640 root:www-data) DB-Passwort (Moodle braucht es dort)
#   /root/.ssh/ltq_deploy (600)                   Deploy Key für das Repository (nur lesen)
# Passwörter stehen nicht in Befehlszeilen (ps, /proc/<pid>/cmdline), sie laufen über stdin.
# Einzige Ausnahme ist ein Einwegpasswort bei der Erstinstallation, das sofort ersetzt wird.
#
# Hinweis: Das Paket moodle-latest-503.tgz enthält kein vendor/. Die Abhängigkeiten des Kerns
# installiert Composer (getcomposer.org, packagist.org und github.com müssen erreichbar sein).

set -Eeuo pipefail
umask 022

LTQ_REPO="${LTQ_REPO:-git@github.com:Learnteq/WhiteLabel-LMS.git}"
LTQ_REF="${LTQ_REF:-main}"
LTQ_TLS="${LTQ_TLS:-1}"
LTQ_PROXY_LISTEN="${LTQ_PROXY_LISTEN:-}"
LTQ_PROXY_FROM="${LTQ_PROXY_FROM:-}"
MOODLE_BRANCH="503"
MOODLE_TAGS="v5.3.*"
MOODLE_TGZ="https://download.moodle.org/download.php/direct/stable${MOODLE_BRANCH}/moodle-latest-${MOODLE_BRANCH}.tgz"
MOODLE_GIT="https://github.com/moodle/moodle.git"
COMPOSER_URL="https://getcomposer.org/download/latest-stable/composer.phar"

# Veröffentlichte Schlüssel (Quellen im README).
GITHUB_HOSTKEY="github.com ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIOMqqnkVzrm0SdG6UOoqKLsabgH5C9okWi0dh2l9GKJl"
PGDG_FPR="B97B0AFCAA1A47F044F244A07FCC7D46ACCC4CF8"
SURY_FPR="15058500A0235D97F5D10063B188E2B695BD4743"

BASE=/srv/ltq
CODE="$BASE/moodle"            # Moodle-Code, Webroot ist $CODE/public
STAGE="$BASE/moodle.new"       # neuer Kern während eines Updates
PREV="$BASE/moodle.prev"       # vorheriger Kern nach einem Update
DATA="$BASE/moodledata"        # außerhalb des Webroots
REPO_DIR="$BASE/repo"          # Checkout des Suite-Repositorys
MARKER="$BASE/.installiert"    # existiert erst nach erfolgreicher Erstinstallation
PWMARKER="$BASE/.adminpasswort"
PLUGINLIST="$BASE/plugins.txt"
PWTOOL="$BASE/bin/ltq-passwort.php"
SECRETS=/root/ltq-testinstanz.txt
DEPLOY_KEY=/root/.ssh/ltq_deploy
KNOWN_HOSTS=/root/.ssh/known_hosts_ltq
BACKUPS=/var/backups/ltq
ACME_ROOT=/var/www/letsencrypt
CONFIG_TAG="Geschrieben von install.sh der Testinstanz"
PHPV=""
STATE=""
CORE_STAGED=0
MAINT=0
NEWTMP=""
TMPDIRS=()

log()  { printf '\n==> %s\n' "$*"; }
warn() { printf 'WARNUNG: %s\n' "$*" >&2; }
die()  { printf 'FEHLER: %s\n' "$*" >&2; exit 1; }

on_exit() {
  local rc=$? d
  for d in "${TMPDIRS[@]}"; do rm -rf "$d"; done
  if [ "$rc" -ne 0 ]; then
    printf '\nAbbruch mit Exit-Code %s. Nach Behebung der Ursache das Skript erneut starten.\n' "$rc" >&2
    if [ "$MAINT" = 1 ]; then
      printf 'Der Wartungsmodus ist noch AKTIV. Ausschalten erst, wenn das Upgrade durchgelaufen ist:\n' >&2
      printf '  runuser -u www-data -- php %s/admin/cli/maintenance.php --disable\n' "$CODE" >&2
    fi
  fi
}
trap on_exit EXIT

# Legt ein temporäres Verzeichnis an (in NEWTMP), das beim Beenden entfernt wird.
newtmp() { NEWTMP="$(mktemp -d)"; TMPDIRS+=("$NEWTMP"); }

[ "$(id -u)" -eq 0 ] || die "Bitte als root ausführen."
# shellcheck disable=SC1091
. /etc/os-release
case "$ID:$VERSION_ID" in
  ubuntu:24.04|debian:12|debian:13) ;;
  *) die "Nicht unterstütztes System: $PRETTY_NAME (erwartet Ubuntu 24.04, Debian 12 oder 13)." ;;
esac
case "$LTQ_TLS" in 0|1) ;; *) die "LTQ_TLS muss 0 oder 1 sein." ;; esac

public_ip() {
  curl -fsS --max-time 3 http://169.254.169.254/hetzner/v1/metadata/public-ipv4 2>/dev/null ||
    curl -4 -fsS --max-time 10 https://api.ipify.org 2>/dev/null ||
    hostname -I | awk '{print $1}'
}

if [ -z "${LTQ_DOMAIN:-}" ]; then
  ip="$(public_ip)"; [ -n "$ip" ] || die "Öffentliche IPv4 nicht ermittelbar; LTQ_DOMAIN setzen."
  LTQ_DOMAIN="${ip//./-}.sslip.io"
fi
case "$LTQ_DOMAIN" in *[!a-zA-Z0-9.-]*|"") die "Ungültiger Hostname: $LTQ_DOMAIN" ;; esac
if [ "$LTQ_TLS" = "1" ]; then WWWROOT="https://$LTQ_DOMAIN"; else WWWROOT="http://$LTQ_DOMAIN"; fi

export DEBIAN_FRONTEND=noninteractive

# ---------------------------------------------------------------- Hilfsfunktionen
# Geheimnisse gezielt lesen und schreiben; die Datei wird nie als Skript ausgeführt.
# Bei mehrfach vorhandenen Schlüsseln gilt der letzte Eintrag.
secret_get() {
  local line val=""
  [ -f "$SECRETS" ] || return 0
  while IFS= read -r line || [ -n "$line" ]; do
    if [ "${line%%=*}" = "$1" ]; then val="${line#*=}"; fi
  done < "$SECRETS"
  printf '%s' "$val"
}

secret_set() {
  local key="$1" val="$2" line tmp found=0
  tmp="$(mktemp "$SECRETS.XXXXXX")"
  while IFS= read -r line || [ -n "$line" ]; do
    if [ "${line%%=*}" = "$key" ]; then
      [ "$found" = 1 ] || printf '%s=%s\n' "$key" "$val"
      found=1
    else
      printf '%s\n' "$line"
    fi
  done < "$SECRETS" > "$tmp"
  [ "$found" = 1 ] || printf '%s=%s\n' "$key" "$val" >> "$tmp"
  chmod 600 "$tmp"
  mv -f "$tmp" "$SECRETS"
}

newpass() { openssl rand -hex 16; }

pg()    { (cd / && runuser -u postgres -- "$@"); }
asweb() { (cd / && runuser -u www-data -- php "$@"); }

php_version_of() { sed -n 's/^\$version *= *\([0-9.]*\).*/\1/p' "$1"; }

sha256_ok() {   # Datei, Prüfsummendatei
  local want have
  want="$(grep -m1 -oE '[0-9a-f]{64}' "$2" || true)"
  have="$(sha256sum "$1")"; have="${have%% *}"
  [ -n "$want" ] && [ "$want" = "$have" ]
}

# Lädt einen Repository-Schlüssel, prüft den Fingerprint und legt ihn für _apt lesbar ab (644).
fetch_key() {   # URL, Ziel, Fingerprint
  local tmp fpr
  newtmp; tmp="$NEWTMP"
  curl -fsSL -o "$tmp/key" "$1"
  fpr="$(GNUPGHOME="$tmp" gpg --batch --show-keys --with-colons "$tmp/key" 2>/dev/null |
    awk -F: '$1 == "fpr" && !n { print $10; n = 1 }')"
  [ "$fpr" = "$3" ] || die "Fingerprint von $1 ist '$fpr', erwartet $3."
  install -D -m 644 "$tmp/key" "$2"
}

# ---------------------------------------------------------------- Pakete
install_packages() {
  log "Systempakete"
  apt-get update -q
  apt-get install -yq ca-certificates curl gnupg openssl git rsync unzip ufw fail2ban python3-systemd \
    unattended-upgrades nginx certbot

  # PostgreSQL 17 aus dem Repository des PostgreSQL-Projekts (PGDG).
  local pgkey=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc
  if [ ! -f /etc/apt/sources.list.d/pgdg.list ] || [ ! -s "$pgkey" ]; then
    fetch_key https://www.postgresql.org/media/keys/ACCC4CF8.asc "$pgkey" "$PGDG_FPR"
    echo "deb [signed-by=$pgkey] https://apt.postgresql.org/pub/repos/apt ${VERSION_CODENAME}-pgdg main" \
      > /etc/apt/sources.list.d/pgdg.list
  fi
  chmod 644 "$pgkey" /etc/apt/sources.list.d/pgdg.list

  # PHP 8.3 oder neuer: Ubuntu 24.04 und Debian 13 liefern es mit, Debian 12 braucht packages.sury.org.
  if [ "$ID:$VERSION_ID" = "debian:12" ]; then
    local surykey=/usr/share/keyrings/deb.sury.org-php.gpg
    if [ ! -f /etc/apt/sources.list.d/php.list ] || [ ! -s "$surykey" ]; then
      fetch_key https://packages.sury.org/php/apt.gpg "$surykey" "$SURY_FPR"
      echo "deb [signed-by=$surykey] https://packages.sury.org/php/ ${VERSION_CODENAME} main" \
        > /etc/apt/sources.list.d/php.list
    fi
    chmod 644 "$surykey" /etc/apt/sources.list.d/php.list
  fi
  apt-get update -q
  case "$ID:$VERSION_ID" in
    ubuntu:24.04|debian:12) PHPV=8.3 ;;
    debian:13) PHPV=8.4 ;;
  esac
  apt-get install -yq postgresql-17 \
    "php$PHPV-fpm" "php$PHPV-cli" "php$PHPV-pgsql" "php$PHPV-curl" "php$PHPV-gd" "php$PHPV-intl" \
    "php$PHPV-mbstring" "php$PHPV-xml" "php$PHPV-zip" "php$PHPV-soap" "php$PHPV-opcache" \
    "php$PHPV-readline" "php$PHPV-redis"
  php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || die "PHP 8.3 oder neuer fehlt."
}

# ---------------------------------------------------------------- Grundhärtung
harden() {
  log "Firewall, fail2ban, automatische Sicherheitsupdates, Swap"
  ufw allow OpenSSH >/dev/null
  ufw allow 'Nginx Full' >/dev/null
  ufw --force enable >/dev/null

  # sshd-Jail über das systemd-Journal (Debian 12 hat ohne rsyslog kein /var/log/auth.log).
  install -d /etc/fail2ban/jail.d
  printf '[sshd]\nenabled = true\nbackend = systemd\n' > /etc/fail2ban/jail.d/ltq.local
  chmod 644 /etc/fail2ban/jail.d/ltq.local
  systemctl enable fail2ban >/dev/null 2>&1
  systemctl restart fail2ban
  local i ok=0
  for i in 1 2 3 4 5 6 7 8 9 10; do
    if fail2ban-client ping >/dev/null 2>&1; then ok=1; break; fi
    sleep 1
  done
  [ "$ok" = 1 ] || warn "fail2ban antwortet nach $i Sekunden nicht; SSH ist dann nur durch die Schlüsselanmeldung geschützt."

  dpkg-reconfigure -fnoninteractive unattended-upgrades >/dev/null
  local swaps
  swaps="$(swapon --show --noheadings)"
  if [ -z "$swaps" ]; then
    [ -f /swapfile ] || fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile >/dev/null
    swapon /swapfile
    grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
  fi
}

harden_ssh() {
  log "SSH nur mit Schlüssel"
  if [ ! -s /root/.ssh/authorized_keys ]; then
    warn "/root/.ssh/authorized_keys ist leer; Passwortanmeldung bleibt unverändert, damit der Zugang nicht verloren geht."
    return 0
  fi
  install -d -m 755 /etc/ssh/sshd_config.d /run/sshd
  cat > /etc/ssh/sshd_config.d/10-ltq.conf <<'EOF'
# Testinstanz: Anmeldung nur mit Schlüssel (install.sh)
PasswordAuthentication no
KbdInteractiveAuthentication no
PermitRootLogin prohibit-password
EOF
  chmod 644 /etc/ssh/sshd_config.d/10-ltq.conf
  if sshd -t; then
    systemctl try-reload-or-restart ssh
  else
    rm -f /etc/ssh/sshd_config.d/10-ltq.conf
    warn "sshd-Konfiguration ungültig, Drop-in wieder entfernt."
  fi
}

# ---------------------------------------------------------------- Zugang zum Repository
is_ssh_repo() { [ "${LTQ_REPO#git@}" != "$LTQ_REPO" ]; }

repo_access() {
  is_ssh_repo || return 0   # HTTPS-URL: kein Deploy Key
  install -d -m 700 /root/.ssh
  [ -f "$DEPLOY_KEY" ] || ssh-keygen -q -t ed25519 -N '' -C "ltq-testinstanz@$(hostname)" -f "$DEPLOY_KEY"
  # Fest hinterlegter Hostschlüssel von github.com statt ssh-keyscan (kein Vertrauen beim ersten Kontakt).
  touch "$KNOWN_HOSTS"; chmod 600 "$KNOWN_HOSTS"
  grep -qxF "$GITHUB_HOSTKEY" "$KNOWN_HOSTS" || printf '%s\n' "$GITHUB_HOSTKEY" >> "$KNOWN_HOSTS"
  export GIT_SSH_COMMAND="ssh -i $DEPLOY_KEY -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o UserKnownHostsFile=$KNOWN_HOSTS"
  until git ls-remote "$LTQ_REPO" >/dev/null 2>&1; do
    log "Lesezugriff auf das Repository fehlt"
    echo "Diesen öffentlichen Schlüssel als Deploy Key OHNE Schreibrecht eintragen:"
    echo "  GitHub > Learnteq/WhiteLabel-LMS > Settings > Deploy keys > Add deploy key"
    echo "  (Haken 'Allow write access' NICHT setzen)"
    echo
    cat "$DEPLOY_KEY.pub"
    echo
    if [ -t 0 ]; then
      read -r -p "Danach Enter drücken (Abbruch mit Strg+C) " _
    elif [ "${LTQ_WAIT_KEY:-0}" -gt 0 ] && [ "$SECONDS" -lt "$LTQ_WAIT_KEY" ]; then
      sleep 30   # unbeaufsichtigter Lauf (cloud-init): warten, bis der Deploy Key eingetragen ist
    else
      die "Deploy Key eintragen und Skript erneut starten."
    fi
  done
}

fetch_repo() {
  log "Suite-Repository ($LTQ_REF)"
  install -d -m 755 "$BASE"
  if [ -d "$REPO_DIR/.git" ]; then
    git -C "$REPO_DIR" remote set-url origin "$LTQ_REPO"
    git -C "$REPO_DIR" fetch -q --depth 1 origin "$LTQ_REF"
    git -C "$REPO_DIR" checkout -q --force FETCH_HEAD
  else
    git clone -q --depth 1 --branch "$LTQ_REF" "$LTQ_REPO" "$REPO_DIR"
  fi
  chmod 700 "$REPO_DIR"
  git -C "$REPO_DIR" log -1 --format='Stand: %h %cs %s'
}

# Ein Deploy Key mit Schreibrecht wird abgelehnt. Der Probelauf überträgt nichts (--dry-run);
# bei einem Schlüssel ohne Schreibrecht lehnt GitHub schon den Verbindungsaufbau für push ab.
check_readonly_key() {
  is_ssh_repo || return 0
  if git -C "$REPO_DIR" push --dry-run -q origin "HEAD:refs/heads/ltq-schreibprobe-$$" >/dev/null 2>&1; then
    die "Der Deploy Key hat Schreibrecht. Bei GitHub löschen und ohne 'Allow write access' neu eintragen."
  fi
}

# ---------------------------------------------------------------- Datenbank
database() {
  log "PostgreSQL 17"
  systemctl enable --now postgresql >/dev/null 2>&1
  local pw role db
  pw="$(secret_get DB_PASS)"
  if [ -z "$pw" ]; then
    pw="$(newpass)"
    secret_set DB_PASS "$pw"          # erst sichern, dann setzen: bei Abbruch geht nichts verloren
  fi
  role="$(pg psql -tAc "SELECT 1 FROM pg_roles WHERE rolname='ltq'")"
  [ "$role" = 1 ] || pg psql -q -v ON_ERROR_STOP=1 -c "CREATE ROLE ltq LOGIN"
  # Passwort über stdin statt Befehlszeile; Statement-Protokoll für diese Sitzung aus.
  printf "SET log_min_error_statement = 'panic';\nSET log_statement = 'none';\nALTER ROLE ltq WITH LOGIN PASSWORD '%s';\n" "$pw" |
    pg psql -q -v ON_ERROR_STOP=1 >/dev/null
  db="$(pg psql -tAc "SELECT 1 FROM pg_database WHERE datname='ltq'")"
  [ "$db" = 1 ] || pg createdb -O ltq -E UTF8 -T template0 ltq
}

db_query() { pg psql -d ltq -tAc "$1" 2>/dev/null || true; }

# installed: Installation vollständig; partial: abgebrochene Erstinstallation; fresh: leer.
install_state() {
  if [ -f "$MARKER" ]; then echo installed; return 0; fi
  local tables version=""
  tables="$(db_query "SELECT 1 FROM pg_tables WHERE schemaname='public' LIMIT 1")"
  if [ "$tables" = 1 ]; then version="$(db_query "SELECT value FROM mdl_config WHERE name='version'")"; fi
  # Installation aus einer früheren Fassung dieses Skripts (install.php, ohne Marker) übernehmen.
  if [ -f "$CODE/config.php" ] && [ -n "$version" ] && ! grep -qF "$CONFIG_TAG" "$CODE/config.php"; then
    touch "$MARKER" "$PWMARKER"
    echo installed; return 0
  fi
  if [ "$tables" = 1 ]; then echo partial; else echo fresh; fi
}

reset_install() {
  log "Abgebrochene Erstinstallation gefunden: Datenbank und moodledata werden neu angelegt"
  pg dropdb --if-exists ltq
  pg createdb -O ltq -E UTF8 -T template0 ltq
  if [ -d "$DATA" ]; then find "$DATA" -mindepth 1 -delete; fi
  rm -f "$PWMARKER"
}

db_backup() {   # Namenszusatz
  install -d -m 700 "$BACKUPS"
  local f
  f="$BACKUPS/ltq-$1-$(date +%F-%H%M).dump"
  (umask 077; pg pg_dump -Fc ltq > "$f")
  echo "  Sicherung: $f"
}

# ---------------------------------------------------------------- Moodle-Kern
composer_install() {   # Verzeichnis
  local dir="$1" tmp
  log "Composer-Abhängigkeiten des Kerns (das Paket enthält kein vendor/)"
  newtmp; tmp="$NEWTMP"
  curl -fsSL --max-time 120 -o "$tmp/composer.phar" "$COMPOSER_URL"
  curl -fsSL --max-time 60 -o "$tmp/composer.phar.sha256" "$COMPOSER_URL.sha256"
  sha256_ok "$tmp/composer.phar" "$tmp/composer.phar.sha256" || die "Prüfsumme von composer.phar stimmt nicht."
  install -m 755 "$tmp/composer.phar" /usr/local/bin/composer
  id -u ltq-build >/dev/null 2>&1 ||
    useradd --system --create-home --home-dir /var/lib/ltq-build --shell /usr/sbin/nologin ltq-build
  # Nicht als root, ohne Skripte und Plugins aus composer.json.
  chown -R ltq-build:ltq-build "$dir"
  (cd "$dir" && runuser -u ltq-build -- env HOME=/var/lib/ltq-build COMPOSER_HOME=/var/lib/ltq-build/.composer \
    /usr/local/bin/composer install --no-progress --no-dev --classmap-authoritative --no-interaction --no-scripts --no-plugins)
  chown -R root:root "$dir"
  [ -f "$dir/vendor/autoload.php" ] || die "Composer hat vendor/autoload.php nicht erzeugt."
}

# Lädt die aktuelle Version 5.3.x. Ist sie neuer als die installierte (oder fehlt der Kern),
# wird sie in $STAGE vorbereitet; der Tausch folgt in activate_core().
fetch_core() {
  log "Moodle 5.3 (unverändert)"
  local tmp cur="" new="" tag
  newtmp; tmp="$NEWTMP"
  if [ -f "$CODE/public/version.php" ]; then cur="$(php_version_of "$CODE/public/version.php")"; fi
  rm -rf "$STAGE"
  if curl -fsSL --max-time 900 -o "$tmp/moodle.tgz" "$MOODLE_TGZ" &&
     curl -fsSL --max-time 60 -o "$tmp/moodle.tgz.sha256" "$MOODLE_TGZ.sha256"; then
    sha256_ok "$tmp/moodle.tgz" "$tmp/moodle.tgz.sha256" || die "Prüfsumme des Moodle-Pakets stimmt nicht."
    new="$(tar -xzOf "$tmp/moodle.tgz" moodle/public/version.php | sed -n 's/^\$version *= *\([0-9.]*\).*/\1/p')"
    [ -n "$new" ] || die "Version im Moodle-Paket nicht lesbar."
    if [ -n "$cur" ] && ! php -r 'exit((float)$argv[1] > (float)$argv[2] ? 0 : 1);' "$new" "$cur"; then
      echo "  Kern ist aktuell ($cur)"
      return 0
    fi
    install -d "$STAGE"
    tar -xzf "$tmp/moodle.tgz" -C "$STAGE" --strip-components=1
  else
    if [ -n "$cur" ]; then
      warn "download.moodle.org nicht erreichbar, der Kern bleibt auf $cur."
      return 0
    fi
    tag="$( (git ls-remote --tags --refs "$MOODLE_GIT" "$MOODLE_TAGS" || true) | sed 's#.*refs/tags/##' | sort -V | tail -n 1)"
    [ -n "$tag" ] || die "Weder das Paket noch ein Git-Tag $MOODLE_TAGS ist erreichbar."
    warn "Paket nicht erreichbar, nehme Git-Tag $tag (ohne Paketprüfsumme, nur TLS)."
    git clone -q --depth 1 --branch "$tag" "$MOODLE_GIT" "$STAGE"
    rm -rf "$STAGE/.git"
    new="$(php_version_of "$STAGE/public/version.php")"
  fi
  [ -f "$STAGE/public/version.php" ] && [ -f "$STAGE/lib/setup.php" ] ||
    die "Unerwartete Struktur im Moodle-Paket (public/version.php oder lib/setup.php fehlt)."
  composer_install "$STAGE"
  echo "  Neuer Kern vorbereitet: ${cur:-keiner} > $new"
  CORE_STAGED=1
}

activate_core() {
  [ "$CORE_STAGED" = 1 ] || return 0
  log "Kern austauschen"
  if [ -d "$CODE" ]; then
    rm -rf "$PREV"
    mv "$CODE" "$PREV"
    echo "  Vorheriger Kern: $PREV"
  fi
  mv "$STAGE" "$CODE"
}

# Plugins der Suite: jedes Verzeichnis mit version.php unter moodle/ nach public/.
# tests/ auf oberster Ebene eines Plugins bleibt draußen, tests/generator kommt mit
# (Testdatengeneratoren). Ein Ordner moodle/public/ im Repository wird nicht übernommen.
sync_plugins() {
  log "Plugins der Suite"
  local src="$REPO_DIR/moodle" d old removed
  local -a dirs
  mapfile -t dirs < <(cd "$src" && find . -name version.php -not -path '*/tests/*' -not -path './public/*' -printf '%h\n' |
    sed 's#^\./##' | sort)
  [ "${#dirs[@]}" -gt 0 ] || die "Keine Plugins unter $src gefunden."
  for d in "${dirs[@]}"; do
    install -d "$CODE/public/$d"
    rsync -a --delete --exclude node_modules \
      --include /tests/ --include '/tests/generator/***' --exclude '/tests/*' \
      "$src/$d/" "$CODE/public/$d/"
    echo "  $d"
  done
  old=""
  if [ -f "$PLUGINLIST" ]; then old="$(cat "$PLUGINLIST")"; fi
  printf '%s\n' "${dirs[@]}" > "$PLUGINLIST"
  if [ -n "$old" ]; then
    removed="$(printf '%s\n' "$old" | grep -vxF -f "$PLUGINLIST" || true)"
    if [ -n "$removed" ]; then
      warn "Diese Plugins sind nicht mehr im Repository und bleiben installiert:"
      printf '%s\n' "$removed" | sed 's/^/    /' >&2
      printf '  Entfernen mit: runuser -u www-data -- php %s/admin/cli/uninstall_plugins.php --plugins=<name> --run\n' "$CODE" >&2
    fi
  fi
}

# config.php wird bei jedem Lauf aus dieser Vorlage geschrieben (kein Passwort in argv).
write_config() {
  local pw tmp
  pw="$(secret_get DB_PASS)"
  [ -n "$pw" ] || die "DB_PASS fehlt in $SECRETS."
  tmp="$(mktemp "$CODE/config.php.XXXXXX")"
  cat > "$tmp" <<EOF
<?php  // Moodle configuration file. $CONFIG_TAG; Änderungen gehen beim nächsten Lauf verloren.

unset(\$CFG);
global \$CFG;
\$CFG = new stdClass();

\$CFG->dbtype    = 'pgsql';
\$CFG->dblibrary = 'native';
\$CFG->dbhost    = 'localhost';
\$CFG->dbname    = 'ltq';
\$CFG->dbuser    = 'ltq';
\$CFG->dbpass    = '$pw';
\$CFG->prefix    = 'mdl_';
\$CFG->dboptions = ['dbpersist' => 0, 'dbport' => '', 'dbsocket' => ''];

\$CFG->wwwroot   = '$WWWROOT';
\$CFG->dataroot  = '$DATA';
\$CFG->admin     = 'admin';
\$CFG->directorypermissions = 02770;

\$CFG->routerconfigured = true;            // nginx leitet per try_files auf /r.php
\$CFG->xsendfile = 'X-Accel-Redirect';
\$CFG->xsendfilealiases = ['/dataroot/' => \$CFG->dataroot];
\$CFG->sslproxy = $([ -n "$LTQ_PROXY_LISTEN" ] && echo true || echo false);        // TLS am Reverse Proxy
\$CFG->preventexecpath = true;
\$CFG->disableupdateautodeploy = true;

require_once(__DIR__ . '/lib/setup.php');
EOF
  chown root:www-data "$tmp"
  chmod 640 "$tmp"
  mv -f "$tmp" "$CODE/config.php"
}

# Hilfsskript: setzt ein Passwort, das über stdin kommt (nicht über die Befehlszeile).
write_pwtool() {
  install -d -m 750 -o root -g www-data "$BASE/bin"
  cat > "$PWTOOL" <<EOF
<?php
// Setzt das Passwort eines Moodle-Benutzers. Aufruf: php ltq-passwort.php <benutzer>, Passwort über stdin.
define('CLI_SCRIPT', true);
require('$CODE/config.php');
\$username = \$argv[1] ?? '';
\$password = rtrim((string) fgets(STDIN), "\r\n");
if (\$username === '' || \$password === '') {
    fwrite(STDERR, "Benutzername oder Passwort fehlt\n");
    exit(1);
}
\$user = \$DB->get_record('user', ['username' => \$username, 'mnethostid' => \$CFG->mnet_localhost_id, 'deleted' => 0],
    '*', MUST_EXIST);
update_internal_user_password(\$user, \$password);
exit(0);
EOF
  chown root:www-data "$PWTOOL"
  chmod 640 "$PWTOOL"
}

permissions() {
  chown -R root:www-data "$CODE"
  find "$CODE" -type d -exec chmod 750 {} +
  find "$CODE" -type f -exec chmod 640 {} +
  install -d -o www-data -g www-data -m 770 "$DATA"
}

# ---------------------------------------------------------------- PHP und nginx
php_config() {
  log "PHP-FPM $PHPV"
  local fpm="/etc/php/$PHPV/fpm/conf.d/90-ltq.ini" cli="/etc/php/$PHPV/cli/conf.d/90-ltq.ini"
  cat > "$fpm" <<'EOF'
max_input_vars = 5000
memory_limit = 256M
upload_max_filesize = 100M
post_max_size = 100M
max_execution_time = 300
opcache.memory_consumption = 128
opcache.max_accelerated_files = 20000
expose_php = Off
EOF
  sed 's/^memory_limit = .*/memory_limit = 512M/' "$fpm" > "$cli"
  chmod 644 "$fpm" "$cli"     # CLI-Aufrufe laufen als www-data
  systemctl restart "php$PHPV-fpm"
}

nginx_snippets() {
  install -d -m 755 /etc/nginx/snippets
  cat > /etc/nginx/snippets/ltq-php.conf <<EOF
fastcgi_split_path_info ^(.+\.php)(/.*)\$;
set \$path_info \$fastcgi_path_info;
try_files \$fastcgi_script_name =404;
include fastcgi_params;
fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
fastcgi_param PATH_INFO \$path_info;
fastcgi_pass unix:/run/php/php$PHPV-fpm.sock;
fastcgi_read_timeout 300;
EOF
  cat > /etc/nginx/snippets/ltq-moodle.conf <<EOF
root $CODE/public;
index index.php;
client_max_body_size 100M;
server_tokens off;

add_header X-Content-Type-Options nosniff always;
add_header Referrer-Policy strict-origin-when-cross-origin always;
add_header X-Robots-Tag "noindex, nofollow" always;

# Versteckte Dateien und Ordner, die nie ausgeliefert werden.
location ~ /\.(?!well-known) { deny all; }
# Sperrliste nach Moodle-Doku (nginx), ergänzt um Begleitdateien der Plugins (*.md, amd/src, scss).
# /behat/ sperrt bewusst auch admin/tool/behat; die Testinstanz nutzt Behat nicht.
location ~ (/vendor/|/node_modules/|composer\.json|/readme|/README|readme\.txt|/upgrade\.txt|/UPGRADING\.md|db/install\.xml|/fixtures/|/behat/|phpunit\.xml|\.lock|environment\.xml|\.md\$|/amd/src/|\.scss\$) {
    deny all;
    return 404;
}

# Routing über den Router des Kerns (Moodle 5.0 und neuer).
location / {
    try_files \$uri \$uri/ /r.php\$is_args\$args;
}

# Anmeldung gegen Durchprobieren drosseln (Zone in sites-available/ltq).
location = /login/index.php {
    limit_req zone=ltq_login burst=20 nodelay;
    include snippets/ltq-php.conf;
}

location ~ [^/]\.php(/|\$) {
    include snippets/ltq-php.conf;
}

# X-Sendfile für Dateien aus moodledata (^~: keine Regex-Location greift hier ein).
location ^~ /dataroot/ {
    internal;
    alias $DATA/;
}
EOF
  chmod 644 /etc/nginx/snippets/ltq-php.conf /etc/nginx/snippets/ltq-moodle.conf
}

nginx_site() {   # 1 = mit TLS-Block, proxy = hinter vorhandenem Reverse Proxy
  local site=/etc/nginx/sites-available/ltq
  {
    if [ "$1" = proxy ]; then
      cat <<EOF
limit_req_zone \$binary_remote_addr zone=ltq_login:10m rate=20r/m;
limit_req_status 429;

# Hinter dem Reverse Proxy (TLS dort). Nur aus dessen Netz erreichbar: nginx lauscht nur auf der
# Adresse im Docker-Netz des Proxys, ufw erlaubt den Port nur aus LTQ_PROXY_FROM. Kein allow/deny,
# weil realip die Besucheradresse vor der Zugriffsprüfung einsetzt.
server {
    listen $LTQ_PROXY_LISTEN;
    server_name $LTQ_DOMAIN;
    set_real_ip_from $LTQ_PROXY_FROM;
    real_ip_header X-Forwarded-For;
    # Der Proxy spricht mit Besuchern nur HTTPS (sslproxy), daher auch hier HSTS.
    add_header Strict-Transport-Security "max-age=31536000" always;
    include snippets/ltq-moodle.conf;
}
EOF
    else
    cat <<EOF
limit_req_zone \$binary_remote_addr zone=ltq_login:10m rate=20r/m;
limit_req_status 429;

server {
    listen 80;
    listen [::]:80;
    server_name $LTQ_DOMAIN;

    location ^~ /.well-known/acme-challenge/ {
        root $ACME_ROOT;
        default_type text/plain;
    }
EOF
    if [ "$1" = 1 ]; then
      cat <<EOF

    location / {
        return 301 https://$LTQ_DOMAIN\$request_uri;
    }
}

server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name $LTQ_DOMAIN;

    ssl_certificate /etc/letsencrypt/live/$LTQ_DOMAIN/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/$LTQ_DOMAIN/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:ltq_ssl:10m;
    ssl_session_timeout 1d;
    ssl_session_tickets off;

    # HSTS nur hier im HTTPS-Block.
    add_header Strict-Transport-Security "max-age=31536000" always;
    include snippets/ltq-moodle.conf;
}
EOF
    else
      cat <<'EOF'

    include snippets/ltq-moodle.conf;
}
EOF
    fi
    fi
  } > "$site"
  chmod 644 "$site"
  ln -sf "$site" /etc/nginx/sites-enabled/ltq
  rm -f /etc/nginx/sites-enabled/default
  nginx -t -q
  systemctl enable nginx >/dev/null 2>&1 || true
  systemctl reload-or-restart nginx
}

# Die Konfiguration wird bei jedem Lauf vollständig geschrieben, der TLS-Block eingeschlossen.
# certbot stellt nur das Zertifikat aus (webroot) und ändert die nginx-Konfiguration nicht.
nginx_config() {
  log "nginx für $LTQ_DOMAIN"
  install -d -m 755 "$ACME_ROOT"
  nginx_snippets
  if [ -n "$LTQ_PROXY_LISTEN" ]; then
    [ -n "$LTQ_PROXY_FROM" ] || die "LTQ_PROXY_FROM fehlt (Netz des Reverse Proxys)."
    ufw allow from "$LTQ_PROXY_FROM" to any port "${LTQ_PROXY_LISTEN##*:}" proto tcp >/dev/null
    nginx_site proxy
    return 0
  fi
  if [ "$LTQ_TLS" != 1 ]; then nginx_site 0; return 0; fi
  if [ ! -f "/etc/letsencrypt/live/$LTQ_DOMAIN/fullchain.pem" ]; then
    nginx_site 0
    log "TLS-Zertifikat (Let's Encrypt, ohne E-Mail-Adresse)"
    certbot certonly --webroot -w "$ACME_ROOT" -n --agree-tos --register-unsafely-without-email \
      --cert-name "$LTQ_DOMAIN" -d "$LTQ_DOMAIN"
  fi
  install -d -m 755 /etc/letsencrypt/renewal-hooks/deploy
  printf '#!/bin/sh\nsystemctl reload nginx\n' > /etc/letsencrypt/renewal-hooks/deploy/ltq-nginx-reload
  chmod 755 /etc/letsencrypt/renewal-hooks/deploy/ltq-nginx-reload
  nginx_site 1
}

# ---------------------------------------------------------------- Wartungsmodus
maintenance_on() {
  log "Wartungsmodus an"
  systemctl stop ltq-cron.timer >/dev/null 2>&1 || true
  asweb "$CODE/admin/cli/maintenance.php" --enable >/dev/null
  MAINT=1
}

maintenance_off() {
  asweb "$CODE/admin/cli/maintenance.php" --disable >/dev/null
  MAINT=0
  log "Wartungsmodus aus"
}

# ---------------------------------------------------------------- Installation oder Upgrade
set_admin_password() {
  local user pass
  user="$(secret_get ADMIN_USER)"; pass="$(secret_get ADMIN_PASS)"
  [ -n "$user" ] && [ -n "$pass" ] || die "ADMIN_USER oder ADMIN_PASS fehlt in $SECRETS."
  printf '%s\n' "$pass" | asweb "$PWTOOL" "$user"
  touch "$PWMARKER"
}

moodle_install() {
  secret_set URL "$WWWROOT"
  if [ "$STATE" = installed ]; then
    log "Upgrade (bestehende Installation)"
    asweb "$CODE/admin/cli/upgrade.php" --non-interactive
    asweb "$CODE/admin/cli/purge_caches.php"
    maintenance_off
    [ -f "$PWMARKER" ] || set_admin_password
    return 0
  fi
  log "Moodle-Installation"
  local user pass once
  user="$(secret_get ADMIN_USER)"
  if [ -z "$user" ]; then user=ltqadmin; secret_set ADMIN_USER "$user"; fi
  pass="$(secret_get ADMIN_PASS)"
  if [ -z "$pass" ]; then pass="$(newpass)Aa1!"; secret_set ADMIN_PASS "$pass"; fi
  # install_database.php nimmt das Passwort nur als Argument an. Deshalb ein Einwegpasswort,
  # das gleich danach über stdin durch das echte ersetzt wird.
  once="$(newpass)Aa1!"
  asweb "$CODE/admin/cli/install_database.php" --agree-license --lang=en \
    --adminuser="$user" --adminpass="$once" --adminemail="admin@$LTQ_DOMAIN" \
    --fullname="Learnteq Testinstanz" --shortname="ltq-test" --supportemail="admin@$LTQ_DOMAIN"
  touch "$MARKER"
  set_admin_password
}

setcfg() { asweb "$CODE/admin/cli/cfg.php" "$@" >/dev/null; }

moodle_settings() {
  log "Einstellungen der Testinstanz"
  setcfg --name=theme --set=ltq 2>/dev/null || warn "Theme ltq nicht gesetzt."
  setcfg --name=cookiesecure --set="$LTQ_TLS"
  setcfg --name=allowindexing --set=2           # Suchmaschinen aussperren
  setcfg --name=forcelogin --set=1              # ohne Anmeldung ist nichts sichtbar
  setcfg --name=guestloginbutton --set=0
  setcfg --name=registerauth --set=''           # keine Selbstregistrierung
  setcfg --name=lockoutthreshold --set=10       # Konto nach 10 Fehlversuchen sperren
  setcfg --name=lockoutwindow --set=1800
  setcfg --name=lockoutduration --set=1800
  setcfg --name=enablewebservices --set=0
  setcfg --name=noemailever --set=1             # Testinstanz verschickt keine E-Mails
  setcfg --name=passwordpolicy --set=1
  setcfg --name=debug --set=0
  setcfg --name=debugdisplay --set=0
  if [ -n "$LTQ_PROXY_LISTEN" ]; then
    setcfg --name=getremoteaddrconf --set=1     # X-Forwarded-For vom Proxy, HTTP_CLIENT_IP ignorieren
    setcfg --name=reverseproxyignore --set="$LTQ_PROXY_FROM"
  fi
  asweb "$CODE/admin/cli/purge_caches.php"
}

cron_timer() {
  log "Cron (systemd-Timer, jede Minute)"
  cat > /etc/systemd/system/ltq-cron.service <<EOF
[Unit]
Description=Moodle cron (Learnteq Testinstanz)
[Service]
Type=oneshot
User=www-data
ExecStart=/usr/bin/php $CODE/admin/cli/cron.php --keep-alive=0
EOF
  cat > /etc/systemd/system/ltq-cron.timer <<'EOF'
[Unit]
Description=Moodle cron jede Minute
[Timer]
OnCalendar=*-*-* *:*:00
AccuracySec=5s
[Install]
WantedBy=timers.target
EOF
  chmod 644 /etc/systemd/system/ltq-cron.service /etc/systemd/system/ltq-cron.timer
  systemctl daemon-reload
  systemctl enable --now ltq-cron.timer >/dev/null 2>&1
}

backup_timer() {
  log "Tägliche Datenbanksicherung (7 Tage, lokal)"
  install -d -m 700 "$BACKUPS"
  cat > /etc/systemd/system/ltq-backup.service <<'EOF'
[Unit]
Description=Sicherung der Datenbank der Testinstanz
[Service]
Type=oneshot
UMask=0077
ExecStart=/bin/sh -c 'cd / && runuser -u postgres -- pg_dump -Fc ltq > /var/backups/ltq/ltq-$(date +%%F).dump && find /var/backups/ltq -name "*.dump" -mtime +7 -delete'
EOF
  cat > /etc/systemd/system/ltq-backup.timer <<'EOF'
[Unit]
Description=Tägliche Sicherung der Testinstanz
[Timer]
OnCalendar=*-*-* 03:15:00
Persistent=true
[Install]
WantedBy=timers.target
EOF
  chmod 644 /etc/systemd/system/ltq-backup.service /etc/systemd/system/ltq-backup.timer
  systemctl daemon-reload
  systemctl enable --now ltq-backup.timer >/dev/null 2>&1
}

# ---------------------------------------------------------------- Ablauf
touch "$SECRETS"; chmod 600 "$SECRETS"
install_packages
harden
harden_ssh
repo_access
fetch_repo
check_readonly_key
database
STATE="$(install_state)"
if [ "$STATE" = partial ]; then reset_install; STATE=fresh; fi
php_config
fetch_core
nginx_config
if [ "$STATE" = installed ]; then
  maintenance_on
  db_backup vor-upgrade
fi
activate_core
[ -f "$CODE/public/version.php" ] || die "Moodle-Kern fehlt unter $CODE."
sync_plugins
write_config
write_pwtool
permissions
moodle_install
moodle_settings
cron_timer
backup_timer

log "Fertig"
echo "Adresse:       $WWWROOT"
echo "Anmeldung:     Benutzer $(secret_get ADMIN_USER), Passwort in $SECRETS (nur für root lesbar)"
echo "Stand Moodle:  $(sed -n "s/^\$release *= *'\([^']*\)'.*/\1/p" "$CODE/public/version.php")"
echo "Stand Suite:   $(git -C "$REPO_DIR" log -1 --format='%h %cs')"
echo "Aktualisieren: Skript erneut ausführen (holt $LTQ_REF und die aktuelle Moodle-Version 5.3.x, dann Upgrade)."
