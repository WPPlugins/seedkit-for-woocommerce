<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Module 4: shows a progress bar on the cart and/or checkout page telling
 * the shopper how much more they need to add for free shipping, against a
 * configurable threshold and message (independent of any actual WooCommerce
 * free-shipping method configuration — this is purely informational).
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/modules
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Module_Free_Shipping_Bar extends YW_WC_Toolkit_Module {

	public function get_slug() {
		return 'free_shipping_bar';
	}

	public function get_label() {
		return __( 'Free-Shipping Progress Bar', 'seedkit-for-woocommerce' );
	}

	public function get_description() {
		return __( '"Add X more for free shipping" progress bar on the cart and/or checkout page.', 'seedkit-for-woocommerce' );
	}

	public function get_settings_fields() {
		return array(
			array(
				'section' => __( 'Threshold & messages', 'seedkit-for-woocommerce' ),
				'id'          => 'threshold',
				'label'       => __( 'Free shipping threshold', 'seedkit-for-woocommerce' ),
				'type'        => 'number',
				'default'     => 50,
				'description' => __( 'Cart subtotal at which the bar shows as "reached". Set this to match your actual free-shipping rule.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'      => 'display_location',
				'label'   => __( 'Show on', 'seedkit-for-woocommerce' ),
				'type'    => 'select',
				'default' => 'both',
				'options' => array(
					'cart'     => __( 'Cart page only', 'seedkit-for-woocommerce' ),
					'checkout' => __( 'Checkout page only', 'seedkit-for-woocommerce' ),
					'both'     => __( 'Cart and checkout', 'seedkit-for-woocommerce' ),
				),
			),
			array(
				'id'          => 'message_below',
				'label'       => __( 'Message (below threshold)', 'seedkit-for-woocommerce' ),
				'type'        => 'text',
				/* translators: %s is replaced with the remaining amount, formatted as currency. */
				'default'     => __( 'Add {amount} more to get free shipping!', 'seedkit-for-woocommerce' ),
				'description' => __( 'Use {amount} as a placeholder for the remaining amount.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'      => 'message_reached',
				'label'   => __( 'Message (threshold reached)', 'seedkit-for-woocommerce' ),
				'type'    => 'text',
				'default' => __( "You've unlocked free shipping!", 'seedkit-for-woocommerce' ),
			),
			array(
				'section' => __( 'Appearance', 'seedkit-for-woocommerce' ),
				'id'      => 'display_mode',
				'label'   => __( 'Display style', 'seedkit-for-woocommerce' ),
				'type'    => 'select',
				'default' => 'bar',
				'options' => array(
					'bar'  => __( 'Progress bar + text', 'seedkit-for-woocommerce' ),
					'text' => __( 'Text only', 'seedkit-for-woocommerce' ),
				),
			),
			array(
				'id'          => 'bar_color',
				'depends_on' => array( 'field' => 'display_mode', 'values' => array( 'bar' ) ),
				'label'       => __( 'Bar color', 'seedkit-for-woocommerce' ),
				'type'        => 'color',
				'default'     => '#7cb342',
				'description' => __( 'Color of the filled portion of the progress bar. Ignored in "Text only" mode.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'          => 'background_color',
				'label'       => __( 'Background color', 'seedkit-for-woocommerce' ),
				'type'        => 'color',
				'default'     => '#f7f7f7',
				'description' => __( 'Background of the area around the message/bar.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'      => 'show_border',
				'label'   => __( 'Show border', 'seedkit-for-woocommerce' ),
				'type'    => 'checkbox',
				'default' => false,
			),
			array(
				'id'          => 'border_color',
				'depends_on' => array( 'field' => 'show_border' ),
				'label'       => __( 'Border color', 'seedkit-for-woocommerce' ),
				'type'        => 'color',
				'default'     => '#dddddd',
				'description' => __( 'Only used when "Show border" is checked.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'      => 'text_color',
				'label'   => __( 'Text color', 'seedkit-for-woocommerce' ),
				'type'    => 'color',
				'default' => '#333333',
			),
		);
	}

	public function register_hooks() {
		// Both hooks are always registered; render_bar() checks the "Show on"
		// setting when it runs. Reading the setting here would build all
		// field defaults (translated strings) during 'plugins_loaded', which
		// is before translations may be loaded (WordPress 6.7+ notices it).
		$this->loader->add_action( 'woocommerce_before_cart', $this, 'render_bar' );
		$this->loader->add_action( 'woocommerce_before_checkout_form', $this, 'render_bar' );

		// The cart page updates quantities/removals via AJAX and only
		// redraws elements registered as WooCommerce "cart fragments" (the
		// same mechanism that keeps the mini-cart badge in sync) — without
		// this, the bar stays stale until a full page reload.
		$this->loader->add_filter( 'woocommerce_add_to_cart_fragments', $this, 'add_fragment' );

		// The public class only registers the stylesheet/script (see
		// YW_WC_Toolkit_Public) without enqueuing them globally; only
		// actually load them where the bar can appear.
		$this->loader->add_action( 'wp_enqueue_scripts', $this, 'maybe_enqueue_assets' );

		// Block-based cart and checkout: neither hook above fires there, and the
		// blocks update through the Store API instead of cart fragments. The bar
		// is printed in front of the block, and its values ride along with every
		// Store API cart response, where a small script picks them up.
		// Priority 20: WooCommerce marks the first element of its block output with
		// data-block-name at priority 10, which must stay the block's own container.
		$this->loader->add_filter( 'render_block', $this, 'prepend_to_block', 20, 2 );
		$this->loader->add_action( 'init', $this, 'register_store_api_data' );
	}

	/**
	 * Prints the bar in front of the block-based cart or checkout. It sits in its
	 * own wrapper (data-yw-fsb-block) because the cart-fragment refresh replaces
	 * the bar element itself, which would otherwise take the marker with it.
	 *
	 * @param string $content Rendered block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public function prepend_to_block( $content, $block ) {
		$name = isset( $block['blockName'] ) ? $block['blockName'] : '';

		if ( 'woocommerce/cart' === $name ) {
			$page = 'cart';
		} elseif ( 'woocommerce/checkout' === $name ) {
			$page = 'checkout';
		} else {
			return $content;
		}

		if ( ! in_array( $this->get_setting( 'display_location' ), array( $page, 'both' ), true ) ) {
			return $content;
		}

		$data = $this->get_bar_data();

		if ( null === $data ) {
			return $content;
		}

		return sprintf(
			'<div class="yw-wc-toolkit-free-shipping-bar-block" data-yw-fsb-block%1$s>%2$s</div>',
			$data['visible'] ? '' : ' hidden',
			wp_kses_post( $this->get_bar_html() )
		) . $content;
	}

	/**
	 * Adds the bar's current values to the Store API cart response, so the
	 * block-based cart and checkout can update the bar whenever the cart changes.
	 * Hooked to 'init'.
	 */
	public function register_store_api_data() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) || ! class_exists( '\Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema' ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => 'seedkit-free-shipping-bar',
				'data_callback'   => array( $this, 'get_store_api_data' ),
				'schema_callback' => array( $this, 'get_store_api_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * @return array{visible: bool, percent: float, message: string}
	 */
	public function get_store_api_data() {
		$data = $this->get_bar_data();

		if ( null === $data ) {
			return array(
				'visible' => false,
				'percent' => 0,
				'message' => '',
			);
		}

		return array(
			'visible' => $data['visible'],
			'percent' => round( $data['percent'], 2 ),
			'message' => $data['message'],
		);
	}

	/**
	 * @return array
	 */
	public function get_store_api_schema() {
		return array(
			'visible' => array(
				'description' => __( 'Whether the free-shipping bar is shown (false for an empty cart).', 'seedkit-for-woocommerce' ),
				'type'        => 'boolean',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'percent' => array(
				'description' => __( 'How far the cart subtotal is towards the free-shipping threshold, 0 to 100.', 'seedkit-for-woocommerce' ),
				'type'        => 'number',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'message' => array(
				'description' => __( 'The message to show, as HTML (the remaining amount is formatted as a price).', 'seedkit-for-woocommerce' ),
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		);
	}

	public function maybe_enqueue_assets() {
		// Updates the bar in front of the block-based cart/checkout from the Store API data (see prepend_to_block()).
		if ( ( is_cart() && $this->store_page_uses_block( 'cart', 'woocommerce/cart' ) ) || ( is_checkout() && $this->store_page_uses_block( 'checkout', 'woocommerce/checkout' ) ) ) {
			wp_enqueue_script(
				'yw-wc-toolkit-free-shipping-blocks',
				YW_WC_TOOLKIT_URL . 'assets/js/yw-wc-toolkit-free-shipping-blocks.js',
				array( 'wp-data', 'wc-blocks-data-store' ),
				YW_WC_TOOLKIT_VERSION,
				true
			);
		}

		if ( is_cart() || is_checkout() ) {
			wp_enqueue_style( 'yw-wc-toolkit-public' );

			// Colors are printed as a real <style> tag in the page <head> —
			// deliberately NOT part of the bar's own markup — because that
			// markup is also served through WooCommerce's cart-fragment
			// cache (see add_fragment()), and the browser can reapply a
			// stale cached fragment (from before a color was last changed)
			// on top of a fresh page load. A <style> tag lives outside that
			// fragment's DOM subtree, so it can't be clobbered by it.
			wp_add_inline_style( 'yw-wc-toolkit-public', $this->get_inline_css() );

			// The bar's HTML content itself (message/percent) is still
			// served through the fragment cache, which WooCommerce may
			// briefly replay from a stale, cart_hash-keyed sessionStorage
			// snapshot on page load even though only our settings (not the
			// cart) changed. This forces one fresh fragment fetch to
			// self-correct it (see assets/js/yw-wc-toolkit-public.js).
			wp_enqueue_script( 'yw-wc-toolkit-public' );
		}
	}

	/**
	 * @return string
	 */
	private function get_inline_css() {
		$background = $this->get_sanitized_color_setting( 'background_color' );
		$text       = $this->get_sanitized_color_setting( 'text_color' );
		$bar        = $this->get_sanitized_color_setting( 'bar_color' );

		$css = ".yw-wc-toolkit-free-shipping-bar{background-color:{$background};color:{$text};}";

		if ( $this->get_setting( 'show_border' ) ) {
			$border = $this->get_sanitized_color_setting( 'border_color' );
			$css   .= ".yw-wc-toolkit-free-shipping-bar{border:1px solid {$border};}";
		}

		$css .= ".yw-wc-toolkit-free-shipping-bar__fill{background-color:{$bar};}";

		return $css;
	}

	public function render_bar() {
		$location = $this->get_setting( 'display_location' );
		$hook     = current_action();

		if ( 'woocommerce_before_cart' === $hook && ! in_array( $location, array( 'cart', 'both' ), true ) ) {
			return;
		}

		if ( 'woocommerce_before_checkout_form' === $hook && ! in_array( $location, array( 'checkout', 'both' ), true ) ) {
			return;
		}

		// get_bar_html() escapes field by field; wp_kses_post() keeps that markup (div, p, the width style) unchanged.
		echo wp_kses_post( $this->get_bar_html() );
	}

	/**
	 * @param array $fragments
	 * @return array
	 */
	public function add_fragment( $fragments ) {
		$html = $this->get_bar_html();

		if ( '' !== $html ) {
			$fragments['.yw-wc-toolkit-free-shipping-bar'] = $html;
		}

		return $fragments;
	}

	/**
	 * The bar's current values, shared by the classic markup and the Store API.
	 *
	 * @return array{visible: bool, percent: float, message: string}|null Null when there is no cart or no threshold.
	 */
	private function get_bar_data() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}

		$threshold = (float) $this->get_setting( 'threshold' );

		if ( $threshold <= 0 ) {
			return null;
		}

		$subtotal  = (float) WC()->cart->get_subtotal();
		$remaining = max( 0, $threshold - $subtotal );

		if ( $remaining > 0 ) {
			$message = str_replace( '{amount}', wc_price( $remaining ), (string) $this->get_setting( 'message_below' ) );
		} else {
			$message = (string) $this->get_setting( 'message_reached' );
		}

		return array(
			// The classic hooks don't fire for an empty cart either.
			'visible' => ! WC()->cart->is_empty(),
			'percent' => min( 100, ( $subtotal / $threshold ) * 100 ),
			'message' => wp_kses_post( $message ),
		);
	}

	/**
	 * @return string Empty string when there's nothing to show.
	 */
	private function get_bar_html() {
		$data = $this->get_bar_data();

		if ( null === $data ) {
			return '';
		}

		$show_bar = 'text' !== $this->get_setting( 'display_mode' );

		ob_start();
		?>
		<div class="yw-wc-toolkit-free-shipping-bar">
			<p class="yw-wc-toolkit-free-shipping-bar__message"><?php echo wp_kses_post( $data['message'] ); ?></p>
			<?php if ( $show_bar ) : ?>
				<div class="yw-wc-toolkit-free-shipping-bar__track">
					<div class="yw-wc-toolkit-free-shipping-bar__fill" style="width:<?php echo esc_attr( $data['percent'] ); ?>%;"></div>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
