<?php
defined('ABSPATH') || exit;
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
});
add_filter('show_admin_bar','__return_false');
function deyaa_path() {
    return untrailingslashit(wp_parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)) ?: '/';
}
function deyaa_page_routes() {
    // Original published page IDs on the existing installation.
    $defaults=in_array(wp_parse_url(home_url(),PHP_URL_HOST),['www.deyaa.gr','deyaa.gr'],true)
        ? [36=>'/',27=>'/announcements',38=>'/e-services',40=>'/contact'] : [];
    return get_option('deyaa_page_map',$defaults);
}
function deyaa_routes() {
    return [
        '/' => 'Αρχική', '/about'=>'Σχετικά', '/services'=>'Υπηρεσίες', '/contact'=>'Επικοινωνία',
        '/e-services'=>'Ηλεκτρονικές υπηρεσίες', '/e-services/payment'=>'Πληρωμή λογαριασμού',
        '/e-services/problem-reporting'=>'Αναφορά προβλήματος', '/e-services/meter-reading'=>'Δήλωση ένδειξης',
        '/e-services/bill-calculator'=>'Υπολογισμός λογαριασμού', '/tenders'=>'Διαγωνισμοί',
        '/announcements'=>'Ανακοινώσεις', '/privacy'=>'Πολιτική απορρήτου', '/verify-email'=>'Επιβεβαίωση εγγραφής',
    ];
}
function deyaa_public_article($id) {
    $post=get_post((int)$id);
    return $post && $post->post_type==='post' && $post->post_status==='publish' && !$post->post_password ? $post : null;
}
add_action('template_redirect',function(){
    if (is_feed() || is_preview() || is_embed() || is_robots() || is_trackback()) return;
    $path=deyaa_path();
    $aliases=['/about/mission'=>'/about#about-vision','/about/structure'=>'/about#about-structure',
        '/about/administration'=>'/about#about-hero','/services/water'=>'/services#item-water',
        '/services/sewerage'=>'/services#item-sewerage','/services/documents'=>'/services#item-documents',
        '/problems'=>'/e-services/problem-reporting','/problem-reporting'=>'/e-services/problem-reporting',
        '/bill-calculator'=>'/e-services/bill-calculator','/for-citizens'=>'/services'];
    $target=$aliases[$path] ?? null;
    if (is_singular('post') && deyaa_public_article(get_queried_object_id())) $target='/announcements/'.get_queried_object_id();
    if (is_page() || is_home()) {
        $map=deyaa_page_routes();
        $target=$map[get_queried_object_id()] ?? $target;
    }
    if ($target && $path!==$target) {
        wp_safe_redirect(home_url($target),302);
        exit;
    }
    $routes=deyaa_routes();
    $title=$routes[$path] ?? '';
    if (preg_match('~^/announcements/([1-9][0-9]*)$~',$path,$m)) {
        $title=deyaa_public_article($m[1])?->post_title ?? '';
    }
    if (!$title && !is_404()) return;
    remove_action('template_redirect','redirect_canonical');
    remove_action('wp_head','rel_canonical');
    status_header($title ? 200 : 404);
    $seo=get_option('deyaa_seo',[])[$path] ?? [];
    add_filter('pre_get_document_title',fn()=>esc_html((($seo['title'] ?? '') ?: $title) . ' | ΔΕΥΑΑ'));
    add_action('wp_head',function() use ($path,$seo,$title){
        if (!$title || $path==='/verify-email') return;
        echo '<link rel="canonical" href="'.esc_url(home_url($path)).'">';
        if (!empty($seo['description'])) echo '<meta name="description" content="'.esc_attr($seo['description']).'">';
    });
    add_filter('wp_robots',function($robots) use ($title,$path){
        if (!$title || $path==='/verify-email') $robots['noindex']=true;
        elseif (get_option('blog_public')) unset($robots['noindex']);
        return $robots;
    });
    add_filter('template_include',fn()=>__DIR__.'/react.php');
},1);

// Include client-side pages in the core WordPress sitemap when indexing is enabled.
add_action('wp_sitemaps_init',function($server){
    $provider=new class extends WP_Sitemaps_Provider {
        public function __construct(){
            $this->name='deyaa';
            $this->object_type='post';
        }
        public function get_url_list($page_num,$object_subtype=''){
            if ((int)$page_num!==1) return [];
            $entries=[];
            foreach (deyaa_routes() as $path=>$title) {
                if ($path!=='/verify-email') $entries[]=['loc'=>home_url($path)];
            }
            return $entries;
        }
        public function get_max_num_pages($object_subtype=''){return 1;}
    };
    $server->registry->add_provider('deyaa',$provider);
});
add_filter('wp_sitemaps_posts_query_args',function($args,$type){
    if ($type==='page') $args['post__not_in']=array_merge($args['post__not_in']??[],array_keys(deyaa_page_routes()));
    if ($type==='post') $args['has_password']=false;
    return $args;
},10,2);
add_filter('wp_sitemaps_posts_entry',function($entry,$post){
    if ($post->post_type==='post') $entry['loc']=home_url('/announcements/'.$post->ID);
    return $entry;
},10,2);
