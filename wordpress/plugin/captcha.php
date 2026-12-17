<?php
defined('ABSPATH') || exit;

function deyaa_secret_key() {
    if (defined('DEYAA_RECAPTCHA_SECRET')) return DEYAA_RECAPTCHA_SECRET;
    $raw=base64_decode(get_option('deyaa_captcha_encrypted',''),true);
    if (!$raw || strlen($raw)<29 || !function_exists('openssl_decrypt')) return '';
    return openssl_decrypt(substr($raw,28),'aes-256-gcm',wp_hash('deyaa-captcha','auth'),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16)) ?: '';
}

add_action('admin_menu',function(){
    add_submenu_page('deyaa','reCAPTCHA','reCAPTCHA','manage_options','deyaa-captcha',function(){
        if (!current_user_can('manage_options')) wp_die('Δεν έχετε πρόσβαση.');
        echo '<div class="wrap"><h1>Google reCAPTCHA v3</h1>';
        if (!empty($_POST['deyaa_import'])) {
            check_admin_referer('deyaa_import');
            if (defined('DEYAA_RECAPTCHA_SECRET') || !is_ssl() || !function_exists('openssl_encrypt')) wp_die('Η εισαγωγή δεν είναι διαθέσιμη.');
            $file=$_FILES['secret']??[];
            if (($file['error']??1)!==0 || !is_uploaded_file($file['tmp_name']) || $file['size']>128) wp_die('Μη έγκυρο αρχείο.');
            $secret=trim(file_get_contents($file['tmp_name']));
            if (!preg_match('/^[a-zA-Z0-9_-]{30,100}$/D',$secret)) wp_die('Μη έγκυρο κλειδί.');
            $iv=random_bytes(12);
            $cipher=openssl_encrypt($secret,'aes-256-gcm',wp_hash('deyaa-captcha','auth'),OPENSSL_RAW_DATA,$iv,$tag);
            if (!$cipher) wp_die('Αποτυχία κρυπτογράφησης.');
            update_option('deyaa_captcha_encrypted',base64_encode($iv.$tag.$cipher),false);
            if (!hash_equals($secret,deyaa_secret_key())) wp_die('Αποτυχία αποθήκευσης.');
            echo '<p>Η εισαγωγή ολοκληρώθηκε.</p>';
        }
        echo deyaa_secret_key()?'<p>Το κλειδί είναι ρυθμισμένο.</p>':'<p>Λείπει το κλειδί.</p>';
        if (!defined('DEYAA_RECAPTCHA_SECRET') && is_ssl()) {
            echo '<form method="post" enctype="multipart/form-data">';
            wp_nonce_field('deyaa_import');
            echo '<label>Αρχείο κειμένου μόνο με το Secret Key <input required type="file" name="secret" accept=".txt"></label>';
            submit_button('Εισαγωγή κλειδιού','primary','deyaa_import');
            echo '</form>';
        }
        echo '</div>';
    });
});
