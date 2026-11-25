<?php
/**
 * Plugin Name:       SPOR NATION Core
 * Plugin URI:        https://spornation.local
 * Description:       Gym and sports complex engine for SPOR NATION: trainers, programs, packages, halls, equipment, members and bookings. All content is editable from the WordPress admin.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            SPOR NATION
 * License:           GPL-2.0-or-later
 * Text Domain:       spor-nation
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SN_CORE_VERSION', '1.0.0' );
define( 'SN_CORE_FILE', __FILE__ );
define( 'SN_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'SN_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once SN_CORE_DIR . 'includes/helpers.php';
require_once SN_CORE_DIR . 'includes/cards.php';
require_once SN_CORE_DIR . 'includes/post-types.php';
require_once SN_CORE_DIR . 'includes/availability.php';
require_once SN_CORE_DIR . 'includes/meta-boxes.php';
require_once SN_CORE_DIR . 'includes/customizer.php';
require_once SN_CORE_DIR . 'includes/bookings.php';
require_once SN_CORE_DIR . 'includes/member.php';
require_once SN_CORE_DIR . 'includes/shortcodes.php';
require_once SN_CORE_DIR . 'includes/equipment-figure.php';
require_once SN_CORE_DIR . 'includes/facility.php';
require_once SN_CORE_DIR . 'includes/program-instrument.php';
require_once SN_CORE_DIR . 'includes/admin.php';
require_once SN_CORE_DIR . 'includes/notifications.php';
require_once SN_CORE_DIR . 'includes/contact.php';
require_once SN_CORE_DIR . 'includes/memberships.php';
require_once SN_CORE_DIR . 'includes/rest-meta.php';
require_once SN_CORE_DIR . 'includes/setup.php';

/**
 * Create the member role.
 */
function sn_core_add_role() {
	if ( ! get_role( 'sn_member' ) ) {
		add_role(
			'sn_member',
			'SPOR NATION Üyesi',
			array( 'read' => true )
		);
	}
}

/**
 * Guarantee the member role exists on every request, not just on activation.
 */
add_action( 'init', 'sn_core_add_role', 1 );

/**
 * Explicitly grant full content and user management capabilities to administrators.
 * CPTs use WordPress' core post capabilities, so these are the caps that govern
 * create / read / update / delete for every custom post type on the site.
 *
 * @return void
 */
function sn_core_grant_admin_caps() {
	$admin = get_role( 'administrator' );
	if ( ! $admin ) {
		return;
	}
	$caps = array(
		'read', 'edit_posts', 'edit_others_posts', 'publish_posts', 'delete_posts',
		'delete_others_posts', 'read_private_posts', 'edit_published_posts', 'delete_published_posts',
		'edit_pages', 'edit_others_pages', 'publish_pages', 'delete_pages',
		'delete_others_pages', 'read_private_pages', 'edit_published_pages', 'delete_published_pages',
		'manage_options', 'edit_users', 'delete_users', 'create_users', 'list_users', 'promote_users',
		'manage_sn',
	);
	foreach ( $caps as $cap ) {
		if ( ! $admin->has_cap( $cap ) ) {
			$admin->add_cap( $cap );
		}
	}
}
add_action( 'init', 'sn_core_grant_admin_caps', 21 );

/**
 * Plugin activation.
 */
function sn_core_activate() {
	sn_core_add_role();
	sn_core_grant_admin_caps();
	sn_create_tables();
	sn_register_post_types();
	sn_schedule_membership_reminders();
	if ( ! get_option( 'sn_open_hour' ) ) {
		sn_install_default_options();
	}
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'sn_core_activate' );

/**
 * Plugin deactivation.
 */
function sn_core_deactivate() {
	sn_unschedule_membership_reminders();
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'sn_core_deactivate' );

/**
 * Load translated strings.
 */
function sn_core_load_textdomain() {
	load_plugin_textdomain( 'spor-nation', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'sn_core_load_textdomain' );

/**
 * Make sure tables and the member role exist even if the plugin folder is
 * copied in after activation (the usual local-development path).
 */
function sn_core_maybe_upgrade() {
	if ( get_option( 'sn_core_db_version' ) !== SN_CORE_VERSION ) {
		sn_core_add_role();
		sn_core_grant_admin_caps();
		sn_create_tables();
		sn_schedule_membership_reminders();
		if ( ! get_option( 'sn_open_hour' ) ) {
			sn_install_default_options();
		}
		update_option( 'sn_core_db_version', SN_CORE_VERSION );
	}
}
add_action( 'init', 'sn_core_maybe_upgrade', 20 );

/**
 * Default plugin options.
 */
function sn_install_default_options() {
	$defaults = array(
		'sn_open_hour'      => 8,
		'sn_close_hour'     => 22,
		'sn_slot_minutes'   => 60,
		'sn_book_days'      => 30,
		'sn_referee_fee'    => 150,
		'sn_phone'          => '+90 212 555 34 34',
		'sn_email'          => 'info@spornation.com',
		'sn_address'        => 'Bağdat Caddesi No: 120, Kadıköy / İstanbul',
		'sn_hours_weekday'  => '06:00 – 23:00',
		'sn_hours_weekend'  => '08:00 – 22:00',
		'sn_instagram'      => 'https://instagram.com/spornation',
		'sn_youtube'        => 'https://youtube.com/@spornation',
		'sn_facebook'       => 'https://facebook.com/spornation',
		'sn_announcement'   => 'Yeni sezon üyeliklerinde ilk ay %20 indirim. SPOR NATION’a katıl.',
	);
	foreach ( $defaults as $key => $value ) {
		if ( false === get_option( $key, false ) ) {
			update_option( $key, $value );
		}
	}
}
