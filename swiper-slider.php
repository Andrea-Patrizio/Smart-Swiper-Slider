<?php
/**
 * Plugin Name: Smart Swiper Slider
 * Plugin URI: https://andpatella.it
 * Description: Create beautiful image sliders using Swiper JS slider library and GLightbox JS library
 * Version: 1.0.0
 * Author: Andrea
 * Author URI: https://andpatella.it
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: sss
 * Domain Path: /languages
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'SSS_VERSION', '1.0.0' );
define( 'SSS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SSS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Include plugin files
require_once SSS_PLUGIN_DIR . 'includes/class-database.php';
require_once SSS_PLUGIN_DIR . 'includes/class-swiper-slider.php';
require_once SSS_PLUGIN_DIR . 'includes/class-admin.php';
require_once SSS_PLUGIN_DIR . 'includes/class-settings.php';
require_once SSS_PLUGIN_DIR . 'includes/class-frontend.php';

// Initialize the plugin
function sss_init() {
	$sss = new sss();
	$sss->init();
}
add_action( 'plugins_loaded', 'sss_init' );

// Activation and deactivation hooks
register_activation_hook( __FILE__, 'sss_activate' );
register_deactivation_hook( __FILE__, 'sss_deactivate' );

function sss_activate() {
	// Create custom tables
	$db = new Swiper_Slider_Database();
	$db->create_tables();

	// Create custom post type and flush rewrite rules
	$admin = new Swiper_Slider_Admin();
	$admin->register_post_type();
	flush_rewrite_rules();
}

function sss_deactivate() {
	flush_rewrite_rules();

	// Check if delete tables option is enabled
	$delete_tables = Swiper_Slider_Database::get_option( 'sss_delete_tables_on_uninstall', false );
	if ( $delete_tables ) {
		$db = new Swiper_Slider_Database();
		$db->drop_tables();
	}
}

