=== Payment Gateway for InfinitePay ===
Contributors: diegozanquin
Tags: payments, infinitepay, pix, credit card, woocommerce
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Accept Pix and credit card payments through the hosted InfinitePay checkout with server-side payment confirmation.

== Description ==

An independent, unofficial integration with InfinitePay for Brazilian WooCommerce stores. Maintained by Diego ZANQUIN.

* Hosted checkout for Pix and credit cards.
* Server-side payment confirmation and webhook handling.
* Optional Pix discount on merchandise only, excluding shipping and additional fees.
* Optional delivery address settings and checkout prefill.
* Setup guides for the InfiniteTag and API key.
* Display the confirmed amount paid and Pix discount in order details. For supported new orders, reconcile the WooCommerce total with the verified Pix payment.

An InfinitePay account is required. Provider fees and terms apply. Card billing address requirements are controlled by InfinitePay. The plugin does not collect card data.

== External services ==

The plugin connects to https://api.checkout.infinitepay.io when a merchant creates or verifies a payment. Requests to /links include merchant identifier, order reference, items, amounts, return and webhook URLs, available customer name, email and phone, and optionally the delivery address. Requests to /payment_check include order and transaction identifiers and the link slug. An API key, if configured, authenticates requests. The shopper is redirected to the hosted checkout at https://checkout.infinitepay.io. InfinitePay may send payment notifications back to the store.

Service documentation: https://www.infinitepay.io/checkout-documentacao
Provider: CloudWalk Instituição de Pagamento e Serviços Ltda. (InfinitePay).
Terms of use: https://www.infinitepay.io/legal/termos-de-uso
Privacy notice: https://www.infinitepay.io/legal/aviso-de-privacidade
Merchant affiliation agreement: https://www.infinitepay.io/legal/contrato-de-afiliacao

Merchants should disclose this data sharing in their privacy policy. Advanced options require an API key. Never publish credentials.

== Installation ==

1. Install and activate this plugin with WooCommerce active.
2. Open WooCommerce > Settings > Payments > InfinitePay.
3. Enter your InfiniteTag without the dollar sign and configure the optional API key.
4. Test checkout, payment confirmation, and reconciliation before enabling for customers.

Do not activate this edition alongside the GitHub edition. Version 1.4.1 uses a new payment method identifier; configure the gateway again after replacing the old edition. Existing payment references are read for compatibility. Do not switch editions while payments are in flight without testing and reconciling them.

== Frequently Asked Questions ==

= Can I remove the card billing address? =

No. The delivery address option does not control mandatory card billing fields.

= How is the Pix discount recorded? =

For supported new orders, the verified Pix discount is allocated to merchandise line totals before the order is marked paid. The experimental extension supports tax-free orders with existing discounts and a single taxable line with a single non-compound historical rate when the final gross amount can be reconciled exactly in cents. Shipping and additional fees are preserved. Unsupported accounting conditions, including shipping/fee taxes and complex tax configurations, retain the original accounting totals; the confirmed Pix amount is displayed separately. Existing paid orders are not recalculated. Check reconciliation before using the plugin in production.

= Can I refund payments directly from WooCommerce? =

Automatic refunds through InfinitePay are not supported by this plugin. The order screen provides a link to the provider and reconciliation information. Refund notifications, when received, require manual verification. The diagnostic order action queries the original payment and records a private technical note without changing its status. Return the funds through InfinitePay and record the corresponding refund in WooCommerce only once. A manual refund recorded in WooCommerce does not itself return money to the customer. Check the provider transaction before recording or repeating a refund.

= How are updates delivered? =

Through WordPress.org. This edition has no external updater.

== Screenshots ==

1. Enable InfinitePay and configure the merchant InfiniteTag.
2. Create an API key in the InfinitePay account.
3. Enter the optional API key and configure delivery address preferences.
4. Configure Pix discounts, payment link validity and debug logs.
5. Hosted checkout with Pix and credit card payment options.
6. Payment confirmation and return to the store.

== Changelog ==

= 1.5.1 =
* Laboratory: add a direct Verify refund button to the InfinitePay order section. Check the original transaction, ask the merchant to explicitly confirm an already completed full external refund, then register it locally after a fresh verification. The screen reloads after a successful local record. No new provider refund is requested, stock is not restocked, and a negative payment check alone is not treated as proof of refund. Existing order actions remain available for diagnostics.

= 1.5.0 =
* Laboratory: show the external refund confirmation action for InfinitePay orders with a transaction reference, and report the reason if recording is blocked. Store the recent negative payment check in a temporary record scoped to the original order, transaction and total, independently of the admin order save lifecycle. Preserve the fresh API recheck, explicit merchant confirmation, duplicate prevention and accounting checks. No provider refund request or automatic restocking.

= 1.4.9 =
* Laboratory: allow the merchant to explicitly record a full external refund through WooCommerce after a recent negative payment check and a fresh check on confirmation. Only previously paid orders with matching captured and order totals and no existing refunds are eligible. A negative check alone is not proof of refund. No provider refund request or stock restocking is performed. WooCommerce refund status and notifications may be triggered. Partial refunds and accounting mismatches require manual handling.

= 1.4.8 =
* Laboratory: add a read-only payment status diagnostic in the WooCommerce order actions menu and restricted debug logs for authenticated webhooks. The diagnostic writes a private order note, without issuing refunds or changing accounting or payment status. The API response alone does not establish that a refund occurred.

= 1.4.7 =
* Experimental: reconcile confirmed Pix discounts for new orders with standard coupons and simple tax scenarios. Existing coupon records and shipping amounts remain unchanged. A single taxable product line with a single non-compound historical tax rate and no shipping/fee tax is supported when exact cent reconciliation is possible. Other tax configurations continue to display the confirmed payment separately. Historical paid orders are not recalculated.

= 1.4.6 =
* Accept the authorized Pix discount rounded or truncated to cents, while maintaining amount and transaction validation.
* Schedule payment verification retries after an authenticated payment webhook when necessary.
* Add refund assistance to order administration and request refund notifications for new links. Notifications are informational only; the merchant must verify and perform refunds in InfinitePay. No automatic refund or accounting change is triggered by a refund notification.

= 1.4.5 =
* Reconcile verified Pix discounts on merchandise line totals before payment completion for new orders without taxes or prior discounts. Shipping and additional fees are not discounted. Historical orders and unsupported cases retain their original accounting totals and display the confirmed amount separately.

= 1.4.4 =
* Show confirmed Pix discounts and captured amounts in the WooCommerce order summary and admin order totals. Native accounting totals and refund balances are not recalculated.
* Includes the changes from the unpublished 1.4.3 test version.

= 1.4.3 =
* Renamed the plugin to Payment Gateway for InfinitePay. Payment behavior, settings, identifiers and compatibility remain unchanged.
* Display the confirmed amount paid and authorized Pix discount on the order confirmation page without changing the original order total.

= 1.4.2 =
* Fixed the WooCommerce Blocks include path after the prefix changes. The payment logic is unchanged from 1.4.1. Requires activation and integration tests before resubmission.

= 1.4.1 =
* WordPress.org review: added maintainer contributor, direct external service terms and privacy links, and unique prefixes for declarations, gateway ID, new metadata, script handles, transients and transaction reservations. Retained legacy payment reference reads and callbacks for existing orders. Requires fresh integration and Plugin Check tests before resubmission.

= 1.4.0 =
* Candidate for WordPress.org review. Removed external updater, adapted plugin name and text domain, documented external service and corrected translation and input handling findings. Payment locks and token-based callback authentication retained. Basic Pix and credit card payments, return to store and order confirmation tested on WordPress 7.2 with PHP 8.5. Pix discount displayed correctly without shipping; separate shipping-inclusive reconciliation test and final Plugin Check remain pending.

