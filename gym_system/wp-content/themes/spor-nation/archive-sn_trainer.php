<?php
/**
 * Trainer archive.
 *
 * @package SPOR_NATION
 */

get_header();

$sn_count = (int) wp_count_posts( 'sn_trainer' )->publish;
?>
<header class="sn-archive-hero">
	<div class="sn-container">
		<nav class="sn-breadcrumb" aria-label="Sayfa yolu">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
			<span aria-hidden="true">/</span>
			<span aria-current="page">Eğitmenler</span>
		</nav>
		<p class="sn-eyebrow">EKİP</p>
		<h1>Eğitmenler</h1>
		<p class="sn-archive-hero__lead">
			<?php echo esc_html( $sn_count ); ?> uzman eğitmen; kuvvet, kondisyon, mobilite ve rehabilitasyon alanlarında
			hedefine uygun programı birlikte kurar.
		</p>
	</div>
</header>

<div class="sn-archive-body">
	<div class="sn-container">
		<?php if ( have_posts() ) : ?>
			<div class="sn-grid sn-grid--trainers sn-reveal">
				<?php
				while ( have_posts() ) :
					the_post();
					echo sn_card_trainer( get_post() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
				<p class="sn-lead">Henüz eğitmen eklenmedi.</p>
				<p class="sn-muted">Eğitmenler WordPress panelinden <strong>Eğitmenler → Yeni Ekle</strong> ile eklenir.</p>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
