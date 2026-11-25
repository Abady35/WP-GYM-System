<?php
/**
 * 404 template.
 *
 * @package SPOR_NATION
 */

get_header();
?>
<section class="sn-404">
	<div class="sn-container">
		<p class="sn-404__code" aria-hidden="true">404</p>
		<h1>Bu sayfa salonu terk etmiş.</h1>
		<p class="sn-lead" style="margin-inline:auto;">Aradığın sayfayı bulamadık. Ana sayfaya dönüp programlara, eğitmenlere veya salonlara göz atabilirsin.</p>
		<p class="sn-panel__actions">
			<a class="sn-btn sn-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
			<?php if ( get_post_type_archive_link( 'sn_program' ) ) : ?>
				<a class="sn-btn sn-btn--ghost" href="<?php echo esc_url( get_post_type_archive_link( 'sn_program' ) ); ?>">Programlar</a>
			<?php endif; ?>
		</p>
	</div>
</section>
<?php
get_footer();
