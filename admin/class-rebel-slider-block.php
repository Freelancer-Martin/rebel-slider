<?php
/**
 * The "Rebel Slider" block.
 *
 * Rendered by PHP. In the editor it shows the real slider in an iframe, because
 * the script of a slider does not run in markup that is inserted into the page.
 *
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rebel_Slider_Block {

	const NAME           = 'rebel-slider/slider';
	const SCRIPT         = 'rebel-slider-block';
	const PREVIEW_ACTION = 'rebel_slider_block_preview';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'add_editor_data' ) );
		add_action( 'wp_ajax_' . self::PREVIEW_ACTION, array( __CLASS__, 'ajax_preview' ) );
	}

	public static function register() {
		// The block needs WordPress 5.6; older versions still have the shortcode.
		if ( ! function_exists( 'get_block_wrapper_attributes' ) ) {
			return;
		}

		wp_register_script(
			self::SCRIPT,
			plugin_dir_url( __FILE__ ) . 'js/rebel-slider-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			REBEL_SLIDER_VERSION,
			true
		);
		wp_set_script_translations( self::SCRIPT, 'rebel-slider', plugin_dir_path( REBEL_SLIDER_FILE ) . 'languages' );

		register_block_type(
			self::NAME,
			array(
				'api_version'     => 3,
				'editor_script'   => self::SCRIPT,
				'render_callback' => array( __CLASS__, 'render' ),
				'supports'        => array(
					'align' => array( 'wide', 'full' ),
					'html'  => false,
				),
				'attributes'      => array(
					'sliderId'   => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'transition' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/** Sliders and transitions to choose from. */
	public static function add_editor_data() {
		if ( ! wp_script_is( self::SCRIPT, 'registered' ) ) {
			return;
		}

		$sliders = array();
		foreach ( get_posts(
			array(
				'post_type'      => 'slider',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		) as $post ) {
			if ( ! Rebel_Slider_Public::can_show( $post->ID ) ) {
				continue;
			}
			$title     = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' );
			$sliders[] = array(
				'id'     => $post->ID,
				'title'  => '' !== $title ? $title : '#' . $post->ID,
				'public' => 'publish' === $post->post_status,
				'edit'   => (string) get_edit_post_link( $post->ID, 'raw' ),
			);
		}

		$transitions = array();
		foreach ( array_keys( Rebel_Slider_Options::effects()['modern'] ) as $name ) {
			$transitions[] = array(
				'value' => sanitize_title( $name ),
				'label' => $name,
			);
		}

		wp_localize_script(
			self::SCRIPT,
			'rebelSliderBlock',
			array(
				'sliders'     => $sliders,
				'transitions' => $transitions,
				'newUrl'      => current_user_can( 'edit_posts' ) ? admin_url( 'post-new.php?post_type=slider' ) : '',
				'previewUrl'  => add_query_arg(
					array(
						'action' => self::PREVIEW_ACTION,
						'nonce'  => wp_create_nonce( self::PREVIEW_ACTION ),
					),
					admin_url( 'admin-ajax.php' )
				),
			)
		);
	}

	/** The slider as a full HTML document for the iframe in the editor. */
	public static function ajax_preview() {
		check_ajax_referer( self::PREVIEW_ACTION, 'nonce' );

		$post_id    = isset( $_GET['slider'] ) ? absint( $_GET['slider'] ) : 0;
		$transition = isset( $_GET['transition'] ) ? sanitize_title( wp_unslash( $_GET['transition'] ) ) : '';
		if ( ! current_user_can( 'edit_posts' ) || ! Rebel_Slider_Public::can_show( $post_id ) ) {
			wp_send_json_error( null, 403 );
		}

		wp_send_json_success(
			array(
				'html' => Rebel_Slider_Options::preview_html(
					$post_id,
					Rebel_Slider_Settings::get( $post_id ),
					Rebel_Slider_Public::slides( $post_id, $transition )
				),
			)
		);
	}

	public static function render( $attributes ) {
		$html = Rebel_Slider_Public::slider_html(
			isset( $attributes['sliderId'] ) ? absint( $attributes['sliderId'] ) : 0,
			isset( $attributes['transition'] ) ? (string) $attributes['transition'] : ''
		);

		return '' === $html ? '' : '<div ' . get_block_wrapper_attributes( array( 'class' => 'rebel-slider-box' ) ) . '>' . $html . '</div>';
	}
}

Rebel_Slider_Block::init();
