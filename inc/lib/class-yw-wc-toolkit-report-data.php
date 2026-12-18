<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Aggregated figures for the visual reports (admin digest email and
 * dashboard widget): a per-day series and a top-products list, both built on
 * the shared order-query library so they stay HPOS-safe and agree with the
 * totals the rest of the plugin reports.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/inc/lib
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Report_Data {

	/** @var bool Whether the cache invalidation hooks are attached already. */
	private static $cache_hooks_registered = false;

	/**
	 * Attaches the hooks that make a cached series stale as soon as any order changes. Called by every module that shows
	 * report numbers; safe to call repeatedly.
	 */
	public static function register_cache_invalidation() {
		if ( self::$cache_hooks_registered ) {
			return;
		}

		self::$cache_hooks_registered = true;

		foreach ( array( 'woocommerce_new_order', 'woocommerce_update_order', 'woocommerce_order_status_changed', 'woocommerce_delete_order', 'woocommerce_trash_order', 'woocommerce_untrash_order', 'woocommerce_order_refunded' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'bump_cache_version' ) );
		}
	}

	/**
	 * Makes every cached series stale. The version is part of each cache key, so old entries are simply never read again
	 * and expire on their own.
	 */
	public static function bump_cache_version() {
		update_option( 'yw_wc_toolkit_report_version', (string) microtime( true ), false );
	}

	/**
	 * @return string
	 */
	private static function cache_version() {
		return (string) get_option( 'yw_wc_toolkit_report_version', '0' );
	}

	/**
	 * Order count and revenue for each of the last $days days, oldest first,
	 * ending on (and including) $end_date. Days without orders are present
	 * with zeroes so a chart never has gaps.
	 *
	 * @param int             $days
	 * @param string          $end_date Y-m-d in the store's timezone.
	 * @param string|string[] $statuses
	 * @return array<string,array{count:int,revenue:float}> Keyed by Y-m-d.
	 */
	public static function get_daily_series( $days, $end_date, $statuses ) {
		// Building the series loads every order of the period (about three database queries each), and the dashboard
		// shows it on every visit. The result is kept until an order changes or 15 minutes have passed.
		$cache_key = 'yw_wc_toolkit_series_' . md5( wp_json_encode( array( (int) $days, (string) $end_date, $statuses, self::cache_version() ) ) );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$timezone = wp_timezone();
		$end      = date_create_immutable( $end_date, $timezone );
		$start    = $end->modify( '-' . ( $days - 1 ) . ' days' );
		$series   = array();

		for ( $day = $start; $day <= $end; $day = $day->modify( '+1 day' ) ) {
			$series[ $day->format( 'Y-m-d' ) ] = array(
				'count'   => 0,
				'revenue' => 0.0,
			);
		}

		YW_WC_Toolkit_Order_Query::each_order(
			$start->format( 'Y-m-d' ),
			$end->format( 'Y-m-d' ),
			$statuses,
			function ( $order ) use ( &$series, $timezone ) {
				$created = $order->get_date_created();

				if ( ! $created ) {
					return;
				}

				$key = wp_date( 'Y-m-d', $created->getTimestamp(), $timezone );

				if ( isset( $series[ $key ] ) ) {
					$series[ $key ]['count']++;
					$series[ $key ]['revenue'] += (float) $order->get_total();
				}
			}
		);

		set_transient( $cache_key, $series, 15 * MINUTE_IN_SECONDS );

		return $series;
	}

	/**
	 * Best-selling products (by units) for a date range.
	 *
	 * @param string          $date_from Y-m-d
	 * @param string          $date_to   Y-m-d
	 * @param string|string[] $statuses
	 * @param int             $limit
	 * @return array<int,array{name:string,quantity:int,revenue:float}>
	 */
	public static function get_top_products( $date_from, $date_to, $statuses, $limit = 5 ) {
		$products = array();

		YW_WC_Toolkit_Order_Query::each_order(
			$date_from,
			$date_to,
			$statuses,
			function ( $order ) use ( &$products ) {
				foreach ( $order->get_items() as $item ) {
					$key = $item->get_product_id();

					if ( ! isset( $products[ $key ] ) ) {
						$products[ $key ] = array(
							'name'     => $item->get_name(),
							'quantity' => 0,
							'revenue'  => 0.0,
						);
					}

					$products[ $key ]['quantity'] += (int) $item->get_quantity();
					$products[ $key ]['revenue']  += (float) $item->get_total();
				}
			}
		);

		uasort(
			$products,
			function ( $a, $b ) {
				return $b['quantity'] <=> $a['quantity'];
			}
		);

		return array_slice( array_values( $products ), 0, $limit );
	}

	/**
	 * Percentage change from $previous to $current, or null when there's no
	 * baseline to compare against.
	 *
	 * @param float $current
	 * @param float $previous
	 * @return float|null
	 */
	public static function get_change_percent( $current, $previous ) {
		if ( $previous <= 0 ) {
			return null;
		}

		return ( ( $current - $previous ) / $previous ) * 100;
	}
}
