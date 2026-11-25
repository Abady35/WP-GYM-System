<?php
/**
 * Expose safe custom fields in the WordPress REST API and admin editor.
 * Private data (e-mail, phone, birthdate, certificates) is deliberately excluded.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register post meta for REST and block-editor visibility.
 *
 * @return void
 */
function sn_register_rest_meta() {
	$fields = array(
		'sn_trainer'   => array( 'role', 'experience', 'expertise', 'quote' ),
		'sn_program'   => array( 'type', 'level', 'duration', 'capacity', 'price', 'days', 'includes' ),
		'sn_package'   => array( 'program_id', 'sessions', 'price', 'validity_days', 'featured', 'perks' ),
		'sn_hall'      => array( 'sport', 'court_no', 'capacity', 'hourly_price', 'size', 'referee', 'features', 'gallery' ),
		'sn_equipment' => array( 'model', 'brand', 'specs' ),
		'sn_amenity'   => array( 'icon', 'short' ),
	);
	$auth = function ( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	};
	foreach ( $fields as $post_type => $keys ) {
		foreach ( $keys as $key ) {
			register_post_meta(
				$post_type,
				'_sn_' . $key,
				array(
					'single'            => true,
					'type'              => 'string',
					'show_in_rest'      => true,
					'auth_callback'     => $auth,
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
		}
	}
}
add_action( 'init', 'sn_register_rest_meta', 12 );
