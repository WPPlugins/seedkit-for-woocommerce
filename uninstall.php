<?php

/**
 * Fired when the plugin is uninstalled (deleted via the WordPress admin).
 *
 * Removes what the free plugin stores. Data of the Pro modules (their settings,
 * the back-in-stock table, scheduled events, licence data) is removed by the
 * Pro add-on's own uninstall routine.
 *
 * @package    seedkit for woocommerce
 * @since      1.0.0
 */

// If uninstall not called from WordPress, abort.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) )
{
	die;
}

// Central module-toggle option (shared with the Pro add-on, which cannot be active without this plugin).
delete_option( 'yw_wc_toolkit_modules' );

$yw_wc_toolkit_module_slugs = array(
	'free_shipping_bar',
	'min_max_order',
	'discount_badge',
	'sold_count',
	'stock_countdown',
	'custom_order_statuses',
	'dashboard_widget',
);

foreach ( $yw_wc_toolkit_module_slugs as $yw_wc_toolkit_slug )
{
	delete_option( 'yw_wc_toolkit_' . $yw_wc_toolkit_slug );
	delete_transient( 'yw_wc_toolkit_notice_' . $yw_wc_toolkit_slug );
}

// Report cache of the dashboard widget: the version marker and the cached series (transients expire on their own; this just tidies up).
delete_option( 'yw_wc_toolkit_report_version' );
global $wpdb;
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_yw_wc_toolkit_series_' ) . '%', $wpdb->esc_like( '_transient_timeout_yw_wc_toolkit_series_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off cleanup on uninstall.
