<?php
if (PHP_SAPI!=='cli') exit;
$stage=getenv('DEYAA_STAGE')==='1';
$host=$stage?'127.0.0.1:8282':'127.0.0.1:8181';
$_SERVER['HTTP_HOST']=$host;
$_SERVER['REQUEST_URI']='/';
require '/var/www/html/wp-load.php';
if (wp_get_environment_type()!==($stage?'staging':'local')) exit(1);
if (is_blog_installed() && home_url()!=='http://'.$host) exit(1);
