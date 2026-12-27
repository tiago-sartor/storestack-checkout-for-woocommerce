=== StoreStack Checkout for WooCommerce ===
Contributors: tiagosartor3, storestack
Tags: woocommerce, checkout, distraction-free checkout, thank you page, custom checkout
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Replace the default WooCommerce checkout and thank you pages with a modern, distraction-free, customizable experience built for higher conversions.

== Description ==

**StoreStack Checkout for WooCommerce** replaces the default WooCommerce checkout, pay-for-order, and order confirmation (Thank You) pages with a modern, streamlined, and distraction-free purchasing flow. Designed to reduce friction and match your brand identity, it gives store owners visual customization controls while staying compatible with standard WooCommerce hooks, gateways, and extensions.

> **Disclaimer — Always Test in a Staging Environment First:** Because checkout and order confirmation pages directly interact with your active payment gateways, shipping calculators, tax rules, anti-fraud tools, and third-party checkout plugins, **please test StoreStack Checkout in a staging or development environment before enabling it on a live production store.** Verify complete end-to-end test orders (guest and logged-in users, coupons, shipping methods, and all active payment methods) prior to going live.

### Free Features

* **Distraction-Free Checkout Layout**: Clean two-column split layout on desktop with a collapsible order summary accordion and live total sync on mobile, automatically stripping conflicting theme styles while preserving payment gateway, anti-fraud, and analytics scripts.
* **Custom Thank You & Pay for Order Pages**: Branded post-purchase confirmation experience featuring dynamic greeting placeholders (`{billing_first_name}`, `{billing_last_name}`, `{billing_email}`, `{shipping_first_name}`, `{shipping_last_name}`), optional customer instructions, order info notices, digital downloads table, failed-payment recovery card, and styled Pay for Order screens.
* **Independent Template Toggles**: Enable or disable the custom Checkout template and the custom Thank You template independently at any time.
* **Brand & Visual Design Controls**: Upload a custom header logo, customize the header title, security badge text, and footer copyright notice, choose from 9 color pickers (primary, hover, accent, links, header, footer), and fine-tune button and input border radiuses with live previews.
* **Checkout Experience Controls**: Toggle inline AJAX coupons, collapsible order notes, privacy policy text, and Terms & Conditions (including optional pre-checked default) with built-in warnings and one-click actions when required WooCommerce settings are disabled.
* **Smart Validation & Modern UX**: Floating-label checkout fields, instant client-side inline validation, native returning-customer login modal, dynamic address field layouts (International and Brazil), and a unified loading spinner during AJAX updates and payment submission.
* **Brazilian Market on WooCommerce Support**: Built-in layout and styling optimizations for **Brazilian Market on WooCommerce** (Extra Checkout Fields for Brazil), including automatic Brazilian address row structure, field toggle styling, and clean Thank You page integration.
* **Stone for WooCommerce Support**: Dedicated floating-label and container styling for **Stone for WooCommerce** (Pagar.me / Stone), covering credit card, two-card, Pix, and Boleto payment forms.
* **Stripe & PayPal Payments Support**: Built-in compatibility and Express Checkout with automatic brand color sync and styling for **WooCommerce Stripe Payment Gateway** and **WooCommerce PayPal Payments**.
* **WooCommerce Checkout Block & HPOS Compatible**: Automatically handles stores using the WooCommerce Checkout Block when the custom checkout is active, and declares full compatibility with WooCommerce High-Performance Order Storage (HPOS).
* **Developer Friendly**: Built-in Custom CSS editor with a categorized CSS selector quick reference (with contextual tooltips) plus 20 dedicated filter and action hooks documented directly in the Advanced tab.

### Pro Features (Upcoming)

A Pro version of **StoreStack Checkout for WooCommerce** is currently in development and planned to include:

* **New Checkout Layouts & Templates**: Additional conversion-focused layouts such as multi-step and accordion checkouts, single-column express checkout, and selectable Thank You page templates.
* **Expanded Payment & Plugin Integrations**: Dedicated styling and enhanced compatibility for additional popular gateways and extensions including **WooCommerce Subscriptions**, **WooCommerce Germanized**, and leading checkout field editor plugins.
* **Order Bumps & Post-Purchase Upsells**: High-converting one-click add-on offers inside the checkout summary and targeted cross-sells on the Thank You page.
* **Checkout Field Manager & Conditional Logic**: Reorder, rename, hide, or create custom checkout fields with conditional display rules based on products, categories, cart totals, or shipping methods.
* **Address Autocomplete & Postal Code Lookup**: Built-in Google Places address autocomplete and automatic Brazilian CEP lookup to speed up form completion on mobile and desktop.
* **Express Checkout & Trust Elements**: Dedicated express payment placements (Apple Pay, Google Pay, Link) alongside customizable trust badges, store guarantees, and social proof blocks.
* **In-Checkout Cart Controls**: Let customers adjust item quantities or remove products directly in the order summary without leaving the checkout flow.

### Integrations

Works with the following plugins:

* **[WooCommerce](https://wordpress.org/plugins/woocommerce)**
* **[WooCommerce Stripe Payment Gateway](https://wordpress.org/plugins/woocommerce-gateway-stripe)**
* **[WooCommerce PayPal Payments](https://wordpress.org/plugins/woocommerce-paypal-payments)**
* **[Brazilian Market on WooCommerce](https://wordpress.org/plugins/woocommerce-extra-checkout-fields-for-brazil)** (Extra Checkout Fields for Brazil)
* **[Stone for WooCommerce](https://wordpress.org/plugins/pagarme-payments-for-woocommerce)**
* **[StoreStack Attribute Fees for WooCommerce](https://wordpress.org/plugins/storestack-attribute-fees-for-woocommerce)**
* **[StoreStack Attribute Swatches for WooCommerce](https://wordpress.org/plugins/storestack-attribute-swatches-for-woocommerce)**

== Need Help or Have Feedback? ==

Before leaving a negative review, please consider reaching out to us first! If you encounter any bugs, unexpected behavior, or have ideas for new features and improvements, please open a support request or report an issue on our GitHub repository. We will gladly work with you to resolve any problems.

== Contributing & GitHub Repository ==

We welcome and appreciate contributions from the community! Whether you want to fix a bug, improve documentation, or propose a new feature, feel free to fork our repository, submit pull requests, or open issues on GitHub:

[GitHub Repository](https://github.com/StoreStack/storestack-checkout-for-woocommerce)

Your feedback and code contributions help make this plugin better for everyone.

== Installation ==

### Getting Started

1. **Install and Activate**:
   - Download the `.zip` file from WordPress.org and install via **WordPress Admin > Plugins > Add New > Upload Plugin**.
   - Click **Activate** to enable the plugin.
   - *Reminder: Always install and test first in a staging environment before enabling on your live production store.*

2. **Configure Branding & Design**:
   - Navigate to **WooCommerce > StoreStack Checkout** in your WordPress Admin.
   - Under the **General** tab, toggle the custom **Checkout Page** and **Thank You Page** templates, upload your **Header Logo**, and customize the header title, security badge text, and footer notice.
   - Under **Design & Colors**, pick your brand palette and adjust button and input border radiuses.

3. **Fine-Tune Checkout & Thank You Experience**:
   - Under **Checkout Experience**, choose whether to display coupons, order notes, privacy policy text, and the Terms & Conditions checkbox.
   - Under **Thank You Page**, customize the main confirmation heading (using dynamic placeholders), customer instructions, and order info notice.
   - Optionally add custom CSS overrides under **Custom CSS** using the built-in selector quick reference.

4. **Save and Test End-to-End**:
   - Click **Save Settings**, then test a full checkout flow on your staging store across desktop and mobile viewports—including shipping calculations, coupons, validation, and all active payment gateways.
   - *On some hosting providers or with caching plugins, you may need to clear server-level and page caches (and ensure checkout pages are excluded from full-page caching) for changes to appear on the frontend.*

== Frequently Asked Questions ==

= Should I test this plugin on a staging site before using it in production? =
Yes! Checkout is the most critical step in your store's sales funnel and interacts closely with payment gateways, shipping methods, tax plugins, and custom fields. Always test complete checkout and payment flows on a staging site before rolling out changes to production.

= Does this plugin work if my checkout page uses the WooCommerce Checkout Block? =
Yes! When the custom checkout is enabled, StoreStack Checkout automatically switches checkout pages using the WooCommerce Checkout Block to the classic checkout flow so your store gets the full StoreStack experience without manually rebuilding the page.

= Can I enable only the custom Checkout page or only the custom Thank You page? =
Yes! Both templates have independent toggles under **WooCommerce > StoreStack Checkout > General**, allowing you to use either one individually or both together.

= Does it work with Brazilian Market on WooCommerce and Stone for WooCommerce? =
Yes! The plugin includes dedicated layout and styling support for **Brazilian Market on WooCommerce** (Extra Checkout Fields for Brazil) and **Stone for WooCommerce** (credit card, two-card, Pix, and Boleto).

= Can I customize the styling or extend the templates with code? =
Yes! The **Custom CSS** tab provides a built-in CSS editor with a grouped selector quick reference, and the **Advanced** tab documents all 20 dedicated filter and action hooks for overriding templates, styles, settings, and thank-you sections.

= Does this plugin support WooCommerce High-Performance Order Storage (HPOS)? =
Yes! The plugin declares full compatibility with WooCommerce HPOS (Custom Order Tables).

= I saved my settings, but I cannot see the changes on checkout =
If you use a caching plugin, CDN, or managed hosting with server-level caching, clear your caches and confirm that your WooCommerce checkout and order-received pages are excluded from full-page caching.

== Screenshots ==

1. Distraction-free two-column checkout experience on desktop.
2. Responsive mobile checkout with collapsible order summary accordion and live total bar.
3. Branded Order Received (Thank You) confirmation page with customer details and order breakdown.
4. General settings tab for enabling templates, branding, logo, and footer options.
5. Design & Colors settings tab with color pickers and live border-radius previews.
6. Checkout Experience settings tab with inline WooCommerce configuration alerts.
7. Thank You Page settings tab for customizing confirmation headings, dynamic placeholders, and order info notices.
8. Custom CSS tab with grouped CSS selector quick reference and contextual tooltips.

== Changelog ==

= 1.0.0 - 2026/12/12 =
* Initial release.
