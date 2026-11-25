<?php
/**
 * Single equipment with an interactive 3D model.
 *
 * @package SPOR_NATION
 */

get_header();

while ( have_posts() ) :
	the_post();

	$sn_id    = get_the_ID();
	$sn_model = sn_get_meta( $sn_id, 'model', 'dumbbell' );
	$sn_brand = sn_get_meta( $sn_id, 'brand', '' );
	$sn_specs = sn_get_meta( $sn_id, 'specs', '' );
	$sn_names = sn_equipment_models();
	$sn_label = isset( $sn_names[ $sn_model ] ) ? $sn_names[ $sn_model ] : 'Ekipman';

	$sn_related = get_posts(
		array(
			'post_type'      => 'sn_equipment',
			'posts_per_page' => 3,
			'post__not_in'   => array( $sn_id ),
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
	?>
	<section class="sn-single-hero">
		<div class="sn-container">
			<nav class="sn-breadcrumb" aria-label="Sayfa yolu">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'sn_equipment' ) ); ?>">Ekipmanlar</a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php the_title(); ?></span>
			</nav>

			<div class="sn-single-hero__grid">
				<div class="sn-3d-stage sn-3d-stage--figure" data-equipment-stage>
					<?php
					// Detailed Anatomy figure is the primary visual when one has been built.
					$sn_figure = do_shortcode( '[sn_equipment_figure model="' . esc_attr( $sn_model ) . '"]' );
					if ( '' !== trim( $sn_figure ) ) {
						echo $sn_figure; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
						<div class="sn-figure-actions">
							<button type="button" class="sn-spin-toggle" data-sn-spin aria-expanded="false" aria-controls="sn-spin-stage">
								<?php echo esc_html__( '360° döndür', 'spor-nation' ); ?>
							</button>
							<?php if ( 'barbell' === $sn_model ) : ?>
								<a class="sn-spin-toggle" href="<?php echo esc_url( wp_upload_dir()['baseurl'] . '/spor-nation-barbell-poster-a4.pdf' ); ?>" target="_blank" rel="noopener">
									<?php echo esc_html__( 'PDF çizim', 'spor-nation' ); ?>
								</a>
							<?php endif; ?>
						</div>
						<div class="sn-spin-stage" id="sn-spin-stage" hidden>
							<canvas data-equipment-canvas data-model="<?php echo esc_attr( $sn_model ); ?>" role="img" aria-label="<?php echo esc_attr( get_the_title() ); ?> üç boyutlu modeli. Sürükleyerek döndürebilirsiniz."></canvas>
							<span class="sn-3d-stage__hint">Sürükle · Döndür · Yakınlaştır</span>
						</div>
						<?php
					} else {
						?>
						<canvas data-equipment-canvas data-model="<?php echo esc_attr( $sn_model ); ?>" role="img" aria-label="<?php echo esc_attr( get_the_title() ); ?> üç boyutlu modeli. Sürükleyerek döndürebilirsiniz."></canvas>
						<span class="sn-3d-stage__fallback" aria-hidden="true"><?php echo sn_icon( $sn_model, 90 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="sn-showcase__badge"><span class="sn-dot"></span> CANLI 3D</span>
						<span class="sn-3d-stage__hint">Sürükle · Döndür · Yakınlaştır</span>
						<?php
					}
					?>
				</div>

				<div>
					<div class="sn-single-hero__tags">
						<span class="sn-tag sn-tag--accent"><?php echo esc_html( $sn_label ); ?></span>
						<?php if ( $sn_brand ) : ?>
							<span class="sn-tag"><?php echo esc_html( $sn_brand ); ?></span>
						<?php endif; ?>
					</div>

					<h1 class="sn-single-hero__title"><?php the_title(); ?></h1>

					<?php if ( has_excerpt() ) : ?>
						<p class="sn-single-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>

					<?php if ( $sn_specs ) : ?>
						<p class="sn-equipment-specs"><?php echo esc_html( $sn_specs ); ?></p>
					<?php endif; ?>

					<div class="sn-single-hero__actions">
						<a class="sn-btn sn-btn--primary sn-btn--lg" href="<?php echo esc_url( sn_page_url( 'pt-randevu' ) ); ?>">
							Bu ekipmanla çalış <?php echo sn_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
						<a class="sn-btn sn-btn--ghost sn-btn--lg" href="<?php echo esc_url( get_post_type_archive_link( 'sn_equipment' ) ); ?>">Tüm ekipmanlar</a>
					</div>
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

					<section class="sn-section sn-section--line" aria-labelledby="sn-equipment-how">
						<div class="sn-section__head">
							<div>
								<p class="sn-eyebrow">KULLANIM</p>
								<h2 id="sn-equipment-how">Doğru form, doğru sonuç.</h2>
							</div>
						</div>
						<div class="sn-grid sn-grid--amenities">
							<article class="sn-amenity">
								<span class="sn-amenity__icon"><?php echo sn_icon( 'shield', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<div>
									<h3 class="sn-amenity__title">Eğitmen eşliğinde</h3>
									<p class="sn-amenity__text">İlk kullanımda form kontrolü ve güvenli başlangıç için eğitmeninden destek al.</p>
								</div>
							</article>
							<article class="sn-amenity">
								<span class="sn-amenity__icon"><?php echo sn_icon( 'program', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<div>
									<h3 class="sn-amenity__title">Programa entegre</h3>
									<p class="sn-amenity__text">Ekipman, hedefe yönelik programının bir parçası olarak planlanır.</p>
								</div>
							</article>
							<article class="sn-amenity">
								<span class="sn-amenity__icon"><?php echo sn_icon( 'spark', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<div>
									<h3 class="sn-amenity__title">Düzenli bakım</h3>
									<p class="sn-amenity__text">Tüm ekipman haftalık bakım ve güvenlik kontrolünden geçer.</p>
								</div>
							</article>
						</div>
					</section>
				</div>

				<aside>
					<div class="sn-aside-card">
						<h2>Teknik özet</h2>
						<ul class="sn-detail-list">
							<li><span>Model</span><strong><?php echo esc_html( $sn_label ); ?></strong></li>
							<?php if ( $sn_brand ) : ?>
								<li><span>Marka</span><strong><?php echo esc_html( $sn_brand ); ?></strong></li>
							<?php endif; ?>
							<?php if ( $sn_specs ) : ?>
								<li><span>Özellik</span><strong><?php echo esc_html( $sn_specs ); ?></strong></li>
							<?php endif; ?>
						</ul>
						<p class="sn-panel__actions">
							<a class="sn-btn sn-btn--primary sn-btn--block" href="<?php echo esc_url( sn_page_url( 'pt-randevu' ) ); ?>">Randevu Al</a>
							<a class="sn-btn sn-btn--ghost sn-btn--block" href="<?php echo esc_url( sn_page_url( 'tesis' ) ); ?>">Tesisi gör</a>
						</p>
					</div>
				</aside>
			</div>

			<?php if ( $sn_related ) : ?>
				<section class="sn-section sn-section--line" aria-labelledby="sn-related-equipment">
					<div class="sn-section__head">
						<div>
							<p class="sn-eyebrow">DAHA FAZLA</p>
							<h2 id="sn-related-equipment">Benzer ekipmanlar.</h2>
						</div>
						<a class="sn-section__link" href="<?php echo esc_url( get_post_type_archive_link( 'sn_equipment' ) ); ?>">
							Tümü <?php echo sn_icon( 'arrow', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					</div>
					<div class="sn-grid sn-grid--equipment">
						<?php foreach ( $sn_related as $sn_post ) : ?>
							<?php
							$sn_related_model = sn_get_meta( $sn_post->ID, 'model', 'dumbbell' );
							?>
							<article class="sn-equip-card">
								<a class="sn-equip-card__stage" href="<?php echo esc_url( get_permalink( $sn_post ) ); ?>">
									<canvas data-equipment-canvas data-model="<?php echo esc_attr( $sn_related_model ); ?>" role="img" aria-label="<?php echo esc_attr( get_the_title( $sn_post ) ); ?> 3D modeli"></canvas>
									<span class="sn-equip-card__fallback" aria-hidden="true"><?php echo sn_icon( $sn_related_model, 44 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</a>
								<div class="sn-equip-card__body">
									<h3 class="sn-equip-card__title"><a href="<?php echo esc_url( get_permalink( $sn_post ) ); ?>"><?php echo esc_html( get_the_title( $sn_post ) ); ?></a></h3>
									<p class="sn-equip-card__specs"><?php echo esc_html( sn_get_meta( $sn_post->ID, 'specs', '' ) ); ?></p>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>
		</div>
	</div>
	<?php
endwhile;

get_footer();
