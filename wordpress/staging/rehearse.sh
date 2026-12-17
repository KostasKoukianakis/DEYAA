#!/bin/sh
# Run only against the private Mac staging installation.
set -eu
cd "$(dirname "$0")/.."
set_links() {
  staging/run.sh exec -T -u www-data wp php -r '
    require "/opt/deyaa/bootstrap.php";
    if (!$stage || home_url()!=="http://127.0.0.1:8282" || get_option("blog_public")) exit(1);
    require_once ABSPATH."wp-admin/includes/misc.php";
    require_once ABSPATH."wp-admin/includes/file.php";
    global $wp_rewrite;
    $wp_rewrite->set_permalink_structure($argv[1]);
    flush_rewrite_rules(true);
    if (get_option("permalink_structure")!==$argv[1]) exit(2);
  ' -- "$1"
}
original=$(staging/run.sh exec -T -u www-data wp php -r 'require "/opt/deyaa/bootstrap.php"; echo get_option("permalink_structure");')
test "$original" = '/%postname%/' || exit 1
trap 'set_links "$original"' EXIT
set_links ''
base=http://127.0.0.1:8282
echo "Plain links /contact HTTP $(curl -sS -o /dev/null -w '%{http_code}' "$base/contact")"
set_links "$original"
trap - EXIT
for pair in '36 /' '27 /announcements' '38 /e-services' '40 /contact'; do
  set -- $pair
  curl -fsSL "$base/?page_id=$1" | grep -q "rel=\"canonical\" href=\"$base$2\""
done
test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/announcements/999999999")" = 404
echo 'Legacy pages and missing article OK'
staging/check.sh
