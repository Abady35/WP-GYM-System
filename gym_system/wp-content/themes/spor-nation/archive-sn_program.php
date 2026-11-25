<?php
/**
 * Program archive.
 *
 * @package SPOR_NATION
 */

get_header();

$sn_count = (int) wp_count_posts( 'sn_program' )->publish;
?>
<header class="sn-archive-hero">
	<div class="sn-container">
		<nav class="sn-breadcrumb" aria-label="Sayfa yolu">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
			<span aria-hidden="true">/</span>
			<span aria-current="page">Programlar</span>
		</nav>
		<p class="sn-eyebrow">PROGRAMLAR</p>
		<h1>Antrenman programları</h1>
		<p class="sn-archive-hero__lead">
			<?php echo esc_html( $sn_count ); ?> bilimsel temelli program: bireysel kuvvet, grup enerjisi, mobilite ve
			performans. Seviyene uygun olanı seç, eğitmeninle birlikte ilerle.
		</p>
	</div>
</header>

<div class="sn-archive-body">
	<div class="sn-container">
		<?php if ( have_posts() ) : ?>
			<div class="sn-grid sn-grid--programs sn-reveal">
				<?php
				while ( have_posts() ) :
					the_post();
					echo sn_card_program( get_post() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
				<p class="sn-lead">Henüz program eklenmedi.</p>
				<p class="sn-muted">Programlar WordPress panelinden <strong>Programlar → Yeni Ekle</strong> ile eklenir.</p>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
