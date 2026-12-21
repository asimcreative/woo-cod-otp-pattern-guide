# WooCommerce COD OTP and Fake Order Prevention: Pattern Guide and Reference Plugin

**Woo COD OTP Pattern** is a free, open-source guide and reference WooCommerce plugin for stores that take cash on delivery (COD) that reduces fake and refused COD orders with phone OTP verification, WhatsApp or call order confirmation, a phone blacklist, COD fees and limits, and an explainable risk scoring engine. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev) for Pakistan (PKR, 03XX mobile numbers, Urdu addresses) and is useful anywhere COD is common.

```bash
cd wp-content/plugins && git clone https://github.com/asimcreative/woo-cod-otp-pattern-guide.git
```

[![CI](https://github.com/asimcreative/woo-cod-otp-pattern-guide/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/woo-cod-otp-pattern-guide/actions/workflows/ci.yml) [![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE) [![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/) [![WordPress 6.6+](https://img.shields.io/badge/WordPress-6.6%2B-21759b.svg)](https://wordpress.org/) [![WooCommerce 8.0+](https://img.shields.io/badge/WooCommerce-8.0%2B-7f54b3.svg)](https://woocommerce.com/) [![HPOS compatible](https://img.shields.io/badge/HPOS-compatible-success.svg)](#compatibility) [![No paid APIs](https://img.shields.io/badge/paid%20APIs-none-brightgreen.svg)](docs/04-otp-providers.md)

![Order screen on a local test store (WordPress 7.2, WooCommerce 11.3): the COD check box shows risk score 30/100, decision "require confirmation", the reason (placeholder-looking phone), WhatsApp and call buttons, and Confirmed / Fake order buttons; the order is in "Awaiting confirmation"](docs/screenshot-order-cod-check.png)

Every refused COD parcel costs the store the courier charge both ways, packing and days of stock in transit. Sending an OTP or calling every customer fixes that but adds cost and friction for the honest majority. The pattern here scores each COD order with small, explainable rules and only asks for an OTP, a confirmation call or another payment method when the score says it is worth it.

## Contents

- [Features](#features)
- [The guide](#the-guide)
- [How it works](#how-it-works)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Examples](#examples)
- [Hooks](#hooks)
- [Compatibility](#compatibility)
- [Development](#development)
- [FAQ](#faq)
- [Security](#security)
- [License](#license)

## Features

- **Risk scoring engine** with 9 built-in rules: blacklisted phone, earlier refused orders, high-value first order, invalid or placeholder phone (0300 0000000), junk city or landline from another city, repeat orders in 24 hours, disposable email, too-short address, and a negative score for trusted repeat customers. Every match comes with a reason staff can read.
- **Four decisions** from three thresholds: allow, require OTP, require confirmation, or hide COD.
- **Phone OTP pattern, provider-agnostic.** Codes from `random_int()`, stored only as an HMAC, 5-minute expiry, limited wrong guesses, single use, resend cooldown, and send limits per phone and per IP. Plug in any SMS or WhatsApp gateway with one small interface; a log provider is included for testing and a null provider is the safe default.
- **Order confirmation by WhatsApp or call** with no API: a `wa.me` click-to-chat button with a prefilled message (English and Roman Urdu), a `tel:` button, and an **Awaiting confirmation** order status.
- **One-click "Fake order"** on the order screen: cancels the order and adds the phone to the blacklist.
- **Phone blacklist** that matches any format (`0300-0000000`, `+92 300 0000000`, `923000000000`).
- **COD fee** (flat and/or percentage, minimum, cap, free above an amount, rounded up to whole rupees) and **COD limits** (minimum, maximum, lower maximum for first orders).
- **Pakistani phone normaliser**: mobile and landline numbers to E.164, local display format, WhatsApp digits, masking.
- **Safe fallbacks**: no provider or a failing provider holds the order for confirmation instead of skipping checks; a broken custom rule is skipped, not fatal.
- **HPOS and cart/checkout blocks compatibility declared.** No external requests, no tracking, no paid API keys.

## The guide

The [`docs/`](docs/README.md) folder explains the why and how, chapter by chapter, with sequence diagrams:

1. [Why fake COD orders happen](docs/01-why-fake-cod-orders.md) (and what they cost in PKR)
2. [The layered approach](docs/02-layered-approach.md)
3. [Phone verification (OTP) flow](docs/03-phone-verification-otp.md)
4. [OTP providers: one interface, any gateway](docs/04-otp-providers.md)
5. [Order confirmation by call or WhatsApp](docs/05-order-confirmation.md)
6. [Phone blacklist](docs/06-blacklist.md)
7. [COD fee and order limits](docs/07-cod-fee-and-limits.md)
8. [Risk scoring rules](docs/08-risk-scoring.md)
9. [Privacy and data handling](docs/09-privacy.md)
10. [Testing the setup](docs/10-testing.md)

## How it works

```text
COD checkout ─► normalise phone ─► COD limits + blacklist ─► risk rules ─► score 0-100
                                                                              │
     ┌──────────────────────┬─────────────────────────┬───────────────────────┤
     ▼                      ▼                         ▼                       ▼
  0-19 allow          20-49 require OTP        50-79 OTP + hold in       80-100 hide COD
  (Processing)        (code to the phone)      "Awaiting confirmation"   (pay another way)
                                               until staff confirm by
                                               WhatsApp or call
```

The engine (`src/Phone`, `src/Otp`, `src/Blacklist`, `src/Risk`, `src/Cod`, `src/Confirmation`) is plain PHP with no WordPress calls, so it is fully unit-tested. The WooCommerce glue in `src/Wp` is thin: checkout validation, the COD gateway filter, the fee, order meta and the order screen box.

## Screenshots

![WooCommerce, Settings, COD protection tab with the score thresholds for OTP, confirmation and hiding COD, and the OTP provider setting](docs/screenshot-settings.png)

Screenshots are from a local test store (WordPress 7.2, WooCommerce 11.3) with sample products and a test order.

## Requirements

- WordPress 6.6 or later
- WooCommerce 8.0 or later
- PHP 7.4 or later (8.x supported)

## Installation

This is a **reference implementation**: install it on a staging site, read the code, and adapt it. It works as-is, but you will want to plug in your own OTP provider and tune the scores.

```bash
cd wp-content/plugins
git clone https://github.com/asimcreative/woo-cod-otp-pattern-guide.git
```

1. Activate **Woo COD OTP Pattern** under **Plugins** (WooCommerce must be active).
2. Open **WooCommerce > Settings > COD protection**.
3. For testing, set **Built-in provider** to **Log only**; codes then appear in **WooCommerce > Status > Logs** (source `wcop-otp`). Switch back to **None** or add your own provider before going live.
4. Set COD limits and fee if you want them, and paste any known refuser numbers into **Blocked phones**.

## Usage

**At checkout**, a COD order is scored when it is placed:

- Low score: the order goes through as usual.
- OTP needed: the customer sees "To pay cash on delivery, please verify your mobile number", clicks **Send code**, types the code and places the order again.
- Confirmation needed: the order is placed in **Awaiting confirmation** (stock is not reduced yet) and the admin "New order" email is sent. The customer gets the "Processing order" email when staff confirm the order.
- Blocked: COD is refused with a polite message; other payment methods still work.

**On the order screen**, the **COD check** box shows the score, the decision, the reasons and whether the phone was verified, plus **WhatsApp**, **Call**, **Confirmed** and **Fake order** buttons.

## Examples

Use the engine on its own (for example in a Laravel app or a custom checkout):

```php
use AsimSaleem\WooCodOtp\Blacklist\Blacklist;
use AsimSaleem\WooCodOtp\Risk\DefaultRules;
use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RiskEngine;

$engine = new RiskEngine( DefaultRules::create( Blacklist::from_text( "0300 0000000 # refused twice" ) ) );

$result = $engine->assess( OrderContext::from_array( array(
    'phone'         => '+92 333 0000000',
    'email'         => 'customer@example.com',
    'city'          => 'Lahore',
    'address'       => 'Model Town',
    'total'         => 22000,
    'failed_orders' => 1,
) ) );

$result->score;     // 75
$result->decision;  // "require_confirmation"
$result->reasons(); // ["1 earlier order(s) from this phone were refused, returned or failed (+30)", ...]
```

Plug in an SMS gateway (full example in [chapter 4](docs/04-otp-providers.md)):

```php
add_filter( 'wcop_otp_provider', static function () {
    return new Example_Sms_Provider(); // implements OtpProviderInterface
} );
```

Normalise Pakistani phone numbers:

```php
use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;

PhoneNormalizer::normalize( '0300-0000000' );    // "+923000000000"
PhoneNormalizer::to_local( '+923000000000' );    // "0300 0000000"
PhoneNormalizer::to_whatsapp( '0300 0000000' );  // "923000000000"
PhoneNormalizer::is_mobile( '(021) 3000 0000' ); // false
```

Build a WhatsApp confirmation link:

```php
use AsimSaleem\WooCodOtp\Confirmation\ConfirmationLink;

$text = ConfirmationLink::message( ConfirmationLink::DEFAULT_TEMPLATE, array(
    'name' => 'Ayesha', 'order' => 1042, 'total' => 'Rs 4,350', 'shop' => 'Example Store', 'items' => 'Lawn suit x 1',
) );
ConfirmationLink::whatsapp_url( '0300 0000000', $text ); // "https://wa.me/923000000000?text=Assalam%20o%20Alaikum..."
```

## Hooks

| Hook | Type | Use |
| --- | --- | --- |
| `wcop_otp_provider` | filter | Return your `OtpProviderInterface` implementation. |
| `wcop_risk_rules` | filter | Add, replace (same id) or remove rules. |
| `wcop_risk_context` | filter | Change the data rules see (array merged with order history counts). |
| `wcop_assessment` | filter | Change the final `Assessment`. |
| `wcop_failed_statuses` | filter | Order statuses that count as refused (default: failed, cancelled, refunded). |

Order meta written (through `WC_Order`, HPOS-safe): `_wcop_phone`, `_wcop_risk_score`, `_wcop_risk_decision`, `_wcop_risk_reasons`, `_wcop_phone_verified`.

## Compatibility

- **High-Performance Order Storage (HPOS)**: declared compatible. Orders are only read and written through `WC_Order` and `wc_get_orders()`, the status is registered with `woocommerce_register_shop_order_post_statuses`, and the meta box uses `wc_get_page_screen_id( 'shop-order' )`.
- **Classic checkout**: full flow including the OTP step.
- **Cart and checkout blocks**: COD limits, blacklist, fee and risk scoring apply through the Store API. There is no OTP step in block checkout; orders that would need one are held in Awaiting confirmation instead.
- **Multisite**: uninstall cleans every site.

## Development

```bash
composer install
composer test    # PHPUnit: engine, OTP service, rules, COD rules, docs links
composer phpcs   # WordPress Coding Standards + PHP 7.4 compatibility
```

The tests never sleep: `FixedClock` and `InMemoryStore` make expiry, cooldown and rate limits deterministic.

## FAQ

### Is it free?

Yes. The guide and the reference plugin are free and open source under the GPL v2 or later, and the plugin needs no paid API keys.

### Does it send SMS out of the box?

No. It ships with a null provider (sends nothing, holds risky orders for confirmation) and a log provider for testing. Sending real SMS means writing a 20-line provider for your gateway; see [chapter 4](docs/04-otp-providers.md). That keeps the plugin free of paid API keys and lets you switch gateway at any time.

### Will honest customers be annoyed?

With the defaults, a normal order from a real phone and address scores 0 and sees nothing new. Returning customers with completed orders get negative points, so even their big orders skip the OTP.

### Why phone numbers and not emails or IP addresses?

The courier needs a working phone, so it is the one detail fake orders cannot avoid. Emails are free to create and mobile networks share IPs between many users. See [chapter 6](docs/06-blacklist.md).

### Can I use it outside Pakistan?

The engine works anywhere, but `PhoneNormalizer` and the landline area code list are Pakistani. For another country, replace the normaliser and adjust `SuspiciousPhoneRule` and `CityPhoneMismatchRule`.

### Is a WhatsApp Business account required?

No. The confirmation button uses `wa.me` click-to-chat links, which open in the staff member's own WhatsApp with the message filled in.

### Does "Awaiting confirmation" hold stock?

No. WooCommerce reduces stock on Processing, so stock is reduced when staff confirm. Confirm quickly for fast-selling items.

### Is the risk score shown to customers?

Never. Customers only see the OTP step or "Cash on delivery is not available for this order".

### Does it work with HPOS and the checkout block?

Yes. Orders are only read and written through `WC_Order` and `wc_get_orders()`, and HPOS and cart/checkout blocks compatibility is declared. Block checkout has no OTP step, so orders that would need one are held in Awaiting confirmation instead.

## Security

Found a vulnerability, for example a way around the OTP rules? Please do not open a public issue. Email info@asimsaleem.dev or open a private [GitHub security advisory](https://github.com/asimcreative/woo-cod-otp-pattern-guide/security/advisories/new). See [SECURITY.md](SECURITY.md).

## License

GPL-2.0-or-later. Copyright (c) 2026 [Muhammad Asim Saleem](https://www.asimsaleem.dev). See [LICENSE](LICENSE).

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
