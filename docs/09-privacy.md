# 9. Privacy and data handling

Fraud checks process personal data: phone numbers, addresses, order history and IP addresses. Pakistan's Prevention of Electronic Crimes Act (PECA) 2016 already covers unauthorised use of identity information, and a dedicated personal data protection law has been in draft for several years; check its current status, and the rules of every other country you sell to. The principles below follow common data protection laws (GDPR, PDPA-style laws in Asia) and are good practice either way. This is not legal advice.

## What the reference plugin stores

| Data | Where | How long |
| --- | --- | --- |
| Normalised phone (`_wcop_phone`) | Order meta | As long as the order |
| Risk score, decision, reasons, "phone verified" | Order meta | As long as the order |
| OTP challenge: HMAC of phone and code, timestamps, attempt count | Transient, hashed key | Code lifetime + 10 minutes |
| Send counters per phone and per IP | Transient, hashed key | 1 hour |
| "Verified" flag | Transient, hashed key | 30 minutes, or until the order is placed |
| Blacklist: phone and note | `wcop_blacklist` option | Until removed |

Plain OTP codes are never stored. Phone numbers and IP addresses never appear in transient names. The `LogProvider` is the only part that writes messages to a log, and it masks codes to their last 2 digits unless `WCOP_OTP_LOG_FULL_CODE` is set on a site with WooCommerce logs. It is for testing only.

## Principles to follow

- **Purpose.** Use the data to decide how to take payment and to deliver the order. Do not reuse the blacklist for marketing or share it as a "bad customers" list.
- **Transparency.** Say in your privacy policy that phone numbers and order history are used to prevent fraudulent cash-on-delivery orders, and that you may confirm orders by call or WhatsApp.
- **Minimisation.** Reasons on the order screen should state facts ("2 earlier orders were refused"), not opinions about the customer.
- **Fair outcome.** A high score removes COD; it does not stop the customer buying with another method. Give them a way to contact you.
- **Retention.** Remove blacklist entries you no longer need; dated notes make this easy. Order meta follows your normal order retention.
- **Access and deletion.** WordPress's personal data export and erase tools cover order data. If a customer asks, remove their number from the blacklist too.
- **WhatsApp.** Messages sent with click-to-chat go through staff members' own WhatsApp accounts. Use a business phone, not personal ones, so the conversation stays with the business when staff change.
- **Security.** Keep provider API keys in `wp-config.php` or environment variables, never in the database, the repository or the logs.

Next: [testing](10-testing.md).
