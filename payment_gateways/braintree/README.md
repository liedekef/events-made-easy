# Braintree gateway

EME talks to Braintree directly (XML REST API, version 6, the one the PHP SDK uses) and no longer bundles the `braintree/braintree_php`
library. The card form uses Braintree's JS SDK with Hosted Fields; Drop-in is deprecated by Braintree and not used anymore.
All server-side code lives in `braintree-api.php`, loaded from `includes/eme-payments.php` when needed.

## Functions

- `eme_braintree_config()`
  Reads the gateway settings (`eme_braintree_env`, `_merchant_id`, `_public_key`, `_private_key`), returns false if they are not complete.
- `eme_braintree_request( $method, $path, $cfg, $xml_root = null, $params = null )`
  Calls the API (`$path` is relative to the merchant, e.g. `/transactions`) and returns the parsed XML as an array, with dashes in element
  names turned into underscores (e.g. `[ 'transaction' => [ 'id' => ..., 'status' => ... ] ]`).
  Like the SDK, HTTP 200/201/400/422 are returned (they hold a result or an `api_error_response`); anything else throws an `Exception`.
- `eme_braintree_error_message( $result )`
  The message of an `api_error_response`, or an empty string.
- `eme_braintree_refund( $transaction_id, $cfg )`
  Voids a transaction that is not settled yet (`authorized`, `submitted_for_settlement`) or refunds a settled one. Returns true/false.
  `eme_refund_booking_braintree()` in `eme-payments.php` is just a wrapper around it, because `eme_refund_booking()` finds the refund function
  of a gateway via `function_exists()`.
- `eme_braintree_hostedfields_available()` / `eme_braintree_hostedfields_selected()`
  The card fields that can be shown and the ones selected in the settings (`eme_braintree_hostedfields`). The card number and expiration date are always shown.

## Calls used

| Call | Used for |
|------|----------|
| `POST /client_token` | client token for the JS SDK (shown form) |
| `POST /transactions` | the sale, with the payment method nonce coming from the form |
| `GET /transactions/{id}` | status, to decide between void and refund |
| `PUT /transactions/{id}/void` | cancel a transaction that is not settled yet |
| `POST /transactions/{id}/refund` | refund a settled transaction |

## Form (Hosted Fields)

`eme_payment_form_braintree()` shows one container per selected field; the JS SDK (`client` and `hosted-fields` components, version
`EME_BRAINTREE_JS_VERSION`) loads in the browser, tokenizes the card on submit and puts the nonce in the form, which is posted to `eme_charge_braintree()`.
Cardholder name and postal code travel inside the nonce, so the server side doesn't need to know about them (AVS uses the postal code).
To upgrade the JS SDK, change the constant at the top of `braintree-api.php` and test a payment in the sandbox.

## Gotchas

- The root element of the client token request is `client_token` (underscore), all the others are dash-case (`transaction`, `payment-method-nonce`, ...).
- The `User-Agent` must not contain "WordPress": the Braintree gateway then answers with a 500 ("Unexpected downstream response").
  EME sends `EventsMadeEasy/<version>`.
- Amounts are decimal strings (`10.50`); for zero-decimal currencies an integer string.
- Transactions are keyed by Braintree's legacy transaction ids, which is what is stored as `pg_pid`.
- Extensions that used the `Braintree\...` classes must be changed to use these functions.
