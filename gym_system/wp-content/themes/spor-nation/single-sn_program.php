<?php
/**
 * Single program.
 *
 * @package SPOR_NATION
 */

get_header();

while ( have_posts() ) :
	the_post();

	$sn_id       = get_the_ID();
	$sn_type     = sn_get_meta( $sn_id, 'type', 'individual' );
	$sn_level    = sn_get_meta( $sn_id, 'level', 'all' );
	$sn_duration = sn_get_meta( $sn_id, 'duration', '' );
	$sn_capacity = (int) sn_get_meta( $sn_id, 'capacity', 0 );
	$sn_price    = sn_get_meta( $sn_id, 'price', 0 );
	$sn_days     = sn_get_meta( $sn_id, 'days', '' );
	$sn_includes = array_filter( array_map( 'trim', explode( "\n", (string) sn_get_meta( $sn_id, 'includes', '' ) ) ) );
	$sn_levels   = array(
		'all'          => 'Tüm seviyeler',
		'beginner'     => 'Başlangıç',
		'intermediate' => 'Orta',
		'advanced'     => 'İleri',
	);

	$sn_packages = get_posts(
		array(
			'post_type'      => 'sn_package',
			'posts_per_page' => 3,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'meta_query'     => array(
				array(
					'key'   => '_sn_program_id',
					'value' => $sn_id,
				),
			),
		)
	);
	?>
	<section class="sn-single-hero">
		<div class="sn-container">
			<nav class="sn-breadcrumb" aria-label="Sayfa yolu">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'sn_program' ) ); ?>">Programlar</a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php the_title(); ?></span>
			</nav>

			<div class="sn-single-hero__grid">
				<div>
					<div class="sn-single-hero__tags">
						<span class="sn-tag sn-tag--accent"><?php echo esc_html( 'group' === $sn_type ? 'Grup programı' : 'Bireysel program' ); ?></span>
						<span class="sn-tag"><?php echo esc_html( isset( $sn_levels[ $sn_level ] ) ? $sn_levels[ $sn_level ] : $sn_levels['all'] ); ?></span>
						<?php if ( $sn_duration ) : ?>
							<span class="sn-tag"><?php echo esc_html( $sn_duration ); ?></span>
						<?php endif; ?>
					</div>

					<h1 class="sn-single-hero__title"><?php the_title(); ?></h1>

					<?php if ( has_excerpt() ) : ?>
						<p class="sn-single-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>

					<dl class="sn-single-hero__meta">
						<div>
							<dt>Seans ücreti</dt>
							<dd><?php echo esc_html( sn_format_price( $sn_price ) ); ?></dd>
						</div>
						<?php if ( $sn_capacity && 'group' === $sn_type ) : ?>
							<div>
								<dt>Kontenjan</dt>
								<dd><?php echo esc_html( $sn_capacity . ' kişi' ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( $sn_days ) : ?>
							<div>
								<dt>Günler</dt>
								<dd><?php echo esc_html( $sn_days ); ?></dd>
							</div>
						<?php endif; ?>
						<div>
							<dt>Ödeme</dt>
							<dd>Tesiste</dd>
						</div>
					</dl>

					<div class="sn-single-hero__actions">
						<a class="sn-btn sn-btn--primary sn-btn--lg" href="<?php echo esc_url( sn_page_url( 'pt-randevu' ) ); ?>">
							Randevu Al <?php echo sn_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
						<a class="sn-btn sn-btn--ghost sn-btn--lg" href="<?php echo esc_url( sn_page_url( 'uyelik' ) ); ?>">Paketleri gör</a>
					</div>
				</div>

				<div class="sn-single-hero__media">
					<?php sn_media( $sn_id, 'sn-hero', 'program', get_the_title() ); ?>
					<?php echo do_shortcode( '[sn_program_instrument id="' . (int) $sn_id . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</div>
	</section>

	<div class="sn-page-body">
		<div class="sn-container">
			<div class="sn-detail-grid">
				<div>
					<?php if ( trim( wp_strip_all_tags( get_the_content() ) ) ) : ?>
						<div class="sn-entry"><?php the_content(); ?></div>
					<?php endif; ?>

					<?php if ( $sn_includes ) : ?>
						<section class="sn-section sn-section--line" aria-labelledby="sn-program-includes">
							<div class="sn-section__head">
								<div>
									<p class="sn-eyebrow">İÇERİK</p>
									<h2 id="sn-program-includes">Programda neler var?</h2>
								</div>
							</div>
							<ul class="sn-check-list">
								<?php foreach ( $sn_includes as $sn_line ) : ?>
									<li><?php echo sn_icon( 'check', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $sn_line ); ?></span></li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>

					<?php
					$sn_trainer_pool = get_posts(
						array(
							'post_type'      => 'sn_trainer',
							'posts_per_page' => -1,
							'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
						)
					);
					$sn_trainers     = array();
					foreach ( $sn_trainer_pool as $sn_trainer_post ) {
						$sn_related = array_map( 'absint', (array) sn_get_meta( $sn_trainer_post->ID, 'programs', array() ) );
						if ( in_array( (int) $sn_id, $sn_related, true ) ) {
							$sn_trainers[] = $sn_trainer_post;
						}
						if ( count( $sn_trainers ) >= 4 ) {
							break;
						}
					}
					if ( $sn_trainers ) :
						?>
						<section class="sn-section sn-section--line" aria-labelledby="sn-program-trainers">
							<div class="sn-section__head">
								<div>
									<p class="sn-eyebrow">EĞİTMENLER</p>
									<h2 id="sn-program-trainers">Bu programı veren eğitmenler.</h2>
								</div>
							</div>
							<div class="sn-grid sn-grid--trainers">
								<?php foreach ( $sn_trainers as $sn_trainer ) : ?>
									<?php echo sn_card_trainer( $sn_trainer ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endif; ?>
				</div>

				<aside>
					<div class="sn-aside-card">
						<h2>Seansa katıl</h2>
						<p class="sn-muted">Randevu talebi oluştur, eğitmenin uygunluğuna göre onaylansın. Ödeme tesiste yapılır.</p>
						<p class="sn-panel__actions">
							<a class="sn-btn sn-btn--primary sn-btn--block" href="<?php echo esc_url( sn_page_url( 'pt-randevu' ) ); ?>">Randevu Al</a>
							<a class="sn-btn sn-btn--ghost sn-btn--block" href="<?php echo esc_url( get_post_type_archive_link( 'sn_trainer' ) ); ?>">Eğitmenleri gör</a>
						</p>
					</div>

					<?php if ( $sn_packages ) : ?>
						<div class="sn-aside-card">
							<h2>Bu program için paketler</h2>
							<ul class="sn-detail-list">
								<?php foreach ( $sn_packages as $sn_package ) : ?>
									<li>
										<span><?php echo esc_html( get_the_title( $sn_package ) ); ?></span>
										<strong><?php echo esc_html( sn_format_price( sn_get_meta( $sn_package->ID, 'price', 0 ) ) ); ?></strong>
									</li>
								<?php endforeach; ?>
							</ul>
							<p class="sn-panel__actions">
								<a class="sn-btn sn-btn--ghost sn-btn--block" href="<?php echo esc_url( sn_page_url( 'uyelik' ) ); ?>">Tüm paketler</a>
							</p>
						</div>
					<?php endif; ?>
				</aside>
			</div>
		</div>
	</div>
	<?php
endwhile;

get_footer();
