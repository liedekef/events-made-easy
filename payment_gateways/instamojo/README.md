# Instamojo gateway

EME talks to the Instamojo v1.1 API directly and no longer bundles the `instamojo/instamojo-php` SDK.
All of it lives in `instamojo-api.php` (loaded from `includes/eme-payments.php`):

- `eme_instamojo_request( $method, $path, $params, $api_key, $auth_token, $mode = 'production' )`
  Calls the API with `wp_remote_request` using the `X-Api-Key` and `X-Auth-Token` headers and returns the decoded JSON as an object (`stdClass`).
  Uses `https://www.instamojo.com/api/1.1/` for production and `https://test.instamojo.com/api/1.1/` when the `eme_instamojo_env` option contains `sandbox`.
  `$params` is sent form-urlencoded for `POST`/`PUT`/`PATCH`, as query string for `GET`/`DELETE`.
  Throws an `Exception` (message = Instamojo's error message) on transport errors, HTTP errors, or responses with `success === false`.

Example:

    $payment = eme_instamojo_request( 'GET', 'payment-requests/' . rawurlencode( $request_id ) . '/' . rawurlencode( $payment_id ) . '/', [], $api_key, $auth_token, $mode );
    $refund  = eme_instamojo_request( 'POST', 'refunds/', [ 'payment_id' => $payment_id, 'type' => 'QFL', 'body' => 'Booking refunded' ], $api_key, $auth_token, $mode );

## Calls used

| Call | Used for |
|------|----------|
| `POST /payment-requests/` | start a payment; returns `payment_request.id` and `payment_request.longurl` |
| `GET /payment-requests/{request_id}/{payment_id}/` | check payment status when the customer returns |
| `POST /refunds/` | refund a booking |

The payment request ID is stored in `pg_pid` after creation so completion can check the return URL before the webhook has fired. Once paid, `pg_pid` is updated to the actual Instamojo payment ID, which is what refunds use.

## Webhook

Instamojo POSTs fields including `payment_request_id`, `payment_id`, `status`, `amount` and `mac`. EME validates the MAC (`sha1` HMAC over the values sorted by key and joined with `|`, excluding `mac`, using the configured salt and a constant-time comparison), ignores notifications that are not `status=Credit`, looks up the EME payment by the stored payment request ID, verifies amount/currency, and marks it paid with the actual Instamojo payment ID.

Note: the v1.1 status response nests the payment under `payment_request.payment`; the client also accepts a top-level `payment` object for compatibility.

## API version

Instamojo's API used here is the legacy v1.1 API, selected via the `/api/1.1/` path prefix; no separate version header is needed.

## Extensions (e.g. a second Instamojo gateway)

Extensions that used the `Instamojo\Instamojo` class must be changed to use `eme_instamojo_request()` (see the list of calls).
