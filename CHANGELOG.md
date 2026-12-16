# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## 1.0.0 - 2026-12-16

### Added

- Guide in `docs/`: ten chapters on reducing fake cash-on-delivery orders,
  from costs and the layered approach to OTP security rules, providers,
  WhatsApp/call confirmation, blacklist, COD fee and limits, risk scoring,
  privacy and a manual test plan.
- Pakistani phone normaliser (E.164, local format, WhatsApp digits, masking,
  landline area codes).
- Provider-agnostic OTP service: random codes stored only as HMACs, expiry,
  attempt limit, single use, resend cooldown, per-phone and per-IP send
  limits, injectable clock and store. Log and null providers.
- Phone blacklist parsed from a textarea option, with notes.
- Risk engine with thresholds for allow / require OTP / require confirmation /
  block COD, and nine built-in rules.
- COD fee (flat, percentage, minimum, cap, free above, rounding) and COD
  limits (minimum, maximum, lower maximum for first orders).
- WhatsApp click-to-chat and call links for order confirmation.
- WooCommerce glue: classic checkout OTP step, Store API (blocks) checks,
  COD gateway filter, fee, HPOS-safe order meta, "Awaiting confirmation"
  status, order screen box with Confirmed and Fake order actions, settings
  tab, uninstall cleanup.
- PHPUnit tests for the engine and a docs link check; WordPress Coding
  Standards config.
