<?php
/**
 * Booking engine: PT sessions, hall rentals, packages and AJAX endpoints.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Map a booking type to its table.
 *
 * @param string $type pt|hall.
 * @return string
 */
function sn_booking_table( $type ) {
	global $wpdb;
	return $wpdb->prefix . ( 'hall' === $type ? 'sn_hall_bookings' : 'sn_pt_bookings' );
}

/**
 * Normalise the booking type.
 *
 * @param string $type Type.
 * @return string
 */
function sn_booking_type( $type ) {
	return 'hall' === $type ? 'hall' : 'pt';
}

/**
 * Assign a package to a member.
 *
 * @param int    $user_id    User ID.
 * @param int    $package_id Package post ID.
 * @param string $note       Note.
 * @return int|WP_Error
 */
function sn_assign_package( $user_id, $package_id, $note = '' ) {
	global $wpdb;
	$package = get_post( $package_id );
	if ( ! $package || 'sn_package' !== $package->post_type ) {
		return new WP_Error( 'sn_invalid_package', 'Paket bulunamadı.' );
	}
	$sessions = sn_package_sessions( $package_id );
	$days     = sn_package_validity( $package_id );
	$now      = current_time( 'mysql' );
	$expires  = gmdate( 'Y-m-d H:i:s', strtotime( $now . ' +' . $days . ' days' ) );

	$ok = $wpdb->insert(
		$wpdb->prefix . 'sn_member_packages',
		array(
			'user_id'       => (int) $user_id,
			'package_id'    => (int) $package_id,
			'total_sessions' => $sessions,
			'used_sessions' => 0,
			'purchased_at'  => $now,
			'expires_at'    => $expires,
			'status'        => 'active',
			'note'          => $note,
		),
		array( '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
	);

	if ( ! $ok ) {
		return new WP_Error( 'sn_package_failed', 'Paket atanamadı.' );
	}
	$row_id = (int) $wpdb->insert_id;
	do_action( 'sn_package_assigned', (int) $user_id, (int) $package_id, $row_id );
	return $row_id;
}

/**
 * Find a usable package row for a member and package.
 *
 * @param int $user_id    User ID.
 * @param int $package_id Package ID.
 * @return array|null
 */
function sn_find_member_package( $user_id, $package_id ) {
	foreach ( sn_user_packages( $user_id ) as $row ) {
		if ( (int) $row['package_id'] === (int) $package_id && (int) $row['remaining'] > 0 ) {
			return $row;
		}
	}
	// A package without a specific package post (walk-in credit) is not supported.
	return null;
}

/**
 * Create a PT booking request.
 *
 * @param array $args Request data.
 * @return int|WP_Error
 */
function sn_create_pt_booking( $args ) {
	global $wpdb;

	$user_id    = get_current_user_id();
	$trainer_id = isset( $args['trainer_id'] ) ? absint( $args['trainer_id'] ) : 0;
	$program_id = isset( $args['program_id'] ) ? absint( $args['program_id'] ) : 0;
	$package_id = isset( $args['package_id'] ) ? absint( $args['package_id'] ) : 0;
	$date       = sn_validate_date( isset( $args['date'] ) ? $args['date'] : '' );
	$time       = sanitize_text_field( isset( $args['time'] ) ? $args['time'] : '' );
	$notes      = sanitize_textarea_field( isset( $args['notes'] ) ? $args['notes'] : '' );

	if ( ! $user_id ) {
		return new WP_Error( 'sn_login', 'Randevu almak için giriş yapmalısınız.' );
	}
	if ( ! $date ) {
		return new WP_Error( 'sn_date', 'Geçerli bir tarih seçin (en fazla ' . sn_book_days() . ' gün sonrası).' );
	}
	if ( ! $time || ! preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
		return new WP_Error( 'sn_time', 'Geçerli bir saat seçin.' );
	}
	if ( ! $trainer_id || 'sn_trainer' !== get_post_type( $trainer_id ) || 'publish' !== get_post_status( $trainer_id ) ) {
		return new WP_Error( 'sn_trainer', 'Eğitmen bulunamadı.' );
	}
	if ( $program_id && 'sn_program' !== get_post_type( $program_id ) ) {
		return new WP_Error( 'sn_program', 'Program bulunamadı.' );
	}
	if ( $package_id && 'sn_package' !== get_post_type( $package_id ) ) {
		return new WP_Error( 'sn_package', 'Paket bulunamadı.' );
	}
	if ( ! $program_id && ! $package_id ) {
		return new WP_Error( 'sn_item', 'Bir program veya paket seçin.' );
	}

	$member_package_id = 0;
	$package_row       = null;
	if ( $package_id ) {
		$package_row = sn_find_member_package( $user_id, $package_id );
		if ( ! $package_row ) {
			return new WP_Error( 'sn_no_credit', 'Bu paket için kullanılabilir seans krediniz yok. Lütfen resepsiyonla iletişime geçin.' );
		}
		$member_package_id = (int) $package_row['id'];
		if ( ! $program_id ) {
			$program_id = sn_package_program( $package_id );
		}
	}

	$slots = sn_available_pt_slots( $trainer_id, $date, $program_id, $package_id );
	$valid = false;
	foreach ( $slots as $slot ) {
		if ( $slot['time'] === $time && $slot['available'] ) {
			$valid = true;
			break;
		}
	}
	if ( ! $valid ) {
		return new WP_Error( 'sn_taken', 'Seçtiğiniz saat artık uygun değil. Lütfen başka bir saat seçin.' );
	}

	$duplicate = $wpdb->get_var(
		$wpdb->prepare(
			'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'sn_pt_bookings WHERE user_id = %d AND trainer_id = %d AND booking_date = %s AND start_time = %s AND status IN (\'pending\',\'approved\')',
			$user_id,
			$trainer_id,
			$date,
			$time . ':00'
		)
	);
	if ( $duplicate ) {
		return new WP_Error( 'sn_duplicate', 'Bu saatte zaten bir randevunuz var.' );
	}

	$length = sn_slot_minutes();
	$now    = current_time( 'mysql' );
	$ok     = $wpdb->insert(
		$wpdb->prefix . 'sn_pt_bookings',
		array(
			'user_id'           => $user_id,
			'trainer_id'        => $trainer_id,
			'program_id'        => $program_id,
			'package_id'        => $package_id,
			'member_package_id' => $member_package_id,
			'booking_date'      => $date,
			'start_time'        => $time . ':00',
			'end_time'          => sn_minutes_to_time( sn_time_to_minutes( $time ) + $length ) . ':00',
			'seats'             => 1,
			'status'            => 'pending',
			'credit_used'       => 0,
			'notes'             => $notes,
			'created_at'        => $now,
			'updated_at'        => $now,
		),
		array( '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s' )
	);

	if ( ! $ok ) {
		return new WP_Error( 'sn_db', 'Randevu kaydedilemedi. Lütfen tekrar deneyin.' );
	}

	$booking_id = (int) $wpdb->insert_id;
	sn_notify_new_booking( 'pt', $booking_id );
	return $booking_id;
}

/**
 * Create a hall booking request.
 *
 * @param array $args Request data.
 * @return int|WP_Error
 */
function sn_create_hall_booking( $args ) {
	global $wpdb;

	$user_id = get_current_user_id();
	$hall_id = isset( $args['hall_id'] ) ? absint( $args['hall_id'] ) : 0;
	$date    = sn_validate_date( isset( $args['date'] ) ? $args['date'] : '' );
	$time    = sanitize_text_field( isset( $args['time'] ) ? $args['time'] : '' );
	$referee = ! empty( $args['referee'] ) ? 1 : 0;
	$notes   = sanitize_textarea_field( isset( $args['notes'] ) ? $args['notes'] : '' );

	if ( ! $user_id ) {
		return new WP_Error( 'sn_login', 'Rezervasyon için giriş yapmalısınız.' );
	}
	if ( ! $date ) {
		return new WP_Error( 'sn_date', 'Geçerli bir tarih seçin.' );
	}
	if ( ! $time || ! preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
		return new WP_Error( 'sn_time', 'Geçerli bir saat seçin.' );
	}
	if ( ! $hall_id || 'sn_hall' !== get_post_type( $hall_id ) || 'publish' !== get_post_status( $hall_id ) ) {
		return new WP_Error( 'sn_hall', 'Salon bulunamadı.' );
	}

	if ( $referee && ! sn_get_meta( $hall_id, 'referee', 1 ) ) {
		return new WP_Error( 'sn_referee', 'Bu salon için hakem hizmeti sunulmuyor.' );
	}

	$slots = sn_available_hall_slots( $hall_id, $date );
	$valid = false;
	foreach ( $slots as $slot ) {
		if ( $slot['time'] === $time && $slot['available'] ) {
			$valid = true;
			break;
		}
	}
	if ( ! $valid ) {
		return new WP_Error( 'sn_taken', 'Seçtiğiniz saat artık uygun değil. Lütfen başka bir saat seçin.' );
	}

	$duplicate = $wpdb->get_var(
		$wpdb->prepare(
			'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'sn_hall_bookings WHERE user_id = %d AND hall_id = %d AND booking_date = %s AND start_time = %s AND status IN (\'pending\',\'approved\')',
			$user_id,
			$hall_id,
			$date,
			$time . ':00'
		)
	);
	if ( $duplicate ) {
		return new WP_Error( 'sn_duplicate', 'Bu saatte zaten bir rezervasyonunuz var.' );
	}

	$length = sn_slot_minutes();
	$now    = current_time( 'mysql' );
	$ok     = $wpdb->insert(
		$wpdb->prefix . 'sn_hall_bookings',
		array(
			'user_id'      => $user_id,
			'hall_id'      => $hall_id,
			'booking_date' => $date,
			'start_time'   => $time . ':00',
			'end_time'     => sn_minutes_to_time( sn_time_to_minutes( $time ) + $length ) . ':00',
			'referee'      => $referee,
			'status'       => 'pending',
			'notes'        => $notes,
			'created_at'   => $now,
			'updated_at'   => $now,
		),
		array( '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
	);

	if ( ! $ok ) {
		return new WP_Error( 'sn_db', 'Rezervasyon kaydedilemedi. Lütfen tekrar deneyin.' );
	}

	$booking_id = (int) $wpdb->insert_id;
	sn_notify_new_booking( 'hall', $booking_id );
	return $booking_id;
}

/**
 * Read a single booking.
 *
 * @param string $type pt|hall.
 * @param int    $id   Booking ID.
 * @return array|null
 */
function sn_get_booking( $type, $id ) {
	global $wpdb;
	$type  = sn_booking_type( $type );
	$table = sn_booking_table( $type );
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	return $row ? $row : null;
}

/**
 * List bookings.
 *
 * @param string $type   pt|hall|all.
 * @param array  $args   Filters: status, user_id, trainer_id, hall_id, date_from, date_to, limit, offset.
 * @return array
 */
function sn_get_bookings( $type = 'all', $args = array() ) {
	global $wpdb;
	$types = 'all' === $type ? array( 'pt', 'hall' ) : array( sn_booking_type( $type ) );
	$rows  = array();

	$defaults = array(
		'status'     => '',
		'user_id'    => 0,
		'trainer_id' => 0,
		'hall_id'    => 0,
		'date_from'  => '',
		'date_to'    => '',
		'limit'      => 50,
		'offset'     => 0,
		'order'      => 'DESC',
	);

	$args = array_merge( $defaults, $args );

	foreach ( $types as $t ) {
		$table  = sn_booking_table( $t );
		$where  = array( '1=1' );
		$params = array();
		if ( $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}
		if ( $args['user_id'] ) {
			$where[]  = 'user_id = %d';
			$params[] = $args['user_id'];
		}
		if ( 'pt' === $t && $args['trainer_id'] ) {
			$where[]  = 'trainer_id = %d';
			$params[] = $args['trainer_id'];
		}
		if ( 'hall' === $t && $args['hall_id'] ) {
			$where[]  = 'hall_id = %d';
			$params[] = $args['hall_id'];
		}
		if ( $args['date_from'] ) {
			$where[]  = 'booking_date >= %s';
			$params[] = $args['date_from'];
		}
		if ( $args['date_to'] ) {
			$where[]  = 'booking_date <= %s';
			$params[] = $args['date_to'];
		}
		$order = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
		$sql   = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . " ORDER BY booking_date {$order}, start_time {$order} LIMIT %d OFFSET %d";
		$params[] = (int) $args['limit'];
		$params[] = (int) $args['offset'];
		$found    = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
		foreach ( (array) $found as $row ) {
			$row['_type'] = $t;
			$rows[]       = $row;
		}
	}

	$desc = 'ASC' !== strtoupper( $args['order'] );
	usort(
		$rows,
		function ( $a, $b ) use ( $desc ) {
			$cmp = strcmp( $a['booking_date'] . ' ' . $a['start_time'], $b['booking_date'] . ' ' . $b['start_time'] );
			return $desc ? -$cmp : $cmp;
		}
	);

	return $rows;
}

/**
 * Update a booking status.
 *
 * @param string $type       pt|hall.
 * @param int    $id         Booking ID.
 * @param string $status     Status.
 * @param string $admin_note Note.
 * @return true|WP_Error
 */
function sn_update_booking_status( $type, $id, $status, $admin_note = '' ) {
	global $wpdb;
	$type  = sn_booking_type( $type );
	$table = sn_booking_table( $type );
	$row   = sn_get_booking( $type, $id );

	if ( ! $row ) {
		return new WP_Error( 'sn_missing', 'Randevu bulunamadı.' );
	}
	if ( ! array_key_exists( $status, sn_booking_statuses() ) ) {
		return new WP_Error( 'sn_status', 'Geçersiz durum.' );
	}

	if ( 'approved' === $status && 'pt' === $type && ! empty( $row['member_package_id'] ) && empty( $row['credit_used'] ) ) {
		$pkg_table = $wpdb->prefix . 'sn_member_packages';
		$pkg       = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$pkg_table} WHERE id = %d", $row['member_package_id'] ), ARRAY_A );
		if ( ! $pkg || (int) $pkg['used_sessions'] >= (int) $pkg['total_sessions'] ) {
			return new WP_Error( 'sn_no_credit', 'Bu randevu için paket kredisi kalmamış. Randevuyu reddedin veya yeni paket atayın.' );
		}
		$wpdb->query( $wpdb->prepare( "UPDATE {$pkg_table} SET used_sessions = used_sessions + 1 WHERE id = %d", $pkg['id'] ) );
		$wpdb->update( $table, array( 'credit_used' => 1 ), array( 'id' => $id ), array( '%d' ), array( '%d' ) );
	}

	if ( in_array( $status, array( 'rejected', 'cancelled' ), true ) && 'pt' === $type && ! empty( $row['credit_used'] ) && ! empty( $row['member_package_id'] ) ) {
		$pkg_table = $wpdb->prefix . 'sn_member_packages';
		$wpdb->query( $wpdb->prepare( "UPDATE {$pkg_table} SET used_sessions = GREATEST(0, used_sessions - 1) WHERE id = %d", $row['member_package_id'] ) );
		$wpdb->update( $table, array( 'credit_used' => 0 ), array( 'id' => $id ), array( '%d' ), array( '%d' ) );
	}

	$data = array(
		'status'     => $status,
		'updated_at' => current_time( 'mysql' ),
	);
	$formats = array( '%s', '%s' );
	if ( '' !== $admin_note ) {
		$data['admin_note'] = sanitize_textarea_field( $admin_note );
		$formats[]          = '%s';
	}

	$wpdb->update( $table, $data, array( 'id' => $id ), $formats, array( '%d' ) );
	sn_notify_status_change( $type, $id, $status );

	return true;
}

/**
 * Cancel a booking as its owner.
 *
 * @param int $user_id User ID.
 * @param string $type pt|hall.
 * @param int $id      Booking ID.
 * @return true|WP_Error
 */
function sn_cancel_booking( $user_id, $type, $id ) {
	$row = sn_get_booking( $type, $id );
	if ( ! $row || (int) $row['user_id'] !== (int) $user_id ) {
		return new WP_Error( 'sn_not_found', 'Randevu bulunamadı.' );
	}
	if ( ! in_array( $row['status'], array( 'pending', 'approved' ), true ) ) {
		return new WP_Error( 'sn_cannot_cancel', 'Bu randevu artık iptal edilemez.' );
	}
	if ( strtotime( $row['booking_date'] ) < strtotime( current_time( 'Y-m-d' ) ) ) {
		return new WP_Error( 'sn_cannot_cancel', 'Geçmiş randevular iptal edilemez.' );
	}
	return sn_update_booking_status( $type, $id, 'cancelled', 'Üye tarafından iptal edildi.' );
}

/**
 * Notification: new booking request.
 *
 * @param string $type Booking type.
 * @param int    $id   Booking ID.
 */
function sn_notify_new_booking( $type, $id ) {
	$row = sn_get_booking( $type, $id );
	if ( ! $row ) {
		return;
	}
	$user = get_userdata( $row['user_id'] );
	$to   = sn_setting( 'email', get_option( 'admin_email' ) );
	$what = 'hall' === $type ? get_the_title( $row['hall_id'] ) : get_the_title( $row['trainer_id'] );
	$subject = 'Yeni randevu talebi: ' . ( $user ? $user->display_name : 'Üye' );
	$body    = sprintf(
		"%s\n\nTür: %s\nTarih: %s\nSaat: %s\nÜye: %s\nNot: %s\n\nYönetim: %s",
		'Yeni bir randevu talebi alındı.',
		'hall' === $type ? 'Salon rezervasyonu' : 'PT antrenmanı',
		sn_format_date( $row['booking_date'] ),
		substr( $row['start_time'], 0, 5 ),
		$user ? $user->display_name . ' (' . $user->user_email . ')' : '—',
		$row['notes'],
		admin_url( 'admin.php?page=sn-bookings' )
	);
	wp_mail( $to, $subject, $body );
}

/**
 * Notification: status change.
 *
 * @param string $type   Booking type.
 * @param int    $id     Booking ID.
 * @param string $status New status.
 */
function sn_notify_status_change( $type, $id, $status ) {
	$row  = sn_get_booking( $type, $id );
	$user = $row ? get_userdata( $row['user_id'] ) : null;
	if ( ! $row || ! $user ) {
		return;
	}
	$subject = 'Randevunuz güncellendi: ' . sn_booking_status_label( $status );
	$body    = sprintf(
		"Merhaba %s,\n\n%s tarihindeki randevunuzun durumu: %s.\n\nSPOR NATION",
		$user->display_name,
		sn_format_date( $row['booking_date'] ) . ' ' . substr( $row['start_time'], 0, 5 ),
		sn_booking_status_label( $status )
	);
	wp_mail( $user->user_email, $subject, $body );
}

/**
 * AJAX: available PT slots.
 */
function sn_ajax_pt_slots() {
	check_ajax_referer( 'sn_booking', 'nonce' );
	$trainer_id = isset( $_GET['trainer_id'] ) ? absint( $_GET['trainer_id'] ) : 0;
	$program_id = isset( $_GET['program_id'] ) ? absint( $_GET['program_id'] ) : 0;
	$package_id = isset( $_GET['package_id'] ) ? absint( $_GET['package_id'] ) : 0;
	$date       = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';

	$slots = sn_available_pt_slots( $trainer_id, $date, $program_id, $package_id );
	wp_send_json_success( array( 'slots' => $slots ) );
}
add_action( 'wp_ajax_sn_pt_slots', 'sn_ajax_pt_slots' );
add_action( 'wp_ajax_nopriv_sn_pt_slots', 'sn_ajax_pt_slots' );

/**
 * AJAX: available hall slots.
 */
function sn_ajax_hall_slots() {
	check_ajax_referer( 'sn_booking', 'nonce' );
	$hall_id = isset( $_GET['hall_id'] ) ? absint( $_GET['hall_id'] ) : 0;
	$date    = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';
	$slots   = sn_available_hall_slots( $hall_id, $date );
	wp_send_json_success( array( 'slots' => $slots ) );
}
add_action( 'wp_ajax_sn_hall_slots', 'sn_ajax_hall_slots' );
add_action( 'wp_ajax_nopriv_sn_hall_slots', 'sn_ajax_hall_slots' );

/**
 * AJAX: create PT booking.
 */
function sn_ajax_book_pt() {
	check_ajax_referer( 'sn_booking', 'nonce' );
	$result = sn_create_pt_booking(
		array(
			'trainer_id' => isset( $_POST['trainer_id'] ) ? absint( $_POST['trainer_id'] ) : 0,
			'program_id' => isset( $_POST['program_id'] ) ? absint( $_POST['program_id'] ) : 0,
			'package_id' => isset( $_POST['package_id'] ) ? absint( $_POST['package_id'] ) : 0,
			'date'       => isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '',
			'time'       => isset( $_POST['time'] ) ? sanitize_text_field( wp_unslash( $_POST['time'] ) ) : '',
			'notes'      => isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '',
		)
	);
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message(), 'code' => $result->get_error_code() ), 400 );
	}
	wp_send_json_success(
		array(
			'message' => 'Randevu talebiniz alındı. Yönetim onayladığında e-posta ile bilgilendirileceksiniz.',
			'id'      => $result,
		)
	);
}
add_action( 'wp_ajax_sn_book_pt', 'sn_ajax_book_pt' );

/**
 * AJAX: create hall booking.
 */
function sn_ajax_book_hall() {
	check_ajax_referer( 'sn_booking', 'nonce' );
	$result = sn_create_hall_booking(
		array(
			'hall_id' => isset( $_POST['hall_id'] ) ? absint( $_POST['hall_id'] ) : 0,
			'date'    => isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '',
			'time'    => isset( $_POST['time'] ) ? sanitize_text_field( wp_unslash( $_POST['time'] ) ) : '',
			'referee' => ! empty( $_POST['referee'] ),
			'notes'   => isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '',
		)
	);
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message(), 'code' => $result->get_error_code() ), 400 );
	}
	wp_send_json_success(
		array(
			'message' => 'Rezervasyon talebiniz alındı. Onaylandığında e-posta ile bilgilendirileceksiniz.',
			'id'      => $result,
		)
	);
}
add_action( 'wp_ajax_sn_book_hall', 'sn_ajax_book_hall' );

/**
 * AJAX: cancel own booking.
 */
function sn_ajax_cancel_booking() {
	check_ajax_referer( 'sn_booking', 'nonce' );
	$type   = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'pt';
	$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$result = sn_cancel_booking( get_current_user_id(), $type, $id );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
	}
	wp_send_json_success( array( 'message' => 'Randevu iptal edildi.' ) );
}
add_action( 'wp_ajax_sn_cancel_booking', 'sn_ajax_cancel_booking' );
