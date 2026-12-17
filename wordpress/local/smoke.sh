#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
base=http://127.0.0.1:8181
for path in / /announcements /announcements/171 /services /about /e-services /e-services/bill-calculator /e-services/meter-reading /e-services/payment /e-services/problem-reporting /tenders /contact /privacy; do
  curl -fsS "$base$path" | grep -q 'id="root"' || { echo "Missing app on $path"; exit 1; }
done
for resource in documents tenders; do
  curl -fsS "$base/index.php?rest_route=/deyaa/v1/$resource" | grep -q '^\['
done
test "$(curl -sS -X POST -o /dev/null -w '%{http_code}' "$base/index.php?rest_route=/deyaa/v1/contact")" = 403
docker compose exec -T wp sh -ec 'for file in wp-content/plugins/deyaa/*.php wp-content/themes/deyaa-react/*.php /opt/deyaa/*.php; do php -l "$file"; done'
