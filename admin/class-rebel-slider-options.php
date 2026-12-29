<?php
/**
 * Slider options metabox + live preview.
 *
 * Fields, defaults and sanitizing come from Rebel_Slider_Settings; this class
 * only lays them out, saves them and serves the live preview.
 *
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/admin
 */
if ( ! defined( 'WPINC' ) ) {
	die;
}

class Rebel_Slider_Options {

	const POST_TYPE      = 'slider';
	const NONCE_ACTION   = 'rebel_slider_options_save';
	const NONCE_NAME     = 'rebel_slider_options_nonce';
	const PREVIEW_ACTION = 'rebel_slider_preview';

	public static function init() {
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_ajax_' . self::PREVIEW_ACTION, array( __CLASS__, 'ajax_preview' ) );
	}

	public static function add_meta_boxes() {
		add_meta_box( 'rebel-slider-preview', esc_html__( 'Live Preview', 'rebel-slider' ), array( __CLASS__, 'render_preview_box' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'rebel-slider-options', esc_html__( 'Slider settings', 'rebel-slider' ), array( __CLASS__, 'render' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'rebel-slider-shortcode', esc_html__( 'Show this slider', 'rebel-slider' ), array( __CLASS__, 'render_shortcode_box' ), self::POST_TYPE, 'side', 'default' );
		add_meta_box( 'rebel-slider-feedback', esc_html__( 'Feedback', 'rebel-slider' ), array( __CLASS__, 'render_feedback_box' ), self::POST_TYPE, 'side', 'low' );
	}

	public static function enqueue_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'rebel-slider-options', plugin_dir_url( __FILE__ ) . 'css/rebel-slider-options.css', array( 'wp-color-picker' ), REBEL_SLIDER_VERSION );
		// Same handle as other plugins use, so the library is loaded only once.
		wp_enqueue_script( 'wp-color-picker-alpha', plugin_dir_url( __FILE__ ) . 'js/wp-color-picker-alpha.min.js', array( 'wp-color-picker' ), '3.0.4', true );
		wp_enqueue_script( 'rebel-slider-options', plugin_dir_url( __FILE__ ) . 'js/rebel-slider-options.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker-alpha', 'media-editor' ), REBEL_SLIDER_VERSION, true );
		wp_localize_script(
			'rebel-slider-options',
			'rebelSliderOptions',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'previewAction' => self::PREVIEW_ACTION,
				'previewNonce' => wp_create_nonce( self::PREVIEW_ACTION ),
				'mediaTitle' => __( 'Select slide image', 'rebel-slider' ),
				'mediaButton' => __( 'Use this image', 'rebel-slider' ),
				'mediaTitleMany'  => __( 'Select images for new slides', 'rebel-slider' ),
				'mediaButtonMany' => __( 'Add slides', 'rebel-slider' ),
				'sampleImage' => plugins_url( 'img/sample.svg', __FILE__ ),
				'sampleImage2' => plugins_url( 'img/sample-2.svg', __FILE__ ),
				'chooseImage' => __( 'Choose image', 'rebel-slider' ),
				'changeImage' => __( 'Change image', 'rebel-slider' ),
				/* translators: %d: slide number */
				'slideTitle' => __( 'Slide %d', 'rebel-slider' ),
				'confirmRemove' => __( 'Remove this slide?', 'rebel-slider' ),
				'applied' => __( 'Applied to all slides', 'rebel-slider' ),
				'copied' => __( 'Copied!', 'rebel-slider' ),
				'copy' => __( 'Copy', 'rebel-slider' ),
				'previewFailed' => __( 'Preview could not be loaded.', 'rebel-slider' ),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Labels                                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * Tabs after "Slides": id => [title, icon, description, fields, advanced fields].
	 * Field: key => [label, description, choice labels, unit].
	 */
	private static function panels() {
		$show   = array(
			2 => __( 'Always', 'rebel-slider' ),
			1 => __( 'Only on mouse over', 'rebel-slider' ),
			0 => __( 'Never', 'rebel-slider' ),
		);
		$action = array(
			1 => __( 'On click', 'rebel-slider' ),
			2 => __( 'On mouse over', 'rebel-slider' ),
		);
		$px     = __( 'px', 'rebel-slider' );
		$ms     = __( 'ms', 'rebel-slider' );

		return array(
			'general'    => array(
				__( 'Playback', 'rebel-slider' ),
				'dashicons-controls-play',
				'',
				array(
					'slide_autoplay'  => array(
						__( 'Autoplay', 'rebel-slider' ),
						'',
						array(
							0  => __( 'Off', 'rebel-slider' ),
							1  => __( 'On, without stopping', 'rebel-slider' ),
							2  => __( 'On, stop at the last slide', 'rebel-slider' ),
							4  => __( 'On, stop when the slider is clicked', 'rebel-slider' ),
							8  => __( 'On, stop when the visitor changes slides', 'rebel-slider' ),
							12 => __( 'On, stop on click or slide change', 'rebel-slider' ),
						),
					),
					'Pause_On_Hover'  => array(
						__( 'Pause while hovering', 'rebel-slider' ),
						__( 'Freeze also stops a running animation.', 'rebel-slider' ),
						array(
							0  => __( 'No', 'rebel-slider' ),
							1  => __( 'Pause on computers', 'rebel-slider' ),
							2  => __( 'Pause on touch devices', 'rebel-slider' ),
							3  => __( 'Pause on all devices', 'rebel-slider' ),
							4  => __( 'Freeze on computers', 'rebel-slider' ),
							8  => __( 'Freeze on touch devices', 'rebel-slider' ),
							12 => __( 'Freeze on all devices', 'rebel-slider' ),
						),
					),
					'slide_idles'     => array( __( 'Time per slide', 'rebel-slider' ), __( '1000 ms = 1 second', 'rebel-slider' ), array(), $ms ),
					'slide_durations' => array( __( 'Swipe speed', 'rebel-slider' ), __( 'How long moving to the next slide takes', 'rebel-slider' ), array(), $ms ),
					'loop_options'    => array(
						__( 'After the last slide', 'rebel-slider' ),
						'',
						array(
							1 => __( 'Continue from the first (loop)', 'rebel-slider' ),
							2 => __( 'Rewind to the first', 'rebel-slider' ),
							0 => __( 'Stop', 'rebel-slider' ),
						),
					),
					'Fill_Mode'       => array(
						__( 'Image fit', 'rebel-slider' ),
						'',
						array(
							0 => __( 'Stretch to fill the slide', 'rebel-slider' ),
							2 => __( 'Cover the slide (crops edges)', 'rebel-slider' ),
							1 => __( 'Show the whole image', 'rebel-slider' ),
							5 => __( 'Whole image, never enlarged', 'rebel-slider' ),
							4 => __( 'Actual size', 'rebel-slider' ),
						),
					),
				),
				array(
					'Play_Orientation' => array(
						__( 'Slide direction', 'rebel-slider' ),
						'',
						array(
							1 => __( 'Horizontal', 'rebel-slider' ),
							2 => __( 'Vertical', 'rebel-slider' ),
						),
					),
					'Drag_Orientation' => array(
						__( 'Dragging and swiping', 'rebel-slider' ),
						'',
						array(
							0 => __( 'Off', 'rebel-slider' ),
							1 => __( 'Horizontal', 'rebel-slider' ),
							2 => __( 'Vertical', 'rebel-slider' ),
							3 => __( 'Both directions', 'rebel-slider' ),
						),
					),
					'Slide_Width'      => array( __( 'Slide width', 'rebel-slider' ), __( '0 = full slider width (1300 px)', 'rebel-slider' ), array(), $px ),
					'Slide_Height'     => array( __( 'Slide height', 'rebel-slider' ), __( '0 = full slider height (600 px)', 'rebel-slider' ), array(), $px ),
				),
			),
			'font'       => array(
				__( 'Text style', 'rebel-slider' ),
				'dashicons-editor-textcolor',
				__( 'For slides with a text design. Applies to all slides of this slider.', 'rebel-slider' ),
				array(
					'font_family'           => array( __( 'Font', 'rebel-slider' ), __( 'Empty = the font of your theme', 'rebel-slider' ) ),
					'font_weight'           => array(
						__( 'Weight', 'rebel-slider' ),
						'',
						array(
							'300' => __( 'Light (300)', 'rebel-slider' ),
							'400' => __( 'Normal (400)', 'rebel-slider' ),
							'500' => __( 'Medium (500)', 'rebel-slider' ),
							'600' => __( 'Semi-bold (600)', 'rebel-slider' ),
							'700' => __( 'Bold (700)', 'rebel-slider' ),
							'900' => __( 'Black (900)', 'rebel-slider' ),
						),
					),
					'title_font_size'       => array( __( 'Title size', 'rebel-slider' ), '', array(), $px ),
					'desc_font_size'        => array( __( 'Description and button size', 'rebel-slider' ), '', array(), $px ),
					'font_style'            => array(
						__( 'Style', 'rebel-slider' ),
						'',
						array(
							'normal' => __( 'Normal', 'rebel-slider' ),
							'italic' => __( 'Italic', 'rebel-slider' ),
						),
					),
					'font_variant'          => array(
						__( 'Letters', 'rebel-slider' ),
						'',
						array(
							'normal'     => __( 'Normal', 'rebel-slider' ),
							'small-caps' => __( 'Small capitals', 'rebel-slider' ),
						),
					),
					'font_color'            => array( __( 'Text color', 'rebel-slider' ) ),
					'text_background-color' => array( __( 'Box behind the text', 'rebel-slider' ) ),
				),
				array(),
			),
			'style'      => array(
				__( 'Arrows', 'rebel-slider' ),
				'dashicons-leftright',
				'',
				array( 'plugin_arrows' => array( __( 'Arrow style', 'rebel-slider' ) ) ),
				array(),
			),
			'bullets'    => array(
				__( 'Dots', 'rebel-slider' ),
				'dashicons-ellipsis',
				__( 'One dot per slide.', 'rebel-slider' ),
				array(
					'Bullet_Orientation'     => array(
						__( 'Position', 'rebel-slider' ),
						'',
						array(
							''  => __( 'No dots', 'rebel-slider' ),
							'1' => __( 'Bottom, in a row', 'rebel-slider' ),
							'2' => __( 'Right side, in a column', 'rebel-slider' ),
						),
					),
					'Bullet_Chance_To_Shows' => array( __( 'Visible', 'rebel-slider' ), '', $show ),
					'Bullet_Action_Mode'     => array( __( 'Change slide', 'rebel-slider' ), '', $action ),
				),
				array(
					'Bullet_Steps'    => array( __( 'Slides per step', 'rebel-slider' ) ),
					'Bullet_Rows'     => array( __( 'Rows', 'rebel-slider' ) ),
					'Bullet_SpacingX' => array( __( 'Horizontal gap', 'rebel-slider' ), '', array(), $px ),
					'Bullet_SpacingY' => array( __( 'Vertical gap', 'rebel-slider' ), '', array(), $px ),
				),
			),
			'thumbnails' => array(
				__( 'Thumbnails', 'rebel-slider' ),
				'dashicons-format-gallery',
				__( 'Small pictures of all slides.', 'rebel-slider' ),
				array(
					'Thumbnail_Orientation'     => array(
						__( 'Position', 'rebel-slider' ),
						'',
						array(
							''  => __( 'No thumbnails', 'rebel-slider' ),
							'1' => __( 'Bottom', 'rebel-slider' ),
							'2' => __( 'Left side', 'rebel-slider' ),
						),
					),
					'Thumbnail_Chance_To_Shows' => array( __( 'Visible', 'rebel-slider' ), '', $show ),
					'Thumbnail_Action_Mode'     => array( __( 'Change slide', 'rebel-slider' ), '', $action ),
				),
				array(
					'Thumbnail_Steps'    => array( __( 'Slides per step', 'rebel-slider' ) ),
					'Thumbnail_Rows'     => array( __( 'Rows', 'rebel-slider' ) ),
					'Thumbnail_SpacingX' => array( __( 'Horizontal gap', 'rebel-slider' ), '', array(), $px ),
					'Thumbnail_SpacingY' => array( __( 'Vertical gap', 'rebel-slider' ), '', array(), $px ),
				),
			),
		);
	}

	/**
	 * Fields that have no effect while another field has the given value.
	 * They are only hidden; their values are still saved.
	 */
	private static function hidden_when( $key ) {
		if ( in_array( $key, array( 'slide_idles', 'Pause_On_Hover' ), true ) ) {
			return array( 'slider_slide_autoplay' => '0' );
		}
		foreach ( array( 'Bullet', 'Thumbnail' ) as $nav ) {
			if ( 0 !== strpos( $key, $nav . '_' ) || $nav . '_Orientation' === $key ) {
				continue;
			}
			$rules = array( 'slider_' . $nav . '_Orientation' => '' );
			if ( $nav . '_Chance_To_Shows' !== $key ) {
				$rules[ 'slider_' . $nav . '_Chance_To_Shows' ] = '0';
			}
			return $rules;
		}
		return array();
	}

	/**
	 * Text fields of a slide, shown when the text design uses them.
	 * The last two colors are labelled by what they color in design 4.
	 */
	private static function slide_text_labels() {
		return array(
			'plugin_slide_title'           => __( 'Title', 'rebel-slider' ),
			'plugin_slide_title_2'         => __( 'Title, large word', 'rebel-slider' ),
			'plugin_slide_title_3'         => __( 'Title, second line', 'rebel-slider' ),
			'plugin_slide_description'     => __( 'Description', 'rebel-slider' ),
			'plugin_slide_button_text'     => __( 'Button text', 'rebel-slider' ),
			'plugin_slide_button_text_url' => __( 'Button link', 'rebel-slider' ),
			'button_background_color'      => __( 'Button color', 'rebel-slider' ),
			'border_background_color'      => __( 'Title box color', 'rebel-slider' ),
			'container_background_color'   => __( 'Line color', 'rebel-slider' ),
		);
	}

	/* ------------------------------------------------------------------ */
	/* Field helpers                                                       */
	/* ------------------------------------------------------------------ */

	private static function text( $name, $id, $value, $class = '' ) {
		echo '<input type="text" class="' . esc_attr( $class ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
	}

	private static function color( $name, $id, $value, $default ) {
		echo '<input type="text" class="rs-color-field" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-alpha-enabled="true" data-default-color="' . esc_attr( $default ) . '" />';
	}

	private static function select( $name, $value, array $options ) {
		// Keep a value typed in an older version selectable.
		if ( ! array_key_exists( (string) $value, $options ) ) {
			$options = array( (string) $value => '' === (string) $value ? __( 'Theme default', 'rebel-slider' ) : (string) $value ) + $options;
		}
		echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $options as $option => $label ) {
			echo '<option value="' . esc_attr( $option ) . '" ' . selected( (string) $value, (string) $option, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * @param array $options value => [label, preview HTML].
	 */
	private static function cards( $name, $value, array $options ) {
		echo '<div class="rs-cards">';
		foreach ( $options as $option => $data ) {
			echo '<label class="rs-card"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $option ) . '" ' . checked( (string) $value, (string) $option, false ) . ' />';
			echo '<span class="rs-card-image">' . $data[1] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup built in this class.
			echo '<span class="rs-card-label">' . esc_html( $data[0] ) . '</span></label>';
		}
		echo '</div>';
	}

	private static function arrow_cards( $name, $value ) {
		$svg    = '<svg viewBox="0 0 16000 16000" aria-hidden="true">';
		$circle = '<circle cx="8000" cy="8000" r="6260"/>';
		self::cards(
			$name,
			$value,
			array(
				''  => array( __( 'No arrows', 'rebel-slider' ), '' ),
				'1' => array( __( 'Simple', 'rebel-slider' ), $svg . '<polyline points="11040,1920 4960,8000 11040,14080"/></svg>' . $svg . '<polyline points="4960,1920 11040,8000 4960,14080"/></svg>' ),
				'2' => array( __( 'In a circle', 'rebel-slider' ), $svg . $circle . '<path d="M7930 5496 5426 8000l2504 2504M10574 8000H5426"/></svg>' . $svg . $circle . '<path d="M8070 5496 10574 8000l-2504 2504M5426 8000h5148"/></svg>' ),
			)
		);
	}

	private static function render_field( $key, array $field_labels, $value ) {
		list( $label, $desc, $choices, $unit ) = $field_labels + array( '', '', array(), '' );

		$field = Rebel_Slider_Settings::fields()[ $key ];
		$name  = Rebel_Slider_Settings::PREFIX . $key;
		$rules = self::hidden_when( $key );
		$cards = 'plugin_arrows' === $key;

		echo '<div class="rs-field' . ( $cards ? ' rs-field-wide' : '' ) . '"' . ( $rules ? ' data-rs-hidden-when="' . esc_attr( wp_json_encode( $rules ) ) . '"' : '' ) . '>';
		echo $cards ? '<span class="rs-label">' . esc_html( $label ) . '</span>' : '<label class="rs-label" for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';

		if ( $cards ) {
			self::arrow_cards( $name, $value );
		} elseif ( $choices ) {
			self::select( $name, $value, $choices );
		} elseif ( 'color' === $field['type'] ) {
			self::color( $name, $name, $value, $field['default'] );
		} elseif ( 'int' === $field['type'] || $unit ) {
			echo '<span class="rs-number"><input type="number" min="0" step="1" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
			echo $unit ? ' <span class="rs-unit">' . esc_html( $unit ) . '</span>' : '';
			echo '</span>';
		} else {
			self::text( $name, $name, $value );
		}

		if ( $desc ) {
			echo '<p class="description">' . esc_html( $desc ) . '</p>';
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------------ */
	/* Metaboxes                                                           */
	/* ------------------------------------------------------------------ */

	public static function render( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$values = Rebel_Slider_Settings::get( $post->ID );
		$panels = self::panels();

		echo '<div class="rs-options-wrap"><div class="rs-options-nav">';
		foreach ( array( 'slides' => array( __( 'Slides', 'rebel-slider' ), 'dashicons-images-alt2' ) ) + $panels as $id => $panel ) {
			echo '<button type="button" class="rs-options-nav-item' . ( 'slides' === $id ? ' active' : '' ) . '" data-panel="' . esc_attr( $id ) . '"><span class="dashicons ' . esc_attr( $panel[1] ) . '"></span><span>' . esc_html( $panel[0] ) . '</span></button>';
		}
		echo '</div><div class="rs-options-content">';

		self::render_slides_panel( $post );

		foreach ( $panels as $id => $panel ) {
			list( $title, , $desc, $fields, $advanced ) = $panel;

			echo '<div class="rs-options-panel" data-panel="' . esc_attr( $id ) . '"><h3 class="rs-options-section-title">' . esc_html( $title ) . '</h3>';
			if ( $desc ) {
				echo '<p class="rs-options-section-desc">' . esc_html( $desc ) . '</p>';
			}
			echo '<div class="rs-fields">';
			foreach ( $fields as $key => $labels ) {
				self::render_field( $key, $labels, $values[ $key ] );
			}
			echo '</div>';
			if ( $advanced ) {
				echo '<details class="rs-advanced"><summary>' . esc_html__( 'More options', 'rebel-slider' ) . '</summary><div class="rs-fields">';
				foreach ( $advanced as $key => $labels ) {
					self::render_field( $key, $labels, $values[ $key ] );
				}
				echo '</div></details>';
			}
			echo '</div>';
		}

		echo '</div></div>';
	}

	private static function render_slides_panel( $post ) {
		$slides = Rebel_Slider_Settings::get_slides( $post->ID );

		echo '<div class="rs-options-panel active" data-panel="slides">';
		echo '<div class="rs-slides-toolbar"><button type="button" class="button button-primary" id="rs-add-slides">' . esc_html__( 'Add images', 'rebel-slider' ) . '</button>';
		echo '<span class="description">' . esc_html__( 'Each image becomes a slide. Drag slides to change their order, click one to edit it.', 'rebel-slider' ) . '</span></div>';
		echo '<div id="rs-slides">';
		foreach ( $slides as $index => $slide ) {
			self::render_slide( $index, $slide );
		}
		echo '</div>';
		echo '<p class="rs-no-slides">' . esc_html__( 'No slides yet. Start with "Add images".', 'rebel-slider' ) . '</p>';
		echo '<template id="rs-slide-template">';
		self::render_slide( '__INDEX__', Rebel_Slider_Settings::slide_defaults() );
		echo '</template></div>';
	}

	private static function render_slide( $index, array $slide ) {
		$fields = Rebel_Slider_Settings::slide_fields();
		$name   = function ( $key ) use ( $index ) {
			return Rebel_Slider_Settings::SLIDES_KEY . '[' . $index . '][' . $key . ']';
		};
		$id     = function ( $key ) use ( $index ) {
			return 'rs-' . $index . '-' . $key;
		};
		// Fields not used by the text design are not saved; offer their default again.
		$value  = function ( $key ) use ( $slide, $fields ) {
			if ( isset( $slide[ $key ] ) ) {
				return $slide[ $key ];
			}
			return empty( $fields[ $key ]['effects'] ) ? '' : $fields[ $key ]['default'];
		};

		echo '<details class="rs-slide">';
		echo '<summary><span class="dashicons dashicons-menu" aria-hidden="true"></span><img class="rs-slide-thumb" alt="" /><span class="rs-slide-title"></span>';
		echo '<button type="button" class="rs-remove-slide" aria-label="' . esc_attr__( 'Remove slide', 'rebel-slider' ) . '" title="' . esc_attr__( 'Remove slide', 'rebel-slider' ) . '"><span class="dashicons dashicons-trash"></span></button><span class="dashicons dashicons-arrow-down-alt2 rs-chevron" aria-hidden="true"></span></summary>';
		echo '<div class="rs-slide-body">';

		// Image + effect.
		echo '<div class="rs-slide-main"><button type="button" class="rs-image-button rs-select-image"><img alt="" /><span>' . esc_html__( 'Choose image', 'rebel-slider' ) . '</span></button>';
		echo '<div><div class="rs-field"><label class="rs-label" for="' . esc_attr( $id( 'effect-picker' ) ) . '">' . esc_html__( 'Transition effect', 'rebel-slider' ) . '</label>';
		echo '<select class="rs-effect-picker" id="' . esc_attr( $id( 'effect-picker' ) ) . '"><option value="">' . esc_html__( 'None (simple swipe)', 'rebel-slider' ) . '</option>';
		foreach ( array( 'modern' => __( 'Recommended', 'rebel-slider' ), 'classic' => __( 'Classic', 'rebel-slider' ) ) as $group => $group_label ) {
			echo '<optgroup label="' . esc_attr( $group_label ) . '">';
			foreach ( self::effects()[ $group ] as $effect => $code ) {
				echo '<option value="' . esc_attr( $code ) . '">' . esc_html( $effect ) . '</option>';
			}
			echo '</optgroup>';
		}
		echo '<option value="custom" hidden>' . esc_html__( 'Custom code', 'rebel-slider' ) . '</option></select>';
		echo '<button type="button" class="button-link rs-effect-all">' . esc_html__( 'Use for all slides', 'rebel-slider' ) . '</button></div>';
		echo '<details class="rs-advanced"><summary>' . esc_html__( 'Custom effect code and image address', 'rebel-slider' ) . '</summary>';
		echo '<div class="rs-field"><label class="rs-label" for="' . esc_attr( $id( 'plugin_effects' ) ) . '">' . esc_html__( 'Jssor transition code', 'rebel-slider' ) . '</label>';
		self::text( $name( 'plugin_effects' ), $id( 'plugin_effects' ), $value( 'plugin_effects' ), 'code rs-effect-code' );
		echo '</div><div class="rs-field"><label class="rs-label" for="' . esc_attr( $id( 'plugin_slide_image' ) ) . '">' . esc_html__( 'Image address (URL)', 'rebel-slider' ) . '</label>';
		self::text( $name( 'plugin_slide_image' ), $id( 'plugin_slide_image' ), $value( 'plugin_slide_image' ), 'rs-image-url' );
		echo '<input type="hidden" class="rs-image-id" name="' . esc_attr( $name( 'plugin_slide_image_id' ) ) . '" value="' . esc_attr( $value( 'plugin_slide_image_id' ) ) . '" /></div></details></div>';
		echo '<iframe class="rs-effect-demo" title="' . esc_attr__( 'Effect demo', 'rebel-slider' ) . '"></iframe></div>';

		// Text design.
		$design = $value( 'slide_text_effect' ) ? $value( 'slide_text_effect' ) : 'none';
		$modern = self::modern_designs();
		$designs = array();
		for ( $i = 1; $i <= 4; $i++ ) {
			/* translators: %d: text design number */
			$designs[ 'effect-' . $i ] = array( sprintf( __( 'Design %d', 'rebel-slider' ), $i ), '<img src="' . esc_url( plugins_url( 'img/effect-' . $i . '.png', __FILE__ ) ) . '" alt="" />' );
		}
		echo '<div class="rs-field"><span class="rs-label">' . esc_html__( 'Text on the slide', 'rebel-slider' ) . '</span>';
		self::cards( $name( 'slide_text_effect' ), $design, $modern );
		echo '<details class="rs-advanced"' . ( isset( $designs[ $design ] ) ? ' open' : '' ) . '><summary>' . esc_html__( 'Classic designs', 'rebel-slider' ) . '</summary>';
		self::cards( $name( 'slide_text_effect' ), $design, $designs );
		echo '</details></div><div class="rs-fields">';

		foreach ( self::slide_text_labels() as $key => $label ) {
			$type = $fields[ $key ]['type'];
			echo '<div class="rs-field' . ( 'html' === $type ? ' rs-field-wide' : '' ) . '" data-rs-designs="' . esc_attr( implode( ' ', $fields[ $key ]['effects'] ) ) . '">';
			echo '<label class="rs-label" for="' . esc_attr( $id( $key ) ) . '">' . esc_html( $label ) . '</label>';
			if ( 'color' === $type ) {
				self::color( $name( $key ), $id( $key ), $value( $key ), $fields[ $key ]['default'] );
			} elseif ( 'html' === $type ) {
				echo '<textarea rows="3" id="' . esc_attr( $id( $key ) ) . '" name="' . esc_attr( $name( $key ) ) . '">' . esc_textarea( $value( $key ) ) . '</textarea>';
			} else {
				self::text( $name( $key ), $id( $key ), $value( $key ) );
			}
			echo '</div>';
		}

		echo '</div></div></details>';
	}

	/** Text designs offered first: value => [label, icon]. */
	public static function modern_designs() {
		return array(
			'none'   => array( __( 'No text', 'rebel-slider' ), '' ),
			'left'   => array( __( 'Left', 'rebel-slider' ), self::design_icon( 10, 14, '' ) ),
			'center' => array( __( 'Center', 'rebel-slider' ), self::design_icon( 35, 14, '', true ) ),
			'bottom' => array( __( 'Bottom', 'rebel-slider' ), self::design_icon( 10, 27, '' ) ),
			'card'   => array( __( 'Card', 'rebel-slider' ), self::design_icon( 14, 14, '<rect x="8" y="8" width="42" height="40" rx="3" fill="#000" opacity=".45"/>' ) ),
		);
	}

	/** Small picture of a text design: title, text and button at x/y. */
	private static function design_icon( $x, $y, $box, $centered = false ) {
		$bar = function ( $dy, $width, $height, $style ) use ( $x, $y, $centered ) {
			return '<rect x="' . ( $centered ? $x + ( 30 - $width ) / 2 : $x ) . '" y="' . ( $y + $dy ) . '" width="' . $width . '" height="' . $height . '" rx="1" ' . $style . '/>';
		};
		return '<svg class="rs-design-icon" viewBox="0 0 100 56" preserveAspectRatio="none" aria-hidden="true">' . $box
			. $bar( 0, 30, 6, 'fill="#fff"' ) . $bar( 9, 24, 3, 'fill="#fff" opacity=".7"' ) . $bar( 16, 13, 7, 'fill="#6ea8fe"' ) . '</svg>';
	}

	/** Bundled transitions: group => name => code. */
	public static function effects() {
		static $effects = null;
		if ( null === $effects ) {
			$effects = require __DIR__ . '/slide-effects.php';
		}
		return $effects;
	}

	public static function render_preview_box( $post ) {
		$html = self::preview_html( $post->ID, Rebel_Slider_Settings::get( $post->ID ), Rebel_Slider_Settings::get_slides( $post->ID ) );

		echo '<div class="rs-preview' . ( $html ? '' : ' is-empty' ) . '">';
		echo '<iframe id="rs-preview-frame" title="' . esc_attr__( 'Slider preview', 'rebel-slider' ) . '" srcdoc="' . esc_attr( $html ) . '"></iframe>';
		echo '<p class="rs-preview-empty">' . esc_html__( 'The slider appears here once you add an image.', 'rebel-slider' ) . '</p>';
		echo '<p class="description">' . esc_html__( 'Updates as you change settings. Nothing is saved until you publish or update.', 'rebel-slider' ) . ' <span class="rs-preview-status" aria-live="polite"></span></p></div>';
	}

	public static function render_shortcode_box( $post ) {
		$shortcode = '[rebel page_id="' . absint( $post->ID ) . '"]';

		foreach ( array(
			'rs-shortcode' => array( __( 'For pages and posts', 'rebel-slider' ), $shortcode ),
			'rs-php-code'  => array( __( 'For theme files (PHP)', 'rebel-slider' ), "<?php echo do_shortcode( '" . $shortcode . "' ); ?>" ),
		) as $id => $code ) {
			echo '<p class="rs-copy-row"><label class="rs-label" for="' . esc_attr( $id ) . '">' . esc_html( $code[0] ) . '</label>';
			echo '<span><input type="text" id="' . esc_attr( $id ) . '" class="code" readonly="readonly" value="' . esc_attr( $code[1] ) . '" />';
			echo '<button type="button" class="button rs-copy" data-target="' . esc_attr( $id ) . '">' . esc_html__( 'Copy', 'rebel-slider' ) . '</button></span></p>';
		}
	}

	public static function render_feedback_box() {
		?>
		<p><?php esc_html_e( 'Your review tells us what to build next. Even a single word is worth gold for us.', 'rebel-slider' ); ?></p>
		<p><a class="button" href="http://www.developerforwebsites.com/contact"><?php esc_html_e( 'Write your feedback', 'rebel-slider' ); ?></a></p>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Save + preview                                                      */
	/* ------------------------------------------------------------------ */

	public static function save( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		// The form belongs to one slider; ignore other sliders saved in the same request.
		if ( ! isset( $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$request = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each field is sanitized by Rebel_Slider_Settings.
		Rebel_Slider_Settings::save( $post_id, Rebel_Slider_Settings::from_request( $request ), Rebel_Slider_Settings::slides_from_request( $request ) );
	}

	/**
	 * Render the slider from the unsaved form values for the preview iframe.
	 */
	public static function ajax_preview() {
		check_ajax_referer( self::PREVIEW_ACTION, 'rs_preview_nonce' );

		$post_id = isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0;
		if ( ! $post_id || self::POST_TYPE !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( null, 403 );
		}

		$request = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each field is sanitized by Rebel_Slider_Settings.
		wp_send_json_success( array( 'html' => self::preview_html( $post_id, Rebel_Slider_Settings::from_request( $request ), Rebel_Slider_Settings::slides_from_request( $request ) ) ) );
	}

	/**
	 * Example slider for the Getting Started page, built from the sample images.
	 */
	public static function demo_html() {
		$effects = self::effects();
		$slides  = array();
		foreach ( array(
			array( 'sample.svg', 'left', 'Cover', __( 'Your title here', 'rebel-slider' ) ),
			array( 'sample-2.svg', 'center', 'Zoom out', __( 'Text in the center', 'rebel-slider' ) ),
			array( 'sample-3.svg', 'card', 'Mosaic', __( 'Or on a card', 'rebel-slider' ) ),
		) as $slide ) {
			$slides[] = array_merge(
				Rebel_Slider_Settings::slide_defaults(),
				array(
					'plugin_slide_image' => plugins_url( 'img/' . $slide[0], __FILE__ ),
					'slide_text_effect'  => $slide[1],
					'plugin_effects'     => $effects['modern'][ $slide[2] ],
					'plugin_slide_title' => $slide[3],
				)
			);
		}
		$settings = array_merge( Rebel_Slider_Settings::defaults(), array( 'font_family' => 'system-ui, sans-serif', 'Thumbnail_Chance_To_Shows' => 0 ) );

		return self::preview_html( 0, $settings, $slides );
	}

	/**
	 * Full HTML document for the preview iframe, or '' without images.
	 */
	private static function preview_html( $post_id, array $settings, array $slides ) {
		$slider = new RebelSliderFunction( $post_id, $settings, $slides );
		$markup = $slider->render();
		if ( '' === $markup ) {
			return '';
		}

		$public = plugin_dir_url( REBEL_SLIDER_FILE ) . 'public/';

		return '<!DOCTYPE html><html><head><meta charset="utf-8">'
			. '<link rel="stylesheet" href="' . esc_url( $public . 'css/rebel-slider-public.css?ver=' . REBEL_SLIDER_VERSION ) . '">' // phpcs:ignore WordPress.WP.EnqueuedResources
			. '<script src="' . esc_url( includes_url( 'js/jquery/jquery.min.js' ) ) . '"></script>' // phpcs:ignore WordPress.WP.EnqueuedResources
			. '<script src="' . esc_url( $public . 'js/rebel-slider-public.js?ver=' . REBEL_SLIDER_VERSION ) . '"></script>' // phpcs:ignore WordPress.WP.EnqueuedResources
			. '</head><body style="margin:0"><div>' . $markup . '</div></body></html>';
	}
}

Rebel_Slider_Options::init();
