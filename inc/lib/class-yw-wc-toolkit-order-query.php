<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Shared WooCommerce order lookup used by the reporting modules (CSV
 * export, PDF export, and the admin digest email) so the date-range/status
 * filtering logic lives in one place instead of being duplicated per module.
 *
 * Built on wc_get_orders() throughout (rather than raw SQL against the
 * legacy post tables) so it works the same whether the store has HPOS
 * (High-Performance Order Storage) enabled or not.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/inc/lib
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Order_Query {

	/**
	 * The order types the Toolkit works with: WooCommerce's viewable order types without refunds.
	 *
	 * @return string[]
	 */
	public static function get_order_types() {
		return array_values( array_diff( wc_get_order_types( 'view-orders' ), array( 'shop_order_refund' ) ) );
	}

	/**
	 * Fetch orders within a date range, optionally filtered by status. Refund objects are never included.
	 *
	 * @param string          $date_from Y-m-d, inclusive. Empty for no lower bound.
	 * @param string          $date_to   Y-m-d, inclusive. Empty for no upper bound.
	 * @param string|string[] $statuses  One or more WooCommerce order statuses
	 *                                   (with or without the 'wc-' prefix). Empty for all statuses.
	 * @param array           $args      Extra args passed through to wc_get_orders(), can override any default above.
	 * @return WC_Order[]
	 */
	public static function get_orders( $date_from = '', $date_to = '', $statuses = '', $args = array() ) {
		$query_args = array(
			'limit'   => -1,
			'orderby' => 'date',
			'order'   => 'ASC',
			// Real orders only. WooCommerce counts refund objects among the "viewable" order types and wc_get_orders()
			// returns them when no status is given; they have no billing data, customer or items of their own.
			'type'    => self::get_order_types(),
		);

		$date_range = self::build_date_range( $date_from, $date_to );

		if ( $date_range ) {
			$query_args['date_created'] = $date_range;
		}

		if ( ! empty( $statuses ) ) {
			$query_args['status'] = self::normalize_statuses( $statuses );
		}

		return wc_get_orders( array_merge( $query_args, $args ) );
	}

	/**
	 * Order count and total revenue for the same filters as get_orders().
	 *
	 * @param string          $date_from
	 * @param string          $date_to
	 * @param string|string[] $statuses
	 * @return array{count:int,revenue:float}
	 */
	public static function get_totals( $date_from = '', $date_to = '', $statuses = '' ) {
		$count   = 0;
		$revenue = 0.0;

		self::each_order(
			$date_from,
			$date_to,
			$statuses,
			function ( $order ) use ( &$count, &$revenue ) {
				++$count;
				$revenue += (float) $order->get_total();
			}
		);

		return array(
			'count'   => $count,
			'revenue' => $revenue,
		);
	}

	/**
	 * Calls $callback( WC_Order $order ) for every order matching the filters, oldest first, without ever holding
	 * more than one small batch of order objects in memory.
	 *
	 * get_orders() builds every order object up front, which uses roughly 80 KB per order: a few thousand orders
	 * exhaust the memory of a typical host. Here only the IDs are fetched at once; the orders are loaded one by one,
	 * and the runtime cache is emptied after every batch.
	 *
	 * @param string          $date_from  Y-m-d, inclusive. Empty for no lower bound.
	 * @param string          $date_to    Y-m-d, inclusive. Empty for no upper bound.
	 * @param string|string[] $statuses   See get_orders().
	 * @param callable        $callback   function ( WC_Order $order ): ?bool. Returning false stops the iteration.
	 * @param int             $batch_size Orders per batch.
	 * @return bool False when the callback stopped the iteration, true when every matching order was handled.
	 */
	public static function each_order( $date_from, $date_to, $statuses, $callback, $batch_size = 100 ) {
		$batch_size = max( 1, (int) $batch_size );
		$offset     = 0;

		// The IDs are fetched one page at a time as well: a store with hundreds of thousands of orders never has to
		// hold the whole list (or one order object more than the current page) in memory. Ordered by ID, which is
		// stable while paging; a date ordering could return orders with the same timestamp in a different sequence
		// on every page and skip or repeat some.
		do {
			$ids = self::get_orders(
				$date_from,
				$date_to,
				$statuses,
				array(
					'return'  => 'ids',
					'orderby' => 'ID',
					'order'   => 'ASC',
					'limit'   => $batch_size,
					'offset'  => $offset,
				)
			);

			foreach ( $ids as $id ) {
				$order = wc_get_order( $id );
				$go_on = true;

				if ( $order instanceof WC_Order ) {
					$go_on = call_user_func( $callback, $order );
				}

				unset( $order );

				if ( false === $go_on ) {
					return false;
				}
			}

			if ( function_exists( 'wp_cache_flush_runtime' ) ) {
				wp_cache_flush_runtime();
			}

			$offset += $batch_size;
		} while ( count( $ids ) >= $batch_size );

		return true;
	}

	/**
	 * Number of orders matching the same filters as get_orders(), without loading any of them.
	 *
	 * @param string          $date_from
	 * @param string          $date_to
	 * @param string|string[] $statuses
	 * @return int
	 */
	public static function count_orders( $date_from = '', $date_to = '', $statuses = '' ) {
		$result = self::get_orders( $date_from, $date_to, $statuses, array( 'return' => 'ids', 'limit' => 1, 'paginate' => true ) );

		return isset( $result->total ) ? (int) $result->total : 0;
	}

	/**
	 * Build the wc_get_orders() date_created range string for a from/to pair.
	 *
	 * @param string $date_from
	 * @param string $date_to
	 * @return string Empty string when neither bound is given.
	 */
	private static function build_date_range( $date_from, $date_to ) {
		// Day boundaries must be in the store's timezone, not PHP's default
		// (UTC under WordPress), or "yesterday" is shifted by the UTC offset.
		$timezone  = wp_timezone();
		$from_date = $date_from ? date_create_immutable( $date_from . ' 00:00:00', $timezone ) : false;
		$to_date   = $date_to ? date_create_immutable( $date_to . ' 23:59:59', $timezone ) : false;
		$from      = $from_date ? $from_date->getTimestamp() : false;
		$to        = $to_date ? $to_date->getTimestamp() : false;

		if ( $from && $to ) {
			return $from . '...' . $to;
		}

		if ( $from ) {
			return '>=' . $from;
		}

		if ( $to ) {
			return '<=' . $to;
		}

		return '';
	}

	/**
	 * Ensure every status carries the 'wc-' prefix wc_get_orders() expects,
	 * and normalize a single string into an array.
	 *
	 * @param string|string[] $statuses
	 * @return string[]
	 */
	private static function normalize_statuses( $statuses ) {
		return array_map(
			function ( $status ) {
				return 0 === strpos( $status, 'wc-' ) ? $status : 'wc-' . $status;
			},
			(array) $statuses
		);
	}

	/**
	 * Every registered WooCommerce order status, unprefixed, for populating
	 * a status-picker settings field (matches the unprefixed form get_orders()
	 * and get_totals() both accept).
	 *
	 * @return array<string,string> Unprefixed status key => label.
	 */
	public static function get_status_options() {
		$options = array();

		foreach ( wc_get_order_statuses() as $key => $label ) {
			$options[ str_replace( 'wc-', '', $key ) ] = $label;
		}

		return $options;
	}
}
