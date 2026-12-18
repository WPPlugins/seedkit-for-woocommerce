<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Shared per-product lookups used by the merchandising modules (badges,
 * discount badge, sold-count, and the "customers who bought this" meta box)
 * so the underlying order/meta queries live in one place.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/inc/lib
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Product_Data {

	/**
	 * Number of times a product has been sold.
	 *
	 * @param int $product_id
	 * @return int
	 */
	public static function get_sold_count( $product_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return 0;
		}

		return (int) $product->get_total_sales();
	}

	/**
	 * Discount percentage for a product currently on sale, rounded to the
	 * nearest whole number. Returns 0 when the product is not on sale.
	 *
	 * @param int $product_id
	 * @return int
	 */
	public static function get_discount_percentage( $product_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product || ! $product->is_on_sale() ) {
			return 0;
		}

		if ( $product->is_type( 'variable' ) ) {
			return self::get_max_variation_discount( $product );
		}

		$regular = (float) $product->get_regular_price();
		$sale    = (float) $product->get_sale_price();

		if ( $regular <= 0 ) {
			return 0;
		}

		return (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
	}

	/**
	 * A variable product has no price of its own — only its variations do —
	 * so its discount is the largest one among the variations currently on
	 * sale.
	 *
	 * @param WC_Product_Variable $product
	 * @return int
	 */
	private static function get_max_variation_discount( $product ) {
		$prices  = $product->get_variation_prices();
		$maximum = 0.0;

		foreach ( $prices['regular_price'] as $variation_id => $regular ) {
			$regular = (float) $regular;
			$current = isset( $prices['price'][ $variation_id ] ) ? (float) $prices['price'][ $variation_id ] : $regular;

			if ( $regular > 0 && $current < $regular ) {
				$maximum = max( $maximum, ( ( $regular - $current ) / $regular ) * 100 );
			}
		}

		return (int) round( $maximum );
	}

	/**
	 * Distinct customers who bought this product, newest order first.
	 *
	 * Reads WooCommerce's own analytics lookup table (wc_order_product_lookup,
	 * populated by WC core since 4.0 regardless of order storage backend)
	 * rather than joining the legacy order-item post tables directly, so this
	 * keeps working the same whether the store has HPOS enabled or not.
	 *
	 * @param int $product_id
	 * @param int $limit
	 * @return array[] Each entry: array( 'order_id', 'customer_name', 'customer_email', 'date' ).
	 */
	public static function get_customers_who_bought( $product_id, $limit = 20 ) {
		global $wpdb;

		$lookup_table = $wpdb->prefix . 'wc_order_product_lookup';

		// WooCommerce's own analytics table, which has no API for this query. The table name goes in as an
		// identifier placeholder (%i) and every value through prepare().
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$order_ids = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT DISTINCT order_id FROM %i WHERE product_id = %d ORDER BY date_created DESC LIMIT %d',
				$lookup_table,
				$product_id,
				$limit
			)
		);

		$customers = array();

		foreach ( $order_ids as $order_id ) {
			$order = wc_get_order( $order_id );

			if ( ! $order ) {
				continue;
			}

			$customers[] = array(
				'order_id'       => $order_id,
				'customer_name'  => $order->get_formatted_billing_full_name(),
				'customer_email' => $order->get_billing_email(),
				'date'           => $order->get_date_created() ? $order->get_date_created()->date_i18n( get_option( 'date_format' ) ) : '',
				// get_edit_post_link() assumes posts-table storage and breaks
				// under HPOS; WC_Order's own helper stays correct either way.
				'edit_url'       => $order->get_edit_order_url(),
			);
		}

		return $customers;
	}

	/**
	 * Whether a product was published within the last $days days.
	 *
	 * @param int $product_id
	 * @param int $days
	 * @return bool
	 */
	public static function is_new( $product_id, $days = 14 ) {
		$product = wc_get_product( $product_id );

		if ( ! $product || ! $product->get_date_created() ) {
			return false;
		}

		return $product->get_date_created()->getTimestamp() >= strtotime( "-{$days} days" );
	}

	/**
	 * Whether a product's sold count meets or exceeds a bestseller threshold.
	 *
	 * @param int $product_id
	 * @param int $threshold
	 * @return bool
	 */
	public static function is_bestseller( $product_id, $threshold = 20 ) {
		return self::get_sold_count( $product_id ) >= $threshold;
	}

	/**
	 * Whether a product's stock is at or below a "low stock" threshold.
	 *
	 * @param int $product_id
	 * @param int $threshold
	 * @return bool
	 */
	public static function is_low_stock( $product_id, $threshold = 5 ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return false;
		}

		// A variable product usually tracks stock per variation, not on the
		// parent, so it counts as low on stock when any variation is.
		if ( ! $product->managing_stock() && $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $variation_id ) {
				if ( self::is_low_stock( $variation_id, $threshold ) ) {
					return true;
				}
			}

			return false;
		}

		if ( ! $product->managing_stock() ) {
			return false;
		}

		$quantity = $product->get_stock_quantity();

		// 0 or less is out-of-stock territory, which WooCommerce already
		// labels itself; "low stock" only applies while something is left.
		return null !== $quantity && $quantity > 0 && $quantity <= $threshold;
	}

	/**
	 * Per-variation sold quantities for a variable product, highest first.
	 *
	 * get_sold_count()/get_total_sales() won't work per variation: WooCommerce
	 * only ever increments a product's own `total_sales` meta at the PARENT
	 * level (wc_update_total_sales_counts() reads the order item's
	 * get_product_id(), never get_variation_id()) — so an individual
	 * variation's own `total_sales` meta is never touched and always reads 0.
	 * The order-product analytics lookup table records variation_id
	 * separately, so that's the only accurate source for this.
	 *
	 * @param int $parent_product_id
	 * @param int $limit
	 * @return array[] Each entry: array( 'variation_id', 'name', 'qty' ), highest qty first.
	 */
	public static function get_top_variations( $parent_product_id, $limit = 5 ) {
		global $wpdb;

		$lookup_table = $wpdb->prefix . 'wc_order_product_lookup';

		// WooCommerce's own analytics table, which has no API for this query. The table name goes in as an
		// identifier placeholder (%i) and every value through prepare().
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT variation_id, SUM(product_qty) as total_qty
				FROM %i
				WHERE product_id = %d AND variation_id > 0
				GROUP BY variation_id
				ORDER BY total_qty DESC
				LIMIT %d',
				$lookup_table,
				$parent_product_id,
				$limit
			)
		);

		$results = array();

		foreach ( $rows as $row ) {
			$variation = wc_get_product( $row->variation_id );

			if ( ! $variation ) {
				continue;
			}

			$results[] = array(
				'variation_id' => (int) $row->variation_id,
				'name'         => $variation->get_name(),
				'qty'          => (int) $row->total_qty,
			);
		}

		return $results;
	}

	/**
	 * Product category slug => name, for populating a settings-page picker
	 * instead of requiring an admin to type/look up a slug by hand.
	 *
	 * @return array<string,string>
	 */
	public static function get_category_options() {
		$terms   = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		$options = array();

		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ $term->slug ] = $term->name;
			}
		}

		return $options;
	}
}
