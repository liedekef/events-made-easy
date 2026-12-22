# SumUp gateway

EME talks to SumUp directly via `https://api.sumup.com/` and no longer bundles the `sumup-php` SDK.
All of it lives in `sumup-api.php` (loaded from `includes/eme-payments.php`):

- `eme_sumup_request( $method, $path, $params, $api_key )`
  Calls the API with `wp_remote_request` using the `Authorization: Bearer <api_key>` header and returns the decoded JSON as an object (`stdClass`), or as an array for list endpoints.
  `$params` is sent as JSON body for `POST`/`PUT`/`PATCH`, as query string for `GET`/`DELETE`.
  Throws an `Exception` (message = SumUp's error message) on transport or API errors.

Example:

    $checkout = eme_sumup_request( 'GET', 'v0.1/checkouts/' . rawurlencode( $id ), [], $api_key );
    $checkout = eme_sumup_request( 'POST', 'v0.1/checkouts', [ 'checkout_reference' => (string) $payment_id, 'amount' => 12.50, 'currency' => 'EUR', 'merchant_code' => $merchant_code ], $api_key );

## Calls used

| Call | Used for |
|------|----------|
| `GET /v0.1/checkouts?checkout_reference={payment_id}` | reuse an existing checkout for the payment |
| `POST /v0.1/checkouts` | create a checkout for the payment form |
| `GET /v0.1/checkouts/{id}` | verify status when the customer returns and when the webhook arrives |

Webhook: SumUp POSTs JSON such as `{"event_type":"CHECKOUT_STATUS_CHANGED","id":"<checkout id>"}`. EME never trusts the notification payload; it re-fetches the checkout, checks `status` (`PAID`), currency and amount, then marks the payment paid.

The payment form mounts the SumUp card widget (`https://gateway.sumup.com/gateway/ecom/card/v2/sdk.js`) with the checkout ID; the widget redirects the customer using the checkout's `redirect_url`/`return_url`.

## API version

SumUp's checkout API used here is path-versioned (`v0.1`); no separate version header is needed.

## Extensions (e.g. a second SumUp gateway)

Extensions that used the `\Sumup\...` SDK classes must be changed to use `eme_sumup_request()` (see the list of calls).
