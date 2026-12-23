KAVREQO GSM CLIENT API
======================

KAVREQO API URL:
https://your-gsm-site.example/api/kavreqo

GSMTheme base URL:
https://your-gsm-site.example/public

GSMTheme technical POST endpoint:
https://your-gsm-site.example/public/api/index.php

Dhru Fusion API URL:
https://your-gsm-site.example/api/dhru

For GSMTheme setup, enter the base URL ending in /public when
the connector automatically appends /api/index.php.

When integrating an independent HTTP client, use the full
technical POST endpoint.

On another KAVREQO installation, use the API URLs displayed
in that installation's API Access page.


AUTHENTICATION
==============

Method: POST
Content-Type: application/x-www-form-urlencoded
Response format: JSON

Required POST fields:

username       Customer account email
apiaccesskey   Customer API access key
requestformat  JSON
action         API action

Enable API Access in My Account > API Access.

Keep API credentials on your server. Never expose the key in public
JavaScript, website HTML, application logs or customer-facing pages.
Use HTTPS. Disabling API Access blocks requests using the key.
Regenerating the key invalidates the previous key.


SUPPORTED ACTIONS
=================

accountinfo       Account information and wallet balance

imeiservicelist   GSMTheme-compatible combined service catalogue
serverservicelist Server service catalogue
remoteservicelist Remote service catalogue
fileservicelist   File service catalogue, when available

placeimeiorder    Create an IMEI order
placeserverorder  Create a supported Server or Remote order
placebulkorder    Create multiple supported orders

getimeiorder      Read an existing order
getserverorder    Read a Server, Remote or File order
getremoteorder    Read a Remote order
getfileorder      Read a File order
getimeiorderbulk  Read multiple existing orders

File order creation is not enabled.
Supplier protocol availability depends on the linked service.
Unverified order submission protocols are rejected where applicable.


CATALOGUE
=========

Catalogue responses contain SUCCESS[0].LIST.

Each group includes GROUPNAME, GROUPTYPE and SERVICES.
SERVICEID is the local public service ID.
CREDIT is the selling price for the authenticated customer's tier.

Use the returned ID, identifier requirements, custom fields,
quantity rules and account-specific price.

Do not use hardcoded supplier IDs or purchase prices.
Service availability and prices can change before checkout.
The server validates and calculates the actual order amount.


SINGLE ORDER PARAMETERS
=======================

For XML requests, send the following as the parameters field:

```xml
<PARAMETERS>
  <ID>SERVICE_ID</ID>
  <QNT>1</QNT>
  <IMEI>YOUR_AUTHORIZED_DEVICE_IDENTIFIER</IMEI>
  <CUSTOMFIELD>BASE64_JSON_CUSTOM_FIELDS</CUSTOMFIELD>
</PARAMETERS>
```

CUSTOMFIELD is Base64-encoded JSON containing field labels and values.
Use an empty JSON object or array when no custom fields are required.

For Server and Remote orders, omit IMEI when the service does not
require a primary identifier.

The API also accepts Base64-encoded JSON single-order parameters:

```json
{
  "ID": 123,
  "Qnt": 1,
  "IMEI": "YOUR_AUTHORIZED_DEVICE_IDENTIFIER",
  "customfield": "e30="
}
```

Qnt/QNT and customfield/CUSTOMFIELD are supported.
Do not send both aliases for the same field.

Use the service's actual identifier format and custom field names.


REQUEST REFERENCES
==================

Single orders optionally accept a top-level requestid or HTTP
Idempotency-Key header.

If you provide a reference, it must contain 1-100 characters from:

A-Z a-z 0-9 . _ : -

Reusing that reference with the same order returns the existing order.
Reusing it with different order parameters is rejected.

Without a request reference, every valid submission is a new order.
It may create another paid order, even with identical parameters.

Do not automatically retry an unreferenced paid order after a network
failure. If the outcome is uncertain, check the existing order first.


BULK ORDER PARAMETERS
=====================

For placebulkorder, Base64-encode a JSON object keyed by your own
positive numeric order references.

Example JSON before Base64 encoding:

```json
{
  "101": {
    "ID": 123,
    "QNT": 1,
    "IMEI": "YOUR_AUTHORIZED_DEVICE_IDENTIFIER",
    "CUSTOMFIELD": "e30="
  },
  "102": {
    "ID": 456,
    "QNT": 1,
    "CUSTOMFIELD": "e30="
  }
}
```

Use actual service IDs obtained from the catalogue.

Each item is validated and charged independently.
A lot may contain successful and rejected items.
The maximum is 20 items and 256 KiB of decoded JSON per request.

Return values are indexed by the supplied external references:

SUCCESS["101"].status
SUCCESS["101"].REFERENCEID
SUCCESS["101"].MESSAGE

A successful item has status "success" and a real REFERENCEID.
A failed item has status "error" and an explanatory message.

Reuse the same external reference for a retry of an accepted order.
Use a new reference for a genuinely new order.


ORDER CONSULTATION
==================

For getimeiorder, getserverorder, getremoteorder or getfileorder:

```xml
<PARAMETERS><ID>ORDER_ID</ID></PARAMETERS>
```

Use the REFERENCEID returned at order creation.

For getimeiorderbulk, Base64-encode a JSON object:

```json
{
  "201": {"ID": 1002},
  "202": {"ID": 1003}
}
```

Replace example IDs with your own order references.

Only the authenticated customer's own orders are accessible.

Status codes:

0  Waiting Action
1  In Process
3  Rejected
4  Success

The CODE field contains the service result when the order is successful.
Never execute or trust result content as application code.


RESPONSES AND PAYMENTS
======================

JSON uses SUCCESS or ERROR envelopes.
HTTP 200 alone does not indicate order success.
Inspect the response envelope and individual bulk item status.

A successful placement means that the order has been registered.
It does not mean that the supplier has already completed the service.

Orders require sufficient wallet funds and valid service parameters.
The order amount is calculated on the server, not supplied by the
customer's application.

The PHP examples included in API Access define reusable methods.
Including or directly executing the example file does not place
an order or transmit credentials.

API compatibility is based on KAVREQO's implemented formats.
This is not an official certification of third-party software.
