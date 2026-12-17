<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/bootstrap.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
wp_set_current_user(1);
$err=activate_plugin('deyaa/deyaa.php');
if (is_wp_error($err)) throw new Exception($err->get_error_message());
switch_theme('deyaa-react');
update_option('deyaa_page_map',[36=>'/',27=>'/announcements',38=>'/e-services',40=>'/contact']);
update_option('page_on_front',36);
update_option('page_for_posts',27);
update_option('show_on_front','page');
flush_rewrite_rules();
echo get_template();
