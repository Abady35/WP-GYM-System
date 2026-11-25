<?php
/**
 * SPOR NATION theme functions.
 *
 * All shared gym helpers live in the SPOR NATION Core plugin so the theme
 * and the booking engine use the same data. The theme only handles layout,
 * assets, menus and presentation helpers.
 *
 * @package SPOR_NATION
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SN_THEME_VERSION', '1.0.0' );

/**
 * Theme supports and menus.
 */
function sn_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 80,
			'width'       => 320,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	register_nav_menus(
		array(
			'primary' => 'Ana Menü',
			'footer'  => 'Alt Menü',
		)
	);

	add_image_size( 'sn-card', 900, 700, true );
	add_image_size( 'sn-wide', 1600, 900, true );
	add_image_size( 'sn-portrait', 700, 900, true );
}
add_action( 'after_setup_theme', 'sn_theme_setup' );

/**
 * Front-end assets.
 */
function sn_enqueue_assets() {
	$uri = get_template_directory_uri();

	wp_enqueue_style( 'sn-fonts', $uri . '/assets/css/fonts.css', array(), null );
	wp_enqueue_style( 'sn-main', $uri . '/assets/css/main.css', array( 'sn-fonts' ), SN_THEME_VERSION );
	wp_enqueue_style( 'sn-anatomy', $uri . '/assets/css/anatomy.css', array( 'sn-main' ), SN_THEME_VERSION );
	wp_enqueue_script( 'sn-main', $uri . '/assets/js/main.js', array(), SN_THEME_VERSION, true );
	wp_enqueue_script( 'sn-a11y', $uri . '/assets/js/accessibility.js', array( 'sn-main' ), SN_THEME_VERSION, true );
	if ( is_singular( 'sn_equipment' ) ) {
		wp_enqueue_script( 'sn-equipment-figure', $uri . '/assets/js/equipment-figure.js', array(), SN_THEME_VERSION, true );
	}

	wp_localize_script(
		'sn-main',
		'SN_THEME',
		array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'homeUrl'    => home_url( '/' ),
			'loginUrl'   => function_exists( 'sn_page_url' ) ? sn_page_url( 'giris' ) : wp_login_url(),
			'accountUrl' => function_exists( 'sn_page_url' ) ? sn_page_url( 'hesabim' ) : home_url( '/' ),
			'restUrl'    => esc_url_raw( rest_url() ),
			'restNonce'  => wp_create_nonce( 'wp_rest' ),
		)
	);

	if ( sn_needs_three() ) {
		wp_enqueue_script( 'sn-three', $uri . '/assets/js/three.min.js', array(), '128', true );
		wp_enqueue_script( 'sn-three-scene', $uri . '/assets/js/three-scene.js', array( 'sn-three' ), SN_THEME_VERSION, true );
		wp_localize_script(
			'sn-three-scene',
			'SN_3D',
			array(
				'equipment' => function_exists( 'sn_get_equipment_data' ) ? sn_get_equipment_data() : array(),
				'accent'    => '#c6ff3d',
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'sn_enqueue_assets' );

/**
 * Does this request render a 3D canvas?
 *
 * The Three.js bundle is only loaded where a scene actually exists so the rest
 * of the site stays light.
 *
 * @return bool
 */
function sn_needs_three() {
	if ( is_front_page() || is_post_type_archive( 'sn_equipment' ) || is_singular( 'sn_equipment' ) ) {
		return true;
	}

	if ( is_singular() ) {
		$post = get_post();
		if ( $post && ( has_shortcode( $post->post_content, 'sn_equipment_showcase' ) || has_shortcode( $post->post_content, 'sn_equipment_grid' ) ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Featured image URL, or an empty string when the post has none.
 *
 * @param int    $post_id Post ID.
 * @param string $size    Image size.
 * @return string
 */
function sn_featured_image_url( $post_id = 0, $size = 'sn-card' ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail_url( $post_id, $size );
	}
	return '';
}

/**
 * Render a media frame: image when available, styled placeholder otherwise.
 *
 * @param int    $post_id Post ID.
 * @param string $size    Image size.
 * @param string $icon    Placeholder icon key.
 * @param string $alt     Image alt text.
 */
function sn_media( $post_id = 0, $size = 'sn-card', $icon = 'dumbbell', $alt = '' ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$url     = sn_featured_image_url( $post_id, $size );

	if ( $url ) {
		$alt = $alt ? $alt : get_the_title( $post_id );
		printf( '<img src="%s" alt="%s" loading="lazy" decoding="async">', esc_url( $url ), esc_attr( $alt ) );
		return;
	}

	printf(
		'<span class="sn-media__placeholder" aria-hidden="true">%s</span>',
		function_exists( 'sn_icon' ) ? sn_icon( $icon ) : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
}

/**
 * Trim text without breaking HTML.
 *
 * @param string $text  Text.
 * @param int    $words Word limit.
 * @return string
 */
function sn_trim( $text, $words = 22 ) {
	$text = wp_strip_all_tags( (string) $text );
	return wp_trim_words( $text, $words, '…' );
}

/**
 * Query published content by post type and optional meta filter.
 *
 * @param string $post_type Post type.
 * @param int    $limit     Number of posts, -1 for all.
 * @param array  $args      Extra WP_Query args.
 * @return WP_Post[]
 */
function sn_query( $post_type, $limit = -1, $args = array() ) {
	$defaults = array(
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'no_found_rows'  => true,
	);

	return get_posts( array_merge( $defaults, $args ) );
}

/**
 * Read a post meta value with a default.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key without prefix, or with _sn_ prefix.
 * @param mixed  $default Default value.
 * @return mixed
 */
function sn_meta( $post_id, $key, $default = '' ) {
	if ( function_exists( 'sn_get_meta' ) ) {
		return sn_get_meta( $post_id, $key, $default );
	}
	$key = 0 === strpos( $key, '_sn_' ) ? $key : '_sn_' . $key;
	$val = get_post_meta( $post_id, $key, true );
	return '' === $val ? $default : $val;
}

/**
 * Is this a member-facing page that needs the plugin front-end styles?
 *
 * @return bool
 */
function sn_needs_frontend_assets() {
	return true;
}

/**
 * Add a consistent focus/JS class early.
 */
function sn_body_classes( $classes ) {
	$classes[] = 'sn-body';
	return $classes;
}
add_filter( 'body_class', 'sn_body_classes' );

/**
 * Small inline bootstrap: adds the js class and restores accessibility
 * preferences before first paint, so there is no flash of wrong theme.
 */
function sn_a11y_bootstrap() {
	?>
	<script>
	(function () {
		var root = document.documentElement;
		root.className += ' js';
		try {
			var size = window.localStorage.getItem('snTextSize');
			if (size === 'large') { root.classList.add('sn-text-large'); }
			if (size === 'xlarge') { root.classList.add('sn-text-xlarge'); }
			if (window.localStorage.getItem('snContrast') === '1') { root.classList.add('sn-contrast'); }
			if (window.localStorage.getItem('snStill') === '1') { root.classList.add('sn-still'); }
			if (window.localStorage.getItem('snReadable') === '1') { root.classList.add('sn-readable'); }
			if (window.localStorage.getItem('snUnderline') === '1') { root.classList.add('sn-underline'); }
			if (window.localStorage.getItem('snFocusMode') === '1') { root.classList.add('sn-focus-mode'); }
		} catch (e) {}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'sn_a11y_bootstrap', 1 );

/**
 * Remove the default "Category:" style archive prefixes where they leak in.
 */
function sn_archive_title( $title ) {
	if ( is_post_type_archive() ) {
		$title = post_type_archive_title( '', false );
	}
	return $title;
}
add_filter( 'get_the_archive_title', 'sn_archive_title' );

/**
 * Use the theme's own excerpt length.
 */
function sn_excerpt_length() {
	return 28;
}
add_filter( 'excerpt_length', 'sn_excerpt_length' );

/**
 * Load the small inline SVG icon set in the editor as well.
 */
function sn_editor_assets() {
	wp_enqueue_style( 'sn-editor', get_template_directory_uri() . '/assets/css/editor.css', array(), SN_THEME_VERSION );
}
add_action( 'enqueue_block_editor_assets', 'sn_editor_assets' );
