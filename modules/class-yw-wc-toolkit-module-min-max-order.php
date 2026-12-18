<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Enforces a minimum and/or maximum cart subtotal before checkout is
 * allowed, using the same WooCommerce cart-validation hook WooCommerce's
 * own extensions use for this (it fires on both the cart and checkout
 * pages, and blocks checkout automatically whenever an error notice is
 * added during it).
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/modules
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Module_Min_Max_Order extends YW_WC_Toolkit_Module {

	public function get_slug() {
		return 'min_max_order';
	}

	public function get_label() {
		return __( 'Minimum / Maximum Order Amount', 'seedkit-for-woocommerce' );
	}

	public function get_description() {
		return __( 'Blocks checkout unless the cart subtotal is within a configured minimum/maximum range.', 'seedkit-for-woocommerce' );
	}

	public function get_settings_fields() {
		return array(
			array(
				'section' => __( 'Minimum order', 'seedkit-for-woocommerce' ),
				'id'      => 'min_enabled',
				'label'   => __( 'Enforce a minimum order amount', 'seedkit-for-woocommerce' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			array(
				'id'      => 'min_amount',
				'depends_on' => array( 'field' => 'min_enabled' ),
				'label'   => __( 'Minimum order amount', 'seedkit-for-woocommerce' ),
				'type'    => 'number',
				'default' => 0,
			),
			array(
				'id'          => 'min_message',
				'depends_on' => array( 'field' => 'min_enabled' ),
				'label'       => __( 'Minimum-order message', 'seedkit-for-woocommerce' ),
				'type'        => 'text',
				'default'     => __( 'A minimum order of {amount} is required to check out.', 'seedkit-for-woocommerce' ),
				'description' => __( 'Use {amount} as a placeholder for the configured minimum, formatted as currency.', 'seedkit-for-woocommerce' ),
			),
			array(
				'section' => __( 'Maximum order', 'seedkit-for-woocommerce' ),
				'id'      => 'max_enabled',
				'label'   => __( 'Enforce a maximum order amount', 'seedkit-for-woocommerce' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			array(
				'id'      => 'max_amount',
				'depends_on' => array( 'field' => 'max_enabled' ),
				'label'   => __( 'Maximum order amount', 'seedkit-for-woocommerce' ),
				'type'    => 'number',
				'default' => 0,
			),
			array(
				'id'          => 'max_message',
				'depends_on' => array( 'field' => 'max_enabled' ),
				'label'       => __( 'Maximum-order message', 'seedkit-for-woocommerce' ),
				'type'        => 'text',
				'default'     => __( 'Orders are limited to a maximum of {amount}. Please contact us for larger orders.', 'seedkit-for-woocommerce' ),
				'description' => __( 'Use {amount} as a placeholder for the configured maximum, formatted as currency.', 'seedkit-for-woocommerce' ),
			),
		);
	}

	public function register_hooks() {
		$this->loader->add_action( 'woocommerce_check_cart_items', $this, 'validate_cart_amount' );
	}

	public function validate_cart_amount() {
		if ( ! WC()->cart ) {
			return;
		}

		$subtotal = (float) WC()->cart->get_subtotal();

		if ( $this->get_setting( 'min_enabled' ) ) {
			$min = (float) $this->get_setting( 'min_amount' );

			if ( $min > 0 && $subtotal < $min ) {
				// wc_add_notice() output is rendered through wp_kses_post(),
				// which allows wc_price()'s markup — no need to flatten it.
				wc_add_notice( str_replace( '{amount}', wc_price( $min ), (string) $this->get_setting( 'min_message' ) ), 'error' );
			}
		}

		if ( $this->get_setting( 'max_enabled' ) ) {
			$max = (float) $this->get_setting( 'max_amount' );

			if ( $max > 0 && $subtotal > $max ) {
				wc_add_notice( str_replace( '{amount}', wc_price( $max ), (string) $this->get_setting( 'max_message' ) ), 'error' );
			}
		}
	}
}
