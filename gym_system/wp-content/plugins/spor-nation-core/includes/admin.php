<?php
/**
 * Admin screens: bookings, members, settings and setup.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu.
 */
function sn_admin_menu() {
	add_menu_page(
		'SPOR NATION',
		'SPOR NATION',
		'manage_options',
		'sn-dashboard',
		'sn_page_dashboard',
		'dashicons-heart',
		3
	);
	add_submenu_page( 'sn-dashboard', 'Panel', 'Panel', 'manage_options', 'sn-dashboard', 'sn_page_dashboard' );
	add_submenu_page( 'sn-dashboard', 'Randevular', 'Randevular', 'manage_options', 'sn-bookings', 'sn_page_bookings' );
	add_submenu_page( 'sn-dashboard', 'Üyeler', 'Üyeler', 'manage_options', 'sn-members', 'sn_page_members' );
	add_submenu_page( 'sn-dashboard', 'Üyelik Bildirimleri', 'Bildirimler', 'manage_options', 'sn-notifications', 'sn_page_notifications' );
	add_submenu_page( 'sn-dashboard', 'İletişim Mesajları', 'Mesajlar', 'manage_options', 'sn-contacts', 'sn_page_contacts' );
	add_submenu_page( 'sn-dashboard', 'Ayarlar', 'Ayarlar', 'manage_options', 'sn-settings', 'sn_page_settings' );
	add_submenu_page( 'sn-dashboard', 'Kurulum', 'Kurulum', 'manage_options', 'sn-setup', 'sn_page_setup' );
}
add_action( 'admin_menu', 'sn_admin_menu' );

/**
 * Admin notices from query args.
 */
function sn_admin_notice() {
	if ( empty( $_GET['sn_admin_msg'] ) ) {
		return;
	}
	$code   = sanitize_key( wp_unslash( $_GET['sn_admin_msg'] ) );
	$detail = isset( $_GET['sn_admin_detail'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['sn_admin_detail'] ) ) ) : '';
	$map    = array(
		'updated'  => array( 'Randevu güncellendi.', 'success' ),
		'error'    => array( $detail ? $detail : 'İşlem tamamlanamadı.', 'error' ),
		'package'  => array( 'Paket üyeye atandı.', 'success' ),
		'membership' => array( 'Üyelik kaydı güncellendi.', 'success' ),
		'notification' => array( 'Bildirim gönderildi.', 'success' ),
		'setup'    => array( $detail ? $detail : 'Kurulum tamamlandı.', 'success' ),
	);
	if ( isset( $map[ $code ] ) ) {
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $map[ $code ][1] ),
			esc_html( $map[ $code ][0] )
		);
	}
}
add_action( 'admin_notices', 'sn_admin_notice' );

/**
 * Build an admin URL.
 *
 * @param string $page Page slug.
 * @param array  $args Extra args.
 * @return string
 */
function sn_admin_url( $page, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Dashboard page.
 */
function sn_page_dashboard() {
	global $wpdb;
	$pending = count( sn_get_bookings( 'all', array( 'status' => 'pending', 'limit' => 200 ) ) );
	$today   = sn_get_bookings( 'all', array( 'date_from' => current_time( 'Y-m-d' ), 'date_to' => current_time( 'Y-m-d' ), 'limit' => 200 ) );
	$members = count( get_users( array( 'role' => 'sn_member', 'fields' => 'ID' ) ) );
	$pt      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sn_pt_bookings" );
	$hall    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}sn_hall_bookings" );
	?>
	<div class="wrap sn-admin">
		<h1>SPOR NATION Paneli</h1>
		<p class="sn-admin__lead">Tesisin nabzı burada. Onay bekleyen talepleri kontrol et, içerikleri düzenle, her şey WordPress içinde.</p>

		<div class="sn-admin-cards">
			<a class="sn-admin-card" href="<?php echo esc_url( sn_admin_url( 'sn-bookings', array( 'status' => 'pending' ) ) ); ?>"><span class="sn-admin-card__value"><?php echo (int) $pending; ?></span><span class="sn-admin-card__label">Onay bekleyen</span></a>
			<a class="sn-admin-card" href="<?php echo esc_url( sn_admin_url( 'sn-bookings' ) ); ?>"><span class="sn-admin-card__value"><?php echo (int) count( $today ); ?></span><span class="sn-admin-card__label">Bugünkü randevu</span></a>
			<a class="sn-admin-card" href="<?php echo esc_url( sn_admin_url( 'sn-members' ) ); ?>"><span class="sn-admin-card__value"><?php echo (int) $members; ?></span><span class="sn-admin-card__label">Üye</span></a>
			<a class="sn-admin-card" href="<?php echo esc_url( sn_admin_url( 'sn-bookings' ) ); ?>"><span class="sn-admin-card__value"><?php echo (int) ( $pt + $hall ); ?></span><span class="sn-admin-card__label">Toplam randevu</span></a>
		</div>

		<h2>Hızlı işlemler</h2>
		<div class="sn-admin-quick">
			<a class="button button-primary" href="<?php echo esc_url( sn_admin_url( 'sn-bookings', array( 'status' => 'pending' ) ) ); ?>">Talepleri onayla</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=sn_trainer' ) ); ?>">Eğitmen ekle</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=sn_program' ) ); ?>">Program ekle</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=sn_hall' ) ); ?>">Salon ekle</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=sn_equipment' ) ); ?>">Ekipman ekle</a>
			<a class="button" href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">Görünümü düzenle</a>
		</div>

		<h2>Yaklaşan randevular</h2>
		<?php sn_render_bookings_table( sn_get_bookings( 'all', array( 'date_from' => current_time( 'Y-m-d' ), 'limit' => 12, 'order' => 'ASC' ) ) ); ?>
	</div>
	<?php
}

/**
 * Bookings screen.
 */
function sn_page_bookings() {
	$type    = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'all';
	$status  = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
	$rows    = sn_get_bookings( $type, array( 'status' => $status, 'user_id' => $user_id, 'limit' => 200, 'order' => 'DESC' ) );
	$tabs   = array(
		'all'  => 'Tümü',
		'pt'   => 'PT Antrenmanı',
		'hall' => 'Salon',
	);
	?>
	<div class="wrap sn-admin">
		<h1>Randevular</h1>
		<p class="sn-admin__lead">PT ve salon taleplerini tek ekrandan yönet. Onaylanan PT randevuları paket kredisinden düşer.</p>

		<ul class="subsubsub">
			<?php foreach ( $tabs as $key => $label ) : ?>
				<li><a href="<?php echo esc_url( sn_admin_url( 'sn-bookings', array( 'type' => $key, 'status' => $status ) ) ); ?>" class="<?php echo $type === $key ? 'current' : ''; ?>"><?php echo esc_html( $label ); ?></a> |</li>
			<?php endforeach; ?>
		</ul>

		<form method="get" class="sn-admin-filter">
			<input type="hidden" name="page" value="sn-bookings">
			<input type="hidden" name="type" value="<?php echo esc_attr( $type ); ?>">
			<label for="sn-filter-status">Durum</label>
			<select id="sn-filter-status" name="status">
				<option value="">Tümü</option>
				<?php foreach ( sn_booking_statuses() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button class="button">Filtrele</button>
		</form>

		<?php sn_render_bookings_table( $rows ); ?>
	</div>
	<?php
}

/**
 * Render the bookings table.
 *
 * @param array $rows Bookings.
 */
function sn_render_bookings_table( $rows ) {
	if ( ! $rows ) {
		echo '<p>Kayıt bulunamadı.</p>';
		return;
	}
	$statuses = sn_booking_statuses();
	?>
	<table class="widefat striped sn-admin-table">
		<thead><tr>
			<th>#</th><th>Tür</th><th>Üye</th><th>Eğitmen / Salon</th><th>Program / Paket</th><th>Tarih</th><th>Saat</th><th>Durum</th><th>Not</th><th>İşlem</th>
		</tr></thead>
		<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<?php
				$is_hall = 'hall' === $row['_type'];
				$user    = get_userdata( $row['user_id'] );
				$item    = $is_hall ? get_the_title( $row['hall_id'] ) : get_the_title( $row['trainer_id'] );
				$extra   = $is_hall ? ( $row['referee'] ? 'Hakemli' : 'Hakemsiz' ) : get_the_title( $row['program_id'] ? $row['program_id'] : $row['package_id'] );
				$base    = array( 'page' => 'sn-bookings', 'type' => 'all', 'status' => isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '' );
				?>
				<tr>
					<td><?php echo (int) $row['id']; ?></td>
					<td><?php echo $is_hall ? 'Salon' : 'PT'; ?></td>
					<td><?php echo $user ? esc_html( $user->display_name ) : '—'; ?><br><small><?php echo $user ? esc_html( $user->user_email ) : ''; ?></small></td>
					<td><?php echo esc_html( $item ? $item : '—' ); ?></td>
					<td><?php echo esc_html( $extra ? $extra : '—' ); ?></td>
					<td><?php echo esc_html( sn_format_date( $row['booking_date'] ) ); ?></td>
					<td><?php echo esc_html( substr( $row['start_time'], 0, 5 ) . '–' . substr( $row['end_time'], 0, 5 ) ); ?></td>
					<td><span class="sn-status sn-status--<?php echo esc_attr( $row['status'] ); ?>"><?php echo esc_html( isset( $statuses[ $row['status'] ] ) ? $statuses[ $row['status'] ] : $row['status'] ); ?></span></td>
					<td><small><?php echo esc_html( $row['notes'] ? $row['notes'] : '—' ); ?></small></td>
					<td class="sn-admin-table__actions">
						<?php
						$actions = array(
							'approved'  => 'Onayla',
							'rejected'  => 'Reddet',
							'completed' => 'Tamamla',
							'cancelled' => 'İptal',
						);
						foreach ( $actions as $new_status => $label ) {
							if ( $new_status === $row['status'] ) {
								continue;
							}
							$url = wp_nonce_url(
								add_query_arg(
									array_merge(
										$base,
										array(
											'action' => 'sn_booking_action',
											'booking_type' => $row['_type'],
											'booking_id' => $row['id'],
											'new_status' => $new_status,
										)
									),
									admin_url( 'admin-post.php' )
								),
								'sn_booking_action_' . $row['id']
							);
							printf( '<a class="button button-small" href="%s">%s</a> ', esc_url( $url ), esc_html( $label ) );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Handle booking status changes.
 */
function sn_handle_booking_action() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Yetkiniz yok.' );
	}
	$id     = isset( $_GET['booking_id'] ) ? absint( $_GET['booking_id'] ) : 0;
	$type   = isset( $_GET['booking_type'] ) ? sanitize_key( wp_unslash( $_GET['booking_type'] ) ) : 'pt';
	$status = isset( $_GET['new_status'] ) ? sanitize_key( wp_unslash( $_GET['new_status'] ) ) : '';
	check_admin_referer( 'sn_booking_action_' . $id );

	$result = sn_update_booking_status( $type, $id, $status );
	$back   = sn_admin_url( 'sn-bookings', array( 'type' => 'all' ) );
	if ( is_wp_error( $result ) ) {
		$back = add_query_arg(
			array(
				'sn_admin_msg'    => 'error',
				'sn_admin_detail' => rawurlencode( $result->get_error_message() ),
			),
			$back
		);
	} else {
		$back = add_query_arg( 'sn_admin_msg', 'updated', $back );
	}
	wp_safe_redirect( $back );
	exit;
}
add_action( 'admin_post_sn_booking_action', 'sn_handle_booking_action' );

/**
 * Members screen.
 */
function sn_page_members() {
	$users = get_users(
		array(
			'role__in' => array( 'sn_member', 'subscriber', 'administrator' ),
			'orderby'  => 'display_name',
			'number'   => 200,
		)
	);
	$packages = sn_post_options( 'sn_package' );
	?>
	<div class="wrap sn-admin">
		<h1>Üyeler</h1>
		<p class="sn-admin__lead">Üyeleri, iletişim bilgilerini ve paket kredilerini yönet. Üye profilini düzenlemek için isme tıklayın.</p>

		<div class="sn-admin-panel">
			<h2>Paket Ata</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sn-admin-inline">
				<input type="hidden" name="action" value="sn_assign_package_action">
				<?php wp_nonce_field( 'sn_assign_package', 'sn_assign_nonce' ); ?>
				<label for="sn-assign-user">Üye</label>
				<select id="sn-assign-user" name="user_id" required>
					<option value="">Seçin</option>
					<?php foreach ( $users as $user ) : ?>
						<option value="<?php echo (int) $user->ID; ?>"><?php echo esc_html( $user->display_name . ' — ' . $user->user_email ); ?></option>
					<?php endforeach; ?>
				</select>
				<label for="sn-assign-package">Paket</label>
				<select id="sn-assign-package" name="package_id" required>
					<option value="">Seçin</option>
					<?php foreach ( $packages as $id => $name ) : ?>
						<option value="<?php echo (int) $id; ?>"><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button button-primary">Ata</button>
			</form>
			<p class="description">Atama, paketin seans ve geçerlilik süresini kullanır. Ödeme tesiste alınır.</p>
		</div>

		<table class="widefat striped sn-admin-table">
			<thead><tr><th>Üye</th><th>E-posta</th><th>Telefon</th><th>Üyelik</th><th>Kalan Paketler</th><th>Randevu</th><th>İşlem</th></tr></thead>
			<tbody>
				<?php foreach ( $users as $user ) : ?>
					<?php
					$packages_rows = sn_user_packages( $user->ID );
					$bookings      = sn_get_bookings( 'all', array( 'user_id' => $user->ID, 'limit' => 200 ) );
					$since         = get_user_meta( $user->ID, 'sn_member_since', true );
					?>
					<tr>
						<td><strong><?php echo esc_html( $user->display_name ); ?></strong></td>
						<td><?php echo esc_html( $user->user_email ); ?></td>
						<td><?php echo esc_html( get_user_meta( $user->ID, 'sn_phone', true ) ); ?></td>
						<td><?php echo esc_html( $since ? sn_format_date( $since ) : '—' ); ?></td>
						<td>
							<?php
							if ( $packages_rows ) {
								foreach ( $packages_rows as $pkg ) {
									sn_membership_editor( $pkg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
							} else {
								echo '—';
							}
							?>
						</td>
						<td><a href="<?php echo esc_url( sn_admin_url( 'sn-bookings', array( 'user_id' => $user->ID ) ) ); ?>"><?php echo (int) count( $bookings ); ?> randevu</a></td>
						<td><a class="button button-small" href="<?php echo esc_url( get_edit_user_link( $user->ID ) ); ?>">Profili düzenle</a></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * Assign package handler.
 */
function sn_handle_assign_package() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Yetkiniz yok.' );
	}
	check_admin_referer( 'sn_assign_package', 'sn_assign_nonce' );
	$user_id    = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
	$package_id = isset( $_POST['package_id'] ) ? absint( $_POST['package_id'] ) : 0;
	$result     = sn_assign_package( $user_id, $package_id, 'Yönetim tarafından atandı.' );
	$back       = sn_admin_url( 'sn-members' );
	if ( is_wp_error( $result ) ) {
		$back = add_query_arg(
			array(
				'sn_admin_msg'    => 'error',
				'sn_admin_detail' => rawurlencode( $result->get_error_message() ),
			),
			$back
		);
	} else {
		$back = add_query_arg( 'sn_admin_msg', 'package', $back );
	}
	wp_safe_redirect( $back );
	exit;
}
add_action( 'admin_post_sn_assign_package_action', 'sn_handle_assign_package' );

/**
 * Register settings.
 */
function sn_register_settings() {
	$text_fields = array(
		'sn_phone', 'sn_email', 'sn_address', 'sn_hours_weekday', 'sn_hours_weekend',
		'sn_announcement', 'sn_footer_text', 'sn_instagram', 'sn_youtube', 'sn_facebook',
		'sn_open_hour', 'sn_close_hour', 'sn_slot_minutes', 'sn_book_days', 'sn_referee_fee',
	);
	foreach ( $text_fields as $field ) {
		$sanitize = 'absint';
		if ( in_array( $field, array( 'sn_email' ), true ) ) {
			$sanitize = 'sanitize_email';
		} elseif ( in_array( $field, array( 'sn_instagram', 'sn_youtube', 'sn_facebook' ), true ) ) {
			$sanitize = 'esc_url_raw';
		} elseif ( in_array( $field, array( 'sn_address', 'sn_announcement', 'sn_footer_text' ), true ) ) {
			$sanitize = 'sanitize_textarea_field';
		} elseif ( in_array( $field, array( 'sn_referee_fee' ), true ) ) {
			$sanitize = 'floatval';
		} elseif ( ! in_array( $field, array( 'sn_open_hour', 'sn_close_hour', 'sn_slot_minutes', 'sn_book_days' ), true ) ) {
			$sanitize = 'sanitize_text_field';
		}
		register_setting( 'sn_settings_group', $field, array( 'sanitize_callback' => $sanitize ) );
	}
}
add_action( 'admin_init', 'sn_register_settings' );

/**
 * Settings page.
 */
function sn_page_settings() {
	?>
	<div class="wrap sn-admin">
		<h1>SPOR NATION Ayarları</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'sn_settings_group' ); ?>
			<h2>İletişim</h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="sn_phone">Telefon</label></th><td><input class="regular-text" id="sn_phone" name="sn_phone" value="<?php echo esc_attr( sn_setting( 'phone' ) ); ?>"></td></tr>
				<tr><th><label for="sn_email">E-posta</label></th><td><input class="regular-text" type="email" id="sn_email" name="sn_email" value="<?php echo esc_attr( sn_setting( 'email' ) ); ?>"><p class="description">Randevu bildirimleri bu adrese gider.</p></td></tr>
				<tr><th><label for="sn_address">Adres</label></th><td><textarea class="regular-text" id="sn_address" name="sn_address" rows="2"><?php echo esc_textarea( sn_setting( 'address' ) ); ?></textarea></td></tr>
				<tr><th><label for="sn_hours_weekday">Hafta içi saatleri</label></th><td><input class="regular-text" id="sn_hours_weekday" name="sn_hours_weekday" value="<?php echo esc_attr( sn_setting( 'hours_weekday' ) ); ?>"></td></tr>
				<tr><th><label for="sn_hours_weekend">Hafta sonu saatleri</label></th><td><input class="regular-text" id="sn_hours_weekend" name="sn_hours_weekend" value="<?php echo esc_attr( sn_setting( 'hours_weekend' ) ); ?>"></td></tr>
			</table>

			<h2>Randevu Kuralları</h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="sn_open_hour">Açılış saati</label></th><td><input type="number" min="0" max="23" id="sn_open_hour" name="sn_open_hour" value="<?php echo esc_attr( sn_setting( 'open_hour' ) ); ?>"> <span class="description">Salon rezervasyonları bu saatten önce başlamaz.</span></td></tr>
				<tr><th><label for="sn_close_hour">Kapanış saati</label></th><td><input type="number" min="1" max="24" id="sn_close_hour" name="sn_close_hour" value="<?php echo esc_attr( sn_setting( 'close_hour' ) ); ?>"></td></tr>
				<tr><th><label for="sn_slot_minutes">Seans süresi</label></th><td><input type="number" min="30" step="15" id="sn_slot_minutes" name="sn_slot_minutes" value="<?php echo esc_attr( sn_setting( 'slot_minutes' ) ); ?>"> dakika</td></tr>
				<tr><th><label for="sn_book_days">Kaç gün sonrasına randevu</label></th><td><input type="number" min="1" max="365" id="sn_book_days" name="sn_book_days" value="<?php echo esc_attr( sn_setting( 'book_days' ) ); ?>"> gün</td></tr>
				<tr><th><label for="sn_referee_fee">Hakem ücreti</label></th><td><input type="number" min="0" step="10" id="sn_referee_fee" name="sn_referee_fee" value="<?php echo esc_attr( sn_setting( 'referee_fee' ) ); ?>"> ₺</td></tr>
			</table>

			<h2>Duyuru ve Alt Bilgi</h2>
			<table class="form-table" role="presentation">
				<tr><th><label for="sn_announcement">Duyuru şeridi</label></th><td><textarea class="regular-text" id="sn_announcement" name="sn_announcement" rows="2"><?php echo esc_textarea( sn_setting( 'announcement' ) ); ?></textarea><p class="description">Boş bırakırsanız gizlenir.</p></td></tr>
				<tr><th><label for="sn_footer_text">Alt bilgi metni</label></th><td><textarea class="regular-text" id="sn_footer_text" name="sn_footer_text" rows="2"><?php echo esc_textarea( sn_setting( 'footer_text' ) ); ?></textarea></td></tr>
				<tr><th><label for="sn_instagram">Instagram</label></th><td><input class="regular-text" type="url" id="sn_instagram" name="sn_instagram" value="<?php echo esc_attr( sn_setting( 'instagram' ) ); ?>"></td></tr>
				<tr><th><label for="sn_youtube">YouTube</label></th><td><input class="regular-text" type="url" id="sn_youtube" name="sn_youtube" value="<?php echo esc_attr( sn_setting( 'youtube' ) ); ?>"></td></tr>
				<tr><th><label for="sn_facebook">Facebook</label></th><td><input class="regular-text" type="url" id="sn_facebook" name="sn_facebook" value="<?php echo esc_attr( sn_setting( 'facebook' ) ); ?>"></td></tr>
			</table>
			<?php submit_button( 'Ayarları Kaydet' ); ?>
		</form>
		<p class="description">Ana sayfa başlığı, butonlar ve logo için <a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">Görünüm → Özelleştir</a> ekranını kullanın.</p>
	</div>
	<?php
}

/**
 * Setup screen.
 */
function sn_page_setup() {
	$result = null;
	if ( current_user_can( 'manage_options' ) && isset( $_GET['sn_do_setup'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sn_do_setup' ) ) {
		$result = sn_run_setup();
		wp_safe_redirect( add_query_arg( 'sn_admin_msg', 'setup', sn_admin_url( 'sn-setup' ) ) );
		exit;
	}
	?>
	<div class="wrap sn-admin">
		<h1>Kurulum</h1>
		<p class="sn-admin__lead">Bu araç sayfaları, menüyü ve örnek içerikleri oluşturur. Var olan içerikleri silmez; yalnızca eksik olanları ekler.</p>
		<div class="sn-admin-panel">
			<h2>Örnek içerik ve sayfalar</h2>
			<p>Ana sayfa, üyelik, tesis, eğitmenler, salonlar, giriş, kayıt, hesap, randevu ve erişilebilirlik sayfaları oluşturulur. 4 eğitmen, 6 program, 6 paket, 4 salon, 6 ekipman ve 6 olanak eklenir.</p>
			<p><strong>Not:</strong> İşlem idempotenttir (tekrar çalıştırılabilir). Örnek içerikleri daha sonra WordPress panelinden düzenleyip silebilirsiniz.</p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'sn_do_setup', '1', sn_admin_url( 'sn-setup' ) ), 'sn_do_setup' ) ); ?>">Kurulumu Çalıştır</a>
		</div>
		<div class="sn-admin-panel">
			<h2>Yönetici hesabı</h2>
			<p>Mevcut yönetici: <strong><?php echo esc_html( wp_get_current_user()->display_name ); ?></strong> (<?php echo esc_html( wp_get_current_user()->user_email ); ?>)</p>
			<p><a class="button" href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>">Profil ve şifre</a></p>
		</div>
	</div>
	<?php
}
