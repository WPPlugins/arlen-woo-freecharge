=== Gateway for Freecharge on WooCommerce ===
Contributors: saiarlen
Tags: woocommerce, freecharge, payment gateway, upi, india
Donate link: https://www.saiarlen.com
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept Freecharge Wallet, UPI, Credit/Debit Cards, and NetBanking in WooCommerce—with Block Checkout, HPOS, and in-admin refunds.

== Description ==

**Gateway for Freecharge on WooCommerce** lets your WooCommerce store accept fast, reliable online payments through **Freecharge**—supporting **UPI, Credit Cards, Debit Cards, NetBanking, and Freecharge Wallet** in both Sandbox and Live modes.

Built for modern WooCommerce (8.x–9.x+) and WordPress 7.1, it works out of the box with both the **WooCommerce Checkout Block** and **Classic Checkout**, and is fully compatible with **High-Performance Order Storage (HPOS)**.

### Supported Payment Modes

* **Freecharge Wallet**
* **UPI** (Unified Payments Interface)
* **Credit & Debit Cards**
* **NetBanking** across major Indian banks

### Key Features

* **Block Checkout & Classic Checkout Ready:** Includes full `AbstractPaymentMethodType` integration (`cart_checkout_blocks`) for the modern WooCommerce Checkout Block as well as classic `[woocommerce_checkout]`.
* **HPOS Compatible (`custom_order_tables`):** Built using modern WooCommerce CRUD order methods (`wc_get_order()`, `get_id()`, `get_total()`, `get_status()`) for maximum speed and future-proofing.
* **Direct WooCommerce Refunds:** Process full or partial refunds directly from the WooCommerce Order screen via Freecharge's Refund API.
* **SHA-256 Checksum Security:** Signs all payment and refund requests and verifies callbacks using constant-time `hash_equals()` comparison.
* **Merchant-Friendly Setup:** Includes a masked Merchant Key field, one-click reference for your **Callback / Return URL** (`?wc-api=wc_gateway_free_charge`), a **Settings** shortcut on the Plugins page, and a clean Freecharge badge at checkout.
* **Sandbox & Native Logging:** Test end-to-end with `checkout-sandbox.freecharge.in` and inspect detailed transaction logs under **WooCommerce → Status → Logs**.

== Installation ==

= Automatic Installation =
1. Go to **Plugins → Add New** in your WordPress Admin.
2. Search for **Gateway for Freecharge on WooCommerce**.
3. Click **Install Now** and then **Activate**.

= Configuration =
1. Make sure **WooCommerce** is installed and active.
2. Go to **WooCommerce → Settings → Payments → Free Charge** (or click **Settings** under the plugin name).
3. Enable the gateway, enter your **Merchant ID** and **Merchant Key** from your Freecharge Merchant Dashboard, and choose Sandbox or Live mode.
4. Copy the **Callback / Return URL** displayed on the settings page if required by your Freecharge Merchant Portal.
5. Save changes—Freecharge will now appear at checkout once both credentials are configured.

== Frequently Asked Questions ==

= Does this plugin support WooCommerce Block Checkout and HPOS? =
Yes! Version 1.1.0 declares full compatibility with both WooCommerce High-Performance Order Storage (`custom_order_tables`) and the Checkout Block (`cart_checkout_blocks`).

= Why doesn't Freecharge appear at checkout after activating? =
For security, the gateway automatically checks that both **Merchant ID** and **Merchant Key** are filled in and the gateway is enabled. Enter your credentials in **WooCommerce → Settings → Payments → Free Charge** and save.

= Can I process refunds from WooCommerce? =
Yes. Open any paid order with a Freecharge transaction ID and click **Refund** in WooCommerce to trigger an API refund via Freecharge.

= Can I use this alongside other payment gateways? =
Yes, it works alongside any other active WooCommerce payment gateways.

== Screenshots ==
1. WooCommerce Payments Settings for Freecharge (Merchant ID, masked Merchant Key, Sandbox, and Callback URL)
2. Freecharge payment option with badge on WooCommerce Block Checkout

== Changelog ==
= 1.1.0 =
* Added **WooCommerce Block Checkout** (`cart_checkout_blocks`) integration (`WC_Gateway_Free_Charge_Blocks`).
* Declared **WooCommerce HPOS** (`custom_order_tables`) compatibility and migrated to modern CRUD order methods (`wc_get_order()`, `get_id()`, `get_total()`, `get_status()`).
* Masked **Merchant Key** as a password field, displayed the **Callback / Return URL** in gateway settings, added a **Settings** link on the Plugins page, a **Freecharge** checkout badge (`$this->icon`), and `is_available()` credential validation.
* Fixed PHP 8.x compatibility issues (declared class properties, null-safe `get_option()`, fixed `sanitize_text_field($_REQUEST)` array crash, `jQuery.blockUI` noConflict fix, and modernized `WC_Logger::info()` logging).
* Added `uninstall.php` cleanup and verified compatibility with WordPress 7.1, WooCommerce 9.x, and PHP 7.4–8.5.

= 1.0.1 =
09/11/2020 Initial release.

== Upgrade Notice ==
= 1.1.0 =
Major compatibility and feature update: adds WooCommerce Block Checkout & HPOS support, PHP 8+ fixes, checkout badge, and improved security.
