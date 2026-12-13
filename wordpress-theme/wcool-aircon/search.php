<?php
/**
 * Search results.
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
		<p class="eyebrow">Search</p>
		<h1><?php printf( esc_html__( 'Search results for: %s', 'wcool-aircon' ), '<em>' . esc_html( get_search_query() ) . '</em>' ); ?></h1>
	  </div>
	</div>
  </section>
  <section class="content-wrap">
	<div class="container">
	  <?php if ( have_posts() ) : ?>
	  <div class="card-grid card-grid--3">
		<?php while ( have_posts() ) : the_post(); ?>
		<a class="card" href="<?php the_permalink(); ?>">
		  <span class="card-icon"><?php echo wcool_icon( 'search' ); ?></span>
		  <h3><?php the_title(); ?></h3>
		  <p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28 ) ); ?></p>
		</a>
		<?php endwhile; ?>
	  </div>
	  <?php else : ?>
		<p class="section-intro"><?php esc_html_e( 'Nothing found. Try the sitemap or message us on WhatsApp.', 'wcool-aircon' ); ?></p>
		<div class="link-list">
			<a href="<?php echo esc_url( home_url( '/sitemap/' ) ); ?>"><?php esc_html_e( 'HTML Sitemap', 'wcool-aircon' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/services/' ) ); ?>"><?php esc_html_e( 'All services', 'wcool-aircon' ); ?></a>
		</div>
	  <?php endif; ?>
	</div>
  </section>
</main>
<?php
get_footer();
