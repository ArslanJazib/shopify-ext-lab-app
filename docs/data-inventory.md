# Data inventory

Every table or field that holds personal data, and the GDPR handler that covers it.

| Table | Field | Personal data | Why it's stored | customers/redact | shop/redact |
|---|---|---|---|---|---|
| `webhook_events` | `payload` (encrypted) | Yes. Order and customer webhooks carry names, emails, phone numbers, addresses and IP addresses. | The webhook log and retries: a job reads the stored payload, never one passed through the queue. | Every payload that mentions the customer (their ID on a customer object, or their email) is replaced with a redaction marker. The redact request's own payload is replaced too. The log rows stay. | All rows deleted. |
| `webhook_events` | `result`, `error` | No. Results hold IDs, counts and status values only. | Shown on the webhook log screen. | Not needed | All rows deleted. |
| `order_activities` | none | No names, emails or addresses by design. Order ID, order name, total, currency and statuses only. | The dashboard's "received today" count and order statistics. | Rows for the orders in `orders_to_redact` are deleted, so the orders can't be linked back to the customer. | All rows deleted. |
| `quote_requests` | `name`, `email`, `message`, `customer_id` | Yes. Whatever the customer typed in the storefront quote form, plus their customer ID if they were logged in. | The merchant needs it to answer the request. | Rows matching the customer's ID or email are deleted. | All rows deleted. |
| `exports` + CSV files (`storage/app/exports/{shop}/`) | `file_path` | No. The product CSV holds product and variant data only. | The product CSV download. | Not needed | Deleted on uninstall already (CleanUpUninstalledShop). Deleted again here. |
| `users` (shops) | `name` (shop domain), `email` | The shop's domain and the store owner's email, set by the package. The access tokens are secrets, not personal data. | Authentication and API calls. | Not needed | The shop row is deleted, which cascades to its charges. |
| `sessions` | `ip_address`, `user_agent` | Yes, for the merchant using the app. | Laravel's database session driver. | Not needed | Expire on their own after `SESSION_LIFETIME`. |

## Never stored
- Customer names, emails, phone numbers and addresses outside the encrypted webhook payloads and `quote_requests`. Customer pages and order pages load them live from the API every time.
- Customer data from `customers/update`: the job records only that the event arrived.
- Draft order and fulfillment data: it is written straight to Shopify and never kept.

## customers/data_request
The job collects the IDs of webhook events that mention the customer, the order activity rows for `orders_requested`, and the IDs of the customer's quote requests. It stores that list in the event's `result`, which the merchant can see in the webhook log. The data itself is not copied anywhere and is never logged.

## Logs
Webhook payloads are never logged. Log entries carry topic, shop, event ID and delivery ID only.
