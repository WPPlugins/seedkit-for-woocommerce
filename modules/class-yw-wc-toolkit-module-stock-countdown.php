<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Shows a prominent "Only X left in stock!" message on the product page
 * once quantity drops to/below a threshold — a more attention-grabbing,
 * urgency-focused display than the small "Low Stock" badge from the
 * Product Badges module, which the two can be used alongside.
 *
 * Only renders for products whose OWN stock quantity is directly readable
 * (simple products, and variable products where stock is managed at the
 * parent level) — a variable product whose variations each manage their
 * own stock needs the countdown to change as the shopper picks options,
 * which means injecting it into WooCommerce's variation-switch JavaScript
 * data rather than a single server-rendered value; that's a meaningfully
 * different (and more involved) feature, so it's left out here rather than
 * half-implemented.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/modules
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Module_Stock_Countdown extends YW_WC_Toolkit_Module {

	public function get_slug() {
		return 'stock_countdown';
	}

	public function get_label() {
		return __( 'Stock Countdown', 'seedkit-for-woocommerce' );
	}

	public function get_description() {
		return __( 'Shows "Only X left in stock!" on the product page once quantity drops to or below a threshold.', 'seedkit-for-woocommerce' );
	}

	public function get_settings_fields() {
		return array(
			array(
				'id'          => 'threshold',
				'label'       => __( 'Show when stock is at or below', 'seedkit-for-woocommerce' ),
				'type'        => 'number',
				'default'     => 10,
				'description' => __( 'Keeps the message from showing for healthy stock levels, e.g. "47 left" isn\'t urgent.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'          => 'message_format',
				'label'       => __( 'Message', 'seedkit-for-woocommerce' ),
				'type'        => 'text',
				'default'     => __( 'Only {qty} left in stock!', 'seedkit-for-woocommerce' ),
				'description' => __( 'Use {qty} as a placeholder for the remaining quantity.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'      => 'color',
				'label'   => __( 'Text color', 'seedkit-for-woocommerce' ),
				'type'    => 'color',
				'default' => '#e53935',
			),
		);
	}

	public function register_hooks() {
		// Priority 11: right after the price (10).
		$this->loader->add_action( 'woocommerce_single_product_summary', $this, 'render_stock_countdown', 11 );
		$this->loader->add_action( 'wp_enqueue_scripts', $this, 'maybe_enqueue_styles' );
	}

	public function maybe_enqueue_styles() {
		if ( is_product() ) {
			wp_enqueue_style( 'yw-wc-toolkit-public' );
			wp_add_inline_style( 'yw-wc-toolkit-public', '.yw-wc-toolkit-stock-countdown{color:' . $this->get_sanitized_color_setting( 'color' ) . ';}' );
		}
	}

	public function render_stock_countdown() {
		global $product;

		if ( ! $product instanceof WC_Product || ! $product->managing_stock() ) {
			return;
		}

		$qty = $product->get_stock_quantity();

		// 0 (or fewer) is WooCommerce's own out-of-stock territory — its
		// existing messaging already covers that; showing "0 left" here too
		// would just be redundant noise on top of it.
		if ( null === $qty || $qty <= 0 || $qty > (int) $this->get_setting( 'threshold' ) ) {
			return;
		}

		$message = str_replace( '{qty}', (string) $qty, (string) $this->get_setting( 'message_format' ) );

		printf( '<p class="yw-wc-toolkit-stock-countdown">%s</p>', esc_html( $message ) );
	}
}
