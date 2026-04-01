<?php
/**
 * Admin Class - Handles Slider Post Type and Admin Functionality
 */

class Swiper_Slider_Admin {

	public function init() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_sss', array( $this, 'save_gallery_meta' ) );
		add_filter( 'manage_sss_posts_columns', array( $this, 'set_gallery_columns' ) );
		add_action( 'manage_sss_posts_custom_column', array( $this, 'display_gallery_column' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'admin_footer', array( $this, 'add_breakpoints_template' ) );
	}

	public function register_post_type() {
		$args = array(
			'labels'              => array(
				'name' => __('Sliders', 'sss'),
				'singular_name' => __('Slider', 'sss'),
				'search_items' => __('Search Sliders', 'sss'),
				'popular_items' => __('Popular Sliders', 'sss'),
				'all_items' => __('All Sliders', 'sss'),
				'edit_item' => __('Edit Slider', 'sss'),
				'update_item' => __('Update Slider', 'sss'),
				'add_new' => __('Add New Slider', 'sss'),
				'add_new_item' => __('Add New Slider', 'sss'),
				'new_item_name' => __('New Slider Name', 'sss'),
				'add_or_remove_items' => __('Add or remove Sliders', 'sss'),
				'menu_name' => __('Sliders', 'sss'),
      ),
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'capability_type'     => 'post',
			'supports'            => array( 'title', 'thumbnail' ),
			'menu_position'       => 25,
			'menu_icon'           => 'dashicons-images-alt2',
			'has_archive'         => false,
			'rewrite'             => array( 'slug' => 'slider' ),
		);

		register_post_type( 'sss', $args );
	}

	public function add_meta_boxes() {
		add_meta_box(
			'sss_images',
			__( 'Slider Images', 'sss' ),
			array( $this, 'render_images_metabox' ),
			'sss',
			'normal',
			'high'
		);

		add_meta_box(
			'sss_settings',
			__( 'Slider Settings', 'sss' ),
			array( $this, 'render_settings_metabox' ),
			'sss',
			'normal',
			'high'
		);

		add_meta_box(
			'sss_breakpoints',
			__( 'Responsive Breakpoints', 'sss' ),
			array( $this, 'render_breakpoints_metabox' ),
			'sss',
			'normal',
			'high'
		);

		add_meta_box(
			'sss_glightbox',
			__( 'GLightbox Settings', 'sss' ),
			array( $this, 'render_glightbox_metabox' ),
			'sss',
			'normal',
			'high'
		);
	}

	public function render_images_metabox( $post ) {
		$gallery_data = Swiper_Slider_Database::get_gallery( $post->ID );
		$images = $gallery_data ? $gallery_data['images'] : array();
		$images = is_array( $images ) ? $images : array();

		wp_nonce_field( 'sss_nonce', 'sss_nonce' );
		?>
		<div id="sss-images" class="sss-images">
			<div id="gallery-items" class="gallery-items">
				<?php
				if ( ! empty( $images ) ) {
					foreach ( $images as $index => $image_id ) {
						$image_url = wp_get_attachment_url( $image_id );
						$image_alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
						?>
						<div class="gallery-item" data-image-id="<?php echo esc_attr( $image_id ); ?>">
							<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ); ?>" />
							<button type="button" class="remove-image" data-index="<?php echo esc_attr( $index ); ?>">×</button>
						</div>
						<?php
					}
				}
				?>
			</div>
			<input type="hidden" id="gallery-images-input" name="gallery_images" value="<?php echo esc_attr( implode( ',', $images ) ); ?>" />
			<button type="button" id="add-gallery-images" class="button button-primary">
				<?php _e( 'Add Images', 'sss' ); ?>
			</button>
		</div>
		<?php
	}

	public function render_settings_metabox( $post ) {
		$gallery_data = Swiper_Slider_Database::get_gallery( $post->ID );
		$settings = $gallery_data ? $gallery_data['settings'] : array();

		// Get preset mode
		$preset_mode = isset( $settings['preset_mode'] ) ? $settings['preset_mode'] : 'use_default';

		// Get individual settings with defaults from plugin settings
		$slides_per_view = isset( $settings['slides_per_view'] ) ? intval( $settings['slides_per_view'] ) : Swiper_Slider_Database::get_option( 'sss_default_slides_per_view', 1 );
		$space_between = isset( $settings['space_between'] ) ? intval( $settings['space_between'] ) : Swiper_Slider_Database::get_option( 'sss_default_space_between', 10 );
		$slide_height = isset( $settings['slide_height'] ) ? sanitize_text_field( $settings['slide_height'] ) : Swiper_Slider_Database::get_option( 'sss_default_slide_height', '' );
		$autoplay = isset( $settings['autoplay'] ) ? boolval( $settings['autoplay'] ) : Swiper_Slider_Database::get_option( 'sss_default_autoplay', false );
		$autoplay_delay = isset( $settings['autoplay_delay'] ) ? intval( $settings['autoplay_delay'] ) : Swiper_Slider_Database::get_option( 'sss_default_autoplay_delay', 5000 );
		$loop = isset( $settings['loop'] ) ? boolval( $settings['loop'] ) : Swiper_Slider_Database::get_option( 'sss_default_loop', true );
		$pagination = isset( $settings['pagination'] ) ? boolval( $settings['pagination'] ) : Swiper_Slider_Database::get_option( 'sss_default_pagination', true );
		$navigation = isset( $settings['navigation'] ) ? boolval( $settings['navigation'] ) : Swiper_Slider_Database::get_option( 'sss_default_navigation', true );
		$navigation_size = isset( $settings['navigation_size'] ) ? sanitize_text_field( $settings['navigation_size'] ) : Swiper_Slider_Database::get_option( 'sss_default_navigation_size', '' );
		$auto_height = isset( $settings['auto_height'] ) ? boolval( $settings['auto_height'] ) : Swiper_Slider_Database::get_option( 'sss_default_auto_height', false );
		$centered_slides = isset( $settings['centered_slides'] ) ? boolval( $settings['centered_slides'] ) : Swiper_Slider_Database::get_option( 'sss_default_centered_slides', false );
		$effect = isset( $settings['effect'] ) ? $settings['effect'] : Swiper_Slider_Database::get_option( 'sss_default_effect', 'slide' );
		$keyboard = isset( $settings['keyboard'] ) ? boolval( $settings['keyboard'] ) : Swiper_Slider_Database::get_option( 'sss_default_keyboard', true );
		$mousewheel = isset( $settings['mousewheel'] ) ? boolval( $settings['mousewheel'] ) : Swiper_Slider_Database::get_option( 'sss_default_mousewheel', false );
		$scrollbar = isset( $settings['scrollbar'] ) ? boolval( $settings['scrollbar'] ) : Swiper_Slider_Database::get_option( 'sss_default_scrollbar', false );

		wp_nonce_field( 'sss_nonce', 'sss_nonce' ); ?>
		<table class="form-table">
			<tr>
				<th><label for="preset_mode"><?php _e( 'Settings Preset', 'sss' ); ?></label></th>
				<td>
					<select id="preset_mode" name="gallery_settings[preset_mode]" class="swiper-preset-selector">
						<option value="use_default" <?php selected( $preset_mode, 'use_default' ); ?>>
							<?php _e( 'Use Default (Swiper Library)', 'sss' ); ?>
						</option>
						<option value="use_general" <?php selected( $preset_mode, 'use_general' ); ?>>
							<?php _e( 'Use General (Plugin Settings)', 'sss' ); ?>
						</option>
						<option value="use_custom" <?php selected( $preset_mode, 'use_custom' ); ?>>
							<?php _e( 'Use Custom (Custom Below)', 'sss' ); ?>
						</option>
					</select>
					<p class="description">
						<?php _e( 'Choose where to get settings: Swiper default, plugin global settings, or custom settings below.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="slides_per_view"><?php _e( 'Slides Per View', 'sss' ); ?></label></th>
				<td>
					<input type="number" id="slides_per_view" name="gallery_settings[slides_per_view]" value="<?php echo esc_attr( $slides_per_view ); ?>" min="1" max="10" class="settings-input" />
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="space_between"><?php _e( 'Space Between (px)', 'sss' ); ?></label></th>
				<td>
					<input type="number" id="space_between" name="gallery_settings[space_between]" value="<?php echo esc_attr( $space_between ); ?>" min="0" step="5" class="settings-input" />
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="slide_height"><?php _e( 'Slide Height (px)', 'sss' ); ?></label></th>
				<td>
					<input type="number" id="slide_height" name="gallery_settings[slide_height]" value="<?php echo esc_attr( $slide_height ); ?>" min="100" class="settings-input" />
					<p class="description">
						<?php _e( 'Leave blank for auto height. Otherwise, enter a value in pixels (e.g., 500).', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="autoplay"><?php _e( 'Autoplay', 'sss' ); ?></label></th>
				<td>
					<input type="checkbox" id="autoplay" name="gallery_settings[autoplay]" value="1" class="settings-input" <?php checked( $autoplay ); ?> />
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="autoplay_delay"><?php _e( 'Autoplay Delay (ms)', 'sss' ); ?></label></th>
				<td>
					<input type="number" id="autoplay_delay" name="gallery_settings[autoplay_delay]" value="<?php echo esc_attr( $autoplay_delay ); ?>" min="1000" step="1000" class="settings-input" />
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="loop"><?php _e( 'Loop', 'sss' ); ?></label></th>
				<td>
					<input type="hidden" name="gallery_settings[loop]" value="0" />
					<input type="checkbox" id="loop" name="gallery_settings[loop]" value="1" class="settings-input" <?php checked( $loop ); ?> />
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="pagination"><?php _e( 'Show Pagination', 'sss' ); ?></label></th>
				<td>
					<input type="hidden" name="gallery_settings[pagination]" value="0" />
					<input type="checkbox" id="pagination" name="gallery_settings[pagination]" value="1" class="settings-input" <?php checked( $pagination ); ?> />
          <p class="description">
						<?php _e( 'Activates the pagination dots below the slider', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="navigation"><?php _e( 'Show Navigation', 'sss' ); ?></label></th>
				<td>
					<input type="hidden" name="gallery_settings[navigation]" value="0" />
					<input type="checkbox" id="navigation" name="gallery_settings[navigation]" value="1" class="settings-input" <?php checked( $navigation ); ?> />
          <p class="description">
						<?php _e( 'Activates the navigation arrows on the slider', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="navigation_size"><?php _e( 'Navigation diameter (px)', 'sss' ); ?></label></th>
				<td>
					<input type="number" id="navigation_size" name="gallery_settings[navigation_size]" value="<?php echo esc_attr( $navigation_size ); ?>" min="0" class="settings-input" />
					<p class="description">
						<?php _e( 'Diameter of the navigation arrows. Leave blank to use the default sizes (20px). <strong>Note:</strong> take in consideration the padding around the arrows (8px).', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="auto_height"><?php _e( 'Auto Height', 'sss' ); ?></label></th>
				<td>
					<input type="checkbox" id="auto_height" name="gallery_settings[auto_height]" value="1" class="settings-input" <?php checked( $auto_height ); ?> />
          <p class="description">
						<?php _e( 'Adapts the slider wrapper height to the height of the currently active slide', 'sss' ); ?>
					</p> 
				</td>
			</tr>
			<!--tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="centered_slides"><?php _e( 'Centered Slides', 'sss' ); ?></label></th>
				<td>
					<input type="checkbox" id="centered_slides" name="gallery_settings[centered_slides]" value="1" class="settings-input" <?php checked( $centered_slides ); ?> />
				</td>
			</tr-->
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="effect"><?php _e( 'Effect', 'sss' ); ?></label></th>
				<td>
					<select id="effect" name="gallery_settings[effect]" class="settings-input">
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
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="keyboard"><?php _e( 'Keyboard Navigation', 'sss' ); ?></label></th>
				<td>
					<input type="hidden" name="gallery_settings[keyboard]" value="0" />
					<input type="checkbox" id="keyboard" name="gallery_settings[keyboard]" value="1" class="settings-input" <?php checked( $keyboard ); ?> />
          <p class="description">
					<?php _e( 'Enables navigation through slides using keyboard', 'sss' ); ?>
				</p> 
				</td>
			</tr>
			<!--tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="mousewheel"><?php _e( 'Mousewheel Control', 'sss' ); ?></label></th>
				<td>
					<input type="checkbox" id="mousewheel" name="gallery_settings[mousewheel]" value="1" class="settings-input" <?php checked( $mousewheel ); ?> />
				</td>
			</tr-->
			<tr class="settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="scrollbar"><?php _e( 'Show Scrollbar', 'sss' ); ?></label></th>
				<td>
					<input type="checkbox" id="scrollbar" name="gallery_settings[scrollbar]" value="1" class="settings-input" <?php checked( $scrollbar ); ?> />
          <p class="description">
						<?php _e( '<strong>Note:</strong> not working properly with "loop" option activated', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="caption-field settings-field" style="display: <?php echo $preset_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="use_caption"><?php _e( 'Use Caption', 'sss' ); ?></label></th>
				<td>
					<?php $use_caption = isset( $settings['use_caption'] ) ? boolval( $settings['use_caption'] ) : get_option( 'sss_default_use_caption', false ); ?>
					<input type="checkbox" id="use_caption" name="gallery_settings[use_caption]" value="1" class="caption-toggle" <?php checked( $use_caption ); ?> />
					<p class="description">
						<?php _e( 'Display image captions from WordPress media library.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="caption-settings settings-field" style="display: <?php echo ( $preset_mode === 'use_custom' && $use_caption ) ? 'table-row' : 'none'; ?>; ">
				<th><label for="caption_position"><?php _e( 'Caption Position', 'sss' ); ?></label></th>
				<td>
					<?php $caption_position = isset( $settings['caption_position'] ) ? $settings['caption_position'] : get_option( 'sss_default_caption_position', 'below_slide' ); ?>
					<select id="caption_position" name="gallery_settings[caption_position]">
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

	public function save_gallery_meta( $post_id ) {
		// Verify nonce
		if ( ! isset( $_POST['sss_nonce'] ) || ! wp_verify_nonce( $_POST['sss_nonce'], 'sss_nonce' ) ) {
			return;
		}

		// Save gallery images
		$images = array();
		if ( isset( $_POST['gallery_images'] ) ) {
			$images = ! empty( $_POST['gallery_images'] ) ? array_map( 'intval', explode( ',', sanitize_text_field( $_POST['gallery_images'] ) ) ) : array();
		}

		// Save gallery settings
		$settings = array();
		if ( isset( $_POST['gallery_settings'] ) ) {
			$settings = array(
				'preset_mode'              => isset( $_POST['gallery_settings']['preset_mode'] ) ? sanitize_text_field( $_POST['gallery_settings']['preset_mode'] ) : 'use_default',
				'breakpoints_preset_mode'  => isset( $_POST['gallery_settings']['breakpoints_preset_mode'] ) ? sanitize_text_field( $_POST['gallery_settings']['breakpoints_preset_mode'] ) : 'use_default',
				'slides_per_view'          => isset( $_POST['gallery_settings']['slides_per_view'] ) ? intval( $_POST['gallery_settings']['slides_per_view'] ) : 1,
				'space_between'            => isset( $_POST['gallery_settings']['space_between'] ) ? intval( $_POST['gallery_settings']['space_between'] ) : 10,
				'slide_height'             => isset( $_POST['gallery_settings']['slide_height'] ) ? sanitize_text_field( $_POST['gallery_settings']['slide_height'] ) : '',
				'autoplay'                 => ( isset( $_POST['gallery_settings']['autoplay'] ) && '1' === $_POST['gallery_settings']['autoplay'] ) ? 1 : 0,
				'autoplay_delay'           => isset( $_POST['gallery_settings']['autoplay_delay'] ) ? intval( $_POST['gallery_settings']['autoplay_delay'] ) : 5000,
				'loop'                     => ( isset( $_POST['gallery_settings']['loop'] ) && '1' === $_POST['gallery_settings']['loop'] ) ? 1 : 0,
				'pagination'               => ( isset( $_POST['gallery_settings']['pagination'] ) && '1' === $_POST['gallery_settings']['pagination'] ) ? 1 : 0,
				'navigation'               => ( isset( $_POST['gallery_settings']['navigation'] ) && '1' === $_POST['gallery_settings']['navigation'] ) ? 1 : 0,
				'navigation_size'          => isset( $_POST['gallery_settings']['navigation_size'] ) ? sanitize_text_field( $_POST['gallery_settings']['navigation_size'] ) : '',
				'auto_height'              => ( isset( $_POST['gallery_settings']['auto_height'] ) && '1' === $_POST['gallery_settings']['auto_height'] ) ? 1 : 0,
				'centered_slides'          => ( isset( $_POST['gallery_settings']['centered_slides'] ) && '1' === $_POST['gallery_settings']['centered_slides'] ) ? 1 : 0,
				'effect'                   => isset( $_POST['gallery_settings']['effect'] ) ? sanitize_text_field( $_POST['gallery_settings']['effect'] ) : 'slide',
				'keyboard'                 => ( isset( $_POST['gallery_settings']['keyboard'] ) && '1' === $_POST['gallery_settings']['keyboard'] ) ? 1 : 0,
				'mousewheel'               => ( isset( $_POST['gallery_settings']['mousewheel'] ) && '1' === $_POST['gallery_settings']['mousewheel'] ) ? 1 : 0,
				'scrollbar'                => ( isset( $_POST['gallery_settings']['scrollbar'] ) && '1' === $_POST['gallery_settings']['scrollbar'] ) ? 1 : 0,
				'lightbox'                 => ( isset( $_POST['gallery_settings']['lightbox'] ) && '1' === $_POST['gallery_settings']['lightbox'] ) ? 1 : 0,
				'use_caption'              => ( isset( $_POST['gallery_settings']['use_caption'] ) && '1' === $_POST['gallery_settings']['use_caption'] ) ? 1 : 0,
				'caption_position'         => isset( $_POST['gallery_settings']['caption_position'] ) ? sanitize_text_field( $_POST['gallery_settings']['caption_position'] ) : 'below_slide',
				'glightbox_mode'           => isset( $_POST['gallery_settings']['glightbox_mode'] ) ? sanitize_text_field( $_POST['gallery_settings']['glightbox_mode'] ) : 'use_default',
				'glightbox_open_close_effect' => isset( $_POST['gallery_settings']['glightbox_open_close_effect'] ) ? sanitize_text_field( $_POST['gallery_settings']['glightbox_open_close_effect'] ) : 'zoom',
				'glightbox_slide_effect'   => isset( $_POST['gallery_settings']['glightbox_slide_effect'] ) ? sanitize_text_field( $_POST['gallery_settings']['glightbox_slide_effect'] ) : 'slide',
				'glightbox_more_length'    => isset( $_POST['gallery_settings']['glightbox_more_length'] ) ? intval( $_POST['gallery_settings']['glightbox_more_length'] ) : 150,
				'glightbox_desc_position'  => isset( $_POST['gallery_settings']['glightbox_desc_position'] ) ? sanitize_text_field( $_POST['gallery_settings']['glightbox_desc_position'] ) : 'bottom',
				'glightbox_loop'           => ( isset( $_POST['gallery_settings']['glightbox_loop'] ) && '1' === $_POST['gallery_settings']['glightbox_loop'] ) ? 1 : 0,
			);

			// Save breakpoints
			if ( isset( $_POST['gallery_settings']['breakpoints'] ) && is_array( $_POST['gallery_settings']['breakpoints'] ) ) {
				$breakpoints = array();
				foreach ( $_POST['gallery_settings']['breakpoints'] as $bp ) {
					if ( isset( $bp['breakpoint'] ) && $bp['breakpoint'] !== '' ) {
						$breakpoints[] = array(
							'breakpoint'      => intval( $bp['breakpoint'] ),
							'slides_per_view' => isset( $bp['slides_per_view'] ) ? intval( $bp['slides_per_view'] ) : 1,
							'space_between'   => isset( $bp['space_between'] ) ? intval( $bp['space_between'] ) : 0,
						);
					}
				}
				// Sort by breakpoint in descending order (larger breakpoints take precedence)
				usort( $breakpoints, function( $a, $b ) {
					return $b['breakpoint'] <=> $a['breakpoint'];
				});
				$settings['breakpoints'] = $breakpoints;
			}
		}

		// Save to custom database table
		Swiper_Slider_Database::save_gallery( $post_id, $images, $settings );
	}

	public function set_gallery_columns( $columns ) {
		$columns['swiper_images_count'] = __( 'Images', 'sss' );
		$columns['shortcode']            = __( 'Shortcode', 'sss' );
		return $columns;
	}

	public function display_gallery_column( $column, $post_id ) {
		switch ( $column ) {
			case 'swiper_images_count':
				$images = get_post_meta( $post_id, '_gallery_images', true );
				$count  = is_array( $images ) ? count( $images ) : 0;
				echo esc_html( $count );
				break;
			case 'shortcode':
				?>
				<input type="text" readonly value="[sss id=&quot;<?php echo esc_attr( $post_id ); ?>&quot;]" style="width: 100%; padding: 5px;" />
				<?php
				break;
		}
	}

	public function enqueue_admin_scripts( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		global $post;
		if ( ! isset( $post ) || 'sss' !== $post->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script(
			'sss-admin',
			SSS_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			SSS_VERSION,
			true
		);
		wp_enqueue_style(
			'sss-admin',
			SSS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			SSS_VERSION
		);
	}

	public function render_glightbox_metabox( $post ) {
		$gallery_data = Swiper_Slider_Database::get_gallery( $post->ID );
		$settings = $gallery_data ? $gallery_data['settings'] : array();

		// GLightbox settings
		$lightbox = isset( $settings['lightbox'] ) ? boolval( $settings['lightbox'] ) : Swiper_Slider_Database::get_option( 'sss_default_lightbox', false );
		$glightbox_mode = isset( $settings['glightbox_mode'] ) ? $settings['glightbox_mode'] : 'use_default';
		$glightbox_open_effect = isset( $settings['glightbox_open_effect'] ) ? $settings['glightbox_open_effect'] : (isset( $settings['glightbox_open_close_effect'] ) ? $settings['glightbox_open_close_effect'] : 'zoom');
		$glightbox_slide_effect = isset( $settings['glightbox_slide_effect'] ) ? $settings['glightbox_slide_effect'] : 'slide';
		$glightbox_more_length = isset( $settings['glightbox_more_length'] ) ? intval( $settings['glightbox_more_length'] ) : 150;
		$glightbox_desc_position = isset( $settings['glightbox_desc_position'] ) ? $settings['glightbox_desc_position'] : 'bottom';
		$glightbox_loop = isset( $settings['glightbox_loop'] ) ? boolval( $settings['glightbox_loop'] ) : true;

		?>
		<table class="form-table">
			<tr>
				<th><label for="lightbox"><?php _e( 'Lightbox', 'sss' ); ?></label></th>
				<td>
					<input type="checkbox" id="lightbox" name="gallery_settings[lightbox]" value="1" <?php checked( $lightbox ); ?> />
					<p class="description">
						<?php _e( 'Enable GLightbox to open slides in a lightbox.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th><label for="glightbox_mode"><?php _e( 'GLightbox Mode', 'sss' ); ?></label></th>
				<td>
					<select id="glightbox_mode" name="gallery_settings[glightbox_mode]" class="glightbox-mode-selector">
						<option value="use_default" <?php selected( $glightbox_mode, 'use_default' ); ?>>
							<?php _e( 'Use Default (Swiper Library)', 'sss' ); ?>
						</option>
						<option value="use_general" <?php selected( $glightbox_mode, 'use_general' ); ?>>
							<?php _e( 'Use General (Plugin Settings)', 'sss' ); ?>
						</option>
						<option value="use_custom" <?php selected( $glightbox_mode, 'use_custom' ); ?>>
							<?php _e( 'Use Custom (Custom Below)', 'sss' ); ?>
						</option>
					</select>
					<p class="description">
						<?php _e( 'Choose where to get GLightbox settings: library default, plugin global settings, or custom settings below.', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="glightbox-settings-field" style="display: <?php echo $glightbox_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="glightbox_open_close_effect"><?php _e( 'Open/Close Effect', 'sss' ); ?></label></th>
				<td>
					<select id="glightbox_open_close_effect" name="gallery_settings[glightbox_open_close_effect]" class="glightbox-settings-input">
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
			<tr class="glightbox-settings-field" style="display: <?php echo $glightbox_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="glightbox_slide_effect"><?php _e( 'Slide Effect', 'sss' ); ?></label></th>
				<td>
					<select id="glightbox_slide_effect" name="gallery_settings[glightbox_slide_effect]" class="glightbox-settings-input">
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
			<tr class="glightbox-settings-field" style="display: <?php echo $glightbox_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="glightbox_more_length"><?php _e( 'Description Length', 'sss' ); ?></label></th>
				<td>
					<input type="number" id="glightbox_more_length" name="gallery_settings[glightbox_more_length]" value="<?php echo esc_attr( $glightbox_more_length ); ?>" min="50" class="glightbox-settings-input" />
					<p class="description">
						<?php _e( 'Number of characters before truncating the description with "...read more"', 'sss' ); ?>
					</p>
				</td>
			</tr>
			<tr class="glightbox-settings-field" style="display: <?php echo $glightbox_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="glightbox_desc_position"><?php _e( 'Description Position', 'sss' ); ?></label></th>
				<td>
					<select id="glightbox_desc_position" name="gallery_settings[glightbox_desc_position]" class="glightbox-settings-input">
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
			<tr class="glightbox-settings-field" style="display: <?php echo $glightbox_mode === 'use_custom' ? 'table-row' : 'none'; ?>;">
				<th><label for="glightbox_loop"><?php _e( 'Loop', 'sss' ); ?></label></th>
				<td>
					<input type="checkbox" id="glightbox_loop" name="gallery_settings[glightbox_loop]" value="1" class="glightbox-settings-input" <?php checked( $glightbox_loop ); ?> />
					<p class="description">
						<?php _e( 'Enable looping in the lightbox gallery.', 'sss' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	public function render_breakpoints_metabox( $post ) {
		$gallery_data = Swiper_Slider_Database::get_gallery( $post->ID );
		$settings = $gallery_data ? $gallery_data['settings'] : array();
		
		// Get breakpoints preset mode
		$breakpoints_preset_mode = isset( $settings['breakpoints_preset_mode'] ) ? $settings['breakpoints_preset_mode'] : 'use_default';
		$breakpoints = isset( $settings['breakpoints'] ) ? $settings['breakpoints'] : array();

		$default_breakpoints = array(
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

		if ( empty( $breakpoints ) ) {
			$breakpoints = $default_breakpoints;
		}

		?>
		<div class="sss-breakpoints">
			<table class="form-table">
				<tr>
					<th><label for="breakpoints_preset_mode"><?php _e( 'Breakpoints Preset', 'sss' ); ?></label></th>
					<td>
						<select id="breakpoints_preset_mode" name="gallery_settings[breakpoints_preset_mode]" class="swiper-breakpoints-preset-selector">
							<option value="use_default" <?php selected( $breakpoints_preset_mode, 'use_default' ); ?>>
								<?php _e( 'Use Default (Swiper Library)', 'sss' ); ?>
							</option>
							<option value="use_general" <?php selected( $breakpoints_preset_mode, 'use_general' ); ?>>
								<?php _e( 'Use General (Plugin Settings)', 'sss' ); ?>
							</option>
							<option value="use_custom" <?php selected( $breakpoints_preset_mode, 'use_custom' ); ?>>
								<?php _e( 'Use Custom (Custom Below)', 'sss' ); ?>
							</option>
						</select>
						<p class="description">
							<?php _e( 'Choose where to get breakpoints: Swiper default, plugin global settings, or custom breakpoints below.', 'sss' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<div id="breakpoints-container-wrapper" style="display: <?php echo $breakpoints_preset_mode === 'use_custom' ? 'block' : 'none'; ?>;">
				<p class="sss-help-text"><?php _e( 'Configure breakpoints for responsive views. Larger breakpoint values take precedence.', 'sss' ); ?></p>
				<table class="swiper-breakpoints-table">
					<thead>
						<tr>
							<th><?php _e( 'Breakpoint (px)', 'sss' ); ?></th>
							<th><?php _e( 'Slides Per View', 'sss' ); ?></th>
							<th><?php _e( 'Space Between (px)', 'sss' ); ?></th>
							<th><?php _e( 'Action', 'sss' ); ?></th>
						</tr>
					</thead>
					<tbody id="breakpoints-container">
						<?php foreach ( $breakpoints as $index => $bp ) : ?>
							<tr class="breakpoint-row">
								<td>
								<input type="number" class="breakpoint-input" name="gallery_settings[breakpoints][<?php echo $index; ?>][breakpoint]" value="<?php echo esc_attr( isset( $bp['breakpoint'] ) ? $bp['breakpoint'] : '' ); ?>" min="0" />
								</td>
								<td>
									<input type="number" class="slides-per-view-input" name="gallery_settings[breakpoints][<?php echo $index; ?>][slides_per_view]" value="<?php echo esc_attr( isset( $bp['slides_per_view'] ) ? $bp['slides_per_view'] : '' ); ?>" min="1" max="10" />
								</td>
								<td>
									<input type="number" class="space-between-input" name="gallery_settings[breakpoints][<?php echo $index; ?>][space_between]" value="<?php echo esc_attr( isset( $bp['space_between'] ) ? $bp['space_between'] : '' ); ?>" min="0" step="5" />
								</td>
								<td>
									<button type="button" class="button remove-breakpoint">×</button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<button type="button" id="add-breakpoint" class="button button-primary" style="margin-top: 15px;">
					<?php _e( 'Add Breakpoint', 'sss' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	public function add_breakpoints_template() {
		global $post;
		if ( ! isset( $post ) || 'sss' !== $post->post_type ) {
			return;
		}
		?>
		<script type="text/html" id="breakpoint-row-template">
			<tr class="breakpoint-row">
				<td>
					<input type="number" class="breakpoint-input" name="gallery_settings[breakpoints][__INDEX__][breakpoint]" value="" min="0" />
				</td>
				<td>
					<input type="number" class="slides-per-view-input" name="gallery_settings[breakpoints][__INDEX__][slides_per_view]" value="1" min="1" max="10" />
				</td>
				<td>
					<input type="number" class="space-between-input" name="gallery_settings[breakpoints][__INDEX__][space_between]" value="0" min="0" step="5" />
				</td>
				<td>
					<button type="button" class="button remove-breakpoint">×</button>
				</td>
			</tr>
		</script>
		<?php
	}
}


