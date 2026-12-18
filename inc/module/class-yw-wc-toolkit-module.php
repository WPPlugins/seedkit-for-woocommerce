<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Base class every YW WC Toolkit module extends.
 *
 * Handles the boilerplate shared by all modules: reading/writing this
 * module's own settings option, checking whether it is switched on via the
 * central module-toggle option, and generic sanitization for its settings
 * fields. Concrete modules only need to declare their slug/label/fields and
 * register their actual WooCommerce hooks.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/inc/module
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

abstract class YW_WC_Toolkit_Module {

	/**
	 * @var YW_WC_Toolkit_Loader
	 */
	protected $loader;

	/**
	 * @param YW_WC_Toolkit_Loader $loader
	 */
	public function __construct( $loader ) {
		$this->loader = $loader;
	}

	/**
	 * Unique, stable slug for this module (used as its settings-tab slug
	 * and as the key it is toggled under in the central module option).
	 *
	 * @return string
	 */
	abstract public function get_slug();

	/**
	 * Human-readable label shown as the tab title and in the module list.
	 *
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * Short one-line description shown under the module's toggle in the
	 * Overview tab.
	 *
	 * @return string
	 */
	abstract public function get_description();

	/**
	 * Register this module's actual WordPress/WooCommerce hooks on the
	 * shared loader. Only called when the module is enabled.
	 */
	abstract public function register_hooks();

	/**
	 * This module's own configurable settings fields (not including the
	 * enabled/disabled toggle, which is handled centrally by the registry).
	 *
	 * Each field is an associative array with at least:
	 *   'id'      => option array key
	 *   'label'   => field label
	 *   'type'    => 'text'|'number'|'checkbox'|'select'|'textarea'
	 *   'default' => default value
	 * Optional: 'description', and for 'select': 'options' => array( value => label ).
	 *
	 * @return array[]
	 */
	public function get_settings_fields() {
		return array();
	}

	/**
	 * Optional extra HTML a module can render on its own settings tab,
	 * below the standard settings form — e.g. an "Export now" action button
	 * that isn't itself a persisted setting (see the CSV/PDF export
	 * modules). No-op by default.
	 */
	public function render_tab_extra() {}

	/**
	 * Optional warning shown above a module's settings form, e.g. when the
	 * store's setup means the module cannot take effect (see the free-shipping
	 * bar and checkout fields modules). Return an HTML string (escaped by the
	 * module) or '' for nothing.
	 *
	 * @return string
	 */
	public function get_tab_notice() {
		return '';
	}

	/**
	 * Whether one of WooCommerce's store pages ('cart', 'checkout') is built
	 * with the given block (the block-based cart/checkout) instead of the
	 * classic shortcode.
	 *
	 * @param string $page_key WooCommerce page key: 'cart' or 'checkout'.
	 * @param string $block    Block name, e.g. 'woocommerce/checkout'.
	 * @return bool
	 */
	protected function store_page_uses_block( $page_key, $block ) {
		$page_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $page_key ) : 0;
		$post    = $page_id > 0 ? get_post( $page_id ) : null;

		return $post instanceof WP_Post && has_block( $block, $post );
	}

	/**
	 * Stash a one-time admin notice and redirect back to this module's own
	 * settings tab — the standard pattern for an admin_post action handler
	 * that can't just render inline (it either needs to stream a file
	 * response on success, or there's no page context to render into yet).
	 *
	 * @param string $message
	 * @param string $type    'error'|'success'|'warning'|'info' (matches core notice classes).
	 */
	protected function redirect_with_notice( $message, $type = 'error' ) {
		set_transient(
			$this->get_notice_transient_key(),
			array(
				'message' => $message,
				'type'    => $type,
			),
			MINUTE_IN_SECONDS
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'page' => 'yw-wc-toolkit',
					'tab'  => $this->get_slug(),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Hook this to 'admin_notices' (only while enabled, alongside the
	 * module's other hooks in register_hooks()) to display whatever
	 * redirect_with_notice() last stashed for this module, if anything.
	 */
	public function maybe_show_notice() {
		$notice = get_transient( $this->get_notice_transient_key() );

		if ( ! $notice ) {
			return;
		}

		delete_transient( $this->get_notice_transient_key() );

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $notice['type'] ),
			esc_html( $notice['message'] )
		);
	}

	/**
	 * @return string
	 */
	private function get_notice_transient_key() {
		return 'yw_wc_toolkit_notice_' . $this->get_slug();
	}

	/**
	 * Re-validates a 'color'-type setting as a real hex color (or the
	 * literal 'transparent') before it goes into a <style> tag, in case
	 * anything ever wrote to the option outside of sanitize_settings()
	 * (e.g. a direct DB edit) — a raw, unvalidated value landing in CSS
	 * output is the one place a bad option value could matter.
	 *
	 * @param string $field_id
	 * @param string $fallback Hex color returned when the stored value is invalid.
	 * @return string
	 */
	protected function get_sanitized_color_setting( $field_id, $fallback = '#000000' ) {
		$value = (string) $this->get_setting( $field_id );

		if ( 'transparent' === $value ) {
			return 'transparent';
		}

		return sanitize_hex_color( $value ) ? $value : $fallback;
	}

	/**
	 * Settings fields for positioning and sizing an overlay badge (corner,
	 * distance from the edge, padding), shared by the badge modules so the
	 * controls look and behave the same in each.
	 *
	 * @param array  $defaults             Keys: position, offset, padding_y, padding_x.
	 * @param string $position_description Optional help text for the position field.
	 * @return array[]
	 */
	protected function get_badge_layout_fields( $defaults, $position_description = '' ) {
		return array(
			array(
				'section'     => __( 'Position & size', 'seedkit-for-woocommerce' ),
				'id'          => 'badge_position',
				'label'       => __( 'Position', 'seedkit-for-woocommerce' ),
				'type'        => 'select',
				'default'     => $defaults['position'],
				'options'     => array(
					'top-left'     => __( 'Top left', 'seedkit-for-woocommerce' ),
					'top-right'    => __( 'Top right', 'seedkit-for-woocommerce' ),
					'bottom-left'  => __( 'Bottom left', 'seedkit-for-woocommerce' ),
					'bottom-right' => __( 'Bottom right', 'seedkit-for-woocommerce' ),
				),
				'description' => trim( $position_description . ' ' . __( 'Corner of the product image in shop and category listings. Use different corners for the product badges and the discount badge, otherwise they overlap. On a single product page the badges appear above the product title.', 'seedkit-for-woocommerce' ) ),
			),
			array(
				'id'      => 'badge_offset',
				'label'   => __( 'Distance from edge (px)', 'seedkit-for-woocommerce' ),
				'type'    => 'number',
				'default' => $defaults['offset'],
			),
			array(
				'id'      => 'badge_padding_y',
				'label'   => __( 'Padding top/bottom (px)', 'seedkit-for-woocommerce' ),
				'type'    => 'number',
				'default' => $defaults['padding_y'],
			),
			array(
				'id'      => 'badge_padding_x',
				'label'   => __( 'Padding left/right (px)', 'seedkit-for-woocommerce' ),
				'type'    => 'number',
				'default' => $defaults['padding_x'],
			),
		);
	}

	/**
	 * CSS declarations placing an absolutely-positioned badge in the chosen
	 * corner. All four sides are always set (unused ones to "auto") so the
	 * output reliably overrides the stylesheet's defaults. Values are clamped
	 * to sane ranges before they reach a <style> tag.
	 *
	 * @return string
	 */
	protected function get_badge_position_css() {
		$position   = (string) $this->get_setting( 'badge_position' );
		$offset     = max( 0, min( 200, (float) $this->get_setting( 'badge_offset' ) ) );
		$vertical   = 0 === strpos( $position, 'bottom' ) ? 'bottom' : 'top';
		$horizontal = false !== strpos( $position, 'right' ) ? 'right' : 'left';

		return sprintf(
			'%1$s:%2$spx;%3$s:auto;%4$s:%2$spx;%5$s:auto;',
			$vertical,
			$offset,
			'top' === $vertical ? 'bottom' : 'top',
			$horizontal,
			'left' === $horizontal ? 'right' : 'left'
		);
	}

	/**
	 * @return string A "padding:Ypx Xpx;" declaration from the badge padding settings.
	 */
	protected function get_badge_padding_css() {
		$padding_y = max( 0, min( 50, (float) $this->get_setting( 'badge_padding_y' ) ) );
		$padding_x = max( 0, min( 50, (float) $this->get_setting( 'badge_padding_x' ) ) );

		return sprintf( 'padding:%spx %spx;', $padding_y, $padding_x );
	}

	/**
	 * @return string "flex-end" when the chosen position is on the right, else "flex-start".
	 */
	protected function get_badge_align_value() {
		return false !== strpos( (string) $this->get_setting( 'badge_position' ), 'right' ) ? 'flex-end' : 'flex-start';
	}

	/**
	 * Option name this module's own settings (excluding the enabled flag,
	 * which lives in the central 'yw_wc_toolkit_modules' option) are stored under.
	 *
	 * @return string
	 */
	public function get_option_name() {
		return 'yw_wc_toolkit_' . $this->get_slug();
	}

	/**
	 * This module's settings, merged with its field defaults.
	 *
	 * @return array
	 */
	public function get_settings() {
		return wp_parse_args( get_option( $this->get_option_name(), array() ), $this->get_defaults() );
	}

	/**
	 * A single settings value by field id.
	 *
	 * @param string $id
	 * @return mixed
	 */
	public function get_setting( $id ) {
		$settings = $this->get_settings();

		return isset( $settings[ $id ] ) ? $settings[ $id ] : null;
	}

	/**
	 * Whether this module is currently switched on, per the central
	 * module-toggle option (managed from the settings page's Overview tab).
	 *
	 * @return bool
	 */
	public function is_enabled() {
		$modules = get_option( 'yw_wc_toolkit_modules', array() );

		return ! empty( $modules[ $this->get_slug() ] );
	}

	/**
	 * Register the module's hooks if (and only if) it is enabled.
	 */
	public function maybe_init() {
		if ( $this->is_enabled() ) {
			$this->register_hooks();
		}
	}

	/**
	 * Default values for this module's settings fields.
	 *
	 * @return array
	 */
	public function get_defaults() {
		$defaults = array();

		foreach ( $this->get_settings_fields() as $field ) {
			$defaults[ $field['id'] ] = isset( $field['default'] ) ? $field['default'] : '';
		}

		return $defaults;
	}

	/**
	 * Sanitize a full submission of this module's settings tab. The tab
	 * always submits every one of its fields at once, so any field not
	 * present in $input is a genuinely-unchecked checkbox rather than a
	 * partial update from a different form.
	 *
	 * @param array $input Raw $_POST data for this module's option.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$input     = is_array( $input ) ? $input : array();
		$sanitized = array();

		foreach ( $this->get_settings_fields() as $field ) {
			$raw = array_key_exists( $field['id'], $input ) ? $input[ $field['id'] ] : null;

			// A 'color' field's paired "Transparent" checkbox (see
			// YW_WC_Toolkit_Settings_Page::render_field()) posts under its
			// own sibling key rather than overloading the color input's own
			// value, so it survives independently of whatever hex happens
			// to still be sitting in the (possibly disabled) color input.
			if ( 'color' === $field['type'] && ! empty( $input[ $field['id'] . '_transparent' ] ) ) {
				$raw = 'transparent';
			}

			// A crafted request can post an array where a single value is
			// expected (or nested arrays inside a multi-select); treat it as
			// "nothing submitted" instead of passing it on to string
			// functions that would throw.
			if ( 'multi_select' === $field['type'] ) {
				$raw = is_array( $raw ) ? array_filter( $raw, 'is_scalar' ) : array();
			} elseif ( ! is_scalar( $raw ) ) {
				$raw = null;
			}

			$sanitized[ $field['id'] ] = $this->sanitize_field( $field, $raw );
		}

		return $sanitized;
	}

	/**
	 * Sanitize a single field's raw POST value according to its type.
	 * Override in a module subclass for a field that needs custom validation.
	 *
	 * @param array $field
	 * @param mixed $raw
	 * @return mixed
	 */
	protected function sanitize_field( $field, $raw ) {
		switch ( $field['type'] ) {

			case 'checkbox':
				return ! empty( $raw );

			case 'number':
				return ( null === $raw || '' === $raw ) ? $field['default'] : floatval( $this->normalize_decimal_separator( $raw ) );

			case 'select':
				$allowed = isset( $field['options'] ) ? array_keys( $field['options'] ) : array();

				return in_array( $raw, $allowed, true ) ? $raw : $field['default'];

			case 'multi_select':
				$allowed = isset( $field['options'] ) ? array_keys( $field['options'] ) : array();
				$raw     = is_array( $raw ) ? $raw : array();

				return array_values( array_intersect( $raw, $allowed ) );

			case 'textarea':
				return null === $raw ? '' : sanitize_textarea_field( $raw );

			case 'color':
				if ( 'transparent' === $raw ) {
					return 'transparent';
				}

				$hex = null === $raw ? '' : sanitize_hex_color( $raw );

				return $hex ? $hex : $field['default'];

			case 'time':
				return ( null !== $raw && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $raw ) ) ? $raw : $field['default'];

			case 'email':
				$email = null === $raw ? '' : sanitize_email( $raw );

				return $email ? $email : '';

			case 'email_list':
				if ( null === $raw ) {
					return '';
				}

				$emails = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) $raw ) ) ) );

				return implode( ', ', $emails );

			case 'text':
			default:
				if ( null === $raw ) {
					return '';
				}

				$value = sanitize_text_field( $raw );

				// Some 'text' fields double as an amount field (e.g. a
				// cart-subtotal threshold) but can't be a 'number' input
				// because the same setting also accepts non-numeric input
				// (a category slug, say) depending on another field's
				// value — opt in per-field with 'normalize_decimal' => true.
				return ! empty( $field['normalize_decimal'] ) ? $this->normalize_decimal_separator( $value ) : $value;
		}
	}

	/**
	 * Neutralises a text value that a spreadsheet would execute as a formula.
	 * Customer-supplied text (names, addresses, product names) can start with
	 * "=", "+", "-" or "@"; Excel, LibreOffice and Google Sheets would run it
	 * when the exported CSV is opened. Prefixing a single quote makes it plain
	 * text. Real numbers (including negative ones) are left alone.
	 *
	 * @param mixed $value
	 * @return string
	 */
	protected function csv_safe_cell( $value ) {
		$value = (string) $value;

		if ( '' !== $value && ! is_numeric( $value ) && preg_match( '/^[=+\-@\t\r]/', $value ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/**
	 * Normalizes a user-typed number so both '.' and ',' work as the
	 * decimal separator (common when the site's admin — and the shop's
	 * customers filling in amounts — may use either convention).
	 *
	 * Only touches strings that look like a plain number (digits, optional
	 * thousands separators, optional single decimal separator, optional
	 * leading minus); anything else is returned unchanged, since a
	 * 'normalize_decimal' field can still legitimately hold non-numeric
	 * text depending on context.
	 *
	 * @param string $value
	 * @return string
	 */
	protected function normalize_decimal_separator( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value || ! preg_match( '/^-?[0-9.,]+$/', $value ) ) {
			return $value;
		}

		$normalized = str_replace( ',', '.', $value );

		// More than one '.' left means the earlier ones were thousands
		// separators (e.g. "1.234,56" -> "1.234.56"); only the last one is
		// the actual decimal point.
		if ( substr_count( $normalized, '.' ) > 1 ) {
			$parts      = explode( '.', $normalized );
			$decimal    = array_pop( $parts );
			$normalized = implode( '', $parts ) . '.' . $decimal;
		}

		return $normalized;
	}
}
