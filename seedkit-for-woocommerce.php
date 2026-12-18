<?php

/**
 * Plugin Name:     Seedkit for WooCommerce
 * Plugin URI:      https://yourwebseed.com/plugins/seedkit-for-woocommerce/
 * Description:     Small WooCommerce utilities in one plugin, each behind its own switch: free-shipping progress bar, discount and stock badges, sold count, order limits, custom order statuses and a dashboard widget.
 * Author:          yourwebseed
 * Author URI:      https://yourwebseed.com
 * License:         GPL-2.0-or-later
 * License URI:     https://www.gnu.org/licenses/gpl-2.0.html
 * Version:         1.1.0
 * Requires at least: 6.2
 * Requires PHP:    7.4
 * Requires Plugins: woocommerce
 * WC tested up to: 11.3
 * Text Domain:     seedkit-for-woocommerce
 * Domain Path:     /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) )
{
	die;
}

// Internal names (constants, classes, options) keep the "yw_wc_toolkit" prefix from
// before the rename, so settings carry over and the Pro add-on can build on them.
define( 'YW_WC_TOOLKIT_VERSION', '1.1.0' );
define( 'YW_WC_TOOLKIT_FILE', __FILE__ );
define( 'YW_WC_TOOLKIT_PATH', plugin_dir_path( __FILE__ ) );
define( 'YW_WC_TOOLKIT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare compatibility with WooCommerce's High-Performance Order Storage.
 * Every module reads and writes orders only through WooCommerce's own order
 * APIs (wc_get_orders(), order objects) and analytics tables, never through
 * the legacy posts tables, so it works with either storage backend.
 */
function yw_wc_toolkit_declare_hpos_compatibility()
{
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) )
	{
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'yw_wc_toolkit_declare_hpos_compatibility' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'inc/class-yw-wc-toolkit.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function yw_wc_toolkit_run()
{
	$plugin = new YW_WC_Toolkit();
	$plugin->run();
}

/**
 * Every module and shared library assumes WooCommerce is loaded, so wait
 * for 'plugins_loaded' (by which point WooCommerce's own bootstrap, which
 * hooks the same action, has already run) and bail out with an admin
 * notice instead of fataling if it isn't active.
 */
function yw_wc_toolkit_init()
{
	if ( ! class_exists( 'WooCommerce' ) )
	{
		add_action( 'admin_notices', 'yw_wc_toolkit_missing_woocommerce_notice' );
		return;
	}

	yw_wc_toolkit_run();
}
add_action( 'plugins_loaded', 'yw_wc_toolkit_init' );

function yw_wc_toolkit_missing_woocommerce_notice()
{
	echo '<div class="notice notice-error"><p>' . esc_html__( 'Seedkit for WooCommerce requires WooCommerce to be installed and active.', 'seedkit-for-woocommerce' ) . '</p></div>';
}
