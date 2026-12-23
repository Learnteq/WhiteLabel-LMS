#!/usr/bin/env bash
# Upgrade test (US-E29-007): installs the previous state of all plugins, then upgrades to the checked out state.
# Usage: upgrade-test.sh <repository> <from branch> <to branch> <pgsql|mariadb>, for example 501 and 503.
# Creates moodle, moodledata and other work directories in the current directory.
#
# "Previous" is the last release tag (v*, release candidates ignored) before HEAD. Without such a tag it is the
# state before the push (BEFORE) or else the first parent of HEAD, for a pull request the target branch.
set -euo pipefail

repo=$(cd "$1" && pwd)
from=$2 to=$3 db=$4
work=$PWD

fallback=HEAD^1
# A push can bring several commits; the all-zero id of a new branch is not a commit.
if git -C "$repo" cat-file -e "${BEFORE:-none}^{commit}" 2>/dev/null; then fallback=$BEFORE; fi
base=$(git -C "$repo" describe --tags --abbrev=0 --match 'v*' --exclude 'v*-*' HEAD^1 2>/dev/null ||
  git -C "$repo" rev-parse "$fallback")
echo "Upgrade: Plugins $base -> HEAD, Moodle $from -> $to, $db"

# Moodle core with the plugins of one commit: moodle_with_plugins <ref> <Moodle version> <directory>
moodle_with_plugins() {
  local ref=$1 branch=MOODLE_$2_STABLE dir=$3 version plugin
  git clone --quiet --depth 1 --branch "$branch" https://github.com/moodle/moodle.git "$dir"
  composer install --working-dir="$dir" --no-dev --no-interaction --no-progress --quiet
  git -C "$repo" ls-tree -r --name-only "$ref" -- moodle | grep '/version\.php$' >"$work/versions.txt"
  while IFS= read -r version; do
    plugin=${version#moodle/}
    plugin=${plugin%/version.php}
    # moodle/public is a mirror, tests may contain fixture plugins.
    [[ $plugin == public/* || $plugin == */tests/* ]] && continue
    mkdir -p "$dir/public/$plugin"
    git -C "$repo" archive "$ref:moodle/$plugin" | tar -x -C "$dir/public/$plugin"
  done <"$work/versions.txt"
}

port=5432 user=postgres
if [[ $db == mariadb ]]; then port=3306 user=root; fi

moodle_with_plugins "$base" "$from" moodle
mkdir moodledata
cat >moodle/config.php <<PHP
<?php
unset(\$CFG);
global \$CFG;
\$CFG = new stdClass();
\$CFG->dbtype = '$db';
\$CFG->dblibrary = 'native';
\$CFG->dbhost = '127.0.0.1';
\$CFG->dbname = 'moodle';
\$CFG->dbuser = '$user';
\$CFG->dbpass = '';
\$CFG->prefix = 'mdl_';
\$CFG->dboptions = ['dbport' => $port, 'dbcollation' => 'utf8mb4_unicode_ci'];
\$CFG->wwwroot = 'http://localhost';
\$CFG->dataroot = '$work/moodledata';
\$CFG->admin = 'admin';
require_once(__DIR__ . '/lib/setup.php');
PHP

php moodle/admin/cli/install_database.php --agree-license --adminpass="$(openssl rand -hex 16)" \
  --adminemail=ci@example.com --fullname=CI --shortname=ci
# Starter content that plugins create through adhoc tasks must exist before the upgrade.
php moodle/admin/cli/adhoc_task.php --execute | tee adhoc.log
# The command ends with 0 even if a task fails.
if grep -q 'Adhoc task failed' adhoc.log; then exit 1; fi

# Fresh core directory, so that no file of the previous state is left over.
moodle_with_plugins HEAD "$to" new
cp moodle/config.php new/config.php
mv moodle previous
mv new moodle

php moodle/admin/cli/upgrade.php --non-interactive
# Exit code 2 if anything is still pending.
php moodle/admin/cli/upgrade.php --is-pending
# Fails if the upgraded database differs from the install.xml files, for example after a missing upgrade step.
php moodle/admin/cli/check_database_schema.php
