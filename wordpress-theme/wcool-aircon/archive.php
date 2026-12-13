<?php
/**
 * Archive template (categories, tags, dates).
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main">
  <section class="page-hero">
	<div class="container">
	  <div class="page-hero-inner">
		<p class="eyebrow">Archive</p>
		<h1><?php echo esc_html( get_the_archive_title() ); ?></h1>
	  </div>
	</div>
  </section>
  <section class="content-wrap">
	<div class="container">
	  <div class="card-grid card-grid--3">
		<?php while ( have_posts() ) : the_post(); ?>
		<a class="card" href="<?php the_permalink(); ?>">
		  <span class="card-icon"><?php echo wcool_icon( 'file' ); ?></span>
		  <h3><?php the_title(); ?></h3>
		  <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28 ) ); ?></p>
		</a>
		<?php endwhile; ?>
	  </div>
	  <div class="btn-row" style="margin-top:2rem"><?php echo get_the_posts_pagination( array( 'mid_size' => 1 ) ); ?></div>
	</div>
  </section>
</main>
<?php
get_footer();
