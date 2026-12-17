<?php
defined('ABSPATH') || exit;
add_action('admin_menu',function(){
    add_menu_page('ΔΕΥΑΑ','ΔΕΥΑΑ','edit_pages','deyaa','deyaa_settings','dashicons-admin-site-alt3',4);
    add_submenu_page('deyaa','Περιεχόμενο','Περιεχόμενο','edit_pages','deyaa','deyaa_settings');
    add_submenu_page('deyaa','SEO','SEO','edit_pages','deyaa-seo','deyaa_seo_settings');
},8);
add_action('admin_enqueue_scripts',function(){
    $screen=get_current_screen();
    if ($screen->id!=='toplevel_page_deyaa' && !in_array($screen->post_type,['deyaa_document','deyaa_tender'],true)) return;
    wp_enqueue_media();
    wp_enqueue_script('deyaa-editor',plugins_url('editor.js',__FILE__),[],false,true);
});
function deyaa_settings(){
    if (!current_user_can('edit_pages')) wp_die('Δεν έχετε πρόσβαση.');
    $catalog=get_template_directory().'/app/fields.json';
    if (!is_readable($catalog)) { echo '<p>Απαιτείται το θέμα DEYAA React με το build του.</p>';return; }
    $fields=json_decode(file_get_contents($catalog),true);
    $groups=array_unique(array_column($fields,'group'));
    sort($groups);
    $group=sanitize_text_field(wp_unslash($_GET['section']??'Αρχική'));
    $lang=($_GET['locale_code']??'')==='en'?'en':'el';
    $option=$lang==='en'?'deyaa_content_en':'deyaa_content';
    $stored=get_option($option,[]);
    if (isset($_POST['deyaa_fields'])) {
        check_admin_referer('deyaa_save_'.$group.$lang);
        foreach (wp_unslash($_POST['deyaa_fields']) as $key=>$value) {
            if (!isset($fields[$key]) || $fields[$key]['group']!==$group || !is_string($value)) continue;
            $type=$fields[$key]['type'];
            $value=sanitize_textarea_field($value);
            if ($value==='') { unset($stored[$key]);continue; }
            if ($type==='path' && (!preg_match('~^/(?!/)~',$value) || str_contains($value,chr(92)))) continue;
            if ($type==='url') $value=esc_url_raw($value,['https','mailto','tel']);
            if ($type==='image') {
                $value=esc_url_raw($value,['https','http']);
                if (!preg_match('~\.webp$~i',$value)) continue;
            }
            if ($value) $stored[$key]=$value;
        }
        update_option($option,$stored,false);
        echo '<div class="notice notice-success"><p>Η αποθήκευση ολοκληρώθηκε.</p></div>';
    }
    echo '<div class="wrap"><h1>ΔΕΥΑΑ · Περιεχόμενο</h1><p>Συμπληρώστε μόνο ό,τι αλλάζει. Αδειάστε το πεδίο για επαναφορά. Οι εικόνες πρέπει να είναι WebP.</p>';
    foreach (['el'=>'Ελληνικά','en'=>'English'] as $code=>$name)
        echo '<a class="button '.($lang===$code?'button-primary':'').'" href="'.esc_url(add_query_arg('locale_code',$code)).'">'.esc_html($name).'</a> ';
    echo '<nav class="nav-tab-wrapper">';
    foreach ($groups as $g) echo '<a class="nav-tab '.($group===$g?'nav-tab-active':'').'" href="'.esc_url(add_query_arg('section',rawurlencode($g))).'">'.esc_html($g).'</a>';
    echo '</nav><form method="post"><p><input type="search" class="regular-text" id="deyaa-search" placeholder="Αναζήτηση σε αυτή την ενότητα"></p>';
    wp_nonce_field('deyaa_save_'.$group.$lang);
    submit_button('Αποθήκευση');
    $items=[];
    foreach ($fields as $key=>$field) if ($field['group']===$group) $items[$field['source']][$key]=$field;
    ksort($items);
    foreach ($items as $source=>$list) {
        echo '<details style="padding:16px;background:white;margin:8px 0"><summary style="cursor:pointer;font-size:16px">'.esc_html(wp_trim_words(reset($list)['value'],8).' · '.count($list).' πεδία').'</summary>';
        foreach ($list as $key=>$field) {
            echo '<div class="deyaa-row" style="max-width:900px;margin:18px 0"><label>'.esc_html($field['value']).'<br><textarea class="large-text" name="deyaa_fields['.esc_attr($key).']" rows="2">'.esc_textarea($stored[$key]??'').'</textarea></label>';
            if ($field['type']==='image') echo '<button type="button" class="button deyaa-media">Επιλογή εικόνας WebP</button>';
            echo '</div>';
        }
        echo '</details>';
    }
    submit_button('Αποθήκευση');
    echo '</form></div>';
}
function deyaa_seo_settings(){
    if (!current_user_can('edit_pages') || !function_exists('deyaa_routes')) return;
    $seo=get_option('deyaa_seo',[]);
    if (isset($_POST['seo'])) {
        check_admin_referer('deyaa_seo');
        foreach (deyaa_routes() as $path=>$label) {
            $row=wp_unslash($_POST['seo'][$path]??[]);
            $seo[$path]=['title'=>sanitize_text_field($row['title']??''),'description'=>sanitize_text_field($row['description']??'')];
        }
        update_option('deyaa_seo',$seo);
    }
    echo '<div class="wrap"><h1>SEO</h1><form method="post">';
    wp_nonce_field('deyaa_seo');
    foreach (deyaa_routes() as $path=>$label) {
        echo '<h2>'.esc_html($label).'</h2>';
        foreach (['title'=>'Τίτλος','description'=>'Περιγραφή'] as $key=>$name)
            echo '<label>'.$name.' <input class="regular-text" name="seo['.esc_attr($path).']['.$key.']" value="'.esc_attr($seo[$path][$key]??'').'"></label> ';
    }
    submit_button();
    echo '</form></div>';
}
function deyaa_meta_fields($type) {
    return match ($type) {
        'deyaa_document'=>['file'=>'Αρχείο','category'=>'Κατηγορία'],
        'deyaa_tender'=>['file'=>'Προκήρυξη','docs'=>'Τεύχη','deadline'=>'Προθεσμία','budget'=>'Προϋπολογισμός','status'=>'Κατάσταση'],
        'deyaa_contact','deyaa_problem'=>['status'=>'Κατάσταση'],
        default=>[]
    };
}
add_action('add_meta_boxes',function($type){
    if (!str_starts_with($type,'deyaa_')) return;
    add_meta_box('deyaa_details','Στοιχεία',function($post){
        $data=get_post_meta($post->ID,'_deyaa_data',true) ?: [];
        wp_nonce_field('deyaa_meta_'.$post->ID,'deyaa_nonce');
        $fields=deyaa_meta_fields($post->post_type);
        foreach (array_diff_key($data,$fields) as $key=>$value)
            echo '<p><b>'.esc_html($key).'</b> '.nl2br(esc_html($value)).'</p>';
        foreach (get_post_meta($post->ID,'_deyaa_photo') as $i=>$photo) {
            $url=wp_nonce_url(admin_url('admin-post.php?action=deyaa_photo&id='.$post->ID.'&n='.$i),'photo_'.$post->ID);
            echo '<a href="'.esc_url($url).'">Φωτογραφία '.($i+1).'</a> ';
        }
        foreach ($fields as $key=>$label) {
            echo '<p class="deyaa-row"><label>'.esc_html($label).' ';
            if ($key==='status') {
                $choices=$post->post_type==='deyaa_tender'?['current'=>'Κανονική','cancelled'=>'Ακυρωμένη']:['new'=>'Νέο','open'=>'Σε εξέλιξη','closed'=>'Ολοκληρωμένο'];
                echo '<select name="deyaa[status]">';
                foreach ($choices as $k=>$v) echo '<option value="'.$k.'" '.selected($data[$key]??'',$k,false).'>'.$v.'</option>';
                echo '</select>';
            } else {
                echo '<input class="large-text" type="'.($key==='deadline'?'date':'text').'" name="deyaa['.$key.']" value="'.esc_attr($data[$key]??'').'">';
            }
            echo '</label>';
            if (in_array($key,['file','docs'])) echo '<button class="button deyaa-media" type="button">Βιβλιοθήκη πολυμέσων</button>';
            echo '</p>';
        }
    },$type);
});
add_action('save_post',function($id){
    if (!isset($_POST['deyaa_nonce'],$_POST['deyaa']) || !wp_verify_nonce($_POST['deyaa_nonce'],'deyaa_meta_'.$id) || !current_user_can('edit_post',$id)) return;
    $data=get_post_meta($id,'_deyaa_data',true) ?: [];
    foreach (deyaa_meta_fields(get_post_type($id)) as $key=>$label) {
        $raw=wp_unslash($_POST['deyaa'][$key]??'');
        $data[$key]=in_array($key,['file','docs'])?esc_url_raw($raw,['https','http']):sanitize_text_field($raw);
    }
    update_post_meta($id,'_deyaa_data',wp_slash($data));
});

add_action('admin_menu',function(){
    add_submenu_page('deyaa','Τιμολόγιο','Τιμολόγιο','manage_options','deyaa-rates','deyaa_rates');
    add_submenu_page('deyaa','Στατιστικά','Στατιστικά','manage_options','deyaa-stats',function(){
        echo '<div class="wrap"><h1>Προβολές με συγκατάθεση · '.esc_html(wp_date('Y-m')).'</h1>';
        foreach (get_option('deyaa_stats_'.wp_date('Ym'),[]) as $page=>$views)
            echo '<p>'.esc_html($page).' · '.intval($views).'</p>';
        echo '</div>';
    });
},10);
function deyaa_rates(){
    if (!current_user_can('manage_options')) return;
    $defaults=['fixed'=>15,'water'=>0.45,'sewer'=>0.30,'residential'=>1,'commercial'=>1.5,'industrial'=>2,'agricultural'=>0.8];
    $labels=['Πάγιο ανά τρίμηνο (€)','Ύδρευση ανά m³ (€)','Αποχέτευση ανά m³ (€)','Οικιακή χρήση','Επαγγελματική χρήση','Βιομηχανική χρήση','Γεωργική χρήση'];
    $values=get_option('deyaa_rates',[])+$defaults;
    if (isset($_POST['rates'])) {
        check_admin_referer('deyaa_rates');
        foreach ($defaults as $key=>$default) {
            $number=$_POST['rates'][$key]??'';
            if (!is_numeric($number) || $number<0 || $number>10000) wp_die('Μη έγκυρη τιμή.');
            $values[$key]=(float)$number;
        }
        update_option('deyaa_rates',$values);
    }
    echo '<div class="wrap"><h1>Ενδεικτικός υπολογισμός λογαριασμού</h1><p>Οι συντελεστές χρήσης εφαρμόζονται στην ύδρευση και στην αποχέτευση. Απαιτείται έλεγχος τιμών πριν τη δημοσίευση.</p><form method="post">';
    wp_nonce_field('deyaa_rates');
    foreach (array_keys($defaults) as $i=>$key)
        echo '<p><label>'.$labels[$i].' <input required type="number" min="0" max="10000" step="0.0001" name="rates['.$key.']" value="'.esc_attr($values[$key]).'"></label></p>';
    submit_button();
    echo '</form></div>';
}
add_action('rest_api_init',function(){
    register_rest_route('deyaa/v1','/view',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($req){
        $path=$req['path'];
        if (!is_string($path) || !function_exists('deyaa_routes') || $req['consent']!=='yes') return deyaa_fail();
        if (preg_match('~^/announcements/[0-9]+$~',$path)) $path='/announcements/*';
        if (!isset(deyaa_routes()[$path]) && $path!=='/announcements/*') return deyaa_fail();
        $option='deyaa_stats_'.wp_date('Ym');
        $stats=get_option($option,[]);
        $stats[$path]=($stats[$path]??0)+1;
        update_option($option,$stats,false);
        return ['accepted'=>true];
    }]);
});

function deyaa_home_sections(){
    $sections=['section-02'=>'Βιωσιμότητα','section-03'=>'Υπηρεσίες','section-04'=>'Νέα','section-05'=>'Επικοινωνία'];
    if (isset($_POST['save_home'])) {
        check_admin_referer('deyaa_home');
        $hidden=array_diff(array_keys($sections),array_keys($_POST['visible']??[]));
        update_option('deyaa_hidden',array_values($hidden));
        echo '<div class="notice notice-success"><p>Η αρχική ενημερώθηκε.</p></div>';
    }
    $hidden=get_option('deyaa_hidden',[]);
    echo '<div class="wrap"><h1>Ενότητες αρχικής</h1><p>Επιλέξτε ποιες ενότητες θα εμφανίζονται στην αρχική και στην πλοήγησή της.</p><form method="post">';
    wp_nonce_field('deyaa_home');
    foreach ($sections as $id=>$title)
        echo '<p><label><input type="checkbox" name="visible['.$id.']" '.checked(!in_array($id,$hidden,true),true,false).'> '.$title.'</label></p>';
    submit_button('Αποθήκευση','primary','save_home');
    echo '</form></div>';
}
add_action('admin_menu',function(){
    add_submenu_page('deyaa','Ενότητες αρχικής','Ενότητες αρχικής','edit_pages','deyaa-home','deyaa_home_sections');
});
