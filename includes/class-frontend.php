<?php
/**
 * Frontend Class - Handles Slider Display and Shortcode
 */

class Swiper_Slider_Frontend {

	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_shortcode( 'sss', array( $this, 'render_slider_shortcode' ) );
	}

	public function enqueue_scripts() {
		// Get CDN URLs from settings
		$swiper_css_url    = Swiper_Slider_Database::get_option( 'sss_swiper_css_url', '' );
		$swiper_js_url     = Swiper_Slider_Database::get_option( 'sss_swiper_js_url', '' );
		$glightbox_css_url = Swiper_Slider_Database::get_option( 'sss_glightbox_css_url', '' );
		$glightbox_js_url  = Swiper_Slider_Database::get_option( 'sss_glightbox_js_url', '' );

		// Use CDN URLs if provided, otherwise use local files from assets folder
		if ( empty( $swiper_css_url ) ) {
			$swiper_css_url = SSS_PLUGIN_URL . 'assets/css/vendor/swiper-bundle.min.css';
		}
		if ( empty( $swiper_js_url ) ) {
			$swiper_js_url = SSS_PLUGIN_URL . 'assets/js/vendor/swiper-bundle.min.js';
		}
		if ( empty( $glightbox_css_url ) ) {
			$glightbox_css_url = SSS_PLUGIN_URL . 'assets/css/vendor/glightbox.min.css';
		}
		if ( empty( $glightbox_js_url ) ) {
			$glightbox_js_url = SSS_PLUGIN_URL . 'assets/js/vendor/glightbox.min.js';
		}

		// Enqueue Swiper CSS
		wp_enqueue_style(
			'swiper',
			$swiper_css_url,
			array(),
			SSS_VERSION
		);

		// Enqueue Swiper JS
		wp_enqueue_script(
			'swiper',
			$swiper_js_url,
			array(),
			SSS_VERSION,
			true
		);

		// Enqueue GLightbox CSS
		wp_enqueue_style(
			'glightbox',
			$glightbox_css_url,
			array(),
			SSS_VERSION
		);

		// Enqueue GLightbox JS
		wp_enqueue_script(
			'glightbox',
			$glightbox_js_url,
			array(),
			SSS_VERSION,
			true
		);

		// Enqueue plugin CSS
		wp_enqueue_style(
			'sss',
			SSS_PLUGIN_URL . 'assets/css/slider.css',
			array( 'swiper', 'glightbox' ),
			SSS_VERSION
		);

		// Enqueue plugin JS
		wp_enqueue_script(
			'sss',
			SSS_PLUGIN_URL . 'assets/js/slider.js',
			array( 'swiper', 'glightbox' ),
			SSS_VERSION,
			true
		);

		// Add main color and styling CSS
		$main_color = Swiper_Slider_Database::get_option( 'sss_main_color', '#333333' );
		$slides_border_radius = Swiper_Slider_Database::get_option( 'sss_slides_border_radius', '8' );
		$pagination_dot_diameter = Swiper_Slider_Database::get_option( 'sss_pagination_dot_diameter', '12' );
		$scrollbar_height = Swiper_Slider_Database::get_option( 'sss_scrollbar_height', '6' );
		$navigation_size = Swiper_Slider_Database::get_option( 'sss_default_navigation_size', '' );

		$navigation_css_vars = '';
		if ( '' !== $navigation_size ) {
			$navigation_css_vars .= "\n\t\t\t--sg-nav-size: " . intval( $navigation_size ) . "px;";
		}

		$color_css = ":root { 
			--sg-main-color: " . esc_attr( $main_color ) . "; 
			--sg-slides-border-radius: " . intval( $slides_border_radius ) . "px;
			--sg-pagination-dot-diameter: " . intval( $pagination_dot_diameter ) . "px;
			--sg-scrollbar-height: " . intval( $scrollbar_height ) . "px;
			" . $navigation_css_vars . "
		}
		.sss-wrapper .swiper-slide img { border-radius: var(--sg-slides-border-radius); }
    .sss-wrapper .swiper-slide-caption-inside { border-radius: 0 0 var(--sg-slides-border-radius) var(--sg-slides-border-radius); }
		.sss-wrapper .swiper-scrollbar { height: var(--sg-scrollbar-height); }
		.sss-wrapper .swiper-scrollbar-drag { background-color: var(--sg-main-color); }
		.sss-wrapper .swiper-scrollbar-drag:hover { background-color: var(--sg-main-color); opacity: 0.8; }
		.sss-wrapper .swiper-pagination-bullet { 
			background-color: var(--sg-main-color); 
			width: var(--sg-pagination-dot-diameter);
			height: var(--sg-pagination-dot-diameter);
			margin: 0 calc(var(--sg-pagination-dot-diameter) / 2.4);
		}
		.sss-wrapper .swiper-pagination-bullet-active { 
			background-color: var(--sg-main-color);
			width: calc(var(--sg-pagination-dot-diameter) * 2.5);
		}
		.sss-wrapper .swiper-button-prev,
		.sss-wrapper .swiper-button-next { 
			background-color: var(--sg-main-color);
		}
		.sss-wrapper .swiper-button-prev:hover,
		.sss-wrapper .swiper-button-next:hover { background-color: var(--sg-main-color); opacity: 0.8; }";
		wp_add_inline_style( 'sss', $color_css );

		// Enqueue custom CSS if enabled
		$custom_css_enabled = Swiper_Slider_Database::get_option( 'sss_custom_css_enabled', false );
		if ( $custom_css_enabled ) {
			$custom_css = Swiper_Slider_Database::get_option( 'sss_custom_css', '' );
			wp_add_inline_style( 'sss', $custom_css );
		}
	}

	public function render_slider_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => 0,
				'class' => '',
			),
			$atts,
			'sss'
		);

		$gallery_id = intval( $atts['id'] );

		if ( empty( $gallery_id ) ) {
			return '<p>' . __( 'Slider ID is missing', 'sss' ) . '</p>';
		}

		$post = get_post( $gallery_id );
		if ( ! $post || 'sss' !== $post->post_type ) {
			return '<p>' . __( 'Slider not found', 'sss' ) . '</p>';
		}

		// Get gallery images and settings from custom database table
		$gallery_data = Swiper_Slider_Database::get_gallery( $gallery_id );
		$images   = $gallery_data ? $gallery_data['images'] : array();
		$settings = $gallery_data ? $gallery_data['settings'] : array();

		if ( empty( $images ) || ! is_array( $images ) ) {
			return '<p>' . __( 'No images in this slider', 'sss' ) . '</p>';
		}

		// Determine which settings to use based on preset mode
		$preset_mode = isset( $settings['preset_mode'] ) ? $settings['preset_mode'] : 'use_default';
		$breakpoints_preset_mode = isset( $settings['breakpoints_preset_mode'] ) ? $settings['breakpoints_preset_mode'] : 'use_default';
		$glightbox_mode = isset( $settings['glightbox_mode'] ) ? $settings['glightbox_mode'] : 'use_default';
		
		if ( $preset_mode === 'use_general' ) {
			// Use global plugin settings
			$merged_settings = $this->get_general_settings();
		} elseif ( $preset_mode === 'use_custom' ) {
			// Use gallery-specific custom settings
			$merged_settings = $this->merge_settings( $settings );
		} else {
			// Use default Swiper library settings
			$merged_settings = $this->get_default_settings( $settings );
		}

		// Always use the gallery-specific lightbox setting, regardless of preset mode
		if ( isset( $settings['lightbox'] ) ) {
			$merged_settings['lightbox'] = boolval( $settings['lightbox'] );
		}
		
		// Handle GLightbox-specific preset mode
		if ( $glightbox_mode === 'use_general' ) {
			// Use plugin global GLightbox settings
			$general_settings = $this->get_general_settings();
			$merged_settings['glightbox_open_close_effect'] = $general_settings['glightbox_open_close_effect'];
			$merged_settings['glightbox_open_effect'] = $general_settings['glightbox_open_effect'];
			$merged_settings['glightbox_close_effect'] = $general_settings['glightbox_close_effect'];
			$merged_settings['glightbox_slide_effect'] = $general_settings['glightbox_slide_effect'];
			$merged_settings['glightbox_more_length'] = $general_settings['glightbox_more_length'];
			$merged_settings['glightbox_desc_position'] = $general_settings['glightbox_desc_position'];
			$merged_settings['glightbox_loop'] = $general_settings['glightbox_loop'];
		} elseif ( $glightbox_mode === 'use_custom' ) {
			// Use gallery-specific GLightbox settings from post meta
			if ( isset( $settings['glightbox_open_close_effect'] ) ) {
				$merged_settings['glightbox_open_effect'] = sanitize_text_field( $settings['glightbox_open_close_effect'] );
				$merged_settings['glightbox_close_effect'] = sanitize_text_field( $settings['glightbox_open_close_effect'] );
			}
			if ( isset( $settings['glightbox_slide_effect'] ) ) {
				$merged_settings['glightbox_slide_effect'] = sanitize_text_field( $settings['glightbox_slide_effect'] );
			}
			if ( isset( $settings['glightbox_more_length'] ) ) {
				$merged_settings['glightbox_more_length'] = intval( $settings['glightbox_more_length'] );
			}
			if ( isset( $settings['glightbox_desc_position'] ) ) {
				$merged_settings['glightbox_desc_position'] = sanitize_text_field( $settings['glightbox_desc_position'] );
			}
			if ( isset( $settings['glightbox_loop'] ) ) {
				$merged_settings['glightbox_loop'] = boolval( $settings['glightbox_loop'] );
			}
		}
		// else: use_default - keep whatever is already in merged_settings
		
		// Determine which breakpoints to use
		if ( $breakpoints_preset_mode === 'use_general' ) {
			// Use global plugin breakpoints
			$breakpoints = $this->get_general_breakpoints();
		} elseif ( $breakpoints_preset_mode === 'use_custom' ) {
			// Use gallery-specific custom breakpoints
			$breakpoints = isset( $settings['breakpoints'] ) ? $settings['breakpoints'] : array();
		} else {
			// No breakpoints (use_default)
			$breakpoints = array();
		}

		// Generate unique ID for multiple galleries on same page
		$unique_id = 'sss-' . $gallery_id;

		// Prepare breakpoints JSON for frontend
		$breakpoints_json = ! empty( $breakpoints ) ? wp_json_encode( $breakpoints ) : '';

		// Build gallery HTML
		ob_start();
		
		// Generate inline CSS for slide height if set
		// Skip slide height for special effects (cube, flip, fade) as they need full container height
		$inline_css = '';
		$is_special_effect = in_array( $merged_settings['effect'], array( 'cube', 'flip', 'fade' ) );
		if ( ! empty( $merged_settings['slide_height'] ) && ! $is_special_effect ) {
			$height_value = intval( $merged_settings['slide_height'] );
			$inline_css = "#" . esc_attr( $unique_id ) . " .swiper-slide { height: " . intval( $height_value ) . "px; }";
		}
		
		?>
		<?php if ( ! empty( $inline_css ) ) : ?>
			<style><?php echo $inline_css; ?></style>
		<?php endif; ?>
		<?php
		$wrapper_style = '';
		if ( '' !== $merged_settings['navigation_size'] ) {
			$wrapper_style .= '--sg-nav-size: ' . intval( $merged_settings['navigation_size'] ) . 'px;';
		}
		?>
		<div class="sss-wrapper<?php echo ! empty( $atts['class'] ) ? ' ' . esc_attr( $atts['class'] ) : ''; ?>" id="<?php echo esc_attr( $unique_id ); ?>-wrapper" data-gallery-id="<?php echo esc_attr( $gallery_id ); ?>" data-effect="<?php echo esc_attr( $merged_settings['effect'] ); ?>" data-lightbox="<?php echo esc_attr( $merged_settings['lightbox'] ? 'true' : 'false' ); ?>" data-use-caption="<?php echo esc_attr( $merged_settings['use_caption'] ? 'true' : 'false' ); ?>" data-caption-position="<?php echo esc_attr( $merged_settings['caption_position'] ); ?>" data-glightbox-mode="<?php echo esc_attr( $merged_settings['glightbox_mode'] ); ?>" data-glightbox-open-effect="<?php echo esc_attr( $merged_settings['glightbox_open_effect'] ); ?>" data-glightbox-close-effect="<?php echo esc_attr( $merged_settings['glightbox_close_effect'] ); ?>" data-glightbox-slide-effect="<?php echo esc_attr( $merged_settings['glightbox_slide_effect'] ); ?>" data-glightbox-more-length="<?php echo esc_attr( $merged_settings['glightbox_more_length'] ); ?>" data-glightbox-desc-position="<?php echo esc_attr( $merged_settings['glightbox_desc_position'] ); ?>" data-glightbox-loop="<?php echo esc_attr( $merged_settings['glightbox_loop'] ? 'true' : 'false' ); ?>"<?php echo $wrapper_style ? ' style="' . esc_attr( trim( $wrapper_style ) ) . '"' : ''; ?>>
			<div class="swiper swiper-container" id="<?php echo esc_attr( $unique_id ); ?>" 
				data-slides-per-view="<?php echo esc_attr( $merged_settings['slides_per_view'] ); ?>"
				data-space-between="<?php echo esc_attr( $merged_settings['space_between'] ); ?>"
				data-autoplay="<?php echo esc_attr( $merged_settings['autoplay'] ? 'true' : 'false' ); ?>"
				data-autoplay-delay="<?php echo esc_attr( $merged_settings['autoplay_delay'] ); ?>"
				data-loop="<?php echo esc_attr( $merged_settings['loop'] ? 'true' : 'false' ); ?>"
				data-pagination="<?php echo esc_attr( $merged_settings['pagination'] ? 'true' : 'false' ); ?>"
				data-navigation="<?php echo esc_attr( $merged_settings['navigation'] ? 'true' : 'false' ); ?>"
				data-auto-height="<?php echo esc_attr( $merged_settings['auto_height'] ? 'true' : 'false' ); ?>"
				data-centered-slides="<?php echo esc_attr( $merged_settings['centered_slides'] ? 'true' : 'false' ); ?>"
				data-effect="<?php echo esc_attr( $merged_settings['effect'] ); ?>"
				data-keyboard="<?php echo esc_attr( $merged_settings['keyboard'] ? 'true' : 'false' ); ?>"
				data-mousewheel="<?php echo esc_attr( $merged_settings['mousewheel'] ? 'true' : 'false' ); ?>"
				data-scrollbar="<?php echo esc_attr( $merged_settings['scrollbar'] ? 'true' : 'false' ); ?>"
				data-breakpoints="<?php echo $breakpoints_json ? esc_attr( $breakpoints_json ) : ''; ?>">
				
				<div class="swiper-wrapper">
					<?php
					foreach ( $images as $image_id ) {
						$image_url = wp_get_attachment_url( $image_id );
						$image_alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
						// Get image caption
						$image_caption = '';
						$image_description = '';
						$attachment = get_post( $image_id );
						if ( $attachment ) {
							// Caption from post_excerpt
							if ( ! empty( $attachment->post_excerpt ) ) {
								$image_caption = $attachment->post_excerpt;
							}
							// Description from post_content
							if ( ! empty( $attachment->post_content ) ) {
								$image_description = $attachment->post_content;
							}
						}
						?>
						<div class="swiper-slide" data-image-id="<?php echo esc_attr( $image_id ); ?>"<?php echo $image_description ? ' data-description="' . esc_attr( $image_description ) . '"' : ''; ?>>
							<?php if ( $merged_settings['use_caption'] && 'above_slide' === $merged_settings['caption_position'] && ! empty( $image_caption ) ) : ?>
								<div class="swiper-caption-above">
									<?php echo wp_kses_post( $image_caption ); ?>
								</div>
							<?php endif; ?>
							<?php if ( $merged_settings['use_caption'] && 'inside_slide' === $merged_settings['caption_position'] && ! empty( $image_caption ) ) : ?>
								<div class="swiper-slide-inner">
							<?php endif; ?>
								<?php if ( $merged_settings['lightbox'] ) : ?>
									<a href="<?php echo esc_url( $image_url ); ?>" class="glightbox" data-gallery="gallery-<?php echo esc_attr( $gallery_id ); ?>" data-desc-position="<?php echo esc_attr( $merged_settings['glightbox_desc_position'] ); ?>"<?php echo $image_description ? ' title="' . esc_attr( $image_description ) . '"' : ''; ?>>
										<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ); ?>" loading="lazy" />
									</a>
								<?php else : ?>
									<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $image_alt ); ?>" loading="lazy" />
								<?php endif; ?>
							<?php if ( $merged_settings['use_caption'] && 'inside_slide' === $merged_settings['caption_position'] && ! empty( $image_caption ) ) : ?>
								</div>
								<div class="swiper-slide-caption-inside">
									<?php echo wp_kses_post( $image_caption ); ?>
								</div>
							<?php endif; ?>
							<?php if ( $merged_settings['use_caption'] && 'below_slide' === $merged_settings['caption_position'] && ! empty( $image_caption ) ) : ?>
								<div class="swiper-slide-caption-below">
									<?php echo wp_kses_post( $image_caption ); ?>
								</div>
							<?php endif; ?>
						</div>
						<?php
				}
				?>
			</div>

		<?php if ( $merged_settings['pagination'] ) : ?>
			<div class="swiper-pagination"></div>
		<?php endif; ?>

		<?php if ( $merged_settings['navigation'] ) : ?>
			<div class="swiper-button-prev"></div>
			<div class="swiper-button-next"></div>
		<?php endif; ?>

		<?php if ( $merged_settings['scrollbar'] ) : ?>
			<div class="swiper-scrollbar"></div>
		<?php endif; ?>
		</div>
	</div>
	<?php

	$html = ob_get_clean();

	return $html;
}

/**
 * Get general settings from plugin options
 */
private function get_general_settings() {
		return array(
			'slides_per_view' => intval( Swiper_Slider_Database::get_option( 'sss_default_slides_per_view', 1 ) ),
			'space_between'   => intval( Swiper_Slider_Database::get_option( 'sss_default_space_between', 10 ) ),
			'slide_height'    => sanitize_text_field( Swiper_Slider_Database::get_option( 'sss_default_slide_height', '' ) ),
			'autoplay'        => boolval( Swiper_Slider_Database::get_option( 'sss_default_autoplay', false ) ),
			'autoplay_delay'  => intval( Swiper_Slider_Database::get_option( 'sss_default_autoplay_delay', 5000 ) ),
			'loop'            => boolval( Swiper_Slider_Database::get_option( 'sss_default_loop', true ) ),
			'pagination'      => boolval( Swiper_Slider_Database::get_option( 'sss_default_pagination', true ) ),
			'navigation'      => boolval( Swiper_Slider_Database::get_option( 'sss_default_navigation', true ) ),
			'navigation_size' => sanitize_text_field( Swiper_Slider_Database::get_option( 'sss_default_navigation_size', '' ) ),
			'auto_height'     => boolval( Swiper_Slider_Database::get_option( 'sss_default_auto_height', false ) ),
			'centered_slides' => boolval( Swiper_Slider_Database::get_option( 'sss_default_centered_slides', false ) ),
			'effect'          => sanitize_text_field( Swiper_Slider_Database::get_option( 'sss_default_effect', 'slide' ) ),
			'keyboard'        => boolval( Swiper_Slider_Database::get_option( 'sss_default_keyboard', true ) ),
			'mousewheel'      => boolval( Swiper_Slider_Database::get_option( 'sss_default_mousewheel', false ) ),
			'scrollbar'       => boolval( Swiper_Slider_Database::get_option( 'sss_default_scrollbar', false ) ),
			'lightbox'        => boolval( Swiper_Slider_Database::get_option( 'sss_default_lightbox', false ) ),
			'use_caption'     => boolval( Swiper_Slider_Database::get_option( 'sss_default_use_caption', false ) ),
			'caption_position' => sanitize_text_field( Swiper_Slider_Database::get_option( 'sss_default_caption_position', 'below_slide' ) ),
			'glightbox_mode'  => 'use_general',
      'glightbox_open_effect'  => sanitize_text_field( Swiper_Slider_Database::get_option( 'sss_default_glightbox_open_close_effect', 'zoom' ) ),
      'glightbox_close_effect' => sanitize_text_field( Swiper_Slider_Database::get_option( 'sss_default_glightbox_open_close_effect', 'zoom' ) ),
      'glightbox_slide_effect' => sanitize_text_field( Swiper_Slider_Database::get_option( 'sss_default_glightbox_slide_effect', 'slide' ) ),
      'glightbox_more_length'  => intval( Swiper_Slider_Database::get_option( 'sss_default_glightbox_more_length', 150 ) ),
      'glightbox_desc_position' => sanitize_text_field( Swiper_Slider_Database::get_option( 'sss_default_glightbox_desc_position', 'bottom' ) ),
      'glightbox_loop' => boolval( Swiper_Slider_Database::get_option( 'sss_default_glightbox_loop', true ) )
    );
	}

	/**
	 * Get default settings (Swiper library defaults)
	 */
	private function get_default_settings( $gallery_settings = array() ) {
		// Extract custom settings from gallery if available
		$custom = isset( $gallery_settings ) ? (array) $gallery_settings : array();
		
		return array(
			'slides_per_view' => isset( $custom['slides_per_view'] ) ? intval( $custom['slides_per_view'] ) : 1,
			'space_between'   => isset( $custom['space_between'] ) ? intval( $custom['space_between'] ) : 0,
			'slide_height'    => isset( $custom['slide_height'] ) ? sanitize_text_field( $custom['slide_height'] ) : '',
			'autoplay'        => isset( $custom['autoplay'] ) ? boolval( $custom['autoplay'] ) : false,
			'autoplay_delay'  => isset( $custom['autoplay_delay'] ) ? intval( $custom['autoplay_delay'] ) : 5000,
			'loop'            => isset( $custom['loop'] ) ? boolval( $custom['loop'] ) : true,
			'pagination'      => isset( $custom['pagination'] ) ? boolval( $custom['pagination'] ) : true,
			'navigation'      => isset( $custom['navigation'] ) ? boolval( $custom['navigation'] ) : true,
			'navigation_size' => isset( $custom['navigation_size'] ) ? sanitize_text_field( $custom['navigation_size'] ) : '',
			'auto_height'     => isset( $custom['auto_height'] ) ? boolval( $custom['auto_height'] ) : false,
			'centered_slides' => isset( $custom['centered_slides'] ) ? boolval( $custom['centered_slides'] ) : false,
			'effect'          => isset( $custom['effect'] ) ? sanitize_text_field( $custom['effect'] ) : 'slide',
			'keyboard'        => isset( $custom['keyboard'] ) ? boolval( $custom['keyboard'] ) : true,
			'mousewheel'      => isset( $custom['mousewheel'] ) ? boolval( $custom['mousewheel'] ) : false,
			'scrollbar'       => isset( $custom['scrollbar'] ) ? boolval( $custom['scrollbar'] ) : false,
			'lightbox'        => isset( $custom['lightbox'] ) ? boolval( $custom['lightbox'] ) : false,
			'use_caption'     => isset( $custom['use_caption'] ) ? boolval( $custom['use_caption'] ) : false,
			'caption_position' => isset( $custom['caption_position'] ) ? sanitize_text_field( $custom['caption_position'] ) : 'below_slide',
			'glightbox_mode'  => 'use_default',
			'glightbox_open_effect'  => 'zoom',
			'glightbox_close_effect' => 'zoom',
			'glightbox_slide_effect' => 'slide',
			'glightbox_more_length'  => 150,
			'glightbox_desc_position' => 'bottom',
			'glightbox_loop' => true,
		);
	}

	/**
	 * Merge gallery-specific custom settings
	 */
	private function merge_settings( $settings ) {
		return array(
			'slides_per_view' => isset( $settings['slides_per_view'] ) ? intval( $settings['slides_per_view'] ) : 1,
			'space_between'   => isset( $settings['space_between'] ) ? intval( $settings['space_between'] ) : 10,
			'slide_height'    => isset( $settings['slide_height'] ) ? sanitize_text_field( $settings['slide_height'] ) : '',
			'autoplay'        => isset( $settings['autoplay'] ) ? boolval( $settings['autoplay'] ) : false,
			'autoplay_delay'  => isset( $settings['autoplay_delay'] ) ? intval( $settings['autoplay_delay'] ) : 5000,
			'loop'            => isset( $settings['loop'] ) ? boolval( $settings['loop'] ) : true,
			'pagination'      => isset( $settings['pagination'] ) ? boolval( $settings['pagination'] ) : true,
			'navigation'      => isset( $settings['navigation'] ) ? boolval( $settings['navigation'] ) : true,
			'navigation_size' => isset( $settings['navigation_size'] ) ? sanitize_text_field( $settings['navigation_size'] ) : '',
			'auto_height'     => isset( $settings['auto_height'] ) ? boolval( $settings['auto_height'] ) : false,
			'centered_slides' => isset( $settings['centered_slides'] ) ? boolval( $settings['centered_slides'] ) : false,
			'effect'          => isset( $settings['effect'] ) ? sanitize_text_field( $settings['effect'] ) : 'slide',
			'keyboard'        => isset( $settings['keyboard'] ) ? boolval( $settings['keyboard'] ) : true,
			'mousewheel'      => isset( $settings['mousewheel'] ) ? boolval( $settings['mousewheel'] ) : false,
			'scrollbar'       => isset( $settings['scrollbar'] ) ? boolval( $settings['scrollbar'] ) : false,
			'lightbox'        => isset( $settings['lightbox'] ) ? boolval( $settings['lightbox'] ) : false,
			'use_caption'     => isset( $settings['use_caption'] ) ? boolval( $settings['use_caption'] ) : false,
			'caption_position' => isset( $settings['caption_position'] ) ? sanitize_text_field( $settings['caption_position'] ) : 'below_slide',
			'glightbox_mode'  => isset( $settings['glightbox_mode'] ) ? sanitize_text_field( $settings['glightbox_mode'] ) : 'use_default',
			'glightbox_open_effect'  => isset( $settings['glightbox_open_close_effect'] ) ? sanitize_text_field( $settings['glightbox_open_close_effect'] ) : (isset( $settings['glightbox_open_effect'] ) ? sanitize_text_field( $settings['glightbox_open_effect'] ) : 'zoom'),
			'glightbox_close_effect' => isset( $settings['glightbox_open_close_effect'] ) ? sanitize_text_field( $settings['glightbox_open_close_effect'] ) : (isset( $settings['glightbox_close_effect'] ) ? sanitize_text_field( $settings['glightbox_close_effect'] ) : 'zoom'),
			'glightbox_slide_effect' => isset( $settings['glightbox_slide_effect'] ) ? sanitize_text_field( $settings['glightbox_slide_effect'] ) : 'slide',
			'glightbox_more_length'  => isset( $settings['glightbox_more_length'] ) ? intval( $settings['glightbox_more_length'] ) : 150,
			'glightbox_desc_position' => isset( $settings['glightbox_desc_position'] ) ? sanitize_text_field( $settings['glightbox_desc_position'] ) : 'bottom',
			'glightbox_loop' => isset( $settings['glightbox_loop'] ) ? boolval( $settings['glightbox_loop'] ) : true,
		);
	}

	/**
	 * Get general breakpoints from plugin settings
	 */
	private function get_general_breakpoints() {
		$breakpoints = get_option( 'sss_default_breakpoints', array() );
		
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
		
		return $breakpoints;
	}
}


