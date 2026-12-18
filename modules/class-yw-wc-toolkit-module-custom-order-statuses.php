<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Lets a store define extra order statuses (e.g. "Awaiting Pickup") beyond
 * WooCommerce's defaults, using the standard register_post_status() +
 * 'wc_order_statuses' filter pattern WooCommerce itself documents for this.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/modules
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Module_Custom_Order_Statuses extends YW_WC_Toolkit_Module {

	/**
	 * 'wc-' (3 chars) + this many chars stays within WordPress's 20-char
	 * post_status column limit.
	 */
	const MAX_SLUG_LENGTH = 17;

	public function get_slug() {
		return 'custom_order_statuses';
	}

	public function get_label() {
		return __( 'Custom Order Statuses', 'seedkit-for-woocommerce' );
	}

	public function get_description() {
		return __( 'Adds extra order statuses (e.g. "Awaiting Pickup") to the ones WooCommerce ships with.', 'seedkit-for-woocommerce' );
	}

	public function get_settings_fields() {
		return array(
			array(
				'id'          => 'custom_statuses',
				'label'       => __( 'Custom statuses', 'seedkit-for-woocommerce' ),
				'type'        => 'textarea',
				'default'     => '',
				'description' => __( 'One status label per line, e.g. "Awaiting Pickup". Removing a line here does not change the status of orders already set to it — they simply show that (now unrecognized) status until manually changed.', 'seedkit-for-woocommerce' ),
			),
		);
	}

	public function register_hooks() {
		$this->loader->add_action( 'init', $this, 'register_custom_statuses' );
		$this->loader->add_filter( 'wc_order_statuses', $this, 'add_to_status_list' );
	}

	public function register_custom_statuses() {
		foreach ( $this->get_custom_statuses() as $slug => $label ) {
			register_post_status(
				$slug,
				array(
					'label'                     => $label,
					'public'                    => true,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					// Not run through _n_noop()/translation: $label is a
					// store-defined value from the settings field above, not
					// a string from this plugin's own source — passing
					// dynamic text through a translation function would be
					// the wrong pattern (and produce nothing "translatable"
					// as far as this plugin's own .pot is concerned).
					'label_count'               => array(
						'singular' => $label . ' <span class="count">(%s)</span>',
						'plural'   => $label . ' <span class="count">(%s)</span>',
						'context'  => null,
						'domain'   => null,
					),
				)
			);
		}
	}

	/**
	 * @param array $statuses
	 * @return array
	 */
	public function add_to_status_list( $statuses ) {
		foreach ( $this->get_custom_statuses() as $slug => $label ) {
			$statuses[ $slug ] = $label;
		}

		return $statuses;
	}

	/**
	 * Parses the settings textarea into slug => label pairs, generating a
	 * stable, unique, DB-safe slug per label.
	 *
	 * @return array<string,string>
	 */
	private function get_custom_statuses() {
		$lines = array_filter( array_map( 'trim', explode( "\n", (string) $this->get_setting( 'custom_statuses' ) ) ) );
		// A repeated line would otherwise become two differently-slugged
		// statuses that both display under the same label — confusing in
		// the status dropdown for no reason.
		$lines = array_unique( $lines );

		$statuses   = array();
		$used_slugs = array();

		foreach ( $lines as $label ) {
			$base_slug = substr( sanitize_title( $label ), 0, self::MAX_SLUG_LENGTH );

			if ( '' === $base_slug ) {
				continue;
			}

			$slug = 'wc-' . $base_slug;
			$i    = 2;

			while ( isset( $used_slugs[ $slug ] ) ) {
				$suffix = '-' . $i;
				$slug   = 'wc-' . substr( $base_slug, 0, self::MAX_SLUG_LENGTH - strlen( $suffix ) ) . $suffix;
				$i++;
			}

			$used_slugs[ $slug ] = true;
			$statuses[ $slug ]   = $label;
		}

		return $statuses;
	}
}
