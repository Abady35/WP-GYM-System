<?php
/**
 * Custom post types for gym content.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register all SPOR NATION post types.
 */
function sn_register_post_types() {
	$common = array(
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'map_meta_cap'       => true,
		'has_archive'        => true,
		'rewrite'            => array( 'with_front' => false ),
		'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
		'menu_position'      => 25,
	);

	register_post_type(
		'sn_trainer',
		array_merge(
			$common,
			array(
				'labels'       => sn_cpt_labels( 'Eğitmen', 'Eğitmenler' ),
				'menu_icon'    => 'dashicons-groups',
				'rewrite'      => array( 'slug' => 'egitmenler', 'with_front' => false ),
				'has_archive'  => 'egitmenler',
				'show_in_rest' => true,
			)
		)
	);

	register_post_type(
		'sn_program',
		array_merge(
			$common,
			array(
				'labels'      => sn_cpt_labels( 'Program', 'Programlar' ),
				'menu_icon'   => 'dashicons-clipboard',
				'rewrite'     => array( 'slug' => 'programlar', 'with_front' => false ),
				'has_archive' => 'programlar',
			)
		)
	);

	register_post_type(
		'sn_package',
		array_merge(
			$common,
			array(
				'labels'      => sn_cpt_labels( 'Paket', 'Paketler' ),
				'menu_icon'   => 'dashicons-tickets-alt',
				'rewrite'     => array( 'slug' => 'paketler', 'with_front' => false ),
				'has_archive' => false,
			)
		)
	);

	register_post_type(
		'sn_hall',
		array_merge(
			$common,
			array(
				'labels'      => sn_cpt_labels( 'Salon', 'Salonlar' ),
				'menu_icon'   => 'dashicons-building',
				'rewrite'     => array( 'slug' => 'salonlar', 'with_front' => false ),
				'has_archive' => 'salonlar',
			)
		)
	);

	register_post_type(
		'sn_equipment',
		array_merge(
			$common,
			array(
				'labels'      => sn_cpt_labels( 'Ekipman', 'Ekipmanlar' ),
				'menu_icon'   => 'dashicons-hammer',
				'rewrite'     => array( 'slug' => 'ekipmanlar', 'with_front' => false ),
				'has_archive' => 'ekipmanlar',
			)
		)
	);

	register_post_type(
		'sn_amenity',
		array_merge(
			$common,
			array(
				'labels'      => sn_cpt_labels( 'Olanak', 'Olanaklar' ),
				'menu_icon'   => 'dashicons-star-filled',
				'rewrite'     => array( 'slug' => 'olanaklar', 'with_front' => false ),
				'has_archive' => false,
			)
		)
	);

	register_taxonomy(
		'sn_focus',
		array( 'sn_program', 'sn_trainer' ),
		array(
			'labels'            => array(
				'name'          => 'Odak Alanları',
				'singular_name' => 'Odak Alanı',
				'add_new_item'  => 'Yeni Odak Alanı Ekle',
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'odak', 'with_front' => false ),
		)
	);
}
add_action( 'init', 'sn_register_post_types', 5 );

/**
 * Build Turkish CPT labels.
 *
 * @param string $single Singular name.
 * @param string $plural Plural name.
 * @return array
 */
function sn_cpt_labels( $single, $plural ) {
	return array(
		'name'               => $plural,
		'singular_name'      => $single,
		'menu_name'          => $plural,
		'name_admin_bar'     => $single,
		'add_new'            => 'Yeni Ekle',
		'add_new_item'       => 'Yeni ' . $single . ' Ekle',
		'new_item'           => 'Yeni ' . $single,
		'edit_item'          => $single . ' Düzenle',
		'view_item'          => $single . ' Görüntüle',
		'view_items'         => $plural . ' Görüntüle',
		'all_items'          => 'Tüm ' . $plural,
		'search_items'       => $plural . ' Ara',
		'not_found'          => 'Kayıt bulunamadı.',
		'not_found_in_trash' => 'Çöp kutusunda kayıt yok.',
		'featured_image'     => 'Kapak Görseli',
		'set_featured_image' => 'Kapak görseli seç',
		'remove_featured_image' => 'Kapak görselini kaldır',
		'use_featured_image' => 'Kapak görseli olarak kullan',
		'archives'           => $plural . ' Arşivi',
	);
}

/**
 * Useful admin columns.
 *
 * @param array  $columns Existing columns.
 * @param string $post_type Post type.
 * @return array
 */
function sn_admin_columns( $columns, $post_type ) {
	switch ( $post_type ) {
		case 'sn_trainer':
			$columns['sn_role']     = 'Uzmanlık';
			$columns['sn_schedule'] = 'Uygunluk';
			break;
		case 'sn_program':
			$columns['sn_type']  = 'Tür';
			$columns['sn_price'] = 'Ücret';
			break;
		case 'sn_package':
			$columns['sn_sessions'] = 'Seans';
			$columns['sn_price']    = 'Ücret';
			break;
		case 'sn_hall':
			$columns['sn_sport'] = 'Spor';
			$columns['sn_price'] = 'Saatlik';
			break;
		case 'sn_equipment':
			$columns['sn_model'] = '3D Model';
			break;
	}
	return $columns;
}
add_filter( 'manage_posts_columns', 'sn_admin_columns', 10, 2 );

/**
 * Print custom column values.
 *
 * @param string $column Column.
 * @param int    $post_id Post ID.
 */
function sn_admin_column_value( $column, $post_id ) {
	switch ( $column ) {
		case 'sn_role':
			echo esc_html( sn_get_meta( $post_id, 'role', sn_get_meta( $post_id, 'expertise', '—' ) ) );
			break;
		case 'sn_schedule':
			$week = sn_trainer_week( $post_id );
			echo esc_html( $week ? count( $week ) . ' gün tanımlı' : 'Tanımsız' );
			break;
		case 'sn_type':
			echo esc_html( sn_program_type_label( $post_id ) );
			break;
		case 'sn_sessions':
			echo esc_html( sn_package_sessions( $post_id ) . ' seans' );
			break;
		case 'sn_price':
			echo esc_html( sn_format_price( sn_get_meta( $post_id, 'price', 0 ) ) );
			break;
		case 'sn_sport':
			echo esc_html( sn_get_meta( $post_id, 'sport', '—' ) );
			break;
		case 'sn_model':
			$models = sn_equipment_models();
			$model  = sn_get_meta( $post_id, 'model', 'dumbbell' );
			echo esc_html( isset( $models[ $model ] ) ? $models[ $model ] : $model );
			break;
	}
}
add_action( 'manage_posts_custom_column', 'sn_admin_column_value', 10, 2 );
