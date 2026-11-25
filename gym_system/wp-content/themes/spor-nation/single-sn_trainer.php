<?php
/**
 * Single trainer.
 *
 * @package SPOR_NATION
 */

get_header();

while ( have_posts() ) :
	the_post();

	$sn_id          = get_the_ID();
	$sn_role        = sn_get_meta( $sn_id, 'role', 'Antrenör' );
	$sn_experience  = sn_get_meta( $sn_id, 'experience', '' );
	$sn_email       = sn_get_meta( $sn_id, 'email', '' );
	$sn_phone       = sn_get_meta( $sn_id, 'phone', '' );
	$sn_quote       = sn_get_meta( $sn_id, 'quote', '' );
	$sn_expertise   = sn_trainer_expertise( $sn_id );
	$sn_certs       = sn_trainer_certificates( $sn_id );
	$sn_program_ids = array_filter( array_map( 'absint', (array) sn_get_meta( $sn_id, 'programs', array() ) ) );
	$sn_booking_url = add_query_arg( 'trainer', $sn_id, sn_page_url( 'pt-randevu' ) );
	?>
	<section class="sn-single-hero">
		<div class="sn-container">
			<nav class="sn-breadcrumb" aria-label="Sayfa yolu">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'sn_trainer' ) ); ?>">Eğitmenler</a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php the_title(); ?></span>
			</nav>

			<div class="sn-single-hero__grid">
				<div>
					<p class="sn-eyebrow"><?php echo esc_html( $sn_role ); ?></p>
					<h1 class="sn-single-hero__title"><?php the_title(); ?></h1>

					<?php if ( $sn_expertise ) : ?>
						<div class="sn-single-hero__tags">
							<?php foreach ( $sn_expertise as $sn_item ) : ?>
								<span class="sn-tag sn-tag--accent"><?php echo esc_html( $sn_item ); ?></span>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php if ( has_excerpt() ) : ?>
						<p class="sn-single-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>

					<?php if ( $sn_quote ) : ?>
						<p class="sn-quote">“<?php echo esc_html( $sn_quote ); ?>”</p>
					<?php endif; ?>

					<dl class="sn-single-hero__meta">
						<?php if ( $sn_experience ) : ?>
							<div>
								<dt>Deneyim</dt>
								<dd><?php echo esc_html( $sn_experience ); ?></dd>
							</div>
						<?php endif; ?>
						<div>
							<dt>Randevu</dt>
							<dd>Üyelere özel</dd>
						</div>
						<?php if ( $sn_email ) : ?>
							<div>
								<dt>E-posta</dt>
								<dd><a href="mailto:<?php echo esc_attr( antispambot( $sn_email ) ); ?>"><?php echo esc_html( antispambot( $sn_email ) ); ?></a></dd>
							</div>
						<?php endif; ?>
						<?php if ( $sn_phone ) : ?>
							<div>
								<dt>Telefon</dt>
								<dd><a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $sn_phone ) ); ?>"><?php echo esc_html( $sn_phone ); ?></a></dd>
							</div>
						<?php endif; ?>
					</dl>

					<div class="sn-single-hero__actions">
						<a class="sn-btn sn-btn--primary sn-btn--lg" href="<?php echo esc_url( $sn_booking_url ); ?>">
							Randevu Al <?php echo sn_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
						<a class="sn-btn sn-btn--ghost sn-btn--lg" href="<?php echo esc_url( get_post_type_archive_link( 'sn_trainer' ) ); ?>">Tüm eğitmenler</a>
					</div>
				</div>

				<div class="sn-single-hero__media">
					<?php sn_media( $sn_id, 'sn-hero', 'trainer', get_the_title() ); ?>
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

					<section class="sn-section" aria-labelledby="sn-trainer-programs">
						<div class="sn-section__head">
							<div>
								<p class="sn-eyebrow">PROGRAMLAR</p>
								<h2 id="sn-trainer-programs">Birlikte çalıştığı programlar.</h2>
							</div>
						</div>
						<?php
						if ( $sn_program_ids ) {
							$sn_programs = get_posts(
								array(
									'post_type'      => 'sn_program',
									'post__in'       => $sn_program_ids,
									'orderby'        => 'post__in',
									'posts_per_page' => -1,
								)
							);
							if ( $sn_programs ) {
								echo '<div class="sn-grid sn-grid--programs">';
								foreach ( $sn_programs as $sn_program ) {
									echo sn_card_program( $sn_program ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								}
								echo '</div>';
							}
						} else {
							echo '<p class="sn-muted">Eğitmenin sorumlu olduğu programlar panelden atanabilir.</p>';
						}
						?>
					</section>

					<section class="sn-section sn-section--line" aria-labelledby="sn-trainer-week">
						<div class="sn-section__head">
							<div>
								<p class="sn-eyebrow">UYGUNLUK</p>
								<h2 id="sn-trainer-week">Haftalık randevu saatleri.</h2>
							</div>
						</div>
						<?php echo do_shortcode( '[sn_availability trainer="' . (int) $sn_id . '"]' ); ?>
					</section>
				</div>

				<aside>
					<?php if ( $sn_certs ) : ?>
						<div class="sn-aside-card">
							<h2>Sertifikalar</h2>
							<ul class="sn-cert-list">
								<?php foreach ( $sn_certs as $sn_cert ) : ?>
									<li>
										<?php echo esc_html( $sn_cert['name'] ); ?>
										<?php if ( $sn_cert['year'] ) : ?>
											<small><?php echo esc_html( $sn_cert['year'] ); ?></small>
										<?php endif; ?>
										<?php if ( ! empty( $sn_cert['file'] ) ) : ?>
											<small><a href="<?php echo esc_url( $sn_cert['file'] ); ?>" target="_blank" rel="noopener noreferrer">Belgeyi görüntüle</a></small>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<div class="sn-aside-card">
						<h2>Antrenmana başla</h2>
						<p class="sn-muted">Randevu talebi üyelere özeldir. Talebin yönetici onayından sonra kesinleşir.</p>
						<p class="sn-panel__actions">
							<a class="sn-btn sn-btn--primary sn-btn--block" href="<?php echo esc_url( $sn_booking_url ); ?>">PT Randevusu</a>
							<a class="sn-btn sn-btn--ghost sn-btn--block" href="<?php echo esc_url( sn_page_url( 'uyelik' ) ); ?>">Paketleri gör</a>
						</p>
					</div>
				</aside>
			</div>
		</div>
	</div>
	<?php
endwhile;

get_footer();
