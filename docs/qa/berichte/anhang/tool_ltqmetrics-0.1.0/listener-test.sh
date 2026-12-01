#!/bin/bash
# Regressionstest QA-M0.1.0-001 und -002 (tool_ltqmetrics 0.1.0): Abruf über den internen Listener mit einem Host,
# der vom wwwroot abweicht, gegenüber dem Abruf über den öffentlichen Webserver.
#
# Aufruf: listener-test.sh <moodle-wurzel> <wwwroot-host[:port]>
# Beispiel: listener-test.sh /var/www/moodle localhost:8053
# Voraussetzung: Die Website unter http://<wwwroot-host> läuft. Das Skript setzt Einstellungen von tool_ltqmetrics
# vorübergehend und stellt am Ende den vorherigen Zustand wieder her (auch bei Abbruch).
set -u
ROOT=${1:?Moodle-Wurzel fehlt}
WWWHOST=${2:?wwwroot-Host fehlt}
HERE=$(cd "$(dirname "$0")" && pwd)
PORT=9180
TOKEN="qa-listener-$(head -c 12 /dev/urandom | od -An -tx1 | tr -d ' \n')"
TOKENFILE=$(mktemp)
CFG="php $ROOT/admin/cli/cfg.php --component=tool_ltqmetrics"
declare -A OLD
for name in enabled tokenfile listeneronly allowedips; do
  OLD[$name]=$($CFG --name=$name 2>/dev/null)
done
restore() {
  for name in enabled tokenfile listeneronly allowedips; do
    if [ -z "${OLD[$name]}" ]; then $CFG --name=$name --unset >/dev/null; else $CFG --name=$name --set="${OLD[$name]}" >/dev/null; fi
  done
  php "$ROOT/admin/cli/purge_caches.php" >/dev/null
  [ -n "${ROUTER:-}" ] && kill "$ROUTER" 2>/dev/null
  rm -f "$TOKENFILE"
}
trap restore EXIT

echo "$TOKEN" > "$TOKENFILE"
chmod 644 "$TOKENFILE"
$CFG --name=enabled --set=1 >/dev/null
$CFG --name=tokenfile --set="$TOKENFILE" >/dev/null
$CFG --name=listeneronly --set=0 >/dev/null
$CFG --name=allowedips --set="127.0.0.1/32" >/dev/null
php "$ROOT/admin/cli/purge_caches.php" >/dev/null

LTQ_WWWROOT_HOST=$WWWHOST LTQ_PUBLIC=$ROOT/public php -S 127.0.0.1:$PORT "$HERE/listener-router.php" >/dev/null 2>&1 &
ROUTER=$!
for i in $(seq 1 50); do curl -s -o /dev/null "http://127.0.0.1:$PORT/" && break; sleep 0.1; done

FAILED=0
check() { # Beschreibung, erwarteter Status, curl-Argumente ...
  local desc=$1 expected=$2; shift 2
  local out status
  out=$(curl -s -D - -o /tmp/ltq-listener-body.$$ "$@")
  status=$(printf '%s' "$out" | head -1 | awk '{print $2}')
  local extra=""
  if [ "$expected" = 200 ]; then
    printf '%s' "$out" | grep -qi '^content-type: text/plain; version=0.0.4' || extra=" (Content-Type falsch)"
    grep -q '^# TYPE ltq_build_info gauge' /tmp/ltq-listener-body.$$ || extra="$extra (Inhalt fehlt)"
  fi
  if [ "$status" = "$expected" ] && [ -z "$extra" ]; then r=OK; else r=FEHLER; FAILED=1; fi
  printf '| %s | %s | %s%s | %s |\n' "$desc" "$expected" "$status" "$extra" "$r"
  rm -f /tmp/ltq-listener-body.$$
}
SVC="moodle-web.instance-abc.svc"
AUTH=(-H "Authorization: Bearer $TOKEN")
echo "| Fall | erwartet | Ergebnis | Bewertung |"
echo "|---|---|---|---|"
check "öffentlich, Service-Host, Token (Kern leitet um)" 303 -H "Host: $SVC:8080" "${AUTH[@]}" "http://$WWWHOST/admin/tool/ltqmetrics/metrics.php"
check "Listener, Service-Host, Token" 200 -H "Host: $SVC:$PORT" "${AUTH[@]}" "http://127.0.0.1:$PORT/admin/tool/ltqmetrics/metrics.php"
check "Listener, Service-Host, ohne Token" 401 -H "Host: $SVC:$PORT" "http://127.0.0.1:$PORT/admin/tool/ltqmetrics/metrics.php"
check "Listener, gefälschtes X-Forwarded-For außerhalb, Token" 200 -H "Host: $SVC:$PORT" -H "X-Forwarded-For: 198.51.100.9" "${AUTH[@]}" "http://127.0.0.1:$PORT/admin/tool/ltqmetrics/metrics.php"
check "Listener, Pfad mit doppeltem Schrägstrich" 404 --path-as-is -H "Host: $SVC:$PORT" "${AUTH[@]}" "http://127.0.0.1:$PORT/admin//tool/ltqmetrics/metrics.php"
check "Listener, angehängter Pfad" 404 -H "Host: $SVC:$PORT" "${AUTH[@]}" "http://127.0.0.1:$PORT/admin/tool/ltqmetrics/metrics.php/x"
check "Listener, Großbuchstaben" 404 -H "Host: $SVC:$PORT" "${AUTH[@]}" "http://127.0.0.1:$PORT/ADMIN/tool/ltqmetrics/metrics.php"
check "Listener, andere Seite" 404 -H "Host: $SVC:$PORT" "http://127.0.0.1:$PORT/login/index.php"
$CFG --name=listeneronly --set=1 >/dev/null
php "$ROOT/admin/cli/purge_caches.php" >/dev/null
check "listeneronly: öffentlich, wwwroot-Host, Token" 404 "${AUTH[@]}" "http://$WWWHOST/admin/tool/ltqmetrics/metrics.php"
check "listeneronly: öffentlich, gefälschter Header LTQMETRICS_LISTENER" 404 -H "LTQMETRICS_LISTENER: 1" -H "Ltqmetrics-Listener: 1" "${AUTH[@]}" "http://$WWWHOST/admin/tool/ltqmetrics/metrics.php"
check "listeneronly: Listener, Service-Host, Token" 200 -H "Host: $SVC:$PORT" "${AUTH[@]}" "http://127.0.0.1:$PORT/admin/tool/ltqmetrics/metrics.php"
exit $FAILED
