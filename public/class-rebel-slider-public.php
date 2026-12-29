<?php
/**
 * The public-facing functionality of the plugin.
 *
 * @link       https://freelancermartin.com
 * @since      1.0.0
 *
 * @package    Rebel_Slider
 * @subpackage Plugin_Name/public
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/public
 * @author     Freelancer Martin <developerforwebsites@gmail.com>
 */
class Rebel_Slider_Public {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of the plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

	}

	/**
	 * Register the stylesheets for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Plugin_Name_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Plugin_Name_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/rebel-slider-public.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Plugin_Name_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Plugin_Name_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/rebel-slider-public.js', array( 'jquery' ), $this->version, false );

	}


	/**
	 * The [rebel page_id="123"] shortcode. transition="mosaic" replaces the
	 * transitions of all slides.
	 *
	 * Without an ID the ten latest sliders are shown.
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string|null  $content Enclosed content.
	 * @return string
	 */
	public function rebel_slider_shortcode( $atts = array(), $content = null ) {
		$atts = array_change_key_case( (array) $atts, CASE_LOWER );

		$transition = isset( $atts['transition'] ) ? (string) $atts['transition'] : '';
		unset( $atts['transition'] );

		// Version 1.0.0 accepted the ID under any attribute name, e.g. [rebel 123].
		$id = isset( $atts['page_id'] ) ? $atts['page_id'] : reset( $atts );
		$id = trim( (string) $id );

		if ( '' === $id ) {
			$post_ids = get_posts( array( 'post_type' => 'slider', 'posts_per_page' => 10, 'fields' => 'ids' ) );
		} else {
			$post_ids = ctype_digit( $id ) ? array( (int) $id ) : array();
		}

		$output = '';
		foreach ( $post_ids as $post_id ) {
			$output .= self::slider_html( $post_id, $transition );
		}

		if ( null !== $content && '' !== $content ) {
			$output .= do_shortcode( $content );
		}

		return '<div class="rebel-slider-box">' . $output . '</div>';
	}

	/**
	 * @param string $transition Slug of a transition for all slides, or ''.
	 * @return string The slider, or '' when it may not be shown.
	 */
	public static function slider_html( $post_id, $transition = '' ) {
		if ( ! self::can_show( $post_id ) ) {
			return '';
		}
		$slider = new RebelSliderFunction( $post_id, Rebel_Slider_Settings::get( $post_id ), self::slides( $post_id, $transition ) );

		return '<div class="slider-content">' . $slider->render() . '</div>';
	}

	/**
	 * Slides of a slider. An unknown transition changes nothing.
	 */
	public static function slides( $post_id, $transition = '' ) {
		$slides = Rebel_Slider_Settings::get_slides( $post_id );
		if ( '' === $transition ) {
			return $slides;
		}

		foreach ( Rebel_Slider_Options::effects()['modern'] as $name => $code ) {
			if ( sanitize_title( $name ) === sanitize_title( $transition ) ) {
				foreach ( $slides as $i => $slide ) {
					$slides[ $i ]['plugin_effects'] = $code;
				}
			}
		}
		return $slides;
	}

	/**
	 * Published sliders are public; others only for users who may read them.
	 */
	public static function can_show( $post_id ) {
		$post = $post_id ? get_post( $post_id ) : null;

		return $post
			&& 'slider' === $post->post_type
			&& ( 'publish' === $post->post_status || current_user_can( 'read_post', $post->ID ) )
			&& ! post_password_required( $post );
	}
}
