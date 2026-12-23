# Dhru Fusion Integration

Connect your application to a KAVREQO GSM-powered service provider using the Dhru-compatible API.

## Connection

| Setting | Value |
|---|---|
| API URL | `https://your-gsm-site.example/api/dhru` |
| Method | POST |
| Username | Customer email |
| API Key | Customer API access key |
| Request format | JSON |

Enable API Access in your customer account.

The API accepts XML and Base64 JSON single-order parameters.
Account responses include `AccountInfo` and the legacy `AccoutInfo` field.

## Developer Resources

- [Authentication](kavreqo-api.md#authentication)
- [Supported actions](kavreqo-api.md#supported-actions)
- [Service catalogue](kavreqo-api.md#catalogue)
- [Single orders](kavreqo-api.md#single-order-parameters)
- [Request references](kavreqo-api.md#request-references)
- [Bulk orders](kavreqo-api.md#bulk-order-parameters)
- [Order tracking](kavreqo-api.md#order-consultation)
- [PHP client](../php/KavreqoDhruClient.php)

This endpoint implements Dhru-compatible formats without claiming third-party certification.
