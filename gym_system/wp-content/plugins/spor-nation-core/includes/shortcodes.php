<?php
/**
 * Shortcodes used by editable page content.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Grid of trainers.
 *
 * @param array $atts Attributes.
 * @return string
 */
function sn_shortcode_trainers( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => -1 ), $atts, 'sn_trainers' );
	$posts = sn_query( 'sn_trainer', (int) $atts['limit'] );
	if ( ! $posts ) {
		return '<p class="sn-muted">Henüz eğitmen eklenmedi.</p>';
	}
	$out = '<div class="sn-grid sn-grid--trainers">';
	foreach ( $posts as $post ) {
		$out .= sn_card_trainer( $post );
	}
	$out .= '</div>';
	return $out;
}
add_shortcode( 'sn_trainers', 'sn_shortcode_trainers' );

/**
 * Grid of programs.
 *
 * @param array $atts Attributes.
 * @return string
 */
function sn_shortcode_programs( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => -1, 'type' => '' ), $atts, 'sn_programs' );
	$args  = array();
	if ( $atts['type'] ) {
		$args['meta_query'] = array(
			array(
				'key'   => '_sn_type',
				'value' => sanitize_key( $atts['type'] ),
			),
		);
	}
	$posts = sn_query( 'sn_program', (int) $atts['limit'], $args );
	if ( ! $posts ) {
		return '<p class="sn-muted">Henüz program eklenmedi.</p>';
	}
	$out = '<div class="sn-grid sn-grid--programs">';
	foreach ( $posts as $post ) {
		$out .= sn_card_program( $post );
	}
	$out .= '</div>';
	return $out;
}
add_shortcode( 'sn_programs', 'sn_shortcode_programs' );

/**
 * Package cards.
 *
 * @param array $atts Attributes.
 * @return string
 */
function sn_shortcode_packages( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => -1 ), $atts, 'sn_packages' );
	$posts = sn_query( 'sn_package', (int) $atts['limit'] );
	ob_start();
	if ( isset( $_GET['sn_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		sn_show_message();
	}
	$notice = ob_get_clean();
	if ( ! $posts ) {
		return $notice . '<p class="sn-muted">Henüz paket eklenmedi.</p>';
	}
	$out = $notice . '<div class="sn-grid sn-grid--packages">';
	foreach ( $posts as $post ) {
		$out .= sn_card_package( $post );
	}
	$out .= '</div>';
	return $out;
}
add_shortcode( 'sn_packages', 'sn_shortcode_packages' );

/**
 * Hall cards.
 *
 * @param array $atts Attributes.
 * @return string
 */
function sn_shortcode_halls( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => -1 ), $atts, 'sn_halls' );
	$posts = sn_query( 'sn_hall', (int) $atts['limit'] );
	if ( ! $posts ) {
		return '<p class="sn-muted">Henüz salon eklenmedi.</p>';
	}
	$out = '<div class="sn-grid sn-grid--halls">';
	foreach ( $posts as $post ) {
		$out .= sn_card_hall( $post );
	}
	$out .= '</div>';
	return $out;
}
add_shortcode( 'sn_halls', 'sn_shortcode_halls' );

/**
 * Amenity grid.
 *
 * @param array $atts Attributes.
 * @return string
 */
function sn_shortcode_amenities( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => -1 ), $atts, 'sn_amenities' );
	$posts = sn_query( 'sn_amenity', (int) $atts['limit'] );
	if ( ! $posts ) {
		return '<p class="sn-muted">Henüz olanak eklenmedi.</p>';
	}
	$out = '<div class="sn-grid sn-grid--amenities">';
	foreach ( $posts as $post ) {
		$out .= sn_card_amenity( $post );
	}
	$out .= '</div>';
	return $out;
}
add_shortcode( 'sn_amenities', 'sn_shortcode_amenities' );

/**
 * Equipment card grid.
 *
 * @param array $atts Attributes.
 * @return string
 */
function sn_shortcode_equipment_grid( $atts ) {
	$atts  = shortcode_atts( array( 'limit' => -1 ), $atts, 'sn_equipment_grid' );
	$posts = sn_query( 'sn_equipment', (int) $atts['limit'] );
	if ( ! $posts ) {
		return '<p class="sn-muted">Henüz ekipman eklenmedi.</p>';
	}
	$out = '<div class="sn-grid sn-grid--equipment">';
	foreach ( $posts as $post ) {
		$out .= sn_card_equipment( $post );
	}
	$out .= '</div>';
	return $out;
}
add_shortcode( 'sn_equipment_grid', 'sn_shortcode_equipment_grid' );

/**
 * The signature 3D equipment showcase.
 *
 * @return string
 */
function sn_equipment_showcase_markup() {
	$items = sn_get_equipment_data();
	$first = $items ? $items[0] : null;

	ob_start();
	?>
	<div class="sn-showcase" id="ekipman" data-3d>
		<div class="sn-showcase__stage">
			<canvas data-3d-canvas role="img" aria-label="SPOR NATION ekipmanlarının üç boyutlu sahnesi. Sürükleyerek döndürebilirsiniz."></canvas>
			<noscript><p class="sn-showcase__noscript">3D sahne için JavaScript gerekir. Ekipman listesini yanda bulabilirsiniz.</p></noscript>
			<span class="sn-showcase__badge"><span class="sn-dot"></span> CANLI 3D</span>
			<span class="sn-showcase__hint">Sürükle · Döndür · Yakınlaştır</span>
		</div>
		<div class="sn-showcase__panel">
			<p class="sn-eyebrow">3D EKİPMAN DENEYİMİ</p>
			<h2 class="sn-showcase__title">Her parça performans için.</h2>
			<p class="sn-showcase__lead">Salonumuzdaki ekipmanı keşfet. Bir ekipman seç, sahnede döndür ve detaylarını oku.</p>
			<div class="sn-showcase__list" data-3d-list role="tablist" aria-label="Ekipman seçimi">
				<?php foreach ( $items as $i => $item ) : ?>
					<button
						type="button"
						role="tab"
						class="sn-showcase__tab<?php echo 0 === $i ? ' is-active' : ''; ?>"
						data-3d-item
						data-model="<?php echo esc_attr( $item['model'] ); ?>"
						data-name="<?php echo esc_attr( $item['name'] ); ?>"
						data-desc="<?php echo esc_attr( $item['description'] ? $item['description'] : 'SPOR NATION ekipmanı.' ); ?>"
						data-specs="<?php echo esc_attr( $item['specs'] ); ?>"
						aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>"
					>
						<?php echo sn_icon( $item['model'], 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php echo esc_html( $item['name'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="sn-showcase__info" data-3d-info aria-live="polite">
				<h3 data-3d-name><?php echo esc_html( $first ? $first['name'] : 'SPOR NATION' ); ?></h3>
				<p data-3d-desc><?php echo esc_html( $first ? $first['description'] : 'Ekipmanları keşfet.' ); ?></p>
				<p class="sn-showcase__specs" data-3d-specs><?php echo esc_html( $first ? $first['specs'] : '' ); ?></p>
			</div>
			<p class="sn-showcase__note"><?php echo sn_icon( 'play', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> WebGL desteklenmiyorsa liste görünümü kullanılır.</p>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_equipment_showcase', 'sn_equipment_showcase_markup' );

/**
 * Stats strip.
 *
 * @return string
 */
function sn_shortcode_stats() {
	$trainers = wp_count_posts( 'sn_trainer' )->publish;
	$programs = wp_count_posts( 'sn_program' )->publish;
	$halls    = wp_count_posts( 'sn_hall' )->publish;
	$stats    = array(
		array( '1.200+', 'Aktif üye' ),
		array( (string) $trainers, 'Uzman eğitmen' ),
		array( (string) $programs, 'Antrenman programı' ),
		array( (string) $halls, 'Profesyonel salon' ),
	);
	$out = '<div class="sn-stats">';
	foreach ( $stats as $stat ) {
		$out .= '<div class="sn-stat"><span class="sn-stat__value">' . esc_html( $stat[0] ) . '</span><span class="sn-stat__label">' . esc_html( $stat[1] ) . '</span></div>';
	}
	$out .= '</div>';
	return $out;
}
add_shortcode( 'sn_stats', 'sn_shortcode_stats' );

/**
 * Call to action band.
 *
 * @param array $atts Attributes.
 * @return string
 */
function sn_shortcode_cta( $atts ) {
	$atts = shortcode_atts(
		array(
			'title' => 'İlk adımı bugün at.',
			'text'  => 'Üyelik ve randevu için tek yapman gereken bir hesap oluşturmak. Gerisini birlikte planlıyoruz.',
		),
		$atts,
		'sn_cta'
	);
	ob_start();
	?>
	<div class="sn-cta-band">
		<div class="sn-cta-band__text">
			<p class="sn-eyebrow">SPOR NATION</p>
			<h2 class="sn-cta-band__title"><?php echo esc_html( $atts['title'] ); ?></h2>
			<p class="sn-cta-band__lead"><?php echo esc_html( $atts['text'] ); ?></p>
		</div>
		<div class="sn-cta-band__actions">
			<a class="sn-btn sn-btn--primary sn-btn--lg" href="<?php echo esc_url( sn_page_url( 'kayit' ) ); ?>">Üye Ol</a>
			<a class="sn-btn sn-btn--ghost sn-btn--lg" href="<?php echo esc_url( sn_page_url( 'pt-randevu' ) ); ?>">Randevu Al</a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_cta', 'sn_shortcode_cta' );

/**
 * Contact cards.
 *
 * @return string
 */
function sn_shortcode_contact( $atts ) {
	$atts = shortcode_atts( array( 'show_map' => '1' ), $atts, 'sn_contact' );
	$rows = array(
		array( 'map', 'Adres', sn_setting( 'address' ), '' ),
		array( 'phone', 'Telefon', sn_setting( 'phone' ), 'tel:' . preg_replace( '/\s+/', '', sn_setting( 'phone' ) ) ),
		array( 'mail', 'E-posta', sn_setting( 'email' ), 'mailto:' . sn_setting( 'email' ) ),
		array( 'clock', 'Hafta içi', sn_setting( 'hours_weekday' ), '' ),
		array( 'clock', 'Hafta sonu', sn_setting( 'hours_weekend' ), '' ),
	);
	ob_start();
	?>
	<div class="sn-contact-cards">
		<?php foreach ( $rows as $row ) : ?>
			<div class="sn-contact-card">
				<span class="sn-contact-card__icon"><?php echo sn_icon( $row[0], 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<div>
					<h3><?php echo esc_html( $row[1] ); ?></h3>
					<?php if ( $row[3] ) : ?>
						<p><a href="<?php echo esc_url( $row[3] ); ?>"><?php echo esc_html( $row[2] ); ?></a></p>
					<?php else : ?>
						<p><?php echo esc_html( $row[2] ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_contact', 'sn_shortcode_contact' );

/**
 * Weekly availability table for a trainer.
 *
 * @param array $atts Attributes.
 * @return string
 */
function sn_shortcode_availability( $atts ) {
	$atts = shortcode_atts( array( 'trainer' => 0 ), $atts, 'sn_availability' );
	$id   = (int) $atts['trainer'];
	if ( ! $id ) {
		$id = get_the_ID();
	}
	$week = sn_trainer_week( $id );
	if ( ! $week ) {
		return '<p class="sn-muted">Bu eğitmen için henüz uygunluk tanımlanmadı.</p>';
	}
	$out = '<div class="sn-availability"><table class="sn-table"><caption class="screen-reader-text">Haftalık uygunluk</caption><thead><tr><th scope="col">Gün</th><th scope="col">Saatler</th></tr></thead><tbody>';
	for ( $d = 0; $d <= 6; $d++ ) {
		$out .= '<tr><th scope="row">' . esc_html( sn_day_name( $d ) ) . '</th><td>';
		if ( isset( $week[ $d ] ) ) {
			$parts = array();
			foreach ( $week[ $d ] as $range ) {
				$parts[] = $range['start'] . ' – ' . $range['end'];
			}
			$out .= esc_html( implode( ', ', $parts ) );
		} else {
			$out .= '<span class="sn-muted">Kapalı</span>';
		}
		$out .= '</td></tr>';
	}
	$out .= '</table></div>';
	return $out;
}
add_shortcode( 'sn_availability', 'sn_shortcode_availability' );
