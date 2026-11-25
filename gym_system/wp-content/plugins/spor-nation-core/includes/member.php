<?php
/**
 * Member area: login, registration, profile, account and booking forms.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end assets for member and booking screens.
 */
function sn_member_assets() {
	wp_enqueue_style( 'sn-member', SN_CORE_URL . 'assets/css/member.css', array( 'sn-main' ), SN_CORE_VERSION );
	wp_enqueue_script( 'sn-booking', SN_CORE_URL . 'assets/js/booking.js', array(), SN_CORE_VERSION, true );
	$range = sn_booking_date_range();
	wp_localize_script(
		'sn-booking',
		'SN_BOOKING',
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'sn_booking' ),
			'minDate'      => $range['min'],
			'maxDate'      => $range['max'],
			'refereeFee'   => sn_referee_fee(),
			'loggedIn'     => is_user_logged_in(),
			'loginUrl'     => sn_page_url( 'giris' ),
			'i18n'         => array(
				'chooseDate'  => 'Önce bir tarih seçin.',
				'loading'     => 'Uygun saatler yükleniyor…',
				'noSlots'     => 'Bu tarihte uygun saat yok. Lütfen başka bir gün deneyin.',
				'chooseSlot'  => 'Bir saat seçin.',
				'error'       => 'Bir hata oluştu. Lütfen tekrar deneyin.',
				'sending'     => 'Gönderiliyor…',
				'submit'      => 'Randevu Talebi Gönder',
				'submitHall'  => 'Rezervasyon Talebi Gönder',
				'full'        => 'Dolu',
				'left'        => 'yer kaldı',
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sn_member_assets' );

/**
 * Human messages for redirects.
 *
 * @return array
 */
function sn_member_messages() {
	return array(
		'login_failed'      => array( 'E-posta veya şifre hatalı. Lütfen tekrar deneyin.', 'error' ),
		'login_empty'       => array( 'E-posta ve şifre alanlarını doldurun.', 'error' ),
		'registered'        => array( 'Üyeliğiniz oluşturuldu. SPOR NATION’a hoş geldiniz!', 'success' ),
		'register_missing'  => array( 'Lütfen zorunlu alanları doldurun.', 'error' ),
		'register_email'    => array( 'Bu e-posta adresi zaten kayıtlı. Giriş yapmayı deneyin.', 'error' ),
		'register_failed'   => array( 'Kayıt tamamlanamadı. Lütfen tekrar deneyin.', 'error' ),
		'register_password' => array( 'Şifre en az 8 karakter olmalı.', 'error' ),
		'profile_saved'     => array( 'Profil bilgileriniz güncellendi.', 'success' ),
		'password_saved'    => array( 'Şifreniz güncellendi.', 'success' ),
		'profile_missing'   => array( 'Ad ve e-posta alanları zorunludur.', 'error' ),
		'booking_login'     => array( 'Randevu almak için giriş yapın.', 'info' ),
		'package_enrolled'  => array( 'Üyeliğiniz başlatıldı. Hoş geldiniz!', 'success' ),
		'package_error'     => array( 'Üyelik başlatılamadı. Lütfen tekrar deneyin.', 'error' ),
	);
}

/**
 * Redirect back with a message.
 *
 * @param string $code    Message code.
 * @param string $fallback Fallback URL.
 */
function sn_redirect_msg( $code, $fallback ) {
	$url = add_query_arg( 'sn_msg', $code, $fallback );
	wp_safe_redirect( $url );
	exit;
}

/**
 * Render the current message.
 */
function sn_show_message() {
	if ( empty( $_GET['sn_msg'] ) ) {
		return;
	}
	$code     = sanitize_key( wp_unslash( $_GET['sn_msg'] ) );
	$messages = sn_member_messages();
	if ( ! isset( $messages[ $code ] ) ) {
		return;
	}
	sn_notice( $messages[ $code ][0], $messages[ $code ][1] );
}

/**
 * Handle login.
 */
function sn_handle_login() {
	if ( ! isset( $_POST['sn_login_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sn_login_nonce'] ) ), 'sn_login' ) ) {
		wp_die( 'Güvenlik doğrulaması başarısız.' );
	}
	$redirect = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : sn_page_url( 'hesabim' );
	$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';

	if ( ! $email || ! $password ) {
		sn_redirect_msg( 'login_empty', $redirect );
	}

	$user = wp_signon(
		array(
			'user_login'    => $email,
			'user_password' => $password,
			'remember'      => true,
		),
		is_ssl()
	);
	if ( is_wp_error( $user ) ) {
		sn_redirect_msg( 'login_failed', $redirect );
	}
	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_nopriv_sn_login', 'sn_handle_login' );
add_action( 'admin_post_sn_login', 'sn_handle_login' );

/**
 * Handle registration.
 */
function sn_handle_register() {
	if ( ! isset( $_POST['sn_register_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sn_register_nonce'] ) ), 'sn_register' ) ) {
		wp_die( 'Güvenlik doğrulaması başarısız.' );
	}
	$redirect = sn_page_url( 'kayit' );
	$first    = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
	$last     = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
	$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone    = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
	$terms    = ! empty( $_POST['terms'] );

	if ( ! empty( $_POST['website'] ) ) {
		wp_safe_redirect( home_url() );
		exit;
	}
	if ( ! $first || ! $email ) {
		sn_redirect_msg( 'register_missing', $redirect );
	}
	if ( strlen( $password ) < 8 ) {
		sn_redirect_msg( 'register_password', $redirect );
	}
	if ( email_exists( $email ) ) {
		sn_redirect_msg( 'register_email', $redirect );
	}
	if ( ! $terms ) {
		sn_redirect_msg( 'register_missing', $redirect );
	}

	$username = sanitize_user( current( explode( '@', $email ) ), true );
	if ( ! $username ) {
		$username = 'sn_member';
	}
	$base = $username;
	$i        = 1;
	while ( username_exists( $username ) ) {
		$username = $base . $i;
		$i++;
	}

	$user_id = wp_create_user( $username, $password, $email );
	if ( is_wp_error( $user_id ) ) {
		sn_redirect_msg( 'register_failed', $redirect );
	}

	wp_update_user(
		array(
			'ID'           => $user_id,
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => trim( $first . ' ' . $last ),
			'role'         => 'sn_member',
		)
	);
	update_user_meta( $user_id, 'sn_phone', $phone );
	update_user_meta( $user_id, 'sn_member_since', current_time( 'Y-m-d' ) );

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true, is_ssl() );

	$return_to = isset( $_GET['redirect_to'] ) ? wp_unslash( $_GET['redirect_to'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$return_to = $return_to ? esc_url_raw( $return_to ) : sn_page_url( 'hesabim' );
	wp_safe_redirect( add_query_arg( 'sn_msg', 'registered', $return_to ) );
	exit;
}
add_action( 'admin_post_nopriv_sn_register', 'sn_handle_register' );
add_action( 'admin_post_sn_register', 'sn_handle_register' );

/**
 * Handle profile update.
 */
function sn_handle_profile() {
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( sn_page_url( 'giris' ) );
		exit;
	}
	if ( ! isset( $_POST['sn_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sn_profile_nonce'] ) ), 'sn_profile' ) ) {
		wp_die( 'Güvenlik doğrulaması başarısız.' );
	}
	$user_id = get_current_user_id();
	$redirect = sn_page_url( 'hesabim' );
	$first   = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
	$last    = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';

	if ( ! $first || ! $email ) {
		sn_redirect_msg( 'profile_missing', $redirect );
	}
	$existing = email_exists( $email );
	if ( $existing && (int) $existing !== (int) $user_id ) {
		sn_redirect_msg( 'register_email', $redirect );
	}

	wp_update_user(
		array(
			'ID'           => $user_id,
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => trim( $first . ' ' . $last ),
			'user_email'   => $email,
		)
	);
	update_user_meta( $user_id, 'sn_phone', $phone );
	update_user_meta( $user_id, 'sn_birthdate', isset( $_POST['birthdate'] ) ? sanitize_text_field( wp_unslash( $_POST['birthdate'] ) ) : '' );

	$code = 'profile_saved';
	if ( ! empty( $_POST['new_password'] ) ) {
		$new = (string) wp_unslash( $_POST['new_password'] );
		if ( strlen( $new ) >= 8 ) {
			wp_set_password( $new, $user_id );
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true, is_ssl() );
			$code = 'password_saved';
		} else {
			sn_redirect_msg( 'register_password', $redirect );
		}
	}

	wp_safe_redirect( add_query_arg( 'sn_msg', $code, $redirect ) );
	exit;
}
add_action( 'admin_post_sn_profile', 'sn_handle_profile' );

/**
 * Login shortcode.
 *
 * @return string
 */
function sn_shortcode_login() {
	if ( is_user_logged_in() ) {
		return '<div class="sn-panel sn-panel--center"><p class="sn-lead">Zaten giriş yaptınız.</p><p><a class="sn-btn sn-btn--primary" href="' . esc_url( sn_page_url( 'hesabim' ) ) . '">Hesabıma Git</a></p></div>';
	}
	$redirect_to = isset( $_GET['redirect_to'] ) ? wp_unslash( $_GET['redirect_to'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$redirect_to = $redirect_to ? esc_url_raw( $redirect_to ) : sn_page_url( 'hesabim' );
	ob_start();
	sn_show_message();
	?>
	<div class="sn-auth">
		<form class="sn-form sn-panel" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2 class="sn-form__title">Tekrar hoş geldin.</h2>
			<p class="sn-form__intro">Randevularını yönet, paketlerini gör ve antrenmanına devam et.</p>
			<input type="hidden" name="action" value="sn_login">
			<input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect_to ); ?>">
			<?php wp_nonce_field( 'sn_login', 'sn_login_nonce' ); ?>
			<p class="sn-field"><label for="sn-email">E-posta</label><input id="sn-email" type="email" name="email" autocomplete="email" required></p>
			<p class="sn-field"><label for="sn-password">Şifre</label><input id="sn-password" type="password" name="password" autocomplete="current-password" required></p>
			<p class="sn-form__row"><button class="sn-btn sn-btn--primary sn-btn--block" type="submit">Giriş Yap</button></p>
			<p class="sn-form__meta"><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Şifremi unuttum</a><span>·</span><a href="<?php echo esc_url( sn_page_url( 'kayit' ) ); ?>">Hesap oluştur</a></p>
		</form>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_login', 'sn_shortcode_login' );

/**
 * Registration shortcode.
 *
 * @return string
 */
function sn_shortcode_register() {
	if ( is_user_logged_in() ) {
		return '<div class="sn-panel sn-panel--center"><p class="sn-lead">Zaten bir hesabınız var.</p><p><a class="sn-btn sn-btn--primary" href="' . esc_url( sn_page_url( 'hesabim' ) ) . '">Hesabıma Git</a></p></div>';
	}
	ob_start();
	sn_show_message();
	?>
	<div class="sn-auth">
		<form class="sn-form sn-panel" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h2 class="sn-form__title">SPOR NATION üyesi ol.</h2>
			<p class="sn-form__intro">Üyelik ücretsizdir. Randevu talepleri üyelere açıktır; ödeme tesiste yapılır.</p>
			<input type="hidden" name="action" value="sn_register">
			<?php wp_nonce_field( 'sn_register', 'sn_register_nonce' ); ?>
			<div class="sn-form__grid">
				<p class="sn-field"><label for="sn-first">Ad</label><input id="sn-first" type="text" name="first_name" autocomplete="given-name" required></p>
				<p class="sn-field"><label for="sn-last">Soyad</label><input id="sn-last" type="text" name="last_name" autocomplete="family-name"></p>
			</div>
			<p class="sn-field"><label for="sn-remail">E-posta</label><input id="sn-remail" type="email" name="email" autocomplete="email" required></p>
			<p class="sn-field"><label for="sn-phone">Telefon</label><input id="sn-phone" type="tel" name="phone" autocomplete="tel" placeholder="05xx xxx xx xx"></p>
			<p class="sn-field"><label for="sn-rpassword">Şifre</label><input id="sn-rpassword" type="password" name="password" autocomplete="new-password" minlength="8" required><span class="sn-field__hint">En az 8 karakter.</span></p>
			<div class="sn-field sn-field--check">
				<div class="sn-terms-row">
					<input id="sn-terms" type="checkbox" name="terms" value="1" required oninvalid="this.setCustomValidity('Devam etmek için lütfen koşulları onaylayın.')" oninput="this.setCustomValidity('')">
					<label for="sn-terms"><?php echo esc_html__( 'Üyelik koşullarını ve KVKK aydınlatma metnini okudum, kabul ediyorum.', 'spor-nation' ); ?></label>
				</div>
				<p class="sn-terms-links">
					<a href="<?php echo esc_url( sn_page_url( 'uyelik-kosullari' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'Üyelik Koşulları', 'spor-nation' ); ?></a>
					<span aria-hidden="true"> · </span>
					<a href="<?php echo esc_url( sn_page_url( 'kvkk-aydinlatma-metni' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'KVKK Aydınlatma Metni', 'spor-nation' ); ?></a>
				</p>
			</div>
			<p class="sn-hp" aria-hidden="true"><label>Web sitesi<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
			<p class="sn-form__row"><button class="sn-btn sn-btn--primary sn-btn--block" type="submit">Hesap Oluştur</button></p>
			<p class="sn-form__meta">Hesabınız var mı? <a href="<?php echo esc_url( sn_page_url( 'giris' ) ); ?>">Giriş yapın</a></p>
		</form>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_register', 'sn_shortcode_register' );

/**
 * Account shortcode.
 *
 * @return string
 */
function sn_shortcode_account() {
	if ( ! is_user_logged_in() ) {
		return '<div class="sn-panel sn-panel--center"><p class="sn-lead">Hesabınızı görmek için giriş yapın.</p><p><a class="sn-btn sn-btn--primary" href="' . esc_url( add_query_arg( 'redirect_to', sn_page_url( 'hesabim' ), sn_page_url( 'giris' ) ) ) . '">Giriş Yap</a></p></div>';
	}
	$user = wp_get_current_user();
	$rows = sn_get_bookings( 'all', array( 'user_id' => $user->ID, 'limit' => 100, 'order' => 'DESC' ) );
	$packages = sn_user_packages( $user->ID );
	ob_start();
	sn_show_message();
	?>
	<div class="sn-account">
		<header class="sn-account__head">
			<div class="sn-account__identity">
				<span class="sn-avatar" aria-hidden="true"><?php echo esc_html( mb_substr( $user->display_name, 0, 1 ) ); ?></span>
				<div>
					<p class="sn-eyebrow">ÜYE PANELİ</p>
					<h2 class="sn-account__name"><?php echo esc_html( $user->display_name ); ?></h2>
					<p class="sn-account__mail"><?php echo esc_html( $user->user_email ); ?></p>
				</div>
			</div>
			<div class="sn-account__actions">
				<a class="sn-btn sn-btn--ghost" href="<?php echo esc_url( sn_page_url( 'pt-randevu' ) ); ?>">PT Randevusu</a>
				<a class="sn-btn sn-btn--ghost" href="<?php echo esc_url( sn_page_url( 'salon-rezervasyon' ) ); ?>">Salon Rezervasyonu</a>
				<a class="sn-btn sn-btn--text" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Çıkış</a>
			</div>
		</header>

		<section class="sn-account__section" aria-labelledby="sn-packages-title">
			<h3 id="sn-packages-title" class="sn-subtitle">Paketlerim</h3>
			<?php if ( $packages ) : ?>
				<?php
				// The next approved PT session gives the strip a real "what's next".
				$upcoming = array();
				foreach ( (array) $rows as $row ) {
					if ( 'pt' !== $row['_type'] || 'approved' !== $row['status'] || empty( $row['booking_date'] ) ) {
						continue;
					}
					if ( strtotime( $row['booking_date'] ) < current_time( 'timestamp' ) - DAY_IN_SECONDS ) {
						continue;
					}
					$upcoming[] = $row;
				}
				usort(
					$upcoming,
					function ( $a, $b ) {
						return strcmp( $a['booking_date'] . $a['start_time'], $b['booking_date'] . $b['start_time'] );
					}
				);
				$next = $upcoming ? $upcoming[0] : null;

				foreach ( $packages as $pkg ) :
					$total  = max( 1, (int) $pkg['total_sessions'] );
					$left   = (int) $pkg['remaining'];
					$used   = $total - $left;
					$stubs  = '';
					for ( $i = 0; $i < $total; $i++ ) {
						$stubs .= '<span class="sn-credit-stub' . ( $i < $used ? ' is-used' : ' is-left' ) . '" aria-hidden="true"></span>';
					}
					?>
					<div class="sn-credit-strip" role="group" aria-label="<?php echo esc_attr( get_the_title( $pkg['package_id'] ) . ' seans kredisi' ); ?>">
						<div class="sn-credit-strip__head">
							<div>
								<p class="sn-eyebrow">SEANS KREDİSİ</p>
								<h4><?php echo esc_html( get_the_title( $pkg['package_id'] ) ); ?></h4>
							</div>
							<p class="sn-credit-strip__count"><strong><?php echo (int) $left; ?></strong><span> / <?php echo (int) $total; ?> seans</span></p>
						</div>
						<div class="sn-credit-strip__tickets" aria-label="<?php echo esc_attr( $left . ' seans kaldı, ' . $used . ' seans kullanıldı' ); ?>">
							<?php echo $stubs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
						<div class="sn-credit-strip__foot">
							<span>Geçerlilik: <?php echo esc_html( sn_format_date( $pkg['expires_at'] ) ); ?></span>
							<?php if ( $next ) : ?>
								<span>Sıradaki: <strong><?php echo esc_html( sn_format_date( $next['booking_date'] ) ); ?></strong> · <?php echo esc_html( substr( $next['start_time'], 0, 5 ) ); ?> · <?php echo esc_html( get_the_title( $next['trainer_id'] ) ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<p class="sn-muted">Aktif paketiniz yok. Paketler tesiste resepsiyondan alınabilir veya <a href="<?php echo esc_url( sn_page_url( 'uyelik' ) ); ?>">üyelik sayfasından</a> bilgi alabilirsiniz.</p>
			<?php endif; ?>
		</section>

		<section class="sn-account__section" aria-labelledby="sn-bookings-title">
			<h3 id="sn-bookings-title" class="sn-subtitle">Randevularım</h3>
			<?php if ( $rows ) : ?>
				<div class="sn-table-wrap">
					<table class="sn-table">
						<thead><tr><th scope="col">Tür</th><th scope="col">Detay</th><th scope="col">Tarih</th><th scope="col">Saat</th><th scope="col">Durum</th><th scope="col"><span class="screen-reader-text">İşlem</span></th></tr></thead>
						<tbody>
							<?php foreach ( $rows as $row ) : ?>
								<?php
								$is_hall = 'hall' === $row['_type'];
								$item    = $is_hall ? get_the_title( $row['hall_id'] ) : get_the_title( $row['trainer_id'] );
								$extra   = $is_hall
									? ( $row['referee'] ? 'Hakemli' : 'Hakemsiz' )
									: get_the_title( $row['program_id'] ? $row['program_id'] : $row['package_id'] );
								$cancellable = in_array( $row['status'], array( 'pending', 'approved' ), true );
								?>
								<tr>
									<td data-label="Tür"><?php echo $is_hall ? 'Salon' : 'PT'; ?></td>
									<td data-label="Detay"><strong><?php echo esc_html( $item ); ?></strong><br><span class="sn-muted"><?php echo esc_html( $extra ); ?></span></td>
									<td data-label="Tarih"><?php echo esc_html( sn_format_date( $row['booking_date'] ) ); ?></td>
									<td data-label="Saat"><?php echo esc_html( substr( $row['start_time'], 0, 5 ) . ' – ' . substr( $row['end_time'], 0, 5 ) ); ?></td>
									<td data-label="Durum"><span class="sn-status sn-status--<?php echo esc_attr( $row['status'] ); ?>"><?php echo esc_html( sn_booking_status_label( $row['status'] ) ); ?></span></td>
									<td>
										<?php if ( $cancellable ) : ?>
											<button type="button" class="sn-btn sn-btn--text sn-cancel" data-type="<?php echo esc_attr( $row['_type'] ); ?>" data-id="<?php echo (int) $row['id']; ?>">İptal et</button>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<p class="sn-muted">Henüz randevunuz yok. <a href="<?php echo esc_url( sn_page_url( 'pt-randevu' ) ); ?>">İlk PT randevunuzu</a> veya <a href="<?php echo esc_url( sn_page_url( 'salon-rezervasyon' ) ); ?>">salon rezervasyonunuzu</a> oluşturun.</p>
			<?php endif; ?>
		</section>

		<section class="sn-account__section" aria-labelledby="sn-profile-title">
			<h3 id="sn-profile-title" class="sn-subtitle">Profil Bilgilerim</h3>
			<form class="sn-form sn-form--panel" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="sn_profile">
				<?php wp_nonce_field( 'sn_profile', 'sn_profile_nonce' ); ?>
				<div class="sn-form__grid">
					<p class="sn-field"><label for="sn-pfirst">Ad</label><input id="sn-pfirst" type="text" name="first_name" value="<?php echo esc_attr( $user->first_name ); ?>" required></p>
					<p class="sn-field"><label for="sn-plast">Soyad</label><input id="sn-plast" type="text" name="last_name" value="<?php echo esc_attr( $user->last_name ); ?>"></p>
					<p class="sn-field"><label for="sn-pemail">E-posta</label><input id="sn-pemail" type="email" name="email" value="<?php echo esc_attr( $user->user_email ); ?>" required></p>
					<p class="sn-field"><label for="sn-pphone">Telefon</label><input id="sn-pphone" type="tel" name="phone" value="<?php echo esc_attr( get_user_meta( $user->ID, 'sn_phone', true ) ); ?>"></p>
					<p class="sn-field"><label for="sn-pbirth">Doğum tarihi</label><input id="sn-pbirth" type="date" name="birthdate" value="<?php echo esc_attr( get_user_meta( $user->ID, 'sn_birthdate', true ) ); ?>"></p>
					<p class="sn-field"><label for="sn-ppass">Yeni şifre</label><input id="sn-ppass" type="password" name="new_password" autocomplete="new-password" minlength="8"><span class="sn-field__hint">Değiştirmek istemiyorsanız boş bırakın.</span></p>
				</div>
				<p><button class="sn-btn sn-btn--primary" type="submit">Bilgileri Kaydet</button></p>
			</form>
		</section>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_account', 'sn_shortcode_account' );

/**
 * PT booking shortcode.
 *
 * @return string
 */
function sn_shortcode_pt_booking() {
	if ( ! is_user_logged_in() ) {
		return sn_booking_login_box();
	}
	$programs = sn_post_options( 'sn_program' );
	$trainers = sn_post_options( 'sn_trainer' );
	$packages = array();
	foreach ( sn_user_packages( get_current_user_id() ) as $row ) {
		$packages[ $row['package_id'] ] = get_the_title( $row['package_id'] ) . ' — ' . (int) $row['remaining'] . ' seans kaldı';
	}
	$range     = sn_booking_date_range();
	$preselect = isset( $_GET['trainer'] ) ? absint( $_GET['trainer'] ) : 0;
	ob_start();
	sn_show_message();
	?>
	<form class="sn-booking sn-panel" data-sn-booking="pt" novalidate>
		<div class="sn-booking__head">
			<h2 class="sn-form__title">PT Randevusu</h2>
			<p class="sn-form__intro">Programını veya paketini seç, eğitmenini ve saatini belirle. Talebin yönetim onayından sonra kesinleşir.</p>
		</div>

		<fieldset class="sn-choice">
			<legend class="sn-field__label">Ne ile devam etmek istersin?</legend>
			<div class="sn-choice__options">
				<label class="sn-choice__option"><input type="radio" name="mode" value="program" checked> <span>Program seç</span></label>
				<label class="sn-choice__option"><input type="radio" name="mode" value="package" <?php disabled( empty( $packages ) ); ?>> <span>Paket kullan<?php echo $packages ? '' : ' (aktif paket yok)'; ?></span></label>
			</div>
		</fieldset>

		<div class="sn-booking__grid">
			<p class="sn-field" data-mode="program"><label for="sn-program">Program</label>
				<select id="sn-program" name="program_id">
					<option value="">Program seçin</option>
					<?php foreach ( $programs as $id => $title ) : ?>
						<option value="<?php echo (int) $id; ?>"><?php echo esc_html( $title ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="sn-field" data-mode="package" hidden><label for="sn-package">Paket</label>
				<select id="sn-package" name="package_id" disabled>
					<option value="">Paket seçin</option>
					<?php foreach ( $packages as $id => $title ) : ?>
						<option value="<?php echo (int) $id; ?>"><?php echo esc_html( $title ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="sn-field"><label for="sn-trainer">Eğitmen</label>
				<select id="sn-trainer" name="trainer_id" required>
					<option value="">Eğitmen seçin</option>
					<?php foreach ( $trainers as $id => $title ) : ?>
						<option value="<?php echo (int) $id; ?>"<?php selected( $preselect, $id ); ?>><?php echo esc_html( $title ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="sn-field"><label for="sn-date">Tarih</label>
				<input id="sn-date" type="date" name="date" min="<?php echo esc_attr( $range['min'] ); ?>" max="<?php echo esc_attr( $range['max'] ); ?>" required>
			</p>
		</div>

		<div class="sn-slots" data-slots>
			<p class="sn-slots__hint">Uygun saatleri görmek için tarih seçin.</p>
		</div>
		<input type="hidden" name="time" data-time>

		<p class="sn-field"><label for="sn-notes">Not (isteğe bağlı)</label><textarea id="sn-notes" name="notes" rows="3" placeholder="Hedefin, sakatlık geçmişin veya eğitmene iletmek istediklerin…"></textarea></p>
		<p class="sn-booking__summary" data-summary>Seans ücreti tesiste tahsil edilir.</p>
		<p><button class="sn-btn sn-btn--primary sn-btn--lg" type="submit" data-submit>Randevu Talebi Gönder</button></p>
		<div class="sn-booking__notice" data-notice role="status" aria-live="polite"></div>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_pt_booking', 'sn_shortcode_pt_booking' );

/**
 * Hall booking shortcode.
 *
 * @return string
 */
function sn_shortcode_hall_booking() {
	if ( ! is_user_logged_in() ) {
		return sn_booking_login_box();
	}
	$halls     = sn_post_options( 'sn_hall' );
	$range     = sn_booking_date_range();
	$preselect = isset( $_GET['hall'] ) ? absint( $_GET['hall'] ) : 0;
	ob_start();
	sn_show_message();
	?>
	<form class="sn-booking sn-panel" data-sn-booking="hall" novalidate>
		<div class="sn-booking__head">
			<h2 class="sn-form__title">Salon Rezervasyonu</h2>
			<p class="sn-form__intro">Salonunu ve saatini seç. İstersen hakem hizmeti ekle. Ödeme tesiste yapılır.</p>
		</div>
		<div class="sn-booking__grid">
			<p class="sn-field"><label for="sn-hall">Salon</label>
				<select id="sn-hall" name="hall_id" required>
					<option value="">Salon seçin</option>
					<?php foreach ( $halls as $id => $title ) : ?>
						<option value="<?php echo (int) $id; ?>"<?php selected( $preselect, $id ); ?>><?php echo esc_html( $title ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="sn-field"><label for="sn-hall-date">Tarih</label>
				<input id="sn-hall-date" type="date" name="date" min="<?php echo esc_attr( $range['min'] ); ?>" max="<?php echo esc_attr( $range['max'] ); ?>" required>
			</p>
		</div>

		<div class="sn-slots" data-slots>
			<p class="sn-slots__hint">Uygun saatleri görmek için salon ve tarih seçin.</p>
		</div>
		<input type="hidden" name="time" data-time>

		<p class="sn-field sn-field--check"><label><input type="checkbox" name="referee" value="1"> Hakem hizmeti istiyorum <span class="sn-muted">(+<?php echo esc_html( sn_format_price( sn_referee_fee() ) ); ?>)</span></label></p>
		<p class="sn-field"><label for="sn-hall-notes">Not (isteğe bağlı)</label><textarea id="sn-hall-notes" name="notes" rows="3" placeholder="Etkinlik türü, katılımcı sayısı…"></textarea></p>
		<p class="sn-booking__summary" data-summary>Salon ücreti tesiste tahsil edilir.</p>
		<p><button class="sn-btn sn-btn--primary sn-btn--lg" type="submit" data-submit>Rezervasyon Talebi Gönder</button></p>
		<div class="sn-booking__notice" data-notice role="status" aria-live="polite"></div>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_hall_booking', 'sn_shortcode_hall_booking' );

/**
 * Login prompt used by booking pages.
 *
 * @return string
 */
function sn_booking_login_box() {
	return '<div class="sn-panel sn-panel--center"><p class="sn-eyebrow">ÜYELERE ÖZEL</p><p class="sn-lead">Randevu almak için giriş yapmanız gerekir.</p><p class="sn-panel__actions"><a class="sn-btn sn-btn--primary" href="' . esc_url( sn_page_url( 'giris' ) ) . '">Giriş Yap</a><a class="sn-btn sn-btn--ghost" href="' . esc_url( sn_page_url( 'kayit' ) ) . '">Üye Ol</a></p></div>';
}

/**
 * Member profile fields in the WordPress admin.
 *
 * @param WP_User $user User.
 */
function sn_user_profile_fields( $user ) {
	if ( ! current_user_can( 'edit_user', $user->ID ) ) {
		return;
	}
	?>
	<h2>SPOR NATION Üyelik</h2>
	<table class="form-table">
		<tr><th><label for="sn-admin-phone">Telefon</label></th><td><input type="text" id="sn-admin-phone" name="sn_phone" value="<?php echo esc_attr( get_user_meta( $user->ID, 'sn_phone', true ) ); ?>" class="regular-text"></td></tr>
		<tr><th><label for="sn-admin-birth">Doğum tarihi</label></th><td><input type="date" id="sn-admin-birth" name="sn_birthdate" value="<?php echo esc_attr( get_user_meta( $user->ID, 'sn_birthdate', true ) ); ?>"></td></tr>
		<tr><th>Üyelik başlangıcı</th><td><?php echo esc_html( get_user_meta( $user->ID, 'sn_member_since', true ) ? sn_format_date( get_user_meta( $user->ID, 'sn_member_since', true ) ) : '—' ); ?></td></tr>
	</table>
	<?php
}
add_action( 'edit_user_profile', 'sn_user_profile_fields' );
add_action( 'show_user_profile', 'sn_user_profile_fields' );

/**
 * Save member profile fields.
 *
 * @param int $user_id User ID.
 */
function sn_save_user_profile_fields( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}
	if ( isset( $_POST['sn_phone'] ) ) {
		update_user_meta( $user_id, 'sn_phone', sanitize_text_field( wp_unslash( $_POST['sn_phone'] ) ) );
	}
	if ( isset( $_POST['sn_birthdate'] ) ) {
		update_user_meta( $user_id, 'sn_birthdate', sanitize_text_field( wp_unslash( $_POST['sn_birthdate'] ) ) );
	}
}
add_action( 'personal_options_update', 'sn_save_user_profile_fields' );
add_action( 'edit_user_profile_update', 'sn_save_user_profile_fields' );
