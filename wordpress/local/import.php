<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/bootstrap.php';
wp_set_current_user(1);
foreach (['posts'=>'post','pages'=>'page'] as $file=>$type) {
    $data=json_decode(file_get_contents(__DIR__."/$file.json"), true, 512, JSON_THROW_ON_ERROR);
    foreach ($data as $row) {
        $id=(int)$row['id'];
        if (!$id || get_post($id)) continue;
        $result=wp_insert_post(wp_slash([
            'import_id'=>$id,'post_type'=>$type,'post_status'=>'publish',
            'post_title'=>html_entity_decode($row['title']['rendered'],ENT_QUOTES|ENT_HTML5,'UTF-8'),
            'post_content'=>wp_kses_post($row['content']['rendered']),
            'post_date'=>str_replace('T',' ',$row['date']),
            'post_name'=>$row['slug']
        ]),true);
        if (is_wp_error($result)) throw new Exception($result->get_error_message());
    }
}
echo wp_count_posts()->publish." posts\n";
