<?php
/**
 * Template Name: W COOL — Contact Page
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
		'form_title'  => 'Send us a message',
	)
);
get_footer();
