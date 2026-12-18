<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The public-facing functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the public-facing stylesheet and JavaScript.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/public
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 * 
 */

class YW_WC_Toolkit_Public {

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

		wp_register_style( $this->plugin_name .'-public', YW_WC_TOOLKIT_URL . 'assets/css/yw-wc-toolkit-public.css', array(), $this->version, 'all' );
	}

	/**
	 * Register the JavaScript for the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		// 'wc-cart-fragments' is a dependency (not just 'jquery') so any
		// module that needs to talk to WooCommerce's cart-fragment refresh
		// (see the free-shipping-bar module) can rely on it having already
		// bound its own event listeners by the time this script runs.
		wp_register_script( $this->plugin_name .'-public', YW_WC_TOOLKIT_URL . 'assets/js/yw-wc-toolkit-public.js', array( 'jquery', 'wp-i18n', 'wc-cart-fragments' ), $this->version, true );
		wp_localize_script( $this->plugin_name .'-public', 'yw_wc_toolkit_ajax', array(
			'ajaxurl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( $this->plugin_name . '_nonce' ),
		) );
	}


}
