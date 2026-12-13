<?php
/**
 * Template Name: W COOL — Homepage
 *
 * The homepage is fully composed in the master build: every section (hero,
 * services, value props, pricing snapshot, property types, process, guides,
 * FAQ, CTA) ships as the page content so the WordPress version stays
 * pixel-identical to the static site.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main">
<?php while ( have_posts() ) : the_post(); ?>
	<?php the_content(); ?>
<?php endwhile; ?>
</main>
<?php
get_footer();
