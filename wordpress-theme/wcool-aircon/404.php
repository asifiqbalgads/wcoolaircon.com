<?php
/**
 * 404 error page — mirrors docs/404.html from the static build.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$data = wcool_data_by_id( 'SUP-04' );

get_header();
?>
<main id="main">
  <section class="page-hero">
	<div class="container">
	  <div class="page-hero-inner">
		<p class="eyebrow">Error 404</p>
		<h1><?php echo $data ? esc_html( $data['h1'] ) : esc_html__( "We can't find that page", 'wcool-aircon' ); ?></h1>
		<p class="lead"><?php echo $data ? esc_html( $data['meta'] ) : esc_html__( 'The link may be old or mistyped. Try one of these instead — or tell us what you were looking for.', 'wcool-aircon' ); ?></p>
		<div class="btn-row">
		  <a class="btn btn--primary btn--lg" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo wcool_icon( 'home' ); ?> Go to homepage</a>
		  <a class="btn btn--navy btn--lg" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>"><?php echo wcool_icon( 'calendar' ); ?> Book a service</a>
		  <a class="btn btn--outline btn--lg" href="<?php echo esc_url( WCOOL_WA ); ?>" target="_blank" rel="noopener"><?php echo wcool_icon( 'whatsapp' ); ?> WhatsApp us</a>
		</div>
	  </div>
	</div>
  </section>
  <section class="section">
	<div class="container">
	  <div class="sec-head center">
		<p class="eyebrow">Popular links</p>
		<h2>Popular destinations</h2>
	  </div>
	  <div class="link-list" style="justify-content:center">
		<a href="<?php echo esc_url( home_url( '/aircon-servicing-singapore/' ) ); ?>">Aircon servicing</a>
		<a href="<?php echo esc_url( home_url( '/aircon-servicing-price/' ) ); ?>">Rate card</a>
		<a href="<?php echo esc_url( home_url( '/aircon-repair-singapore/' ) ); ?>">Aircon repair</a>
		<a href="<?php echo esc_url( home_url( '/aircon-installation-singapore/' ) ); ?>">Aircon installation</a>
		<a href="<?php echo esc_url( home_url( '/services/' ) ); ?>">All services</a>
		<a href="<?php echo esc_url( home_url( '/blog/' ) ); ?>">Guides</a>
		<a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact us</a>
	  </div>
	</div>
  </section>
</main>
<?php
get_footer();
