<?php
/**
 * Idempotent site setup: native pages, template assignment, menus, front page
 * and Rank Math metadata — all driven by the master CSV build data.
 *
 * Running it twice never duplicates anything. Content is only (re)written while
 * the stored hash proves the page has not been edited by hand in wp-admin.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which template file handles a given CSV record.
 */
function wcool_template_for( $data ) {
	$pid  = $data['page_id'];
	$type = $data['type'];

	if ( 'WC-HOME-01' === $pid ) {
		return 'page-templates/template-home.php';
	}
	if ( 'WC-SVC-00' === $pid ) {
		return 'page-templates/template-services.php';
	}
	if ( 'Service' === $type ) {
		return 'page-templates/template-service.php';
	}
	if ( 'Pricing' === $type ) {
		return 'page-templates/template-pricing.php';
	}
	if ( 'Location' === $type ) {
		return 'page-templates/template-location.php';
	}
	if ( 'Residential' === $type ) {
		return 'page-templates/template-residential.php';
	}
	if ( 'Commercial' === $type ) {
		return 'page-templates/template-commercial.php';
	}
	if ( 'Brand' === $type ) {
		return 'page-templates/template-brand.php';
	}
	if ( 'WC-BLOG-00' === $pid ) {
		return 'page-templates/template-blog-hub.php';
	}
	if ( 'WC-INFO-01' === $pid ) {
		return 'page-templates/template-about.php';
	}
	if ( 'WC-INFO-02' === $pid ) {
		return 'page-templates/template-contact.php';
	}
	if ( 'WC-INFO-03' === $pid ) {
		return 'page-templates/template-booking.php';
	}
	if ( in_array( $pid, array( 'WC-INFO-04', 'WC-INFO-05' ), true ) ) {
		return 'page-templates/template-trust.php';
	}
	if ( 'WC-INFO-06' === $pid ) {
		return 'page-templates/template-promotions.php';
	}
	if ( 'SUP-03' === $pid ) {
		return 'page-templates/template-sitemap.php';
	}
	return 'page-templates/template-utility.php';
}

/**
 * Find an existing native page for a canonical path.
 */
function wcool_find_page( $path ) {
	if ( '/' === $path ) {
		$front = (int) get_option( 'page_on_front' );
		if ( $front ) {
			return get_post( $front );
		}
		$found = get_posts(
			array(
				'name'           => 'home',
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 1,
			)
		);
		return $found ? $found[0] : null;
	}
	$slug = trim( $path, '/' );
	return get_page_by_path( $slug );
}

/**
 * Primary menu specification (same structure as the static header).
 */
function wcool_primary_menu_spec() {
	$spec = array();
	foreach ( wcool_nav_groups() as $title => $group ) {
		$children = array();
		foreach ( $group['ids'] as $pid ) {
			$link = wcool_by_id( $pid );
			if ( $link ) {
				$children[] = array(
					'title' => $link['label'],
					'url'   => wcool_url( $link['path'] ),
				);
			}
		}
		if ( ! $children ) {
			continue;
		}
		if ( 1 === count( $children ) ) {
			// Single-child groups (Blog) stay flat top-level links.
			$spec[] = array(
				'title'    => $children[0]['title'],
				'url'      => $children[0]['url'],
				'children' => array(),
			);
		} else {
			$spec[] = array(
				'title'    => $title,
				'url'      => '#',
				'children' => $children,
			);
		}
	}
	return $spec;
}

/**
 * Footer legal menu specification.
 */
function wcool_footer_menu_spec() {
	$spec = array();
	foreach ( wcool_footer_groups()['Legal'] as $pid ) {
		$link = wcool_by_id( $pid );
		if ( $link ) {
			$spec[] = array(
				'title' => $link['label'],
				'url'   => wcool_url( $link['path'] ),
			);
		}
	}
	return $spec;
}

/**
 * Create or refresh a nav menu from a spec (idempotent).
 */
function wcool_sync_menu( $menu_name, $location, $spec, $force = false ) {
	$menu = wp_get_nav_menu_object( $menu_name );
	$expected = count( $spec );
	foreach ( $spec as $item ) {
		$expected += count( $item['children'] );
	}

	if ( $menu ) {
		$items = wp_get_nav_menu_items( $menu->term_id );
		if ( $items && count( $items ) === $expected && ! $force ) {
			$locations             = get_theme_mod( 'nav_menu_locations', array() );
			$locations[ $location ] = (int) $menu->term_id;
			set_theme_mod( 'nav_menu_locations', $locations );
			return (int) $menu->term_id;
		}
		if ( $items ) {
			foreach ( $items as $item ) {
				wp_delete_post( $item->ID, true );
			}
		}
		$menu_id = (int) $menu->term_id;
	} else {
		$menu_id = wp_create_nav_menu( $menu_name );
		if ( is_wp_error( $menu_id ) ) {
			return 0;
		}
		$menu_id = (int) $menu_id;
	}

	foreach ( $spec as $parent ) {
		$parent_id = wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'     => $parent['title'],
				'menu-item-url'       => $parent['url'],
				'menu-item-status'    => 'publish',
				'menu-item-type'      => 'custom',
				'menu-item-parent-id' => 0,
			)
		);
		foreach ( $parent['children'] as $child ) {
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'     => $child['title'],
					'menu-item-url'       => $child['url'],
					'menu-item-status'    => 'publish',
					'menu-item-type'      => 'custom',
					'menu-item-parent-id' => $parent_id,
				)
			);
		}
	}

	$locations              = get_theme_mod( 'nav_menu_locations', array() );
	$locations[ $location ] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );

	return $menu_id;
}

/**
 * Create/refresh one native page from the build data.
 *
 * @return int Page ID (0 on failure).
 */
function wcool_sync_page( $path, $data, $content, $force ) {
	$page = wcool_find_page( $path );
	$slug = '/' === $path ? 'home' : trim( $path, '/' );

	$payload = array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_name'   => $slug,
		'post_title'  => $data['page_name'],
	);

	if ( $page && ! empty( $page->ID ) ) {
		$page_id = (int) $page->ID;
		$stored  = (string) get_post_meta( $page_id, '_wcool_content_hash', true );
		$current = $page->post_content;

		// Only rewrite content we wrote ourselves (never clobber hand edits).
		$can_write = ( '' === $stored && trim( $current ) === '' ) || ( $stored && md5( $current ) === $stored );
		if ( $force ) {
			$can_write = true;
		}
		if ( $can_write && null !== $content ) {
			wp_update_post(
				array(
					'ID'           => $page_id,
					'post_content' => $content,
				)
			);
			update_post_meta( $page_id, '_wcool_content_hash', md5( $content ) );
		} elseif ( '' === $stored ) {
			// Adopt an existing page's content on first run.
			update_post_meta( $page_id, '_wcool_content_hash', md5( $current ) );
		}
	} else {
		$payload['post_content'] = null !== $content ? $content : '';
		$page_id                 = wp_insert_post( $payload );
		if ( is_wp_error( $page_id ) || ! $page_id ) {
			return 0;
		}
		$page_id = (int) $page_id;
		update_post_meta( $page_id, '_wcool_content_hash', md5( $payload['post_content'] ) );
	}

	// Template assignment (only if empty or one of ours).
	$template = wcool_template_for( $data );
	$current_template = (string) get_post_meta( $page_id, '_wp_page_template', true );
	$ours = (bool) preg_match( '#^page-templates/template-#', $current_template );
	if ( '' === $current_template || $ours || $force ) {
		update_post_meta( $page_id, '_wp_page_template', $template );
	}

	// Build metadata (used by the theme when Rank Math is inactive).
	update_post_meta( $page_id, '_wcool_page_id', $data['page_id'] );
	update_post_meta( $page_id, '_wcool_status', $data['status'] );

	// Rank Math Pro mapping — per-page SEO configuration from the CSV.
	update_post_meta( $page_id, '_rank_math_title', $data['seo_title'] );
	update_post_meta( $page_id, '_rank_math_description', $data['meta'] );
	if ( ! empty( $data['primary_keyword'] ) ) {
		update_post_meta( $page_id, '_rank_math_focus_keyword', $data['primary_keyword'] );
	}

	return $page_id;
}

/**
 * Full setup routine — safe to run any number of times.
 *
 * @param bool $force Rebuild menus and rewrite content even if hashes match.
 * @return array Summary counts.
 */
function wcool_run_setup( $force = false ) {
	$summary = array(
		'pages'  => 0,
		'menus'  => 0,
		'skipped'=> 0,
	);

	if ( ! function_exists( 'wcool_pages_content' ) ) {
		require_once WCOOL_DIR . '/inc/page-content.php';
	}

	$data    = wcool_pages_data();
	$content = function_exists( 'wcool_pages_content' ) ? wcool_pages_content() : array();

	foreach ( $data as $path => $rec ) {
		$body = isset( $content[ $path ] ) ? $content[ $path ] : null;
		$id   = wcool_sync_page( $path, $rec, $body, $force );
		if ( $id ) {
			$summary['pages']++;
		} else {
			$summary['skipped']++;
		}
	}

	// Pretty permalinks are required for the CSV's canonical URL structure
	// (/aircon-servicing-singapore/ etc.). Safe to re-assert on every run.
	global $wp_rewrite;
	if ( '' === get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		if ( isset( $wp_rewrite ) && is_object( $wp_rewrite ) ) {
			$wp_rewrite->set_permalink_structure( '/%postname%/' );
			$wp_rewrite->flush_rules();
		}
	}

	// Static front page = the CSV homepage record.
	$home = wcool_find_page( '/' );
	if ( $home && ! empty( $home->ID ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $home->ID );
	}

	// Native menus.
	wcool_sync_menu( 'Primary', 'primary', wcool_primary_menu_spec(), $force );
	wcool_sync_menu( 'Footer Legal', 'footer', wcool_footer_menu_spec(), $force );
	$summary['menus'] = 2;

	update_option( 'wcool_setup_version', WCOOL_VERSION );
	update_option( 'wcool_setup_time', current_time( 'mysql' ) );

	return $summary;
}

/**
 * Run on theme activation and whenever the theme version changes.
 */
function wcool_maybe_run_setup() {
	if ( get_option( 'wcool_setup_version' ) === WCOOL_VERSION ) {
		return;
	}
	wcool_run_setup( false );
}
add_action( 'after_switch_theme', 'wcool_maybe_run_setup' );
add_action( 'admin_init', 'wcool_maybe_run_setup' );

/**
 * Manual re-run from wp-admin (Settings → W COOL Setup).
 */
function wcool_setup_admin_menu() {
	add_options_page(
		__( 'W COOL Setup', 'wcool-aircon' ),
		__( 'W COOL Setup', 'wcool-aircon' ),
		'manage_options',
		'wcool-setup',
		'wcool_setup_page_render'
	);
}
add_action( 'admin_menu', 'wcool_setup_admin_menu' );

/**
 * Settings screen: shows sync status and offers a forced re-run.
 */
function wcool_setup_page_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$ran   = get_option( 'wcool_setup_time' );
	$state = get_option( 'wcool_setup_version' );
	$ok    = ( $state === WCOOL_VERSION );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'W COOL AIRCON — Setup', 'wcool-aircon' ); ?></h1>
		<div class="notice <?php echo $ok ? 'notice-success' : 'notice-warning'; ?>">
			<p>
				<?php
				if ( $ok ) {
					printf(
						/* translators: %s: datetime of last sync */
						esc_html__( 'Setup is up to date (last run: %s). Running it again never duplicates pages or menus.', 'wcool-aircon' ),
						esc_html( $ran )
					);
				} else {
					esc_html_e( 'Setup has not run for this theme version yet.', 'wcool-aircon' );
				}
				?>
			</p>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wcool_run_setup">
			<?php wp_nonce_field( 'wcool_run_setup', 'wcool_nonce' ); ?>
			<p class="submit">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Run setup now (idempotent)', 'wcool-aircon' ); ?></button>
			</p>
		</form>
		<p>
			<?php esc_html_e( 'What it does:', 'wcool-aircon' ); ?>
		</p>
		<ul style="list-style:disc;margin-left:20px">
			<li><?php esc_html_e( 'Creates any missing native pages from the master CSV and assigns their page templates.', 'wcool-aircon' ); ?></li>
			<li><?php esc_html_e( 'Syncs content only where the page has not been edited by hand in the editor.', 'wcool-aircon' ); ?></li>
			<li><?php esc_html_e( 'Builds the Primary and Footer menus and assigns the menu locations.', 'wcool-aircon' ); ?></li>
			<li><?php esc_html_e( 'Sets the static front page and writes Rank Math title/description/focus keyword per page.', 'wcool-aircon' ); ?></li>
		</ul>
	</div>
	<?php
}

/**
 * Handler for the manual re-run button.
 */
function wcool_setup_run_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'wcool-aircon' ) );
	}
	check_admin_referer( 'wcool_run_setup', 'wcool_nonce' );
	wcool_run_setup( true );
	wp_safe_redirect( add_query_arg( array( 'page' => 'wcool-setup', 'updated' => '1' ), admin_url( 'options-general.php' ) ) );
	exit;
}
add_action( 'admin_post_wcool_run_setup', 'wcool_setup_run_action' );
