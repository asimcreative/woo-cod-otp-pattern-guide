=== Woo COD OTP Pattern ===
Contributors: asimcreative
Tags: woocommerce, cash on delivery, cod, otp, fraud
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
WC requires at least: 8.0
WC tested up to: 11.3
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Reduce fake cash on delivery orders: risk scoring, phone OTP pattern, WhatsApp or call confirmation, phone blacklist, COD fee and limits.

== Description ==

Woo COD OTP Pattern is a reference plugin for stores where most customers pay cash on delivery, built for Pakistan (PKR, 03XX mobile numbers). It scores every COD order with small, explainable rules and only adds friction when the score says it is worth it.

= Risk scoring =

* Nine built-in rules: blacklisted phone, earlier refused orders, high-value first order, invalid or placeholder phone, junk city or landline from another city, repeat orders in 24 hours, disposable email, too-short address, trusted repeat customer (negative score).
* Thresholds for four decisions: allow, require OTP, require confirmation, hide COD.
* Reasons shown to staff on the order screen.

= Phone verification (OTP) =

* Provider-agnostic: plug in any SMS or WhatsApp gateway with the `wcop_otp_provider` filter.
* Codes stored only as an HMAC, short expiry, limited wrong guesses, single use, resend cooldown, limits per phone and per IP.
* Includes a log provider for testing (codes masked in the log) and a null provider as the safe default. No paid API keys.

= Order confirmation =

* "Awaiting confirmation" order status for risky orders.
* WhatsApp click-to-chat button with a prefilled message (English and Roman Urdu) and a call button. No WhatsApp API needed.
* "Confirmed" and "Fake order" buttons. Fake order cancels and adds the phone to the blacklist.

= COD fee and limits =

* Flat and/or percentage fee with minimum, cap and free-above amount.
* Minimum and maximum order for COD, and a lower maximum for first orders.

= Compatibility =

* High-Performance Order Storage (HPOS) and cart/checkout blocks compatibility declared.
* The OTP step is available in the classic checkout. In block checkout, orders that would need an OTP are held for confirmation instead.

The full guide is in the plugin's GitHub repository: https://github.com/asimcreative/woo-cod-otp-pattern-guide

== Installation ==

1. Upload the plugin folder to `wp-content/plugins/` or install the zip under Plugins > Add New > Upload Plugin.
2. Activate it (WooCommerce must be active).
3. Configure it under WooCommerce > Settings > COD protection.
4. Test on a staging site with the "Log only" provider first.

== Frequently Asked Questions ==

= Does it send SMS? =

Not by itself. Add a provider for your SMS gateway with the `wcop_otp_provider` filter. Without one, orders that need an OTP are held for manual confirmation.

= Is the risk score shown to customers? =

No. Customers only see the OTP step or a message that cash on delivery is not available for the order.

= Does it work with HPOS? =

Yes. Orders are only read and written through WooCommerce's order API.

== Changelog ==

= 1.0.1 =
* Security: the log provider masks OTP codes (last 2 digits only) instead of writing them in plain text. Full codes can be shown on local sites with WCOP_OTP_LOG_FULL_CODE, in WooCommerce logs only.
* Added SECURITY.md.

= 1.0.0 =
* First release.
