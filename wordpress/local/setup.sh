#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
umask 077
if [ ! -f .env ]; then
  printf 'DB_PASSWORD=%s\nADMIN_PASSWORD=%s\n' "$(openssl rand -hex 20)" "$(openssl rand -hex 16)" > .env
fi
test -s theme/app/.vite/manifest.json || { echo "Run npm run build:wp first"; exit 1; }
docker compose up -d
tries=0
until docker compose exec -T wp test -s /var/www/html/wp-config.php; do
  tries=$((tries+1))
  [ "$tries" -lt 60 ] || exit 1
  sleep 1
done
sed -n 's/^ADMIN_PASSWORD=//p' .env | docker compose exec -T -u www-data wp php /opt/deyaa/install.php
if [ ! -s local/posts.json ] || [ ! -s local/pages.json ]; then
  for resource in posts pages; do
    curl -fsS "https://www.deyaa.gr/index.php?rest_route=/wp/v2/$resource&per_page=100&_fields=id,title,date,content,slug" -o "local/$resource.json"
  done
fi
docker compose exec -T -u www-data wp php /opt/deyaa/import.php
docker compose exec -T -u www-data wp php /opt/deyaa/activate.php
printf '\nhttp://127.0.0.1:8181/\n'
