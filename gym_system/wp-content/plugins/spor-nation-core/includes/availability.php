<?php
/**
 * Database tables, trainer availability and slot calculation.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create or upgrade the custom tables.
 */
function sn_create_tables() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset = $wpdb->get_charset_collate();
	$prefix  = $wpdb->prefix;

	$availability = "CREATE TABLE {$prefix}sn_availability (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		trainer_id bigint(20) unsigned NOT NULL,
		day_of_week tinyint(2) NOT NULL DEFAULT 1,
		start_time time NOT NULL DEFAULT '09:00:00',
		end_time time NOT NULL DEFAULT '18:00:00',
		is_active tinyint(1) NOT NULL DEFAULT 1,
		PRIMARY KEY  (id),
		KEY trainer_day (trainer_id,day_of_week)
	) $charset;";

	$pt = "CREATE TABLE {$prefix}sn_pt_bookings (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		trainer_id bigint(20) unsigned NOT NULL,
		program_id bigint(20) unsigned NOT NULL DEFAULT 0,
		package_id bigint(20) unsigned NOT NULL DEFAULT 0,
		member_package_id bigint(20) unsigned NOT NULL DEFAULT 0,
		booking_date date NOT NULL,
		start_time time NOT NULL,
		end_time time NOT NULL,
		seats smallint(4) NOT NULL DEFAULT 1,
		status varchar(20) NOT NULL DEFAULT 'pending',
		credit_used tinyint(1) NOT NULL DEFAULT 0,
		notes text NULL,
		admin_note text NULL,
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY trainer_date (trainer_id,booking_date),
		KEY user_id (user_id),
		KEY status (status)
	) $charset;";

	$hall = "CREATE TABLE {$prefix}sn_hall_bookings (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		hall_id bigint(20) unsigned NOT NULL,
		booking_date date NOT NULL,
		start_time time NOT NULL,
		end_time time NOT NULL,
		referee tinyint(1) NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'pending',
		notes text NULL,
		admin_note text NULL,
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY hall_date (hall_id,booking_date),
		KEY user_id (user_id),
		KEY status (status)
	) $charset;";

	$packages = "CREATE TABLE {$prefix}sn_member_packages (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		package_id bigint(20) unsigned NOT NULL,
		total_sessions smallint(4) NOT NULL DEFAULT 1,
		used_sessions smallint(4) NOT NULL DEFAULT 0,
		purchased_at datetime NOT NULL,
		expires_at datetime NULL,
		status varchar(20) NOT NULL DEFAULT 'active',
		note text NULL,
		PRIMARY KEY  (id),
		KEY user_id (user_id),
		KEY status (status)
	) $charset;";

	$notifications = "CREATE TABLE {$prefix}sn_notifications (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		type varchar(40) NOT NULL DEFAULT 'info',
		title varchar(255) NOT NULL,
		message text NOT NULL,
		url varchar(500) NOT NULL DEFAULT '',
		is_read tinyint(1) NOT NULL DEFAULT 0,
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY user_read (user_id,is_read)
	) $charset;";

	$contacts = "CREATE TABLE {$prefix}sn_contact_messages (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		name varchar(120) NOT NULL,
		email varchar(190) NOT NULL,
		phone varchar(40) NOT NULL DEFAULT '',
		subject varchar(200) NOT NULL DEFAULT '',
		message text NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'unread',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY status (status)
	) $charset;";

	dbDelta( $availability );
	dbDelta( $pt );
	dbDelta( $hall );
	dbDelta( $packages );
	dbDelta( $notifications );
	dbDelta( $contacts );
}

/**
 * Replace a trainer's weekly availability.
 *
 * @param int   $trainer_id Trainer ID.
 * @param array $rows       Rows of day_of_week, start_time, end_time.
 */
function sn_save_availability( $trainer_id, $rows ) {
	global $wpdb;
	$table = $wpdb->prefix . 'sn_availability';
	$wpdb->delete( $table, array( 'trainer_id' => $trainer_id ), array( '%d' ) );

	foreach ( (array) $rows as $row ) {
		$day   = isset( $row['day_of_week'] ) ? (int) $row['day_of_week'] : -1;
		$start = isset( $row['start_time'] ) ? substr( (string) $row['start_time'], 0, 5 ) : '';
		$end   = isset( $row['end_time'] ) ? substr( (string) $row['end_time'], 0, 5 ) : '';
		if ( $day < 0 || $day > 6 || ! $start || ! $end || sn_time_to_minutes( $end ) <= sn_time_to_minutes( $start ) ) {
			continue;
		}
		$wpdb->insert(
			$table,
			array(
				'trainer_id'  => $trainer_id,
				'day_of_week' => $day,
				'start_time'  => $start . ':00',
				'end_time'    => $end . ':00',
				'is_active'   => 1,
			),
			array( '%d', '%d', '%s', '%s', '%d' )
		);
	}
}

/**
 * Count reserved seats for a trainer slot.
 *
 * @param int    $trainer_id Trainer.
 * @param string $date       Date.
 * @param string $time       HH:MM.
 * @param int    $exclude    Booking ID to exclude.
 * @return int
 */
function sn_pt_reserved( $trainer_id, $date, $time, $exclude = 0 ) {
	global $wpdb;
	$table = $wpdb->prefix . 'sn_pt_bookings';
	$sql   = "SELECT COALESCE(SUM(seats),0) FROM {$table} WHERE trainer_id = %d AND booking_date = %s AND start_time = %s AND status IN ('pending','approved')";
	$args  = array( $trainer_id, $date, $time . ':00' );
	if ( $exclude ) {
		$sql   .= ' AND id <> %d';
		$args[] = $exclude;
	}
	return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
}

/**
 * Capacity for a PT booking request.
 *
 * @param int $program_id Program ID.
 * @param int $package_id Package ID.
 * @return int
 */
function sn_pt_capacity( $program_id, $package_id = 0 ) {
	if ( $program_id ) {
		$type = sn_get_meta( $program_id, 'type', 'individual' );
		if ( 'group' === $type ) {
			$capacity = (int) sn_get_meta( $program_id, 'capacity', 8 );
			return $capacity > 0 ? $capacity : 8;
		}
		return 1;
	}
	if ( $package_id ) {
		$program_id = sn_package_program( $package_id );
		if ( $program_id ) {
			return sn_pt_capacity( $program_id, 0 );
		}
	}
	return 1;
}

/**
 * Available PT slots for a date.
 *
 * @param int    $trainer_id Trainer ID.
 * @param string $date       YYYY-MM-DD.
 * @param int    $program_id Program ID.
 * @param int    $package_id Package ID.
 * @param int    $exclude    Booking to ignore.
 * @return array
 */
function sn_available_pt_slots( $trainer_id, $date, $program_id = 0, $package_id = 0, $exclude = 0 ) {
	$date = sn_validate_date( $date );
	if ( ! $date || ! $trainer_id ) {
		return array();
	}

	$day      = (int) gmdate( 'w', strtotime( $date ) );
	$week     = sn_trainer_availability( $trainer_id );
	$capacity = sn_pt_capacity( $program_id, $package_id );
	$length   = sn_slot_minutes();
	$open     = (int) sn_setting( 'open_hour', 8 ) * 60;
	$close    = (int) sn_setting( 'close_hour', 22 ) * 60;
	$slots    = array();
	$now      = current_time( 'timestamp' );
	$min_ts   = $now + ( 30 * MINUTE_IN_SECONDS );

	foreach ( $week as $row ) {
		if ( (int) $row['day_of_week'] !== $day ) {
			continue;
		}
		$start = max( $open, sn_time_to_minutes( $row['start_time'] ) );
		$end   = min( $close, sn_time_to_minutes( $row['end_time'] ) );
		for ( $m = $start; $m + $length <= $end; $m += $length ) {
			$time  = sn_minutes_to_time( $m );
			$label = $time . ' – ' . sn_minutes_to_time( $m + $length );
			$ts    = strtotime( $date . ' ' . $time );
			if ( $ts < $min_ts ) {
				continue;
			}
			$reserved = sn_pt_reserved( $trainer_id, $date, $time, $exclude );
			$left     = max( 0, $capacity - $reserved );
			$slots[]  = array(
				'time'      => $time,
				'label'     => $label,
				'available' => $left > 0,
				'left'      => $left,
				'capacity'  => $capacity,
			);
		}
	}

	return $slots;
}

/**
 * Hall availability for a date.
 *
 * @param int    $hall_id Hall ID.
 * @param string $date    YYYY-MM-DD.
 * @param int    $exclude Booking to ignore.
 * @return array
 */
function sn_available_hall_slots( $hall_id, $date, $exclude = 0 ) {
	global $wpdb;
	$date = sn_validate_date( $date );
	if ( ! $date || ! $hall_id ) {
		return array();
	}

	$table  = $wpdb->prefix . 'sn_hall_bookings';
	$length = sn_slot_minutes();
	$open   = (int) sn_setting( 'open_hour', 8 ) * 60;
	$close  = (int) sn_setting( 'close_hour', 22 ) * 60;
	$now    = current_time( 'timestamp' );
	$min_ts = $now + ( 30 * MINUTE_IN_SECONDS );
	$slots  = array();

	for ( $m = $open; $m + $length <= $close; $m += $length ) {
		$time = sn_minutes_to_time( $m );
		$ts   = strtotime( $date . ' ' . $time );
		if ( $ts < $min_ts ) {
			continue;
		}
		$sql = "SELECT COUNT(*) FROM {$table} WHERE hall_id = %d AND booking_date = %s AND start_time = %s AND status IN ('pending','approved')";
		$args = array( $hall_id, $date, $time . ':00' );
		if ( $exclude ) {
			$sql   .= ' AND id <> %d';
			$args[] = $exclude;
		}
		$taken = (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
		$slots[] = array(
			'time'      => $time,
			'label'     => $time . ' – ' . sn_minutes_to_time( $m + $length ),
			'available' => 0 === $taken,
			'left'      => 0 === $taken ? 1 : 0,
			'capacity'  => 1,
		);
	}

	return $slots;
}

/**
 * Validate a date string within the booking window.
 *
 * @param string $date Date.
 * @return string|false YYYY-MM-DD or false.
 */
function sn_validate_date( $date ) {
	$date = sanitize_text_field( (string) $date );
	$ts   = strtotime( $date );
	if ( ! $ts ) {
		return false;
	}
	$normalized = gmdate( 'Y-m-d', $ts );
	$today      = current_time( 'Y-m-d' );
	if ( $normalized < $today ) {
		return false;
	}
	$max = gmdate( 'Y-m-d', strtotime( $today . ' +' . sn_book_days() . ' days' ) );
	if ( $normalized > $max ) {
		return false;
	}
	return $normalized;
}

/**
 * Bookable dates for date inputs.
 *
 * @return array
 */
function sn_booking_date_range() {
	return array(
		'min' => current_time( 'Y-m-d' ),
		'max' => gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' +' . sn_book_days() . ' days' ) ),
	);
}
