<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Module 9: replaces WooCommerce's default "Sale!" flash with a calculated
 * discount-percentage badge (e.g. "-25%"), computed from the product's own
 * regular/sale price via the shared product-data library rather than a
 * manually-entered percentage.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/modules
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Module_Discount_Badge extends YW_WC_Toolkit_Module {

	public function get_slug() {
		return 'discount_badge';
	}

	public function get_label() {
		return __( 'Discount Badge', 'seedkit-for-woocommerce' );
	}

	public function get_description() {
		return __( 'Replaces the default "Sale!" flash with a calculated "-X%" badge.', 'seedkit-for-woocommerce' );
	}

	public function get_settings_fields() {
		$content = array(
			array(
				'section' => __( 'Badge', 'seedkit-for-woocommerce' ),
				'id'          => 'min_discount',
				'label'       => __( 'Minimum discount to show', 'seedkit-for-woocommerce' ),
				'type'        => 'number',
				'default'     => 1,
				'description' => __( 'Products discounted less than this keep WooCommerce\'s default "Sale!" badge instead.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'          => 'label_format',
				'label'       => __( 'Badge text', 'seedkit-for-woocommerce' ),
				'type'        => 'text',
				'default'     => '-{percent}%',
				'description' => __( 'Use {percent} as a placeholder for the calculated discount percentage. For variable products this is the highest discount among the variations.', 'seedkit-for-woocommerce' ),
			),
			array(
				'id'      => 'badge_color',
				'label'   => __( 'Badge color', 'seedkit-for-woocommerce' ),
				'type'    => 'color',
				'default' => '#e53935',
			),
		);

		return array_merge(
			$content,
			$this->get_badge_layout_fields(
				array(
					'position'  => 'top-left',
					'offset'    => 8,
					'padding_y' => 5,
					'padding_x' => 8,
				),
				__( 'Where the badge sits on the product image, in the shop and on the product page.', 'seedkit-for-woocommerce' )
			)
		);
	}

	public function register_hooks() {
		$this->loader->add_filter( 'woocommerce_sale_flash', $this, 'render_discount_badge', 10, 3 );
		// Block themes show the sale label as a block of its own; ours replaces it.
		$this->loader->add_filter( 'render_block_woocommerce/product-sale-badge', $this, 'hide_block_sale_badge', 10, 3 );
		// Shop listings: the badge goes on the product image (see YW_WC_Toolkit_Image_Overlay).
		YW_WC_Toolkit_Image_Overlay::register( $this->get_slug(), array( $this, 'get_badge_html' ) );
		// Product page: shown above the title, like the product badges (priority 4, title is 5).
		$this->loader->add_action( 'woocommerce_single_product_summary', $this, 'render_single_badge', 4 );
		$this->loader->add_action( 'wp_enqueue_scripts', $this, 'maybe_enqueue_styles' );
		$this->loader->add_action( 'yw_wc_toolkit_loop_badges_used', $this, 'enqueue_styles' );
	}

	/** @var bool Whether the styles were added already in this request. */
	private $styles_enqueued = false;

	public function get_tab_notice() {
		if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() ) {
			return '';
		}

		return esc_html__( 'Your theme is a block theme. The badge replaces the "Sale" label in product grids (Product Collection block) and on single product pages. A grid that shows no product image has no place for the badge.', 'seedkit-for-woocommerce' );
	}

	/**
	 * Block themes: drops WooCommerce's own sale label block for products that get a discount badge from this module, so
	 * the two do not appear next to each other.
	 *
	 * @param string         $content      Block markup.
	 * @param array          $parsed_block
	 * @param WP_Block|mixed $block        Block instance; its context carries the product ID.
	 * @return string
	 */
	public function hide_block_sale_badge( $content, $parsed_block, $block = null ) {
		$product_id = ( $block instanceof WP_Block && isset( $block->context['postId'] ) ) ? (int) $block->context['postId'] : 0;
		$product    = $product_id > 0 ? wc_get_product( $product_id ) : null;

		if ( ! $product instanceof WC_Product || '' === $this->get_badge_html( $product ) ) {
			return $content;
		}

		return '';
	}

	public function maybe_enqueue_styles() {
		if ( is_shop() || is_product_taxonomy() || is_product() ) {
			$this->enqueue_styles();
		}
	}

	public function enqueue_styles() {
		if ( $this->styles_enqueued ) {
			return;
		}

		$this->styles_enqueued = true;

		$css = '.yw-wc-toolkit-discount-badge{background-color:' . $this->get_sanitized_color_setting( 'badge_color' ) . ';' . $this->get_badge_position_css() . $this->get_badge_padding_css() . '}'
			// Astra prints its own "Sale!" bubble next to the product card; where our badge is on the card, that one is hidden.
			. 'li.product:has(.yw-wc-toolkit-discount-badge) .ast-onsale-card{display:none}';

		// The settings-based CSS gets a handle of its own (no file, inline CSS only) instead of being attached to the shared
		// stylesheet: that one may not be registered yet (block themes render the page content before wp_head) or may be
		// printed already (a product grid in the middle of a page). WordPress prints this handle in the head or, when it is
		// queued later, in the footer, and loads the shared stylesheet before it.
		wp_register_style( 'yw-wc-toolkit-discount-badge', false, array( 'yw-wc-toolkit-public' ), YW_WC_TOOLKIT_VERSION );
		wp_enqueue_style( 'yw-wc-toolkit-discount-badge' );
		wp_add_inline_style( 'yw-wc-toolkit-discount-badge', $css );
	}

	/**
	 * @param WC_Product|null $product
	 * @return string Badge markup, or '' when this product gets no discount badge.
	 */
	public function get_badge_html( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
			return '';
		}

		$percent = YW_WC_Toolkit_Product_Data::get_discount_percentage( $product->get_id() );

		// Below the configured minimum (or no calculable discount at all): no badge,
		// WooCommerce's default one stays.
		if ( $percent <= 0 || $percent < (float) $this->get_setting( 'min_discount' ) ) {
			return '';
		}

		$label = str_replace( '{percent}', (string) $percent, (string) $this->get_setting( 'label_format' ) );

		return sprintf( '<span class="yw-wc-toolkit-discount-badge">%s</span>', esc_html( $label ) );
	}

	/**
	 * Replaces WooCommerce's "Sale!" flash.
	 *
	 * @param string          $html
	 * @param WP_Post|null    $post
	 * @param WC_Product|null $product
	 * @return string
	 */
	public function render_discount_badge( $html, $post, $product ) {
		$badge = $this->get_badge_html( $product );

		if ( '' === $badge ) {
			return $html;
		}

		// Shop listings: the badge is placed on the image by YW_WC_Toolkit_Image_Overlay.
		// Classic product page: printed above the title by render_single_badge(), so it is
		// not tied to a corner of the whole product block.
		// Some themes (Storefront) move the flash behind the title: those cases count as listing too.
		if (
			doing_action( 'woocommerce_before_shop_loop_item_title' )
			|| doing_action( 'woocommerce_after_shop_loop_item_title' )
			|| YW_WC_Toolkit_Image_Overlay::is_handled( $product )
			|| doing_action( 'woocommerce_before_single_product_summary' )
			// Block templates print the flash from inside the gallery block, outside the hook above.
			|| ( is_singular( 'product' ) && $product instanceof WC_Product && get_queried_object_id() === $product->get_id() )
		) {
			return '';
		}

		return $badge;
	}

	/**
	 * Product page (classic templates): the badge above the title.
	 */
	public function render_single_badge() {
		global $product;

		$badge = $this->get_badge_html( $product );

		if ( '' !== $badge ) {
			echo '<div class="yw-wc-toolkit-badges yw-wc-toolkit-badges--single">' . $badge . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the label is escaped in get_badge_html().
		}
	}
}
