<?php
if (PHP_SAPI !== 'cli') exit;
define('WP_INSTALLING',true);
require __DIR__.'/bootstrap.php';
require_once ABSPATH.'wp-admin/includes/upgrade.php';
if (!is_blog_installed()) {
    $password = trim(stream_get_contents(STDIN));
    if (strlen($password)<16) exit(1);
    wp_install('ΔΕΥΑ Αποκορώνου', 'localadmin', 'admin@example.invalid', false, '', $password);
    update_option('timezone_string','Europe/Athens');
    update_option('blog_public','0');
    update_option('permalink_structure','/%postname%/');
    wp_delete_post(1,true);
}
