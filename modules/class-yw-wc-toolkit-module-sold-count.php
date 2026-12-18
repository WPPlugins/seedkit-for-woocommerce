<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Module 10: shows a "{count} sold" trust indicator on the single product
 * page, plus — for variable products — a ranked list of best-performing
 * variations, both built on the shared product-data library.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/modules
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Module_Sold_Count extends YW_WC_Toolkit_Module {

	public function get_slug() {
		return 'sold_count';
	}

	public function get_label() {
		return __( 'Sold-Count Display', 'seedkit-for-woocommerce' );
	}

	public function get_description() {
		return __( 'Shows a "X sold" indicator on the product page, plus a best-performing variations list for variable products.', 'seedkit-for-woocommerce' );
	}

	public function get_settings_fields() {
		return array(
			array(
				'section' => __( 'Sold count', 'seedkit-for-woocommerce' ),
				'id'          => 'min_sales_to_show',
				'label'       => __( 'Minimum sales to show', 'seedkit-for-woocommerce' ),
				'type'        => 'number',
				'default'     => 1,
				'description' => __( 'Avoids showing "0 sold" on brand new products.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'          => 'label_format',
				'label'       => __( 'Sold-count text', 'seedkit-for-woocommerce' ),
				'type'        => 'text',
				'default'     => __( '{count} sold', 'seedkit-for-woocommerce' ),
				'description' => __( 'Use {count} as a placeholder for the sold quantity.', 'seedkit-for-woocommerce' ),
			),
			array(
				'section' => __( 'Best-performing variations', 'seedkit-for-woocommerce' ),
				'id'      => 'show_variations_list',
				'label'   => __( 'Show best-performing variations', 'seedkit-for-woocommerce' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			array(
				'id'      => 'variations_limit',
				'depends_on' => array( 'field' => 'show_variations_list' ),
				'label'   => __( 'Variations to list', 'seedkit-for-woocommerce' ),
				'type'    => 'number',
				'default' => 5,
			),
			array(
				'id'          => 'variations_label_format',
				'depends_on' => array( 'field' => 'show_variations_list' ),
				'label'       => __( 'Variation line text', 'seedkit-for-woocommerce' ),
				'type'        => 'text',
				'default'     => __( '{name}: {qty} sold', 'seedkit-for-woocommerce' ),
				'description' => __( 'Use {name} and {qty} as placeholders.', 'seedkit-for-woocommerce' ),
			),
		);
	}

	public function register_hooks() {
		// Priority 15: after the price (10), before add-to-cart (30).
		$this->loader->add_action( 'woocommerce_single_product_summary', $this, 'render_sold_count', 15 );
		$this->loader->add_action( 'wp_enqueue_scripts', $this, 'maybe_enqueue_styles' );
	}

	public function maybe_enqueue_styles() {
		if ( is_product() ) {
			wp_enqueue_style( 'yw-wc-toolkit-public' );
		}
	}

	public function render_sold_count() {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$count = YW_WC_Toolkit_Product_Data::get_sold_count( $product->get_id() );

		if ( $count >= (int) $this->get_setting( 'min_sales_to_show' ) ) {
			$label = str_replace( '{count}', (string) $count, (string) $this->get_setting( 'label_format' ) );
			printf( '<p class="yw-wc-toolkit-sold-count">%s</p>', esc_html( $label ) );
		}

		if ( $this->get_setting( 'show_variations_list' ) && $product->is_type( 'variable' ) ) {
			$this->render_top_variations( $product->get_id() );
		}
	}

	/**
	 * @param int $product_id
	 */
	private function render_top_variations( $product_id ) {
		$variations = YW_WC_Toolkit_Product_Data::get_top_variations( $product_id, (int) $this->get_setting( 'variations_limit' ) );

		if ( empty( $variations ) ) {
			return;
		}

		$format = (string) $this->get_setting( 'variations_label_format' );

		echo '<ul class="yw-wc-toolkit-top-variations">';

		foreach ( $variations as $variation ) {
			$label = str_replace( array( '{name}', '{qty}' ), array( $variation['name'], $variation['qty'] ), $format );
			printf( '<li>%s</li>', esc_html( $label ) );
		}

		echo '</ul>';
	}
}
