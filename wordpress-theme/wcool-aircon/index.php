<?php
/**
 * Generic fallback loop (archives without a dedicated template).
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
		<p class="eyebrow">W COOL AIRCON</p>
		<h1><?php echo is_home() ? esc_html__( 'Guides & Resources', 'wcool-aircon' ) : esc_html( get_the_archive_title() ); ?></h1>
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
		  <span class="link-arrow">Read guide <?php echo wcool_icon( 'arrow' ); ?></span>
		</a>
		<?php endwhile; ?>
	  </div>
	  <div class="btn-row" style="margin-top:2rem">
		<?php echo get_the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
	  </div>
	</div>
  </section>
  <section class="cta-band">
	<div class="container">
	  <div class="cta-inner">
		<div>
		  <p class="eyebrow">Ready when you are</p>
		  <h2>Get your aircon sorted today</h2>
		  <p>Diagnose first, price in writing, GST-inclusive — then we fix the cause. Reply within 1 hour (max), open 24/7 across Singapore.</p>
		</div>
		<div class="btn-row">
		  <a class="btn btn--primary btn--lg" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>"><?php esc_html_e( 'Book your service', 'wcool-aircon' ); ?></a>
		  <a class="btn btn--ghost-light btn--lg" href="<?php echo esc_url( WCOOL_WA ); ?>" target="_blank" rel="noopener"><?php echo wcool_icon( 'whatsapp' ); ?> <?php echo esc_html( WCOOL_PHONE ); ?></a>
		</div>
	  </div>
	</div>
  </section>
</main>
<?php
get_footer();
