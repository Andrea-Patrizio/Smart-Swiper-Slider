<?php
/**
 * Main Plugin Class
 */

class sss {

	private $database;
	private $admin;
	private $frontend;
	private $settings;

	public function init() {
		// Initialize database functionality first
		$this->database = new Swiper_Slider_Database();
		$this->database->init();
		
		// Initialize admin functionality
		$this->admin = new Swiper_Slider_Admin();
		$this->admin->init();

		// Initialize settings functionality
		$this->settings = new Swiper_Slider_Settings();
		$this->settings->init();

		// Initialize frontend functionality
		$this->frontend = new Swiper_Slider_Frontend();
		$this->frontend->init();

		// Load text domain for translations
		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	public function load_textdomain() {
		load_plugin_textdomain(
			'sss',
			false,
			dirname( plugin_basename( SSS_PLUGIN_DIR ) ) . '/languages'
		);
	}
}

