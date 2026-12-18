<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/inc
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 * 
 */

class YW_WC_Toolkit {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      YW_WC_Toolkit_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;


	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;
	protected $plugin_classname;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;


	/**
	 * The shortcodes of the plugin
	 *
	 * @since   1.0.0
	 * @access  protected
	 * @var     YW_WC_Toolkit_Shortcodes    $shortcodes    The shortcodes of the plugin
	 */
	protected $shortcodes;

	/**
	 * Collects every module (see inc/module/) so their hooks and settings
	 * tabs can be wired up generically instead of one by one.
	 *
	 * @since   1.0.0
	 * @access  protected
	 * @var     YW_WC_Toolkit_Module_Registry    $module_registry
	 */
	protected $module_registry;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() 
    {
		if ( defined( 'YW_WC_TOOLKIT_VERSION' ) ) 
        {
			$this->version = YW_WC_TOOLKIT_VERSION;
		} 
        else
        {
			$this->version = '1.1.0';
		}

		$this->plugin_name = 'yw-wc-toolkit';
		$this->plugin_classname = 'YW_WC_Toolkit';

		// No load_plugin_textdomain(): WordPress loads the translations of WordPress.org plugins on demand.
		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->register_shortcodes();
		$this->define_settings_page_hooks();
		$this->register_modules();
	}

	/**
	 * Load the required dependencies for this plugin.
     * 
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() 
    {
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "inc/class-{$this->plugin_name}-loader.php";
		require_once plugin_dir_path( dirname( __FILE__ ) ) . "inc/class-{$this->plugin_name}-shortcodes.php";
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "admin/class-{$this->plugin_name}-admin.php";
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "public/class-{$this->plugin_name}-public.php";

        // Module framework: base class + registry, shared across every module.
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "inc/module/class-{$this->plugin_name}-module.php";
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "inc/module/class-{$this->plugin_name}-module-registry.php";

        // Shared libraries used by multiple modules (order-query for reporting, product-data for merchandising).
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "inc/lib/class-{$this->plugin_name}-order-query.php";
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "inc/lib/class-{$this->plugin_name}-product-data.php";
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "inc/lib/class-{$this->plugin_name}-report-data.php";
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "inc/lib/class-{$this->plugin_name}-image-overlay.php";

        // Central "Seedkit" settings page (Overview tab + one sub-tab per registered module).
        require_once plugin_dir_path( dirname( __FILE__ ) ) . "admin/class-{$this->plugin_name}-settings-page.php";

        // Modules of the free plugin (the Pro add-on brings its own, see register_modules()).
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'modules/class-yw-wc-toolkit-module-free-shipping-bar.php';
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'modules/class-yw-wc-toolkit-module-discount-badge.php';
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'modules/class-yw-wc-toolkit-module-sold-count.php';
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'modules/class-yw-wc-toolkit-module-dashboard-widget.php';
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'modules/class-yw-wc-toolkit-module-min-max-order.php';
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'modules/class-yw-wc-toolkit-module-custom-order-statuses.php';
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'modules/class-yw-wc-toolkit-module-stock-countdown.php';

        $loader_class = "{$this->plugin_classname}_Loader";

        $this->loader = new $loader_class( $this->get_plugin_name(), $this->get_version() );
	}


	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$admin_class = "{$this->plugin_classname}_Admin";
        $plugin_admin = new $admin_class( $this->get_plugin_name(), $this->get_version() );

        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );

	}

	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

		$public_class = "{$this->plugin_classname}_Public";
        $plugin_public = new $public_class( $this->get_plugin_name(), $this->get_version() );

        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );


	}


		/**
	 * Register all shortcodes of the plugin.
	 *
	 * @since	1.0.0
	 * @access	private
	 */
	private function register_shortcodes() {
		$shortcodes_class = "{$this->plugin_classname}_Shortcodes";
        $plugin_shortcodes = new $shortcodes_class( $this->get_plugin_name(), $this->get_version() );

        $this->loader->add_action( 'init', $plugin_shortcodes, 'register_shortcodes' );
	}

	/**
	 * Register the central "Seedkit" settings page (Overview tab + one
	 * sub-tab per registered module) with wp-admin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_settings_page_hooks() {
		$this->module_registry = new YW_WC_Toolkit_Module_Registry();

		$settings_page = new YW_WC_Toolkit_Settings_Page( $this->module_registry );

		$this->loader->add_action( 'admin_menu', $settings_page, 'add_menu' );
		$this->loader->add_action( 'admin_init', $settings_page, 'register_settings' );
		$this->loader->add_action( 'admin_init', $settings_page, 'maybe_hide_pro_box' );
		$this->loader->add_action( 'wp_ajax_yw_wc_toolkit_toggle_module', $settings_page, 'ajax_toggle_module' );
		$this->loader->add_action( 'wp_ajax_yw_wc_toolkit_save_switch', $settings_page, 'ajax_save_switch' );
		$this->loader->add_filter( 'plugin_action_links_' . plugin_basename( YW_WC_TOOLKIT_FILE ), $settings_page, 'add_action_links' );
	}

	/**
	 * Register every module with the module registry, then wire up the
	 * hooks of whichever ones are currently enabled.
	 *
	 * Add each new module here as it's built — nothing else in the
	 * framework (settings page, registry, loader) needs to change.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function register_modules() {
		$this->module_registry->register( new YW_WC_Toolkit_Module_Free_Shipping_Bar( $this->loader ) );
		$this->module_registry->register( new YW_WC_Toolkit_Module_Min_Max_Order( $this->loader ) );
		$this->module_registry->register( new YW_WC_Toolkit_Module_Discount_Badge( $this->loader ) );
		$this->module_registry->register( new YW_WC_Toolkit_Module_Sold_Count( $this->loader ) );
		$this->module_registry->register( new YW_WC_Toolkit_Module_Stock_Countdown( $this->loader ) );
		$this->module_registry->register( new YW_WC_Toolkit_Module_Custom_Order_Statuses( $this->loader ) );
		$this->module_registry->register( new YW_WC_Toolkit_Module_Dashboard_Widget( $this->loader ) );

		/**
		 * Lets add-ons (Seedkit for WooCommerce Pro) register further modules. They then
		 * appear on the same settings page and are switched on and off like the built-in ones.
		 * Fires before any module's hooks are wired up, and after the framework classes
		 * (YW_WC_Toolkit_Module and the shared libraries in inc/lib/) are loaded.
		 *
		 * @since 1.1.0
		 *
		 * @param YW_WC_Toolkit_Module_Registry $registry Call register() with a YW_WC_Toolkit_Module instance.
		 * @param YW_WC_Toolkit_Loader          $loader   Pass to the module's constructor.
		 */
		do_action( 'yw_wc_toolkit_register_modules', $this->module_registry, $this->loader );

		$this->module_registry->init_all();
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}

}
