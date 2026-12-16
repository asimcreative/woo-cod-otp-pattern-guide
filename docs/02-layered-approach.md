# 2. The layered approach

No single check stops fake orders. Each layer catches a different type and costs a different amount, so they are applied in order of cost, and only when the earlier, cheaper layers say it is worth it.

```text
   Checkout data ──► 1. Free checks ──► 2. Risk score ──► 3. Decision
                     (format, limits,     (sum of rule       allow
                      blacklist)           points, 0-100)     require OTP
                                                              require confirmation
                                                              block COD
```

| Layer | Cost per order | Catches | Code |
| --- | --- | --- | --- |
| Phone normalisation and format check | Free | Typos, letters, foreign numbers, 0300 0000000 | `src/Phone/PhoneNormalizer.php`, `SuspiciousPhoneRule` |
| COD minimum / maximum, lower max for first orders | Free | Big-ticket pranks, competitors | `src/Cod/CodRules.php` |
| Blacklist | Free | Known refusers | `src/Blacklist/Blacklist.php` |
| Risk score from order history and checkout data | Free (a few DB reads) | Repeat orders, refusers, junk addresses, throwaway emails | `src/Risk/` |
| OTP to the phone | One SMS (or WhatsApp message) | Wrong or someone else's number, pranks | `src/Otp/` |
| Confirmation by call or WhatsApp | Staff time | Impulse buyers, price testers | `src/Confirmation/`, "Awaiting confirmation" status |
| COD fee | Free (customer pays) | Makes casual "order and see" behaviour cost something | `CodRules::fee()` |

## Default decision table

The engine sums the points from all rules and maps the total to a decision. The defaults are a starting point; tune them with your own refusal data.

| Score | Decision | What the customer sees | What staff do |
| --- | --- | --- | --- |
| 0-19 | `allow` | Normal checkout | Nothing extra |
| 20-49 | `require_otp` | "Verify your mobile number" step | Nothing extra |
| 50-79 | `require_confirmation` | OTP step, then "we will call or WhatsApp you" | Confirm, then the order moves to Processing |
| 80-100 | `block_cod` | COD is not offered; card, bank transfer or wallet only | Nothing |

Decisions are cumulative: `require_confirmation` also requires the OTP when a provider is configured.

## Fail-safe behaviour

Every layer has a defined fallback, chosen so a broken part never blocks good customers and never silently waves risky orders through:

- **No OTP provider configured, or the provider fails:** orders that would need an OTP are held for manual confirmation instead.
- **A custom rule throws an exception:** the rule is skipped and the error is recorded; the other rules still run.
- **Thresholds saved in the wrong order:** the defaults are used and the settings page shows an error.
- **Order history lookup returns nothing** (for example, orders older than the plugin): the order is treated as a first order.

Next: [phone verification](03-phone-verification-otp.md).
