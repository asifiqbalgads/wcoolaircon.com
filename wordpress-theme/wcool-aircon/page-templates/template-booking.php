<?php
/**
 * Template Name: W COOL — Booking / Quote Page
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part(
	'template-parts/page-shell',
	null,
	array(
		'append_form' => true,
		'form_title'  => 'Request a quote',
	)
);
get_footer();
