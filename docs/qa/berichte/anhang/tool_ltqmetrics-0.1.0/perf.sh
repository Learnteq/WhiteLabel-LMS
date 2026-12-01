#!/bin/bash
# Performance-Messung tool_ltqmetrics 0.1.0: Antwortzeit des Endpunkts mit leerem und gefülltem Cache.
#
# Aufruf: perf.sh <moodle-wurzel> <wwwroot-url> <konten> <adhoc-aufgaben> [n-kalt] [n-warm]
# Beispiel: perf.sh /var/www/moodle http://localhost:8053 1000000 50000 20 100
# Legt Testdaten an (perf-data.php), misst mit curl, entfernt die Testdaten wieder und stellt die Einstellungen von
# tool_ltqmetrics wieder her (auch bei Abbruch). Nur auf Test-Websites verwenden.
set -u
ROOT=${1:?}; URL=${2:?}; ACCOUNTS=${3:?}; TASKS=${4:?}; NCOLD=${5:-20}; NWARM=${6:-100}
HERE=$(cd "$(dirname "$0")" && pwd)
DATA="php $HERE/perf-data.php $ROOT"
CFG="php $ROOT/admin/cli/cfg.php --component=tool_ltqmetrics"
TOKEN="qa-perf-$(head -c 12 /dev/urandom | od -An -tx1 | tr -d ' \n')"
TOKENFILE=$(mktemp)
declare -A OLD
for name in enabled tokenfile listeneronly allowedips; do OLD[$name]=$($CFG --name=$name 2>/dev/null); done
cleanup() {
  $DATA remove >/dev/null
  for name in enabled tokenfile listeneronly allowedips; do
    if [ -z "${OLD[$name]}" ]; then $CFG --name=$name --unset >/dev/null; else $CFG --name=$name --set="${OLD[$name]}" >/dev/null; fi
  done
  php "$ROOT/admin/cli/purge_caches.php" >/dev/null
  rm -f "$TOKENFILE"
}
trap cleanup EXIT
echo "$TOKEN" > "$TOKENFILE"; chmod 644 "$TOKENFILE"
$CFG --name=enabled --set=1 >/dev/null
$CFG --name=tokenfile --set="$TOKENFILE" >/dev/null
$CFG --name=listeneronly --set=0 >/dev/null
$CFG --name=allowedips --unset >/dev/null
php "$ROOT/admin/cli/purge_caches.php" >/dev/null
$DATA create "$ACCOUNTS" "$TASKS"
ENDPOINT="$URL/admin/tool/ltqmetrics/metrics.php"
curl -s -o /dev/null -H "Authorization: Bearer $TOKEN" "$ENDPOINT"
stats() { sort -n | awk '{a[NR]=$1} END {p50=a[int((NR+1)*0.5)]; i=int(NR*0.95+0.999); if (i>NR) i=NR; printf "p50 %.0f ms, p95 %.0f ms, max %.0f ms (n=%d)\n", p50*1000, a[i]*1000, a[NR]*1000, NR}'; }
echo -n "kalt: "
for i in $(seq 1 "$NCOLD"); do
  $DATA purge >/dev/null
  curl -s -o /dev/null -w '%{time_total}\n' -H "Authorization: Bearer $TOKEN" "$ENDPOINT"
done | stats
echo -n "warm: "
curl -s -o /dev/null -H "Authorization: Bearer $TOKEN" "$ENDPOINT"
for i in $(seq 1 "$NWARM"); do
  curl -s -o /dev/null -w '%{time_total}\n' -H "Authorization: Bearer $TOKEN" "$ENDPOINT"
done | stats
$DATA purge >/dev/null
curl -s -H "Authorization: Bearer $TOKEN" "$ENDPOINT" | grep -E '^ltq_metrics_collector_duration_seconds\{collector="(users|adhoc|plugins)"\}'
$DATA explain
