<?php
/**
 * Secure enquiry handling for the strict four-field form
 * (Name · Phone · Service Type · Description).
 *
 * Nonce-verified, honeypot-protected, fully sanitised. Submissions are stored
 * as private "Enquiry" posts and emailed to the sales inbox — there is never a
 * fake success message.
 *
 * @package Wcool_Aircon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validate + persist a submission, then redirect.
 */
function wcool_handle_enquiry() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/booking/' );

	if ( ! isset( $_POST['wcool_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wcool_nonce'] ) ), 'wcool_enquiry' ) ) {
		wp_safe_redirect( add_query_arg( 'enquiry', 'expired', $back ) );
		exit;
	}

	// Honeypot: real users never fill this field.
	if ( ! empty( $_POST['website'] ) ) {
		wp_safe_redirect( home_url( '/thank-you/' ) );
		exit;
	}

	$name        = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$phone       = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$service     = isset( $_POST['service'] ) ? sanitize_text_field( wp_unslash( $_POST['service'] ) ) : '';
	$description = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';

	$phone = preg_replace( '/[^0-9+\-\s()]/', '', $phone );

	$errors = array();
	if ( mb_strlen( $name ) < 2 ) {
		$errors[] = 'name';
	}
	if ( ! preg_match( '/^\+?[0-9][0-9\s\-()]{6,19}$/', $phone ) ) {
		$errors[] = 'phone';
	}
	if ( '' === $service ) {
		$errors[] = 'service';
	}
	if ( '' === $description ) {
		$errors[] = 'description';
	}

	if ( $errors ) {
		wp_safe_redirect( add_query_arg( 'enquiry', 'invalid', $back ) );
		exit;
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => 'wcool_enquiry',
			'post_status' => 'private',
			'post_title'  => sprintf( 'Enquiry from %s — %s', $name, $service ),
			'post_content' => $description,
			'meta_input'  => array(
				'_wcool_name'        => $name,
				'_wcool_phone'       => $phone,
				'_wcool_service'     => $service,
				'_wcool_description' => $description,
				'_wcool_source'      => wp_get_referer() ? esc_url_raw( wp_get_referer() ) : '',
			),
		)
	);

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		wp_safe_redirect( add_query_arg( 'enquiry', 'failed', $back ) );
		exit;
	}

	$subject = sprintf( '[W COOL AIRCON] New enquiry — %s (%s)', $service, $phone );
	$body    = "Name: {$name}\nPhone: {$phone}\nService: {$service}\n\nDescription:\n{$description}\n\n"
		. 'Source: ' . ( wp_get_referer() ? wp_get_referer() : 'direct' ) . "\n"
		. 'Stored as private post #' . $post_id . "\n";

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	wp_mail( WCOOL_EMAIL, $subject, $body, $headers );

	wp_safe_redirect( home_url( '/thank-you/' ) );
	exit;
}
add_action( 'admin_post_wcool_enquiry', 'wcool_handle_enquiry' );
add_action( 'admin_post_nopriv_wcool_enquiry', 'wcool_handle_enquiry' );

/**
 * Surface submission feedback on the form pages (real redirects, no fakes).
 */
function wcool_enquiry_feedback() {
	if ( is_admin() ) {
		return;
	}
	$state = isset( $_GET['enquiry'] ) ? sanitize_key( wp_unslash( $_GET['enquiry'] ) ) : '';
	if ( '' === $state ) {
		return;
	}
	$map = array(
		'invalid' => 'Please complete all four fields correctly, then try again.',
		'expired' => 'Your session expired — please resubmit the form.',
		'failed'  => 'We could not store your request. Please WhatsApp +65 8627 8810 instead.',
	);
	$text = isset( $map[ $state ] ) ? $map[ $state ] : '';
	if ( $text ) {
		printf(
			'<script>window.addEventListener("DOMContentLoaded",function(){var s=document.querySelector(".form-status");if(s){s.className="form-status is-visible form-status--err";s.textContent=%s;}});</script>',
			wp_json_encode( $text )
		);
	}
}
add_action( 'wp_footer', 'wcool_enquiry_feedback', 5 );
