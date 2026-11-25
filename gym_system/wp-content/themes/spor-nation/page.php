<?php
/**
 * Default page template.
 *
 * @package SPOR_NATION
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<header class="sn-page-hero">
		<div class="sn-container">
			<nav class="sn-breadcrumb" aria-label="Sayfa yolu">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Ana Sayfa</a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php the_title(); ?></span>
			</nav>
			<h1 class="sn-page-hero__title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="sn-page-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>
	</header>

	<div class="sn-page-body">
		<div class="sn-container sn-container--narrow">
			<article <?php post_class( 'sn-entry' ); ?>>
				<?php the_content(); ?>
			</article>
			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>
	</div>
	<?php
endwhile;

get_footer();
