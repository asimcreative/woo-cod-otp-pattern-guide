# 6. Phone blacklist

The cheapest check there is: phones that refused parcels before cannot use COD again. In the reference plugin a blacklisted phone scores 100, which reaches the `block_cod` threshold on its own. The customer can still pay by card, bank transfer or wallet, which is the fair outcome: you are not refusing to sell to them, only to carry the risk.

## Why by phone, not by name, email or address

| Key | Problem |
| --- | --- |
| Name | Not unique, typed differently every time. |
| Email | Free to create, often fake on COD orders, and many customers do not have one they check. |
| Address | Written in a hundred ways ("H# 12 St 4", "House 12, Street No. 4"), shared by families and offices. |
| IP address | Mobile networks put many users behind one IP. |
| **Phone** | **Needed for delivery, so it has to be real. Hard to change often, and the courier calls it.** |

## Normalisation is the whole trick

The same number arrives as `0300-0000000`, `+92 300 0000000`, `923000000000` and `0092 300 0000000`. Before any comparison, `PhoneNormalizer::normalize()` turns all of them into `+923000000000` (E.164). Without that, a blacklist is easy to bypass by adding a space.

```php
PhoneNormalizer::normalize( '0300-0000000' );   // "+923000000000"
PhoneNormalizer::is_mobile( '021 30000000' );    // false (landline)
PhoneNormalizer::mask( '0300 0000000' );         // "+92 300 ***0000"
```

## Storage

The list is a plain textarea option (`wcop_blacklist`), one number per line, any format, with an optional note after `#`:

```text
0300 0000000  # refused 3 parcels, Nov 2026
+92 311 0000000
```

On save, invalid lines are reported and removed, and the list is rewritten sorted and in local format. A textarea keeps the feature simple: easy to paste from a spreadsheet, easy to review, no extra table. It is fine for a few thousand numbers; beyond that, move it to a custom table with an index on the E.164 column and keep the same `Blacklist` API.

## Adding numbers

- **From the order screen:** the **Fake order** button cancels the order and adds the billing phone with a note like `order #1042 marked fake on 2026-12-16`.
- **By hand** in the settings textarea.
- **Automatically:** the risk engine already adds points per refused order (`FailedOrdersRule`), so a phone with two or three refusals reaches `block_cod` without anyone blacklisting it. Many stores never need the manual list after that.

## Removing numbers

People change numbers, and operators recycle old numbers to new customers. Review the list now and then, and remove numbers on request after checking. Keeping a date in the note makes this easy.

## Sharing lists between stores

Some sellers share refuser lists. Be careful: it is personal data about third parties, errors spread, and a customer has no way to find out why COD disappeared. If you do it, share only normalised phone numbers with a date and a count, get the other store's agreement on removal requests, and see [privacy](09-privacy.md).

Next: [COD fee and limits](07-cod-fee-and-limits.md).
