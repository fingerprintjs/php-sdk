---
'@fingerprint/php-sdk': patch
---

**webhooks**: Reject empty secrets in `WebhookVerifier::isValidWebhookSignature` instead of verifying signatures against an HMAC computed with an empty key.
