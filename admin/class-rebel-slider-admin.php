<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://freelancermartin.com
 * @since      1.0.0
 *
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Rebel_Slider
 * @subpackage Rebel_Slider/admin
 * @author     Freelancer Martin <developerforwebsites@gmail.com>
 */
class Rebel_Slider_Admin {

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
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;


	}

	/**
	 * Register the slider post type.
	 *
	 * @since    1.0.0
	 */
	 public function custom_post_type_activate() {

 						 	$labels = array(
 						 		'name'                  => _x( 'Sliders', 'Post Type General Name', 'rebel-slider' ),
 						 		'singular_name'         => _x( 'Slider', 'Post Type Singular Name', 'rebel-slider' ),
 						 		'menu_name'             => __( 'Sliders', 'rebel-slider' ),
 						 		'name_admin_bar'        => __( 'Sliders', 'rebel-slider' ),
 						 		'archives'              => __( 'Sliders', 'rebel-slider' ),
 						 		'parent_item_colon'     => __( 'Sliders:', 'rebel-slider' ),
 						 		'all_items'             => __( 'All Sliders', 'rebel-slider' ),
 						 		'add_new_item'          => __( 'Add New Slider', 'rebel-slider' ),
 						 		'add_new'               => __( 'Add New Slider', 'rebel-slider' ),
 						 		'new_item'              => __( 'New Slider', 'rebel-slider' ),
 						 		'edit_item'             => __( 'Edit Slider', 'rebel-slider' ),
 						 		'update_item'           => __( 'Update Slider', 'rebel-slider' ),
 						 		'view_item'             => __( 'View Slider', 'rebel-slider' ),
 						 		'search_items'          => __( 'Search Sliders', 'rebel-slider' ),
 						 		'not_found'             => __( 'Not found', 'rebel-slider' ),
 						 		'not_found_in_trash'    => __( 'Not found in Trash', 'rebel-slider' ),
 						 		'featured_image'        => __( 'Featured Image', 'rebel-slider' ),
 						 		'set_featured_image'    => __( 'Set featured image', 'rebel-slider' ),
 						 		'remove_featured_image' => __( 'Remove featured image', 'rebel-slider' ),
 						 		'use_featured_image'    => __( 'Use as featured image', 'rebel-slider' ),
 						 		'insert_into_item'      => __( 'Insert into item', 'rebel-slider' ),
 						 		'uploaded_to_this_item' => __( 'Uploaded to this item', 'rebel-slider' ),
 						 		'items_list'            => __( 'Items list', 'rebel-slider' ),
 						 		'items_list_navigation' => __( 'Items list navigation', 'rebel-slider' ),
 						 		'filter_items_list'     => __( 'Filter items list', 'rebel-slider' ),
 						 	);
 						 	$args = array(
 						 		'label'                 => __( 'slider', 'rebel-slider' ),
 						 		'description'           => __( 'Image sliders', 'rebel-slider' ),
 						 		'labels'                => $labels,
 						 		'supports'              => array('title' ),
 						 		'taxonomies'            => array(  ),
 						 		'hierarchical'          => false,
 						 		'public'                => true,
 						 		'show_ui'               => true,
 						 		'show_in_menu'          => true,
 						 		'menu_position'         => 5,
 						 		'show_in_admin_bar'     => true,
 						 		'show_in_nav_menus'     => true,
 						 		'can_export'            => true,
 						 		'has_archive'           => true,
 						 		'exclude_from_search'   => false,
 						 		'publicly_queryable'    => true,
 						 		'capability_type'       => 'page',
 						 		'menu_icon'				=> 'dashicons-welcome-view-site',
 						 	);
 						 	register_post_type( 'slider', $args );

 						 }

}
