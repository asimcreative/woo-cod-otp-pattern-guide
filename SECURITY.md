# Security policy

## Supported versions

Only the latest release of Woo COD OTP Pattern receives security fixes.

## Reporting a vulnerability

Please do not open a public issue for a security problem.

- Email **info@asimsaleem.dev** with "COD OTP security" in the subject, or
- open a private report through [GitHub security advisories](https://github.com/asimcreative/woo-cod-otp-pattern-guide/security/advisories/new).

Include the plugin version, the WordPress, WooCommerce and PHP versions, the steps to reproduce and what an attacker could do. Reports are answered as soon as possible, and fixes are released as a patch version with a CHANGELOG entry.

## Scope

Examples of what counts: a way to pass phone verification without the code, to get more codes than the send limits allow, to read codes or phone numbers you should not see, or to change the blacklist or settings without the right capability.

The `LogProvider` is for local and staging sites only. Using it on a live store is a configuration problem, not a vulnerability, although codes are masked in its log by default.
