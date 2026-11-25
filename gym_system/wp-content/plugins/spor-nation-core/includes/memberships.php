<?php
/**
 * Self-service membership enrollment and admin membership editing.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enroll a member in a package.
 *
 * @param int $user_id    Member ID.
 * @param int $package_id Package post ID.
 * @return int|WP_Error Membership row ID or error.
 */
function sn_enroll_package( $user_id, $package_id ) {
	$package = get_post( (int) $package_id );
	if ( ! $package || 'sn_package' !== $package->post_type || 'publish' !== $package->post_status ) {
		return new WP_Error( 'sn_invalid_package', 'Paket bulunamadı.' );
	}
	return sn_assign_package( (int) $user_id, (int) $package_id, 'Üyelik sayfasından seçildi.' );
}

/**
 * Front-end enrollment handler.
 *
 * @return void
 */
function sn_handle_enroll() {
	if ( ! isset( $_POST['sn_enroll_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sn_enroll_nonce'] ) ), 'sn_enroll' ) ) {
		wp_die( 'Güvenlik doğrulaması başarısız.' );
	}
	$package_id = isset( $_POST['package_id'] ) ? absint( $_POST['package_id'] ) : 0;
	$uyelik     = function_exists( 'sn_page_url' ) ? sn_page_url( 'uyelik' ) : home_url( '/' );

	if ( ! is_user_logged_in() ) {
		$login = function_exists( 'sn_page_url' ) ? sn_page_url( 'giris' ) : wp_login_url();
		wp_safe_redirect( add_query_arg( 'redirect_to', urlencode( add_query_arg( 'package', $package_id, $uyelik ) ), $login ) );
		exit;
	}

	$result = sn_enroll_package( get_current_user_id(), $package_id );
	if ( is_wp_error( $result ) ) {
		wp_safe_redirect( add_query_arg( 'sn_msg', 'package_error', $uyelik ) );
		exit;
	}
	wp_safe_redirect( add_query_arg( 'sn_msg', 'package_enrolled', $uyelik ) );
	exit;
}
add_action( 'admin_post_sn_enroll', 'sn_handle_enroll' );
add_action( 'admin_post_nopriv_sn_enroll', 'sn_handle_enroll' );

/**
 * Allowed membership statuses.
 *
 * @return array
 */
function sn_membership_statuses() {
	return array( 'active', 'suspended', 'expired', 'cancelled' );
}

/**
 * Editable membership fields, rendered in the admin Members screen.
 *
 * @param array $row Membership row.
 * @return void
 */
function sn_membership_editor( $row ) {
	$status = in_array( $row['status'], sn_membership_statuses(), true ) ? $row['status'] : 'active';
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sn-admin-membership">
		<input type="hidden" name="action" value="sn_update_membership">
		<input type="hidden" name="row_id" value="<?php echo (int) $row['id']; ?>">
		<?php wp_nonce_field( 'sn_update_membership', 'sn_membership_nonce' ); ?>
		<label><?php echo esc_html( get_the_title( $row['package_id'] ) ); ?></label>
		<select name="status" aria-label="Durum">
			<?php foreach ( sn_membership_statuses() as $key ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $status, $key ); ?>><?php echo esc_html( sn_membership_status_label( $key ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<label>Bitiş <input type="datetime-local" name="expires_at" value="<?php echo esc_attr( $row['expires_at'] ? str_replace( ' ', 'T', substr( $row['expires_at'], 0, 16 ) ) : '' ); ?>"></label>
		<label>Toplam <input type="number" min="0" name="total_sessions" value="<?php echo (int) $row['total_sessions']; ?>"></label>
		<label>Kullanılan <input type="number" min="0" name="used_sessions" value="<?php echo (int) $row['used_sessions']; ?>"></label>
		<button class="button button-small">Kaydet</button>
	</form>
	<?php
}

/**
 * Admin membership update handler.
 *
 * @return void
 */
function sn_handle_update_membership() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Yetkiniz yok.' );
	}
	check_admin_referer( 'sn_update_membership', 'sn_membership_nonce' );

	global $wpdb;
	$row_id = isset( $_POST['row_id'] ) ? absint( $_POST['row_id'] ) : 0;
	$row    = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $wpdb->prefix . 'sn_member_packages WHERE id = %d', $row_id ), ARRAY_A );
	if ( ! $row ) {
		wp_safe_redirect( add_query_arg( array( 'sn_admin_msg' => 'error', 'sn_admin_detail' => rawurlencode( 'Üyelik kaydı bulunamadı.' ) ), sn_admin_url( 'sn-members' ) ) );
		exit;
	}

	$status = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : $row['status'];
	$status = in_array( $status, sn_membership_statuses(), true ) ? $status : $row['status'];
	$expiry = isset( $_POST['expires_at'] ) ? sanitize_text_field( wp_unslash( $_POST['expires_at'] ) ) : $row['expires_at'];
	$expiry = $expiry ? str_replace( 'T', ' ', substr( $expiry, 0, 16 ) ) . ':00' : null;

	$wpdb->update(
		$wpdb->prefix . 'sn_member_packages',
		array(
			'status'         => $status,
			'expires_at'     => $expiry,
			'total_sessions' => isset( $_POST['total_sessions'] ) ? absint( $_POST['total_sessions'] ) : (int) $row['total_sessions'],
			'used_sessions'  => isset( $_POST['used_sessions'] ) ? absint( $_POST['used_sessions'] ) : (int) $row['used_sessions'],
		),
		array( 'id' => $row_id ),
		array( '%s', '%s', '%d', '%d' ),
		array( '%d' )
	);

	if ( $status !== $row['status'] || $expiry !== $row['expires_at'] ) {
		sn_clear_expiry_flags( (int) $row['user_id'] );
		sn_membership_notify(
			(int) $row['user_id'],
			'status',
			(int) $row['package_id'],
			$row_id,
			array( 'status' => $status, 'expires' => $expiry )
		);
	}

	wp_safe_redirect( add_query_arg( 'sn_admin_msg', 'membership', sn_admin_url( 'sn-members' ) ) );
	exit;
}
add_action( 'admin_post_sn_update_membership', 'sn_handle_update_membership' );
