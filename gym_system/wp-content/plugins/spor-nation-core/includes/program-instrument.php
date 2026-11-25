<?php
/**
 * Program instrument: a physical gauge whose readings come from the program.
 *
 * @package SporNationCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the gauge for one program.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function sn_program_instrument_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'sn_program_instrument' );
	$id   = absint( $atts['id'] );
	if ( ! $id || 'sn_program' !== get_post_type( $id ) ) {
		return '';
	}

	$file = get_template_directory() . '/assets/svg/program-' . sanitize_key( get_post( $id )->post_name ) . '.svg';
	if ( ! is_readable( $file ) ) {
		return '';
	}
	$svg = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( false === $svg ) {
		return '';
	}
	$svg = preg_replace( '/^\s*<\?xml[^>]*\?>/', '', $svg );

	$duration = (string) sn_get_meta( $id, 'duration' );
	$level    = (string) sn_get_meta( $id, 'level' );
	$capacity = (int) sn_get_meta( $id, 'capacity' );
	$levels   = array(
		'beginner'     => 'Başlangıç',
		'intermediate' => 'Orta',
		'advanced'     => 'İleri',
		'all'          => 'Tüm seviyeler',
	);

	return '<figure class="sn-program-gauge">' . $svg .
		'<figcaption>' . esc_html( get_the_title( $id ) ) . ' — ' .
		esc_html( isset( $levels[ $level ] ) ? $levels[ $level ] : $level ) . ' · ' .
		esc_html( $duration ) . ' · ' .
		esc_html( $capacity > 1 ? $capacity . ' kişilik sınıf' : 'birebir seans' ) .
		'</figcaption></figure>';
}
add_shortcode( 'sn_program_instrument', 'sn_program_instrument_shortcode' );
