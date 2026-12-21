=== Woo COD OTP Pattern ===
Contributors: asimcreative
Tags: woocommerce, cash on delivery, cod, otp, fraud
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
WC requires at least: 8.0
WC tested up to: 11.3
Stable tag: 1.0.2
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

= Is it free? =

Yes. The guide and the reference plugin are free and open source under the GPL v2 or later, and the plugin needs no paid API keys.

= Does it send SMS out of the box? =

No. It ships with a null provider (sends nothing, holds risky orders for confirmation) and a log provider for testing. Sending real SMS means adding a small provider for your gateway with the `wcop_otp_provider` filter. That keeps the plugin free of paid API keys and lets you switch gateway at any time.

= Will honest customers be annoyed? =

With the defaults, a normal order from a real phone and address scores 0 and sees nothing new. Returning customers with completed orders get negative points, so even their big orders skip the OTP.

= Why phone numbers and not emails or IP addresses? =

The courier needs a working phone, so it is the one detail fake orders cannot avoid. Emails are free to create and mobile networks share IPs between many users.

= Can I use it outside Pakistan? =

The engine works anywhere, but `PhoneNormalizer` and the landline area code list are Pakistani. For another country, replace the normaliser and adjust `SuspiciousPhoneRule` and `CityPhoneMismatchRule`.

= Is a WhatsApp Business account required? =

No. The confirmation button uses `wa.me` click-to-chat links, which open in the staff member's own WhatsApp with the message filled in.

= Does "Awaiting confirmation" hold stock? =

No. WooCommerce reduces stock on Processing, so stock is reduced when staff confirm. Confirm quickly for fast-selling items.

= Is the risk score shown to customers? =

Never. Customers only see the OTP step or "Cash on delivery is not available for this order".

= Does it work with HPOS and the checkout block? =

Yes. Orders are only read and written through `WC_Order` and `wc_get_orders()`, and HPOS and cart/checkout blocks compatibility is declared. Block checkout has no OTP step, so orders that would need one are held in Awaiting confirmation instead.

== Changelog ==

= 1.0.2 =
* Fixed: OTP codes typed with Urdu or Arabic-Indic digits are accepted.
* Fixed: phone numbers pasted from WhatsApp or a contact card (invisible direction marks, non-breaking spaces, long dashes) are read correctly, for example in the blacklist.
* Fixed: the customer gets the "Processing order" email when an order held for confirmation is confirmed.

= 1.0.1 =
* Security: the log provider masks OTP codes (last 2 digits only) instead of writing them in plain text. Full codes can be shown on local sites with WCOP_OTP_LOG_FULL_CODE, in WooCommerce logs only.
* Added SECURITY.md.

= 1.0.0 =
* First release.
