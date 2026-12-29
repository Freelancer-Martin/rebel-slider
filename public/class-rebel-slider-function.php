<?php
/**
 * Builds the HTML and JavaScript of a slider.
 *
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/public
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RebelSliderFunction {

	/** @var string HTML ID of the slider. */
	private $element_id;

	/** @var array Values from Rebel_Slider_Settings::get() or from_request(). */
	private $settings;

	/** @var array[] Slides from Rebel_Slider_Settings. */
	private $slides;

	/** @var int[] How many times each slider was rendered on this page. */
	private static $rendered = array();

	public function __construct( $post_id, array $settings, array $slides ) {
		$post_id = (int) $post_id;
		$count   = isset( self::$rendered[ $post_id ] ) ? self::$rendered[ $post_id ] + 1 : 1;

		self::$rendered[ $post_id ] = $count;

		$this->element_id = 'jssor_' . $post_id . ( $count > 1 ? '_' . $count : '' );
		$this->settings   = $settings;
		$this->slides     = $slides;
	}

	/**
	 * @return string Complete slider markup, or an empty string without slides.
	 */
	public function render() {
		$slides  = '';
		$count   = 0;
		$effects = array();
		foreach ( $this->slides as $slide ) {
			if ( empty( $slide['plugin_slide_image'] ) ) {
				continue;
			}
			$slides .= $this->slide( $slide, $count++ );
			if ( ! empty( $slide['plugin_effects'] ) ) {
				$effects[] = $slide['plugin_effects'];
			}
		}

		if ( '' === $slides ) {
			return '';
		}

		return RebelSliderStyles::render( $this->element_id, $this->settings )
			. '<div id="' . $this->element_id . '" style="position:relative;margin:0 auto;top:0px;left:0px;width:1300px;height:600px;overflow:hidden;visibility:hidden;background-color:#24262e;">'
			. '<div data-u="slides" style="cursor:default;position:relative;top:0px;width:1300px;height:600px;overflow:hidden;">' . $slides . '</div>'
			. $this->bullets()
			. $this->arrows()
			. $this->thumbnails()
			. '</div>'
			. $this->script( $effects );
	}

	private function slide( $entry, $index ) {
		$text = function ( $key ) use ( $entry ) {
			return isset( $entry[ $key ] ) ? (string) $entry[ $key ] : '';
		};
		$background = function ( $key ) use ( $text ) {
			$color = esc_attr( $text( $key ) );
			return '' === $color ? '' : 'background-color:' . $color . ';';
		};

		$image  = esc_url( $text( 'plugin_slide_image' ) );
		$title  = esc_html( $text( 'plugin_slide_title' ) );
		$title2 = esc_html( $text( 'plugin_slide_title_2' ) );
		$title3 = esc_html( $text( 'plugin_slide_title_3' ) );
		$alt    = esc_attr( $text( 'plugin_slide_title' ) );
		$desc   = wp_kses_post( $text( 'plugin_slide_description' ) );

		// Jssor needs the images right away, so keep WordPress from lazy loading them.
		$html  = '<div>';
		$html .= '<img data-u="image" loading="eager" src="' . $image . '" alt="' . $alt . '" />';
		$html .= '<img data-u="thumb" loading="eager" src="' . $image . '" alt="' . $alt . '" />';

		switch ( $text( 'slide_text_effect' ) ) {
			case 'left':
			case 'center':
			case 'bottom':
			case 'card':
				$html .= $this->modern_text( $text, $title, $desc, $index );
				break;

			case 'effect-1':
				$html .= '<div data-p="267">
					<div class="slider-text-container" data-p="150" style="position:absolute;top:184px;left:283px;width:800px;height:400px;overflow:hidden;">
						<div data-u="caption" data-t="1" style="position:absolute;top:170px;left:164px;width:461px;height:28px;text-align:center;">
							<div class="slider-desc-container">' . $desc . '</div>
						</div>
						<div data-u="caption" data-t="2" style="position:absolute;top:97px;left:71px;width:658px;height:92px;text-align:center;">
							<div class="slider-title-container">' . $title . '</div>
						</div>
						' . $this->button( $text, $background, 'top:292px;left:302px;' ) . '
					</div>
				</div>';
				break;

			case 'effect-2':
				$html .= '<div>
					<div class="slider-text-container" data-p="138" style="position:absolute;top:80px;left:170px;width:600px;height:500px;overflow:hidden;">
						<div class="slider-desc-container" data-u="caption" data-t="6" style="position:absolute;top:170px;left:91px;width:405px;height:119px;">' . $desc . '</div>
						<div class="slider-title-container" data-u="caption" data-t="7" style="position:absolute;top:95px;left:88px;width:413px;height:53px;">' . $title . '</div>
						<div data-u="caption" data-t="8" data-p="114" style="position:absolute;top:-1px;left:89px;width:481px;height:427px;border:12px solid #ffffff;background-clip:padding-box;box-sizing:border-box;"></div>
					</div>
					' . $this->button( $text, $background, 'top:450px;left:302px;margin:1%;' ) . '
				</div>';
				break;

			case 'effect-3':
				$html .= '<div data-p="267">
					<div class="slider-text-container" data-p="143" style="position:absolute;top:29px;left:308px;width:715px;height:429px;overflow:hidden;">
						<div data-u="caption" data-t="12" data-p="15" style="position:absolute;top:160px;left:382px;width:13px;height:107px;background-color:#a64d01;"></div>
						<div data-u="caption" class="slider-title-container" data-t="13" style="position:absolute;top:156px;left:410px;width:267px;height:61px;font-weight:900;color:#000000;line-height:1;text-align:left;">' . $title . '</div>
						<div data-u="caption" data-t="14" style="position:absolute;top:182px;left:39px;width:333px;height:61px;font-size:57px;font-weight:900;color:#000000;line-height:1;text-align:center;">' . $title2 . '</div>
						<div data-u="caption" data-t="15" style="position:absolute;top:224px;left:406px;width:180px;height:43px;font-size:43px;color:#a64d01;line-height:1;text-align:center;">' . $title3 . '</div>
					</div>
				</div>';
				break;

			case 'effect-4':
				$box    = $background( 'border_background_color' );
				$border = $background( 'container_background_color' );

				$html .= '<div data-p="267">
					<div class="slider-text-container" data-p="132" style="position:absolute;top:139px;left:357px;width:658px;height:395px;overflow:hidden;">
						<div class="text-effect4-container" data-u="caption" data-t="16" data-p="90" style="position:absolute;top:135px;left:25px;width:608px;height:110px;' . $box . '"></div>
						<div class="text-effect4-container" data-u="caption" data-t="17" data-p="90" style="position:absolute;top:135px;left:25px;width:608px;height:110px;' . $box . '"></div>
						<div class="text-effect4-border" data-u="caption" data-t="18" data-p="77" style="position:absolute;top:122px;left:25px;width:608px;height:8px;' . $border . '"></div>
						<div class="text-effect4-border" data-u="caption" data-t="19" data-p="77" style="position:absolute;top:250px;left:25px;width:608px;height:8px;' . $border . '"></div>
						<div class="slider-title-container" data-u="caption" data-t="20" style="position:absolute;top:165px;left:115px;width:505px;height:58px;text-align:center;">' . $title . '</div>
					</div>
				</div>';
				break;
		}

		return $html . '</div>';
	}

	/**
	 * Text designs laid out with CSS; see "text designs" in rebel-slider-public.css.
	 */
	private function modern_text( $text, $title, $desc, $index ) {
		$label = esc_html( $text( 'plugin_slide_button_text' ) );
		$url   = esc_url( $text( 'plugin_slide_button_text_url' ) );
		$color = $text( 'button_background_color' );
		$html  = '';

		if ( '' !== $title ) {
			$html .= '<div class="rs-text-title">' . $title . '</div>';
		}
		if ( '' !== $desc ) {
			$html .= '<div class="rs-text-desc">' . $desc . '</div>';
		}
		if ( '' !== $label && '' !== $url ) {
			$style = '' === $color ? '' : ' style="background-color:' . esc_attr( $color ) . ';color:' . self::contrast( $color ) . '"';
			$html .= '<div><a class="rs-text-button" href="' . $url . '"' . $style . '>' . $label . '</a></div>';
		}

		return '' === $html ? '' : '<div class="rs-text rs-text-' . esc_attr( $text( 'slide_text_effect' ) ) . '" data-rs-slide="' . (int) $index . '"><div class="rs-text-inner">' . $html . '</div></div>';
	}

	/**
	 * Readable text color on a hex or rgb(a) background.
	 */
	private static function contrast( $color ) {
		if ( preg_match( '/^#([0-9a-f]{3,8})$/i', $color, $m ) ) {
			$hex = strlen( $m[1] ) < 6 ? $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2] : $m[1];
			$rgb = array_map( 'hexdec', str_split( substr( $hex, 0, 6 ), 2 ) );
		} elseif ( preg_match( '/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/i', $color, $m ) ) {
			$rgb = array_slice( $m, 1 );
		} else {
			return '#fff';
		}
		return 0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2] > 160 ? '#111' : '#fff';
	}

	private function button( $text, $background, $position ) {
		$label = esc_html( $text( 'plugin_slide_button_text' ) );
		if ( '' === $label ) {
			return '';
		}

		$box   = 'width:220px;height:60px;border-radius:7px;background-clip:padding-box;';
		$style = 'position:absolute;top:0px;left:0px;' . $box . 'text-align:center;padding:4%;' . $background( 'button_background_color' );

		return '<a href="' . esc_url( $text( 'plugin_slide_button_text_url' ) ) . '" data-play="53" data-rollback="48" style="display:block;position:absolute;' . $position . $box . '">'
			. '<div class="slider-button-container" data-u="caption" data-t="3" style="' . $style . '">' . $label . '</div>'
			. '<div class="slider-button-container" data-u="caption" data-t="4" style="' . $style . '">' . $label . '</div>'
			. '</a>';
	}

	private function has_bullets() {
		return $this->settings['Bullet_Chance_To_Shows'] > 0
			&& '' !== $this->settings['Bullet_Orientation'];
	}

	private function has_thumbnails() {
		return $this->settings['Thumbnail_Chance_To_Shows'] > 0
			&& '' !== $this->settings['Thumbnail_Orientation'];
	}

	private function bullets() {
		if ( ! $this->has_bullets() ) {
			return '';
		}

		$horizontal = 1 === $this->settings['Bullet_Orientation'];
		$size       = $horizontal ? 16 : 12;

		return '<div data-u="navigator" class="' . ( $horizontal ? 'jssorb052' : 'jssorb031' ) . '" style="position:absolute;bottom:12px;right:12px;" data-autocenter="' . ( $horizontal ? 1 : 2 ) . '" data-scale="0.5" ' . ( $horizontal ? 'data-scale-bottom' : 'data-scale-right' ) . '="0.75">
			<div data-u="prototype" class="i" style="width:' . $size . 'px;height:' . $size . 'px;">
				<svg viewbox="0 0 16000 16000" style="position:absolute;top:0;left:0;width:100%;height:100%;">
					<circle class="b" cx="8000" cy="8000" r="5800"></circle>
				</svg>
			</div>
		</div>';
	}

	private function arrows() {
		$svg = '<svg viewbox="0 0 16000 16000" style="position:absolute;top:0;left:0;width:100%;height:100%;">';

		switch ( $this->settings['plugin_arrows'] ) {
			case 1:
				return '<div data-u="arrowleft" class="jssora" style="width:55px;height:55px;top:0px;left:25px;" data-autocenter="2" data-scale="0.75" data-scale-left="0.75">'
					. $svg . '<polyline class="a" points="11040,1920 4960,8000 11040,14080 "></polyline></svg></div>'
					. '<div data-u="arrowright" class="jssora" style="width:55px;height:55px;top:0px;right:25px;" data-autocenter="2" data-scale="0.75" data-scale-right="0.75">'
					. $svg . '<polyline class="a" points="4960,1920 11040,8000 4960,14080 "></polyline></svg></div>';

			case 2:
				$svg .= '<circle class="c" cx="8000" cy="8000" r="6260.9"></circle>';
				return '<div data-u="arrowleft" class="jssora" style="width:55px;height:55px;top:282px;left:30px;" data-scale="0.75">'
					. $svg . '<polyline class="a" points="7930.4,5495.7 5426.1,8000 7930.4,10504.3 "></polyline><line class="a" x1="10573.9" y1="8000" x2="5426.1" y2="8000"></line></svg></div>'
					. '<div data-u="arrowright" class="jssora" style="width:55px;height:55px;top:282px;right:30px;" data-scale="0.75">'
					. $svg . '<polyline class="a" points="8069.6,5495.7 10573.9,8000 8069.6,10504.3 "></polyline><line class="a" x1="5426.1" y1="8000" x2="10573.9" y2="8000"></line></svg></div>';
		}

		return '';
	}

	private function thumbnails() {
		if ( ! $this->has_thumbnails() ) {
			return '';
		}

		if ( 1 === $this->settings['Thumbnail_Orientation'] ) {
			$box   = 'left:0px;bottom:0px;width:980px;height:100px;';
			$attrs = 'data-autocenter="1" data-scale-bottom="0.75"';
			$item  = 'width:190px;height:90px;';
		} else {
			$box   = 'left:0px;top:0px;width:240px;height:480px;';
			$attrs = 'data-autocenter="2" data-scale-left="0.75"';
			$item  = 'width:99px;height:66px;';
		}

		return '<div data-u="thumbnavigator" class="jssort101" style="position:absolute;' . $box . 'background-color:transparent;" ' . $attrs . '>
			<div data-u="slides">
				<div data-u="prototype" class="p" style="' . $item . '">
					<div data-u="thumbnailtemplate" class="t"></div>
					<svg viewbox="0 0 16000 16000" class="cv">
						<circle class="a" cx="8000" cy="8000" r="3238.1"></circle>
						<line class="a" x1="6190.5" y1="8000" x2="9809.5" y2="8000"></line>
						<line class="a" x1="8000" y1="9809.5" x2="8000" y2="6190.5"></line>
					</svg>
				</div>
			</div>
		</div>';
	}

	/**
	 * Every value is an integer or an effect checked by Rebel_Slider_Settings.
	 */
	private function script( $effects ) {
		$options = array(
			'$AutoPlay: ' . $this->settings['slide_autoplay'],
			'$Idle: ' . $this->settings['slide_idles'],
			'$SlideDuration: ' . $this->settings['slide_durations'],
			'$PauseOnHover: ' . $this->settings['Pause_On_Hover'],
			'$FillMode: ' . $this->settings['Fill_Mode'],
			'$PlayOrientation: ' . $this->settings['Play_Orientation'],
			'$DragOrientation: ' . $this->settings['Drag_Orientation'],
			'$Loop: ' . $this->settings['loop_options'],
			'$CaptionSliderOptions: {$Class: $JssorCaptionSlideo$, $Transitions: captions, $Breaks: [[{d:2000,b:1000}]]}',
		);

		// Only set by the admin preview.
		if ( ! empty( $this->settings['start_index'] ) ) {
			$options[] = '$StartIndex: ' . (int) $this->settings['start_index'];
		}

		// 0 means the full slider size, which is what Jssor uses by default.
		foreach ( array( 'Slide_Width' => '$SlideWidth', 'Slide_Height' => '$SlideHeight' ) as $key => $option ) {
			if ( $this->settings[ $key ] > 0 ) {
				$options[] = $option . ': ' . $this->settings[ $key ];
			}
		}
		if ( $effects ) {
			$options[] = '$SlideshowOptions: {$Class: $JssorSlideshowRunner$, $Transitions: [' . implode( ',', $effects ) . '], $TransitionsOrder: 1}';
		}
		if ( '' !== $this->settings['plugin_arrows'] ) {
			$options[] = '$ArrowNavigatorOptions: {$Class: $JssorArrowNavigator$}';
		}
		if ( $this->has_bullets() ) {
			$options[] = '$BulletNavigatorOptions: {$Class: $JssorBulletNavigator$, ' . $this->navigator_options( 'Bullet' ) . '}';
		}
		if ( $this->has_thumbnails() ) {
			$options[] = '$ThumbnailNavigatorOptions: {$Class: $JssorThumbnailNavigator$, ' . $this->navigator_options( 'Thumbnail' ) . '}';
		}

		return '<script>
jQuery(function () {
	var captions = [
		' . self::CAPTIONS . '
	];
	var slider = new $JssorSlider$("' . $this->element_id . '", {
		' . implode( ",\n\t\t", $options ) . '
	});
	function scaleSlider() {
		var width = slider.$Elmt.parentNode.clientWidth;
		if (width) {
			width = Math.min(3000, width);
			slider.$ScaleWidth(width);
			// The whole slider shrinks on small screens; keep the text readable.
			slider.$Elmt.style.setProperty("--rs-text-scale", Math.min(2, Math.max(1, 800 / width)));
		} else {
			window.setTimeout(scaleSlider, 100);
		}
	}
	function showText(index) {
		jQuery(slider.$Elmt).find(".rs-text").each(function () {
			jQuery(this).toggleClass("rs-active", Number(this.getAttribute("data-rs-slide")) === index);
		});
	}
	slider.$On($JssorSlider$.$EVT_PARK, showText);
	showText(slider.$CurrentIndex());
	scaleSlider();
	$Jssor$.$AddEvent(window, "load", scaleSlider);
	$Jssor$.$AddEvent(window, "resize", scaleSlider);
	$Jssor$.$AddEvent(window, "orientationchange", scaleSlider);
});
</script>';
	}

	private function navigator_options( $type ) {
		return '$ChanceToShow: ' . $this->settings[ $type . '_Chance_To_Shows' ]
			. ', $ActionMode: ' . $this->settings[ $type . '_Action_Mode' ]
			. ', $Steps: ' . $this->settings[ $type . '_Steps' ]
			. ', $Rows: ' . $this->settings[ $type . '_Rows' ]
			. ', $SpacingX: ' . $this->settings[ $type . '_SpacingX' ]
			. ', $SpacingY: ' . $this->settings[ $type . '_SpacingY' ]
			. ', $Orientation: ' . $this->settings[ $type . '_Orientation' ];
	}

	/** Caption animations; data-t in the slide markup is an index into this list. */
	const CAPTIONS = '[{b:500,d:300,c:{x:487},e:{c:{x:16}}},{b:800,d:300,c:{x:-487},e:{c:{x:16}}}],
		[{b:800,d:300,o:-1},{b:1100,d:300,o:1}],
		[{b:-1,d:1,sX:-0.2},{b:300,d:400,sX:0.3,sY:0.4,e:{sX:19,sY:19}}],
		[{b:200,d:300,o:-1}],
		[{b:-1,d:1,o:-1},{b:100,d:300,o:1}],
		[{b:-1,d:1,o:-1,c:{t:-199}},{b:580,d:220,y:28,o:1,c:{t:199},e:{y:16,o:16,c:{t:16}}}],
		[{b:-1,d:1,o:-1,c:{m:-119}},{b:980,d:600,y:28,o:1,c:{m:119},e:{y:16,o:16,c:{m:16}}}],
		[{b:-1,d:1,o:-1,c:{t:-413}},{b:740,d:340,y:31,o:1,c:{t:413},e:{y:16,o:16,c:{t:16}}}],
		[{b:-1,d:1,sX:-1,sY:-1},{b:100,d:480,x:-32,y:38,r:180,sX:1,sY:1,e:{x:16,y:16,r:16,sX:16,sY:16}}],
		[{b:-1,d:1,o:-1},{b:1580,d:260,y:28,o:1,e:{y:16}}],
		[{b:-1,d:1,o:-1},{b:20,d:380,o:1,e:{o:7}}],
		[{b:100,d:400,c:{x:198.0,t:-22.0},e:{c:{x:7,t:7}}}],
		[{b:-1,d:1,c:{y:53.5,m:-53.5}},{b:100,d:500,c:{y:-53.5,m:53.5},e:{c:{y:16,m:16}}}],
		[{b:-1,d:1,o:-1,c:{y:61}},{b:500,d:600,o:1,c:{y:-61},e:{c:{y:16}}}],
		[{b:-1,d:1,o:-1,sY:0.5,c:{x:333}},{b:900,d:700,o:1,c:{x:-333},e:{c:{x:16}}}],
		[{b:-1,d:1,o:-1,c:{m:-43}},{b:500,d:400,o:1,c:{m:43}}],
		[{b:-1,d:1,c:{t:-608}},{b:1000,d:400,c:{t:608},e:{c:{t:7}}}],
		[{b:-1,d:1,o:-1,c:{t:-608}},{b:100,d:400,o:1,c:{t:608},e:{c:{t:7}}},{b:900,d:400,c:{x:608},e:{c:{x:7}}}],
		[{b:-1,d:1,o:-1,c:{x:608}},{b:300,d:400,o:1,c:{x:-608},e:{c:{x:7}}},{b:1800,d:400,c:{x:608},e:{c:{x:7}}}],
		[{b:-1,d:1,o:-1,c:{x:608}},{b:500,d:400,o:1,c:{x:-608},e:{c:{x:7}}},{b:1700,d:400,c:{t:-608},e:{c:{t:7}}}],
		[{b:-1,d:1,o:-1,c:{x:505}},{b:1400,d:500,x:-36,o:1,c:{x:-505},e:{x:7,c:{x:7}}}]';
}
