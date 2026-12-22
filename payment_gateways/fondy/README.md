# Fondy gateway

EME talks to Fondy's API directly and no longer bundles `cloudipsp/php-sdk-v2`.
The implementation lives in `fondy-api.php`:

- `eme_fondy_request()` calls `https://api.fondy.eu/api/` with JSON and Fondy's v1 signature.
- `eme_fondy_checkout()` creates a hosted checkout.
- `eme_fondy_status()` reads an order status.
- `eme_fondy_reverse()` reverses/refunds an order.
- `eme_fondy_callback_data()` validates callback signatures and returns approved callback fields.

Used endpoints:

| Call | Purpose |
|------|---------|
| `POST /api/checkout/url/` | create checkout |
| `POST /api/status/order_id/` | verify return and refund status |
| `POST /api/reverse/order_id/` | refund booking |
