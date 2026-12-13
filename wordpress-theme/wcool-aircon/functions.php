<?php
/**
 * W COOL AIRCON theme bootstrap.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WCOOL_VERSION', '1.0.0' );
define( 'WCOOL_DIR', get_template_directory() );
define( 'WCOOL_URI', get_template_directory_uri() );
define( 'WCOOL_PHONE', '+65 8627 8810' );
define( 'WCOOL_PHONE_TEL', '+6586278810' );
define( 'WCOOL_WA', 'https://wa.me/6586278810' );
define( 'WCOOL_EMAIL', 'sales@wcoolaircon.com' );

require_once WCOOL_DIR . '/inc/page-data.php';
require_once WCOOL_DIR . '/inc/walker.php';
require_once WCOOL_DIR . '/inc/setup.php';
require_once WCOOL_DIR . '/inc/render.php';
require_once WCOOL_DIR . '/inc/enquiry.php';
require_once WCOOL_DIR . '/inc/install.php';
