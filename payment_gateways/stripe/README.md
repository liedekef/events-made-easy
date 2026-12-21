# Stripe gateway

EME talks to Stripe directly via `https://api.stripe.com/v1/` and no longer bundles the `stripe-php` SDK.
All of it lives in `stripe-api.php` (loaded from `includes/eme-payments.php`):

- `eme_stripe_request( $method, $path, $params, $api_key )`
  Calls the API with `wp_remote_request` and returns the decoded JSON as an object (`stdClass`).
  Throws an `Exception` (message = Stripe's error message) on transport or API errors.
  `$params` is sent form-encoded (bracket notation, booleans as `true`/`false`) as Stripe expects; for `GET`/`DELETE` it goes in the query string.
- `eme_stripe_verify_signature( $payload, $sig_header, $secret, $tolerance = 300 )`
  Verifies the `Stripe-Signature` webhook header (HMAC-SHA256 over `<timestamp>.<payload>`, constant-time compare, timestamp tolerance). Returns false if the secret is empty.

Example:

    $session = eme_stripe_request( 'GET', 'checkout/sessions/' . rawurlencode( $id ), [], $api_key );
    $refund  = eme_stripe_request( 'POST', 'refunds', [ 'payment_intent' => $pi_id ], $api_key );

## API version

Every request sends `Stripe-Version: EME_STRIPE_API_VERSION` (defined in `stripe-api.php`), so responses don't depend on the
default API version of the merchant's Stripe account. The same version is set as `api_version` when EME creates its webhook
endpoint, so webhook payloads match too (webhook endpoints created earlier keep the version they were created with).

To upgrade: check the Stripe changelog for the fields EME reads (`payment_status`, `client_reference_id`, `payment_intent`,
`amount_total`, `currency`, `status`, `url`, `id`, `secret`), change the constant, and do a test-mode checkout, refund and webhook.

## Calls used

| Call | Used for |
|------|----------|
| `POST /checkout/sessions` | start a payment |
| `GET /checkout/sessions/{id}` | check the result when the customer returns |
| `GET /payment_intents/{id}` | payment status (`succeeded` / `processing`) |
| `POST /refunds` | refund a booking |
| `GET/POST/DELETE /webhook_endpoints` | (re)create the EME webhook endpoint and get its signing secret |

Webhook events handled: `checkout.session.completed`, `checkout.session.async_payment_succeeded`.

## Extensions (e.g. a second Stripe gateway)

Extensions that used the `\Stripe\...` classes must be changed to use the two functions above (see the list of calls).
`init.php` is kept as an empty file only so that an old `require_once` of it doesn't fatal.
