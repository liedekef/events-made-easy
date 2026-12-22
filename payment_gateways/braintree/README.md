# Braintree gateway

EME talks to Braintree directly and no longer bundles `braintree/braintree_php`.
The implementation lives in `braintree-api.php`:

- `eme_braintree_client_token()` generates a Drop-in authorization.
- `eme_braintree_sale()` submits a payment nonce.
- `eme_braintree_find()` reads a transaction.
- `eme_braintree_void()` voids an authorization.
- `eme_braintree_refund()` refunds a settled transaction.

Requests use Braintree's XML API with HTTP Basic authentication and API version `6`.
