<?php
/**
 * Interactive facility Epic: an Anatomy cutaway wired to real hall availability.
 *
 * @package SporNationCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build the data the panel needs for every hall.
 *
 * @return array
 */
function sn_facility_halls() {
	$posts = get_posts(
		array(
			'post_type'      => 'sn_hall',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		)
	);

	$halls = array();
	foreach ( $posts as $post ) {
		$halls[ $post->post_name ] = array(
			'id'       => $post->ID,
			'name'     => $post->post_title,
			'sport'    => (string) sn_get_meta( $post->ID, 'sport' ),
			'court'    => (string) sn_get_meta( $post->ID, 'court_no' ),
			'capacity' => (string) sn_get_meta( $post->ID, 'capacity' ),
			'size'     => (string) sn_get_meta( $post->ID, 'size' ),
			'price'    => (string) sn_get_meta( $post->ID, 'hourly_price' ),
			'referee'  => '1' === (string) sn_get_meta( $post->ID, 'referee' ),
			'url'      => add_query_arg( 'hall', $post->ID, sn_page_url( 'salon-rezervasyon' ) ),
		);
	}
	return $halls;
}

/**
 * The site's amenity records, used to label the upper floors of the 3D model.
 *
 * @return array
 */
function sn_facility_amenities() {
	$posts = get_posts(
		array(
			'post_type'      => 'sn_amenity',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		)
	);

	$amenities = array();
	foreach ( $posts as $post ) {
		$short = (string) sn_get_meta( $post->ID, 'short' );
		$amenities[ $post->post_name ] = array(
			'name' => $post->post_title,
			'short' => $short !== '' ? $short : wp_strip_all_tags( $post->post_excerpt ),
			'content' => wp_strip_all_tags( $post->post_content ),
		);
	}
	return $amenities;
}

/**
 * Render the interactive facility figure.
 *
 * @return string
 */
function sn_facility_epic_shortcode() {
	$halls = sn_facility_halls();
	if ( ! $halls ) {
		return '';
	}
	$first_key = array_key_first( $halls );
	$first     = $halls[ $first_key ];

	wp_enqueue_script( 'sn-three', get_template_directory_uri() . '/assets/js/three.min.js', array(), '128', true );
	wp_enqueue_script(
		'sn-equipment-materials',
		get_template_directory_uri() . '/assets/js/equipment-materials.js',
		array( 'sn-three' ),
		SN_CORE_VERSION,
		true
	);
	wp_enqueue_script(
		'sn-facility-3d',
		get_template_directory_uri() . '/assets/js/facility-3d.js',
		array( 'sn-three', 'sn-equipment-materials' ),
		SN_CORE_VERSION,
		true
	);
	wp_enqueue_script(
		'sn-facility',
		SN_CORE_URL . 'assets/js/facility.js',
		array( 'sn-booking' ),
		SN_CORE_VERSION,
		true
	);
	wp_localize_script(
		'sn-three',
		'SN_FACILITY',
		array(
			'halls'     => $halls,
			'amenities' => sn_facility_amenities(),
			'nonce'     => wp_create_nonce( 'sn_booking' ),
			'i18n'  => array(
				'loading'  => 'Uygun saatler yükleniyor…',
				'free'     => 'uygun saat',
				'none'     => 'Bu tarihte uygun saat yok.',
				'error'    => 'Müsaitlik yüklenemedi.',
				'select'   => 'Bir salon seçin',
				'book'     => 'Rezervasyon yap',
				'referee'  => 'Hakem hizmeti mevcut',
			),
		)
	);

	$meta = esc_html( $first['sport'] . ' · ' . $first['court'] . ' · ' . $first['capacity'] . ' kişi · ' . $first['size'] . ' · ' . $first['price'] . ' ₺/saat' );

	ob_start();
	?>
	<div class="sn-facility" data-sn-facility>
		<div class="sn-facility__figure">
			<div class="sn-facility-3d">
				<canvas data-facility-canvas aria-hidden="true"></canvas>
				<p class="sn-facility-3d__loading"><?php echo esc_html__( '3B tesis yükleniyor…', 'spor-nation' ); ?></p>
				<noscript><p class="sn-facility-3d__fallback"><?php echo esc_html__( 'Etkileşimli 3B görünüm için JavaScript gerekir. Salon listesini ve müsaitlik bilgilerini aşağıda bulabilirsiniz.', 'spor-nation' ); ?></p></noscript>
			</div>
		</div>
		<aside class="sn-facility__panel" aria-label="<?php echo esc_attr__( 'Salon müsaitliği', 'spor-nation' ); ?>">
			<p class="sn-eyebrow">SALONLAR</p>
			<h3 data-sn-facility-name><?php echo esc_html( $first['name'] ); ?></h3>
			<p class="sn-facility__meta" data-sn-facility-meta><?php echo $meta; ?></p>
			<p class="sn-facility__date">
				<label for="sn-facility-date"><?php echo esc_html__( 'Tarih', 'spor-nation' ); ?></label>
				<input type="date" id="sn-facility-date" data-sn-facility-date value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( sn_booking_date_range()['max'] ); ?>">
			</p>
			<div class="sn-facility__slots" data-sn-facility-slots aria-live="polite">
				<p class="sn-facility__hint"><?php echo esc_html__( 'Uygun saatler yükleniyor…', 'spor-nation' ); ?></p>
			</div>
			<a class="sn-btn sn-btn--primary sn-facility__book" data-sn-facility-book href="<?php echo esc_url( $first['url'] ); ?>"><?php echo esc_html__( 'Rezervasyon yap', 'spor-nation' ); ?></a>
			<p class="sn-facility__hint sn-facility__hint--amenity" data-sn-facility-amenity-text hidden></p>
			<button type="button" class="sn-a11y-reset" data-sn-facility-back hidden><?php echo esc_html__( 'Salonlara dön', 'spor-nation' ); ?></button>

			<h4 class="sn-facility__subtitle"><?php echo esc_html__( 'Salonlar', 'spor-nation' ); ?></h4>
			<ul class="sn-facility__list">
				<?php foreach ( $halls as $key => $hall ) : ?>
					<li><button type="button" data-sn-facility-pick="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo $key === $first_key ? 'true' : 'false'; ?>"><?php echo esc_html( $hall['name'] ); ?></button></li>
				<?php endforeach; ?>
			</ul>

			<h4 class="sn-facility__subtitle"><?php echo esc_html__( 'Olanaklar', 'spor-nation' ); ?></h4>
			<ul class="sn-facility__list sn-facility__list--amenities">
				<?php foreach ( sn_facility_amenities() as $key => $amenity ) : ?>
					<li><button type="button" data-sn-facility-amenity="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $amenity['name'] ); ?></button></li>
				<?php endforeach; ?>
			</ul>
		</aside>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_facility_epic', 'sn_facility_epic_shortcode' );

/**
 * Put the interactive cutaway at the top of the Tesis page without needing a
 * database migration for sites that already have the seeded content.
 *
 * @param string $content Page content.
 * @return string
 */
function sn_facility_tesis_content( $content ) {
	if ( ! is_page( 'tesis' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( false !== strpos( $content, 'sn_facility_epic' ) ) {
		return $content;
	}
	return do_shortcode( '[sn_facility_epic]' ) . "\n\n" . $content;
}
add_filter( 'the_content', 'sn_facility_tesis_content', 5 );

