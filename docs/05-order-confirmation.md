# 5. Order confirmation by call or WhatsApp

A short confirmation message soon after the order is the single most effective step against refusals, because most refusals are impulse buyers who changed their mind, not fraudsters. It costs staff time, so the reference plugin only asks for it when the risk score reaches `require_confirmation` (or when an OTP was needed but could not be sent).

## The flow

```mermaid
sequenceDiagram
    actor C as Customer
    participant W as WooCommerce
    actor A as Staff

    C->>W: Place COD order (score 50-79)
    W->>W: status = Awaiting confirmation (no stock reduced yet)
    W-->>A: "New order" email
    A->>W: Open order, click "WhatsApp"
    A-->>C: Prefilled message: order, items, total, "reply YES"
    alt Customer replies YES
        A->>W: Click "Confirmed"
        W->>W: status = Processing (stock reduced, packing starts)
        W-->>C: "Processing order" email
    else Customer says no, or no reply in 24 h
        A->>W: Cancel the order
    else Obviously fake
        A->>W: Click "Fake order"
        W->>W: status = Cancelled, phone added to blacklist
    end
```

## The "Awaiting confirmation" status

`wc-awaiting-confirm` is registered through `woocommerce_register_shop_order_post_statuses` and `wc_order_statuses`, which work with both High-Performance Order Storage and the legacy posts table.

- COD orders that need confirmation get it through the `woocommerce_cod_process_payment_order_status` filter, instead of Processing.
- WooCommerce reduces stock on Processing / On hold / Completed, so **stock is not reserved** while an order waits. For fast-selling items, confirm quickly or move the order to On hold.
- WooCommerce does not send the admin "New order" email for custom statuses; the plugin sends it on `pending -> awaiting-confirm`.
- The customer gets no email while the order waits. When staff confirm it, the plugin sends WooCommerce's "Processing order" email on `awaiting-confirm -> processing`; WooCommerce itself sends that email only for orders that come from Pending payment, On hold, Failed or Cancelled.
- Customers can still cancel from My Account.

## WhatsApp click-to-chat, no API needed

The order screen's **COD check** box has a **WhatsApp** button that opens:

```text
https://wa.me/923000000000?text=Assalam%20o%20Alaikum%20Ayesha%2C%20thank%20you%20for%20your%20order%20%231042...
```

`wa.me` links open WhatsApp (app or web) with the message ready to send, from the staff member's own account. There is no WhatsApp Business API, no template approval and no cost per message. The trade-off is that a person has to press Send, which is fine for a confirmation step that a person handles anyway.

The default message, in English and Roman Urdu:

```text
Assalam o Alaikum {name}, thank you for your order #{order} from {shop}.
Total: {total} (cash on delivery)
Items: {items}
Please reply YES to confirm or NO to cancel. Shukriya!
```

Placeholders: `{name}`, `{order}`, `{total}`, `{items}`, `{city}`, `{shop}`. Change the text under **WooCommerce > Settings > COD protection**. Code: `src/Confirmation/ConfirmationLink.php`.

A **Call** button (`tel:+92...`) sits next to it for customers who do not use WhatsApp, and works from a phone or a softphone on desktop.

## Call script

A short script keeps calls under a minute and sounds less like an interrogation:

> Assalam o Alaikum, main *Example Store* se baat kar raha/rahi hoon. Aap ne aaj *lawn suit* ka order kiya tha, total *Rs 4,350*, cash on delivery. Bas confirm karna tha ke address *Gulshan-e-Iqbal Block 5* sahi hai aur aap parcel receive kar lenge? Delivery 2 se 3 din mein hogi. Shukriya!

What to check on the call: the customer remembers ordering, the address is complete (house number, street, nearby landmark), and someone will be there to pay.

## Doing better than manual

When volume grows, the same pattern scales without changing the risk engine:

- **WhatsApp Business API** with an approved "order confirmation" template and quick-reply buttons (Confirm / Cancel) that call a webhook which moves the order. This has a per-conversation cost.
- **IVR call** ("press 1 to confirm") through a voice provider.
- **Courier confirmation**: some couriers offer a confirmation call as a paid add-on.

In every case the webhook should only move orders that are in `awaiting-confirm`, and should verify the provider's signature.

Next: [phone blacklist](06-blacklist.md).
