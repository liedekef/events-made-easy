# Mollie gateway

EME talks to Mollie directly via `https://api.mollie.com/v2/` and no longer bundles the `mollie-api-php` SDK.
All of it lives in `mollie-api.php` (loaded from `includes/eme-payments.php`):

- `eme_mollie_request( $method, $path, $params, $api_key )`
  Calls the API with `wp_remote_request` and returns the decoded JSON as an object (`stdClass`).
  `$params` is sent as JSON body for `POST`, as query string for `GET`/`DELETE`.
  Throws an `Exception` (message = Mollie's error message) on transport or API errors.

Example:

    $payment = eme_mollie_request( 'GET', 'payments/' . rawurlencode( $id ), [], $api_key );
    $refund  = eme_mollie_request( 'POST', 'payments/' . rawurlencode( $id ) . '/refunds', [ 'amount' => [ 'currency' => 'EUR', 'value' => '10.00' ] ], $api_key );

## Calls used

| Call | Used for |
|------|----------|
| `POST /v2/payments` | start a payment |
| `GET /v2/payments/{id}` | check payment status / refund eligibility |
| `POST /v2/payments/{id}/refunds` | refund a booking |

Webhook events: Mollie POSTs to the notification URL with `id` in the body. EME then fetches the payment to verify status, amount and currency.

## API version

Mollie's API is versioned via the `v2` path prefix; no additional version header is needed.

## Extensions (e.g. a second Mollie gateway)

Extensions that used the `\Mollie\Api\...` classes must be changed to use `eme_mollie_request()` (see the list of calls).
