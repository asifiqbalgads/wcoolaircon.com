<?php
/**
 * Shared inner-page shell: hero → article → related → (form) → CTA band.
 *
 * Supported $args:
 * - wide (bool)      : wider prose column (pages with pricing tables)
 * - append_form (bool): append the strict four-field enquiry form
 * - form_title (string): form heading
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$data  = wcool_data( wcool_current_path() );
$path  = wcool_current_path();
$wide  = array_key_exists( 'wide', $args ) ? ! empty( $args['wide'] ) : ! empty( $data['wide'] );
$form  = ! empty( $args['append_form'] );
$title = ! empty( $args['form_title'] ) ? $args['form_title'] : 'Request a quote';
?>
<main id="main">
<?php while ( have_posts() ) : the_post(); ?>
	<?php if ( $data ) : ?>
		<?php echo wcool_hero( $data, $path ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php endif; ?>
	<section class="content-wrap">
	  <div class="container">
		<article class="<?php echo $wide ? 'prose prose--wide' : 'prose'; ?>">
		  <?php the_content(); ?>
		</article>
	  </div>
	</section>
	<?php if ( $data ) : ?>
		<?php echo wcool_related( $data, $path ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php endif; ?>
	<?php if ( $form ) : ?>
	<section class="section section--light" id="enquiry">
	  <div class="container">
		<div class="media-block">
		  <div class="media-block__text">
			<p class="eyebrow">Enquiry form</p>
			<h2>Tell us what you need — 4 fields, nothing more</h2>
			<p>Name, phone number, service type and a short description. We reply within 1 hour (max), 24/7 including weekends.</p>
			<div class="btn-row">
			  <a class="btn btn--navy" href="<?php echo esc_url( WCOOL_WA ); ?>" target="_blank" rel="noopener"><?php echo wcool_icon( 'whatsapp' ); ?> WhatsApp instead</a>
			  <a class="btn btn--outline" href="tel:<?php echo esc_attr( WCOOL_PHONE_TEL ); ?>"><?php echo wcool_icon( 'phone' ); ?> <?php echo esc_html( WCOOL_PHONE ); ?></a>
			</div>
		  </div>
		  <?php echo wcool_enquiry_form( $title ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
	  </div>
	</section>
	<?php endif; ?>
	<?php if ( $data ) : ?>
		<?php echo wcool_cta_band( $data, $path ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php endif; ?>
<?php endwhile; ?>
</main>
