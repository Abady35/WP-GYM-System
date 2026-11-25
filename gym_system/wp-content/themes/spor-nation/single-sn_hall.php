<?php
/**
 * Single hall.
 *
 * @package SPOR_NATION
 */

get_header();

while ( have_posts() ) :
	the_post();

	$sn_id       = get_the_ID();
	$sn_sport    = sn_get_meta( $sn_id, 'sport', 'Çok amaçlı' );
	$sn_court    = sn_get_meta( $sn_id, 'court_no', '' );
	$sn_capacity = (int) sn_get_meta( $sn_id, 'capacity', 0 );
	$sn_price    = sn_get_meta( $sn_id, 'hourly_price', 0 );
	$sn_size     = sn_get_meta( $sn_id, 'size', '' );
	$sn_referee  = sn_get_meta( $sn_id, 'referee', 1 );
	$sn_features = array_filter( array_map( 'trim', explode( "\n", (string) sn_get_meta( $sn_id, 'features', '' ) ) ) );
	$sn_gallery  = sn_gallery_ids( $sn_id );
	$sn_book_url = add_query_arg( 'hall', $sn_id, sn_page_url( 'salon-rezervasyon' ) );
	?>
	<section class="sn-single-hero">
		<div class="sn-container">
			<nav class="sn-breadcrumb" aria-label="Sayfa yolu">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'sn_hall' ) ); ?>">Salonlar</a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php the_title(); ?></span>
			</nav>

			<div class="sn-single-hero__grid">
				<div>
					<div class="sn-single-hero__tags">
						<span class="sn-tag sn-tag--accent"><?php echo esc_html( $sn_sport ); ?></span>
						<?php if ( $sn_court ) : ?>
							<span class="sn-tag"><?php echo esc_html( $sn_court ); ?></span>
						<?php endif; ?>
						<span class="sn-tag"><?php echo $sn_referee ? 'Hakemli' : 'Hakemsiz'; ?></span>
					</div>

					<h1 class="sn-single-hero__title"><?php the_title(); ?></h1>

					<?php if ( has_excerpt() ) : ?>
						<p class="sn-single-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>

					<dl class="sn-single-hero__meta">
						<div>
							<dt>Saatlik ücret</dt>
							<dd><?php echo esc_html( sn_format_price( $sn_price ) ); ?></dd>
						</div>
						<?php if ( $sn_capacity ) : ?>
							<div>
								<dt>Kapasite</dt>
								<dd><?php echo esc_html( $sn_capacity . ' kişi' ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( $sn_size ) : ?>
							<div>
								<dt>Ölçü</dt>
								<dd><?php echo esc_html( $sn_size ); ?></dd>
							</div>
						<?php endif; ?>
						<div>
							<dt>Rezervasyon</dt>
							<dd>08:00 – 22:00</dd>
						</div>
					</dl>

					<div class="sn-single-hero__actions">
						<a class="sn-btn sn-btn--primary sn-btn--lg" href="<?php echo esc_url( $sn_book_url ); ?>">
							Salon Rezervasyonu <?php echo sn_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
						<a class="sn-btn sn-btn--ghost sn-btn--lg" href="<?php echo esc_url( get_post_type_archive_link( 'sn_hall' ) ); ?>">Tüm salonlar</a>
					</div>
				</div>

				<div class="sn-single-hero__media">
					<?php sn_media( $sn_id, 'sn-hero', 'hall', get_the_title() ); ?>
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

					<?php if ( $sn_features ) : ?>
						<section class="sn-section sn-section--line" aria-labelledby="sn-hall-features">
							<div class="sn-section__head">
								<div>
									<p class="sn-eyebrow">ÖZELLİKLER</p>
									<h2 id="sn-hall-features">Salon donanımı.</h2>
								</div>
							</div>
							<ul class="sn-check-list">
								<?php foreach ( $sn_features as $sn_feature ) : ?>
									<li><?php echo sn_icon( 'check', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span><?php echo esc_html( $sn_feature ); ?></span></li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>

					<?php if ( $sn_gallery ) : ?>
						<section class="sn-section sn-section--line" aria-labelledby="sn-hall-gallery">
							<div class="sn-section__head">
								<div>
									<p class="sn-eyebrow">GALERİ</p>
									<h2 id="sn-hall-gallery">Salondan kareler.</h2>
								</div>
							</div>
							<div class="sn-gallery-grid">
								<?php foreach ( $sn_gallery as $sn_image_id ) : ?>
									<a href="<?php echo esc_url( wp_get_attachment_image_url( $sn_image_id, 'full' ) ); ?>" target="_blank" rel="noopener noreferrer">
										<?php echo wp_get_attachment_image( $sn_image_id, 'sn-card', false, array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</a>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endif; ?>
				</div>

				<aside>
					<div class="sn-aside-card">
						<h2>Rezervasyon</h2>
						<ul class="sn-detail-list">
							<li><span>Saatlik ücret</span><strong><?php echo esc_html( sn_format_price( $sn_price ) ); ?></strong></li>
							<?php if ( $sn_referee ) : ?>
								<li><span>Hakem hizmeti</span><strong><?php echo esc_html( sn_format_price( sn_referee_fee() ) ); ?></strong></li>
							<?php endif; ?>
							<li><span>Çalışma saatleri</span><strong>08:00 – 22:00</strong></li>
							<li><span>Ödeme</span><strong>Tesiste</strong></li>
						</ul>
						<p class="sn-muted" style="margin-top:14px;">Talebin yönetici onayından sonra kesinleşir. İptal için 24 saat öncesine kadar hesabından işlem yapabilirsin.</p>
						<p class="sn-panel__actions">
							<a class="sn-btn sn-btn--primary sn-btn--block" href="<?php echo esc_url( $sn_book_url ); ?>">Rezervasyon Yap</a>
							<a class="sn-btn sn-btn--ghost sn-btn--block" href="<?php echo esc_url( sn_page_url( 'iletisim' ) ); ?>">Bilgi al</a>
						</p>
					</div>
				</aside>
			</div>
		</div>
	</div>
	<?php
endwhile;

get_footer();
