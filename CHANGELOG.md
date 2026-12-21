# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/).

## 1.0.2 - 2026-12-21

### Fixed

- An OTP code typed with Urdu or Arabic-Indic digits (for example on an Urdu phone keyboard) was refused and used up one of the customer's attempts. These digits are now read as 0-9.
- A number copied from WhatsApp or a contact card and pasted into the blacklist was reported as invalid and removed when the settings were saved, because such numbers carry invisible direction marks. These, non-breaking spaces, long dashes and Urdu or Arabic-Indic digits are now understood wherever a phone number is read.
- A customer whose order was held for confirmation never got an order email: WooCommerce does not send "Processing order" for orders that come from a custom status. The plugin now sends it when the order moves from Awaiting confirmation to Processing.

## 1.0.1 - 2026-12-16

### Security

- `LogProvider` wrote every OTP message, code included, in plain text to WooCommerce logs or `error_log()`. Codes (every run of 4 or more digits in the message) are now masked to their last 2 digits, for example `****56`.

### Added

- `WCOP_OTP_LOG_FULL_CODE` constant for local sites that need full codes in the log. It only applies when WooCommerce logs are available; `error_log()` always gets masked codes.
- `LogProvider::mask_codes()` and tests that check codes never reach the logger or `error_log()` in plain text by default.
- SECURITY.md with how to report a vulnerability.

## 1.0.0 - 2026-12-16

### Added

- Guide in `docs/`: ten chapters on reducing fake cash-on-delivery orders, from costs and the layered approach to OTP security rules, providers, WhatsApp/call confirmation, blacklist, COD fee and limits, risk scoring, privacy and a manual test plan.
- Pakistani phone normaliser (E.164, local format, WhatsApp digits, masking, landline area codes).
- Provider-agnostic OTP service: random codes stored only as HMACs, expiry, attempt limit, single use, resend cooldown, per-phone and per-IP send limits, injectable clock and store. Log and null providers.
- Phone blacklist parsed from a textarea option, with notes.
- Risk engine with thresholds for allow / require OTP / require confirmation / block COD, and nine built-in rules.
- COD fee (flat, percentage, minimum, cap, free above, rounding) and COD limits (minimum, maximum, lower maximum for first orders).
- WhatsApp click-to-chat and call links for order confirmation.
- WooCommerce glue: classic checkout OTP step, Store API (blocks) checks, COD gateway filter, fee, HPOS-safe order meta, "Awaiting confirmation" status, order screen box with Confirmed and Fake order actions, settings tab, uninstall cleanup.
- PHPUnit tests for the engine and a docs link check; WordPress Coding Standards config.
