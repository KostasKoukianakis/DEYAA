<?php defined('ABSPATH') || exit; ?>
<!doctype html><html <?php language_attributes(); ?>><head><meta charset="utf-8"><?php wp_head(); ?></head>
<body><?php wp_body_open(); ?><main><a href="<?=esc_url(home_url('/'))?>">ΔΕΥΑΑ</a>
<?php while(have_posts()): the_post(); ?><article><h1><?php the_title(); ?></h1><?php the_content(); ?></article><?php endwhile; ?>
</main><?php wp_footer(); ?></body></html>
