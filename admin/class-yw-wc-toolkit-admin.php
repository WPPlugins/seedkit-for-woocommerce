<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/admin
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 * 
 */

class YW_WC_Toolkit_Admin {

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
	 * Whether the current admin screen is the plugin's settings page (WooCommerce > Seedkit).
	 *
	 * @since    1.1.0
	 * @param    string    $hook_suffix    Hook suffix of the current admin page.
	 * @return   bool
	 */
	private function is_settings_page( $hook_suffix ) {
		return (bool) preg_match( '/_page_yw-wc-toolkit$/', (string) $hook_suffix );
	}

	/**
	 * Load the stylesheet on the plugin's settings page. The dashboard widget loads it for itself (see its module).
	 *
	 * @since    1.0.0
	 * @param    string    $hook_suffix    Hook suffix of the current admin page.
	 */
	public function enqueue_styles( $hook_suffix ) {
		if ( ! $this->is_settings_page( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_style( $this->plugin_name . '-admin', YW_WC_TOOLKIT_URL . 'assets/css/yw-wc-toolkit-admin.css', array(), $this->version, 'all' );
	}

	/**
	 * Load the JavaScript on the plugin's settings page (the only screen that uses it).
	 *
	 * @since    1.0.0
	 * @param    string    $hook_suffix    Hook suffix of the current admin page.
	 */
	public function enqueue_scripts( $hook_suffix ) {
		if ( ! $this->is_settings_page( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_script( $this->plugin_name . '-admin', YW_WC_TOOLKIT_URL . 'assets/js/yw-wc-toolkit-admin.js', array( 'jquery', 'wp-i18n' ), $this->version, true );
        wp_localize_script( $this->plugin_name . '-admin', 'yw_wc_toolkit_ajax', array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( $this->plugin_name . '_nonce' ),
            'i18n'    => array(
                'saving' => __( 'Saving…', 'seedkit-for-woocommerce' ),
                'saved'  => __( 'Saved', 'seedkit-for-woocommerce' ),
                'savedSetting' => __( 'Setting saved', 'seedkit-for-woocommerce' ),
                'error'  => __( 'Could not save. Please try again.', 'seedkit-for-woocommerce' ),
            ),
        ) );
	}


}
