=== ForgeHub Quick View Product Modal ===
Contributors: wpforgehub
Tags: woocommerce, quick view, product modal, ajax add to cart, variation selector
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a lightweight AJAX Quick View button and modal to WooCommerce shop cards with Pro variation selector, AJAX add to cart, and gallery slider.

== Description ==

**ForgeHub Quick View Product Modal** adds a fast, accessible Quick View button to your WooCommerce shop and category archive cards so shoppers can inspect product images, pricing, stock availability, and short descriptions in a lightweight AJAX modal without leaving the catalog page.

### Key Features (Free Version)
* **One-Click Quick View Modal**: Opens product image, title, price, stock status, short description, SKU, and categories via lightweight native AJAX (`admin-ajax.php`).
* **Zero jQuery Bloat**: Built with pure vanilla JavaScript and client-side response caching so revisiting a product modal is instant.
* **Accessible & WCAG 2.1 AA Ready**: Full keyboard support (`Escape` to close, focus management, ARIA dialog roles) and customizable high-contrast primary accent color.
* **Granular Visibility Toggles**: Choose whether to show short description, stock status badge, and SKU/category metadata, and customize the Quick View button label.
* **Zero-Nag Experience**: No intrusive upgrade banners, locked tabs, or popups in your admin dashboard.

### Pro Features (Separate Commercial Plugin)
Need full in-modal shopping without leaving the catalog page? The separate commercial Pro edition is available at [WPForgeHub](https://wpforgehub.com/product/quick-view/) and is not bundled in this free plugin:
* **In-Modal Variation Selector & AJAX Add to Cart**: Shoppers pick product attributes (size, color, etc.), see live variation price, stock, and image updates, and add simple or variable products to cart without a page reload.
* **Product Image Gallery Slider**: Browse all product gallery photos with interactive thumbnail switching right inside the modal.
* **Keyboard Arrow Navigation**: Press Left/Right arrow keys or click the prev/next arrows to browse through products on the current archive page.
* **Custom Button Placement**: Position the Quick View button after Add to Cart, before Add to Cart, directly below the product title, or as a sleek product image overlay pill.

== Installation ==

1. Ensure WooCommerce is installed and active.
2. Upload the `forgehub-quick-view` folder to `/wp-content/plugins/`.
3. Activate the plugin through the **Plugins** menu.
4. Configure your button label, modal fields, and accent color under **Settings > Quick View**.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
Yes. Quick View buttons and the AJAX modal attach to WooCommerce shop and category archive loops.

= Does it slow down my storefront? =
No. Frontend assets are lightweight vanilla JS and CSS loaded only on WooCommerce archive/store pages, and product details are fetched on demand via AJAX with in-memory caching.

= Is it compatible with WooCommerce HPOS (High-Performance Order Storage)? =
Yes. ForgeHub Quick View Product Modal declares full compatibility with WooCommerce custom order tables (HPOS).

= Can customers buy variable products inside the modal? =
The Free edition displays product details and links to the product page (or direct Add to Cart for simple products). The separate commercial Pro edition adds in-modal variation selectors, live variation pricing/images, and AJAX Add to Cart without page reload.

== Screenshots ==

1. ForgeHub Quick View Product Modal settings screen under Settings > Quick View.

== Changelog ==

= 1.0.0 =
* Initial stable release with WooCommerce shop/category Quick View button, lightweight AJAX modal (image, price, stock badge, short description, SKU & categories), WCAG 2.1 AA styling, and Pro in-modal variation selector, AJAX Add to Cart, gallery slider, keyboard arrow navigation, and custom button placement.
