<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Add all available shortcodes to show forms
 * 
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/inc
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 * 
 */

class YW_WC_Toolkit_Shortcodes {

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
     * Shortcodes
     * 
     * @since  1.0.0
     * @access private
     * @var    array    $shortcodes    The shortcodes registered with this plugin
     */
    private $shortcodes;


	/**
	 * Initialize the collections used to maintain the actions and filters.
	 *
	 * @since    1.0.0
	 */
	public function __construct( $plugin_name, $version ) 
	{
		$this->plugin_name = $plugin_name;
		$this->version = $version;

        $this->shortcodes = array();

        // $this->shortcodes[] = array(
        //     'tag' => 'my_shortcode',
        //     'function' => array( $this, 'show_form' )
        // );
    }


    /**
     * Register the shortcodes
     * 
     * @since  1.0.0
     */
    public function register_shortcodes()
    {
        if ( empty( $this->shortcodes ) )
        {
            return;
        }

        foreach ( $this->shortcodes as $shortcode )
        {
            if ( empty( $shortcode['tag'] ) || empty( $shortcode['function'] ) )
            {
                continue;
            }

            add_shortcode( $shortcode['tag'], $shortcode['function'] );
        }
    }

}
