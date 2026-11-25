<?php
/**
 * Reusable card markup used by shortcodes and theme templates.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Media block for a card.
 *
 * @param int    $post_id Post ID.
 * @param string $icon    Placeholder icon.
 * @param string $size    Image size.
 * @param string $alt     Alt text.
 * @return string
 */
function sn_card_media( $post_id, $icon = 'dumbbell', $size = 'sn-card', $alt = '' ) {
	$url = get_the_post_thumbnail_url( $post_id, $size );
	$alt = $alt ? $alt : get_the_title( $post_id );
	$out = '<span class="sn-card__media">';
	if ( $url ) {
		$out .= sprintf( '<img src="%s" alt="%s" loading="lazy" decoding="async">', esc_url( $url ), esc_attr( $alt ) );
	} else {
		$out .= '<span class="sn-card__placeholder" aria-hidden="true">' . sn_icon( $icon, 48 ) . '</span>';
	}
	$out .= '</span>';
	return $out;
}

/**
 * Program card.
 *
 * @param WP_Post $post Program.
 * @return string
 */
function sn_card_program( $post ) {
	$id       = $post->ID;
	$price    = sn_get_meta( $id, 'price', 0 );
	$type     = sn_get_meta( $id, 'type', 'individual' );
	$duration = sn_get_meta( $id, 'duration', '' );
	$level    = sn_get_meta( $id, 'level', 'all' );
	$levels   = array( 'all' => 'Tüm seviyeler', 'beginner' => 'Başlangıç', 'intermediate' => 'Orta', 'advanced' => 'İleri' );

	ob_start();
	?>
	<article class="sn-card sn-card--program">
		<a class="sn-card__link" href="<?php echo esc_url( get_permalink( $id ) ); ?>">
			<?php echo sn_card_media( $id, 'program' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="sn-card__body">
				<span class="sn-card__tags">
					<span class="sn-tag sn-tag--accent"><?php echo esc_html( 'group' === $type ? 'Grup' : 'Bireysel' ); ?></span>
					<?php if ( $duration ) : ?>
						<span class="sn-tag"><?php echo esc_html( $duration ); ?></span>
					<?php endif; ?>
				</span>
				<span class="sn-card__title"><?php echo esc_html( get_the_title( $id ) ); ?></span>
				<span class="sn-card__text"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : $post->post_content ), 18, '…' ) ); ?></span>
				<span class="sn-card__foot">
					<span class="sn-card__meta"><?php echo esc_html( isset( $levels[ $level ] ) ? $levels[ $level ] : $levels['all'] ); ?></span>
					<span class="sn-card__price"><?php echo esc_html( sn_format_price( $price ) ); ?><small>/ seans</small></span>
				</span>
			</span>
		</a>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Trainer card.
 *
 * @param WP_Post $post Trainer.
 * @return string
 */
function sn_card_trainer( $post ) {
	$id        = $post->ID;
	$role      = sn_get_meta( $id, 'role', 'Antrenör' );
	$expertise = sn_trainer_expertise( $id );

	ob_start();
	?>
	<article class="sn-card sn-card--trainer">
		<a class="sn-card__link" href="<?php echo esc_url( get_permalink( $id ) ); ?>">
			<?php echo sn_card_media( $id, 'trainer', 'sn-portrait' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="sn-card__body">
				<span class="sn-card__kicker"><?php echo esc_html( $role ); ?></span>
				<span class="sn-card__title"><?php echo esc_html( get_the_title( $id ) ); ?></span>
				<?php if ( $expertise ) : ?>
					<span class="sn-card__tags">
						<?php foreach ( array_slice( $expertise, 0, 3 ) as $item ) : ?>
							<span class="sn-tag"><?php echo esc_html( $item ); ?></span>
						<?php endforeach; ?>
					</span>
				<?php endif; ?>
				<span class="sn-card__arrow" aria-hidden="true"><?php echo sn_icon( 'arrow', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			</span>
		</a>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Package card.
 *
 * @param WP_Post $post Package.
 * @return string
 */
function sn_card_package( $post ) {
	$id       = $post->ID;
	$featured = sn_is_featured( $id );
	$price    = (float) sn_get_meta( $id, 'price', 0 );
	$sessions = sn_package_sessions( $id );
	$days     = sn_package_validity( $id );
	$perks    = array_filter( array_map( 'trim', explode( "\n", (string) sn_get_meta( $id, 'perks', '' ) ) ) );
	$program  = sn_package_program( $id );

	ob_start();
	?>
	<article class="sn-price-card<?php echo $featured ? ' sn-price-card--featured' : ''; ?>">
		<?php if ( $featured ) : ?>
			<span class="sn-price-card__flag">En çok tercih edilen</span>
		<?php endif; ?>
		<header class="sn-price-card__head">
			<h3 class="sn-price-card__title"><?php echo esc_html( get_the_title( $id ) ); ?></h3>
			<?php if ( $program ) : ?>
				<p class="sn-price-card__sub"><?php echo esc_html( get_the_title( $program ) ); ?></p>
			<?php endif; ?>
			<p class="sn-price-card__price"><?php echo esc_html( sn_format_price( $price ) ); ?></p>
			<p class="sn-price-card__meta"><?php echo (int) $sessions; ?> seans · <?php echo (int) $days; ?> gün geçerli</p>
		</header>
		<?php if ( $perks ) : ?>
			<ul class="sn-price-card__list">
				<?php foreach ( $perks as $perk ) : ?>
					<li><?php echo sn_icon( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $perk ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<footer class="sn-price-card__foot">
			<?php if ( is_user_logged_in() ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="sn_enroll">
					<input type="hidden" name="package_id" value="<?php echo (int) $id; ?>">
					<?php wp_nonce_field( 'sn_enroll', 'sn_enroll_nonce' ); ?>
					<button class="sn-btn <?php echo $featured ? 'sn-btn--primary' : 'sn-btn--ghost'; ?> sn-btn--block" type="submit">Üyeliği Başlat</button>
				</form>
			<?php else : ?>
				<a class="sn-btn <?php echo $featured ? 'sn-btn--primary' : 'sn-btn--ghost'; ?> sn-btn--block" href="<?php echo esc_url( add_query_arg( 'redirect_to', urlencode( add_query_arg( 'package', $id, sn_page_url( 'uyelik' ) ) ), sn_page_url( 'giris' ) ) ); ?>">Bu paketle başla</a>
			<?php endif; ?>
			<p class="sn-price-card__note">Ödeme tesiste yapılır.</p>
		</footer>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Hall card.
 *
 * @param WP_Post $post Hall.
 * @return string
 */
function sn_card_hall( $post ) {
	$id       = $post->ID;
	$sport    = sn_get_meta( $id, 'sport', 'Çok amaçlı' );
	$capacity = (int) sn_get_meta( $id, 'capacity', 0 );
	$price    = sn_get_meta( $id, 'hourly_price', 0 );
	$referee  = sn_get_meta( $id, 'referee', 1 );

	ob_start();
	?>
	<article class="sn-card sn-card--hall">
		<a class="sn-card__link" href="<?php echo esc_url( get_permalink( $id ) ); ?>">
			<?php echo sn_card_media( $id, 'hall' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="sn-card__body">
				<span class="sn-card__tags">
					<span class="sn-tag sn-tag--accent"><?php echo esc_html( $sport ); ?></span>
					<?php if ( $referee ) : ?>
						<span class="sn-tag">Hakemli</span>
					<?php endif; ?>
				</span>
				<span class="sn-card__title"><?php echo esc_html( get_the_title( $id ) ); ?></span>
				<span class="sn-card__foot">
					<span class="sn-card__meta"><?php echo $capacity ? esc_html( $capacity . ' kişi' ) : 'Esnek kapasite'; ?></span>
					<span class="sn-card__price"><?php echo esc_html( sn_format_price( $price ) ); ?><small>/ saat</small></span>
				</span>
			</span>
		</a>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Amenity card.
 *
 * @param WP_Post $post Amenity.
 * @return string
 */
function sn_card_amenity( $post ) {
	$icon  = sn_get_meta( $post->ID, 'icon', 'star' );
	$short = sn_get_meta( $post->ID, 'short', '' );
	ob_start();
	?>
	<article class="sn-amenity">
		<span class="sn-amenity__icon"><?php echo sn_icon( $icon, 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<div>
			<h3 class="sn-amenity__title"><?php echo esc_html( get_the_title( $post ) ); ?></h3>
			<p class="sn-amenity__text"><?php echo esc_html( $short ? $short : wp_trim_words( wp_strip_all_tags( $post->post_content ), 16, '…' ) ); ?></p>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Equipment card.
 *
 * @param WP_Post $post Equipment.
 * @return string
 */
function sn_card_equipment( $post ) {
	$model = sn_get_meta( $post->ID, 'model', 'dumbbell' );
	$specs = sn_get_meta( $post->ID, 'specs', '' );
	ob_start();
	?>
	<article class="sn-equip-card">
		<span class="sn-equip-card__icon"><?php echo sn_icon( $model, 34 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		<h3 class="sn-equip-card__title"><?php echo esc_html( get_the_title( $post ) ); ?></h3>
		<p class="sn-equip-card__text"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $post->post_content ), 16, '…' ) ); ?></p>
		<?php if ( $specs ) : ?>
			<p class="sn-equip-card__specs"><?php echo esc_html( $specs ); ?></p>
		<?php endif; ?>
	</article>
	<?php
	return ob_get_clean();
}
