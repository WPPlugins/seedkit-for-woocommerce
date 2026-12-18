<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Module 12: a single wp-admin dashboard widget summarizing today's orders,
 * today's revenue, and how many products are currently low on stock —
 * deliberately scoped to a quick daily-glance summary rather than a full
 * analytics dashboard.
 *
 * @package    yw wc toolkit
 * @subpackage yw-wc-toolkit/modules
 * @link       https://yourwebseed.com
 * @author     Ben Kühn <hello@yourwebseed.com>
 * @since      1.0.0
 * @version    1.0.0
 */

class YW_WC_Toolkit_Module_Dashboard_Widget extends YW_WC_Toolkit_Module {

	public function get_slug() {
		return 'dashboard_widget';
	}

	public function get_label() {
		return __( 'Dashboard Widget', 'seedkit-for-woocommerce' );
	}

	public function get_description() {
		return __( 'A wp-admin dashboard widget showing today\'s orders and revenue, a 7-day revenue chart, and how many products are low on stock.', 'seedkit-for-woocommerce' );
	}

	public function get_settings_fields() {
		return array(
			array(
				'section' => __( 'Sales', 'seedkit-for-woocommerce' ),
				'id'      => 'show_today_orders',
				'label'   => __( "Show today's order count", 'seedkit-for-woocommerce' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			array(
				'id'      => 'show_today_revenue',
				'label'   => __( "Show today's revenue", 'seedkit-for-woocommerce' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			array(
				'id'      => 'included_statuses',
				'label'   => __( 'Count orders with status', 'seedkit-for-woocommerce' ),
				'type'    => 'multi_select',
				'default' => array( 'processing', 'completed' ),
				'options' => YW_WC_Toolkit_Order_Query::get_status_options(),
			),
			array(
				'id'      => 'show_chart',
				'label'   => __( 'Show 7-day revenue chart', 'seedkit-for-woocommerce' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			array(
				'section' => __( 'Stock', 'seedkit-for-woocommerce' ),
				'id'      => 'show_low_stock',
				'label'   => __( 'Show low-stock product count', 'seedkit-for-woocommerce' ),
				'type'    => 'checkbox',
				'default' => true,
			),
			array(
				'id'          => 'low_stock_threshold',
				'depends_on' => array( 'field' => 'show_low_stock' ),
				'label'       => __( 'Low-stock threshold', 'seedkit-for-woocommerce' ),
				'type'        => 'number',
				'default'     => 5,
				'description' => __( 'Counts published products/variations with stock management enabled and quantity at or below this.', 'seedkit-for-woocommerce' ),
			),
		);
	}

	public function register_hooks() {
		$this->loader->add_action( 'wp_dashboard_setup', $this, 'add_dashboard_widget' );
		YW_WC_Toolkit_Report_Data::register_cache_invalidation();

		// The low-stock tile links to the Products list, filtered to the same products it counts.
		if ( is_admin() ) {
			$this->loader->add_action( 'pre_get_posts', $this, 'filter_products_list' );
			$this->loader->add_action( 'admin_notices', $this, 'low_stock_list_notice' );
		}
	}

	/**
	 * Whether the Products list was opened from the dashboard's low-stock tile.
	 *
	 * @return bool
	 */
	private function is_low_stock_list_request() {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter, nothing is changed.
		return 'edit.php' === $pagenow && isset( $_GET['post_type'], $_GET['yw_wc_toolkit_low_stock'] ) && 'product' === $_GET['post_type'] && '1' === $_GET['yw_wc_toolkit_low_stock'];
	}

	/**
	 * Limits the Products list to the low-stock products. A variable product is
	 * listed when one of its variations is low on stock (variations have no row
	 * of their own in this list).
	 *
	 * @param WP_Query $query
	 */
	public function filter_products_list( $query ) {
		if ( ! $query->is_main_query() || ! $this->is_low_stock_list_request() || ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$ids = array();

		foreach ( $this->get_low_stock_ids( (int) $this->get_setting( 'low_stock_threshold' ) ) as $id ) {
			$parent = (int) wp_get_post_parent_id( $id );
			$ids[]  = $parent ? $parent : (int) $id;
		}

		// post__in with no entries would be ignored; 0 matches nothing.
		$query->set( 'post__in', $ids ? array_values( array_unique( $ids ) ) : array( 0 ) );
	}

	public function low_stock_list_notice() {
		if ( ! $this->is_low_stock_list_request() ) {
			return;
		}

		printf(
			'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: %d: stock quantity threshold */
					__( 'Showing products with a low stock level (%d or fewer in stock, as set in the dashboard widget).', 'seedkit-for-woocommerce' ),
					(int) $this->get_setting( 'low_stock_threshold' )
				)
			),
			esc_url( admin_url( 'edit.php?post_type=product' ) ),
			esc_html__( 'Show all products', 'seedkit-for-woocommerce' )
		);
	}

	public function add_dashboard_widget() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'yw_wc_toolkit_dashboard_widget',
			__( 'Seedkit: Today', 'seedkit-for-woocommerce' ),
			array( $this, 'render_widget' )
		);

		wp_enqueue_style( 'yw-wc-toolkit-admin', YW_WC_TOOLKIT_URL . 'assets/css/yw-wc-toolkit-admin.css', array(), YW_WC_TOOLKIT_VERSION );
	}

	public function render_widget() {
		$show_orders  = $this->get_setting( 'show_today_orders' );
		$show_revenue = $this->get_setting( 'show_today_revenue' );
		$show_chart   = $this->get_setting( 'show_chart' );
		$tiles        = array();
		$series       = array();

		if ( $show_orders || $show_revenue || $show_chart ) {
			$statuses = (array) $this->get_setting( 'included_statuses' );
			$series   = YW_WC_Toolkit_Report_Data::get_daily_series( 7, current_time( 'Y-m-d' ), $statuses );
			$today    = end( $series );

			if ( $show_orders ) {
				$tiles[] = array(
					'label' => __( 'Orders today', 'seedkit-for-woocommerce' ),
					'value' => esc_html( (string) $today['count'] ),
					'state' => '',
				);
			}

			if ( $show_revenue ) {
				$tiles[] = array(
					'label' => __( 'Revenue today', 'seedkit-for-woocommerce' ),
					'value' => wp_kses_post( wc_price( $today['revenue'] ) ),
					'state' => '',
				);
			}
		}

		if ( $this->get_setting( 'show_low_stock' ) ) {
			$low_stock = $this->get_low_stock_count( (int) $this->get_setting( 'low_stock_threshold' ) );

			$tiles[] = array(
				'label' => __( 'Low-stock products', 'seedkit-for-woocommerce' ),
				'value' => esc_html( (string) $low_stock ),
				'state' => $low_stock > 0 ? 'is-warning' : '',
				'url'   => ( $low_stock > 0 && current_user_can( 'edit_products' ) ) ? add_query_arg(
					array(
						'post_type'              => 'product',
						'yw_wc_toolkit_low_stock' => '1',
					),
					admin_url( 'edit.php' )
				) : '',
			);
		}

		echo '<div class="yw-wc-toolkit-dashboard-widget">';

		if ( $tiles ) {
			echo '<div class="yw-wc-toolkit-tiles">';

			foreach ( $tiles as $tile ) {
				$url = ! empty( $tile['url'] ) ? $tile['url'] : '';

				printf(
					'<%1$s class="yw-wc-toolkit-tile %2$s%3$s"%4$s><span class="yw-wc-toolkit-tile__label">%5$s</span><strong class="yw-wc-toolkit-tile__value">%6$s</strong></%1$s>',
					$url ? 'a' : 'div',
					esc_attr( $tile['state'] ),
					$url ? ' is-link' : '',
					$url ? ' href="' . esc_url( $url ) . '"' : '',
					esc_html( $tile['label'] ),
					$tile['value'] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when the tile is built above.
				);
			}

			echo '</div>';
		}

		if ( $show_chart && $series ) {
			$this->render_revenue_chart( $series );
		}

		echo '</div>';
	}

	/**
	 * A 7-day revenue bar chart in plain HTML/CSS (no chart library, no
	 * JavaScript), with the current day highlighted.
	 *
	 * @param array<string,array{count:int,revenue:float}> $series Oldest first, keyed by Y-m-d.
	 */
	private function render_revenue_chart( $series ) {
		$max   = max( array_column( $series, 'revenue' ) );
		$today = current_time( 'Y-m-d' );

		echo '<div class="yw-wc-toolkit-chart">';
		echo '<p class="yw-wc-toolkit-chart__title">' . esc_html__( 'Revenue, last 7 days', 'seedkit-for-woocommerce' ) . '</p>';

		if ( $max <= 0 ) {
			echo '<p class="description">' . esc_html__( 'No orders in the last 7 days.', 'seedkit-for-woocommerce' ) . '</p></div>';
			return;
		}

		echo '<div class="yw-wc-toolkit-chart__bars" role="img" aria-label="' . esc_attr__( 'Revenue, last 7 days', 'seedkit-for-woocommerce' ) . '">';

		foreach ( $series as $date => $day ) {
			$height  = $max > 0 ? max( 2, (int) round( ( $day['revenue'] / $max ) * 100 ) ) : 2;
			$tooltip = sprintf(
				/* translators: 1: weekday and day, 2: revenue (plain text), 3: order count */
				__( '%1$s: %2$s (%3$d orders)', 'seedkit-for-woocommerce' ),
				wp_date( 'D j M', strtotime( $date ), wp_timezone() ),
				html_entity_decode( wp_strip_all_tags( wc_price( $day['revenue'] ) ), ENT_QUOTES, 'UTF-8' ),
				$day['count']
			);

			printf(
				'<div class="yw-wc-toolkit-chart__col%1$s" title="%2$s"><span class="yw-wc-toolkit-chart__bar" style="height:%3$d%%"></span><span class="yw-wc-toolkit-chart__label">%4$s</span></div>',
				$date === $today ? ' is-today' : '',
				esc_attr( $tooltip ),
				absint( $height ),
				esc_html( wp_date( 'D', strtotime( $date ), wp_timezone() ) )
			);
		}

		echo '</div></div>';
	}

	/**
	 * Products or variations with stock management on and quantity at/below
	 * $threshold. Products (unlike orders) live in wp_posts/wp_postmeta
	 * regardless of HPOS — HPOS only affects order storage — so a plain
	 * meta query is fine here.
	 *
	 * @param int $threshold
	 * @return int[] Product and variation IDs.
	 */
	private function get_low_stock_ids( $threshold ) {
		$query = new WP_Query(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- small, infrequent (dashboard widget), no simpler WC API for a store-wide stock-level count.
					array(
						'key'   => '_manage_stock',
						'value' => 'yes',
					),
					array(
						'key'     => '_stock',
						'value'   => $threshold,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
					// Out of stock (0 or less) is not "low stock".
					array(
						'key'     => '_stock',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		return array_map( 'intval', $query->posts );
	}

	/**
	 * @param int $threshold
	 * @return int
	 */
	private function get_low_stock_count( $threshold ) {
		return count( $this->get_low_stock_ids( $threshold ) );
	}
}
