# 1. Why fake COD orders happen

With card payments the money arrives before the parcel leaves. With cash on delivery the store pays for everything first: packing, the courier's forward charge, often a return charge, and the days the stock sits in a van instead of on a shelf. Couriers in Pakistan commonly charge for the return leg too, so one refused parcel can cost more than the margin on two good orders.

## Who places them

| Type | What it looks like | Best counter |
| --- | --- | --- |
| **Impulse buyers** | Real person, real address, changes their mind by delivery day. The most common case. | Confirmation call or WhatsApp soon after the order, fast dispatch. |
| **Pranks** | Friend's or random number, joke names, "abc" as the address. | OTP to the phone, address and phone checks. |
| **Serial refusers** | Same phone orders, refuses, orders again elsewhere. | Order history per phone, blacklist. |
| **Competitors and bots** | Many orders in a short time, often high value, sometimes many different phones from one IP. | Repeat-order rule, rate limits, lower COD limit for new customers. |
| **Price testers** | Order to "lock" a sale price, refuse if they find it cheaper. | Confirmation step, partial advance on big orders. |

## What it costs

A rough worked example for a clothing store:

| Item | PKR |
| --- | ---: |
| Forward courier charge | 250 |
| Return charge | 200 |
| Packing | 60 |
| Staff time to process the return | 100 |
| **Cost of one refused parcel** | **610** |

With 1,000 COD orders a month and a 12% refusal rate, that is 120 refusals, about **PKR 73,000 a month** before counting stock that comes back damaged or out of season. Cutting refusals to 6% saves half of that. None of the techniques in this guide are free (an SMS costs money, a call costs staff time), so the point of risk scoring is to spend that effort only on orders that need it.

## What does not work

- **Removing COD.** Conversion drops sharply in markets where most buyers do not use cards.
- **Blocking whole cities or areas.** It punishes good customers and is easy to get wrong.
- **One check for everyone.** Sending an OTP on every order adds cost and friction for the 85-90% of customers who were never a problem.

Next: [the layered approach](02-layered-approach.md).
