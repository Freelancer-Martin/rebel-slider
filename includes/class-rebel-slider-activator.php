<?php
/**
 * Fired during plugin activation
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
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/public
 * @author     Freelancer Martin <developerforwebsites@gmail.com>
 */
class Rebel_Slider_Activator {

	/**
	 * Register the post type so its permalinks work right after activation.
	 */
	public static function activate() {
		$admin = new Rebel_Slider_Admin( 'rebel-slider', REBEL_SLIDER_VERSION );
		$admin->custom_post_type_activate();
		flush_rewrite_rules();
	}

}
