<?php
/**
 * Slider settings schema.
 *
 * Single source of truth for every slider option: its meta key, default and
 * sanitizing. Used by the admin save handler, the live preview and the
 * front end.
 *
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/includes
 */
if ( ! defined( 'WPINC' ) ) {
	die;
}

class Rebel_Slider_Settings {

	const PREFIX     = 'slider_';
	const SLIDES_KEY = 'plugin_demo';

	const DEFAULT_EFFECT = '{$Duration:900,$Opacity:2}';

	/** Version 1.0.0 saved the slide duration under a key with a trailing space. */
	const LEGACY_DURATION_KEY = 'slider_slide_durations ';

	/**
	 * Slider options; the meta key is PREFIX + the array key.
	 *
	 * type: int | choice | color | css
	 * new:      default of new sliders, where it differs from what saved sliders
	 *           without a value have always used.
	 * optional: an empty value is meaningful ("not shown" / "not set") and is
	 *           not replaced by the default on saved sliders.
	 */
	public static function fields() {
		$bool_nav = array( 0, 1, 2 );
		return array(
			// General.
			'slide_autoplay'            => array( 'type' => 'choice', 'default' => 1, 'choices' => array( 0, 1, 2, 4, 8, 12 ) ),
			'slide_idles'               => array( 'type' => 'int', 'default' => 3000 ),
			'slide_durations'           => array( 'type' => 'int', 'default' => 500 ),
			'Pause_On_Hover'            => array( 'type' => 'choice', 'default' => 1, 'choices' => array( 0, 1, 2, 3, 4, 8, 12 ) ),
			'Fill_Mode'                 => array( 'type' => 'choice', 'default' => 0, 'new' => 2, 'choices' => array( 0, 1, 2, 4, 5 ) ),
			'Slide_Width'               => array( 'type' => 'int', 'default' => 0 ),
			'Slide_Height'              => array( 'type' => 'int', 'default' => 0 ),
			'Play_Orientation'          => array( 'type' => 'choice', 'default' => 1, 'choices' => array( 1, 2 ) ),
			'Drag_Orientation'          => array( 'type' => 'choice', 'default' => 1, 'choices' => array( 0, 1, 2, 3 ) ),
			'loop_options'              => array( 'type' => 'choice', 'default' => 1, 'choices' => array( 0, 1, 2 ) ),
			// Style.
			'plugin_arrows'             => array( 'type' => 'choice', 'default' => 2, 'choices' => array( 1, 2 ), 'optional' => true ),
			// Fonts.
			'text_background-color'     => array( 'type' => 'color', 'default' => 'rgba(0,0,0,0.5)', 'optional' => true ),
			'font_family'               => array( 'type' => 'css', 'default' => '', 'optional' => true ),
			'font_weight'               => array( 'type' => 'css', 'default' => '600', 'optional' => true ),
			'title_font_size'           => array( 'type' => 'css', 'default' => '52', 'optional' => true ),
			'desc_font_size'            => array( 'type' => 'css', 'default' => '22', 'optional' => true ),
			'font_style'                => array( 'type' => 'css', 'default' => 'normal', 'optional' => true ),
			'font_variant'              => array( 'type' => 'css', 'default' => 'normal', 'optional' => true ),
			'font_color'                => array( 'type' => 'color', 'default' => '#ffffff', 'optional' => true ),
			// Bullets.
			'Bullet_Chance_To_Shows'    => array( 'type' => 'choice', 'default' => 2, 'choices' => $bool_nav ),
			'Bullet_Action_Mode'        => array( 'type' => 'choice', 'default' => 2, 'choices' => array( 1, 2 ) ),
			'Bullet_Steps'              => array( 'type' => 'int', 'default' => 1 ),
			'Bullet_Rows'               => array( 'type' => 'int', 'default' => 1 ),
			'Bullet_SpacingX'           => array( 'type' => 'int', 'default' => 10 ),
			'Bullet_SpacingY'           => array( 'type' => 'int', 'default' => 10 ),
			'Bullet_Orientation'        => array( 'type' => 'choice', 'default' => 1, 'choices' => array( 1, 2 ), 'optional' => true ),
			// Thumbnails.
			'Thumbnail_Chance_To_Shows' => array( 'type' => 'choice', 'default' => 2, 'choices' => $bool_nav ),
			'Thumbnail_Action_Mode'     => array( 'type' => 'choice', 'default' => 2, 'choices' => array( 1, 2 ) ),
			'Thumbnail_Steps'           => array( 'type' => 'int', 'default' => 1 ),
			'Thumbnail_Rows'            => array( 'type' => 'int', 'default' => 2, 'new' => 1 ),
			'Thumbnail_SpacingX'        => array( 'type' => 'int', 'default' => 10 ),
			'Thumbnail_SpacingY'        => array( 'type' => 'int', 'default' => 10 ),
			'Thumbnail_Orientation'     => array( 'type' => 'choice', 'default' => '', 'choices' => array( 1, 2 ), 'optional' => true ),
		);
	}

	/**
	 * Fields of one slide. "effects" lists the text designs that use the
	 * field; for other designs it is hidden and not saved.
	 */
	public static function slide_fields() {
		return array(
			'plugin_effects'               => array( 'type' => 'effect', 'default' => self::DEFAULT_EFFECT ),
			'slide_text_effect'            => array( 'type' => 'design', 'default' => 'none' ),
			'plugin_slide_title'           => array( 'type' => 'text', 'default' => 'Your title', 'effects' => array( 'left', 'center', 'bottom', 'card', 'effect-1', 'effect-2', 'effect-3', 'effect-4' ) ),
			'plugin_slide_title_2'         => array( 'type' => 'text', 'default' => 'AMAZING', 'effects' => array( 'effect-3' ) ),
			'plugin_slide_title_3'         => array( 'type' => 'text', 'default' => 'DESIGN', 'effects' => array( 'effect-3' ) ),
			'button_background_color'      => array( 'type' => 'color', 'default' => '#2563eb', 'effects' => array( 'left', 'center', 'bottom', 'card', 'effect-1', 'effect-2' ) ),
			'border_background_color'      => array( 'type' => 'color', 'default' => '#11e299', 'effects' => array( 'effect-4' ) ),
			'container_background_color'   => array( 'type' => 'color', 'default' => '#ffffff', 'effects' => array( 'effect-4' ) ),
			'plugin_slide_description'     => array( 'type' => 'html', 'default' => 'A short description of this slide.', 'effects' => array( 'left', 'center', 'bottom', 'card', 'effect-1', 'effect-2' ) ),
			'plugin_slide_image'           => array( 'type' => 'url', 'default' => '' ),
			'plugin_slide_image_id'        => array( 'type' => 'id', 'default' => '' ),
			'plugin_slide_button_text'     => array( 'type' => 'text', 'default' => 'Read more', 'effects' => array( 'left', 'center', 'bottom', 'card', 'effect-1', 'effect-2' ) ),
			'plugin_slide_button_text_url' => array( 'type' => 'url', 'default' => '#', 'effects' => array( 'left', 'center', 'bottom', 'card', 'effect-1', 'effect-2' ) ),
		);
	}

	public static function designs() {
		return array( 'none', 'left', 'center', 'bottom', 'card', 'effect-1', 'effect-2', 'effect-3', 'effect-4' );
	}

	/** Settings of a new slider. */
	public static function defaults() {
		$defaults = array();
		foreach ( self::fields() as $key => $field ) {
			$defaults[ $key ] = isset( $field['new'] ) ? $field['new'] : $field['default'];
		}
		return $defaults;
	}

	public static function slide_defaults() {
		return wp_list_pluck( self::slide_fields(), 'default' );
	}

	/**
	 * Sanitize one raw (already unslashed) value. Invalid and empty values
	 * become '' for optional fields and the default for all others.
	 */
	private static function sanitize( array $field, $raw ) {
		$raw   = is_scalar( $raw ) ? trim( (string) $raw ) : '';
		$empty = empty( $field['optional'] ) ? $field['default'] : '';

		switch ( $field['type'] ) {
			case 'int':
				return is_numeric( $raw ) ? max( 0, (int) $raw ) : $empty;
			case 'choice':
				return is_numeric( $raw ) && in_array( (int) $raw, $field['choices'], true ) ? (int) $raw : $empty;
			case 'color':
				return self::sanitize_color( $raw );
			case 'css':
				// Strip everything that could end a CSS declaration.
				return trim( (string) preg_replace( '/[^\w\s,.%-]/u', '', $raw ) );
			case 'effect':
				return self::sanitize_effect( $raw );
			case 'design':
				return in_array( $raw, self::designs(), true ) ? $raw : $field['default'];
			case 'text':
				return sanitize_text_field( $raw );
			case 'html':
				return wp_kses_post( $raw );
			case 'url':
				return esc_url_raw( $raw );
			case 'id':
				return absint( $raw ) ? absint( $raw ) : '';
		}
		return '';
	}

	/** Allow only hex, rgb(a), hsl(a) and named colors. */
	private static function sanitize_color( $raw ) {
		return preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([0-9\s.,%\/]+\)|[a-z]+)$/i', $raw ) ? $raw : '';
	}

	/**
	 * Accept only plain Jssor object literals. Without parentheses, quotes,
	 * backticks and "=" the value cannot call or assign anything.
	 */
	private static function sanitize_effect( $raw ) {
		$raw = trim( $raw, " \t\r\n," );
		// Two words in a row would allow operators such as "new" and "delete".
		if ( ! preg_match( '/^\{[\w$.:,{}\[\]\s-]*\}$/', $raw ) || preg_match( '/[\w$]\s+[\w$]/', $raw ) ) {
			return '';
		}

		// Unbalanced brackets would break the script of the whole slider.
		$stack = array();
		$pairs = array( '}' => '{', ']' => '[' );
		foreach ( str_split( $raw ) as $char ) {
			if ( '{' === $char || '[' === $char ) {
				$stack[] = $char;
			} elseif ( isset( $pairs[ $char ] ) && array_pop( $stack ) !== $pairs[ $char ] ) {
				return '';
			}
		}
		return $stack ? '' : $raw;
	}

	/**
	 * All options of a saved slider.
	 */
	public static function get( $post_id ) {
		if ( 'auto-draft' === get_post_status( $post_id ) ) {
			return self::defaults();
		}

		$values = array();
		foreach ( self::fields() as $key => $field ) {
			$raw = get_post_meta( $post_id, self::PREFIX . $key, true );
			if ( 'slide_durations' === $key && ! is_numeric( $raw ) ) {
				$raw = get_post_meta( $post_id, self::LEGACY_DURATION_KEY, true );
			}
			$values[ $key ] = self::sanitize( $field, $raw );
		}
		return $values;
	}

	/**
	 * Slides of a saved slider.
	 */
	public static function get_slides( $post_id ) {
		return self::sanitize_slides( get_post_meta( $post_id, self::SLIDES_KEY, true ) );
	}

	/**
	 * Options from a submitted form (save handler and live preview).
	 *
	 * @param array $request Unslashed request data.
	 */
	public static function from_request( array $request ) {
		$values = array();
		foreach ( self::fields() as $key => $field ) {
			$name           = self::PREFIX . $key;
			$values[ $key ] = self::sanitize( $field, isset( $request[ $name ] ) ? $request[ $name ] : '' );
		}
		return $values;
	}

	public static function slides_from_request( array $request ) {
		return self::sanitize_slides( isset( $request[ self::SLIDES_KEY ] ) ? $request[ self::SLIDES_KEY ] : array() );
	}

	private static function sanitize_slides( $raw ) {
		$slides = array();
		foreach ( is_array( $raw ) ? $raw : array() as $raw_slide ) {
			if ( ! is_array( $raw_slide ) ) {
				continue;
			}
			$fields = self::slide_fields();
			$design = self::sanitize( $fields['slide_text_effect'], isset( $raw_slide['slide_text_effect'] ) ? $raw_slide['slide_text_effect'] : '' );
			$slide  = array();
			foreach ( $fields as $key => $field ) {
				if ( isset( $raw_slide[ $key ] ) && ( empty( $field['effects'] ) || in_array( $design, $field['effects'], true ) ) ) {
					$slide[ $key ] = self::sanitize( $field, $raw_slide[ $key ] );
				}
			}
			$slides[] = $slide;
		}
		return $slides;
	}

	public static function save( $post_id, array $values, array $slides ) {
		foreach ( $values as $key => $value ) {
			update_post_meta( $post_id, self::PREFIX . $key, $value );
		}
		delete_post_meta( $post_id, self::LEGACY_DURATION_KEY );

		// update_post_meta() expects slashed data.
		update_post_meta( $post_id, self::SLIDES_KEY, wp_slash( $slides ) );
	}
}
