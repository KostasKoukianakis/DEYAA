<?php
/**
 * Plugin Name: ΔΕΥΑΑ — Περιεχόμενο και αιτήματα
 * Version: 1.0.0
 * Requires PHP: 8.1
 */
defined('ABSPATH') || exit;
require_once __DIR__.'/admin.php';
require_once __DIR__."/lists.php";
require_once __DIR__."/captcha.php";
require_once __DIR__.'/requests.php';

add_action('init',function(){
    foreach (['document'=>'Δικαιολογητικά','tender'=>'Διαγωνισμοί','contact'=>'Επικοινωνίες','problem'=>'Βλάβες','subscriber'=>'Συνδρομητές'] as $name=>$label) {
        $public=in_array($name,['document','tender'],true);
        register_post_type('deyaa_'.$name,[
            'label'=>$label, 'public'=>false, 'show_ui'=>true, 'show_in_menu'=>'deyaa',
            'supports'=>$public ? ['title','editor','page-attributes'] : [],
            'capabilities'=>$public ? [] : array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','delete_posts','publish_posts','read_private_posts','edit_published_posts','delete_published_posts','edit_private_posts','delete_private_posts','delete_others_posts'],'manage_options')+['create_posts'=>'do_not_allow'],
            'map_meta_cap'=>$public,
        ]);
    }
});
function deyaa_files($type) {
    $items=get_posts(['post_type'=>'deyaa_'.$type,'numberposts'=>-1,'post_status'=>'publish','has_password'=>false,
        'orderby'=>$type==='document' ? ['menu_order'=>'ASC','date'=>'DESC'] : 'date','order'=>'DESC']);
    $out=[];
    foreach ($items as $item) {
        $meta=get_post_meta($item->ID,'_deyaa_data',true) ?: [];
        $row=['id'=>(string)$item->ID,'title'=>$item->post_title,'description'=>wp_strip_all_tags($item->post_content)];
        if ($type==='document') {
            if (empty($meta['file'])) continue;
            $out[]=$row+['file_path'=>$meta['file'],'category'=>$meta['category']??'','icon_name'=>null];
        } else {
            $deadline=$meta['deadline']??'';
            $out[]=$row+['date'=>substr($item->post_date,0,10),'deadline'=>$deadline,
                'status'=>($meta['status']??'')==='cancelled'?'cancelled':($deadline && $deadline<wp_date('Y-m-d')?'past':'current'),
                'budget'=>$meta['budget']??null,'announcement_pdf_path'=>$meta['file']??null,'tender_documents_path'=>$meta['docs']??null];
        }
    }
    return $out;
}
add_action('rest_api_init',function(){
    foreach (['document','tender'] as $type) register_rest_route('deyaa/v1','/'.$type.'s',[
        'methods'=>'GET','permission_callback'=>'__return_true','callback'=>fn()=>deyaa_files($type)]);
    foreach (['contact','problem','subscribe','verify','unsubscribe','cancel'] as $kind) register_rest_route('deyaa/v1','/'.$kind,[
        'methods'=>'POST','permission_callback'=>'__return_true','callback'=>fn($req)=>deyaa_submit($kind,$req)]);
});
