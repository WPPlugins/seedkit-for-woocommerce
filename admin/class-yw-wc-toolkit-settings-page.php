<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The central "Seedkit" settings page: an Overview tab listing every
 * registered module as a toggle, plus one sub-tab per module built from its
 * own get_settings_fields(). Uses the native Settings API throughout, wired
 * generically off the module registry — a new module needs no changes here.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/admin
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Settings_Page {

	/**
	 * @var YW_WC_Toolkit_Module_Registry
	 */
	private $registry;

	/**
	 * Purely decorative dashicon per module, keyed by slug — kept here
	 * rather than on each module class so a new module needs no changes
	 * beyond the registry to get a (generic) icon.
	 *
	 * @var array<string,string>
	 */
	private static $module_icons = array(
		'auto_cancel_orders'      => 'dismiss',
		'hide_payment_shipping'   => 'hidden',
		'auto_apply_coupon'       => 'tag',
		'free_shipping_bar'       => 'cart',
		'min_max_order'           => 'money',
		'custom_checkout_fields'  => 'forms',
		'csv_export'              => 'media-spreadsheet',
		'pdf_invoice_export'      => 'media-document',
		'digest_email'            => 'email-alt',
		'product_badges'          => 'awards',
		'discount_badge'          => 'tickets-alt',
		'sold_count'              => 'chart-bar',
		'customers_bought'        => 'groups',
		'dashboard_widget'        => 'dashboard',
		'custom_order_statuses'   => 'flag',
		'customer_export'         => 'download',
		'stock_countdown'         => 'clock',
		'back_in_stock'           => 'bell',
	);

	/**
	 * @param YW_WC_Toolkit_Module_Registry $registry
	 */
	public function __construct( $registry ) {
		$this->registry = $registry;
	}

	/**
	 * @param string $slug Module slug.
	 * @return string Dashicon class, e.g. "dashicons-tag".
	 */
	private function get_module_icon( $slug ) {
		return 'dashicons-' . ( isset( self::$module_icons[ $slug ] ) ? self::$module_icons[ $slug ] : 'admin-generic' );
	}

	/**
	 * Builds the icon + label markup used both for a settings field's
	 * <th> title and — with a module icon instead — for nav tabs and the
	 * Overview table. Centralized so escaping only happens once.
	 *
	 * @param string $icon_class Dashicon class.
	 * @param string $label      Already-translated label text.
	 * @return string
	 */
	private function icon_label_html( $icon_class, $label ) {
		return sprintf(
			'<span class="dashicons %1$s yw-wc-toolkit-icon" aria-hidden="true"></span>%2$s',
			esc_attr( $icon_class ),
			esc_html( $label )
		);
	}

	/**
	 * Renders an on/off switch in place of a plain checkbox — used for both
	 * the Overview tab's module toggles and any 'checkbox' settings field.
	 * The On/Off text is real (translatable) markup that CSS shows/hides
	 * based on :checked, not text baked into the stylesheet, so it survives
	 * translation like every other string in the plugin.
	 *
	 * @param string $name    Field name attribute (can be an array name, e.g. "foo[bar]").
	 * @param bool   $checked
	 * @param string $id      Optional id, also used for the <label for="">.
	 */
	private function render_toggle_switch( $name, $checked, $id = '' ) {
		printf(
			'<label class="yw-wc-toolkit-switch"%1$s><input type="checkbox" class="yw-wc-toolkit-toggle"%2$s name="%3$s" value="1" %4$s /><span class="yw-wc-toolkit-switch-label yw-wc-toolkit-switch-label--on">%5$s</span><span class="yw-wc-toolkit-switch-label yw-wc-toolkit-switch-label--off">%6$s</span></label>',
			$id ? ' for="' . esc_attr( $id ) . '"' : '',
			$id ? ' id="' . esc_attr( $id ) . '"' : '',
			esc_attr( $name ),
			checked( $checked, true, false ),
			esc_html__( 'On', 'seedkit-for-woocommerce' ),
			esc_html__( 'Off', 'seedkit-for-woocommerce' )
		);
	}

	/**
	 * Add the "Seedkit" page under the WooCommerce admin menu. The page slug
	 * stays "yw-wc-toolkit" from before the rename, so existing links keep working.
	 */
	public function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Seedkit', 'seedkit-for-woocommerce' ),
			__( 'Seedkit', 'seedkit-for-woocommerce' ),
			'manage_woocommerce',
			'yw-wc-toolkit',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Adds a "Settings" link next to Deactivate on the Plugins screen.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public function add_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=yw-wc-toolkit' ) ),
			esc_html__( 'Settings', 'seedkit-for-woocommerce' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Capability needed to save the settings through options.php.
	 *
	 * The Settings API wants "manage_options" by default, while the page and the
	 * AJAX handlers are open to "manage_woocommerce" (shop managers). Without this
	 * a shop manager could open the page but every save ended on a permission screen.
	 *
	 * @return string
	 */
	public function get_settings_capability() {
		return 'manage_woocommerce';
	}

	/**
	 * Register the central module-toggle option plus every module's own
	 * settings option, section, and fields with the Settings API.
	 */
	public function register_settings() {
		register_setting(
			'yw_wc_toolkit_modules_group',
			'yw_wc_toolkit_modules',
			array( 'sanitize_callback' => array( $this, 'sanitize_modules_option' ) )
		);
		add_filter( 'option_page_capability_yw_wc_toolkit_modules_group', array( $this, 'get_settings_capability' ) );

		foreach ( $this->registry->get_all() as $module ) {
			$option_group = 'yw_wc_toolkit_' . $module->get_slug() . '_group';
			$page_slug    = 'yw-wc-toolkit-' . $module->get_slug();

			add_filter( 'option_page_capability_' . $option_group, array( $this, 'get_settings_capability' ) );

			register_setting(
				$option_group,
				$module->get_option_name(),
				array( 'sanitize_callback' => array( $module, 'sanitize_settings' ) )
			);

			// A field may declare a 'section' (heading) — it applies to that
			// field and every following one until another field declares a
			// different section, so only the first field of a group needs it.
			// Fields may also declare 'depends_on' (see get_row_classes()).
			$section_index   = 0;
			$section_id      = '';
			$section_rows    = 0;
			$current_section = '';

			foreach ( $module->get_settings_fields() as $field ) {
				if ( '' === $section_id || ( isset( $field['section'] ) && $field['section'] !== $current_section ) ) {
					$current_section = isset( $field['section'] ) ? $field['section'] : '';
					$section_id      = $module->get_slug() . '_section_' . ( ++$section_index );
					$section_rows    = 0;

					add_settings_section( $section_id, $current_section, '__return_false', $page_slug );
				}

				$classes = $this->get_row_classes( $module, $field, $section_rows );

				add_settings_field(
					$field['id'],
					$field['label'],
					array( $this, 'render_field' ),
					$page_slug,
					$section_id,
					array(
						'module' => $module,
						'field'  => $field,
						'class'  => $classes,
					)
				);
			}
		}
	}

	/**
	 * CSS classes for a field's <tr>: the row marker, zebra striping among
	 * the rows currently visible in its section, and — for a field that
	 * declares 'depends_on' — the classes the admin script reads to show or
	 * hide it live, plus 'is-hidden' for the initial state so it's correct
	 * before (or without) JavaScript.
	 *
	 * 'depends_on' is array( 'field' => 'other_field_id', 'values' => [ ... ] ):
	 * with 'values', the row is shown when that select field holds one of them;
	 * without, it is shown when that field is checked / non-empty.
	 *
	 * @param YW_WC_Toolkit_Module $module
	 * @param array                $field
	 * @param int                  $visible_rows Running count of visible rows in the section; updated.
	 * @return string
	 */
	private function get_row_classes( $module, $field, &$visible_rows ) {
		$classes = array( 'yw-wc-toolkit-row' );
		$visible = true;

		if ( ! empty( $field['depends_on']['field'] ) ) {
			$dependency = $field['depends_on'];
			$control    = $module->get_setting( $dependency['field'] );
			$classes[]  = 'yw-wc-toolkit-dep';
			$classes[]  = 'yw-wc-toolkit-dep--' . sanitize_html_class( $dependency['field'] );

			if ( ! empty( $dependency['values'] ) ) {
				foreach ( $dependency['values'] as $value ) {
					$classes[] = 'yw-wc-toolkit-depval--' . sanitize_html_class( $value );
				}

				$visible = in_array( (string) $control, array_map( 'strval', $dependency['values'] ), true );
			} else {
				$visible = '' !== trim( is_bool( $control ) ? ( $control ? '1' : '' ) : (string) $control );
			}
		}

		if ( $visible ) {
			$visible_rows++;

			if ( 1 === $visible_rows % 2 ) {
				$classes[] = 'yw-wc-toolkit-row--odd';
			}
		} else {
			$classes[] = 'is-hidden';
		}

		return implode( ' ', $classes );
	}

	/**
	 * Sanitize callback for the central 'yw_wc_toolkit_modules' option. The
	 * Overview tab always submits every registered module's checkbox at
	 * once, so the registered modules are rebuilt from the input (a newly
	 * added one defaults to off until explicitly enabled). Entries of modules
	 * that are not registered right now — the Pro add-on's, while it is
	 * deactivated or unlicensed — are kept as they are, so switching Pro back
	 * on restores them.
	 *
	 * @param mixed $input
	 * @return array
	 */
	public function sanitize_modules_option( $input ) {
		$input     = is_array( $input ) ? $input : array();
		$sanitized = array();

		foreach ( (array) get_option( 'yw_wc_toolkit_modules', array() ) as $slug => $enabled ) {
			if ( is_string( $slug ) && ! array_key_exists( $slug, $this->registry->get_all() ) ) {
				$sanitized[ $slug ] = (bool) $enabled;
			}
		}

		foreach ( $this->registry->get_all() as $module ) {
			$sanitized[ $module->get_slug() ] = ! empty( $input[ $module->get_slug() ] );
		}

		return $sanitized;
	}

	/**
	 * Generic add_settings_field() callback: renders one module setting
	 * field based on its declared type.
	 *
	 * @param array $args {
	 *     @type YW_WC_Toolkit_Module $module
	 *     @type array                $field
	 * }
	 */
	public function render_field( $args ) {
		$module = $args['module'];
		$field  = $args['field'];
		$value  = $module->get_setting( $field['id'] );
		$name   = $module->get_option_name() . '[' . $field['id'] . ']';
		$id     = $module->get_option_name() . '_' . $field['id'];

		switch ( $field['type'] ) {

			case 'checkbox':
				$this->render_toggle_switch( $name, (bool) $value, $id );
				break;

			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $field['options'] as $option_value => $option_label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( $option_value ),
						selected( $value, $option_value, false ),
						esc_html( $option_label )
					);
				}
				echo '</select>';
				break;

			case 'multi_select':
				$selected = is_array( $value ) ? $value : array();

				if ( empty( $field['options'] ) ) {
					echo '<p class="description">' . esc_html__( 'Nothing available to select.', 'seedkit-for-woocommerce' ) . '</p>';
					break;
				}

				foreach ( $field['options'] as $option_value => $option_label ) {
					printf(
						'<label style="display:block;margin-bottom:4px;"><input type="checkbox" id="%1$s" name="%2$s[]" value="%3$s" %4$s /> %5$s</label>',
						esc_attr( $id . '_' . sanitize_key( $option_value ) ),
						esc_attr( $name ),
						esc_attr( $option_value ),
						checked( in_array( $option_value, $selected, true ), true, false ),
						esc_html( $option_label )
					);
				}
				break;

			case 'textarea':
				printf(
					'<textarea id="%1$s" name="%2$s" rows="4" class="large-text">%3$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_textarea( $value )
				);
				break;

			case 'number':
				printf(
					'<input type="number" id="%1$s" name="%2$s" value="%3$s" class="small-text" step="any" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;

			case 'color':
				// <input type="color"> has no native concept of transparency
				// (always a plain #rrggbb), so it's paired with its own
				// "Transparent" checkbox (see sanitize_settings()) that
				// overrides it. While that's checked, the swatch itself is
				// disabled — since a disabled field never gets POSTed at
				// all, whatever it happens to display doesn't matter.
				$is_transparent   = 'transparent' === $value;
				$color_value      = $is_transparent ? '#000000' : ( $value ? $value : '#000000' );
				$transparent_id   = $id . '_transparent';
				$transparent_name = $module->get_option_name() . '[' . $field['id'] . '_transparent]';

				printf(
					'<input type="color" id="%1$s" name="%2$s" value="%3$s" %4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $color_value ),
					$is_transparent ? 'disabled' : ''
				);
				printf(
					' <label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s onchange="document.getElementById(\'%4$s\').disabled=this.checked;" /> %5$s</label>',
					esc_attr( $transparent_id ),
					esc_attr( $transparent_name ),
					checked( $is_transparent, true, false ),
					esc_js( $id ),
					esc_html__( 'Transparent', 'seedkit-for-woocommerce' )
				);
				break;

			case 'time':
				printf(
					'<input type="time" id="%1$s" name="%2$s" value="%3$s" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;

			case 'email':
				printf(
					'<input type="email" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;

			case 'email_list':
				printf(
					'<input type="email" multiple id="%1$s" name="%2$s" value="%3$s" class="regular-text" placeholder="%4$s" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr__( 'name@example.com, name2@example.com', 'seedkit-for-woocommerce' )
				);
				break;

			case 'text':
			default:
				printf(
					'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;
		}

		if ( ! empty( $field['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $field['description'] ) );
		}
	}

	/**
	 * Sidebar entries: Overview plus one link per enabled module. Used for the
	 * initial page render and for the fresh markup the AJAX toggle returns.
	 *
	 * @param YW_WC_Toolkit_Module[] $modules
	 * @param string                 $current_tab
	 */
	private function render_sidebar_links( $modules, $current_tab ) {
		$entries = array(
			array(
				'slug'  => 'overview',
				'icon'  => 'dashicons-admin-home',
				'label' => __( 'Overview', 'seedkit-for-woocommerce' ),
			),
		);

		foreach ( $modules as $module ) {
			if ( $module->is_enabled() ) {
				$entries[] = array(
					'slug'  => $module->get_slug(),
					'icon'  => $this->get_module_icon( $module->get_slug() ),
					'label' => $module->get_label(),
				);
			}
		}

		foreach ( $entries as $entry ) {
			$is_active = $current_tab === $entry['slug'];

			printf(
				'<a href="%1$s" class="yw-wc-toolkit-sidebar__link%2$s"%3$s>%4$s</a>',
				esc_url( $this->get_tab_url( $entry['slug'] ) ),
				$is_active ? ' is-active' : '',
				$is_active ? ' aria-current="page"' : '',
				$this->icon_label_html( $entry['icon'], $entry['label'] ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon_label_html() escapes internally.
			);
		}
	}

	/**
	 * Turns one module on or off, leaving every other module as it is.
	 *
	 * @param string $slug
	 * @param bool   $enabled
	 * @return bool False if no such module is registered.
	 */
	public function set_module_enabled( $slug, $enabled ) {
		$modules = $this->registry->get_all();

		if ( ! isset( $modules[ $slug ] ) ) {
			return false;
		}

		$option = array();

		foreach ( $modules as $module ) {
			$option[ $module->get_slug() ] = $module->is_enabled();
		}

		$option[ $slug ] = (bool) $enabled;

		// Entries of modules that are not registered right now are kept by sanitize_modules_option().

		update_option( 'yw_wc_toolkit_modules', $option );

		return true;
	}

	/**
	 * AJAX handler behind the Overview tab's module switches: saves the one
	 * switch that changed and returns fresh sidebar markup, so the module's
	 * tab appears or disappears without a page reload.
	 */
	public function ajax_toggle_module() {
		check_ajax_referer( 'yw-wc-toolkit_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'seedkit-for-woocommerce' ) ), 403 );
		}

		$slug    = isset( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '';
		$enabled = isset( $_POST['enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );

		if ( ! $this->set_module_enabled( $slug, $enabled ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown module.', 'seedkit-for-woocommerce' ) ), 400 );
		}

		ob_start();
		$this->render_sidebar_links( $this->registry->get_all(), 'overview' );

		wp_send_json_success(
			array(
				'enabled' => $enabled,
				'sidebar' => ob_get_clean(),
			)
		);
	}

	/**
	 * Saves one 'checkbox' setting of a module, keeping all its other values
	 * as they are (current values, merged with defaults, are written back
	 * through the module's normal sanitizing).
	 *
	 * @param YW_WC_Toolkit_Module $module
	 * @param string               $field_id
	 * @param bool                 $value
	 * @return bool False if the module has no checkbox field with that id.
	 */
	public function save_module_switch( $module, $field_id, $value ) {
		$is_switch = false;

		foreach ( $module->get_settings_fields() as $field ) {
			if ( $field['id'] === $field_id && 'checkbox' === $field['type'] ) {
				$is_switch = true;
				break;
			}
		}

		if ( ! $is_switch ) {
			return false;
		}

		$settings              = $module->get_settings();
		$settings[ $field_id ] = (bool) $value;

		update_option( $module->get_option_name(), $settings );

		return true;
	}

	/**
	 * AJAX handler behind the on/off switches inside a module's settings
	 * tab: saves just the switch that was flipped. Other fields on the tab
	 * still use the Save button.
	 */
	public function ajax_save_switch() {
		check_ajax_referer( 'yw-wc-toolkit_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'seedkit-for-woocommerce' ) ), 403 );
		}

		$slug    = isset( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '';
		$field   = isset( $_POST['field'] ) ? sanitize_key( wp_unslash( $_POST['field'] ) ) : '';
		$enabled = isset( $_POST['enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) );
		$modules = $this->registry->get_all();

		if ( ! isset( $modules[ $slug ] ) || ! $this->save_module_switch( $modules[ $slug ], $field, $enabled ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown setting.', 'seedkit-for-woocommerce' ) ), 400 );
		}

		wp_send_json_success( array( 'enabled' => $enabled ) );
	}

	/**
	 * URL of a tab, always built from the settings page itself rather than
	 * the current request: this is also called while answering an AJAX
	 * request, where the "current URL" is admin-ajax.php. Being built fresh
	 * also means 'settings-updated' is dropped, so switching tabs after a save
	 * doesn't show the "Settings saved." notice again.
	 *
	 * @param string $slug
	 * @return string
	 */
	private function get_tab_url( $slug ) {
		return add_query_arg(
			array(
				'page' => 'yw-wc-toolkit',
				'tab'  => $slug,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Page callback: tab nav plus either the Overview tab or the current
	 * module's own settings form.
	 */
	public function render_page() {
		$modules     = $this->registry->get_all();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: only selects which tab to display.
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';

		// A disabled module's tab isn't just hidden from the nav below — it's
		// not reachable at all, so there's no dead-end state where settings
		// or an action button are visible but silently do nothing.
		if ( 'overview' !== $current_tab && ( ! isset( $modules[ $current_tab ] ) || ! $modules[ $current_tab ]->is_enabled() ) ) {
			$current_tab = 'overview';
		}

		// options.php redirects back here with settings-updated=true on a
		// successful save; add_settings_error()+settings_errors() is the
		// standard Settings API pairing that turns that into the "Settings
		// saved." admin notice.
		if ( isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: set by options.php after a save that was nonce-checked there.
			add_settings_error( 'yw_wc_toolkit_messages', 'yw_wc_toolkit_message', __( 'Settings saved.', 'seedkit-for-woocommerce' ), 'success' );
		}
		settings_errors( 'yw_wc_toolkit_messages' );
		?>
		<div class="wrap yw-wc-toolkit-settings">
			<h1><?php esc_html_e( 'Seedkit for WooCommerce', 'seedkit-for-woocommerce' ); ?></h1>
			<p class="yw-wc-toolkit-subtitle"><?php esc_html_e( 'Independent WooCommerce utilities — enable only what you need.', 'seedkit-for-woocommerce' ); ?></p>

			<div class="yw-wc-toolkit-layout">
				<nav class="yw-wc-toolkit-sidebar">
					<?php $this->render_sidebar_links( $modules, $current_tab ); ?>
				</nav>

				<div class="yw-wc-toolkit-content">
					<?php
					if ( 'overview' === $current_tab ) {
						$this->render_overview_tab( $modules );
					} else {
						$this->render_module_tab( $modules[ $current_tab ] );
					}
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * @param YW_WC_Toolkit_Module[] $modules
	 */
	private function render_overview_tab( $modules ) {
		if ( empty( $modules ) ) {
			echo '<p>' . esc_html__( 'No modules are registered yet.', 'seedkit-for-woocommerce' ) . '</p>';
			return;
		}
		?>
		<form method="post" action="options.php" data-yw-autosave="modules">
			<?php settings_fields( 'yw_wc_toolkit_modules_group' ); ?>
			<table class="widefat striped yw-wc-toolkit-overview-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Module', 'seedkit-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Description', 'seedkit-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Enabled', 'seedkit-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $modules as $module ) : ?>
						<tr>
							<td><?php echo $this->icon_label_html( $this->get_module_icon( $module->get_slug() ), $module->get_label() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon_label_html() escapes internally. ?></td>
							<td><?php echo esc_html( $module->get_description() ); ?></td>
							<td>
								<?php
								$this->render_toggle_switch(
									'yw_wc_toolkit_modules[' . $module->get_slug() . ']',
									$module->is_enabled(),
									'yw_wc_toolkit_module_' . $module->get_slug()
								);
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="yw-wc-toolkit-autosave-status" role="status" aria-live="polite"></p>
			<?php submit_button(); ?>
		</form>
		<?php
		$this->render_pro_box();
	}

	/**
	 * Informational box about the Pro add-on below the module list: only on
	 * this page, only while Pro is not installed, and hidden for good once the
	 * user dismisses it. It links out and never blocks anything.
	 */
	private function render_pro_box() {
		if ( defined( 'YW_WC_TOOLKIT_PRO_VERSION' ) || get_user_meta( get_current_user_id(), 'yw_wc_toolkit_hide_pro_box', true ) ) {
			return;
		}

		$pro_modules = array(
			__( 'Auto-Cancel Unpaid Orders', 'seedkit-for-woocommerce' ),
			__( 'Hide Payment / Shipping Methods', 'seedkit-for-woocommerce' ),
			__( 'Auto-Apply Coupon', 'seedkit-for-woocommerce' ),
			__( 'Custom Checkout Fields', 'seedkit-for-woocommerce' ),
			__( 'CSV Order Export', 'seedkit-for-woocommerce' ),
			__( 'PDF Invoice Export', 'seedkit-for-woocommerce' ),
			__( 'Customer CSV Export', 'seedkit-for-woocommerce' ),
			__( 'Admin Digest Email', 'seedkit-for-woocommerce' ),
			__( 'Product Badges', 'seedkit-for-woocommerce' ),
			__( 'Back-in-Stock Notifications', 'seedkit-for-woocommerce' ),
			__( 'Customers Who Bought This', 'seedkit-for-woocommerce' ),
		);

		$dismiss_url = wp_nonce_url(
			add_query_arg( 'yw_wc_toolkit_hide_pro_box', '1', $this->get_tab_url( 'overview' ) ),
			'yw_wc_toolkit_hide_pro_box'
		);
		?>
		<div class="yw-wc-toolkit-pro-box">
			<h2><?php esc_html_e( 'More modules in Seedkit Pro', 'seedkit-for-woocommerce' ); ?></h2>
			<p><?php esc_html_e( 'The Pro add-on adds these modules to this page, with the same on/off switches:', 'seedkit-for-woocommerce' ); ?></p>
			<p><?php echo esc_html( implode( ' · ', $pro_modules ) ); ?></p>
			<p>
				<a class="button" href="<?php echo esc_url( 'https://yourwebseed.com/plugins/seedkit-for-woocommerce/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Learn more about Seedkit Pro', 'seedkit-for-woocommerce' ); ?></a>
				<a class="yw-wc-toolkit-pro-box__dismiss" href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Don\'t show this again', 'seedkit-for-woocommerce' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Remembers per user that the Pro box was dismissed (from its "Don't show
	 * this again" link) and returns to the page without the query arguments.
	 * Hooked to 'admin_init'.
	 */
	public function maybe_hide_pro_box() {
		if ( ! isset( $_GET['yw_wc_toolkit_hide_pro_box'], $_GET['page'] ) || 'yw-wc-toolkit' !== $_GET['page'] ) {
			return;
		}

		check_admin_referer( 'yw_wc_toolkit_hide_pro_box' );

		if ( current_user_can( 'manage_woocommerce' ) ) {
			update_user_meta( get_current_user_id(), 'yw_wc_toolkit_hide_pro_box', 1 );
		}

		wp_safe_redirect( $this->get_tab_url( 'overview' ) );
		exit;
	}

	/**
	 * @param YW_WC_Toolkit_Module $module
	 */
	private function render_module_tab( $module ) {
		$notice = $module->get_tab_notice();

		if ( '' !== $notice ) {
			printf( '<div class="notice notice-warning inline"><p>%s</p></div>', wp_kses_post( $notice ) );
		}
		?>
		<form method="post" action="options.php" data-yw-autosave="switches" data-yw-module="<?php echo esc_attr( $module->get_slug() ); ?>">
			<?php
			settings_fields( 'yw_wc_toolkit_' . $module->get_slug() . '_group' );
			do_settings_sections( 'yw-wc-toolkit-' . $module->get_slug() );
			?>
			<p class="submit">
				<?php submit_button( null, 'primary', 'submit', false ); ?>
				<span class="yw-wc-toolkit-autosave-status" role="status" aria-live="polite"></span>
			</p>
		</form>
		<?php
		$module->render_tab_extra();
	}
}
