<?php
/**
 * Single blog post template (guide articles).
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
	  <?php if ( function_exists( 'rank_math_breadcrumb' ) ) : rank_math_breadcrumb(); endif; ?>
	  <div class="page-hero-inner">
		<p class="eyebrow"><?php echo esc_html( get_the_date() ); ?></p>
		<h1><?php the_title(); ?></h1>
	  </div>
	</div>
  </section>
  <section class="content-wrap">
	<div class="container">
	  <article class="prose">
		<?php the_content(); ?>
	  </article>
	  <div class="related">
		<h3><?php esc_html_e( 'Related guides', 'wcool-aircon' ); ?></h3>
		<div class="link-list">
		  <a href="<?php echo esc_url( home_url( '/blog/' ) ); ?>"><?php esc_html_e( 'All guides', 'wcool-aircon' ); ?></a>
		  <a href="<?php echo esc_url( home_url( '/aircon-troubleshooting-singapore/' ) ); ?>"><?php esc_html_e( 'Troubleshooting', 'wcool-aircon' ); ?></a>
		  <a href="<?php echo esc_url( home_url( '/aircon-servicing-price/' ) ); ?>"><?php esc_html_e( 'Rate card', 'wcool-aircon' ); ?></a>
		</div>
	  </div>
	</div>
  </section>
  <section class="cta-band">
	<div class="container">
	  <div class="cta-inner">
		<div>
		  <p class="eyebrow">Ready when you are</p>
		  <h2>Get your aircon sorted today</h2>
		  <p>Diagnose first, price in writing, GST-inclusive — then we fix the cause.</p>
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
