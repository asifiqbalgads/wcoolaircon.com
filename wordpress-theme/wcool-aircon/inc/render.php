<?php
/**
 * Front-end rendering helpers — markup mirrors the static site 1:1.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------------------------------------------------------------- data ---- */

/**
 * Current canonical path, e.g. "/" or "/aircon-servicing-singapore/".
 */
function wcool_current_path() {
	if ( is_404() ) {
		$req  = wp_parse_url( add_query_arg( array() ), PHP_URL_PATH );
		$req  = $req ? $req : '/';
		$path = '/' . trim( $req, '/' );
		return '/' === $path ? '/' : $path . '/';
	}
	if ( is_singular() ) {
		$path = wp_make_link_relative( get_permalink() );
		$path = '/' . trim( $path, '/' );
		return '/' === $path ? '/' : $path . '/';
	}
	$req = wp_parse_url( add_query_arg( array() ), PHP_URL_PATH );
	$req = $req ? $req : '/';
	$path = '/' . trim( $req, '/' );
	return '/' === $path ? '/' : $path . '/';
}

/**
 * Page data record for a path (or the whole map).
 */
function wcool_data( $path = null ) {
	static $map = null;
	if ( null === $map ) {
		$map = wcool_pages_data();
	}
	if ( null === $path ) {
		return $map;
	}
	$path = '/' === $path ? '/' : rtrim( $path, '/' ) . '/';
	return isset( $map[ $path ] ) ? $map[ $path ] : null;
}

/**
 * Absolute URL for an internal path (or pass through external/tel/mailto/#).
 */
function wcool_url( $path ) {
	if ( preg_match( '#^(https?:|mailto:|tel:|#)#i', $path ) ) {
		return $path;
	}
	if ( '' === $path ) {
		return home_url( '/' );
	}
	return home_url( '/' . ltrim( $path, '/' ) );
}

/**
 * Resolve a CTA label to its href — same rules as the static build.
 */
function wcool_cta_href( $label, $path, $fallback ) {
	$low = strtolower( (string) $label );
	if ( false !== strpos( $low, 'whatsapp' ) ) {
		return WCOOL_WA;
	}
	// Booking intent wins over substring anchor matches ("Book HDB servicing").
	if ( preg_match( '/book|quote|submit|enquir|send my/', $low ) ) {
		return home_url( '/booking/' );
	}
	$data = wcool_data( $path );
	if ( $data && ! empty( $data['anchors'] ) ) {
		foreach ( $data['anchors'] as $anchor => $url ) {
			if ( $anchor && false !== stripos( $low, strtolower( $anchor ) ) ) {
				return wcool_url( $url );
			}
		}
	}
	if ( preg_match( '/price|rate card|cost/', $low ) ) {
		return home_url( '/aircon-servicing-price/' );
	}
	if ( preg_match( '/call|phone/', $low ) ) {
		return 'tel:' . WCOOL_PHONE_TEL;
	}
	if ( preg_match( '/guide|blog|browse|read/', $low ) ) {
		return home_url( '/blog/' );
	}
	if ( preg_match( '/service|scope|all our/', $low ) ) {
		return home_url( '/services/' );
	}
	if ( preg_match( '/about/', $low ) ) {
		return home_url( '/about-us/' );
	}
	if ( preg_match( '/review/', $low ) ) {
		return home_url( '/reviews/' );
	}
	return wcool_url( $fallback );
}

/**
 * Eyebrow label per CSV page type.
 */
function wcool_eyebrow( $data ) {
	$map = array(
		'Homepage'   => 'Air Conditioning Services',
		'Company'    => 'Company',
		'Conversion' => 'Book a service',
		'Trust'      => 'Customer trust',
		'Promotion'  => 'Offers',
		'Hub'        => 'Aircon services',
		'Service'    => 'Aircon service',
		'Residential'=> 'Residential solutions',
		'Commercial' => 'Commercial solutions',
		'Brand'      => 'Brand servicing',
		'Pricing'    => 'Pricing',
		'Blog'       => 'Blog & resources',
		'Utility'    => 'Information',
		'Location'   => 'Areas we serve',
	);
	if ( 'WC-SVC-00' === $data['page_id'] ) {
		return 'All services';
	}
	if ( 'WC-BLOG-00' === $data['page_id'] ) {
		return 'Blog & resources';
	}
	return isset( $map[ $data['type'] ] ) ? $map[ $data['type'] ] : 'W COOL AIRCON';
}

/**
 * Breadcrumb trail (only links to pages that exist).
 */
function wcool_breadcrumb_items( $data, $path ) {
	if ( 'WC-HOME-01' === $data['page_id'] ) {
		return array();
	}
	$items = array( array( 'Home', '/' ) );
	$type  = $data['type'];
	if ( in_array( $type, array( 'Service', 'Residential', 'Commercial', 'Brand' ), true ) || 'WC-SVC-00' === $data['page_id'] ) {
		$items[] = array( 'Aircon Services', '/services/' );
	}
	$items[] = array( $data['page_name'], $path );
	return $items;
}

function wcool_breadcrumbs( $data, $path ) {
	$items = wcool_breadcrumb_items( $data, $path );
	if ( ! $items ) {
		return '';
	}
	$html = '<nav class="breadcrumbs" aria-label="Breadcrumb"><ol>';
	foreach ( $items as $i => $item ) {
		$last  = $i === count( $items ) - 1;
		$label = esc_html( $item[0] );
		if ( $last ) {
			$html .= '<li><span aria-current="page">' . $label . '</span></li>';
		} else {
			$html .= '<li><a href="' . esc_url( wcool_url( $item[1] ) ) . '">' . $label . '</a></li>';
		}
	}
	$html .= '</ol></nav>';
	return $html;
}

/* ------------------------------------------------------------- sections ---- */

/**
 * Inner-page hero (eyebrow, H1, lead, dual CTA, trust chips).
 */
function wcool_hero( $data, $path ) {
	$lead      = ! empty( $data['meta'] ) ? $data['meta'] : '';
	$show_lead = ! empty( $data['show_lead'] );
	$p_cta     = $data['cta_primary'] ? $data['cta_primary'] : 'Book a service';
	$p_href    = wcool_cta_href( $p_cta, $path, '/booking/' );
	$p_target  = ( false !== strpos( $p_href, 'wa.me' ) ) ? ' target="_blank" rel="noopener"' : '';
	$p_icon    = ( preg_match( '/book|quote/i', $p_cta ) ) ? wcool_icon( 'calendar' ) : wcool_icon( 'whatsapp' );

	$secondary = '';
	if ( ! empty( $data['cta_secondary'] ) ) {
		$s_cta     = $data['cta_secondary'];
		$fallback  = ! empty( $data['first_anchor'] ) ? '#' . $data['first_anchor'] : '/services/';
		$s_href    = wcool_cta_href( $s_cta, $path, $fallback );
		$s_target  = ( false !== strpos( $s_href, 'wa.me' ) ) ? ' target="_blank" rel="noopener"' : '';
		$secondary = '<a class="btn btn--outline" href="' . esc_url( $s_href ) . '"' . $s_target . '>' . esc_html( $s_cta ) . '</a>';
	}

	$chips = array(
		array( 'shield', 'Registered company · UEN 202655024M' ),
		array( 'tag', 'GST-inclusive pricing' ),
		array( 'clock', 'Open 24/7, 7 days' ),
		array( 'pin', 'Island-wide Singapore' ),
	);
	$chip_html = '';
	foreach ( $chips as $chip ) {
		$chip_html .= '<span class="chip">' . wcool_icon( $chip[0] ) . esc_html( $chip[1] ) . '</span>';
	}

	ob_start();
	?>
	<section class="page-hero">
	  <div class="container">
		<?php echo wcool_breadcrumbs( $data, $path ); // phpcs:ignore ?>
		<div class="page-hero-inner">
		  <p class="eyebrow"><?php echo esc_html( wcool_eyebrow( $data ) ); ?></p>
		  <h1><?php echo esc_html( $data['h1'] ); ?></h1>
		  <?php if ( $show_lead && $lead ) : ?>
			<p class="lead"><?php echo esc_html( $lead ); ?></p>
		  <?php endif; ?>
		  <div class="btn-row">
			<a class="btn btn--primary btn--lg" href="<?php echo esc_url( $p_href ); ?>"<?php echo $p_target; // phpcs:ignore ?>><?php echo $p_icon; // phpcs:ignore ?><?php echo esc_html( $p_cta ); ?></a>
			<?php echo $secondary; // phpcs:ignore ?>
			<a class="btn btn--outline" href="tel:<?php echo esc_attr( WCOOL_PHONE_TEL ); ?>"><?php echo wcool_icon( 'phone' ); ?><?php echo esc_html( WCOOL_PHONE ); ?></a>
		  </div>
		  <div class="hero-chips"><?php echo $chip_html; // phpcs:ignore ?></div>
		</div>
	  </div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * Related-links block from the CSV CrossLink rules.
 */
function wcool_related( $data, $path ) {
	if ( empty( $data['related'] ) ) {
		return '';
	}
	$links    = array_slice( $data['related'], 0, 6 );
	$is_svc   = false;
	$inner    = '';
	foreach ( $links as $rel_item ) {
		$inner .= '<a href="' . esc_url( wcool_url( $rel_item['path'] ) ) . '">' . esc_html( $rel_item['label'] ) . '</a>';
		if ( in_array( $rel_item['type'], array( 'Service', 'Residential', 'Commercial', 'Brand' ), true ) ) {
			$is_svc = true;
		}
	}
	$heading = $is_svc ? 'Related services' : 'Related pages';
	return '<div class="container"><div class="related"><h3>' . esc_html( $heading ) . '</h3>'
		. '<div class="link-list">' . $inner . '</div></div></div>';
}

/**
 * Closing CTA band.
 */
function wcool_cta_band( $data, $path ) {
	$p_cta    = $data['cta_primary'] ? $data['cta_primary'] : 'Book a service';
	$p_href   = wcool_cta_href( $p_cta, $path, '/booking/' );
	$p_target = ( false !== strpos( $p_href, 'wa.me' ) ) ? ' target="_blank" rel="noopener"' : '';

	$secondary = '';
	if ( ! empty( $data['cta_secondary'] ) ) {
		$s_cta    = $data['cta_secondary'];
		$fallback = ! empty( $data['first_anchor'] ) ? '#' . $data['first_anchor'] : '/services/';
		$s_href   = wcool_cta_href( $s_cta, $path, $fallback );
		$s_target = ( false !== strpos( $s_href, 'wa.me' ) ) ? ' target="_blank" rel="noopener"' : '';
		$secondary = '<a class="btn btn--ghost-light" href="' . esc_url( $s_href ) . '"' . $s_target . '>' . esc_html( $s_cta ) . '</a>';
	}
	// The four-field form sits in this band on every page; pages that already
	// own a form in their body (contact, booking) or confirmation keep text+buttons.
	$show_form = ! in_array( $path, array( '/contact-us/', '/booking/', '/thank-you/' ), true );
	$inner_cls = $show_form ? 'cta-inner' : 'cta-inner cta-inner--solo';
	$form_html = $show_form ? '<div class="cta-form">' . wcool_enquiry_form( 'Request a quote' ) . '</div>' : '';
	ob_start();
	?>
	<section class="cta-band">
	  <div class="container">
		<div class="<?php echo esc_attr( $inner_cls ); ?>">
		  <div class="cta-copy">
			<p class="eyebrow">Ready when you are</p>
			<h2>Get your aircon sorted today</h2>
			<p>Diagnose first, price in writing, GST-inclusive — then we fix the cause. Reply within 1 hour (max), open 24/7 across Singapore.</p>
			<div class="btn-row">
			  <a class="btn btn--primary btn--lg" href="<?php echo esc_url( $p_href ); ?>"<?php echo $p_target; // phpcs:ignore ?>><?php echo esc_html( $p_cta ); ?></a>
			  <?php echo $secondary; // phpcs:ignore ?>
			  <a class="btn btn--ghost-light btn--lg" href="<?php echo esc_url( WCOOL_WA ); ?>" target="_blank" rel="noopener"><?php echo wcool_icon( 'whatsapp' ); ?> <?php echo esc_html( WCOOL_PHONE ); ?></a>
			</div>
		  </div>
		  <?php echo $form_html; // phpcs:ignore ?>
		</div>
	  </div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * Strict four-field enquiry form (Name · Phone · Service Type · Description).
 */
function wcool_enquiry_form( $title = 'Request a quote' ) {
	$services = array(
		'Aircon servicing', 'Aircon maintenance plan', 'Chemical wash',
		'Chemical overhaul', 'Aircon repair / troubleshooting', 'Gas top-up',
		'Gas leak detection & repair', 'Water leakage repair', 'Aircon installation',
		'Aircon replacement', 'Piping installation', 'Parts replacement',
		'Condenser cleaning', 'Commercial maintenance contract', 'Other / not sure',
	);
	$options  = '';
	foreach ( $services as $service ) {
		$options .= '<option value="' . esc_attr( $service ) . '">' . esc_html( $service ) . '</option>';
	}
	$uid = wp_unique_id( 'f-' );
	ob_start();
	?>
	<form class="form-card form-grid" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-enquiry-form aria-label="<?php echo esc_attr( $title ); ?>">
	  <h3><?php echo esc_html( $title ); ?></h3>
	  <input type="hidden" name="action" value="wcool_enquiry">
	  <?php wp_nonce_field( 'wcool_enquiry', 'wcool_nonce' ); ?>
	  <div class="field wcool-hp" aria-hidden="true" style="position:absolute;left:-9999px">
		<label for="<?php echo esc_attr( $uid ); ?>-hp">Leave this field empty</label>
		<input id="<?php echo esc_attr( $uid ); ?>-hp" type="text" name="website" tabindex="-1" autocomplete="off">
	  </div>
	  <div class="field">
		<label for="<?php echo esc_attr( $uid ); ?>-name">Name <span class="req" aria-hidden="true">*</span></label>
		<input id="<?php echo esc_attr( $uid ); ?>-name" name="name" type="text" autocomplete="name" required placeholder="Your full name">
		<span class="error-msg">Please enter your name.</span>
	  </div>
	  <div class="field">
		<label for="<?php echo esc_attr( $uid ); ?>-phone">Phone number <span class="req" aria-hidden="true">*</span></label>
		<input id="<?php echo esc_attr( $uid ); ?>-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required placeholder="e.g. 9123 4567">
		<span class="error-msg">Please enter a valid phone number.</span>
	  </div>
	  <div class="field">
		<label for="<?php echo esc_attr( $uid ); ?>-service">Service type <span class="req" aria-hidden="true">*</span></label>
		<select id="<?php echo esc_attr( $uid ); ?>-service" name="service" required>
		  <option value="">Select a service</option>
		  <?php echo $options; // phpcs:ignore ?>
		</select>
		<span class="error-msg">Please choose a service type.</span>
	  </div>
	  <div class="field">
		<label for="<?php echo esc_attr( $uid ); ?>-desc">Description <span class="req" aria-hidden="true">*</span></label>
		<textarea id="<?php echo esc_attr( $uid ); ?>-desc" name="description" required placeholder="Property type, number of units, symptoms, preferred timing…"></textarea>
		<span class="error-msg">Please tell us what you need.</span>
	  </div>
	  <button class="btn btn--primary btn--lg btn--block" type="submit">Send my request</button>
	  <p class="form-status" role="status" aria-live="polite"></p>
	  <p class="form-note">Four fields only — no email required. Submissions are stored securely in WordPress and emailed to <?php echo esc_html( WCOOL_EMAIL ); ?>. Prefer to talk? Call <a href="tel:<?php echo esc_attr( WCOOL_PHONE_TEL ); ?>"><?php echo esc_html( WCOOL_PHONE ); ?></a>.</p>
	</form>
	<?php
	return ob_get_clean();
}

/**
 * Inline mid-article CTA (long pages) — matches static placement.
 */
function wcool_inline_cta( $data, $path ) {
	$p_cta    = $data['cta_primary'] ? $data['cta_primary'] : 'Book a service';
	$p_href   = wcool_cta_href( $p_cta, $path, '/booking/' );
	$p_target = ( false !== strpos( $p_href, 'wa.me' ) ) ? ' target="_blank" rel="noopener"' : '';
	return '<div class="inline-cta">'
		. '<div><h3>Need this sorted this week?</h3><p>' . esc_html( $p_cta ) . ' — written scope before work, GST-inclusive, reply within 1 hour (max).</p></div>'
		. '<div class="btn-row">'
		. '<a class="btn btn--primary" href="' . esc_url( $p_href ) . '"' . $p_target . '>' . esc_html( $p_cta ) . '</a>'
		. '<a class="btn btn--ghost-light" href="' . esc_url( WCOOL_WA ) . '" target="_blank" rel="noopener">' . wcool_icon( 'whatsapp' ) . ' ' . esc_html( WCOOL_PHONE ) . '</a>'
		. '</div></div>';
}

/* --------------------------------------------------------------- icons ---- */

/**
 * Inline SVG icon set (shared vocabulary with the static site).
 */
function wcool_icon( $name ) {
	$icons = array(
		'check'     => '<path d="M20 6 9 17l-5-5"/>',
		'chevron'   => '<path d="m6 9 6 6 6-6"/>',
		'arrow'     => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		'phone'     => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
		'whatsapp'  => '<path fill="currentColor" stroke="none" d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.08-.3-.15-1.26-.47-2.39-1.48-.88-.79-1.48-1.76-1.66-2.06-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.61-.91-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.07.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.69.62.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.34M12.05 21.79h-.01a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 0 1-1.51-5.26c0-5.45 4.44-9.89 9.89-9.89 2.64 0 5.12 1.03 6.99 2.9a9.83 9.83 0 0 1 2.89 6.99c0 5.45-4.44 9.89-9.88 9.89m8.41-18.3A11.82 11.82 0 0 0 12.05 0C5.5 0 .16 5.34.16 11.89c0 2.1.55 4.14 1.59 5.95L.06 24l6.3-1.65a11.88 11.88 0 0 0 5.69 1.45h.01c6.55 0 11.89-5.34 11.89-11.89 0-3.18-1.24-6.17-3.48-8.42"/>',
		'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
		'close'     => '<path d="M18 6 6 18M6 6l12 12"/>',
		'clock'     => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
		'shield'    => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
		'pin'       => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
		'calendar'  => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
		'tag'       => '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2c0 .5.2 1 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r=".6"/>',
		'home'      => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
		'wrench'    => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
		'tag_alt'   => '<path d="M12 2v20M4.9 6.5l14.2 11M19.1 6.5 4.9 17.5"/>',
		'book'      => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
		'gauge'     => '<path d="m12 14 4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/>',
		'layers'    => '<path d="m12 2 10 5-10 5L2 7z"/><path d="m2 12 10 5 10-5"/><path d="m2 17 10 5 10-5"/>',
		'building'  => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M16 6h.01M8 10h.01M16 10h.01M8 14h.01M16 14h.01"/>',
		'briefcase' => '<rect width="20" height="14" x="2" y="7" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
		'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
		'file'      => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v5h5"/><path d="M9 13h6M9 17h6"/>',
		'message'   => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
	);
	$body = isset( $icons[ $name ] ) ? $icons[ $name ] : $icons['check'];
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

/* -------------------------------------------------------------- schema ---- */

function wcool_addr_schema() {
	return array(
		'@type'           => 'PostalAddress',
		'streetAddress'   => '50 Chin Swee Road, #05-05, Thong Chai Building',
		'addressLocality' => 'Singapore',
		'postalCode'      => '169874',
		'addressCountry'  => 'SG',
	);
}

function wcool_org_schema() {
	return array(
		'@context'        => 'https://schema.org',
		'@type'           => 'Organization',
		'@id'             => home_url( '/#organization' ),
		'name'            => 'W COOL AIRCON ENGINEERING PTE. LTD.',
		'alternateName'   => 'W COOL AIRCON',
		'url'             => home_url( '/' ),
		'logo'            => array(
			'@type' => 'ImageObject',
			'url'   => WCOOL_URI . '/assets/images/logo-full.png',
		),
		'identifier'      => '202655024M',
		'category'        => 'Air Conditioning Services',
		'telephone'       => WCOOL_PHONE,
		'email'           => WCOOL_EMAIL,
		'address'         => wcool_addr_schema(),
		'contactPoint'    => array(
			'@type'       => 'ContactPoint',
			'telephone'   => WCOOL_PHONE,
			'contactType' => 'customer service',
			'areaServed'  => 'SG',
		),
	);
}

function wcool_local_business_schema( $area = null ) {
	return array(
		'@context'   => 'https://schema.org',
		'@type'      => array( 'LocalBusiness', 'HVACBusiness' ),
		'@id'        => home_url( '/#localbusiness' ),
		'name'       => 'W COOL AIRCON ENGINEERING PTE. LTD.',
		'image'      => WCOOL_URI . '/assets/images/hero-technician.jpg',
		'url'        => home_url( '/' ),
		'telephone'  => WCOOL_PHONE,
		'email'      => WCOOL_EMAIL,
		'priceRange' => 'S$',
		'address'    => wcool_addr_schema(),
		'areaServed' => $area ? array(
			'@type' => 'City',
			'name'  => $area,
		) : array(
			'@type' => 'Country',
			'name'  => 'Singapore',
		),
		'openingHoursSpecification' => array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ),
			'opens'     => '00:00',
			'closes'    => '23:59',
		),
	);
}

function wcool_website_schema() {
	return array(
		'@context' => 'https://schema.org',
		'@type'    => 'WebSite',
		'@id'      => home_url( '/#website' ),
		'url'      => home_url( '/' ),
		'name'     => 'W COOL AIRCON',
		'publisher'=> array( '@id' => home_url( '/#organization' ) ),
	);
}

function wcool_breadcrumb_schema( $data, $path ) {
	$items = wcool_breadcrumb_items( $data, $path );
	if ( count( $items ) < 2 ) {
		return null;
	}
	$list = array();
	foreach ( $items as $i => $item ) {
		$list[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => $item[0],
			'item'     => wcool_url( $item[1] ),
		);
	}
	return array(
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $list,
	);
}

/**
 * Assemble page schema exactly as the CSV Schema column asks.
 */
function wcool_build_schemas( $data, $path, $rank_math_active ) {
	$wanted = implode( ' ', (array) $data['schema'] );
	$out    = array();
	$pid    = $data['page_id'];

	if ( ! $rank_math_active ) {
		if ( 'WC-HOME-01' === $pid ) {
			$out[] = wcool_org_schema();
			$out[] = wcool_website_schema();
			$out[] = wcool_local_business_schema();
		}
		if ( false !== strpos( $wanted, 'LocalBusiness' ) && 'WC-HOME-01' !== $pid ) {
			$area = null;
			if ( 0 === strpos( $pid, 'WC-LOC' ) ) {
				$area = str_replace( 'Aircon Servicing ', '', $data['page_name'] );
			}
			$out[] = wcool_local_business_schema( $area );
		}
		$bc = wcool_breadcrumb_schema( $data, $path );
		if ( $bc && false !== strpos( $wanted, 'BreadcrumbList' ) ) {
			$out[] = $bc;
		}
	}

	if ( false !== strpos( $wanted, 'Service' ) ) {
		$area = null;
		if ( 0 === strpos( $pid, 'WC-LOC' ) ) {
			$area = str_replace( 'Aircon Servicing ', '', $data['page_name'] );
		}
		$out[] = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Service',
			'name'        => $data['h1'],
			'description' => $data['meta'],
			'serviceType' => $data['primary_keyword'] ? $data['primary_keyword'] : $data['page_name'],
			'url'         => home_url( $path ),
			'provider'    => array( '@id' => home_url( '/#organization' ) ),
			'areaServed'  => $area ? array(
				'@type' => 'City',
				'name'  => $area,
			) : array(
				'@type' => 'Country',
				'name'  => 'Singapore',
			),
		);
	}

	if ( false !== strpos( $wanted, 'Blog' ) ) {
		$out[] = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'Blog',
			'name'       => $data['h1'],
			'description'=> $data['meta'],
			'url'        => home_url( $path ),
			'publisher'  => array( '@id' => home_url( '/#organization' ) ),
		);
	}

	if ( ! empty( $data['faqs'] ) && ( false !== strpos( $wanted, 'FAQPage' ) || $data['faqs'] ) ) {
		$entities = array();
		foreach ( $data['faqs'] as $faq ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $faq['q'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $faq['a'],
				),
			);
		}
		$out[] = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);
	}

	return $out;
}

/* ------------------------------------------------------- nav / footer ----- */

/**
 * Index page data by Page_ID (for header/footer link groups).
 */
function wcool_by_id( $page_id ) {
	static $index = null;
	if ( null === $index ) {
		foreach ( wcool_pages_data() as $path => $rec ) {
			$index[ $rec['page_id'] ] = array(
				'page_id' => $rec['page_id'],
				'label'   => $rec['page_name'],
				'type'    => $rec['type'],
				'path'    => $path,
			);
		}
	}
	return isset( $index[ $page_id ] ) ? $index[ $page_id ] : null;
}

/**
 * Header navigation groups (identical ordering to the static header).
 */
function wcool_nav_groups() {
	return array(
		'Services' => array(
			'title'  => 'Services',
			'ids'    => array( 'WC-SVC-00', 'WC-SVC-01', 'WC-SVC-02', 'WC-SVC-03', 'WC-SVC-04', 'WC-SVC-15', 'WC-SVC-06', 'WC-SVC-07', 'WC-SVC-10', 'WC-SVC-11', 'WC-SVC-12', 'WC-SVC-08', 'WC-SVC-09', 'WC-SVC-13', 'WC-SVC-14' ),
		),
		'Solutions' => array(
			'title'  => 'Solutions',
			'ids'    => array( 'WC-RES-01', 'WC-RES-02', 'WC-RES-03', 'WC-COM-01', 'WC-COM-02', 'WC-COM-03', 'WC-COM-04', 'WC-COM-05', 'WC-COM-06' ),
		),
		'Pricing' => array(
			'title'  => 'Pricing',
			'ids'    => array( 'WC-PRC-01', 'WC-PRC-02' ),
		),
		'Blog / Guides' => array(
			'title'  => 'Blog / Guides',
			'ids'    => array( 'WC-BLOG-00' ),
		),
		'Areas We Serve' => array(
			'title'  => 'Areas We Serve',
			'ids'    => array( 'WC-LOC-01', 'WC-LOC-02', 'WC-LOC-03', 'WC-LOC-04', 'WC-LOC-05', 'WC-LOC-06', 'WC-LOC-07', 'WC-LOC-08', 'WC-LOC-09', 'WC-LOC-10' ),
		),
	);
}

/**
 * Footer column groups (identical to the static footer).
 */
function wcool_footer_groups() {
	return array(
		'Services'  => array( 'WC-SVC-00', 'WC-SVC-01', 'WC-SVC-02', 'WC-SVC-03', 'WC-SVC-04', 'WC-SVC-15', 'WC-SVC-06', 'WC-SVC-07', 'WC-SVC-10', 'WC-SVC-11', 'WC-SVC-12', 'WC-SVC-08', 'WC-SVC-09', 'WC-SVC-13', 'WC-SVC-14' ),
		'Solutions' => array( 'WC-RES-01', 'WC-RES-02', 'WC-RES-03', 'WC-COM-01', 'WC-COM-02', 'WC-COM-03', 'WC-COM-04', 'WC-COM-05', 'WC-COM-06' ),
		'Areas We Serve' => array( 'WC-LOC-01', 'WC-LOC-02', 'WC-LOC-03', 'WC-LOC-04', 'WC-LOC-05', 'WC-LOC-06', 'WC-LOC-07', 'WC-LOC-08', 'WC-LOC-09', 'WC-LOC-10' ),
		'Resources' => array( 'WC-PRC-01', 'WC-PRC-02', 'WC-BLOG-00', 'WC-INFO-03', 'WC-INFO-04', 'WC-INFO-05', 'WC-INFO-06', 'SUP-03' ),
		'Company'   => array( 'WC-INFO-01', 'WC-INFO-02' ),
	);
}

/**
 * Data-driven fallback nav (used before the setup routine assigns a menu).
 */
function wcool_nav_fallback() {
	foreach ( wcool_nav_groups() as $group ) {
		$kids = '';
		foreach ( $group['ids'] as $pid ) {
			$link = wcool_by_id( $pid );
			if ( $link ) {
				$kids .= '<li><a href="' . esc_url( wcool_url( $link['path'] ) ) . '">' . esc_html( $link['label'] ) . '</a></li>';
			}
		}
		if ( ! $kids ) {
			continue;
		}
		$uid = 'drop-fallback-' . sanitize_html_class( $group['title'] );
		echo '<li class="has-drop"><button class="nav-drop-toggle" aria-expanded="false" aria-controls="' . esc_attr( $uid ) . '">'
			. esc_html( $group['title'] ) . wcool_icon( 'chevron' ) . '</button>'
			. '<div class="dropdown dropdown--wide" id="' . esc_attr( $uid ) . '" role="group"><div class="mega-grid"><div class="mega-col">'
			. '<ul style="list-style:none;margin:0;padding:0">' . $kids . '</ul></div>'
			. '<div class="mega-note">Not sure what you need? Start with our <a href="' . esc_url( home_url( '/aircon-troubleshooting-singapore/' ) ) . '">troubleshooting guide</a> or see the full <a href="' . esc_url( home_url( '/aircon-servicing-price/' ) ) . '">rate card</a>. Every price is GST-inclusive and quoted in writing before work.</div>'
			. '</div></div></li>';
	}
}

/**
 * Look up page data by its CSV Page_ID (used by 404 and admin helpers).
 */
function wcool_data_by_id( $page_id ) {
	foreach ( wcool_pages_data() as $path => $rec ) {
		if ( $rec['page_id'] === $page_id ) {
			$rec['_path'] = $path;
			return $rec;
		}
	}
	return null;
}
