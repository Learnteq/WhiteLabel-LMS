#!/usr/bin/env bash
# Wählt aus .github/moodle-matrix.txt die Jobs für die Stufe des Laufs.
#
# Eingaben (in der CI aus dem GitHub-Kontext gesetzt):
#   TIER           docs | quick | standard | full (aus resolve-tier.sh)
#   EVENT          github.event_name
#   REF            github.ref
#   CHANGED_FILES  optional, eine Datei pro Zeile (sonst git diff HEAD^1 HEAD)
#   MATRIX_FILE    Matrixdatei
#
# Umfang: Pull Requests und Pushes auf einen Branch prüfen nur betroffene Plugins. Betroffen ist ein Plugin, wenn
# sich Dateien unter moodle/<plugin>/ ändern, ab Stufe standard auch, wenn sich eines seiner Zusatz-Plugins ändert.
# Ändert sich die CI selbst oder eine Datei unter moodle/ außerhalb der bekannten Plugins, gelten alle als betroffen.
# Zeitplan, manueller Start und Tags prüfen immer alle Plugins.
#
# Kombinationen je Stufe:
#   quick     neuester Moodle-Zweig mit PostgreSQL, ohne Behat
#   standard  neuester Moodle-Zweig mit PostgreSQL (mit Behat) und mit MariaDB (ohne Behat)
#   full      alle Zeilen der Matrix, mit Behat
#
# Ausgabe: matrix=<JSON für strategy.matrix> und count=<Zahl der Jobs> nach $GITHUB_OUTPUT
set -euo pipefail

MATRIX_FILE=${MATRIX_FILE:-.github/moodle-matrix.txt}
TIER=${TIER:-standard}
EVENT=${EVENT:-}
REF=${REF:-}

changed_files() {
  if [[ -n ${CHANGED_FILES:-} ]]; then
    printf '%s\n' "$CHANGED_FILES"
  else
    # PR-Checkout ist der Merge-Commit, HEAD^1 ist der Stand des Zielbranches
    git diff --name-only HEAD^1 HEAD
  fi
}

rows=()
while IFS= read -r line || [[ -n $line ]]; do
  line=${line%%#*}
  line=${line%$'\r'}
  [[ -z ${line//[[:space:]]/} ]] && continue
  # "../devkit/..." is a plugin outside moodle/ that is tested but not shipped.
  if [[ ! $line =~ ^(\.\./)?[a-z0-9/]+\|MOODLE_[0-9]+_STABLE\|[0-9]+\.[0-9]+\|(pgsql|mariadb)\|[a-z0-9/\ ]*$ ]]; then
    echo "Ungültige Zeile in $MATRIX_FILE: $line" >&2
    exit 1
  fi
  rows+=("$line")
done <"$MATRIX_FILE"
if (( ${#rows[@]} == 0 )); then
  echo "Keine Einträge in $MATRIX_FILE" >&2
  exit 1
fi

newest=""
plugins=" "
for row in "${rows[@]}"; do
  IFS='|' read -r plugin branch _ <<<"$row"
  [[ $branch > $newest ]] && newest=$branch
  [[ $plugins == *" $plugin "* ]] || plugins+="$plugin "
done

# Ein Plugin ohne Zeile würde nie getestet, ohne dass ein Lauf scheitert. moodle/public ist ein Spiegel (OP-7.N20-02).
missing=""
while IFS= read -r file; do
  plugin=${file#moodle/}
  plugin=${plugin%/version.php}
  [[ $plugin == public/* || $plugin == */tests/* || $plugins == *" $plugin "* ]] || missing+=" $plugin"
done < <(git ls-files 'moodle/*/version.php')
if [[ -n $missing ]]; then
  echo "Plugins ohne Zeile in $MATRIX_FILE:$missing" >&2
  exit 1
fi

scope=all
changed=" "
matrixonly=""
if [[ $EVENT == pull_request || $EVENT == merge_group || ( $EVENT == push && $REF != refs/tags/* ) ]]; then
  if files=$(changed_files); then
    scope=changed
    while IFS= read -r file; do
      [[ -z $file ]] && continue
      [[ $file == devkit/* ]] && file="moodle/../$file"
      case $file in
        "$MATRIX_FILE") matrixonly=1 ;;
        # These do not change how a plugin is tested.
        .github/dependabot.yml|.github/semgrep-ausnahmen.tsv|.github/workflows/security.yml|.github/workflows/deploy.yml) ;;
        .github/*) scope=all; break ;;
        moodle/*)
          hit=""
          for plugin in $plugins; do
            if [[ $file == "moodle/$plugin/"* ]] && (( ${#plugin} > ${#hit} )); then hit=$plugin; fi
          done
          if [[ -n $hit ]]; then
            [[ $changed == *" $hit "* ]] || changed+="$hit "
          elif [[ $file != *.md ]]; then
            scope=all; break
          fi ;;
      esac
    done <<<"$files"
    # A change of the matrix alone, for example of a PHP version, would otherwise test nothing.
    if [[ -n $matrixonly && $changed == " " ]]; then scope=all; fi
  fi
fi

json=""
count=0
for row in "${rows[@]}"; do
  IFS='|' read -r plugin branch php database extra <<<"$row"
  if [[ $scope == changed ]]; then
    affected=no
    [[ $changed == *" $plugin "* ]] && affected=yes
    if [[ $TIER != quick ]]; then
      for dependency in $extra; do
        [[ $changed == *" $dependency "* ]] && affected=yes
      done
    fi
    [[ $affected == yes ]] || continue
  fi
  case $TIER in
    quick)
      [[ $branch == "$newest" && $database == pgsql ]] || continue
      behat=none ;;
    standard)
      [[ $branch == "$newest" ]] || continue
      if [[ $database == pgsql ]]; then behat=chrome; else behat=none; fi ;;
    full)
      behat=chrome ;;
    *)
      continue ;;
  esac
  json+="${json:+,}{\"plugin\":\"$plugin\",\"moodle-branch\":\"$branch\",\"php\":\"$php\",\"database\":\"$database\",\"extra\":\"$extra\",\"behat\":\"$behat\"}"
  count=$((count + 1))
done

out=${GITHUB_OUTPUT:-/dev/stdout}
{ echo "matrix={\"include\":[$json]}"; echo "count=$count"; } >>"$out"
if [[ -n ${GITHUB_STEP_SUMMARY:-} ]]; then
  echo "Moodle-Jobs: **$count** (Umfang: $scope)" >>"$GITHUB_STEP_SUMMARY"
fi
