<?php
/**
 * Blog index (used when a Posts page is configured).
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
		<p class="eyebrow">Blog &amp; resources</p>
		<h1><?php esc_html_e( 'Aircon Guides — Written by Working Technicians', 'wcool-aircon' ); ?></h1>
		<p class="lead"><?php esc_html_e( 'Troubleshooting, maintenance, pricing and buying guides — practical answers from working technicians.', 'wcool-aircon' ); ?></p>
	  </div>
	</div>
  </section>
  <section class="content-wrap">
	<div class="container">
	  <div class="card-grid card-grid--3">
		<?php if ( have_posts() ) : ?>
			<?php while ( have_posts() ) : the_post(); ?>
			<a class="card" href="<?php the_permalink(); ?>">
			  <span class="card-icon"><?php echo wcool_icon( 'file' ); ?></span>
			  <h3><?php the_title(); ?></h3>
			  <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28 ) ); ?></p>
			  <span class="link-arrow">Read guide <?php echo wcool_icon( 'arrow' ); ?></span>
			</a>
			<?php endwhile; ?>
		<?php else : ?>
			<p class="section-intro"><?php esc_html_e( 'Articles are being published from the separate blog workbook — check back shortly.', 'wcool-aircon' ); ?></p>
		<?php endif; ?>
	  </div>
	  <div class="btn-row" style="margin-top:2rem">
		<?php echo get_the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
	  </div>
	</div>
  </section>
</main>
<?php
get_footer();
