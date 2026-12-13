<?php
/**
 * Default page template — delegates to the shared shell.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-shell', null, array() );
get_footer();
