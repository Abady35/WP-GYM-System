<?php
/**
 * Admin meta boxes for gym content.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin assets.
 *
 * @param string $hook Current admin page.
 */
function sn_admin_assets( $hook ) {
	$screen = get_current_screen();
	$types  = array( 'sn_trainer', 'sn_program', 'sn_package', 'sn_hall', 'sn_equipment', 'sn_amenity' );
	if ( ! $screen || ! in_array( $screen->post_type, $types, true ) ) {
		if ( false === strpos( (string) $hook, 'spor-nation' ) && false === strpos( (string) $hook, 'sn-' ) && 'profile.php' !== $hook && 'user-edit.php' !== $hook ) {
			return;
		}
	}

	wp_enqueue_media();
	wp_enqueue_style( 'sn-admin', SN_CORE_URL . 'assets/css/admin.css', array(), SN_CORE_VERSION );
	wp_enqueue_script( 'sn-admin', SN_CORE_URL . 'assets/js/admin.js', array( 'jquery' ), SN_CORE_VERSION, true );
	wp_localize_script(
		'sn-admin',
		'SN_ADMIN',
		array(
			'choose'  => 'Görsel seç',
			'use'     => 'Kullan',
			'remove'  => 'Kaldır',
			'confirm' => 'Bu satırı silmek istiyor musunuz?',
		)
	);
}
add_action( 'admin_enqueue_scripts', 'sn_admin_assets' );

/**
 * Register meta boxes.
 */
function sn_register_meta_boxes() {
	add_meta_box( 'sn_trainer_details', 'Eğitmen Bilgileri', 'sn_metabox_trainer', 'sn_trainer', 'normal', 'high' );
	add_meta_box( 'sn_trainer_availability', 'Haftalık Uygunluk', 'sn_metabox_availability', 'sn_trainer', 'normal', 'high' );
	add_meta_box( 'sn_program_details', 'Program Bilgileri', 'sn_metabox_program', 'sn_program', 'normal', 'high' );
	add_meta_box( 'sn_package_details', 'Paket Bilgileri', 'sn_metabox_package', 'sn_package', 'normal', 'high' );
	add_meta_box( 'sn_hall_details', 'Salon Bilgileri', 'sn_metabox_hall', 'sn_hall', 'normal', 'high' );
	add_meta_box( 'sn_equipment_details', 'Ekipman Bilgileri', 'sn_metabox_equipment', 'sn_equipment', 'normal', 'high' );
	add_meta_box( 'sn_amenity_details', 'Olanak Bilgileri', 'sn_metabox_amenity', 'sn_amenity', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'sn_register_meta_boxes' );

/**
 * Shared nonce field.
 */
function sn_nonce_field() {
	wp_nonce_field( 'sn_save_meta', 'sn_meta_nonce' );
}

/**
 * Render a text/number input row.
 *
 * @param string $name  Meta key without prefix.
 * @param string $label Label.
 * @param mixed  $value Value.
 * @param string $type  Input type.
 * @param string $hint  Hint.
 */
function sn_field( $name, $label, $value, $type = 'text', $hint = '' ) {
	printf(
		'<p class="sn-field"><label for="sn-%1$s">%2$s</label><input type="%3$s" id="sn-%1$s" name="sn_meta[%1$s]" value="%4$s" class="widefat"%5$s>%6$s</p>',
		esc_attr( $name ),
		esc_html( $label ),
		esc_attr( $type ),
		esc_attr( $value ),
		'number' === $type ? ' step="1" min="0"' : '',
		$hint ? '<span class="sn-field__hint">' . esc_html( $hint ) . '</span>' : ''
	);
}

/**
 * Render a select row.
 *
 * @param string $name    Meta key.
 * @param string $label   Label.
 * @param mixed  $value   Value.
 * @param array  $options Options.
 */
function sn_field_select( $name, $label, $value, $options ) {
	printf( '<p class="sn-field"><label for="sn-%s">%s</label><select id="sn-%s" name="sn_meta[%s]" class="widefat">', esc_attr( $name ), esc_html( $label ), esc_attr( $name ), esc_attr( $name ) );
	foreach ( $options as $key => $text ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( (string) $value, (string) $key, false ), esc_html( $text ) );
	}
	echo '</select></p>';
}

/**
 * Render a textarea row.
 *
 * @param string $name  Meta key.
 * @param string $label Label.
 * @param string $value Value.
 * @param string $hint  Hint.
 * @param int    $rows  Rows.
 */
function sn_field_textarea( $name, $label, $value, $hint = '', $rows = 4 ) {
	printf(
		'<p class="sn-field"><label for="sn-%1$s">%2$s</label><textarea id="sn-%1$s" name="sn_meta[%1$s]" rows="%3$d" class="widefat">%4$s</textarea>%5$s</p>',
		esc_attr( $name ),
		esc_html( $label ),
		(int) $rows,
		esc_textarea( $value ),
		$hint ? '<span class="sn-field__hint">' . esc_html( $hint ) . '</span>' : ''
	);
}

/**
 * Render a checkbox row.
 *
 * @param string $name  Meta key.
 * @param string $label Label.
 * @param bool   $value Value.
 */
function sn_field_checkbox( $name, $label, $value ) {
	printf(
		'<p class="sn-field sn-field--check"><label><input type="checkbox" name="sn_meta[%1$s]" value="1"%2$s> %3$s</label></p>',
		esc_attr( $name ),
		checked( (bool) $value, true, false ),
		esc_html( $label )
	);
}

/**
 * Trainer details box.
 *
 * @param WP_Post $post Post.
 */
function sn_metabox_trainer( $post ) {
	sn_nonce_field();
	echo '<div class="sn-grid-2">';
	sn_field( 'role', 'Ünvan', sn_get_meta( $post->ID, 'role', '' ), 'text', 'Örn. Baş Antrenör' );
	sn_field( 'experience', 'Deneyim', sn_get_meta( $post->ID, 'experience', '' ), 'text', 'Örn. 12 yıl' );
	sn_field( 'email', 'E-posta', sn_get_meta( $post->ID, 'email', '' ), 'text' );
	sn_field( 'phone', 'Telefon', sn_get_meta( $post->ID, 'phone', '' ), 'text' );
	sn_field( 'expertise', 'Uzmanlık Alanları', sn_get_meta( $post->ID, 'expertise', '' ), 'text', 'Virgülle ayırın: Kuvvet, Kondisyon, Rehabilitasyon' );
	sn_field( 'quote', 'Kısa Söz', sn_get_meta( $post->ID, 'quote', '' ), 'text' );
	echo '</div>';

	$programs = sn_post_options( 'sn_program' );
	$current  = (array) sn_get_meta( $post->ID, 'programs', array() );
	echo '<p class="sn-field"><label>Sorumlu Olduğu Programlar</label><span class="sn-checks">';
	if ( $programs ) {
		foreach ( $programs as $id => $title ) {
			printf(
				'<label><input type="checkbox" name="sn_meta[programs][]" value="%d"%s> %s</label>',
				(int) $id,
				in_array( (int) $id, array_map( 'intval', $current ), true ) ? ' checked' : '',
				esc_html( $title )
			);
		}
	} else {
		echo '<em>Henüz program eklenmedi.</em>';
	}
	echo '</span></p>';

	echo '<h3>Sertifikalar</h3>';
	echo '<div class="sn-repeater" data-repeater="certificates">';
	$certs = sn_trainer_certificates( $post->ID );
	if ( $certs ) {
		foreach ( $certs as $cert ) {
			sn_cert_row( $cert );
		}
	}
	echo '</div>';
	echo '<template data-template="certificates">';
	sn_cert_row( array( 'name' => '', 'year' => '', 'file' => '' ) );
	echo '</template>';
	echo '<p><button type="button" class="button sn-repeat-add" data-target="certificates">+ Sertifika Ekle</button></p>';
}

/**
 * One certificate repeater row.
 *
 * @param array $cert Certificate data.
 */
function sn_cert_row( $cert ) {
	$name = isset( $cert['name'] ) ? $cert['name'] : '';
	$year = isset( $cert['year'] ) ? $cert['year'] : '';
	$file = isset( $cert['file'] ) ? $cert['file'] : '';
	?>
	<div class="sn-repeater__row">
		<input type="text" name="sn_cert[name][]" value="<?php echo esc_attr( $name ); ?>" placeholder="Sertifika adı" class="widefat">
		<input type="text" name="sn_cert[year][]" value="<?php echo esc_attr( $year ); ?>" placeholder="Yıl" class="small-text">
		<input type="url" name="sn_cert[file][]" value="<?php echo esc_attr( $file ); ?>" placeholder="Belge bağlantısı (isteğe bağlı)" class="widefat">
		<button type="button" class="button sn-repeat-remove" aria-label="Satırı kaldır">×</button>
	</div>
	<?php
}

/**
 * Availability box.
 *
 * @param WP_Post $post Post.
 */
function sn_metabox_availability( $post ) {
	$rows = sn_trainer_availability( $post->ID );
	echo '<p class="description">Eğitmenin randevu alabileceği gün ve saatleri tanımlayın. Randevular bu aralıklardan üretilir.</p>';
	echo '<div class="sn-repeater sn-repeater--availability" data-repeater="availability">';
	if ( $rows ) {
		foreach ( $rows as $row ) {
			sn_availability_row( $row );
		}
	} else {
		sn_availability_row( array( 'day_of_week' => 1, 'start_time' => '09:00:00', 'end_time' => '18:00:00' ) );
	}
	echo '</div>';
	echo '<template data-template="availability">';
	sn_availability_row( array( 'day_of_week' => 1, 'start_time' => '09:00:00', 'end_time' => '18:00:00' ) );
	echo '</template>';
	echo '<p><button type="button" class="button sn-repeat-add" data-target="availability">+ Saat Aralığı Ekle</button></p>';
}

/**
 * One availability row.
 *
 * @param array $row Row data.
 */
function sn_availability_row( $row ) {
	$day   = isset( $row['day_of_week'] ) ? (int) $row['day_of_week'] : 1;
	$start = isset( $row['start_time'] ) ? substr( $row['start_time'], 0, 5 ) : '09:00';
	$end   = isset( $row['end_time'] ) ? substr( $row['end_time'], 0, 5 ) : '18:00';
	?>
	<div class="sn-repeater__row sn-repeater__row--availability">
		<select name="sn_avail[day_of_week][]" class="widefat">
			<?php for ( $i = 0; $i < 7; $i++ ) : ?>
				<option value="<?php echo (int) $i; ?>"<?php selected( $day, $i ); ?>><?php echo esc_html( sn_day_name( $i ) ); ?></option>
			<?php endfor; ?>
		</select>
		<input type="time" name="sn_avail[start_time][]" value="<?php echo esc_attr( $start ); ?>">
		<span>–</span>
		<input type="time" name="sn_avail[end_time][]" value="<?php echo esc_attr( $end ); ?>">
		<button type="button" class="button sn-repeat-remove" aria-label="Satırı kaldır">×</button>
	</div>
	<?php
}

/**
 * Program box.
 *
 * @param WP_Post $post Post.
 */
function sn_metabox_program( $post ) {
	sn_nonce_field();
	echo '<div class="sn-grid-2">';
	sn_field_select( 'type', 'Tür', sn_get_meta( $post->ID, 'type', 'individual' ), array( 'individual' => 'Bireysel', 'group' => 'Grup' ) );
	sn_field_select( 'level', 'Seviye', sn_get_meta( $post->ID, 'level', 'all' ), array( 'all' => 'Tüm Seviyeler', 'beginner' => 'Başlangıç', 'intermediate' => 'Orta', 'advanced' => 'İleri' ) );
	sn_field( 'duration', 'Süre', sn_get_meta( $post->ID, 'duration', '50 dk' ) );
	sn_field( 'capacity', 'Kontenjan', sn_get_meta( $post->ID, 'capacity', 8 ), 'number', 'Grup programları için kişi sayısı' );
	sn_field( 'price', 'Seans Ücreti (₺)', sn_get_meta( $post->ID, 'price', 0 ), 'number' );
	sn_field( 'days', 'Günler', sn_get_meta( $post->ID, 'days', '' ), 'text', 'Örn. Pazartesi, Çarşamba, Cuma' );
	echo '</div>';
	sn_field_textarea( 'includes', 'Program İçeriği', sn_get_meta( $post->ID, 'includes', '' ), 'Her satıra bir madde yazın.', 5 );
}

/**
 * Package box.
 *
 * @param WP_Post $post Post.
 */
function sn_metabox_package( $post ) {
	sn_nonce_field();
	echo '<div class="sn-grid-2">';
	sn_field_select( 'program_id', 'Bağlı Program', sn_get_meta( $post->ID, 'program_id', 0 ), array( 0 => '— Seçilmedi —' ) + sn_post_options( 'sn_program' ) );
	sn_field( 'sessions', 'Seans Sayısı', sn_get_meta( $post->ID, 'sessions', 8 ), 'number' );
	sn_field( 'price', 'Paket Ücreti (₺)', sn_get_meta( $post->ID, 'price', 0 ), 'number' );
	sn_field( 'validity_days', 'Geçerlilik (gün)', sn_get_meta( $post->ID, 'validity_days', 60 ), 'number' );
	echo '</div>';
	sn_field_checkbox( 'featured', 'Öne çıkan paket', sn_is_featured( $post->ID ) );
	sn_field_textarea( 'perks', 'Paket Avantajları', sn_get_meta( $post->ID, 'perks', '' ), 'Her satıra bir avantaj yazın.', 5 );
}

/**
 * Hall box.
 *
 * @param WP_Post $post Post.
 */
function sn_metabox_hall( $post ) {
	sn_nonce_field();
	echo '<div class="sn-grid-2">';
	sn_field( 'sport', 'Spor Dalı', sn_get_meta( $post->ID, 'sport', '' ), 'text', 'Örn. Basketbol' );
	sn_field( 'court_no', 'Kort / Salon No', sn_get_meta( $post->ID, 'court_no', '' ) );
	sn_field( 'capacity', 'Kapasite', sn_get_meta( $post->ID, 'capacity', 0 ), 'number' );
	sn_field( 'hourly_price', 'Saatlik Ücret (₺)', sn_get_meta( $post->ID, 'hourly_price', 0 ), 'number' );
	sn_field( 'size', 'Ölçü', sn_get_meta( $post->ID, 'size', '' ), 'text', 'Örn. 28 × 15 m' );
	echo '</div>';
	sn_field_checkbox( 'referee', 'Hakem hizmeti sunuluyor', sn_get_meta( $post->ID, 'referee', 1 ) );
	sn_field_textarea( 'features', 'Salon Özellikleri', sn_get_meta( $post->ID, 'features', '' ), 'Her satıra bir özellik yazın.', 5 );

	echo '<h3>Galeri</h3>';
	$ids = sn_gallery_ids( $post->ID );
	echo '<div class="sn-gallery" data-gallery>';
	echo '<div class="sn-gallery__list">';
	foreach ( $ids as $id ) {
		$thumb = wp_get_attachment_image( $id, 'thumbnail' );
		printf( '<span class="sn-gallery__item" data-id="%d">%s<button type="button" class="sn-gallery__remove" aria-label="Görseli kaldır">×</button></span>', (int) $id, $thumb ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	echo '</div>';
	echo '<input type="hidden" name="sn_meta[gallery]" value="' . esc_attr( implode( ',', $ids ) ) . '" data-gallery-input>';
	echo '<p><button type="button" class="button sn-gallery-add">+ Galeriye Görsel Ekle</button></p>';
	echo '</div>';
}

/**
 * Equipment box.
 *
 * @param WP_Post $post Post.
 */
function sn_metabox_equipment( $post ) {
	sn_nonce_field();
	echo '<div class="sn-grid-2">';
	sn_field_select( 'model', '3D Model', sn_get_meta( $post->ID, 'model', 'dumbbell' ), sn_equipment_models() );
	sn_field( 'brand', 'Marka', sn_get_meta( $post->ID, 'brand', '' ) );
	echo '</div>';
	sn_field( 'specs', 'Teknik Özellikler', sn_get_meta( $post->ID, 'specs', '' ), 'text', 'Örn. 1–50 kg krom kaplı set' );
}

/**
 * Amenity box.
 *
 * @param WP_Post $post Post.
 */
function sn_metabox_amenity( $post ) {
	sn_nonce_field();
	$icons = array(
		'shield'        => 'Güvenlik',
		'heart'         => 'Sağlık',
		'user'          => 'Soyunma Odası',
		'users'         => 'Sosyal Alan',
		'clock'         => '7/24 Açık',
		'ticket'        => 'Üyelik',
		'accessibility' => 'Erişilebilirlik',
		'star'          => 'Özel Hizmet',
		'spark'         => 'Enerji',
		'hall'          => 'Tesis',
		'program'       => 'Ders',
		'package'       => 'Kiralama',
		'document'      => 'Belge',
		'lock'          => 'Kilitli Dolap',
		'whatsapp'      => 'İletişim',
	);
	sn_field_select( 'icon', 'Simge', sn_get_meta( $post->ID, 'icon', 'star' ), $icons );
	sn_field( 'short', 'Kısa Açıklama', sn_get_meta( $post->ID, 'short', '' ), 'text', 'Kart üzerinde görünen tek satır' );
}

/**
 * Save all meta.
 *
 * @param int $post_id Post ID.
 */
function sn_save_meta( $post_id ) {
	if ( ! isset( $_POST['sn_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sn_meta_nonce'] ) ), 'sn_save_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$post_type = get_post_type( $post_id );
	$allowed   = array(
		'sn_trainer'   => array( 'role', 'experience', 'email', 'phone', 'expertise', 'quote', 'programs', 'gallery' ),
		'sn_program'   => array( 'type', 'level', 'duration', 'capacity', 'price', 'days', 'includes' ),
		'sn_package'   => array( 'program_id', 'sessions', 'price', 'validity_days', 'featured', 'perks' ),
		'sn_hall'      => array( 'sport', 'court_no', 'capacity', 'hourly_price', 'size', 'referee', 'features', 'gallery' ),
		'sn_equipment' => array( 'model', 'brand', 'specs' ),
		'sn_amenity'   => array( 'icon', 'short' ),
	);
	if ( ! isset( $allowed[ $post_type ] ) ) {
		return;
	}

	$data = isset( $_POST['sn_meta'] ) ? wp_unslash( $_POST['sn_meta'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	foreach ( $allowed[ $post_type ] as $key ) {
		$value = isset( $data[ $key ] ) ? $data[ $key ] : '';
		if ( in_array( $key, array( 'programs' ), true ) ) {
			$value = array_map( 'absint', (array) $value );
		} elseif ( 'gallery' === $key ) {
			$value = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
		} elseif ( in_array( $key, array( 'capacity', 'price', 'sessions', 'validity_days', 'program_id', 'hourly_price' ), true ) ) {
			$value = (float) $value;
		} elseif ( in_array( $key, array( 'featured', 'referee' ), true ) ) {
			$value = $value ? 1 : 0;
		} else {
			$value = sanitize_textarea_field( (string) $value );
		}
		sn_update_meta( $post_id, $key, $value );
	}

	if ( 'sn_trainer' === $post_type ) {
		$rows = array();
		if ( isset( $_POST['sn_avail'] ) ) {
			$avail = wp_unslash( $_POST['sn_avail'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$days  = isset( $avail['day_of_week'] ) ? (array) $avail['day_of_week'] : array();
			$starts = isset( $avail['start_time'] ) ? (array) $avail['start_time'] : array();
			$ends   = isset( $avail['end_time'] ) ? (array) $avail['end_time'] : array();
			foreach ( $days as $i => $day ) {
				$rows[] = array(
					'day_of_week' => absint( $day ),
					'start_time'  => sanitize_text_field( isset( $starts[ $i ] ) ? $starts[ $i ] : '' ),
					'end_time'    => sanitize_text_field( isset( $ends[ $i ] ) ? $ends[ $i ] : '' ),
				);
			}
		}
		sn_save_availability( $post_id, $rows );

		$certs = array();
		if ( isset( $_POST['sn_cert'] ) ) {
			$cert  = wp_unslash( $_POST['sn_cert'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$names = isset( $cert['name'] ) ? (array) $cert['name'] : array();
			$years = isset( $cert['year'] ) ? (array) $cert['year'] : array();
			$files = isset( $cert['file'] ) ? (array) $cert['file'] : array();
			foreach ( $names as $i => $name ) {
				$name = sanitize_text_field( $name );
				if ( ! $name ) {
					continue;
				}
				$certs[] = array(
					'name' => $name,
					'year' => sanitize_text_field( isset( $years[ $i ] ) ? $years[ $i ] : '' ),
					'file' => esc_url_raw( isset( $files[ $i ] ) ? $files[ $i ] : '' ),
				);
			}
		}
		sn_update_meta( $post_id, 'certificates', $certs );
	}
}
add_action( 'save_post', 'sn_save_meta' );
