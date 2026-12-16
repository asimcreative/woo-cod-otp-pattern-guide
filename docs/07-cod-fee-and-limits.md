# 7. COD fee and order limits

Limits and fees do not detect anything. They change the economics so that one refusal costs you less, and so that "order and decide later" costs the customer a little.

## Limits

| Setting | Example | Effect |
| --- | ---: | --- |
| Minimum order for COD | 500 | Tiny orders are not worth a COD shipment. |
| Maximum order for COD | 50,000 | Above this, card, bank transfer or wallet only. |
| Maximum COD order for a first order | 20,000 | A new phone number cannot run up a big COD order; returning customers can. |

When a limit applies, COD is hidden from the payment methods (`woocommerce_available_payment_gateways`) and, as a second line, refused at checkout validation with a clear message such as "On a first order, cash on delivery is available up to Rs 20,000."

The cart total used is the total before the COD fee, so adding the fee cannot push an order over a limit.

## COD fee

```text
fee = flat + total x percent / 100
fee = max(fee, minimum)          if a minimum is set
fee = min(fee, maximum)          if a maximum is set
fee = 0                          if total >= "no fee from"
fee = round up to a whole rupee  (PKR prices have no paisa)
```

| Setup | Total 3,000 | Total 12,000 |
| --- | ---: | ---: |
| Flat 150 | 150 | 150 |
| 2.5%, min 100, max 500 | 100 | 300 |
| Flat 150, no fee from 10,000 | 150 | 0 |

The fee is added with `woocommerce_cart_calculate_fees` only while COD is the chosen payment method, and the checkout script refreshes totals when the customer switches method.

## Things to keep in mind

- **Say it before checkout.** A surprise fee at the last step causes abandoned carts. Mention it on the product page or in the cart ("Rs 100 COD fee, free on orders above Rs 10,000").
- **Advance payment instead of a fee.** Some stores ask for the delivery charge in advance by bank transfer or wallet on risky orders. That is a manual step in this pattern: hold the order for confirmation and send payment details in the WhatsApp message.
- **Taxes.** The fee is added as non-taxable. If your fee must be taxed, change the third argument of `add_fee()`.
- **Multi-currency.** Amounts are in the store currency. On multi-currency stores, set the limits for the base currency or adapt `Checkout::cart_total_without_fee()`.

Code: `src/Cod/CodRules.php`, tests in `tests/Unit/Cod/CodRulesTest.php`.

Next: [risk scoring rules](08-risk-scoring.md).
