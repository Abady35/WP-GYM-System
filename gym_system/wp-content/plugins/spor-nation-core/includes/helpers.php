<?php
/**
 * Shared helpers used by both the theme and the plugin.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin option defaults.
 *
 * @return array
 */
function sn_setting_defaults() {
	return array(
		'open_hour'     => 8,
		'close_hour'    => 22,
		'slot_minutes'  => 60,
		'book_days'     => 30,
		'referee_fee'   => 150,
		'phone'         => '+90 212 555 34 34',
		'email'         => 'info@spornation.com',
		'address'       => 'Bağdat Caddesi No: 120, Kadıköy / İstanbul',
		'hours_weekday' => '06:00 – 23:00',
		'hours_weekend' => '08:00 – 22:00',
		'instagram'     => 'https://instagram.com/spornation',
		'youtube'       => 'https://youtube.com/@spornation',
		'facebook'      => 'https://facebook.com/spornation',
		'announcement'  => 'Yeni sezon üyeliklerinde ilk ay %20 indirim. SPOR NATION’a katıl.',
		'footer_text'   => 'Gücünü keşfet. Her yaş, her seviye için profesyonel antrenman.',
	);
}

/**
 * Read a SPOR NATION setting.
 *
 * @param string $key     Setting key without the sn_ prefix.
 * @param mixed  $default Optional explicit default.
 * @return mixed
 */
function sn_setting( $key, $default = null ) {
	$defaults = sn_setting_defaults();
	if ( null === $default ) {
		$default = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	}
	return get_option( 'sn_' . $key, $default );
}

/**
 * Update a SPOR NATION setting.
 *
 * @param string $key   Setting key without the sn_ prefix.
 * @param mixed  $value Value.
 */
function sn_update_setting( $key, $value ) {
	update_option( 'sn_' . $key, $value );
}

/**
 * Permalink for a page slug, with a safe fallback.
 *
 * @param string $slug Page slug.
 * @return string
 */
function sn_page_url( $slug ) {
	static $cache = array();
	$slug = trim( $slug, '/' );
	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}
	$found = get_posts(
		array(
			'post_type'              => 'page',
			'post_status'            => 'publish',
			'name'                   => $slug,
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	if ( $found ) {
		$cache[ $slug ] = get_permalink( (int) $found[0] );
	} else {
		$cache[ $slug ] = home_url( '/' . $slug . '/' );
	}
	return $cache[ $slug ];
}

/**
 * Read post meta, accepting keys with or without the _sn_ prefix.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key.
 * @param mixed  $default Default value.
 * @return mixed
 */
function sn_get_meta( $post_id, $key, $default = '' ) {
	$key = ( 0 === strpos( $key, '_sn_' ) ) ? $key : '_sn_' . $key;
	$val = get_post_meta( $post_id, $key, true );
	return ( '' === $val || null === $val ) ? $default : $val;
}

/**
 * Update post meta using the _sn_ prefix.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key.
 * @param mixed  $value   Value.
 */
function sn_update_meta( $post_id, $key, $value ) {
	$key = ( 0 === strpos( $key, '_sn_' ) ) ? $key : '_sn_' . $key;
	update_post_meta( $post_id, $key, $value );
}

/**
 * Format a price in Turkish lira.
 *
 * @param float $amount Amount.
 * @return string
 */
function sn_format_price( $amount ) {
	$amount = (float) $amount;
	if ( $amount <= 0 ) {
		return 'Ücretsiz';
	}
	return number_format_i18n( $amount, 0 ) . ' ₺';
}

/**
 * Format a date in Turkish.
 *
 * @param string $date MySQL date.
 * @return string
 */
function sn_format_date( $date ) {
	$ts = strtotime( $date );
	if ( ! $ts ) {
		return $date;
	}
	$months = array( 1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık' );
	return wp_date( 'j', $ts ) . ' ' . $months[ (int) wp_date( 'n', $ts ) ] . ' ' . wp_date( 'Y', $ts ) . ', ' . wp_date( 'l', $ts );
}

/**
 * Allowed booking statuses.
 *
 * @return array
 */
function sn_booking_statuses() {
	return array(
		'pending'   => 'Onay bekliyor',
		'approved'  => 'Onaylandı',
		'rejected'  => 'Reddedildi',
		'cancelled' => 'İptal edildi',
		'completed' => 'Tamamlandı',
	);
}

/**
 * Human label for a booking status.
 *
 * @param string $status Status key.
 * @return string
 */
function sn_booking_status_label( $status ) {
	$statuses = sn_booking_statuses();
	return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status;
}

/**
 * Equipment model choices used by the 3D showcase.
 *
 * @return array
 */
function sn_equipment_models() {
	return array(
		'dumbbell'  => 'Dambıl',
		'barbell'   => 'Halter (Bar)',
		'kettlebell' => 'Kettlebell',
		'treadmill' => 'Koşu Bandı',
		'ball'      => 'Top',
		'bench'     => 'Bench',
		'rack'      => 'Rack',
		'rower'     => 'Kürek Makinesi',
	);
}

/**
 * Data for the Three.js equipment showcase.
 *
 * @return array
 */
function sn_get_equipment_data() {
	$posts = get_posts(
		array(
			'post_type'      => 'sn_equipment',
			'post_status'    => 'publish',
			'posts_per_page' => 24,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);

	$items = array();
	foreach ( $posts as $post ) {
		$items[] = array(
			'id'          => $post->ID,
			'name'        => get_the_title( $post ),
			'model'       => sn_get_meta( $post->ID, 'model', 'dumbbell' ),
			'description' => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'specs'       => sn_get_meta( $post->ID, 'specs', '' ),
			'url'         => get_permalink( $post ),
			'image'       => get_the_post_thumbnail_url( $post->ID, 'sn-card' ),
		);
	}

	if ( empty( $items ) ) {
		$fallback = array(
			array( 'Dambıl', 'dumbbell', '1–50 kg arası krom kaplı dambıl seti.' ),
			array( 'Olimpik Bar', 'barbell', '20 kg olimpik bar ve 300 kg plaka kapasitesi.' ),
			array( 'Kettlebell', 'kettlebell', 'Fonksiyonel antrenman için 4–48 kg kettlebell.' ),
			array( 'Koşu Bandı', 'treadmill', 'Eğim ve hız kontrollü profesyonel koşu bandı.' ),
			array( 'Slam Topu', 'ball', 'Çekirdek ve patlayıcı güç için slam topu.' ),
		);
		foreach ( $fallback as $i => $row ) {
			$items[] = array(
				'id'          => 0,
				'name'        => $row[0],
				'model'       => $row[1],
				'description' => $row[2],
				'specs'       => '',
				'url'         => '',
				'image'       => '',
			);
		}
	}

	return $items;
}

/**
 * Inline SVG icon set.
 *
 * @param string $name Icon name.
 * @param int    $size Pixel size.
 * @return string
 */
function sn_icon( $name, $size = 24 ) {
	$paths = array(
		'dumbbell'   => '<path d="M6.5 6.5v11M3.5 9v6M17.5 6.5v11M20.5 9v6M6.5 12h11"/>',
		'barbell'    => '<path d="M2 9h3v6H2zM6 7h3v10H6zM15 7h3v10h-3zM19 9h3v6h-3zM9 12h6"/>',
		'kettlebell' => '<path d="M9 7a3 3 0 0 1 6 0M9 7c-2 1.5-3 3.7-3 6a6 6 0 1 0 12 0c0-2.3-1-4.5-3-6M9 7h6"/>',
		'treadmill'  => '<path d="M3 18h13l4-5M3 18l4-9h9M7 9l3 5h4"/><circle cx="18" cy="16" r="2"/>',
		'ball'       => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
		'bench'      => '<path d="M3 8h18v4H3zM5 12v7M19 12v7M5 16h14"/>',
		'rack'       => '<path d="M5 3v18M19 3v18M5 9h14M5 15h14M9 3v18M15 3v18"/>',
		'rower'      => '<path d="M3 17h18M5 17l4-6h7l3 6M9 11V7M9 7h5M4 20h16"/>',
		'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'calendar'   => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
		'check'      => '<path d="m4 12 5 5L20 6"/>',
		'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
		'arrow'      => '<path d="M4 12h16M13 5l7 7-7 7"/>',
		'arrow-down' => '<path d="M12 4v16M5 13l7 7 7-7"/>',
		'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>',
		'users'      => '<circle cx="9" cy="8" r="3.5"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M17 5a3.5 3.5 0 0 1 0 7M22 21c0-3-1.5-5-4-5.5"/>',
		'phone'      => '<path d="M6 3h3l2 5-2.5 1.5a16 16 0 0 0 6 6L16 13l5 2v3a2 2 0 0 1-2.2 2C11 19.4 4.6 13 4 5.2A2 2 0 0 1 6 3z"/>',
		'mail'       => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'map'        => '<path d="M12 21s7-6 7-11a7 7 0 1 0-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'star'       => '<path d="m12 3 2.7 5.6 6.3.9-4.5 4.4 1 6.1-5.5-2.9-5.5 2.9 1-6.1L3 9.5l6.3-.9L12 3z"/>',
		'shield'     => '<path d="M12 3 5 6v6c0 4.5 3 7.8 7 9 4-1.2 7-4.5 7-9V6l-7-3z"/><path d="m9 12 2 2 4-4"/>',
		'heart'      => '<path d="M12 21s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6-8 11-8 11z"/>',
		'ticket'     => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V8z"/><path d="M12 7v10" stroke-dasharray="2 3"/>',
		'accessibility' => '<circle cx="12" cy="5" r="2"/><path d="M4 8h16M12 8v6M12 14l-3 7M12 14l3 7"/>',
		'equipment'  => '<path d="M4 7h4v10H4zM16 7h4v10h-4zM8 12h8M2 10v4M22 10v4"/>',
		'trainer'    => '<circle cx="12" cy="7" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2M8 13l4 4 4-4"/>',
		'program'    => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 9h18M7 13h3M14 13h3M7 17h3M14 17h3"/>',
		'package'    => '<path d="m12 3 8 4v10l-8 4-8-4V7l8-4zM4 7l8 4 8-4M12 11v10"/>',
		'hall'       => '<path d="M3 21V8l9-5 9 5v13M3 21h18M9 21v-6h6v6"/>',
		'amenity'    => '<path d="M4 20V9l8-5 8 5v11M8 20v-5h8v5M8 10h.01M12 10h.01M16 10h.01"/>',
		'x'          => '<path d="M5 5l14 14M19 5 5 19"/>',
		'plus'       => '<path d="M12 5v14M5 12h14"/>',
		'minus'      => '<path d="M5 12h14"/>',
		'menu'       => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'instagram'  => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/>',
		'youtube'    => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3V9z"/>',
		'facebook'   => '<path d="M14 8h3V4h-3a5 5 0 0 0-5 5v3H6v4h3v6h4v-6h3l1-4h-4V9a1 1 0 0 1 1-1z"/>',
		'whatsapp'   => '<path d="M20 11.5a8 8 0 0 1-11.7 7.1L4 20l1.4-4.1A8 8 0 1 1 20 11.5z"/><path d="M9 9c0 3 2.5 5.5 5.5 5.5l1.5-2-2-1-1 1a4 4 0 0 1-2-2l1-1-1-2-2 1.5z"/>',
		'lock'       => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
		'spark'      => '<path d="M12 2v5M12 17v5M2 12h5M17 12h5M5 5l3.5 3.5M15.5 15.5 19 19M19 5l-3.5 3.5M8.5 15.5 5 19"/>',
		'play'       => '<circle cx="12" cy="12" r="9"/><path d="m10 8 6 4-6 4V8z"/>',
		'referee'    => '<circle cx="12" cy="7" r="3.5"/><path d="M5 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2M9 11l3 4 3-4"/>',
		'document'   => '<path d="M6 3h8l4 4v14H6V3z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
	);

	$path = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['spark'];
	$size = (int) $size;

	return sprintf(
		'<svg class="sn-icon sn-icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $name ),
		$size,
		$path
	);
}

/**
 * Sanitize a hex colour.
 *
 * @param string $color Colour.
 * @param string $fallback Fallback.
 * @return string
 */
function sn_sanitize_hex( $color, $fallback = '#c6ff3d' ) {
	$color = sanitize_hex_color( $color );
	return $color ? $color : $fallback;
}

/**
 * Minutes from a HH:MM time.
 *
 * @param string $time Time.
 * @return int
 */
function sn_time_to_minutes( $time ) {
	$parts = explode( ':', (string) $time );
	$h     = isset( $parts[0] ) ? (int) $parts[0] : 0;
	$m     = isset( $parts[1] ) ? (int) $parts[1] : 0;
	return ( $h * 60 ) + $m;
}

/**
 * HH:MM from minutes.
 *
 * @param int $minutes Minutes.
 * @return string
 */
function sn_minutes_to_time( $minutes ) {
	$minutes = max( 0, (int) $minutes );
	return sprintf( '%02d:%02d', intdiv( $minutes, 60 ) % 24, $minutes % 60 );
}

/**
 * Slot length in minutes.
 *
 * @return int
 */
function sn_slot_minutes() {
	$minutes = (int) sn_setting( 'slot_minutes', 60 );
	return $minutes > 0 ? $minutes : 60;
}

/**
 * Booking window in days.
 *
 * @return int
 */
function sn_book_days() {
	$days = (int) sn_setting( 'book_days', 30 );
	return $days > 0 ? $days : 30;
}

/**
 * Referee fee.
 *
 * @return float
 */
function sn_referee_fee() {
	return (float) sn_setting( 'referee_fee', 150 );
}

/**
 * Items for a select: id => label.
 *
 * @param string $post_type Post type.
 * @return array
 */
function sn_post_options( $post_type ) {
	$posts = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
	$out = array();
	foreach ( $posts as $post ) {
		$out[ $post->ID ] = get_the_title( $post );
	}
	return $out;
}

/**
 * Trainer expertises.
 *
 * @param int $trainer_id Trainer ID.
 * @return string[]
 */
function sn_trainer_expertise( $trainer_id ) {
	$raw = sn_get_meta( $trainer_id, 'expertise', '' );
	if ( is_array( $raw ) ) {
		return array_filter( $raw );
	}
	$parts = array_filter( array_map( 'trim', explode( ',', (string) $raw ) ) );
	return $parts;
}

/**
 * A trainer's listed certificates.
 *
 * @param int $trainer_id Trainer ID.
 * @return array
 */
function sn_trainer_certificates( $trainer_id ) {
	$raw = sn_get_meta( $trainer_id, 'certificates', array() );
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$out = array();
	foreach ( $raw as $row ) {
		if ( is_array( $row ) && ! empty( $row['name'] ) ) {
			$out[] = $row;
		} elseif ( is_string( $row ) && '' !== trim( $row ) ) {
			$out[] = array( 'name' => $row, 'year' => '', 'file' => '' );
		}
	}
	return $out;
}

/**
 * A trainer's weekly availability rows.
 *
 * @param int $trainer_id Trainer ID.
 * @return array
 */
function sn_trainer_availability( $trainer_id ) {
	global $wpdb;
	$table = $wpdb->prefix . 'sn_availability';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
		return array();
	}
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE trainer_id = %d AND is_active = 1 ORDER BY day_of_week ASC, start_time ASC", $trainer_id ), ARRAY_A );
	return $rows ? $rows : array();
}

/**
 * Turkish weekday name.
 *
 * @param int $day 0 = Sunday.
 * @return string
 */
function sn_day_name( $day ) {
	$days = array( 'Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi' );
	return isset( $days[ (int) $day ] ) ? $days[ (int) $day ] : '';
}

/**
 * Group availability rows by weekday for display.
 *
 * @param int $trainer_id Trainer ID.
 * @return array day => [start_time, end_time][]
 */
function sn_trainer_week( $trainer_id ) {
	$week = array();
	foreach ( sn_trainer_availability( $trainer_id ) as $row ) {
		$day = (int) $row['day_of_week'];
		if ( ! isset( $week[ $day ] ) ) {
			$week[ $day ] = array();
		}
		$week[ $day ][] = array(
			'start' => substr( $row['start_time'], 0, 5 ),
			'end'   => substr( $row['end_time'], 0, 5 ),
		);
	}
	return $week;
}

/**
 * Programs linked to a package.
 *
 * @param int $package_id Package ID.
 * @return int
 */
function sn_package_program( $package_id ) {
	return (int) sn_get_meta( $package_id, 'program_id', 0 );
}

/**
 * Package session count.
 *
 * @param int $package_id Package ID.
 * @return int
 */
function sn_package_sessions( $package_id ) {
	$sessions = (int) sn_get_meta( $package_id, 'sessions', 1 );
	return $sessions > 0 ? $sessions : 1;
}

/**
 * Package validity in days.
 *
 * @param int $package_id Package ID.
 * @return int
 */
function sn_package_validity( $package_id ) {
	$days = (int) sn_get_meta( $package_id, 'validity_days', 30 );
	return $days > 0 ? $days : 30;
}

/**
 * A member's active package rows.
 *
 * @param int $user_id User ID.
 * @return array
 */
function sn_user_packages( $user_id ) {
	global $wpdb;
	$table = $wpdb->prefix . 'sn_member_packages';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
		return array();
	}
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$table} WHERE user_id = %d AND status = 'active' ORDER BY purchased_at DESC",
			$user_id
		),
		ARRAY_A
	);
	$out = array();
	foreach ( (array) $rows as $row ) {
		$row['remaining'] = max( 0, (int) $row['total_sessions'] - (int) $row['used_sessions'] );
		if ( $row['expires_at'] && strtotime( $row['expires_at'] ) < current_time( 'timestamp' ) ) {
			$row['remaining'] = 0;
			$row['status']    = 'expired';
		}
		if ( $row['remaining'] > 0 ) {
			$out[] = $row;
		}
	}
	return $out;
}

/**
 * Is the current visitor allowed to book?
 *
 * @return bool
 */
function sn_can_book() {
	return is_user_logged_in();
}

/**
 * Program / package price.
 *
 * @param int    $post_id Post ID.
 * @param string $type    program|package.
 * @return float
 */
function sn_price_of( $post_id, $type = 'program' ) {
	$price = (float) sn_get_meta( $post_id, 'price', 0 );
	return $price;
}

/**
 * Program type label.
 *
 * @param int $program_id Program ID.
 * @return string
 */
function sn_program_type_label( $program_id ) {
	$type = sn_get_meta( $program_id, 'type', 'individual' );
	if ( 'group' === $type ) {
		$capacity = (int) sn_get_meta( $program_id, 'capacity', 8 );
		return $capacity . ' kişilik grup';
	}
	return 'Bireysel';
}

/**
 * Featured flag for packages.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function sn_is_featured( $post_id ) {
	return (bool) sn_get_meta( $post_id, 'featured', 0 );
}

/**
 * IDs of an editable gallery field.
 *
 * @param int $post_id Post ID.
 * @return int[]
 */
function sn_gallery_ids( $post_id ) {
	$raw = sn_get_meta( $post_id, 'gallery', array() );
	if ( is_string( $raw ) ) {
		$raw = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
	}
	return is_array( $raw ) ? array_values( array_filter( array_map( 'absint', $raw ) ) ) : array();
}

/**
 * Render a notice.
 *
 * @param string $message Message.
 * @param string $type    info|success|error|warning.
 */
function sn_notice( $message, $type = 'info' ) {
	if ( ! $message ) {
		return;
	}
	printf(
		'<div class="sn-alert sn-alert--%1$s" role="%4$s">%2$s<span>%3$s</span></div>',
		esc_attr( $type ),
		sn_icon( 'info' === $type ? 'check-circle' : ( 'success' === $type ? 'check-circle' : 'shield' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html( $message ),
		esc_attr( 'error' === $type ? 'alert' : 'status' )
	);
}
