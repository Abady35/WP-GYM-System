<?php
/**
 * Anatomy equipment figure shortcode.
 *
 * Renders a standalone, detailed isometric SVG figure built with the Anatomy
 * kit. The SVG needs no WebGL and no JavaScript, so it works everywhere the
 * existing Three.js canvas had a fallback.
 *
 * @package SporNationCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a detailed equipment figure.
 *
 * Usage: [sn_equipment_figure model="barbell"]
 *        [sn_equipment_figure id="123"]
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function sn_equipment_figure_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'    => 0,
			'model' => '',
		),
		$atts,
		'sn_equipment_figure'
	);

	$model = sanitize_key( $atts['model'] );
	$id    = absint( $atts['id'] );

	if ( ! $model && $id ) {
		$stored = sn_get_meta( $id, 'model', '' );
		$model  = $stored ? sanitize_key( $stored ) : '';
	}

	// Only figures that have actually been built and exported are renderable.
	$available = array( 'barbell', 'dumbbell', 'kettlebell', 'treadmill', 'ball', 'bench', 'rack', 'rower' );
	if ( ! in_array( $model, $available, true ) ) {
		return '';
	}

	$file = get_template_directory() . '/assets/svg/equipment-' . $model . '.svg';
	if ( ! is_readable( $file ) ) {
		return '';
	}

	$svg = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( false === $svg ) {
		return '';
	}

	// Strip an XML declaration if a tool ever adds one; it is invalid inline.
	$svg = preg_replace( '/^\s*<\?xml[^>]*\?>/', '', $svg );

	return '<div class="sn-equipment-figure" data-model="' . esc_attr( $model ) . '">' . $svg . '</div>';
}
add_shortcode( 'sn_equipment_figure', 'sn_equipment_figure_shortcode' );

/**
 * The 118-part Hero barbell used behind the homepage headline.
 *
 * @return string
 */
function sn_hero_figure_shortcode() {
	$file = get_template_directory() . '/assets/svg/hero-barbell.svg';
	if ( ! is_readable( $file ) ) {
		return '';
	}
	$svg = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( false === $svg ) {
		return '';
	}
	return '<div class="sn-hero__figure" aria-hidden="true">' . preg_replace( '/^\s*<\?xml[^>]*\?>/', '', $svg ) . '</div>';
}
add_shortcode( 'sn_hero_figure', 'sn_hero_figure_shortcode' );

/**
 * Shared assets and data for the 3D equipment viewers.
 */
function sn_equipment_3d_assets() {
	wp_enqueue_script( 'sn-three', get_template_directory_uri() . '/assets/js/three.min.js', array(), '128', true );
	wp_enqueue_script(
		'sn-equipment-materials',
		get_template_directory_uri() . '/assets/js/equipment-materials.js',
		array( 'sn-three' ),
		SN_CORE_VERSION,
		true
	);
	wp_enqueue_script(
		'sn-equipment-3d',
		get_template_directory_uri() . '/assets/js/equipment-3d.js',
		array( 'sn-three', 'sn-equipment-materials' ),
		SN_CORE_VERSION,
		true
	);

	$raw   = function_exists( 'sn_get_equipment_data' ) ? sn_get_equipment_data() : array();
	$items = array();
	$order = array();
	foreach ( (array) $raw as $item ) {
		$model = isset( $item['model'] ) ? sanitize_key( $item['model'] ) : '';
		if ( ! $model ) {
			continue;
		}
		$items[ $model ] = array(
			'name'        => isset( $item['name'] ) ? $item['name'] : '',
			'description' => isset( $item['description'] ) ? $item['description'] : '',
			'specs'       => isset( $item['specs'] ) ? $item['specs'] : '',
		);
		$order[] = $model;
	}
	if ( ! $items ) {
		$items = array( 'barbell' => array( 'name' => 'Olympic barbell', 'description' => '', 'specs' => '20 kg · 300 kg' ) );
		$order = array( 'barbell' );
	}
	wp_localize_script( 'sn-three', 'SN_EQUIP3D', array( 'items' => $items, 'order' => $order ) );
}

/**
 * Showcase: interactive 3D viewer with equipment tabs and live spec readout.
 *
 * @return string
 */
function sn_equipment_3d_shortcode() {
	sn_equipment_3d_assets();
	$raw   = function_exists( 'sn_get_equipment_data' ) ? sn_get_equipment_data() : array();
	$first = isset( $raw[0] ) ? $raw[0] : array();
	$name  = isset( $first['name'] ) ? $first['name'] : 'Olympic barbell';
	$desc  = isset( $first['description'] ) ? $first['description'] : '';
	$specs = isset( $first['specs'] ) ? $first['specs'] : '';

	ob_start();
	?>
	<div class="sn-equip-showcase">
		<div class="sn-equip-viewer" data-equip-showcase>
			<canvas role="img" aria-label="Etkileşimli üç boyutlu ekipman modeli. Sürükleyerek döndürün, tekerlekle yakınlaştırın."></canvas>
			<p class="sn-equip-loading" data-equip-loading>3B model yükleniyor…</p>
		</div>
		<div class="sn-equip-info">
			<p class="sn-eyebrow">3B EKİPMAN İNCELEME</p>
			<h3 data-equip-name><?php echo esc_html( $name ); ?></h3>
			<p class="sn-equip-desc" data-equip-desc><?php echo esc_html( $desc ); ?></p>
			<p class="sn-equip-specs" data-equip-specs><?php echo esc_html( $specs ); ?></p>
			<div class="sn-equip-tabs" role="tablist" aria-label="Ekipman seçimi">
				<?php foreach ( (array) $raw as $i => $item ) : ?>
					<?php $model = isset( $item['model'] ) ? sanitize_key( $item['model'] ) : ''; ?>
					<button type="button" role="tab" data-equip-tab="<?php echo esc_attr( $model ); ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>">
						<?php echo esc_html( isset( $item['name'] ) ? $item['name'] : $model ); ?>
					</button>
				<?php endforeach; ?>
			</div>
			<p class="sn-equip-hint">Sürükle · Döndür · Yakınlaştır · Ok tuşları</p>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sn_equipment_3d', 'sn_equipment_3d_shortcode' );
