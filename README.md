# MIDR WooCommerce WhatsApp Orders

Version 2.0.0-beta.2 by MIDR Technologies Limited.

An optional WhatsApp ordering path alongside native WooCommerce Cart and Checkout. It builds messages from server-calculated cart totals and supports classic Cart, Cart Block and an optional shortcode. See `readme.txt` for configuration, privacy defaults, optional unpaid-order creation and compatibility limits.

## Installation
Copy this folder to `wp-content/plugins/midr-woocommerce-whatsapp-orders`, activate WooCommerce and this plugin, then configure **WooCommerce > MIDR WhatsApp Orders**. Set a confirmed business WhatsApp number before enabling the button. The action is disabled by default.

## Source snapshot
This repository contains plugin source, not production settings, customer information, orders, credentials or hosting files. Publishing does not deploy changes to any store.

Ten PHP files passed a syntax-parser check and the frontend JavaScript passed `node --check` during publication. These checks are not a fresh WooCommerce runtime or security audit. Retest the cart, shipping, variations and WhatsApp handoff on a staging site before production use.

This is a beta release. WhatsApp handoff never confirms payment; normal WooCommerce checkout remains available.
