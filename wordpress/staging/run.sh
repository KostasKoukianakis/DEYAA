#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
if [ ! -f staging/.env ]; then
  (umask 077; printf 'DB_PASSWORD=%s\nADMIN_PASSWORD=%s\nDEYAA_RECAPTCHA_SECRET=\n' "$(openssl rand -hex 20)" "$(openssl rand -hex 16)" > staging/.env)
fi
stage_compose() {
  docker compose -p deyaa-staging --env-file staging/.env -f compose.yaml -f staging/compose.yaml "$@"
}
if [ "$#" -gt 0 ]; then stage_compose "$@"; exit; fi
test -s local/posts.json && test -s local/pages.json || exit 1
python3 - <<'PY'
from pathlib import Path
from zipfile import ZipFile
from tempfile import TemporaryDirectory
import shutil
dest=Path("staging/release")
with TemporaryDirectory(dir="staging") as tmp:
    for name in ("deyaa","deyaa-react"):
        with ZipFile("packages/"+name+".zip") as z:
            if z.testzip(): raise ValueError(name)
            z.extractall(tmp)
    for f in ("deyaa/deyaa.php","deyaa-react/app/.vite/manifest.json"):
        assert (Path(tmp)/f).is_file()
    if dest.exists(): shutil.rmtree(dest)
    Path(tmp).rename(dest)
PY
stage_compose up -d --no-recreate --wait db
stage_compose up -d --force-recreate --no-deps wp
tries=0
until stage_compose exec -T wp test -s /var/www/html/wp-config.php; do
  tries=$((tries+1))
  [ "$tries" -lt 60 ] || exit 1
  sleep 1
done
sed -n 's/^ADMIN_PASSWORD=//p' staging/.env | stage_compose exec -T -u www-data wp php /opt/deyaa/install.php
stage_compose exec -T -u www-data wp php /opt/deyaa/import.php
stage_compose exec -T -u www-data wp php /opt/deyaa/activate.php
