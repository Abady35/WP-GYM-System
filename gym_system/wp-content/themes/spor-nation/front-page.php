<?php
/**
 * Front page: hero, programs, 3D equipment, packages, trainers, halls.
 *
 * The hero copy comes from Appearance → Customize → SPOR NATION, every list
 * comes from the SPOR NATION Core post types, so nothing needs code edits.
 *
 * @package SPOR_NATION
 */

get_header();

$sn_has_core = function_exists( 'sn_get_equipment_data' );
$sn_hero_title = $sn_has_core ? sn_setting( 'hero_title', 'GÜCÜNÜ KEŞFET' ) : 'GÜCÜNÜ KEŞFET';
$sn_title_parts = preg_split( '/\s+/', trim( $sn_hero_title ) );
$sn_accent       = $sn_title_parts ? array_pop( $sn_title_parts ) : '';
$sn_title_rest   = implode( ' ', $sn_title_parts );
$sn_kicker       = $sn_has_core ? sn_setting( 'hero_kicker', 'KADIKÖY • İSTANBUL' ) : 'KADIKÖY • İSTANBUL';
$sn_lead         = $sn_has_core ? sn_setting( 'hero_subtitle', 'Dünya standartlarında ekipman, uzman eğitmenler ve sana özel programlarla sınırlarını yeniden çiz.' ) : '';
$sn_cta1_text    = $sn_has_core ? sn_setting( 'hero_cta1_text', 'ÜYELİK PAKETLERİ' ) : '';
$sn_cta1_url     = $sn_has_core ? sn_setting( 'hero_cta1_url', sn_page_url( 'uyelik' ) ) : home_url( '/' );
$sn_cta2_text    = $sn_has_core ? sn_setting( 'hero_cta2_text', 'EKİPMANI KEŞFET' ) : '';
$sn_cta2_url     = $sn_has_core ? sn_setting( 'hero_cta2_url', '#ekipman' ) : '#ekipman';
$sn_day          = (int) current_time( 'w' );
$sn_today_hours  = ( $sn_day >= 1 && $sn_day <= 5 )
	? ( $sn_has_core ? sn_setting( 'hours_weekday' ) : '' )
	: ( $sn_has_core ? sn_setting( 'hours_weekend' ) : '' );
?>
<section class="sn-hero" aria-labelledby="sn-hero-title">
	<div class="sn-container sn-hero__inner">
		<p class="sn-eyebrow"><span class="sn-dot" aria-hidden="true"></span><?php echo esc_html( $sn_kicker ); ?></p>
		<h1 class="sn-hero__title" id="sn-hero-title">
			<?php
			if ( $sn_title_rest ) {
				echo esc_html( $sn_title_rest ) . ' ';
			}
			echo '<span class="sn-accent">' . esc_html( $sn_accent ) . '</span>';
			?>
		</h1>
		<p class="sn-hero__lead"><?php echo esc_html( $sn_lead ); ?></p>
		<div class="sn-hero__actions">
			<?php if ( $sn_cta1_text ) : ?>
				<a class="sn-btn sn-btn--primary sn-btn--lg" href="<?php echo esc_url( $sn_cta1_url ); ?>">
					<?php echo esc_html( $sn_cta1_text ); ?>
					<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'arrow', 18 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
			<?php if ( $sn_cta2_text ) : ?>
				<a class="sn-btn sn-btn--ghost sn-btn--lg" href="<?php echo esc_url( $sn_cta2_url ); ?>"><?php echo esc_html( $sn_cta2_text ); ?></a>
			<?php endif; ?>
		</div>

		<div class="sn-hero__badges">
			<?php if ( $sn_today_hours ) : ?>
				<span class="sn-hero__badge">
					<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'clock', 17 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					Bugün <?php echo esc_html( $sn_today_hours ); ?>
				</span>
			<?php endif; ?>
			<span class="sn-hero__badge">
				<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'users', 17 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				1.200+ aktif üye
			</span>
			<span class="sn-hero__badge">
				<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'shield', 17 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				Sertifikalı eğitmen kadrosu
			</span>
		</div>
	</div>

	<a class="sn-hero__scroll" href="#programlar">
		Keşfet
		<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'arrow-down', 16 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</a>
</section>

<div class="sn-section sn-section--tight">
	<div class="sn-container">
		<?php echo do_shortcode( '[sn_stats]' ); ?>
	</div>
</div>

<section class="sn-section sn-section--line" id="programlar" aria-labelledby="sn-programs-title">
	<div class="sn-container">
		<div class="sn-section__head">
			<div>
				<p class="sn-eyebrow">PROGRAMLAR</p>
				<h2 id="sn-programs-title">Hedefine göre antrenman.</h2>
				<p class="sn-section__lead">Bireysel kuvvet çalışmasından grup enerjisine, her seviye için bilimsel temelli programlar.</p>
			</div>
			<?php if ( get_post_type_archive_link( 'sn_program' ) ) : ?>
				<a class="sn-section__link" href="<?php echo esc_url( get_post_type_archive_link( 'sn_program' ) ); ?>">
					Tüm programlar <?php echo function_exists( 'sn_icon' ) ? sn_icon( 'arrow', 16 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<div class="sn-reveal"><?php echo do_shortcode( '[sn_programs limit="6"]' ); ?></div>
	</div>
</section>

<section class="sn-section" id="ekipman" aria-labelledby="sn-equipment-title">
	<div class="sn-container">
		<div class="sn-section__head">
			<div>
				<p class="sn-eyebrow">EKİPMAN</p>
				<h2 id="sn-equipment-title">Mühendisliği gör.</h2>
				<p class="sn-section__lead">Her parçayı yakından incele: gövde, tutuş, rulman ve kapasite detayları tek bakışta.</p>
			</div>
			<?php if ( get_post_type_archive_link( 'sn_equipment' ) ) : ?>
				<a class="sn-section__link" href="<?php echo esc_url( get_post_type_archive_link( 'sn_equipment' ) ); ?>">
					Ekipman parkı <?php echo function_exists( 'sn_icon' ) ? sn_icon( 'arrow', 16 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<?php echo do_shortcode( '[sn_equipment_3d]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</section>

<section class="sn-section sn-section--line" id="uyelik" aria-labelledby="sn-packages-title">
	<div class="sn-container">
		<div class="sn-section__head">
			<div>
				<p class="sn-eyebrow">ÜYELİK</p>
				<h2 id="sn-packages-title">Paketini seç, başla.</h2>
				<p class="sn-section__lead">Online ödeme yok. Paketini tesiste al, seans kredilerini hesabından yönet.</p>
			</div>
			<?php if ( function_exists( 'sn_page_url' ) ) : ?>
				<a class="sn-section__link" href="<?php echo esc_url( sn_page_url( 'uyelik' ) ); ?>">
					Tüm paketler <?php echo function_exists( 'sn_icon' ) ? sn_icon( 'arrow', 16 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<div class="sn-reveal"><?php echo do_shortcode( '[sn_packages limit="3"]' ); ?></div>
	</div>
</section>

<section class="sn-section" aria-labelledby="sn-trainers-title">
	<div class="sn-container">
		<div class="sn-section__head">
			<div>
				<p class="sn-eyebrow">EKİP</p>
				<h2 id="sn-trainers-title">Seni tanıyan eğitmenler.</h2>
				<p class="sn-section__lead">Kuvvet, mobilite, performans ve beslenme; aynı çatı altında uzman kadro.</p>
			</div>
			<?php if ( get_post_type_archive_link( 'sn_trainer' ) ) : ?>
				<a class="sn-section__link" href="<?php echo esc_url( get_post_type_archive_link( 'sn_trainer' ) ); ?>">
					Tüm eğitmenler <?php echo function_exists( 'sn_icon' ) ? sn_icon( 'arrow', 16 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<div class="sn-reveal"><?php echo do_shortcode( '[sn_trainers limit="4"]' ); ?></div>
	</div>
</section>

<section class="sn-section sn-section--line" aria-labelledby="sn-halls-title">
	<div class="sn-container">
		<div class="sn-section__head">
			<div>
				<p class="sn-eyebrow">SALONLAR</p>
				<h2 id="sn-halls-title">Takımın için saha.</h2>
				<p class="sn-section__lead">Basketbol, voleybol, futsal veya fonksiyonel antrenman; saatlik rezervasyon, opsiyonel hakem.</p>
			</div>
			<?php if ( get_post_type_archive_link( 'sn_hall' ) ) : ?>
				<a class="sn-section__link" href="<?php echo esc_url( get_post_type_archive_link( 'sn_hall' ) ); ?>">
					Salonları gör <?php echo function_exists( 'sn_icon' ) ? sn_icon( 'arrow', 16 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<div class="sn-reveal"><?php echo do_shortcode( '[sn_halls limit="3"]' ); ?></div>
	</div>
</section>

<section class="sn-section" aria-labelledby="sn-amenities-title">
	<div class="sn-container">
		<div class="sn-section__head">
			<div>
				<p class="sn-eyebrow">TESİS</p>
				<h2 id="sn-amenities-title">Antrenman dışında da konfor.</h2>
				<p class="sn-section__lead">Soyunma odalarından saunaya, otoparktan kafeye; tesisin tamamı senin için hazır.</p>
			</div>
			<?php if ( function_exists( 'sn_page_url' ) ) : ?>
				<a class="sn-section__link" href="<?php echo esc_url( sn_page_url( 'tesis' ) ); ?>">
					Tesisi keşfet <?php echo function_exists( 'sn_icon' ) ? sn_icon( 'arrow', 16 ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</div>
		<div class="sn-reveal"><?php echo do_shortcode( '[sn_amenities limit="6"]' ); ?></div>
	</div>
</section>

<?php
$sn_front_content = get_post_field( 'post_content', get_queried_object_id() );
if ( $sn_front_content && trim( wp_strip_all_tags( $sn_front_content ) ) ) :
	?>
	<section class="sn-section sn-section--line">
		<div class="sn-container sn-container--narrow">
			<div class="sn-entry"><?php echo apply_filters( 'the_content', $sn_front_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</div>
	</section>
	<?php
endif;
?>

<section class="sn-section sn-section--line">
	<div class="sn-container">
		<?php echo do_shortcode( '[sn_cta title="İlk adımı bugün at." text="Üyelik ve randevu için tek yapman gereken bir hesap oluşturmak. Gerisini birlikte planlıyoruz."]' ); ?>
	</div>
</section>

<?php
get_footer();
