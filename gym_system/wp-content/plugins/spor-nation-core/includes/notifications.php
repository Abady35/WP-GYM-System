<?php
/**
 * Membership notifications: in-app feed, HTML e-mail and expiry reminders.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notifications table name.
 *
 * @return string
 */
function sn_notifications_table() {
	global $wpdb;
	return $wpdb->prefix . 'sn_notifications';
}

/**
 * Queue an in-app notification for a member.
 *
 * @param int    $user_id Member ID.
 * @param string $type    Event type.
 * @param string $title   Turkish title.
 * @param string $message Turkish body.
 * @param string $url     Optional dashboard link.
 * @return int Notification ID (0 on failure).
 */
function sn_add_notification( $user_id, $type, $title, $message, $url = '' ) {
	global $wpdb;
	$user_id = (int) $user_id;
	if ( ! $user_id ) {
		return 0;
	}
	$ok = $wpdb->insert(
		sn_notifications_table(),
		array(
			'user_id'    => $user_id,
			'type'       => sanitize_key( $type ),
			'title'      => sanitize_text_field( $title ),
			'message'    => sanitize_textarea_field( $message ),
			'url'        => esc_url_raw( $url ),
			'is_read'    => 0,
			'created_at' => current_time( 'mysql' ),
		),
		array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
	);
	return $ok ? (int) $wpdb->insert_id : 0;
}

/**
 * Count unread notifications.
 *
 * @param int $user_id Member ID.
 * @return int
 */
function sn_unread_notification_count( $user_id ) {
	global $wpdb;
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			'SELECT COUNT(*) FROM ' . sn_notifications_table() . ' WHERE user_id = %d AND is_read = 0',
			$user_id
		)
	);
}

/**
 * Fetch a member's notification feed.
 *
 * @param int $user_id Member ID.
 * @param int $limit   Maximum rows.
 * @return array
 */
function sn_get_notifications( $user_id, $limit = 50 ) {
	global $wpdb;
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT id, type, title, message, url, is_read, created_at FROM ' . sn_notifications_table() . ' WHERE user_id = %d ORDER BY created_at DESC, id DESC LIMIT %d',
			$user_id,
			$limit
		),
		ARRAY_A
	);
	$out = array();
	foreach ( (array) $rows as $row ) {
		$out[] = array(
			'id'         => (int) $row['id'],
			'type'       => $row['type'],
			'title'      => $row['title'],
			'message'    => $row['message'],
			'url'        => $row['url'],
			'isRead'     => (bool) $row['is_read'],
			'date'       => sn_format_date( $row['created_at'] ),
			'time'       => wp_date( 'H:i', strtotime( $row['created_at'] ) ),
		);
	}
	return $out;
}

/**
 * Mark one notification as read, scoped to its owner.
 *
 * @param int $user_id Member ID.
 * @param int $id      Notification ID.
 * @return bool
 */
function sn_mark_notification_read( $user_id, $id ) {
	global $wpdb;
	$ok = $wpdb->update(
		sn_notifications_table(),
		array( 'is_read' => 1 ),
		array( 'id' => (int) $id, 'user_id' => (int) $user_id ),
		array( '%d' ),
		array( '%d', '%d' )
	);
	return false !== $ok;
}

/**
 * Mark every notification of a member as read.
 *
 * @param int $user_id Member ID.
 * @return int Number of rows changed.
 */
function sn_mark_all_notifications_read( $user_id ) {
	global $wpdb;
	return (int) $wpdb->update(
		sn_notifications_table(),
		array( 'is_read' => 1 ),
		array( 'user_id' => (int) $user_id, 'is_read' => 0 ),
		array( '%d' ),
		array( '%d', '%d' )
	);
}

/**
 * Send a styled HTML e-mail.
 *
 * @param string $to      Recipient.
 * @param string $subject Subject.
 * @param string $message Plain-text body (escaped for HTML).
 * @param string $cta     Optional button URL.
 * @param string $label   Optional button label.
 * @return bool
 */
function sn_notification_email( $to, $subject, $message, $cta = '', $label = 'Paneline git' ) {
	if ( ! is_email( $to ) ) {
		return false;
	}
	$html  = '<div style="background:#0b0d0f;padding:32px 16px;font-family:Arial,sans-serif;">';
	$html .= '<div style="max-width:560px;margin:0 auto;background:#121517;border:1px solid #262a2e;border-radius:16px;padding:32px;">';
	$html .= '<p style="color:#c6ff3d;font-weight:bold;letter-spacing:.18em;font-size:12px;margin:0 0 16px;">SPOR NATION</p>';
	$html .= '<div style="color:#e8edea;font-size:15px;line-height:1.7;">' . nl2br( esc_html( $message ) ) . '</div>';
	if ( $cta ) {
		$html .= '<p style="margin:28px 0 0;"><a href="' . esc_url( $cta ) . '" style="background:#c6ff3d;color:#0b0d0f;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;">' . esc_html( $label ) . '</a></p>';
	}
	$html .= '<p style="color:#7f8884;font-size:12px;margin:28px 0 0;">Bu bildirim SPOR NATION üyelik hesabınız gönderilmiştir.</p>';
	$html .= '</div></div>';

	$from = sn_setting( 'email', get_option( 'admin_email' ) );
	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: SPOR NATION <' . $from . '>',
	);
	return wp_mail( $to, $subject, $html, $headers );
}

/**
 * Turkish label for a membership status.
 *
 * @param string $status Status key.
 * @return string
 */
function sn_membership_status_label( $status ) {
	$map = array(
		'active'    => 'Aktif',
		'suspended' => 'Askıya Alındı',
		'expired'   => 'Süresi Doldu',
		'cancelled' => 'İptal Edildi',
	);
	return isset( $map[ $status ] ) ? $map[ $status ] : $status;
}

/**
 * Send a membership lifecycle notification (both channels).
 *
 * @param int    $user_id           Member ID.
 * @param string $event             welcome|activation|update|status|expiry|test.
 * @param int    $package_id        Package post ID.
 * @param int    $member_package_id Membership row ID.
 * @param array  $args              Extra values (status, days, expires).
 * @return void
 */
function sn_membership_notify( $user_id, $event, $package_id = 0, $member_package_id = 0, $args = array() ) {
	$user = get_userdata( (int) $user_id );
	if ( ! $user ) {
		return;
	}

	$package  = $package_id ? get_post( $package_id ) : null;
	$plan     = $package ? get_the_title( $package ) : 'Üyelik paketiniz';
	$panel    = function_exists( 'sn_page_url' ) ? sn_page_url( 'hesabim' ) : home_url( '/' );
	$start    = isset( $args['start'] ) ? $args['start'] : current_time( 'Y-m-d' );
	$expires  = isset( $args['expires'] ) ? $args['expires'] : '';
	$status   = isset( $args['status'] ) ? $args['status'] : 'active';
	$days     = isset( $args['days'] ) ? (int) $args['days'] : 0;

	if ( ! $expires && $member_package_id ) {
		global $wpdb;
		$expires = $wpdb->get_var(
			$wpdb->prepare( 'SELECT expires_at FROM ' . $wpdb->prefix . 'sn_member_packages WHERE id = %d', $member_package_id )
		);
	}
	$expiry_text = $expires ? sn_format_date( $expires ) : 'Paket süresi dolmadı';

	switch ( $event ) {
		case 'welcome':
			$title   = 'Hoş geldin!';
			$subject = 'SPOR NATION’a hoş geldin';
			$message = sprintf( "Merhaba %s,\n\nSPOR NATION üyeliğin oluşturuldu. Artık programları, eğitmenleri ve salonları inceleyebilir; randevu talebi oluşturabilirsin.\n\nİyi antrenmanlar!\nSPOR NATION", $user->display_name );
			break;
		case 'update':
			$title   = 'Üyelik Güncellendi';
			$subject = sn_setting( 'sn_notify_subject_update', 'Üyeliğiniz güncellendi — SPOR NATION' );
			$message = sprintf( "Merhaba %s,\n\nÜyeliğin güncellendi.\n\nPaket: %s\nBaşlangıç: %s\nBitiş: %s\nDurum: %s\n\nDetaylar için üyelik paneline göz atabilirsin.\nSPOR NATION", $user->display_name, $plan, sn_format_date( $start ), $expiry_text, sn_membership_status_label( $status ) );
			break;
		case 'status':
			$title   = 'Üyelik Güncellendi';
			$subject = sn_setting( 'sn_notify_subject_update', 'Üyeliğiniz güncellendi — SPOR NATION' );
			$message = sprintf( "Merhaba %s,\n\nÜyelik durumun güncellendi: %s\n\nPaket: %s\nBitiş: %s\n\nDetaylar için üyelik paneline göz atabilirsin.\nSPOR NATION", $user->display_name, sn_membership_status_label( $status ), $plan, $expiry_text );
			break;
		case 'expiry':
			$title   = 'Üyelik Bitiş Hatırlatması';
			$subject = sn_setting( 'sn_notify_subject_expiry', 'Üyeliğiniz bitiyor — SPOR NATION' );
			$when    = 0 === $days ? 'bugün' : $days . ' gün içinde';
			$message = sprintf( "Merhaba %s,\n\n%s paketinin süresi %s doluyor.\n\nBitiş tarihi: %s\n\nAntrenmanlarına ara vermemek için üyelik panelinden yeni bir paket seçebilirsin.\nSPOR NATION", $user->display_name, $plan, $when, $expiry_text );
			break;
		case 'test':
			$title   = 'Test Bildirimi';
			$subject = 'SPOR NATION test bildirimi';
			$message = sprintf( "Merhaba %s,\n\nBu bildirim yönetici tarafından gönderilen bir test mesajıdır. Bildirim sistemi çalışıyor.\nSPOR NATION", $user->display_name );
			break;
		case 'activation':
		default:
			$title   = 'Üyelik Başlatıldı';
			$subject = sn_setting( 'sn_notify_subject_activation', 'Üyeliğiniz başlatıldı — SPOR NATION' );
			$message = sprintf( "Merhaba %s,\n\nÜyeliğin başlatıldı. Antrenmanlarına başlayabilirsin.\n\nPaket: %s\nBaşlangıç: %s\nBitiş: %s\n\nDetaylar için üyelik paneline göz atabilirsin.\nSPOR NATION", $user->display_name, $plan, sn_format_date( $start ), $expiry_text );
			break;
	}

	sn_add_notification( (int) $user_id, $event, $title, $message, $panel );
	sn_notification_email( $user->user_email, $subject, $message, $panel, 'Üyelik paneline git' );
}

/**
 * Welcome e-mail for new members.
 *
 * @param int $user_id New user ID.
 * @return void
 */
function sn_notify_welcome( $user_id ) {
	if ( ! in_array( 'sn_member', (array) get_userdata( $user_id )->roles, true ) ) {
		return;
	}
	sn_membership_notify( $user_id, 'welcome' );
}
add_action( 'user_register', 'sn_notify_welcome' );

/**
 * Activation notification after a package is assigned.
 *
 * @param int    $user_id           Member ID.
 * @param int    $package_id        Package ID.
 * @param int    $member_package_id Row ID.
 * @return void
 */
function sn_notify_package_assigned( $user_id, $package_id, $member_package_id ) {
	sn_clear_expiry_flags( (int) $user_id );
	sn_membership_notify( (int) $user_id, 'activation', $package_id, $member_package_id );
}
add_action( 'sn_package_assigned', 'sn_notify_package_assigned', 10, 3 );

/**
 * Delete per-cycle expiry flags when a membership changes.
 *
 * @param int $user_id Member ID.
 * @return void
 */
function sn_clear_expiry_flags( $user_id ) {
	$meta = get_user_meta( $user_id );
	foreach ( (array) $meta as $key => $value ) {
		if ( 0 === strpos( $key, 'sn_expiry_notice_' ) ) {
			delete_user_meta( $user_id, $key );
		}
	}
}

/**
 * Daily cron: mark expired memberships and send 7/3/0-day reminders.
 *
 * @return void
 */
function sn_run_membership_reminders() {
	global $wpdb;
	$table = $wpdb->prefix . 'sn_member_packages';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
		return;
	}
	$rows = $wpdb->get_results(
		"SELECT mp.*, u.user_email FROM {$table} mp INNER JOIN {$wpdb->users} u ON u.ID = mp.user_id WHERE mp.status = 'active' AND mp.expires_at IS NOT NULL",
		ARRAY_A
	);

	$thresholds = array_filter( array_map( 'absint', explode( ',', (string) sn_setting( 'sn_notify_thresholds', '7,3,0' ) ) ) );
	if ( ! $thresholds ) {
		$thresholds = array( 7, 3, 0 );
	}

	foreach ( (array) $rows as $row ) {
		$user_id = (int) $row['user_id'];
		$days    = (int) floor( ( strtotime( $row['expires_at'] ) - current_time( 'timestamp' ) ) / DAY_IN_SECONDS );

		if ( $days < 0 ) {
			$wpdb->update( $table, array( 'status' => 'expired' ), array( 'id' => (int) $row['id'] ), array( '%s' ), array( '%d' ) );
			sn_membership_notify( $user_id, 'status', (int) $row['package_id'], (int) $row['id'], array( 'status' => 'expired', 'expires' => $row['expires_at'] ) );
			continue;
		}
		if ( ! in_array( $days, $thresholds, true ) ) {
			continue;
		}
		$flag = 'sn_expiry_notice_' . (int) $row['id'] . '_' . $days;
		if ( get_user_meta( $user_id, $flag, true ) ) {
			continue;
		}
		sn_membership_notify( $user_id, 'expiry', (int) $row['package_id'], (int) $row['id'], array( 'days' => $days, 'expires' => $row['expires_at'] ) );
		update_user_meta( $user_id, $flag, current_time( 'mysql' ) );
	}
}
add_action( 'sn_membership_reminders', 'sn_run_membership_reminders' );

/**
 * Schedule / unschedule the daily reminder event.
 *
 * @return void
 */
function sn_schedule_membership_reminders() {
	if ( ! wp_next_scheduled( 'sn_membership_reminders' ) ) {
		wp_schedule_event( time(), 'daily', 'sn_membership_reminders' );
	}
}
function sn_unschedule_membership_reminders() {
	wp_clear_scheduled_hook( 'sn_membership_reminders' );
}

/**
 * REST permission helpers.
 *
 * @return true|WP_Error
 */
function sn_rest_member_permission() {
	return is_user_logged_in() ? true : new WP_Error( 'sn_rest_login', 'Giriş yapmalısınız.', array( 'status' => 401 ) );
}

/**
 * Admin-only REST permission.
 *
 * @return true|WP_Error
 */
function sn_rest_admin_permission() {
	return current_user_can( 'manage_options' ) ? true : new WP_Error( 'sn_rest_forbidden', 'Yetkiniz yok.', array( 'status' => 403 ) );
}

/**
 * Register notification REST routes.
 *
 * @return void
 */
function sn_register_notification_routes() {
	register_rest_route(
		'spor-nation/v1',
		'/notifications',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'sn_rest_get_notifications',
				'permission_callback' => 'sn_rest_member_permission',
			),
		)
	);
	register_rest_route(
		'spor-nation/v1',
		'/notifications/read',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => 'sn_rest_read_notification',
				'permission_callback' => 'sn_rest_member_permission',
				'args'                => array(
					'id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			),
		)
	);
	register_rest_route(
		'spor-nation/v1',
		'/notifications/read-all',
		array(
			array(
				'methods'             => 'POST',
				'callback'            => 'sn_rest_read_all_notifications',
				'permission_callback' => 'sn_rest_member_permission',
			),
		)
	);
	register_rest_route(
		'spor-nation/v1',
		'/members/(?P<id>\d+)/notifications',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'sn_rest_admin_member_notifications',
				'permission_callback' => 'sn_rest_admin_permission',
				'args'                => array(
					'id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'sn_register_notification_routes' );

/**
 * GET /notifications.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function sn_rest_get_notifications( $request ) {
	$user_id = get_current_user_id();
	return rest_ensure_response(
		array(
			'unread'        => sn_unread_notification_count( $user_id ),
			'notifications' => sn_get_notifications( $user_id, 50 ),
		)
	);
}

/**
 * POST /notifications/read.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function sn_rest_read_notification( $request ) {
	$user_id = get_current_user_id();
	$id      = (int) $request->get_param( 'id' );
	if ( ! sn_mark_notification_read( $user_id, $id ) ) {
		return new WP_Error( 'sn_not_found', 'Bildirim bulunamadı.', array( 'status' => 404 ) );
	}
	return rest_ensure_response(
		array(
			'success' => true,
			'unread'  => sn_unread_notification_count( $user_id ),
		)
	);
}

/**
 * POST /notifications/read-all.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function sn_rest_read_all_notifications( $request ) {
	$user_id = get_current_user_id();
	sn_mark_all_notifications_read( $user_id );
	return rest_ensure_response( array( 'success' => true, 'unread' => 0 ) );
}

/**
 * Admin: notifications of one member.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function sn_rest_admin_member_notifications( $request ) {
	$user_id = (int) $request->get_param( 'id' );
	return rest_ensure_response(
		array(
			'user'          => $user_id,
			'unread'        => sn_unread_notification_count( $user_id ),
			'notifications' => sn_get_notifications( $user_id, 100 ),
		)
	);
}

/**
 * Register notification settings.
 *
 * @return void
 */
function sn_register_notification_settings() {
	register_setting( 'sn_settings_group', 'sn_notify_subject_activation', 'sanitize_text_field' );
	register_setting( 'sn_settings_group', 'sn_notify_subject_update', 'sanitize_text_field' );
	register_setting( 'sn_settings_group', 'sn_notify_subject_expiry', 'sanitize_text_field' );
	register_setting( 'sn_settings_group', 'sn_notify_thresholds', 'sanitize_text_field' );
}
add_action( 'admin_init', 'sn_register_notification_settings' );

/**
 * Admin notification settings, log and manual trigger.
 *
 * @return void
 */
function sn_page_notifications() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wpdb;
	$users    = get_users( array( 'role__in' => array( 'sn_member', 'subscriber' ), 'number' => 300 ) );
	$packages = function_exists( 'sn_post_options' ) ? sn_post_options( 'sn_package' ) : array();
	$logs     = $wpdb->get_results(
		'SELECT n.*, u.display_name FROM ' . sn_notifications_table() . ' n LEFT JOIN ' . $wpdb->users . ' u ON u.ID = n.user_id ORDER BY n.created_at DESC, n.id DESC LIMIT 100',
		ARRAY_A
	);
	?>
	<div class="wrap sn-admin">
		<h1>Üyelik Bildirimleri</h1>
		<p class="sn-admin__lead">Üyelik bildirimlerini görüntüle, hatırlatma ayarlarını değiştir ve elle bildirim gönder.</p>

		<div class="sn-admin-panel">
			<h2>Ayarlar</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
				<?php settings_fields( 'sn_settings_group' ); ?>
				<table class="form-table">
					<tr><th scope="row"><label for="sn-thresholds">Hatırlatma günleri</label></th>
						<td><input id="sn-thresholds" type="text" name="sn_notify_thresholds" value="<?php echo esc_attr( sn_setting( 'sn_notify_thresholds', '7,3,0' ) ); ?>" class="regular-text">
						<p class="description">Virgülle ayrılmış gün sayıları. Örn: 7,3,0</p></td></tr>
					<tr><th scope="row"><label for="sn-subj-activation">Başlatma konusu</label></th>
						<td><input id="sn-subj-activation" type="text" name="sn_notify_subject_activation" value="<?php echo esc_attr( sn_setting( 'sn_notify_subject_activation', 'Üyeliğiniz başlatıldı — SPOR NATION' ) ); ?>" class="large-text"></td></tr>
					<tr><th scope="row"><label for="sn-subj-update">Güncelleme konusu</label></th>
						<td><input id="sn-subj-update" type="text" name="sn_notify_subject_update" value="<?php echo esc_attr( sn_setting( 'sn_notify_subject_update', 'Üyeliğiniz güncellendi — SPOR NATION' ) ); ?>" class="large-text"></td></tr>
					<tr><th scope="row"><label for="sn-subj-expiry">Hatırlatma konusu</label></th>
						<td><input id="sn-subj-expiry" type="text" name="sn_notify_subject_expiry" value="<?php echo esc_attr( sn_setting( 'sn_notify_subject_expiry', 'Üyeliğiniz bitiyor — SPOR NATION' ) ); ?>" class="large-text"></td></tr>
				</table>
				<?php submit_button( 'Ayarları Kaydet' ); ?>
			</form>
		</div>

		<div class="sn-admin-panel">
			<h2>Manuel bildirim gönder</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sn-admin-inline">
				<input type="hidden" name="action" value="sn_manual_notification">
				<?php wp_nonce_field( 'sn_manual_notification', 'sn_manual_notification_nonce' ); ?>
				<label for="sn-nofity-user">Üye</label>
				<select id="sn-nofity-user" name="user_id" required>
					<option value="">Seçin</option>
					<?php foreach ( $users as $user ) : ?>
						<option value="<?php echo (int) $user->ID; ?>"><?php echo esc_html( $user->display_name . ' — ' . $user->user_email ); ?></option>
					<?php endforeach; ?>
				</select>
				<label for="sn-notify-event">Tür</label>
				<select id="sn-notify-event" name="event">
					<option value="test">Test bildirimi</option>
					<option value="activation">Üyelik başlatıldı</option>
					<option value="update">Üyelik güncellendi</option>
					<option value="expiry">Bitiş hatırlatması</option>
				</select>
				<label for="sn-notify-package">Paket</label>
				<select id="sn-notify-package" name="package_id">
					<option value="">Seçin</option>
					<?php foreach ( $packages as $id => $name ) : ?>
						<option value="<?php echo (int) $id; ?>"><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button button-primary">Gönder</button>
			</form>
		</div>

		<h2>Gönderilen bildirimler</h2>
		<table class="widefat striped sn-admin-table">
			<thead><tr><th>Tarih</th><th>Üye</th><th>Tür</th><th>Başlık</th><th>Durum</th></tr></thead>
			<tbody>
				<?php if ( ! $logs ) : ?>
					<tr><td colspan="5">Henüz bildirim gönderilmedi.</td></tr>
				<?php else : ?>
					<?php foreach ( $logs as $log ) : ?>
						<tr>
							<td><?php echo esc_html( $log['created_at'] ); ?></td>
							<td><?php echo esc_html( $log['display_name'] ? $log['display_name'] : '—' ); ?></td>
							<td><?php echo esc_html( $log['type'] ); ?></td>
							<td><?php echo esc_html( $log['title'] ); ?></td>
							<td><?php echo (int) $log['is_read'] ? 'Okundu' : 'Okunmadı'; ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * Handle the manual notification trigger.
 *
 * @return void
 */
function sn_handle_manual_notification() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Yetkiniz yok.' );
	}
	check_admin_referer( 'sn_manual_notification', 'sn_manual_notification_nonce' );
	$user_id    = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
	$event      = isset( $_POST['event'] ) ? sanitize_key( $_POST['event'] ) : 'test';
	$package_id = isset( $_POST['package_id'] ) ? absint( $_POST['package_id'] ) : 0;
	if ( ! in_array( $event, array( 'test', 'activation', 'update', 'expiry' ), true ) ) {
		$event = 'test';
	}
	sn_membership_notify( $user_id, $event, $package_id );
	wp_safe_redirect( add_query_arg( 'sn_admin_msg', 'notification', sn_admin_url( 'sn-notifications' ) ) );
	exit;
}
add_action( 'admin_post_sn_manual_notification', 'sn_handle_manual_notification' );
