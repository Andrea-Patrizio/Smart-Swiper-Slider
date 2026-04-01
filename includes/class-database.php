<?php
/**
 * Database Class - Handles custom tables for the Smart Swiper Slider plugin
 */

class Swiper_Slider_Database {

	public function init() {
		add_action( 'plugin_activated', array( $this, 'create_tables' ) );
		
		// Also ensure tables are created on first admin load (fallback)
		add_action( 'admin_init', array( $this, 'ensure_tables_exist' ) );
	}

	/**
	 * Ensure tables exist on admin init (fallback for activation hook)
	 */
	public function ensure_tables_exist() {
		global $wpdb;
		$prefix = $wpdb->prefix . 'sss_';
		
		// Check if either table is missing
		$galleries_table = $prefix . 'galleries';
		$settings_table = $prefix . 'options';
		
		$galleries_exists = $wpdb->get_var( "SHOW TABLES LIKE '$galleries_table'" ) === $galleries_table;
		$settings_exists = $wpdb->get_var( "SHOW TABLES LIKE '$settings_table'" ) === $settings_table;
		
		// If either table is missing, create both
		if ( ! $galleries_exists || ! $settings_exists ) {
			error_log( '[Smart Swiper Slider] Creating missing tables. Galleries exists: ' . ( $galleries_exists ? 'yes' : 'no' ) . ', Settings exists: ' . ( $settings_exists ? 'yes' : 'no' ) );
			$this->create_tables();
		}
	}

	public function create_tables() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$prefix          = $wpdb->prefix . 'sss_';

		error_log( '[Smart Swiper Slider] create_tables() called' );

		// Create galleries table
		$galleries_table = $prefix . 'galleries';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$galleries_table'" ) !== $galleries_table ) {
			error_log( '[Smart Swiper Slider] Creating galleries table: ' . $galleries_table );
			$sql = "CREATE TABLE $galleries_table (
				id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
				post_id BIGINT UNSIGNED NOT NULL,
				settings LONGTEXT NOT NULL,
				images LONGTEXT NOT NULL,
				created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				KEY post_id (post_id)
			) $charset_collate;";

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( $sql );
		} else {
			error_log( '[Smart Swiper Slider] Galleries table already exists: ' . $galleries_table );
		}

		// Create settings table
		$settings_table = $prefix . 'options';
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$settings_table'" ) !== $settings_table ) {
			error_log( '[Smart Swiper Slider] Creating settings table: ' . $settings_table );
			$sql = "CREATE TABLE $settings_table (
				id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
				option_name VARCHAR(191) NOT NULL UNIQUE,
				option_value LONGTEXT NOT NULL,
				autoload VARCHAR(20) DEFAULT 'yes',
				created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
				updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
			) $charset_collate;";

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( $sql );
		} else {
			error_log( '[Smart Swiper Slider] Settings table already exists: ' . $settings_table );
		}
	}

	public function drop_tables() {
		global $wpdb;
		$prefix = $wpdb->prefix . 'sss_';

		$galleries_table = $prefix . 'galleries';
		$settings_table  = $prefix . 'options';

		$wpdb->query( "DROP TABLE IF EXISTS $galleries_table" );
		$wpdb->query( "DROP TABLE IF EXISTS $settings_table" );
	}

	public static function get_gallery( $post_id ) {
		global $wpdb;
		$prefix = $wpdb->prefix . 'sss_';
		$table  = $prefix . 'galleries';

		$result = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE post_id = %d", $post_id ), ARRAY_A );

		if ( $result ) {
			$result['settings'] = json_decode( $result['settings'], true );
			$result['images']   = json_decode( $result['images'], true );
		}

		return $result;
	}

	public static function save_gallery( $post_id, $images, $settings ) {
		global $wpdb;
		$prefix = $wpdb->prefix . 'sss_';
		$table  = $prefix . 'galleries';

		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE post_id = %d", $post_id ) );

		$data = array(
			'post_id'  => $post_id,
			'images'   => wp_json_encode( $images ),
			'settings' => wp_json_encode( $settings ),
		);

		if ( $existing ) {
			$wpdb->update( $table, $data, array( 'post_id' => $post_id ) );
		} else {
			$wpdb->insert( $table, $data );
		}
	}

	public static function delete_gallery( $post_id ) {
		global $wpdb;
		$prefix = $wpdb->prefix . 'sss_';
		$table  = $prefix . 'galleries';

		$wpdb->delete( $table, array( 'post_id' => $post_id ) );
	}

	public static function get_option( $option_name, $default = false ) {
		global $wpdb;
		$prefix = $wpdb->prefix . 'sss_';
		$table  = $prefix . 'options';

		// Check if table exists first
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) !== $table ) {
			return $default;
		}

		$result = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM $table WHERE option_name = %s", $option_name ) );

		if ( $result !== null ) {
			return maybe_unserialize( $result );
		}

		return $default;
	}

	public static function update_option( $option_name, $option_value ) {
		global $wpdb;
		$prefix = $wpdb->prefix . 'sss_';
		$table  = $prefix . 'options';

		// Check if table exists first
		if ( $wpdb->get_var( "SHOW TABLES LIKE '$table'" ) !== $table ) {
			return false;
		}

		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE option_name = %s", $option_name ) );

		$data = array(
			'option_name'  => $option_name,
			'option_value' => maybe_serialize( $option_value ),
			'autoload'     => 'yes',
		);

		if ( $existing ) {
			$wpdb->update( $table, $data, array( 'option_name' => $option_name ), array( '%s', '%s', '%s' ), array( '%s' ) );
		} else {
			$wpdb->insert( $table, $data, array( '%s', '%s', '%s' ) );
		}

		return true;
	}

	public static function delete_option( $option_name ) {
		global $wpdb;
		$prefix = $wpdb->prefix . 'sss_';
		$table  = $prefix . 'options';

		$wpdb->delete( $table, array( 'option_name' => $option_name ) );
	}
}

