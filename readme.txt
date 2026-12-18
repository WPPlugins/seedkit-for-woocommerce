=== Seedkit for WooCommerce ===
Contributors: yourwebseed
Tags: free shipping bar, sale badge, minimum order, order status, stock
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free-shipping bar, discount and stock badges, sold count, order limits, custom order statuses and a dashboard widget. One switch per module.

== Description ==

Most WooCommerce stores collect a small plugin for every small job: a free-shipping bar here, a sale badge there, a "low stock" message somewhere else. Seedkit for WooCommerce puts these utilities into one plugin with one settings screen. Every module is a switch, and every module starts switched off. A module you leave off registers nothing and adds no load to your store.

= Modules =

* **Free-Shipping Progress Bar** – an "Add {amount} more for free shipping" bar on the cart and checkout page that updates as the cart changes, with your own threshold, colors and a text-only or graphic display.
* **Minimum / Maximum Order Amount** – blocks checkout while the cart subtotal is outside your range, with your own message for each limit.
* **Discount Badge** – replaces the "Sale!" label with the calculated discount, such as "-25%" (for variable products, the highest discount among the variations), with your own text, color, position and size.
* **Sold-Count Display** – shows how often a product has sold ("128 sold") on the product page, plus the best-selling variations of variable products.
* **Stock Countdown** – shows "Only 3 left in stock!" once stock drops to or below your threshold.
* **Custom Order Statuses** – add your own order statuses, such as "Awaiting Pickup".
* **Dashboard Widget** – today's orders and revenue, a 7-day revenue chart and the number of products low on stock, right on the WordPress dashboard.

= Seedkit Pro =

Seedkit for WooCommerce is complete on its own: every module above works without a licence, account or time limit. The separate Pro add-on adds eleven more modules to the same settings screen: auto-cancel unpaid orders, hide payment or shipping methods by condition, auto-apply coupons, custom checkout fields, CSV order and customer exports, bulk PDF invoice export, a daily digest email, automatic "New", "Bestseller" and "Low Stock" badges, back-in-stock notifications and a "customers who bought this" list. Details: https://yourwebseed.com/plugins/seedkit-for-woocommerce/

== Installation ==

1. Install the plugin through Plugins → Add New, or upload the `seedkit-for-woocommerce` folder to `/wp-content/plugins/`.
2. Activate it (WooCommerce must be active).
3. Open WooCommerce → Seedkit, or click "Settings" in the plugins list.
4. Switch on the modules you want on the overview; each one you switch on gets its own tab for its settings.

== Frequently Asked Questions ==

= Does it work with High-Performance Order Storage (HPOS)? =

Yes. The plugin declares HPOS compatibility and reads orders only through WooCommerce's own order APIs and analytics tables, never directly from the legacy posts tables.

= Does it work with block themes and the block-based cart and checkout? =

Yes, both. The discount badge, sold count and stock countdown appear on shop and product pages, also in product grids built with the Product Collection block. The Free-Shipping Progress Bar works with both the block-based cart and checkout and the classic ones (the `[woocommerce_cart]` and `[woocommerce_checkout]` shortcodes), and updates as the cart changes in either. All other modules work on cart calculations, order data or the admin area and do not depend on the theme.

= What data does the plugin store? =

Only its settings, as WordPress options, and a short-lived cache of the dashboard widget's figures. It stores no personal data.

= Does the plugin contact external servers? =

No. Nothing leaves your site: no tracking, no cookies, no licence check.

= What happens to my data if I delete the plugin? =

Deleting the plugin (not just deactivating it) removes its settings and its cache. Your orders and order statuses already set on orders stay untouched.

= Can I translate the plugin? =

Yes. The text domain is `seedkit-for-woocommerce`.

== Screenshots ==

1. The overview: every module has a switch, and switches save instantly.
2. The Free-Shipping Progress Bar in the cart.
3. Discount Badge on a shop grid.
4. Stock Countdown and Sold-Count Display on a product page.
5. The Dashboard Widget.

== Changelog ==

= 1.1.0 =
* First release on WordPress.org. Seedkit for WooCommerce continues the plugin formerly sold as "Toolkit for WooCommerce"; its other modules are now part of the separate Seedkit Pro add-on. Existing settings are kept.
* The Free-Shipping Progress Bar now also works with the block-based cart and checkout.
