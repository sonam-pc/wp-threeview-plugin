=== WP 3D Product Viewer ===
Contributors: yourname
Tags: woocommerce, 3d, product page, button, viewer
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a fully customizable "View in 3D" trigger button to WooCommerce product pages, linking to a dedicated 3D experience page.

== Description ==

WP 3D Product Viewer adds a configurable trigger button to WooCommerce
single product pages. Admins choose:

* Which WooCommerce template hook the button attaches to
* The button's label, icon, shape, size, colors, and border
* Whether the experience opens in the same tab, a new tab, or a modal
* A dedicated WordPress page (existing or newly created) that hosts the
  3D experience, receiving the product ID via the URL
* Which products are eligible, based on the service linked in Threeview

Dashboard and Settings screens are built with React and communicate
with the plugin's own REST API (`wp3d/v1`).

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Run `npm install && npm run build` inside the plugin folder to compile the admin UI.
3. Activate the plugin through the "Plugins" screen.
4. Go to 3D Viewer → Settings to configure the experience page, button appearance, and placement.
5. Link WooCommerce products and select their services in Threeview. The plugin reads each service automatically.

== Changelog ==

= 1.1.9 =
* Load smaller renderer bundles with versioned URLs to refresh cached scripts.

= 1.1.3 =
* Match Configurator section header colors to the Threeview dark preview in WordPress.

= 1.1.2 =
* Keep Configurator group buttons readable and size inputs compact in WordPress themes.

= 1.1.1 =
* Use the service selected in Threeview for WooCommerce product buttons and previews.
* Stop defaulting unmapped products to 3D Customizer.
* Show a product button when a supported service is linked in Threeview, without a separate WordPress enable switch.

= 1.1.0 =
* Add per-product service selection and load the corresponding local renderer build.
* Fix enabled product detection and pass the public configuration data to the renderer.

= 1.0.0 =
* Initial boilerplate release.
