<?php
/**
 * Contact form: front-end submission, e-mail delivery and admin message log.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Contact messages table name.
 *
 * @return string
 */
function sn_contact_table() {
	global $wpdb;
	return $wpdb->prefix . 'sn_contact_messages';
}

/**
 * Contact form shortcode. Append to the İletişim page content.
 *
 * @return string
 */
function sn_shortcode_contact_form() {
	if ( isset( $_GET['sn_contact'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$code = sanitize_key( wp_unslash( $_GET['sn_contact'] ) );
		if ( 'sent' === $code ) {
			sn_notice( 'Mesajınız alındı. En kısa sürede size döneceğiz.', 'success' );
		} elseif ( 'error' === $code ) {
			sn_notice( 'Mesaj gönderilemedi. Lütfen bilgilerinizi kontrol edip tekrar deneyin.', 'error' );
		}
	}
	ob_start();
	?>
	<form class="sn-form sn-panel" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h2 class="sn-form__title">Bize yazın</h2>
		<p class="sn-form__intro">Sorularınız, önerileriniz ve geri bildirimleriniz için bize ulaşın.</p>
		<input type="hidden" name="action" value="sn_contact">
		<?php wp_nonce_field( 'sn_contact', 'sn_contact_nonce' ); ?>
		<p class="sn-form__grid">
			<span class="sn-field"><label for="sn-contact-name">Ad Soyad</label><input id="sn-contact-name" type="text" name="name" autocomplete="name" required></span>
			<span class="sn-field"><label for="sn-contact-email">E-posta</label><input id="sn-contact-email" type="email" name="email" autocomplete="email" required></span>
		</p>
		<p class="sn-field"><label for="sn-contact-phone">Telefon</label><input id="sn-contact-phone" type="tel" name="phone" autocomplete="tel"></p>
		<p class="sn-field"><label for="sn-contact-subject">Konu</label><input id="sn-contact-subject" type="text" name="subject" required></p>
		<p class="sn-field"><label for="sn-contact-message">Mesaj</label><textarea id="sn-contact-message" name="message" rows="6" required></textarea></p>
		<p class="sn-hp" aria-hidden="true"><label>Web sitesi<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<p><button class="sn-btn sn-btn--primary sn-btn--lg" type="submit">Mesaj Gönder</button></p>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_contact_form', 'sn_shortcode_contact_form' );

/**
 * Handle contact form submission.
 *
 * @return void
 */
function sn_handle_contact() {
	if ( ! isset( $_POST['sn_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sn_contact_nonce'] ) ), 'sn_contact' ) ) {
		wp_die( 'Güvenlik doğrulaması başarısız.' );
	}
	$back = function_exists( 'sn_page_url' ) ? sn_page_url( 'iletisim' ) : home_url( '/' );

	if ( ! empty( $_POST['website'] ) ) {
		wp_safe_redirect( home_url() );
		exit;
	}

	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

	if ( ! $name || ! is_email( $email ) || ! $subject || strlen( $message ) < 10 ) {
		wp_safe_redirect( add_query_arg( 'sn_contact', 'error', $back ) );
		exit;
	}

	global $wpdb;
	$inserted = $wpdb->insert(
		sn_contact_table(),
		array(
			'name'       => $name,
			'email'      => $email,
			'phone'      => $phone,
			'subject'    => $subject,
			'message'    => $message,
			'status'     => 'unread',
			'created_at' => current_time( 'mysql' ),
		),
		array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
	);

	$to      = function_exists( 'sn_setting' ) ? sn_setting( 'email', get_option( 'admin_email' ) ) : get_option( 'admin_email' );
	$subject = 'İletişim formu: ' . $subject;
	$body    = sprintf(
		"Ad Soyad: %s\nE-posta: %s\nTelefon: %s\nKonu: %s\n\n%s\n\nSPOR NATION",
		$name,
		$email,
		$phone ? $phone : '—',
		$subject,
		$message
	);
	wp_mail( $to, $subject, $body );

	wp_safe_redirect( add_query_arg( 'sn_contact', $inserted ? 'sent' : 'error', $back ) );
	exit;
}
add_action( 'admin_post_nopriv_sn_contact', 'sn_handle_contact' );
add_action( 'admin_post_sn_contact', 'sn_handle_contact' );

/**
 * Admin contact messages screen.
 *
 * @return void
 */
function sn_page_contacts() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wpdb;
	$rows = $wpdb->get_results( 'SELECT * FROM ' . sn_contact_table() . ' ORDER BY created_at DESC, id DESC LIMIT 100', ARRAY_A );
	?>
	<div class="wrap sn-admin">
		<h1>İletişim Mesajları</h1>
		<p class="sn-admin__lead">İletişim formundan gelen mesajlar burada saklanır.</p>
		<table class="widefat striped sn-admin-table">
			<thead><tr><th>Tarih</th><th>Ad Soyad</th><th>E-posta</th><th>Konu</th><th>Mesaj</th><th>Durum</th><th>İşlem</th></tr></thead>
			<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="7">Henüz mesaj yok.</td></tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['created_at'] ); ?></td>
							<td><?php echo esc_html( $row['name'] ); ?></td>
							<td><a href="mailto:<?php echo esc_attr( antispambot( $row['email'] ) ); ?>"><?php echo esc_html( antispambot( $row['email'] ) ); ?></a></td>
							<td><?php echo esc_html( $row['subject'] ); ?></td>
							<td><?php echo esc_html( wp_trim_words( $row['message'], 20 ) ); ?></td>
							<td><?php echo 'read' === $row['status'] ? 'Okundu' : 'Okunmadı'; ?></td>
							<td>
								<?php if ( 'read' !== $row['status'] ) : ?>
									<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( sn_admin_url( 'sn-contacts', array( 'sn_read' => (int) $row['id'] ) ), 'sn_contact_read' ) ); ?>">Okundu işaretle</a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * Mark a contact message as read.
 *
 * @return void
 */
function sn_handle_contact_read() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! isset( $_GET['sn_read'] ) || ! isset( $_GET['_wpnonce'] ) ) {
		return;
	}
	check_admin_referer( 'sn_contact_read' );
	global $wpdb;
	$wpdb->update(
		sn_contact_table(),
		array( 'status' => 'read' ),
		array( 'id' => absint( $_GET['sn_read'] ) ),
		array( '%s' ),
		array( '%d' )
	);
	wp_safe_redirect( sn_admin_url( 'sn-contacts' ) );
	exit;
}
add_action( 'admin_init', 'sn_handle_contact_read' );
