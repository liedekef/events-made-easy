# Fondy gateway

EME talks to Fondy (Cloudipsp) directly via `https://api.fondy.eu/api/` and no longer bundles the `cloudipsp/php-sdk-v2` library.
All of it lives in `fondy-api.php`, loaded from `includes/eme-payments.php` when needed.

## Functions

- `eme_fondy_request( $path, $params, $merchant_id, $secret_key )`
  Adds the merchant id and the signature, posts `{"request": {...}}` as JSON and returns the `response` part as an array.
  Throws an `Exception` (message = Fondy's error message) on transport errors, a non-200 HTTP status or a failure response.
- `eme_fondy_signature( $params, $secret_key )`
  `sha1` of the secret and all non-empty values, sorted by key and separated by `|` (lowercase hex).
- `eme_fondy_verify_signature( $data, $secret_key )`
  Verifies the `signature` of a callback or an API response (`hash_equals`; `signature`, `response_signature_string` and `encodedData` are left out of the calculation).
- `eme_fondy_refund( $order_id, $merchant_id, $secret_key )`
  Fully reverses an approved order: looks up the order to get its amount and currency, then calls `reverse`. Returns true/false.
  `eme_refund_booking_fondy()` in `eme-payments.php` is just a wrapper around it, because `eme_refund_booking()` finds the refund function of a gateway via `function_exists()`.

## Calls used

| Call | Used for |
|------|----------|
| `POST checkout/url/` | start a payment, returns the `checkout_url` the customer is redirected to |
| `POST status/order_id/` | check the order status when the customer returns |
| `POST reverse/order_id/` | refund |

## Callback

Fondy posts the result to `server_callback_url` (JSON, or a form post). `eme_notification_fondy()` rejects the call with a 400 unless the
signature is valid and the `merchant_id` is ours; only then an `approved` order is marked as paid (after checking amount and currency).

## Notes

- Amounts are in minor units (cents) and must be integers; `eme_charge_fondy()` rounds the price with `(int) round()`.
- The order id is `ep-<payment id>`; it is also what is stored as the payment's `pg_pid`.
- No `User-Agent` is set, so WordPress' default one is sent. Braintree's gateway rejects user agents containing "WordPress"; if Fondy ever
  answers with an unexplained error, setting an explicit one in `eme_fondy_request()` is the first thing to try.
- Extensions that used the `\Cloudipsp\...` classes must be changed to use these functions.
