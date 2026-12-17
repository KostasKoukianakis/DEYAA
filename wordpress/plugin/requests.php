<?php
defined('ABSPATH') || exit;

function deyaa_fail($message='Ελέγξτε τα στοιχεία της φόρμας.', $status=400) {
    return new WP_Error('deyaa_request',$message,['status'=>$status]);
}

function deyaa_challenge($token) {
    if (wp_get_environment_type()==='local') return $token==='local';
    if (!$token || !deyaa_secret_key()) return false;
    $result=wp_remote_post('https://www.google.com/recaptcha/api/siteverify',[
        'timeout'=>8,'body'=>['secret'=>deyaa_secret_key(),'response'=>$token]]);
    if (is_wp_error($result)) return false;
    $check=json_decode(wp_remote_retrieve_body($result),true);
    return !empty($check['success']) && ($check['hostname']??'')===wp_parse_url(home_url(),PHP_URL_HOST)
        && ($check['action']??'')==='contact_form' && ($check['score']??0)>=0.5;
}

function deyaa_photos($files) {
    if (!$files) return [];
    if (!is_array($files['tmp_name']) || count($files['tmp_name'])>3) return deyaa_fail();
    $photos=[];
    foreach ($files['tmp_name'] as $i=>$tmp) {
        if ($files['error'][$i]!==UPLOAD_ERR_OK || !is_uploaded_file($tmp) || filesize($tmp)>2097152) return deyaa_fail('Μέγιστο μέγεθος φωτογραφίας 2 MB.');
        $size=@getimagesize($tmp);
        if (!$size || !in_array($size['mime'],['image/png','image/jpeg','image/webp'],true) || $size[0]*$size[1]>16000000) return deyaa_fail('Μη έγκυρη φωτογραφία.');
        $image=wp_get_image_editor($tmp);
        if (is_wp_error($image)) return deyaa_fail();
        if (max($size[0],$size[1])>1600) $image->resize(1600,1600,false);
        $file=$image->save($tmp.'.webp','image/webp');
        if (is_wp_error($file)) return deyaa_fail();
        $bytes=file_get_contents($file['path']);
        wp_delete_file($file['path']);
        if (!$bytes || $file['mime-type']!=='image/webp') return deyaa_fail();
        $photos[]=base64_encode($bytes);
    }
    return $photos;
}
add_action('admin_post_deyaa_photo',function(){
    $id=absint($_GET['id']??0);
    check_admin_referer('photo_'.$id);
    if (!current_user_can('manage_options') || get_post_type($id)!=='deyaa_problem') wp_die('Δεν έχετε πρόσβαση.');
    $photo=get_post_meta($id,'_deyaa_photo')[absint($_GET['n']??0)]??'';
    if (!$photo) wp_die('Δεν βρέθηκε αρχείο.');
    nocache_headers();
    header('Content-Type: image/webp');
    header('X-Content-Type-Options: nosniff');
    echo base64_decode($photo,true);
    exit;
});

function deyaa_newsletter($kind,$req) {
    $ok=['accepted'=>true];
    if ($kind==='cancel') {
        $token=$req['token'];
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/',$token)) return deyaa_fail();
        $key='deyaa_cancel_'.hash('sha256',$token);
        $id=(int)get_transient($key);
        if (!$id || get_post_type($id)!=='deyaa_subscriber' || get_post_status($id)!=='private'
            || get_post_meta($id,'_deyaa_cancel',true)!==$key) return deyaa_fail('Ο σύνδεσμος έχει λήξει.');
        if (!wp_trash_post($id)) return deyaa_fail('Η διαγραφή απέτυχε.',500);
        delete_transient($key);
        delete_post_meta($id,'_deyaa_cancel');
        return $ok;
    }
    if ($kind==='verify') {
        $token=$req['token'];
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/',$token)) return deyaa_fail();
        $key='deyaa_verify_'.hash('sha256',$token);
        $id=(int)get_transient($key);
        if (!$id || get_post_type($id)!=='deyaa_subscriber' || get_post_status($id)!=='private' || get_post_meta($id,'_deyaa_token',true)!==$key) return deyaa_fail('Ο σύνδεσμος έχει λήξει.');
        update_post_meta($id,'_deyaa_data',['status'=>'Επιβεβαιωμένη','date'=>current_time('mysql')]);
        delete_transient($key);
        delete_post_meta($id,'_deyaa_token');
        return $ok;
    }
    $email=$req['email'];
    if (!is_string($email) || !is_email($email) || ($kind==='subscribe' && $req['consent']!=='yes')) return deyaa_fail();
    $slug=hash('sha256',strtolower($email));
    $post=get_page_by_path($slug,OBJECT,'deyaa_subscriber');
    if ($post && $post->post_status!=='private') $post=null;
    if ($kind==='unsubscribe') {
        if (!$post || get_post_meta($post->ID,'_deyaa_token',true) || get_transient('deyaa_stop_'.$slug)) return $ok;
        $token=bin2hex(random_bytes(32));
        $key='deyaa_cancel_'.hash('sha256',$token);
        set_transient($key,$post->ID,DAY_IN_SECONDS);
        update_post_meta($post->ID,'_deyaa_cancel',$key);
        $url=home_url('/verify-email?cancel='.$token);
        if (!wp_mail($email,'ΔΕΥΑΑ — Διακοπή ενημερώσεων',"Για να σταματήσετε τις ενημερώσεις επιβεβαιώστε εντός 24 ωρών\n".$url))
            return deyaa_fail('Αποτυχία αποστολής.',503);
        set_transient('deyaa_stop_'.$slug,1,MINUTE_IN_SECONDS);
        return $ok;
    }
    if ($post && !get_post_meta($post->ID,'_deyaa_token',true)) return $ok;
    if ($post && get_transient('deyaa_wait_'.$slug)) return $ok;
    $id=$post ? $post->ID : wp_insert_post(['post_type'=>'deyaa_subscriber','post_title'=>$email,'post_name'=>$slug,'post_status'=>'private'],true);
    if (!$id || is_wp_error($id)) return deyaa_fail('Αποτυχία εγγραφής.',500);
    $token=bin2hex(random_bytes(32));
    $key='deyaa_verify_'.hash('sha256',$token);
    update_post_meta($id,'_deyaa_token',$key);
    update_post_meta($id,'_deyaa_data',['status'=>'Σε αναμονή','date'=>current_time('mysql')]);
    set_transient($key,$id,DAY_IN_SECONDS);
    if (!wp_mail($email,'ΔΕΥΑΑ — Επιβεβαίωση εγγραφής', "Για επιβεβαίωση εντός 24 ωρών ανοίξτε τον σύνδεσμο\n".home_url('/verify-email?token='.$token))) return deyaa_fail('Αποτυχία αποστολής.',503);
    set_transient('deyaa_wait_'.$slug,1,MINUTE_IN_SECONDS);
    return $ok;
}

function deyaa_submit($kind,$req) {
    $limit='deyaa_limit_'.hash_hmac('sha256',$kind.($_SERVER['REMOTE_ADDR']??''),wp_salt());
    $count=(int)get_transient($limit);
    if ($count>=10) return deyaa_fail('Δοκιμάστε ξανά σε ένα λεπτό.',429);
    set_transient($limit,$count+1,60);
    if (in_array($kind,['verify','cancel'],true)) return deyaa_newsletter($kind,$req);
    if (!is_string($req['captchaToken']) || !deyaa_challenge($req['captchaToken'])) return deyaa_fail('Απαιτείται νέα επαλήθευση.',403);
    if (in_array($kind,['subscribe','unsubscribe'],true)) return deyaa_newsletter($kind,$req);
    if ($kind==='contact' && $req['consent']!=='yes') return deyaa_fail();
    $problem=$kind==='problem';
    $required=$problem?['name','contact_phone','title','description','priority']:['first_name','last_name','email','phone','topic','message'];
    $optional=$problem?['location','contact_email','category','latitude','longitude']:['supply_number','address'];
    $data=['status'=>'new'];
    foreach (array_merge($required,$optional) as $key) {
        $value=$req[$key]??'';
        if (!is_string($value) || strlen($value)>12000) return deyaa_fail();
        $data[$key]=sanitize_textarea_field($value);
        if (in_array($key,$required,true) && $data[$key]==='') return deyaa_fail();
    }
    $email=$data['email']??$data['contact_email'];
    if ($email && !is_email($email)) return deyaa_fail();
    if (!preg_match('/^[0-9]{8,15}$/',preg_replace('/[+ ().-]/','',$data['phone']??$data['contact_phone']))) return deyaa_fail();
    if ($problem) {
        if ($data['latitude']==='' && $data['longitude']==='') {
            if (mb_strlen($data['location'])<5) return deyaa_fail();
        } else {
            foreach (['latitude'=>90,'longitude'=>180] as $axis=>$max)
                if (!is_numeric($data[$axis]) || abs((float)$data[$axis])>$max) return deyaa_fail();
        }
        if (!in_array($data['priority'],['low','medium','high','critical'],true)) return deyaa_fail();
    } elseif (!in_array($data['topic'],['water_supply','sewerage','billing','connection','network_damage','general'],true)) return deyaa_fail();
    $photos=$problem?deyaa_photos($req->get_file_params()['photos']??[]):[];
    if (is_wp_error($photos)) return $photos;
    $ref=bin2hex(random_bytes(8));
    $id=wp_insert_post(['post_type'=>'deyaa_'.$kind,'post_status'=>'private','post_title'=>strtoupper(substr($ref,0,8)).' · '.($data['title']??$data['topic'])],true);
    if (is_wp_error($id) || !$id) return deyaa_fail('Δεν έγινε αποθήκευση.',500);
    $saved=add_post_meta($id,'_deyaa_data',wp_slash($data),true);
    foreach ($photos as $photo) $saved=$saved && add_post_meta($id,'_deyaa_photo',$photo);
    if (!$saved) {
        wp_delete_post($id,true);
        return deyaa_fail('Δεν έγινε αποθήκευση.',500);
    }
    wp_mail(get_option('admin_email'),'ΔΕΥΑΑ — Νέο αίτημα',admin_url('post.php?post='.$id.'&action=edit'));
    return ['id'=>$ref];
}
