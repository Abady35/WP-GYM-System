<?php
/**
 * Equipment archive: 3D showcase plus the editable equipment park.
 *
 * @package SPOR_NATION
 */

get_header();

$sn_count = (int) wp_count_posts( 'sn_equipment' )->publish;
?>
<header class="sn-archive-hero">
	<div class="sn-container">
		<nav class="sn-breadcrumb" aria-label="Sayfa yolu">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
			<span aria-hidden="true">/</span>
			<span aria-current="page">Ekipmanlar</span>
		</nav>
		<p class="sn-eyebrow">EKİPMAN PARKI</p>
		<h1>Ekipmanlar</h1>
		<p class="sn-archive-hero__lead">
			<?php echo esc_html( $sn_count ); ?> profesyonel ekipman. Her modeli 3D olarak döndür, teknik özelliklerini
			oku ve hangi programa uyduğunu gör.
		</p>
	</div>
</header>

<div class="sn-archive-body">
	<div class="sn-container">
		<?php echo do_shortcode( '[sn_equipment_showcase]' ); ?>

		<div class="sn-section__head" style="margin-top:clamp(40px,6vw,70px);">
			<div>
				<p class="sn-eyebrow">TÜM EKİPMAN</p>
				<h2>Salondaki her parça.</h2>
			</div>
			<?php if ( function_exists( 'sn_page_url' ) ) : ?>
				<a class="sn-section__link" href="<?php echo esc_url( sn_page_url( 'tesis' ) ); ?>">
					Tesisi gör <?php echo sn_icon( 'arrow', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>

		<?php if ( have_posts() ) : ?>
			<div class="sn-grid sn-grid--equipment sn-reveal">
				<?php
				while ( have_posts() ) :
					the_post();
					$sn_model = sn_get_meta( get_the_ID(), 'model', 'dumbbell' );
					$sn_specs = sn_get_meta( get_the_ID(), 'specs', '' );
					?>
					<article class="sn-equip-card">
						<a class="sn-equip-card__stage sn-equip-card__stage--figure" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( get_the_title() ); ?> detayını aç">
							<?php
							$sn_figure = do_shortcode( '[sn_equipment_figure model="' . esc_attr( $sn_model ) . '"]' );
							if ( '' !== trim( $sn_figure ) ) {
								echo $sn_figure; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							} else {
								?>
								<canvas data-equipment-canvas data-model="<?php echo esc_attr( $sn_model ); ?>" role="img" aria-label="<?php echo esc_attr( get_the_title() ); ?> 3D modeli"></canvas>
								<span class="sn-equip-card__fallback" aria-hidden="true"><?php echo sn_icon( $sn_model, 44 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								<?php
							}
							?>
						</a>
						<div class="sn-equip-card__body">
							<span class="sn-tag sn-tag--accent"><?php echo esc_html( isset( sn_equipment_models()[ $sn_model ] ) ? sn_equipment_models()[ $sn_model ] : 'Ekipman' ); ?></span>
							<h3 class="sn-equip-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p class="sn-equip-card__text"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ? get_the_excerpt() : get_the_content() ), 18, '…' ) ); ?></p>
							<?php if ( $sn_specs ) : ?>
								<p class="sn-equip-card__specs"><?php echo esc_html( $sn_specs ); ?></p>
							<?php endif; ?>
						</div>
					</article>
					<?php
				endwhile;
				?>
			</div>
			<div class="sn-pagination">
				<?php
				the_posts_pagination(
					array(
						'mid_size'  => 1,
						'prev_text' => 'Önceki',
						'next_text' => 'Sonraki',
					)
				);
				?>
			</div>
		<?php else : ?>
			<div class="sn-panel sn-panel--center">
				<p class="sn-lead">Henüz ekipman eklenmedi.</p>
				<p class="sn-muted">Ekipmanlar WordPress panelinden <strong>Ekipmanlar → Yeni Ekle</strong> ile eklenir.</p>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
