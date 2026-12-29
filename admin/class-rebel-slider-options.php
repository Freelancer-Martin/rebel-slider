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
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'list_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_list_column' ), 10, 2 );
	}

	public static function add_meta_boxes() {
		add_meta_box( 'rebel-slider-preview', esc_html__( 'Live Preview', 'rebel-slider' ), array( __CLASS__, 'render_preview_box' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'rebel-slider-options', esc_html__( 'Slider settings', 'rebel-slider' ), array( __CLASS__, 'render' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'rebel-slider-shortcode', esc_html__( 'Show this slider', 'rebel-slider' ), array( __CLASS__, 'render_shortcode_box' ), self::POST_TYPE, 'side', 'default' );
		add_meta_box( 'rebel-slider-feedback', esc_html__( 'Feedback', 'rebel-slider' ), array( __CLASS__, 'render_feedback_box' ), self::POST_TYPE, 'side', 'low' );
	}

	public static function enqueue_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) || ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style( 'rebel-slider-options', plugin_dir_url( __FILE__ ) . 'css/rebel-slider-options.css', array( 'wp-color-picker' ), REBEL_SLIDER_VERSION );
		if ( 'edit.php' === $hook ) {
			return;
		}

		wp_enqueue_media();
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
				'play' => __( 'Play slider', 'rebel-slider' ),
				'showSlide' => __( 'Back to this slide', 'rebel-slider' ),
				'previewFailed' => __( 'Preview could not be loaded.', 'rebel-slider' ),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Labels                                                              */
	/* ------------------------------------------------------------------ */

	/** Tabs after "Slides": id => [title, icon, sections]. */
	private static function tabs() {
		return array(
			'general' => array( __( 'Playback', 'rebel-slider' ), 'dashicons-controls-play', array( 'general', 'size' ) ),
			'font'    => array( __( 'Text style', 'rebel-slider' ), 'dashicons-editor-textcolor', array( 'font' ) ),
			'nav'     => array( __( 'Arrows & dots', 'rebel-slider' ), 'dashicons-leftright', array( 'style', 'bullets', 'thumbnails' ) ),
		);
	}

	/**
	 * Select fields with an on/off switch: key => [off value, value when first switched on].
	 */
	private static function switches() {
		return array(
			'slide_autoplay'        => array( '0', '1' ),
			'Pause_On_Hover'        => array( '0', '1' ),
			'Bullet_Orientation'    => array( '', '1' ),
			'Thumbnail_Orientation' => array( '', '1' ),
		);
	}

	/**
	 * Numbers set with a slider: key => [min, max, step, unit].
	 */
	private static function ranges() {
		return array(
			'slide_idles'     => array( 500, 15000, 100, 's' ),
			'slide_durations' => array( 100, 3000, 100, 's' ),
			'title_font_size' => array( 16, 120, 1, 'px' ),
			'desc_font_size'  => array( 10, 60, 1, 'px' ),
		);
	}

	/**
	 * Sections of the tabs: id => [title, description, fields, advanced fields].
	 * Field: key => [label, description, choice labels, unit].
	 */
	private static function sections() {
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

		return array(
			'general'    => array(
				__( 'Playback', 'rebel-slider' ),
				'',
				array(
					'slide_autoplay'  => array(
						__( 'Autoplay', 'rebel-slider' ),
						'',
						array(
							0  => __( 'Off', 'rebel-slider' ),
							1  => __( 'Never stops', 'rebel-slider' ),
							2  => __( 'Stops at the last slide', 'rebel-slider' ),
							4  => __( 'Stops when the slider is clicked', 'rebel-slider' ),
							8  => __( 'Stops when the visitor changes slides', 'rebel-slider' ),
							12 => __( 'Stops on click or slide change', 'rebel-slider' ),
						),
					),
					'Pause_On_Hover'  => array(
						__( 'Pause while the mouse is over the slider', 'rebel-slider' ),
						'',
						array(
							0  => __( 'Off', 'rebel-slider' ),
							1  => __( 'On computers', 'rebel-slider' ),
							2  => __( 'On touch devices', 'rebel-slider' ),
							3  => __( 'On all devices', 'rebel-slider' ),
							4  => __( 'On computers, also stop a running animation', 'rebel-slider' ),
							8  => __( 'On touch devices, also stop a running animation', 'rebel-slider' ),
							12 => __( 'On all devices, also stop a running animation', 'rebel-slider' ),
						),
					),
					'slide_idles'     => array( __( 'Time per slide', 'rebel-slider' ) ),
					'slide_durations' => array( __( 'Swipe time', 'rebel-slider' ), __( 'For moving by hand and slides without a transition', 'rebel-slider' ) ),
					'loop_options'    => array(
						__( 'After the last slide', 'rebel-slider' ),
						'',
						array(
							1 => __( 'Start over', 'rebel-slider' ),
							2 => __( 'Rewind', 'rebel-slider' ),
							0 => __( 'Stop', 'rebel-slider' ),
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
				),
			),
			'size'       => array(
				__( 'Images', 'rebel-slider' ),
				'',
				array(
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
					'Slide_Width'      => array( __( 'Slide width', 'rebel-slider' ), __( '0 = full slider width (1300 px)', 'rebel-slider' ), array(), $px ),
					'Slide_Height'     => array( __( 'Slide height', 'rebel-slider' ), __( '0 = full slider height (600 px)', 'rebel-slider' ), array(), $px ),
				),
			),
			'font'       => array(
				__( 'Text style', 'rebel-slider' ),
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
					'title_font_size'       => array( __( 'Title size', 'rebel-slider' ) ),
					'desc_font_size'        => array( __( 'Description and button size', 'rebel-slider' ) ),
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
				'',
				array( 'plugin_arrows' => array( '' ) ),
				array(),
			),
			'bullets'    => array(
				__( 'Dots', 'rebel-slider' ),
				'',
				array(
					'Bullet_Orientation'     => array(
						__( 'Show dots', 'rebel-slider' ),
						'',
						array(
							''  => __( 'No dots', 'rebel-slider' ),
							'1' => __( 'Bottom, in a row', 'rebel-slider' ),
							'2' => __( 'Right side, in a column', 'rebel-slider' ),
						),
					),
					'Bullet_Chance_To_Shows' => array( __( 'Visible', 'rebel-slider' ), '', $show ),
					'Bullet_Action_Mode'     => array( __( 'Changes the slide', 'rebel-slider' ), '', $action ),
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
				'',
				array(
					'Thumbnail_Orientation'     => array(
						__( 'Show thumbnails', 'rebel-slider' ),
						'',
						array(
							''  => __( 'No thumbnails', 'rebel-slider' ),
							'1' => __( 'Bottom', 'rebel-slider' ),
							'2' => __( 'Left side', 'rebel-slider' ),
						),
					),
					'Thumbnail_Chance_To_Shows' => array( __( 'Visible', 'rebel-slider' ), '', $show ),
					'Thumbnail_Action_Mode'     => array( __( 'Changes the slide', 'rebel-slider' ), '', $action ),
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

	/** A few choices side by side, all visible at once. */
	private static function segments( $name, $label, $value, array $options ) {
		echo '<div class="rs-segments" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $options as $option => $text ) {
			echo '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $option ) . '" ' . checked( (string) $value, (string) $option, false ) . ' /><span>' . esc_html( $text ) . '</span></label>';
		}
		echo '</div>';
	}

	/** The limits are widened to fit a saved value, so that opening the page never changes it. */
	private static function range( $name, $value, array $range ) {
		list( $min, $max, $step, $unit ) = $range;

		$value = (int) $value;
		$min   = min( $min, $value );
		$max   = max( $max, $value );
		$step  = ( $value - $min ) % $step ? 1 : $step;

		echo '<span class="rs-range"><input type="range" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" step="' . esc_attr( $step ) . '" value="' . esc_attr( $value ) . '" data-unit="' . esc_attr( $unit ) . '" />';
		echo '<output for="' . esc_attr( $name ) . '">' . esc_html( 's' === $unit ? $value / 1000 . ' s' : $value . ' ' . $unit ) . '</output></span>';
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

		$field    = Rebel_Slider_Settings::fields()[ $key ];
		$name     = Rebel_Slider_Settings::PREFIX . $key;
		$rules    = self::hidden_when( $key );
		$switches = self::switches();
		$ranges   = self::ranges();
		$switch   = isset( $switches[ $key ] ) ? $switches[ $key ] : null;
		$cards    = 'plugin_arrows' === $key;
		// A value typed in an older version stays selectable in a list.
		$segments = $choices && count( $choices ) <= 3 && array_key_exists( (string) $value, $choices );

		echo '<div class="rs-field' . ( $cards || $switch ? ' rs-field-wide' : '' ) . '"' . ( $rules ? ' data-rs-hidden-when="' . esc_attr( wp_json_encode( $rules ) ) . '"' : '' ) . '>';

		if ( $switch ) {
			echo '<label class="rs-switch"><input type="checkbox" role="switch" data-target="' . esc_attr( $name ) . '" data-off="' . esc_attr( $switch[0] ) . '" data-on="' . esc_attr( $switch[1] ) . '" ' . checked( (string) $value !== $switch[0], true, false ) . ' /><span>' . esc_html( $label ) . '</span></label><div class="rs-switch-body">';
		} elseif ( $label ) {
			echo $segments ? '<span class="rs-label">' . esc_html( $label ) . '</span>' : '<label class="rs-label" for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';
		}

		if ( $cards ) {
			self::arrow_cards( $name, $value );
		} elseif ( $segments ) {
			self::segments( $name, $label, $value, $choices );
		} elseif ( $choices ) {
			self::select( $name, $value, $choices );
		} elseif ( isset( $ranges[ $key ] ) && is_numeric( $value ) ) {
			self::range( $name, $value, $ranges[ $key ] );
		} elseif ( 'color' === $field['type'] ) {
			self::color( $name, $name, $value, $field['default'] );
		} elseif ( 'int' === $field['type'] || $unit ) {
			echo '<span class="rs-number"><input type="number" min="0" step="1" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
			echo $unit ? ' <span class="rs-unit">' . esc_html( $unit ) . '</span>' : '';
			echo '</span>';
		} else {
			self::text( $name, $name, $value );
		}

		echo $switch ? '</div>' : '';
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

		$values   = Rebel_Slider_Settings::get( $post->ID );
		$sections = self::sections();
		$tabs     = self::tabs();

		echo '<div class="rs-options-wrap"><div class="rs-options-nav">';
		foreach ( array( 'slides' => array( __( 'Slides', 'rebel-slider' ), 'dashicons-images-alt2' ) ) + $tabs as $id => $tab ) {
			echo '<button type="button" class="rs-options-nav-item' . ( 'slides' === $id ? ' active' : '' ) . '" data-panel="' . esc_attr( $id ) . '" aria-pressed="' . ( 'slides' === $id ? 'true' : 'false' ) . '"><span class="dashicons ' . esc_attr( $tab[1] ) . '" aria-hidden="true"></span><span>' . esc_html( $tab[0] ) . '</span></button>';
		}
		echo '</div><div class="rs-options-content">';

		self::render_slides_panel( $post );

		foreach ( $tabs as $id => $tab ) {
			echo '<div class="rs-options-panel" data-panel="' . esc_attr( $id ) . '">';
			foreach ( $tab[2] as $section ) {
				self::render_section( $section, $sections[ $section ], $values );
			}
			echo '</div>';
		}

		echo '</div></div>';
	}

	private static function render_section( $id, array $section, array $values ) {
		list( $title, $desc, $fields, $advanced ) = $section;

		echo '<section class="rs-section"><h3 class="rs-options-section-title">' . esc_html( $title ) . '</h3>';
		if ( $desc ) {
			echo '<p class="rs-options-section-desc">' . esc_html( $desc ) . '</p>';
		}
		echo '<div class="rs-fields">';
		foreach ( $fields as $key => $labels ) {
			self::render_field( $key, $labels, $values[ $key ] );
		}
		echo '</div>';
		if ( 'thumbnails' === $id ) {
			echo '<p class="rs-note" hidden>' . esc_html__( 'Dots and thumbnails are both at the bottom, so the thumbnails cover the dots. Switch one of them off or move it to the side.', 'rebel-slider' ) . '</p>';
		}
		if ( $advanced ) {
			echo '<details class="rs-advanced"><summary>' . esc_html__( 'More options', 'rebel-slider' ) . '</summary><div class="rs-fields">';
			foreach ( $advanced as $key => $labels ) {
				self::render_field( $key, $labels, $values[ $key ] );
			}
			echo '</div></details>';
		}
		echo '</section>';
	}

	private static function render_slides_panel( $post ) {
		echo '<div class="rs-options-panel active" data-panel="slides">';
		echo '<div id="rs-strip">';
		echo '<button type="button" id="rs-add-slides"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><span>' . esc_html__( 'Add images', 'rebel-slider' ) . '</span><small>' . esc_html__( 'Every image becomes a slide. You can choose several at once.', 'rebel-slider' ) . '</small></button></div>';
		echo '<p class="description rs-strip-hint">' . esc_html__( 'Click a slide to edit it. Drag slides to change their order.', 'rebel-slider' ) . '</p>';
		echo '<div id="rs-slides">';
		foreach ( Rebel_Slider_Settings::get_slides( $post->ID ) as $index => $slide ) {
			self::render_slide( $index, $slide );
		}
		echo '</div><template id="rs-slide-template">';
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
		// A missing color of the current design was left empty and has to stay so.
		$value  = function ( $key ) use ( $slide, $fields ) {
			if ( isset( $slide[ $key ] ) ) {
				return $slide[ $key ];
			}
			if ( 'color' === $fields[ $key ]['type'] && isset( $slide['slide_text_effect'] ) && in_array( $slide['slide_text_effect'], $fields[ $key ]['effects'], true ) ) {
				return '';
			}
			return empty( $fields[ $key ]['effects'] ) ? '' : $fields[ $key ]['default'];
		};
		$design = $value( 'slide_text_effect' ) ? $value( 'slide_text_effect' ) : 'none';

		echo '<div class="rs-slide" hidden><div class="rs-slide-head"><h3 class="rs-slide-title"></h3>';
		foreach ( array(
			'rs-move-prev'       => array( 'dashicons-arrow-left-alt2', __( 'Move slide forward', 'rebel-slider' ), '' ),
			'rs-move-next'       => array( 'dashicons-arrow-right-alt2', __( 'Move slide back', 'rebel-slider' ), '' ),
			'rs-duplicate-slide' => array( 'dashicons-admin-page', '', __( 'Duplicate', 'rebel-slider' ) ),
			'rs-remove-slide'    => array( 'dashicons-trash', '', __( 'Remove', 'rebel-slider' ) ),
		) as $class => $button ) {
			echo '<button type="button" class="button ' . esc_attr( $class ) . '"' . ( $button[1] ? ' aria-label="' . esc_attr( $button[1] ) . '" title="' . esc_attr( $button[1] ) . '"' : '' ) . '><span class="dashicons ' . esc_attr( $button[0] ) . '" aria-hidden="true"></span>' . esc_html( $button[2] ) . '</button>';
		}
		echo '</div><div class="rs-slide-body">';

		// Image.
		echo '<div class="rs-slide-image"><h4>' . esc_html__( 'Image', 'rebel-slider' ) . '</h4>';
		echo '<button type="button" class="rs-image-button rs-select-image"><img alt="" /><span>' . esc_html__( 'Choose image', 'rebel-slider' ) . '</span></button>';
		echo '<details class="rs-advanced"><summary>' . esc_html__( 'Use an image address', 'rebel-slider' ) . '</summary><div class="rs-field"><label class="rs-label" for="' . esc_attr( $id( 'plugin_slide_image' ) ) . '">' . esc_html__( 'Image address (URL)', 'rebel-slider' ) . '</label>';
		self::text( $name( 'plugin_slide_image' ), $id( 'plugin_slide_image' ), $value( 'plugin_slide_image' ), 'rs-image-url' );
		echo '<input type="hidden" class="rs-image-id" name="' . esc_attr( $name( 'plugin_slide_image_id' ) ) . '" value="' . esc_attr( $value( 'plugin_slide_image_id' ) ) . '" /></div></details></div>';

		// Text.
		$designs = array();
		for ( $i = 1; $i <= 4; $i++ ) {
			/* translators: %d: text design number */
			$designs[ 'effect-' . $i ] = array( sprintf( __( 'Design %d', 'rebel-slider' ), $i ), '<img src="' . esc_url( plugins_url( 'img/effect-' . $i . '.png', __FILE__ ) ) . '" alt="" />' );
		}
		echo '<div class="rs-slide-text"><h4>' . esc_html__( 'Text', 'rebel-slider' ) . '</h4>';
		self::cards( $name( 'slide_text_effect' ), $design, self::modern_designs() );
		echo '<details class="rs-advanced"' . ( isset( $designs[ $design ] ) ? ' open' : '' ) . '><summary>' . esc_html__( 'Classic designs', 'rebel-slider' ) . '</summary>';
		self::cards( $name( 'slide_text_effect' ), $design, $designs );
		echo '</details><div class="rs-fields">';

		foreach ( self::slide_text_labels() as $key => $label ) {
			$type = $fields[ $key ]['type'];
			$wide = in_array( $key, array( 'plugin_slide_title', 'plugin_slide_description' ), true );
			echo '<div class="rs-field' . ( $wide ? ' rs-field-wide' : '' ) . '" data-rs-designs="' . esc_attr( implode( ' ', $fields[ $key ]['effects'] ) ) . '">';
			echo '<label class="rs-label" for="' . esc_attr( $id( $key ) ) . '">' . esc_html( $label ) . '</label>';
			if ( 'color' === $type ) {
				self::color( $name( $key ), $id( $key ), $value( $key ), $fields[ $key ]['default'] );
			} elseif ( 'html' === $type ) {
				echo '<textarea rows="2" id="' . esc_attr( $id( $key ) ) . '" name="' . esc_attr( $name( $key ) ) . '">' . esc_textarea( $value( $key ) ) . '</textarea>';
			} else {
				self::text( $name( $key ), $id( $key ), $value( $key ) );
			}
			echo '</div>';
		}
		echo '</div></div>';

		// Transition.
		echo '<div class="rs-slide-effect"><h4>' . esc_html__( 'Transition', 'rebel-slider' ) . ' <button type="button" class="button button-small rs-effect-all">' . esc_html__( 'Use for all slides', 'rebel-slider' ) . '</button></h4>';
		echo '<div class="rs-effect-main"><div class="rs-effects">';
		foreach ( array( __( 'Swipe', 'rebel-slider' ) => '' ) + self::effects()['modern'] as $effect => $code ) {
			echo '<button type="button" class="rs-effect" data-code="' . esc_attr( $code ) . '" aria-pressed="false"><span class="rs-fx rs-fx-' . esc_attr( '' === $code ? 'slide' : sanitize_title( $effect ) ) . '" aria-hidden="true"><i></i><i></i></span><span>' . esc_html( $effect ) . '</span></button>';
		}
		echo '</div><div class="rs-effect-side"><iframe class="rs-effect-demo" title="' . esc_attr__( 'Transition demo', 'rebel-slider' ) . '"></iframe></div></div>';
		echo '<details class="rs-advanced rs-effect-more"><summary>' . esc_html__( 'Classic and custom transitions', 'rebel-slider' ) . '</summary><div class="rs-fields">';
		echo '<div class="rs-field"><label class="rs-label" for="' . esc_attr( $id( 'effect-picker' ) ) . '">' . esc_html__( 'Classic transition', 'rebel-slider' ) . '</label>';
		echo '<select class="rs-effect-picker" id="' . esc_attr( $id( 'effect-picker' ) ) . '"><option value="choose" disabled>' . esc_html__( 'Choose…', 'rebel-slider' ) . '</option>';
		foreach ( self::effects()['classic'] as $effect => $code ) {
			echo '<option value="' . esc_attr( $code ) . '">' . esc_html( $effect ) . '</option>';
		}
		echo '</select></div><div class="rs-field"><label class="rs-label" for="' . esc_attr( $id( 'plugin_effects' ) ) . '">' . esc_html__( 'Jssor transition code', 'rebel-slider' ) . '</label>';
		self::text( $name( 'plugin_effects' ), $id( 'plugin_effects' ), $value( 'plugin_effects' ), 'code rs-effect-code' );
		echo '</div></div></details></div></div></div>';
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

	/** The preview itself is loaded by the script. */
	public static function render_preview_box() {
		echo '<div class="rs-preview is-empty">';
		echo '<iframe id="rs-preview-frame" title="' . esc_attr__( 'Slider preview', 'rebel-slider' ) . '"></iframe>';
		echo '<div class="rs-preview-bar"><button type="button" class="button button-small rs-preview-play">' . esc_html__( 'Play slider', 'rebel-slider' ) . '</button>';
		echo '<span class="rs-segments rs-preview-size" role="group" aria-label="' . esc_attr__( 'Preview size', 'rebel-slider' ) . '"><button type="button" aria-pressed="true" data-width="">' . esc_html__( 'Computer', 'rebel-slider' ) . '</button><button type="button" aria-pressed="false" data-width="360">' . esc_html__( 'Phone', 'rebel-slider' ) . '</button></span>';
		echo '<span class="rs-preview-status" aria-live="polite"></span></div></div>';
	}

	public static function render_shortcode_box( $post ) {
		$shortcode = '[rebel page_id="' . absint( $post->ID ) . '"]';
		$row       = function ( $id, $label, $code ) {
			echo '<p class="rs-copy-row"><label class="rs-label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			echo '<span><input type="text" id="' . esc_attr( $id ) . '" class="code" readonly="readonly" value="' . esc_attr( $code ) . '" />';
			echo '<button type="button" class="button rs-copy" data-target="' . esc_attr( $id ) . '">' . esc_html__( 'Copy', 'rebel-slider' ) . '</button></span></p>';
		};

		if ( 'publish' !== $post->post_status ) {
			echo '<p>' . esc_html__( 'Publish the slider first. Until then it is not shown on your site.', 'rebel-slider' ) . '</p>';
		}
		if ( class_exists( 'WP_Block_Type_Registry' ) && WP_Block_Type_Registry::get_instance()->is_registered( Rebel_Slider_Block::NAME ) ) {
			echo '<p>' . esc_html__( 'In the block editor, add the "Rebel Slider" block and choose this slider.', 'rebel-slider' ) . '</p>';
		}
		$row( 'rs-shortcode', __( 'Or paste this into a page or post', 'rebel-slider' ), $shortcode );
		echo '<details class="rs-advanced"><summary>' . esc_html__( 'For theme files (PHP)', 'rebel-slider' ) . '</summary>';
		$row( 'rs-php-code', __( 'PHP code', 'rebel-slider' ), "<?php echo do_shortcode( '" . $shortcode . "' ); ?>" );
		echo '</details>';
	}

	/* ------------------------------------------------------------------ */
	/* List of sliders                                                     */
	/* ------------------------------------------------------------------ */

	public static function list_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new['rs_image'] = __( 'Image', 'rebel-slider' );
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['rs_slides']    = __( 'Slides', 'rebel-slider' );
				$new['rs_shortcode'] = __( 'Shortcode', 'rebel-slider' );
			}
		}
		return $new;
	}

	public static function render_list_column( $column, $post_id ) {
		if ( 'rs_shortcode' === $column ) {
			echo '<code class="rs-list-code">[rebel page_id="' . absint( $post_id ) . '"]</code>';
			return;
		}
		$slides = Rebel_Slider_Settings::get_slides( $post_id );
		if ( 'rs_slides' === $column ) {
			echo esc_html( number_format_i18n( count( $slides ) ) );
		} elseif ( 'rs_image' === $column && ! empty( $slides[0]['plugin_slide_image'] ) ) {
			$small = empty( $slides[0]['plugin_slide_image_id'] ) ? '' : wp_get_attachment_image_url( $slides[0]['plugin_slide_image_id'], 'medium' );
			echo '<img class="rs-list-image" src="' . esc_url( $small ? $small : $slides[0]['plugin_slide_image'] ) . '" alt="" loading="lazy" />';
		}
	}

	public static function render_feedback_box() {
		?>
		<p><?php esc_html_e( 'Your review tells us what to build next. Even a single word is worth gold for us.', 'rebel-slider' ); ?></p>
		<p><a class="button" href="https://freelancermartin.com/contact-me/"><?php esc_html_e( 'Write your feedback', 'rebel-slider' ); ?></a></p>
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
		$settings = Rebel_Slider_Settings::from_request( $request );
		$slides   = Rebel_Slider_Settings::slides_from_request( $request );

		// Hold the preview on the slide that is being edited.
		if ( isset( $request['rs_preview_slide'] ) && is_numeric( $request['rs_preview_slide'] ) ) {
			$before = array_slice( $slides, 0, absint( $request['rs_preview_slide'] ) );

			$settings['slide_autoplay'] = 0;
			$settings['start_index']    = count(
				array_filter(
					$before,
					function ( $slide ) {
						return ! empty( $slide['plugin_slide_image'] );
					}
				)
			);
		}
		wp_send_json_success( array( 'html' => self::preview_html( $post_id, $settings, $slides ) ) );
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
		$settings = array_merge( Rebel_Slider_Settings::defaults(), array( 'font_family' => 'system-ui, sans-serif' ) );

		return self::preview_html( 0, $settings, $slides );
	}

	/**
	 * Full HTML document for a preview iframe, or '' without images.
	 */
	public static function preview_html( $post_id, array $settings, array $slides ) {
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
