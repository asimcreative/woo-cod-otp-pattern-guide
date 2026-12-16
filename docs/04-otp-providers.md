# 4. OTP providers: one interface, any gateway

Pakistani stores use many SMS gateways, telecom bulk SMS accounts, WhatsApp Business API partners and even voice-call OTP. They change often, mostly because of price. The plugin therefore never talks to a gateway directly. It talks to one small interface:

```php
interface OtpProviderInterface {
    public function id();                          // "my-sms-gateway"
    public function send( $phone_e164, $message ); // true when accepted
}
```

A provider only **delivers**. It never creates, stores or checks codes, so changing gateway cannot weaken the rules in [chapter 3](03-phone-verification-otp.md).

## Built-in providers

| Provider | Use | Behaviour |
| --- | --- | --- |
| `NullProvider` | Default | Refuses every message. Orders that need an OTP are held for confirmation instead. Safe on any store. |
| `LogProvider` | Local and staging sites | Writes the message to **WooCommerce > Status > Logs** (source `wcop-otp`), or to `error_log()` outside WooCommerce. Codes are masked to their last 2 digits (`****56`). To see full codes on a local site, add `define( 'WCOP_OTP_LOG_FULL_CODE', true );` to `wp-config.php`; this only works with WooCommerce logs, never with `error_log()`. **Never use on a live store.** |

## Writing your own provider

A typical HTTP SMS gateway, written as a small plugin or in your theme's `functions.php`. The URL and field names are placeholders; use your gateway's documentation.

```php
use AsimSaleem\WooCodOtp\Otp\Provider\OtpProviderInterface;

final class Example_Sms_Provider implements OtpProviderInterface {

    public function id() {
        return 'example-sms';
    }

    public function send( $phone_e164, $message ) {
        $response = wp_remote_post(
            'https://sms.example.com/api/send',
            array(
                'timeout' => 10,
                'headers' => array( 'Authorization' => 'Bearer ' . EXAMPLE_SMS_API_KEY ),
                'body'    => array(
                    'to'      => ltrim( $phone_e164, '+' ), // Many local gateways want 92XXXXXXXXXX.
                    'message' => $message,
                    'mask'    => 'EXAMPLE',                 // Your approved sender ID.
                ),
            )
        );
        if ( is_wp_error( $response ) ) {
            return false;
        }
        $code = wp_remote_retrieve_response_code( $response );
        return $code >= 200 && $code < 300;
    }
}

add_filter( 'wcop_otp_provider', static function () {
    return new Example_Sms_Provider();
} );
```

Tips:

- **Keep keys out of the database and the repository.** Define them in `wp-config.php` (`define( 'EXAMPLE_SMS_API_KEY', '...' );`) or read them from an environment variable.
- **Return `false` on any failure.** The checkout then falls back to manual confirmation and tells the customer so.
- **Use a short timeout.** The customer is waiting on the "Send code" button.
- **Never log the message** in a production provider; it contains the code.
- **Sender ID / mask.** Pakistani operators require an approved sender ID for branded SMS; unbranded messages often arrive from a random number and get ignored.
- **WhatsApp delivery.** WhatsApp Business API providers require an approved "authentication" message template. The provider receives the full message text; extract the code with `preg_match( '/\d{4,10}/', $message, $m )` if the template only takes the code as a parameter.

## Testing a provider

Providers are easy to test without a network: wrap the HTTP call in a callable you can replace, or test against `LogProvider` first and switch the filter once the checkout flow works. The repository's `tests/Unit/Otp/OtpServiceTest.php` uses `LogProvider` with a closure to capture messages.

Next: [order confirmation](05-order-confirmation.md).
