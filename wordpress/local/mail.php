<?php
add_filter('pre_wp_mail', function ($result, $mail) {
    return (bool) file_put_contents('/tmp/deyaa-mail.log', wp_json_encode($mail) . PHP_EOL, FILE_APPEND | LOCK_EX);
}, 99, 2);
