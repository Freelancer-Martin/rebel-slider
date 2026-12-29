<?php
/**
 * Builds the CSS of a single slider.
 *
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/public
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RebelSliderStyles {

	/**
	 * Font and background styles, limited to one slider.
	 *
	 * @param string $element_id HTML ID of the slider.
	 * @param array  $settings   Sanitized slider settings.
	 * @return string
	 */
	public static function render( $element_id, array $settings ) {
		$font = array(
			'font-family'  => $settings['font_family'],
			'font-style'   => $settings['font_style'],
			'font-variant' => $settings['font_variant'],
			'font-weight'  => $settings['font_weight'],
			'color'        => $settings['font_color'],
		);

		$title_size = (float) $settings['title_font_size'];
		$desc_size  = (float) $settings['desc_font_size'];
		$title      = $font + array( 'font-size' => $title_size > 0 ? $title_size . 'px' : '' );
		$desc       = $font + array( 'font-size' => $desc_size > 0 ? $desc_size . 'px' : '' );

		$css  = self::rule( "#$element_id .slider-title-container", $title );
		$css .= self::rule( "#$element_id .slider-desc-container,#$element_id .slider-button-container", $desc );
		$css .= self::rule(
			"#$element_id .slider-text-container",
			array( 'background-color' => $settings['text_background-color'] )
		);

		// The CSS text designs read the same settings through custom properties.
		$css .= self::rule(
			"#$element_id",
			array(
				'--rs-title-size'  => $title['font-size'],
				'--rs-desc-size'   => $desc['font-size'],
				'--rs-text-color'  => $settings['font_color'],
				'--rs-box-color'   => $settings['text_background-color'],
				'--rs-font-family' => $settings['font_family'],
				'--rs-font-weight' => $settings['font_weight'],
				'--rs-font-style'  => $settings['font_style'],
				'--rs-font-caps'   => $settings['font_variant'],
			)
		);

		return '' === $css ? '' : "<style>$css</style>";
	}

	private static function rule( $selector, $declarations ) {
		$css = '';
		foreach ( array_filter( $declarations, 'strlen' ) as $property => $value ) {
			$css .= "$property:$value;";
		}
		return '' === $css ? '' : $selector . '{' . $css . '}';
	}
}
