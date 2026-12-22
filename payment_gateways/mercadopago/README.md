# Mercado Pago gateway

EME talks to Mercado Pago directly via `https://api.mercadopago.com/` and no longer bundles the `mercadopago/dx-php` SDK.
All of it lives in `mercadopago-api.php` (loaded from `includes/eme-payments.php`):

- `eme_mercadopago_access_token()`
  Returns the configured sandbox token when the `eme_mercadopago_demo` option is enabled, otherwise the live token.
- `eme_mercadopago_request( $method, $path, $params, $access_token )`
  Calls the API with `wp_remote_request` using the `Authorization: Bearer <access_token>` header and returns the decoded JSON as an object (`stdClass`).
  `$params` is sent as JSON body for `POST`/`PUT`/`PATCH`, as query string for `GET`/`DELETE`.
  Throws an `Exception` (message = Mercado Pago's error message) on transport or API errors.

Example:

    $payment = eme_mercadopago_request( 'GET', 'v1/payments/' . rawurlencode( $id ), [], $access_token );
    $refund  = eme_mercadopago_request( 'POST', 'v1/payments/' . rawurlencode( $id ) . '/refunds', [], $access_token );

## Calls used

| Call | Used for |
|------|----------|
| `POST /checkout/preferences` | create a Checkout Pro preference and redirect to `init_point` |
| `GET /v1/payments/search?external_reference={payment_id}` | check approved/pending payments when the customer returns |
| `GET /v1/payments/{id}` | payment webhook notification (re-fetch real status) |
| `GET /merchant_orders/{id}` | merchant order webhook notification (sum approved payments) |
| `POST /v1/payments/{id}/refunds` | refund a booking |

Checkout Pro is used for both live and test payments: EME always redirects to the preference's `init_point`. Mercado Pago's documentation says not to use `sandbox_init_point`; use `init_point` for integration testing too.

The preference uses `external_reference` = EME payment ID, `notification_url`, and `back_urls` (success/failure/pending). `auto_return` is added only when the return URL is HTTPS. The preference ID is stored in `pg_pid` so return handling can verify the payment ID.

## Webhooks

Mercado Pago can send modern JSON webhooks (`{"type":"payment","data":{"id":"..."}}`) or legacy query/IPN parameters (`topic`/`type` and `id`/`data_id`). EME handles both `payment` and `merchant_order` topics, re-fetches the resource from the API, validates `external_reference`, currency and amount (for a merchant order, the sum of approved payments and its `total_amount`), and marks the EME payment paid using the actual Mercado Pago payment ID.

## API version

No additional API version header is needed; preferences use `/checkout/preferences` and payments use the `/v1/` paths above.

## Extensions (e.g. a second Mercado Pago gateway)

Extensions that used the `\MercadoPago\...` classes must be changed to use `eme_mercadopago_request()` and `eme_mercadopago_access_token()` (see the list of calls).
