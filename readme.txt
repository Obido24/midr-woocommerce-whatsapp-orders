=== MIDR WooCommerce WhatsApp Orders ===
Stable tag: 2.0.0-beta.2
Requires at least: 6.5
Requires PHP: 7.4
Requires Plugins: woocommerce
Developer: MIDR Technologies Limited

Adds an optional WhatsApp ordering path beside WooCommerce's normal Cart and Checkout.

== Installation ==

Install the ZIP through Plugins > Add New > Upload Plugin, activate it with WooCommerce active, then open WooCommerce > MIDR WhatsApp Orders. Configure a confirmed business WhatsApp number in international format and enable the Cart button. The production action is off by default. An enabled action without a valid number stays hidden and raises an admin notice.

== Architecture ==

Proceed to Checkout remains WooCommerce's primary action. The plugin appends a secondary action after the Cart Block using WordPress's block-render filter. The existing classic Cart hook and optional shortcode remain supported. The classic Checkout button is optional; the Checkout Block is not changed.

At click time, a nonce-protected same-site endpoint reads the current WooCommerce cart, recalculates totals, builds a UTF-8 message, and opens an HTTPS wa.me URL. Prices, quantities, coupons, tax, and delivery are read from WooCommerce; no browser-supplied amount is accepted. Variation attributes and public WooCommerce cart item data, including separately persisted Colour, are included. A selected native shipping rate may be shown; a missing delivery rate is never represented as free delivery. Local Pickup shows its native label without a fabricated delivery fee.

The default path sends a cart-based request and creates no WooCommerce order or payment. An optional legacy setting can create an unpaid WooCommerce order first under WhatsApp Order, On hold, or Pending status. It uses WooCommerce CRUD APIs and declares HPOS compatibility. Do not enable that mode until its order workflow is reviewed for the store. WhatsApp handoff never marks payment complete.

== Settings ==

Store Name, Business WhatsApp Number, Button Text, button colours, Cart/Classic Checkout button switches, optional order creation and status, Message Header/Footer, currency symbol, tab preference, Include Customer Information, and Include Delivery Information are managed with WordPress Settings API capability and nonce checks. The number accepts an optional leading plus and simple formatting; after normalization it must contain 8–15 international digits. It is stored as configuration, never hardcoded.

Customer information is excluded by default. When enabled, only available name, phone, email, and shipping address are included. The encoded message is shared with WhatsApp only when a customer follows the action. Do not put secrets, payment credentials, or private order metadata in message settings.

== Limits and safe failures ==

An empty cart, disabled action, missing/invalid number, or expired nonce cannot create a WhatsApp request. A valid number must be confirmed by the store before enabling the production action. Browser Cart Block integration and optional order creation should be retested on each store's theme and WooCommerce version. Checkout Block remains native and is not replaced. Shipping is included only when WooCommerce exposes a currently selected native rate. A production payment gateway, delivery catalogue, and WhatsApp number are separate business configuration tasks.

== Migration ==

This release retains the existing `midr-woocommerce-whatsapp-orders` slug and `midr_wwao_settings` option. A Hazel installation can later upgrade after backing up its settings and testing its existing order workflow. This release does not deploy to or migrate Hazel.

== Changelog ==

= 2.0.0-beta.2 =
* Added Cart Block action and server-time cart refresh, public cart option metadata, safe missing-configuration behavior, conservative privacy/delivery defaults, and HPOS declaration.
* Retained classic hooks, shortcode, settings option, and optional order creation for migration compatibility.

= 2.0.0-beta.1-hazels.3 =
* Hazel-specific beta lineage and safe encoded-newline handoff.
