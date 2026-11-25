<?php
/**
 * Customizer: brand, contact, hero and footer settings.
 *
 * Everything is stored as a normal option (sn_*) so the theme and the plugin
 * read the same values through sn_setting().
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Customizer controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function sn_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'sn_panel',
		array(
			'title'       => 'SPOR NATION',
			'description' => 'Marka, iletişim, ana sayfa ve alt bilgi ayarları.',
			'priority'    => 5,
		)
	);

	$sections = array(
		'sn_identity' => array( 'title' => 'İletişim ve Çalışma Saatleri', 'priority' => 10 ),
		'sn_social'   => array( 'title' => 'Sosyal Medya', 'priority' => 20 ),
		'sn_hero'     => array( 'title' => 'Ana Sayfa Hero', 'priority' => 30 ),
		'sn_footer'   => array( 'title' => 'Duyuru ve Alt Bilgi', 'priority' => 40 ),
	);
	foreach ( $sections as $id => $args ) {
		$wp_customize->add_section( $id, array_merge( $args, array( 'panel' => 'sn_panel' ) ) );
	}

	$fields = array(
		'sn_identity' => array(
			'phone'         => array( 'label' => 'Telefon', 'type' => 'text', 'sanitize' => 'sanitize_text_field' ),
			'email'         => array( 'label' => 'E-posta', 'type' => 'text', 'sanitize' => 'sanitize_email' ),
			'address'       => array( 'label' => 'Adres', 'type' => 'textarea', 'sanitize' => 'sanitize_textarea_field' ),
			'hours_weekday' => array( 'label' => 'Hafta içi saatleri', 'type' => 'text', 'sanitize' => 'sanitize_text_field' ),
			'hours_weekend' => array( 'label' => 'Hafta sonu saatleri', 'type' => 'text', 'sanitize' => 'sanitize_text_field' ),
		),
		'sn_social'   => array(
			'instagram' => array( 'label' => 'Instagram URL', 'type' => 'url', 'sanitize' => 'esc_url_raw' ),
			'youtube'   => array( 'label' => 'YouTube URL', 'type' => 'url', 'sanitize' => 'esc_url_raw' ),
			'facebook'  => array( 'label' => 'Facebook URL', 'type' => 'url', 'sanitize' => 'esc_url_raw' ),
		),
		'sn_hero'     => array(
			'hero_kicker'    => array( 'label' => 'Üst etiket', 'type' => 'text', 'sanitize' => 'sanitize_text_field', 'default' => 'KADIKÖY • İSTANBUL' ),
			'hero_title'     => array( 'label' => 'Başlık', 'type' => 'text', 'sanitize' => 'sanitize_text_field', 'default' => 'GÜCÜNÜ KEŞFET' ),
			'hero_subtitle'  => array( 'label' => 'Alt metin', 'type' => 'textarea', 'sanitize' => 'sanitize_textarea_field', 'default' => 'Dünya standartlarında ekipman, uzman eğitmenler ve sana özel programlarla sınırlarını yeniden çiz.' ),
			'hero_cta1_text' => array( 'label' => '1. buton metni', 'type' => 'text', 'sanitize' => 'sanitize_text_field', 'default' => 'ÜYELİK PAKETLERİ' ),
			'hero_cta1_url'  => array( 'label' => '1. buton bağlantısı', 'type' => 'url', 'sanitize' => 'esc_url_raw', 'default' => sn_page_url( 'uyelik' ) ),
			'hero_cta2_text' => array( 'label' => '2. buton metni', 'type' => 'text', 'sanitize' => 'sanitize_text_field', 'default' => 'EKİPMANI KEŞFET' ),
			'hero_cta2_url'  => array( 'label' => '2. buton bağlantısı', 'type' => 'text', 'sanitize' => 'sanitize_text_field', 'default' => '#ekipman' ),
		),
		'sn_footer'   => array(
			'announcement' => array( 'label' => 'Üst duyuru şeridi (boş bırakırsanız gizlenir)', 'type' => 'textarea', 'sanitize' => 'sanitize_textarea_field' ),
			'footer_text'  => array( 'label' => 'Alt bilgi açıklaması', 'type' => 'textarea', 'sanitize' => 'sanitize_textarea_field' ),
		),
	);

	foreach ( $fields as $section => $items ) {
		foreach ( $items as $key => $args ) {
			$default = isset( $args['default'] ) ? $args['default'] : sn_setting( $key );
			$wp_customize->add_setting(
				'sn_' . $key,
				array(
					'type'              => 'option',
					'default'           => $default,
					'sanitize_callback' => $args['sanitize'],
					'transport'         => 'refresh',
				)
			);
			$wp_customize->add_control(
				'sn_' . $key,
				array(
					'label'   => $args['label'],
					'section' => $section,
					'type'    => 'textarea' === $args['type'] ? 'textarea' : $args['type'],
				)
			);
		}
	}
}
add_action( 'customize_register', 'sn_customize_register' );
