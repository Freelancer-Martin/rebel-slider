<?php
/**
 * Fired during plugin deactivation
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
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/public
 * @author     Freelancer Martin <developerforwebsites@gmail.com>
 */
class Rebel_Slider_Deactivator {

	/**
	 * Remove the slider permalinks.
	 */
	public static function deactivate() {
		unregister_post_type( 'slider' );
		flush_rewrite_rules();
	}

}
