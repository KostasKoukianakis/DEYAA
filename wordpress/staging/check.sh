#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
base=http://127.0.0.1:8282
staging/run.sh exec -T -u www-data wp php -r '
require "/opt/deyaa/bootstrap.php";
if (!$stage || get_option("blog_public") || !has_filter("pre_wp_mail")) exit(1);
echo "Staging isolated, email intercepted. reCAPTCHA secret: ",defined("DEYAA_RECAPTCHA_SECRET")?"set":"missing",PHP_EOL;
'
for route in / /announcements /announcements/171 /about /services /e-services /e-services/payment /e-services/problem-reporting /e-services/meter-reading /e-services/bill-calculator /privacy /contact /tenders; do
  html=$(curl -fsS "$base$route")
  echo "$html" | grep -q '"local":false'
  echo "$html" | grep -q 'id="root"'
done
for resource in contact problem subscribe; do
  test "$(curl -sS -d captchaToken=local -o /dev/null -w '%{http_code}' "$base/index.php?rest_route=/deyaa/v1/$resource")" = 403
done
echo "13 routes OK. Local tokens rejected."
