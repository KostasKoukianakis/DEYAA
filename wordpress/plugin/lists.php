<?php
defined('ABSPATH') || exit;

add_action('admin_menu',function(){
    $hook=add_submenu_page('deyaa','Λίστες','Λίστες','edit_pages','deyaa-lists','deyaa_lists');
    add_action('load-'.$hook,function(){
        wp_enqueue_media();
        wp_enqueue_script('deyaa-editor',plugins_url('editor.js',__FILE__),[],filemtime(__DIR__.'/editor.js'),true);
    });
});

function deyaa_lists(){
    if (!current_user_can('edit_pages')) return;
    $path=get_template_directory().'/lists.json';
    if (!is_readable($path)) wp_die('Απαιτείται το θέμα DEYAA React.');
    $defaults=json_decode(file_get_contents($path),true);
    $groups=[
        'boardMembers'=>['Διοίκηση',['name','role','position','hoverDetail','image']],
        'orgDepartments'=>['Οργανωτική δομή',['title','description']],
        'aboutTimelineMilestones'=>['Ιστορία',['year','title','description','chapter','chapterBackgroundImage']],
        'waterFaq'=>['Ερωτήσεις ύδρευσης',['title','description']],
        'sewerageFaq'=>['Ερωτήσεις αποχέτευσης',['title','description']],
        'documentsFaq'=>['Ερωτήσεις εντύπων',['title','description']],
        'primaryLinks'=>['Βασικό μενού',['name','href']],
        'faultPhones'=>['Τηλέφωνα',['label','display','detail']],
    ];
    $labels=['name'=>'Όνομα','role'=>'Ρόλος','position'=>'Ιδιότητα','hoverDetail'=>'Περιγραφή','image'=>'Φωτογραφία WebP',
        'title'=>'Τίτλος','description'=>'Περιγραφή','year'=>'Χρονολογία','chapter'=>'Κεφάλαιο','chapterBackgroundImage'=>'Φόντο WebP',
        'label'=>'Υπηρεσία','display'=>'Τηλέφωνο','detail'=>'Ωράριο','href'=>'Εσωτερική διαδρομή'];
    $key=sanitize_text_field($_GET['list']??'boardMembers');
    if (!isset($groups[$key])) wp_die('Άγνωστη λίστα.');
    $lang=($_GET['locale_code']??'')==='en'?'en':'el';
    $stored=get_option('deyaa_lists_'.$lang,[]);
    $nonce='list_'.$key.$lang;
    [$title,$fields]=$groups[$key];
    if (isset($_POST['complete'])) {
        check_admin_referer($nonce);
        if (isset($_POST['reset_list'])) unset($stored[$key]);
        else {
            $rows=[];
            foreach (wp_unslash($_POST['items']??[]) as $item) {
                $row=[];
                foreach ($fields as $field) {
                    $value=sanitize_textarea_field($item[$field]??'');
                    if ($value==='' && in_array($field,['hoverDetail','image','chapter','chapterBackgroundImage','detail'],true)) continue;
                    if ($value==='') wp_die('Συμπληρώστε το πεδίο '.esc_html($labels[$field]));
                    if ($field==='href' && (!preg_match('~^/(?!/)[^\s]*$~u',$value) || str_contains($value,chr(92)))) wp_die('Χρησιμοποιήστε εσωτερική διαδρομή όπως /services.');
                    if (in_array($field,['image','chapterBackgroundImage'],true)
                        && !preg_match('~^(?:/hero/|https?://[^/]+/)[^\s]+\.webp$~i',$value)) wp_die('Χρησιμοποιήστε εικόνα WebP.');
                    $row[$field]=$value;
                }
                $i=count($rows);
                if ($key==='faultPhones') {
                    if (!preg_match('/^\+?[0-9 ()-]+$/',$row['display'])) wp_die('Μη έγκυρο τηλέφωνο.');
                    $tel=preg_replace('/[^0-9+]/','',$row['display']);
                    if (!preg_match('/^\+?[0-9]{3,15}$/',$tel)) wp_die('Μη έγκυρο τηλέφωνο.');
                    $row['tel']=strlen($tel)===10?'+30'.$tel:$tel;
                }
                if ($key==='boardMembers') $row['accent']=['ocean','sky','deep','teal','slate'][$i%5];
                if ($key==='aboutTimelineMilestones') {
                    $row['id']='step-'.$i;
                    $row['align']=$i%2?'bottom':'top';
                }
                $rows[]=$row;
            }
            if (!$rows && !str_ends_with($key,'Faq')) wp_die('Χρειάζεται τουλάχιστον μία εγγραφή.');
            $stored[$key]=$rows;
        }
        update_option('deyaa_lists_'.$lang,$stored,false);
        echo '<div class="notice notice-success"><p>Η λίστα αποθηκεύτηκε.</p></div>';
    }
    $rows=$stored[$key]??get_option('deyaa_lists_el',[])[$key]??$defaults[$key]??[];
    echo '<div class="wrap"><h1>Λίστες</h1><p>';
    foreach (['el'=>'Ελληνικά','en'=>'English'] as $code=>$name)
        echo '<a class="button '.($lang===$code?'button-primary':'').'" href="'.esc_url(add_query_arg('locale_code',$code)).'">'.$name.'</a> ';
    echo '</p><nav class="nav-tab-wrapper">';
    foreach ($groups as $id=>$group)
        echo '<a class="nav-tab '.($key===$id?'nav-tab-active':'').'" href="'.esc_url(add_query_arg('list',$id)).'">'.$group[0].'</a>';
    echo '</nav><form method="post" id="deyaa-list"><p>Οι αλλαγές ισχύουν μετά την αποθήκευση. Η επαναφορά αφαιρεί τις αλλαγές μόνο για την επιλεγμένη λίστα και γλώσσα.</p>';
    wp_nonce_field($nonce);
    foreach (array_merge($rows,[[]]) as $i=>$row) {
        if (!$row) echo '<template>';
        echo '<fieldset style="background:white;padding:16px;margin:12px 0;max-width:760px">';
        foreach ($fields as $field) {
            echo '<div class="deyaa-row"><label>'.$labels[$field].'<textarea rows="2" class="large-text" data-field="'.$field.'" name="items['.$i.']['.$field.']">'.esc_textarea($row[$field]??'').'</textarea></label>';
            if (in_array($field,['image','chapterBackgroundImage'],true)) echo '<button type="button" class="button deyaa-media">Επιλογή WebP</button>';
            echo '</div>';
        }
        foreach (['up'=>'Πάνω','down'=>'Κάτω','remove'=>'Αφαίρεση'] as $action=>$label)
            echo '<button class="button" type="button" data-action="'.$action.'">'.$label.'</button> ';
        echo '</fieldset>';
        if (!$row) echo '</template>';
    }
    echo '<button class="button" type="button" data-action="add">Προσθήκη</button> <input type="hidden" name="complete" value="1">';
    submit_button('Αποθήκευση');
    submit_button('Επαναφορά προεπιλογών','secondary','reset_list');
    echo '</form></div>';
}
