<?php
/**
 * Site footer.
 *
 * @package SPOR_NATION
 */

$sn_setting = function_exists( 'sn_setting' ) ? 'sn_setting' : null;
$sn_page    = function_exists( 'sn_page_url' ) ? 'sn_page_url' : null;

$sn_phone   = $sn_setting ? sn_setting( 'phone' ) : '';
$sn_email   = $sn_setting ? sn_setting( 'email' ) : get_option( 'admin_email' );
$sn_address = $sn_setting ? sn_setting( 'address' ) : '';
$sn_instagram = $sn_setting ? sn_setting( 'instagram' ) : '';
$sn_youtube   = $sn_setting ? sn_setting( 'youtube' ) : '';
$sn_facebook  = $sn_setting ? sn_setting( 'facebook' ) : '';
$sn_text      = $sn_setting ? sn_setting( 'footer_text' ) : 'Gücünü keşfet.';
?>
</main>

<footer class="sn-footer">
	<div class="sn-container">
		<div class="sn-footer__top">
			<div class="sn-footer__brand">
				<a class="sn-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<span class="sn-brand__mark" aria-hidden="true">SN</span>
					<span class="sn-brand__word">SPOR<span>NATION</span></span>
				</a>
				<p class="sn-footer__text"><?php echo esc_html( $sn_text ); ?></p>
				<div class="sn-footer__social">
					<?php if ( $sn_instagram ) : ?>
						<a href="<?php echo esc_url( $sn_instagram ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
							<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'instagram', 18 ) : 'IG'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					<?php endif; ?>
					<?php if ( $sn_youtube ) : ?>
						<a href="<?php echo esc_url( $sn_youtube ); ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube">
							<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'youtube', 18 ) : 'YT'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					<?php endif; ?>
					<?php if ( $sn_facebook ) : ?>
						<a href="<?php echo esc_url( $sn_facebook ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
							<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'facebook', 18 ) : 'FB'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<div>
				<h2 class="sn-footer__title">Keşfet</h2>
				<ul class="sn-footer__list">
					<?php if ( get_post_type_archive_link( 'sn_program' ) ) : ?>
						<li><a href="<?php echo esc_url( get_post_type_archive_link( 'sn_program' ) ); ?>">Programlar</a></li>
					<?php endif; ?>
					<?php if ( get_post_type_archive_link( 'sn_trainer' ) ) : ?>
						<li><a href="<?php echo esc_url( get_post_type_archive_link( 'sn_trainer' ) ); ?>">Eğitmenler</a></li>
					<?php endif; ?>
					<?php if ( get_post_type_archive_link( 'sn_hall' ) ) : ?>
						<li><a href="<?php echo esc_url( get_post_type_archive_link( 'sn_hall' ) ); ?>">Salonlar</a></li>
					<?php endif; ?>
					<?php if ( get_post_type_archive_link( 'sn_equipment' ) ) : ?>
						<li><a href="<?php echo esc_url( get_post_type_archive_link( 'sn_equipment' ) ); ?>">Ekipmanlar</a></li>
					<?php endif; ?>
					<?php if ( $sn_page ) : ?>
						<li><a href="<?php echo esc_url( sn_page_url( 'tesis' ) ); ?>">Tesis</a></li>
						<li><a href="<?php echo esc_url( sn_page_url( 'hakkimizda' ) ); ?>">Hakkımızda</a></li>
					<?php endif; ?>
				</ul>
			</div>

			<div>
				<h2 class="sn-footer__title">Üyelik</h2>
				<ul class="sn-footer__list">
					<?php if ( $sn_page ) : ?>
						<li><a href="<?php echo esc_url( sn_page_url( 'uyelik' ) ); ?>">Paketler</a></li>
						<li><a href="<?php echo esc_url( sn_page_url( 'pt-randevu' ) ); ?>">PT Randevusu</a></li>
						<li><a href="<?php echo esc_url( sn_page_url( 'salon-rezervasyon' ) ); ?>">Salon Rezervasyonu</a></li>
						<li><a href="<?php echo esc_url( sn_page_url( 'hesabim' ) ); ?>">Hesabım</a></li>
						<li><a href="<?php echo esc_url( sn_page_url( 'erisilebilirlik' ) ); ?>">Erişilebilirlik</a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Şifremi unuttum</a></li>
				</ul>
			</div>

			<div>
				<h2 class="sn-footer__title">İletişim</h2>
				<div class="sn-footer__contact">
					<?php if ( $sn_address ) : ?>
						<p>
							<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'map', 17 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php echo esc_html( $sn_address ); ?></span>
						</p>
					<?php endif; ?>
					<?php if ( $sn_phone ) : ?>
						<p>
							<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'phone', 17 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $sn_phone ) ); ?>"><?php echo esc_html( $sn_phone ); ?></a>
						</p>
					<?php endif; ?>
					<p>
						<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'mail', 17 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<a href="mailto:<?php echo esc_attr( antispambot( $sn_email ) ); ?>"><?php echo esc_html( antispambot( $sn_email ) ); ?></a>
					</p>
					<?php if ( $sn_setting ) : ?>
						<p>
							<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'clock', 17 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span>Hafta içi <?php echo esc_html( sn_setting( 'hours_weekday' ) ); ?><br>Hafta sonu <?php echo esc_html( sn_setting( 'hours_weekend' ) ); ?></span>
						</p>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<div class="sn-footer__bottom">
			<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> SPOR NATION. Tüm hakları saklıdır.</p>
			<nav aria-label="Alt menü">
				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'sn-footer__legal',
							'depth'          => 1,
							'fallback_cb'    => false,
							'items_wrap'     => '<ul class="sn-footer__legal">%3$s</ul>',
						)
					);
				}
				?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a>
			</nav>
		</div>
	</div>
</footer>

	<!-- Accessibility: one fixed button at the bottom-right opens the options panel. -->
	<button type="button" class="sn-a11y-fab" data-sn-a11y-toggle aria-expanded="false" aria-controls="sn-a11y-panel" aria-label="<?php echo esc_attr__( 'Erişilebilirlik seçenekleri', 'spor-nation' ); ?>">
		<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false">
			<circle cx="12" cy="4" r="2" fill="currentColor" />
			<path d="M4 8.5h16M12 8.5v5m0 0-4 7m4-7 4 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
		</svg>
	</button>

	<section id="sn-a11y-panel" class="sn-a11y-panel" aria-label="<?php echo esc_attr__( 'Erişilebilirlik ayarları', 'spor-nation' ); ?>" hidden>
		<div class="sn-a11y-panel__head">
			<h2><?php echo esc_html__( 'Erişilebilirlik', 'spor-nation' ); ?></h2>
			<button type="button" class="sn-a11y-panel__close" data-sn-a11y-close aria-label="<?php echo esc_attr__( 'Paneli kapat', 'spor-nation' ); ?>">&times;</button>
		</div>

		<div class="sn-a11y-panel__scroll">
			<fieldset class="sn-a11y-group">
				<legend><?php echo esc_html__( 'Metin boyutu', 'spor-nation' ); ?></legend>
				<div class="sn-a11y-segment">
					<button type="button" data-sn-text="normal" aria-pressed="true">A</button>
					<button type="button" data-sn-text="large" aria-pressed="false">A+</button>
					<button type="button" data-sn-text="xlarge" aria-pressed="false">A++</button>
				</div>
			</fieldset>

			<div class="sn-a11y-group">
				<span class="sn-a11y-group__label"><?php echo esc_html__( 'Görünüm', 'spor-nation' ); ?></span>
				<button type="button" class="sn-a11y-switch" role="switch" aria-checked="false" data-sn-switch="contrast">
					<span><?php echo esc_html__( 'Yüksek kontrast', 'spor-nation' ); ?></span><span class="sn-a11y-switch__track" aria-hidden="true"></span>
				</button>
				<button type="button" class="sn-a11y-switch" role="switch" aria-checked="false" data-sn-switch="motion">
					<span><?php echo esc_html__( 'Hareketi azalt', 'spor-nation' ); ?></span><span class="sn-a11y-switch__track" aria-hidden="true"></span>
				</button>
				<button type="button" class="sn-a11y-switch" role="switch" aria-checked="false" data-sn-switch="readability">
					<span><?php echo esc_html__( 'Okuma kolaylığı', 'spor-nation' ); ?></span><span class="sn-a11y-switch__track" aria-hidden="true"></span>
				</button>
				<button type="button" class="sn-a11y-switch" role="switch" aria-checked="false" data-sn-switch="underline">
					<span><?php echo esc_html__( 'Bağlantıları alt çiz', 'spor-nation' ); ?></span><span class="sn-a11y-switch__track" aria-hidden="true"></span>
				</button>
				<button type="button" class="sn-a11y-switch" role="switch" aria-checked="false" data-sn-switch="focus">
					<span><?php echo esc_html__( 'Odak modu', 'spor-nation' ); ?></span><span class="sn-a11y-switch__track" aria-hidden="true"></span>
				</button>
			</div>

			<div class="sn-a11y-group">
				<span class="sn-a11y-group__label"><?php echo esc_html__( 'Yüksek sesle oku', 'spor-nation' ); ?></span>
				<button type="button" class="sn-a11y-read" data-sn-read aria-pressed="false">
					<span class="sn-a11y-read__icon" aria-hidden="true">&#9654;</span>
					<span><?php echo esc_html__( 'Dinle / Durdur', 'spor-nation' ); ?></span>
				</button>
				<div class="sn-a11y-segment sn-a11y-segment--rate" role="group" aria-label="<?php echo esc_attr__( 'Okuma hızı', 'spor-nation' ); ?>">
					<button type="button" data-sn-rate="0.75" aria-pressed="false">0.75&times;</button>
					<button type="button" data-sn-rate="1" aria-pressed="true">1&times;</button>
					<button type="button" data-sn-rate="1.25" aria-pressed="false">1.25&times;</button>
				</div>
			</div>

			<p class="sn-a11y-status" data-sn-a11y-status role="status" aria-live="polite"></p>
			<button type="button" class="sn-a11y-reset" data-sn-a11y-reset><?php echo esc_html__( 'Tümünü sıfırla', 'spor-nation' ); ?></button>
		</div>
	</section>

<?php wp_footer(); ?>
</body>
</html>
