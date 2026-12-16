# 10. Testing the setup

## Unit tests

The engine (phone normalisation, OTP service, blacklist, risk rules, COD fee and limits, confirmation links) has no WordPress dependency and is covered by PHPUnit:

```bash
composer install
composer test
```

Expiry and cooldown tests use `FixedClock`, which only moves when the test calls `advance()`, so the suite runs in well under a second and never sleeps. `InMemoryStore` stands in for transients, and `LogProvider` with a closure captures the messages a provider would send.

Coding standards (WordPress Coding Standards + PHP 7.4 compatibility):

```bash
composer phpcs
```

## Manual test plan on a staging site

Use a staging copy, never the live store, and set **Built-in provider** to **Log only**. Codes then appear under **WooCommerce > Status > Logs**, source `wcop-otp`.

| # | Setup | Do | Expect |
| --- | --- | --- | --- |
| 1 | Defaults | COD order, Rs 3,000, full address | Order goes to Processing, score 0. |
| 2 | Defaults | COD order, Rs 20,000, new phone | "Verify your mobile number" error and the code box. Send code, copy it from the log, place the order: Processing, "Phone verified: yes". |
| 3 | Case 2 | Enter a wrong code 5 times | Attempts left counts down, then "Too many wrong codes". |
| 4 | Case 2 | Click Send code twice quickly | "Please wait N seconds". |
| 5 | Provider: None | Same as case 2 | No code step; order goes to Awaiting confirmation. |
| 6 | Defaults | COD order with address "abc", city "aa", phone 0300 0000000 | COD refused with "not available" message. |
| 7 | Add your test phone to the blacklist | Reload checkout with that billing phone | COD is not listed. |
| 8 | Max COD for first order 20,000 | New phone, Rs 25,000 | COD hidden, or refused with the first-order message. |
| 9 | COD fee flat 150 | Switch between COD and another method | Fee line appears and disappears. |
| 10 | Order from case 5 | Open it, click WhatsApp | WhatsApp opens with the prefilled message. Click Confirmed: Processing. |
| 11 | Any order | Click Fake order | Cancelled, phone appears in the blacklist with a note. |

### Blocks checkout

With the Checkout block: cases 1, 6, 7 and 8 behave the same (COD refused or hidden). Cases 2-4 have no OTP step; the order goes to Awaiting confirmation instead, as described in [chapter 3](03-phone-verification-otp.md#where-the-otp-happens-in-woocommerce).

### HPOS

Run cases 1, 2, 10 and 11 with **WooCommerce > Settings > Advanced > Features > Order data storage** set to High-performance order storage, then again with the posts table. Order meta, the status and the meta box should behave the same.

## Measuring the result

The goal is fewer refused parcels without fewer delivered orders. Track, per month:

- COD refusal rate (refused / shipped COD orders), before and after.
- Share of orders that needed OTP or confirmation, and how many of those were then delivered.
- Checkout conversion for COD.
- SMS cost.

If refusals drop but conversion drops more, your thresholds are too strict.

Back to the [guide index](README.md).
