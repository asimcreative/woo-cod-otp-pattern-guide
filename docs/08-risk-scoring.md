# 8. Risk scoring rules

A risk score turns many weak signals into one decision that you can explain. Each rule answers one question, adds points (or removes them), and gives a reason that staff see on the order screen:

```text
Risk score: 60 / 100
Decision: require confirmation
- 1 earlier order(s) from this phone were refused, returned or failed (+30)
- 1 other order(s) from this phone in the last 24 hours (+15)
- Address is too short to deliver to (10 characters, 2 words) (+15)
```

## Built-in rules

| Rule id | Points (default) | Signal |
| --- | ---: | --- |
| `blacklisted_phone` | +100 | Phone is on the blacklist. |
| `failed_orders` | +30 each, max 90 | Earlier orders from this phone ended Failed, Cancelled or Refunded (filter `wcop_failed_statuses` to add your "Returned" status). |
| `first_order_high_value` | +25 | First order from this phone and total at or above 15,000. |
| `suspicious_phone` | +40 / +15 / +30 | Not a Pakistani number / a landline / a placeholder such as 0300 0000000 or 0300 2345678. |
| `city_phone_mismatch` | +20 | City has no letters or is under 3 characters, or a landline's area code belongs to another city (042 is Lahore, not Karachi). Mobile numbers are not tied to a city, so they are never compared. |
| `repeat_orders` | +15 each, max 45 | Other orders from this phone in the last 24 hours. |
| `disposable_email` | +20 | Email on a throwaway domain (mailinator.com, yopmail.com and similar), subdomains included. |
| `short_address` | +15 | Street address under 15 characters or 3 words, or no letters at all. Works with Urdu addresses. |
| `trusted_customer` | -20 | 3 or more completed orders and none refused. Keeps loyal customers out of the OTP step. |

Scores are summed and clamped to 0-100. Thresholds (20 / 50 / 80 by default) map the total to `allow`, `require_otp`, `require_confirmation` or `block_cod`.

## Worked examples

| Order | Rules | Score | Decision |
| --- | --- | ---: | --- |
| Returning customer, Rs 4,000 | none | 0 | allow |
| New customer, Rs 22,000 | first_order_high_value | 25 | require OTP |
| One refusal before, "Model Town" as address, second order today | failed_orders, short_address, repeat_orders | 60 | require confirmation |
| 0300 0000000, yopmail.com email, city "aa", address "abc", Rs 30,000 | suspicious_phone, disposable_email, city_phone_mismatch, short_address, first_order_high_value | 100 | block COD |
| Blacklisted phone | blacklisted_phone | 100 | block COD |
| 4 completed orders, Rs 22,000 | first_order_high_value does not apply, trusted_customer | 0 | allow |

These are all covered by `tests/Unit/Risk/DefaultRulesTest.php`.

## Order history

`OrderHistory::counts()` looks up earlier orders with the same normalised phone, which the plugin saves on every order as `_wcop_phone` meta. It uses `wc_get_orders()` with a `meta_query`, so it works with High-Performance Order Storage and with the posts table. Orders placed before the plugin was installed have no `_wcop_phone` and are not counted; a one-off script can backfill them from the billing phone.

## Adding your own rule

```php
use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

final class Remote_Area_Rule implements RuleInterface {

    private $cities = array( 'gwadar', 'turbat', 'chitral' );

    public function id() {
        return 'remote_area';
    }

    public function evaluate( OrderContext $context ) {
        if ( ! in_array( strtolower( $context->city ), $this->cities, true ) ) {
            return null;
        }
        return new RuleResult( $this->id(), 15, 'Remote area: return shipping takes 10+ days' );
    }
}

add_filter( 'wcop_risk_rules', static function ( array $rules ) {
    $rules[] = new Remote_Area_Rule();
    return $rules;
} );
```

Rules are keyed by id, so adding a rule with a built-in id replaces the built-in one (for example, `new FailedOrdersRule( 40, 100 )` to make refusals count more). To remove one, filter the array by `$rule->id()`.

Other hooks:

- `wcop_risk_context` changes the data the rules see (for example, add `previous_orders` from an older order system).
- `wcop_assessment` changes the final result (for example, always allow staff accounts).

## Tuning

1. Start with the defaults and **record** for a month: score, decision and the final order outcome (delivered or refused).
2. Look at refused orders with low scores: which signal did they share? Add or reweight a rule.
3. Look at delivered orders with high scores: which rule fired wrongly? Lower its points.
4. Move thresholds last. Lowering `require_otp` costs SMS money; lowering `block_cod` costs sales.

Keep reasons short and factual. They are shown to staff, never to customers; customers only ever see "Cash on delivery is not available for this order" or the OTP step.

Next: [privacy](09-privacy.md).
