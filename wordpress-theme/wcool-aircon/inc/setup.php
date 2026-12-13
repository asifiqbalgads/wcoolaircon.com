<?php
/**
 * Theme setup, assets, menus and Rank Math compatibility.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme supports.
 */
function wcool_setup() {
	load_theme_textdomain( 'wcool-aircon', WCOOL_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 336,
			'width'       => 960,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary Header Menu', 'wcool-aircon' ),
			'footer'  => __( 'Footer Utility Menu', 'wcool-aircon' ),
		)
	);
}
add_action( 'after_setup_theme', 'wcool_setup' );

/**
 * Styles & scripts — identical asset pipeline to the static site.
 */
function wcool_assets() {
	wp_enqueue_style( 'wcool-main', WCOOL_URI . '/assets/css/main.css', array(), WCOOL_VERSION );
	wp_enqueue_script( 'wcool-main', WCOOL_URI . '/assets/js/main.js', array(), WCOOL_VERSION, true );

	// Runtime configuration for the enquiry form endpoint (optional).
	wp_enqueue_script( 'wcool-config', WCOOL_URI . '/assets/js/config.js', array(), WCOOL_VERSION, true );

	// Preload the two critical fonts (same as static head).
	$preload = array(
		'fonts/manrope-latin-700-normal.woff2',
		'fonts/inter-latin-400-normal.woff2',
	);
	foreach ( $preload as $file ) {
		printf(
			'<link rel="preload" as="font" type="font/woff2" href="%s" crossorigin>' . "\n",
			esc_url( WCOOL_URI . '/assets/' . $file )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'wcool_assets', 5 );

/**
 * Favicon from the brand logo asset.
 */
function wcool_favicon() {
	printf( '<link rel="icon" type="image/png" href="%s">' . "\n", esc_url( WCOOL_URI . '/assets/images/favicon.png' ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( WCOOL_URI . '/assets/images/favicon.png' ) );
}
add_action( 'wp_head', 'wcool_favicon', 1 );

/**
 * Body class: carry the CSV page type so section styling matches the static site.
 */
function wcool_body_class( $classes ) {
	$path = wcool_current_path();
	$data = wcool_data( $path );
	if ( $data ) {
		$classes[] = 'wcool-' . sanitize_html_class( strtolower( $data['type'] ) );
		$classes[] = 'wcool-' . sanitize_html_class( strtolower( str_replace( ' ', '-', $data['page_id'] ) ) );
		if ( ! empty( $data['noindex'] ) ) {
			$classes[] = 'wcool-noindex';
		}
	}
	if ( is_front_page() ) {
		$classes[] = 'page-home';
	}
	return $classes;
}
add_filter( 'body_class', 'wcool_body_class' );

/**
 * ---------------------------------------------------------------------------
 * SEO fallback (only when Rank Math is NOT active).
 * Rank Math Pro owns <title>, meta description, canonical and robots when it
 * is enabled; the install routine feeds it _rank_math_* meta from the CSV.
 * ---------------------------------------------------------------------------
 */
function wcool_rank_math_active() {
	return defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
}

/**
 * Document title from the CSV SEO_Title when Rank Math is inactive.
 */
function wcool_document_title( $title ) {
	if ( wcool_rank_math_active() || is_admin() ) {
		return $title;
	}
	$data = wcool_data( wcool_current_path() );
	if ( $data && ! empty( $data['seo_title'] ) ) {
		return $data['seo_title'];
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'wcool_document_title', 20 );

/**
 * Meta description + canonical when Rank Math is inactive.
 */
function wcool_meta_fallback() {
	if ( wcool_rank_math_active() || is_404() ) {
		return;
	}
	$data = wcool_data( wcool_current_path() );
	if ( ! $data ) {
		return;
	}
	if ( ! empty( $data['meta'] ) ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $data['meta'] ) );
	}
	if ( is_singular() ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( home_url( wcool_current_path() ) ) );
	}
	if ( ! empty( $data['noindex'] ) ) {
		echo '<meta name="robots" content="noindex, follow">' . "\n";
	}
}
add_action( 'wp_head', 'wcool_meta_fallback', 1 );

/**
 * Structured data — page specific only; Organization/WebSite/LocalBusiness are
 * left to Rank Math so no duplicate or conflicting schema is emitted.
 */
function wcool_schema_output() {
	if ( is_admin() ) {
		return;
	}
	$path  = wcool_current_path();
	$data  = wcool_data( $path );
	if ( ! $data ) {
		return;
	}
	$schemas = wcool_build_schemas( $data, $path, wcool_rank_math_active() );
	foreach ( $schemas as $schema ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $schema ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'wcool_schema_output', 5 );

/**
 * Native page attributes box (template select) is enough — no metaboxes needed.
 */
function wcool_remove_cpt_clutter() {
	remove_post_type_support( 'page', 'excerpt' );
}
add_action( 'init', 'wcool_remove_cpt_clutter' );

/**
 * Enquiry CPT — every form submission is stored in wp-admin → Enquiries.
 */
function wcool_register_cpt() {
	register_post_type(
		'wcool_enquiry',
		array(
			'labels'       => array(
				'name'          => __( 'Enquiries', 'wcool-aircon' ),
				'singular_name' => __( 'Enquiry', 'wcool-aircon' ),
				'menu_name'     => __( 'Enquiries', 'wcool-aircon' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'menu_icon'    => 'dashicons-email-alt',
			'supports'     => array( 'title' ),
			'capabilities' => array(
				'create_posts' => 'do_not_allow',
			),
			'map_meta_cap' => true,
		)
	);
}
add_action( 'init', 'wcool_register_cpt' );

/**
 * Sanitise enquiry titles for the admin list.
 */
function wcool_enquiry_title( $title, $post ) {
	if ( 'wcool_enquiry' === $post->post_type && '' === trim( $title ) ) {
		$phone = get_post_meta( $post->ID, '_wcool_phone', true );
		return sprintf( __( 'Enquiry from %s', 'wcool-aircon' ), $phone ? $phone : __( 'website', 'wcool-aircon' ) );
	}
	return $title;
}
add_filter( 'wp_insert_post_data', 'wcool_enquiry_title_filter', 10, 2 );
function wcool_enquiry_title_filter( $data, $postarr ) {
	if ( 'wcool_enquiry' === $data['post_type'] && '' === trim( $data['post_title'] ) ) {
		$data['post_title'] = sprintf(
			/* translators: %s: phone number supplied by the visitor */
			__( 'Enquiry from %s', 'wcool-aircon' ),
			! empty( $postarr['meta_input']['_wcool_phone'] ) ? $postarr['meta_input']['_wcool_phone'] : __( 'website', 'wcool-aircon' )
		);
	}
	return $data;
}

/* ------------------------------------------------- content compatibility --- */

/**
 * True when the current post carries pre-rendered HTML from the master build
 * (all pages created by the setup routine).
 */
function wcool_is_pre_rendered( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	return $post_id && (bool) get_post_meta( $post_id, '_wcool_page_id', true );
}

/**
 * Keep hand-written blog posts on WordPress' default formatting while our
 * pre-rendered page HTML is passed through untouched (no double <p>, no
 * typographic character substitution).
 */
function wcool_content_autop( $content ) {
	if ( wcool_is_pre_rendered() ) {
		return $content;
	}
	return wpautop( $content );
}

function wcool_content_texturize( $content ) {
	if ( wcool_is_pre_rendered() ) {
		return $content;
	}
	return wptexturize( $content );
}

function wcool_content_smilies( $content ) {
	if ( wcool_is_pre_rendered() ) {
		return $content;
	}
	return convert_smilies( $content );
}

function wcool_swap_content_filters() {
	remove_filter( 'the_content', 'wpautop' );
	remove_filter( 'the_content', 'wptexturize' );
	remove_filter( 'the_content', 'convert_smilies' );
	add_filter( 'the_content', 'wcool_content_autop', 10 );
	add_filter( 'the_content', 'wcool_content_texturize', 10 );
	add_filter( 'the_content', 'wcool_content_smilies', 10 );
}
add_action( 'init', 'wcool_swap_content_filters', 99 );

/**
 * Rank Math Pro compatibility notes (see README):
 * - title-tag support is on; the theme never prints its own title/meta when
 *   Rank Math is active (see wcool_meta_fallback / wcool_document_title).
 * - _rank_math_title / _rank_math_description / _rank_math_focus_keyword are
 *   written by the setup routine from the CSV SEO columns.
 * - the theme emits only page-specific schema (Service, FAQPage) plus
 *   BreadcrumbList/Organization/LocalBusiness when Rank Math is inactive, so
 *   no duplicate or conflicting structured data is produced.
 */
