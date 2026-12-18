<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Puts badges on product images in shop listings.
 *
 * Badges are absolutely positioned, and a corner such as "bottom left" only
 * means something relative to the image itself — not to the whole product card
 * (which also holds title, price and button) and not to the image plus the
 * margin a theme puts below it. So in a shop listing the product image is
 * wrapped in a small positioned element and the badges are placed inside it.
 *
 * Modules register a provider (a callable returning the badge markup for a
 * product). If a theme prints its listing image some other way, so that the
 * wrapper is never applied, the badges are printed right after the image
 * position instead (positioned against the product card, as a fallback).
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/inc/lib
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Image_Overlay {

	/** @var array<string,callable> */
	private static $providers = array();

	/** @var bool */
	private static $hooked = false;

	/** @var int Product whose listing image already carries its badges. */
	private static $handled_for = 0;

	/** @var array<int,bool> Products whose image block (block themes) already carries the badges in this request. */
	private static $block_handled = array();

	/**
	 * @param string   $slug     Module slug (one provider per module).
	 * @param callable $provider function( WC_Product $product ): string — markup of the badges, '' for none.
	 */
	public static function register( $slug, $provider ) {
		self::$providers[ $slug ] = $provider;

		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;

		add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'reset' ), 1 );
		// The "handled" mark only means something while this product card is being printed.
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'reset' ), 99 );
		add_filter( 'woocommerce_product_get_image', array( __CLASS__, 'wrap_image' ), 20, 2 );
		// Block themes (Product Collection block) render the image as a block, not through the function above.
		add_filter( 'render_block_woocommerce/product-image', array( __CLASS__, 'inject_into_image_block' ), 20, 3 );
		// Priority 11: right after the product image, which WooCommerce prints at 10.
		add_action( 'woocommerce_before_shop_loop_item_title', array( __CLASS__, 'print_fallback' ), 11 );
	}

	/**
	 * Whether this product's listing image already carries its badges (some themes
	 * print WooCommerce's sale flash after the image, so callers use this to avoid
	 * showing a badge twice).
	 *
	 * @param WC_Product|null $product
	 * @return bool
	 */
	public static function is_handled( $product ) {
		return $product instanceof WC_Product && ( self::$handled_for === $product->get_id() || isset( self::$block_handled[ $product->get_id() ] ) );
	}

	public static function reset() {
		self::$handled_for = 0;
	}

	/**
	 * @param string          $image   Image markup.
	 * @param WC_Product|null $product
	 * @return string
	 */
	public static function wrap_image( $image, $product ) {
		if ( ! $product instanceof WC_Product || ! doing_action( 'woocommerce_before_shop_loop_item_title' ) ) {
			return $image;
		}

		$badges = self::collect( $product );

		if ( '' === $badges ) {
			return $image;
		}

		self::$handled_for = $product->get_id();

		return '<span class="yw-wc-toolkit-media">' . $image . $badges . '</span>';
	}

	/**
	 * Block themes: puts the badges inside the Product Collection block's product image, which WooCommerce positions
	 * (position: relative), so a corner means a corner of the picture, just like in classic themes.
	 *
	 * @param string         $content      Block markup.
	 * @param array          $parsed_block
	 * @param WP_Block|mixed $block        Block instance; its context carries the product ID.
	 * @return string
	 */
	public static function inject_into_image_block( $content, $parsed_block, $block = null ) {
		$product_id = ( $block instanceof WP_Block && isset( $block->context['postId'] ) ) ? (int) $block->context['postId'] : 0;

		if ( $product_id <= 0 || '' === trim( (string) $content ) ) {
			return $content;
		}

		// The main image of a product page is not a listing: the badges are shown above the title there (see the modules).
		// Products in a grid on that page (related products, for example) still get them.
		if ( is_singular( 'product' ) && get_queried_object_id() === $product_id ) {
			return $content;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product instanceof WC_Product ) {
			return $content;
		}

		$badges = self::collect( $product );
		$end    = strrpos( $content, '</div>' );

		if ( '' === $badges || false === $end ) {
			return $content;
		}

		self::$block_handled[ $product_id ] = true;

		return substr( $content, 0, $end ) . $badges . substr( $content, $end );
	}

	/**
	 * For themes that do not print the listing image through WooCommerce's
	 * product image function: the badges still appear (against the card).
	 */
	public static function print_fallback() {
		global $product;

		if ( ! $product instanceof WC_Product || self::$handled_for === $product->get_id() || isset( self::$block_handled[ $product->get_id() ] ) ) {
			return;
		}

		echo self::collect( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the providers return escaped markup.
	}

	/**
	 * @param WC_Product $product
	 * @return string
	 */
	private static function collect( $product ) {
		$markup = '';

		foreach ( self::$providers as $provider ) {
			$markup .= (string) call_user_func( $provider, $product );
		}

		if ( '' !== $markup ) {
			/**
			 * Fires when badges are about to be printed in a product listing. The modules use it to make sure their styles
			 * are loaded even on pages that are not the shop (a page with a [products] shortcode, a product grid block on
			 * the home page): the styles are then printed in the footer.
			 */
			do_action( 'yw_wc_toolkit_loop_badges_used' );
		}

		return $markup;
	}
}
