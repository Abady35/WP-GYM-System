<?php
/**
 * Generic index / fallback archive.
 *
 * @package SPOR_NATION
 */

get_header();
?>
<header class="sn-archive-hero">
	<div class="sn-container">
		<nav class="sn-breadcrumb" aria-label="Sayfa yolu">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
			<span aria-hidden="true">/</span>
			<span aria-current="page">Yazılar</span>
		</nav>
		<h1><?php echo is_search() ? 'Arama sonuçları' : 'SPOR NATION Notları'; ?></h1>
		<p class="sn-archive-hero__lead">Antrenman, beslenme ve tesis yaşamına dair güncel içerikler.</p>
	</div>
</header>

<div class="sn-archive-body">
	<div class="sn-container">
		<?php if ( have_posts() ) : ?>
			<div class="sn-grid sn-grid--programs">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article <?php post_class( 'sn-card' ); ?>>
						<a class="sn-card__link" href="<?php the_permalink(); ?>">
							<span class="sn-card__media"><?php sn_media( get_the_ID(), 'sn-card', 'document' ); ?></span>
							<span class="sn-card__body">
								<span class="sn-card__kicker"><?php echo esc_html( get_the_date() ); ?></span>
								<span class="sn-card__title"><?php the_title(); ?></span>
								<span class="sn-card__text"><?php echo esc_html( sn_trim( get_the_excerpt() ) ); ?></span>
								<span class="sn-card__arrow" aria-hidden="true"><?php echo sn_icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							</span>
						</a>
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
			<p class="sn-muted">İçerik bulunamadı.</p>
		<?php endif; ?>
	</div>
</div>

<?php
get_footer();
