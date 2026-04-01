<?php
/**
 * Settings Class - Handles plugin settings page
 */

class Swiper_Slider_Settings {

	public function init() {
		add_action( 'admin_menu', array( $this, 'add_settings_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts_alt' ) );
		
		// Hook into form submission to save settings to custom database
		add_action( 'wp_loaded', array( $this, 'handle_settings_save' ) );
		
		// Add admin notice for saved settings
		add_action( 'admin_notices', array( $this, 'show_saved_notice' ) );
	}
	
	/**
	 * Show admin notice when settings are saved
	 */
	public function show_saved_notice() {
		if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'sss-settings' ) {
			return;
		}

		if ( ! isset( $_GET['message'] ) || $_GET['message'] !== 'saved' ) {
			return;
		}

		?>
		<div class="notice notice-success is-dismissible">
			<p><strong><?php _e( 'Slider settings saved to custom database!', 'sss' ); ?></strong></p>
		</div>
		<?php
	}
	
	/**
	 * Handle manual settings save to custom database
	 */
	public function handle_settings_save() {
		if ( ! isset( $_POST['option_page'] ) || $_POST['option_page'] !== 'sss_settings' ) {
			return;
		}

		if ( ! isset( $_POST['action'] ) || $_POST['action'] !== 'update' ) {
			return;
		}

		// Verify nonce
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( $_POST['_wpnonce'], 'sss_settings-options' ) ) {
			error_log( '[Smart Swiper Slider] Settings save: nonce verification failed' );
			return;
		}

		// Check capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			error_log( '[Smart Swiper Slider] Settings save: insufficient capabilities' );
			return;
		}

		error_log( '[Smart Swiper Slider] Saving settings to custom database' );
		error_log( '[Smart Swiper Slider] POST data: ' . wp_json_encode( $_POST ) );

		// List of boolean settings (checkboxes)
		$boolean_settings = array(
			'sss_default_autoplay',
			'sss_default_loop',
			'sss_default_pagination',
			'sss_default_navigation',
			'sss_default_auto_height',
			'sss_default_centered_slides',
			'sss_default_keyboard',
			'sss_default_mousewheel',
			'sss_default_scrollbar',
			'sss_delete_tables_on_uninstall',
			'sss_default_use_caption',
			'sss_default_lightbox',
			'sss_default_glightbox_loop',
			'sss_custom_css_enabled',
		);

		// List of array settings
		$array_settings = array(
			'sss_default_breakpoints',
		);

		// Process all POST data that starts with 'sss_'
		foreach ( $_POST as $key => $value ) {
			// Skip non-settings
			if ( strpos( $key, 'sss_' ) !== 0 ) {
				continue;
			}

			// Handle array settings
			if ( in_array( $key, $array_settings ) ) {
				if ( is_array( $value ) ) {
					// Sanitize breakpoints
					$sanitized = $this->sanitize_breakpoints( $value );
					error_log( '[Smart Swiper Slider] Saving array setting: ' . $key . ' = ' . wp_json_encode( $sanitized ) );
					Swiper_Slider_Database::update_option( $key, $sanitized );
				}
			}
			// Handle boolean settings
			elseif ( in_array( $key, $boolean_settings ) ) {
				// Only treat '1' as true, '0' or any other value as false
				$bool_value = ( '1' === $value ) ? 1 : 0;
				error_log( '[Smart Swiper Slider] Saving setting: ' . $key . ' = ' . $bool_value );
				Swiper_Slider_Database::update_option( $key, $bool_value );
			}
			// Handle text/number settings
			else {
				$sanitized_value = sanitize_text_field( $value );
				error_log( '[Smart Swiper Slider] Saving setting: ' . $key . ' = ' . wp_json_encode( $sanitized_value ) );
				Swiper_Slider_Database::update_option( $key, $sanitized_value );
			}
		}

		// Explicitly handle unchecked checkboxes (hidden field sends "0", but might not be in POST if form wasn't submitted properly)
		foreach ( $boolean_settings as $setting ) {
			if ( ! isset( $_POST[ $setting ] ) ) {
				error_log( '[Smart Swiper Slider] Saving unchecked checkbox: ' . $setting . ' = 0' );
				Swiper_Slider_Database::update_option( $setting, 0 );
			}
		}

		// Redirect to avoid resubmission
		error_log( '[Smart Swiper Slider] Settings saved, redirecting' );
		
		// Get the current tab from the referrer URL if available
		$current_tab = 'general';
		if ( ! empty( $_SERVER['HTTP_REFERER'] ) ) {
			$referer = wp_parse_url( $_SERVER['HTTP_REFERER'] );
			if ( ! empty( $referer['query'] ) ) {
				parse_str( $referer['query'], $query_params );
				if ( ! empty( $query_params['tab'] ) ) {
					$current_tab = sanitize_text_field( $query_params['tab'] );
				}
			}
		}
		
		wp_redirect( admin_url( 'edit.php?post_type=sss&page=sss-settings&tab=' . $current_tab . '&message=saved' ) );
		exit;
	}

	public function add_settings_menu() {
		add_submenu_page(
			'edit.php?post_type=sss',
			__( 'Slider Settings', 'sss' ),
			__( 'Settings', 'sss' ),
			'manage_options',
			'sss-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Sanitize checkbox values
	 * Converts empty/null/false values to 0, and truthy values to 1
	 */
	public function sanitize_checkbox( $value ) {
		return ( isset( $value ) && '1' === $value ) ? 1 : 0;
	}

	public function register_settings() {
		// Register settings for each option
		register_setting( 'sss_settings', 'sss_swiper_css_url' );
		register_setting( 'sss_settings', 'sss_swiper_js_url' );
		register_setting( 'sss_settings', 'sss_glightbox_css_url' );
		register_setting( 'sss_settings', 'sss_glightbox_js_url' );
		register_setting( 'sss_settings', 'sss_delete_tables_on_uninstall' );
		
		// General options
		register_setting( 'sss_settings', 'sss_default_slides_per_view' );
		register_setting( 'sss_settings', 'sss_default_autoplay', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
		register_setting( 'sss_settings', 'sss_default_autoplay_delay' );
		register_setting( 'sss_settings', 'sss_default_loop', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
		register_setting( 'sss_settings', 'sss_default_pagination', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
		register_setting( 'sss_settings', 'sss_default_navigation', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
		register_setting( 'sss_settings', 'sss_default_navigation_size' );
		register_setting( 'sss_settings', 'sss_default_space_between' );
		register_setting( 'sss_settings', 'sss_default_auto_height', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
		register_setting( 'sss_settings', 'sss_default_centered_slides', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
		register_setting( 'sss_settings', 'sss_default_effect' );
		register_setting( 'sss_settings', 'sss_default_keyboard', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
		register_setting( 'sss_settings', 'sss_default_mousewheel', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
		register_setting( 'sss_settings', 'sss_default_scrollbar', array( 'sanitize_callback' => array( $this, 'sanitize_checkbox' ) ) );
		register_setting( 'sss_settings', 'sss_default_slide_height' );
		register_setting( 'sss_settings', 'sss_default_use_caption' );
		register_setting( 'sss_settings', 'sss_default_caption_position' );

		// GLightbox options
		register_setting( 'sss_settings', 'sss_default_lightbox' );
		register_setting( 'sss_settings', 'sss_default_glightbox_open_close_effect' );
		register_setting( 'sss_settings', 'sss_default_glightbox_slide_effect' );
		register_setting( 'sss_settings', 'sss_default_glightbox_more_length' );
		register_setting( 'sss_settings', 'sss_default_glightbox_desc_position' );
		register_setting( 'sss_settings', 'sss_default_glightbox_loop' );

		// Responsive breakpoints - use sanitize_callback to handle array data
		register_setting(
			'sss_settings',
			'sss_default_breakpoints',
			array(
				'sanitize_callback' => array( $this, 'sanitize_breakpoints' ),
				'show_in_rest'      => false,
			)
		);

		// Customization
		register_setting( 'sss_settings', 'sss_main_color' );
		register_setting( 'sss_settings', 'sss_slides_border_radius' );
		register_setting( 'sss_settings', 'sss_pagination_dot_diameter' );
		register_setting( 'sss_settings', 'sss_scrollbar_height' );
		register_setting( 'sss_settings', 'sss_custom_css_enabled' );
		register_setting( 'sss_settings', 'sss_custom_css' );
	}

	public function sanitize_breakpoints( $breakpoints ) {
		// If not an array or empty, return empty array
		if ( ! is_array( $breakpoints ) || empty( $breakpoints ) ) {
			return array();
		}

		$sanitized = array();
		
		// Handle array of breakpoints
		foreach ( $breakpoints as $key => $bp ) {
			// Skip if breakpoint value is empty
			if ( ! isset( $bp['breakpoint'] ) || $bp['breakpoint'] === '' ) {
				continue;
			}
			
			$sanitized[] = array(
				'breakpoint'      => intval( $bp['breakpoint'] ),
				'slides_per_view' => isset( $bp['slides_per_view'] ) ? intval( $bp['slides_per_view'] ) : 1,
				'space_between'   => isset( $bp['space_between'] ) ? intval( $bp['space_between'] ) : 0,
			);
		}

		// If no valid breakpoints, return empty array
		if ( empty( $sanitized ) ) {
			return array();
		}

		// Sort by breakpoint in descending order (larger breakpoints take precedence)
		usort( $sanitized, function( $a, $b ) {
			return $b['breakpoint'] <=> $a['breakpoint'];
		});

		return $sanitized;
	}

	public function enqueue_scripts( $hook ) {
		// Debug: Log all hooks being called
		error_log( '[SG] admin_enqueue_scripts hook: ' . $hook );
		
		// Try multiple possible hook names
		$valid_hooks = array(
			'galleries_page_sss-settings',
			'sss_page_sss-settings',
			'gallery_page_sss-settings',
		);
		
		if ( ! in_array( $hook, $valid_hooks ) ) {
			error_log( '[SG] Hook not in valid list, returning' );
			return;
		}

		error_log( '[SG] Loading settings.js and settings.css' );

		wp_enqueue_script(
			'sss-settings',
			SSS_PLUGIN_URL . 'assets/js/settings.js',
			array( 'jquery' ),
			SSS_VERSION,
			false
		);

		wp_enqueue_style(
			'sss-settings',
			SSS_PLUGIN_URL . 'assets/css/settings.css',
			array(),
			SSS_VERSION
		);
	}

	public function enqueue_scripts_alt() {
		// Alternative method using get_current_screen
		$screen = get_current_screen();
		error_log( '[SG] get_current_screen: ' . ( $screen ? $screen->id : 'null' ) );
		
		if ( ! $screen || $screen->id !== 'sss_page_sss-settings' ) {
			return;
		}

		error_log( '[SG] Loading settings.js via get_current_screen' );

		wp_enqueue_script(
			'sss-settings',
			SSS_PLUGIN_URL . 'assets/js/settings.js',
			array( 'jquery' ),
			SSS_VERSION,
			false
		);

		wp_enqueue_style(
			'sss-settings',
			SSS_PLUGIN_URL . 'assets/css/settings.css',
			array(),
			SSS_VERSION
		);
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'general';
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper">				
				<a href="?post_type=sss&page=sss-settings&tab=general" class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>">
					<?php _e( 'General Options', 'sss' ); ?>
				</a>
				<a href="?post_type=sss&page=sss-settings&tab=breakpoints" class="nav-tab <?php echo $active_tab === 'breakpoints' ? 'nav-tab-active' : ''; ?>">
					<?php _e( 'Responsive Breakpoints', 'sss' ); ?>
				</a>
				<a href="?post_type=sss&page=sss-settings&tab=glightbox" class="nav-tab <?php echo $active_tab === 'glightbox' ? 'nav-tab-active' : ''; ?>">
					<?php _e( 'GLightbox Settings', 'sss' ); ?>
				</a>
				<a href="?post_type=sss&page=sss-settings&tab=customization" class="nav-tab <?php echo $active_tab === 'customization' ? 'nav-tab-active' : ''; ?>">
				<?php _e( 'Style', 'sss' ); ?>
				</a>
        <a href="?post_type=sss&page=sss-settings&tab=paths" class="nav-tab <?php echo $active_tab === 'paths' ? 'nav-tab-active' : ''; ?>">
					<?php _e( 'Paths', 'sss' ); ?>
				</a>
			</nav>

			<form method="post" action="options.php">
				<?php settings_fields( 'sss_settings' ); ?>

				<!-- General Options Tab -->
				<div class="settings-tab-content" id="tab-general" style="display: <?php echo $active_tab === 'general' ? 'block' : 'none'; ?>;">
					<?php $this->render_general_options_tab(); ?>
				</div>

				<!-- Breakpoints Tab -->
				<div class="settings-tab-content" id="tab-breakpoints" style="display: <?php echo $active_tab === 'breakpoints' ? 'block' : 'none'; ?>;">
					<?php $this->render_breakpoints_tab(); ?>
				</div>

				<!-- GLightbox Settings Tab -->
				<div class="settings-tab-content" id="tab-glightbox" style="display: <?php echo $active_tab === 'glightbox' ? 'block' : 'none'; ?>;">
					<?php $this->render_glightbox_tab(); ?>
				</div>

				<!-- Customization Tab -->
				<div class="settings-tab-content" id="tab-customization" style="display: <?php echo $active_tab === 'customization' ? 'block' : 'none'; ?>;">
					<?php $this->render_customization_tab(); ?>
				</div>

        <!-- Paths Tab -->
				<div class="settings-tab-content" id="tab-paths" style="display: <?php echo $active_tab === 'paths' ? 'block' : 'none'; ?>;">
					<?php $this->render_paths_tab(); ?>
				</div>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	private function render_paths_tab() {
		$swiper_css_url = Swiper_Slider_Database::get_option( 'sss_swiper_css_url', '' );
		$swiper_js_url  = Swiper_Slider_Database::get_option( 'sss_swiper_js_url', '' );
		$glightbox_css_url = Swiper_Slider_Database::get_option( 'sss_glightbox_css_url', '' );
		$glightbox_js_url  = Swiper_Slider_Database::get_option( 'sss_glightbox_js_url', '' );
		$delete_tables = Swiper_Slider_Database::get_option( 'sss_delete_tables_on_uninstall', false );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="sss_swiper_css_url"><?php _e( 'Swiper CSS URL', 'sss' ); ?></label>
				</th>
				<td>
					<input type="url" id="sss_swiper_css_url" name="sss_swiper_css_url" value="<?php echo esc_attr( $swiper_css_url ); ?>" class="regular-text" />
					<p class="description">
						<?php _e( 'Leave blank to use local file from assets/css/swiper-bundle.min.css', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_swiper_js_url"><?php _e( 'Swiper JS URL', 'sss' ); ?></label>
				</th>
				<td>
					<input type="url" id="sss_swiper_js_url" name="sss_swiper_js_url" value="<?php echo esc_attr( $swiper_js_url ); ?>" class="regular-text" />
					<p class="description">
						<?php _e( 'Leave blank to use local file from assets/js/vendor/swiper-bundle.min.js', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_glightbox_css_url"><?php _e( 'GLightbox CSS URL', 'sss' ); ?></label>
				</th>
				<td>
					<input type="url" id="sss_glightbox_css_url" name="sss_glightbox_css_url" value="<?php echo esc_attr( $glightbox_css_url ); ?>" class="regular-text" />
					<p class="description">
						<?php _e( 'Leave blank to use local file from assets/css/vendor/glightbox.min.css', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_glightbox_js_url"><?php _e( 'GLightbox JS URL', 'sss' ); ?></label>
				</th>
				<td>
					<input type="url" id="sss_glightbox_js_url" name="sss_glightbox_js_url" value="<?php echo esc_attr( $glightbox_js_url ); ?>" class="regular-text" />
					<p class="description">
						<?php _e( 'Leave blank to use local file from assets/js/glightbox.min.js', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_delete_tables_on_uninstall"><?php _e( 'Delete Tables on Uninstall', 'sss' ); ?></label>
				</th>
				<td>
					<input type="checkbox" id="sss_delete_tables_on_uninstall" name="sss_delete_tables_on_uninstall" value="1" <?php checked( $delete_tables ); ?> />
					<p class="description">
						<?php _e( 'If checked, all plugin tables will be deleted when you uninstall the plugin.', 'sss' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	private function render_general_options_tab() {
		$slides_per_view = Swiper_Slider_Database::get_option( 'sss_default_slides_per_view', 1 );
		$autoplay = Swiper_Slider_Database::get_option( 'sss_default_autoplay', 0 );
		$autoplay_delay = Swiper_Slider_Database::get_option( 'sss_default_autoplay_delay', 5000 );
		$loop = Swiper_Slider_Database::get_option( 'sss_default_loop', 1 );
		$pagination = Swiper_Slider_Database::get_option( 'sss_default_pagination', 1 );
		$navigation = Swiper_Slider_Database::get_option( 'sss_default_navigation', 1 );
		$navigation_size = Swiper_Slider_Database::get_option( 'sss_default_navigation_size', '' );
		$space_between = Swiper_Slider_Database::get_option( 'sss_default_space_between', 10 );
		$auto_height = Swiper_Slider_Database::get_option( 'sss_default_auto_height', 0 );
		$centered_slides = Swiper_Slider_Database::get_option( 'sss_default_centered_slides', 0 );
		$effect = Swiper_Slider_Database::get_option( 'sss_default_effect', 'slide' );
		$keyboard = Swiper_Slider_Database::get_option( 'sss_default_keyboard', 1 );
		$mousewheel = Swiper_Slider_Database::get_option( 'sss_default_mousewheel', 0 );
		$scrollbar = Swiper_Slider_Database::get_option( 'sss_default_scrollbar', 0 );
		$slide_height = Swiper_Slider_Database::get_option( 'sss_default_slide_height', '' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="sss_default_slides_per_view"><?php _e( 'Slides Per View', 'sss' ); ?></label>
				</th>
				<td>
					<input type="number" id="sss_default_slides_per_view" name="sss_default_slides_per_view" value="<?php echo esc_attr( $slides_per_view ); ?>" min="1" max="10" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_slide_height"><?php _e( 'Slide Height (px)', 'sss' ); ?></label>
				</th>
				<td>
					<input type="number" id="sss_default_slide_height" name="sss_default_slide_height" value="<?php echo esc_attr( $slide_height ); ?>" min="100" />
					<p class="description">
						<?php _e( 'Leave blank for auto height. Otherwise, enter a value in pixels (e.g., 500).', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_space_between"><?php _e( 'Space Between (px)', 'sss' ); ?></label>
				</th>
				<td>
					<input type="number" id="sss_default_space_between" name="sss_default_space_between" value="<?php echo esc_attr( $space_between ); ?>" min="0" step="5" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_autoplay"><?php _e( 'Autoplay', 'sss' ); ?></label>
				</th>
				<td>
					<input type="hidden" name="sss_default_autoplay" value="0" />
					<input type="checkbox" id="sss_default_autoplay" name="sss_default_autoplay" value="1" <?php checked( $autoplay ); ?> />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_autoplay_delay"><?php _e( 'Autoplay Delay (ms)', 'sss' ); ?></label>
				</th>
				<td>
					<input type="number" id="sss_default_autoplay_delay" name="sss_default_autoplay_delay" value="<?php echo esc_attr( $autoplay_delay ); ?>" min="1000" step="1000" />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_loop"><?php _e( 'Loop', 'sss' ); ?></label>
				</th>
				<td>
					<input type="hidden" name="sss_default_loop" value="0" />
					<input type="checkbox" id="sss_default_loop" name="sss_default_loop" value="1" <?php checked( $loop ); ?> />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_pagination"><?php _e( 'Show Pagination', 'sss' ); ?></label>
				</th>
				<td>
					<input type="hidden" name="sss_default_pagination" value="0" />
					<input type="checkbox" id="sss_default_pagination" name="sss_default_pagination" value="1" <?php checked( $pagination ); ?> />
          <p class="description">
						<?php _e( 'Activates the pagination dots below the slider', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_navigation"><?php _e( 'Show Navigation', 'sss' ); ?></label>
				</th>
				<td>
					<input type="hidden" name="sss_default_navigation" value="0" />
					<input type="checkbox" id="sss_default_navigation" name="sss_default_navigation" value="1" <?php checked( $navigation ); ?> />
          <p class="description">
						<?php _e( 'Activates the navigation arrows on the sides of the slider', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_navigation_size"><?php _e( 'Navigation diameter (px)', 'sss' ); ?></label>
				</th>
				<td>
					<input type="number" id="sss_default_navigation_size" name="sss_default_navigation_size" value="<?php echo esc_attr( $navigation_size ); ?>" min="0" />
					<p class="description">
						<?php _e( 'Diameter of the navigation arrows. Leave blank to use the default sizes (20px). <strong>Note:</strong> take in consideration the padding around the arrows (8px).', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_auto_height"><?php _e( 'Auto Height', 'sss' ); ?></label>
				</th>
				<td>
					<input type="hidden" name="sss_default_auto_height" value="0" />
					<input type="checkbox" id="sss_default_auto_height" name="sss_default_auto_height" value="1" <?php checked( $auto_height ); ?> />
          <p class="description">
						<?php _e( 'Adapts the slider wrapper height to the height of the currently active slide', 'sss' ); ?>
					</p>  
				</td>
			</tr>
			<!--tr>
				<th scope="row">
					<label for="sss_default_centered_slides"><?php _e( 'Centered Slides', 'sss' ); ?></label>
				</th>
				<td>
					<input type="hidden" name="sss_default_centered_slides" value="0" />
					<input type="checkbox" id="sss_default_centered_slides" name="sss_default_centered_slides" value="1" <?php checked( $centered_slides ); ?> />
                  
				</td>
			</tr-->
			<tr>
				<th scope="row">
					<label for="sss_default_effect"><?php _e( 'Effect', 'sss' ); ?></label>
				</th>
				<td>
					<select id="sss_default_effect" name="sss_default_effect">
						<option value="slide" <?php selected( $effect, 'slide' ); ?>>
							<?php _e( 'Slide', 'sss' ); ?>
						</option>
						<option value="fade" <?php selected( $effect, 'fade' ); ?>>
							<?php _e( 'Fade', 'sss' ); ?>
						</option>
						<option value="cube" <?php selected( $effect, 'cube' ); ?>>
							<?php _e( 'Cube', 'sss' ); ?>
						</option>
						<option value="coverflow" <?php selected( $effect, 'coverflow' ); ?>>
							<?php _e( 'CoverFlow', 'sss' ); ?>
						</option>
						<option value="flip" <?php selected( $effect, 'flip' ); ?>>
							<?php _e( 'Flip', 'sss' ); ?>
						</option>
					</select>
					<p class="description">
						<?php _e( '<strong>Note:</strong> Cube, Flip, and Fade effects will display as a single slide and ignore breakpoint settings for responsive behavior.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_keyboard"><?php _e( 'Keyboard Navigation', 'sss' ); ?></label>
				</th>
				<td>
					<input type="hidden" name="sss_default_keyboard" value="0" />
					<input type="checkbox" id="sss_default_keyboard" name="sss_default_keyboard" value="1" <?php checked( $keyboard ); ?> />
          <p class="description">
					  <?php _e( 'Enables navigation through slides using keyboard', 'sss' ); ?>
					</p>  
				</td>
			</tr>
			<!--tr>
				<th scope="row">
					<label for="sss_default_mousewheel"><?php _e( 'Mousewheel Control', 'sss' ); ?></label>
				</th>
				<td>
					<input type="hidden" name="sss_default_mousewheel" value="0" />
					<input type="checkbox" id="sss_default_mousewheel" name="sss_default_mousewheel" value="1" <?php checked( $mousewheel ); ?> />
          <p class="description">
					  <?php _e( 'Enables navigation through slides using mouse wheel', 'sss' ); ?>
					</p>  
          
				</td>
			</tr-->
			<tr>
				<th scope="row">
					<label for="sss_default_scrollbar"><?php _e( 'Show Scrollbar', 'sss' ); ?></label>
				</th>
				<td>
					<input type="hidden" name="sss_default_scrollbar" value="0" />
					<input type="checkbox" id="sss_default_scrollbar" name="sss_default_scrollbar" value="1" <?php checked( $scrollbar ); ?> />
          <p class="description">
						<?php _e( '<strong>Note:</strong> not working properly with "loop" option activated', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_use_caption"><?php _e( 'Use Caption', 'sss' ); ?></label>
				</th>
				<td>
					<?php $use_caption = Swiper_Slider_Database::get_option( 'sss_default_use_caption', false ); ?>
					<input type="checkbox" id="sss_default_use_caption" name="sss_default_use_caption" value="1" class="caption-toggle" <?php checked( $use_caption ); ?> />
					<p class="description">
						<?php _e( 'Display image captions from WordPress media library.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="caption-settings sg-caption-position-row" style="display: <?php echo $use_caption ? 'table-row' : 'none'; ?>;">
				<th scope="row">
					<label for="sss_default_caption_position"><?php _e( 'Caption Position', 'sss' ); ?></label>
				</th>
				<td>
					<?php $caption_position = Swiper_Slider_Database::get_option( 'sss_default_caption_position', 'below_slide' ); ?>
					<select id="sss_default_caption_position" name="sss_default_caption_position">
						<option value="above_slide" <?php selected( $caption_position, 'above_slide' ); ?>>
							<?php _e( 'Above Slide', 'sss' ); ?>
						</option>
						<option value="below_slide" <?php selected( $caption_position, 'below_slide' ); ?>>
							<?php _e( 'Below Slide', 'sss' ); ?>
						</option>
						<option value="inside_slide" <?php selected( $caption_position, 'inside_slide' ); ?>>
							<?php _e( 'Inside Slide', 'sss' ); ?>
						</option>
					</select>
				</td>
			</tr>
		</table>
		<?php
	}

	private function render_breakpoints_tab() {
		$breakpoints = Swiper_Slider_Database::get_option( 'sss_default_breakpoints', array() );

		if ( empty( $breakpoints ) ) {
			$breakpoints = array(
				array(
					'breakpoint'      => 480,
					'slides_per_view' => 1,
					'space_between'   => 5,
				),
				array(
					'breakpoint'      => 768,
					'slides_per_view' => 2,
					'space_between'   => 10,
				),
				array(
					'breakpoint'      => 1024,
					'slides_per_view' => 3,
					'space_between'   => 15,
				),
			);
		}
		?>
		<p class="sss-help-text">
			<?php _e( 'Configure default responsive breakpoints. Larger breakpoint values take precedence.', 'sss' ); ?>
		</p>
		<div class="sss-breakpoints">
			<table class="swiper-breakpoints-table">
				<thead>
					<tr>
						<th><?php _e( 'Breakpoint (px)', 'sss' ); ?></th>
						<th><?php _e( 'Slides Per View', 'sss' ); ?></th>
						<th><?php _e( 'Space Between (px)', 'sss' ); ?></th>
						<th><?php _e( 'Action', 'sss' ); ?></th>
					</tr>
				</thead>
				<tbody id="default-breakpoints-container">
					<?php foreach ( $breakpoints as $index => $bp ) : ?>
						<tr class="breakpoint-row">
							<td>
							<input type="number" class="breakpoint-input" name="sss_default_breakpoints[<?php echo $index; ?>][breakpoint]" value="<?php echo esc_attr( isset( $bp['breakpoint'] ) ? $bp['breakpoint'] : '' ); ?>" min="0" />
							</td>
							<td>
								<input type="number" class="slides-per-view-input" name="sss_default_breakpoints[<?php echo $index; ?>][slides_per_view]" value="<?php echo esc_attr( isset( $bp['slides_per_view'] ) ? $bp['slides_per_view'] : '' ); ?>" min="1" max="10" />
							</td>
							<td>
								<input type="number" class="space-between-input" name="sss_default_breakpoints[<?php echo $index; ?>][space_between]" value="<?php echo esc_attr( isset( $bp['space_between'] ) ? $bp['space_between'] : '' ); ?>" min="0" step="5" />
							</td>
							<td>
								<button type="button" class="button remove-breakpoint">×</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<button type="button" id="add-default-breakpoint" class="button button-primary" style="margin-top: 15px;">
				<?php _e( 'Add Breakpoint', 'sss' ); ?>
			</button>
		</div>

		<script type="text/html" id="default-breakpoint-row-template">
			<tr class="breakpoint-row">
				<td>
					<input type="number" class="breakpoint-input" name="sss_default_breakpoints[__INDEX__][breakpoint]" value="" min="0" />
				</td>
				<td>
					<input type="number" class="slides-per-view-input" name="sss_default_breakpoints[__INDEX__][slides_per_view]" value="1" min="1" max="10" />
				</td>
				<td>
					<input type="number" class="space-between-input" name="sss_default_breakpoints[__INDEX__][space_between]" value="0" min="0" step="5" />
				</td>
				<td>
					<button type="button" class="button remove-breakpoint">×</button>
				</td>
			</tr>
		</script>
		<?php
	}

	private function render_glightbox_tab() {
		$glightbox_open_effect = Swiper_Slider_Database::get_option( 'sss_default_glightbox_open_close_effect', 'zoom' );
		$glightbox_close_effect = Swiper_Slider_Database::get_option( 'sss_default_glightbox_close_effect', 'zoom' );
		$glightbox_slide_effect = Swiper_Slider_Database::get_option( 'sss_default_glightbox_slide_effect', 'slide' );
		$glightbox_more_length = Swiper_Slider_Database::get_option( 'sss_default_glightbox_more_length', 150 );
		$glightbox_desc_position = Swiper_Slider_Database::get_option( 'sss_default_glightbox_desc_position', 'bottom' );
		$glightbox_loop = Swiper_Slider_Database::get_option( 'sss_default_glightbox_loop', true );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="sss_default_glightbox_open_close_effect"><?php _e( 'Open/Close Effect', 'sss' ); ?></label>
				</th>
				<td>
					<select id="sss_default_glightbox_open_close_effect" name="sss_default_glightbox_open_close_effect">
						<option value="zoom" <?php selected( $glightbox_open_effect, 'zoom' ); ?>>
							<?php _e( 'Zoom', 'sss' ); ?>
						</option>
						<option value="fade" <?php selected( $glightbox_open_effect, 'fade' ); ?>>
							<?php _e( 'Fade', 'sss' ); ?>
						</option>
						<option value="none" <?php selected( $glightbox_open_effect, 'none' ); ?>>
							<?php _e( 'None', 'sss' ); ?>
						</option>
					</select>
					<p class="description">
						<?php _e( 'Effect for opening and closing the lightbox.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_glightbox_slide_effect"><?php _e( 'Slide Effect', 'sss' ); ?></label>
				</th>
				<td>
					<select id="sss_default_glightbox_slide_effect" name="sss_default_glightbox_slide_effect">
						<option value="slide" <?php selected( $glightbox_slide_effect, 'slide' ); ?>>
							<?php _e( 'Slide', 'sss' ); ?>
						</option>
						<option value="fade" <?php selected( $glightbox_slide_effect, 'fade' ); ?>>
							<?php _e( 'Fade', 'sss' ); ?>
						</option>
						<option value="zoom" <?php selected( $glightbox_slide_effect, 'zoom' ); ?>>
							<?php _e( 'Zoom', 'sss' ); ?>
						</option>
					</select>
					<p class="description">
						<?php _e( 'Effect when navigating between slides in the lightbox.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_glightbox_more_length"><?php _e( 'Description Length', 'sss' ); ?></label>
				</th>
				<td>
					<input type="number" id="sss_default_glightbox_more_length" name="sss_default_glightbox_more_length" value="<?php echo esc_attr( $glightbox_more_length ); ?>" min="50" />
					<p class="description">
						<?php _e( 'Number of characters before truncating the description with "...read more"', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_glightbox_desc_position"><?php _e( 'Description Position', 'sss' ); ?></label>
				</th>
				<td>
					<select id="sss_default_glightbox_desc_position" name="sss_default_glightbox_desc_position">
						<option value="top" <?php selected( $glightbox_desc_position, 'top' ); ?>>
							<?php _e( 'Top', 'sss' ); ?>
						</option>
						<option value="bottom" <?php selected( $glightbox_desc_position, 'bottom' ); ?>>
							<?php _e( 'Bottom', 'sss' ); ?>
						</option>
						<option value="left" <?php selected( $glightbox_desc_position, 'left' ); ?>>
							<?php _e( 'Left', 'sss' ); ?>
						</option>
						<option value="right" <?php selected( $glightbox_desc_position, 'right' ); ?>>
							<?php _e( 'Right', 'sss' ); ?>
						</option>
					</select>
					<p class="description">
						<?php _e( 'Position of the image description in the lightbox.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_default_glightbox_loop"><?php _e( 'Loop', 'sss' ); ?></label>
				</th>
				<td>
					<input type="checkbox" id="sss_default_glightbox_loop" name="sss_default_glightbox_loop" value="1" <?php checked( $glightbox_loop ); ?> />
					<p class="description">
						<?php _e( 'Enable looping in the lightbox gallery.', 'sss' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	private function render_customization_tab() {
		$main_color = Swiper_Slider_Database::get_option( 'sss_main_color', '#333333' );
		$slides_border_radius = Swiper_Slider_Database::get_option( 'sss_slides_border_radius', '8' );
		$pagination_dot_diameter = Swiper_Slider_Database::get_option( 'sss_pagination_dot_diameter', '12' );
		$scrollbar_height = Swiper_Slider_Database::get_option( 'sss_scrollbar_height', '6' );
		$custom_css_enabled = Swiper_Slider_Database::get_option( 'sss_custom_css_enabled', false );
		$custom_css = Swiper_Slider_Database::get_option( 'sss_custom_css', '' );
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="sss_main_color"><?php _e( 'Main Color', 'sss' ); ?></label>
				</th>
				<td>
					<input type="color" id="sss_main_color" name="sss_main_color" value="<?php echo esc_attr( $main_color ); ?>" />
					<p class="description">
						<?php _e( 'Color used for scrollbar dragger, pagination dots, and navigation arrows.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_slides_border_radius"><?php _e( 'Slides Border Radius (px)', 'sss' ); ?></label>
				</th>
				<td>
					<input type="number" id="sss_slides_border_radius" name="sss_slides_border_radius" value="<?php echo esc_attr( $slides_border_radius ); ?>" min="0" />
					<p class="description">
						<?php _e( 'Border radius applied to slide images.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_pagination_dot_diameter"><?php _e( 'Pagination Dot Diameter (px)', 'sss' ); ?></label>
				</th>
				<td>
					<input type="number" id="sss_pagination_dot_diameter" name="sss_pagination_dot_diameter" value="<?php echo esc_attr( $pagination_dot_diameter ); ?>" min="4" />
					<p class="description">
						<?php _e( 'Diameter of pagination bullet dots.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_scrollbar_height"><?php _e( 'Scrollbar Height (px)', 'sss' ); ?></label>
				</th>
				<td>
					<input type="number" id="sss_scrollbar_height" name="sss_scrollbar_height" value="<?php echo esc_attr( $scrollbar_height ); ?>" min="1" />
					<p class="description">
						<?php _e( 'Height of the scrollbar track and dragger.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_custom_css_enabled"><?php _e( 'Use CSS Below', 'sss' ); ?></label>
				</th>
				<td>
					<input type="checkbox" id="sss_custom_css_enabled" name="sss_custom_css_enabled" value="1" <?php checked( $custom_css_enabled ); ?> />
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sss_custom_css"><?php _e( 'Custom CSS', 'sss' ); ?></label>
				</th>
				<td>
					<textarea id="sss_custom_css" name="sss_custom_css" rows="15" cols="50" class="large-text code"><?php echo wp_kses_post( $custom_css ); ?></textarea>
					<p class="description">
						<?php _e( 'Add custom CSS code for your galleries. This will be applied to all galleries if enabled.', 'sss' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}
}

