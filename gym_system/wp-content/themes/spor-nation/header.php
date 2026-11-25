<?php
/**
 * Site header.
 *
 * @package SPOR_NATION
 */
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#0b0d0f">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="sn-skip-link" href="#sn-main">İçeriğe geç</a>

<?php
$sn_announcement = function_exists( 'sn_setting' ) ? sn_setting( 'announcement' ) : '';
if ( $sn_announcement ) :
	?>
	<div class="sn-announcement" data-sn-announce>
		<span><?php echo esc_html( $sn_announcement ); ?></span>
		<button type="button" class="sn-announcement__close" data-sn-announce-close aria-label="Duyuruyu kapat">
			<?php echo function_exists( 'sn_icon' ) ? sn_icon( 'x', 14 ) : '×'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>
	</div>
	<?php
endif;
?>

<header class="sn-header" data-sn-header>
	<div class="sn-container sn-header__inner">
		<a class="sn-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php if ( has_custom_logo() ) : ?>
				<?php
				$sn_logo_id = get_theme_mod( 'custom_logo' );
				echo wp_get_attachment_image( $sn_logo_id, 'full', false, array( 'alt' => get_bloginfo( 'name' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			<?php else : ?>
				<span class="sn-brand__mark" aria-hidden="true">SN</span>
				<span class="sn-brand__word">SPOR<span>NATION</span></span>
			<?php endif; ?>
		</a>

		<nav class="sn-nav" id="sn-primary-nav" aria-label="Ana menü" data-sn-nav>
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'sn-nav__list',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			} else {
				?>
				<ul class="sn-nav__list">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a></li>
					<?php if ( get_post_type_archive_link( 'sn_program' ) ) : ?>
						<li><a href="<?php echo esc_url( get_post_type_archive_link( 'sn_program' ) ); ?>">Programlar</a></li>
					<?php endif; ?>
					<?php if ( get_post_type_archive_link( 'sn_trainer' ) ) : ?>
						<li><a href="<?php echo esc_url( get_post_type_archive_link( 'sn_trainer' ) ); ?>">Eğitmenler</a></li>
					<?php endif; ?>
					<?php if ( get_post_type_archive_link( 'sn_hall' ) ) : ?>
						<li><a href="<?php echo esc_url( get_post_type_archive_link( 'sn_hall' ) ); ?>">Salonlar</a></li>
					<?php endif; ?>
					<?php if ( function_exists( 'sn_page_url' ) ) : ?>
						<li><a href="<?php echo esc_url( sn_page_url( 'tesis' ) ); ?>">Tesis</a></li>
						<li><a href="<?php echo esc_url( sn_page_url( 'uyelik' ) ); ?>">Üyelik</a></li>
						<li><a href="<?php echo esc_url( sn_page_url( 'iletisim' ) ); ?>">İletişim</a></li>
					<?php endif; ?>
				</ul>
				<?php
			}
			?>
		</nav>

		<div class="sn-header__actions">
			<?php if ( is_user_logged_in() ) : ?>
				<?php $sn_unread = function_exists( 'sn_unread_notification_count' ) ? sn_unread_notification_count( get_current_user_id() ) : 0; ?>
				<div class="sn-notif-wrap">
					<button type="button" class="sn-bell" data-sn-bell aria-label="Bildirimler" aria-expanded="false" aria-controls="sn-notif-panel">
						<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M10 21h4"></path></svg>
						<span class="sn-bell__badge" data-sn-bell-count<?php echo $sn_unread ? '' : ' hidden'; ?>><?php echo (int) $sn_unread; ?></span>
					</button>
					<div class="sn-notif" id="sn-notif-panel" data-sn-notif hidden>
						<div class="sn-notif__head"><strong>Bildirimler</strong><button type="button" data-sn-notif-all>Tümünü okundu işaretle</button></div>
						<div class="sn-notif__list" data-sn-notif-list><p class="sn-notif__empty">Yükleniyor…</p></div>
					</div>
				</div>
				<a class="sn-header__account" href="<?php echo esc_url( function_exists( 'sn_page_url' ) ? sn_page_url( 'hesabim' ) : home_url( '/' ) ); ?>">Hesabım</a>
				<a class="sn-btn sn-btn--primary" href="<?php echo esc_url( function_exists( 'sn_page_url' ) ? sn_page_url( 'pt-randevu' ) : home_url( '/' ) ); ?>">Randevu Al</a>
			<?php else : ?>
				<a class="sn-header__account" href="<?php echo esc_url( function_exists( 'sn_page_url' ) ? sn_page_url( 'giris' ) : wp_login_url() ); ?>">Giriş</a>
				<a class="sn-btn sn-btn--primary" href="<?php echo esc_url( function_exists( 'sn_page_url' ) ? sn_page_url( 'kayit' ) : home_url( '/' ) ); ?>">Üye Ol</a>
			<?php endif; ?>

			<button type="button" class="sn-burger" data-sn-burger aria-expanded="false" aria-controls="sn-primary-nav" aria-label="Menüyü aç veya kapat">
				<span class="sn-burger__lines" aria-hidden="true"></span>
			</button>
		</div>
	</div>
</header>

<main id="sn-main" class="sn-main">
