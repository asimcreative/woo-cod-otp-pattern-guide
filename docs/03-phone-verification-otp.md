# 3. Phone verification (OTP) flow

An OTP proves one thing: the person at checkout can receive messages on the number they typed. That rules out typos, made-up numbers and someone else's number, which covers most pranks. It does **not** prove they will accept the parcel, which is why OTP sits in the middle of the decision table, not at the end.

## The flow

```mermaid
sequenceDiagram
    actor C as Customer
    participant S as Store (checkout)
    participant O as OtpService
    participant K as Store (transients)
    participant P as Provider (SMS / WhatsApp / log)

    C->>S: Place order (COD)
    S->>S: Risk score says require_otp
    S-->>C: "Verify your mobile number"
    C->>S: Send code (AJAX, nonce)
    S->>O: send(phone, ip)
    O->>K: check cooldown, phone and IP counters
    O->>O: code = random_int digits
    O->>P: send(+92..., "123456 is your code...")
    P-->>O: accepted
    O->>K: save HMAC(phone|code), expiry, attempts=0
    O-->>S: sent, expires in 300 s
    C->>S: Place order again with code
    S->>O: verify(phone, code)
    O->>K: load challenge, compare HMAC (hash_equals)
    O->>K: delete challenge, save "verified" flag (30 min)
    O-->>S: verified
    S->>S: create order, save meta, consume "verified" flag
```

The same flow in plain text:

```text
send(phone, ip)
  normalise phone -> +92XXXXXXXXXX (mobile only)
  if a challenge was sent less than `resend_cooldown` ago   -> COOLDOWN (retry_after)
  if phone or IP reached its sends in this window           -> RATE_LIMITED (retry_after)
  count the send for phone and IP
  code = 6 random digits
  provider->send(phone, message)                            -> PROVIDER_FAILED if refused
  store { hash, sent_at, expires, attempts: 0 }             -> SENT

verify(phone, code)
  no challenge                     -> NOT_FOUND
  now >= expires                   -> EXPIRED (challenge deleted)
  attempts >= max_attempts         -> TOO_MANY_ATTEMPTS
  HMAC matches                     -> VERIFIED (challenge deleted, verified flag set)
  otherwise attempts += 1          -> INVALID_CODE (attempts_left) or TOO_MANY_ATTEMPTS
```

## Security rules, and why

| Rule | Default | Why |
| --- | --- | --- |
| Codes from `random_int()` | 6 digits | `rand()` and `mt_rand()` are predictable. |
| Store only `HMAC-SHA256(phone|code, secret)` | site salt | A leaked database, object cache or backup does not reveal live codes. Binding the phone into the hash means a code is useless for another number. |
| Compare with `hash_equals()` | | Constant-time comparison. |
| Expiry | 300 s | Short enough to limit guessing, long enough for slow SMS delivery. |
| Wrong guesses | 5 | 5 guesses out of 1,000,000 codes. After that the code is locked until it expires. |
| Single use | | The challenge is deleted as soon as it matches. |
| Resend cooldown | 60 s | Stops "Send code" being clicked in a loop. A locked code still waits for the cooldown. |
| Sends per phone per hour | 5 | Caps SMS cost per number and total guesses per hour (5 codes x 5 guesses). |
| Sends per IP per hour | 10 | Stops one visitor sending codes to many numbers ("SMS pumping", where fraudsters earn from premium-rate numbers you pay to message). Pakistani mobile operators often put many users behind one IP (carrier NAT), so do not set this too low. |
| Hashed store keys | | Transient names do not contain phone numbers or IPs. |
| Mobile numbers only | 03XX | Landlines cannot receive SMS; those orders go to manual confirmation. |
| Verified flag lifetime | 30 min | The customer can fix an address error and resubmit without a new code, but the flag is consumed once the order is placed. |

## Where the OTP happens in WooCommerce

The reference plugin checks the code inside `woocommerce_after_checkout_validation`, the same request that places the order, rather than in a separate "verify" AJAX call. That way there is no window where a verified flag exists but the order data changed in between, and no extra endpoint to protect.

Only the **send** step is AJAX (`wp_ajax_nopriv_wcop_send_otp`), protected by a nonce, an empty-cart check and the rate limits above.

The cart and checkout **blocks** use the Store API, where adding an interactive step needs a custom block integration. The reference plugin keeps it simple: in block checkout, any order that would need an OTP is held for manual confirmation instead. See [chapter 10](10-testing.md#blocks-checkout) for how to test both.

## Using OtpService outside WooCommerce

The service has no WordPress dependency:

```php
use AsimSaleem\WooCodOtp\Otp\OtpService;
use AsimSaleem\WooCodOtp\Otp\Provider\LogProvider;
use AsimSaleem\WooCodOtp\Otp\Store\InMemoryStore;
use AsimSaleem\WooCodOtp\Support\SystemClock;

$clock = new SystemClock();
$otp   = new OtpService(
    new InMemoryStore( $clock ),          // Or your Redis / database store.
    new LogProvider(),                    // Or your SMS gateway.
    $clock,
    getenv( 'OTP_SECRET' ),               // At least 16 characters.
    array( 'shop_name' => 'Example Store', 'ttl' => 300 )
);

$sent = $otp->send( '0300 0000000', $_SERVER['REMOTE_ADDR'] );
// Later:
$result = $otp->verify( '0300 0000000', $_POST['code'] );
if ( $result->is_verified() ) { /* ... */ }
```

Next: [OTP providers](04-otp-providers.md).
