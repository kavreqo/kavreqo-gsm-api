# KAVREQO GSM API

Official developer resources for KAVREQO GSM Software.

KAVREQO GSM is a self-hosted GSM service management platform.

## Documentation

- [KAVREQO Client API](docs/kavreqo-api.md)
- [GSMTheme Integration](docs/kavreqo-api.md)
- [Dhru Fusion Integration](docs/dhru-api.md)

## PHP Modules

- [KAVREQO GSM Client](php/KavreqoGsmClient.php)
- [Dhru-compatible Client](php/KavreqoDhruClient.php)

Requirements: PHP 8.1+ and cURL.

## API Endpoints

| Protocol | URL |
|---|---|
| KAVREQO | /api/kavreqo |
| GSMTheme Base URL | /public |
| GSMTheme Endpoint | /public/api/index.php |
| Dhru Fusion | /api/dhru |

Use the domain of your own GSM service provider.

## Quick Start

```php
require 'php/KavreqoGsmClient.php';

$api = new KavreqoGsmClient(
    getenv('KQ_API_USERNAME'),
    getenv('KQ_API_KEY'),
    getenv('KQ_API_URL')
);

print_r($api->accountInfo());
```

## Features

- Account information
- Service catalogues
- IMEI orders
- Supported Server and Remote orders
- Bulk orders
- Order tracking

Available actions depend on the operator's configuration.

## Security

Use HTTPS and keep your API credentials confidential.
Never automatically repeat an uncertain paid submission.

## Contact

support@kavreqo.online

Copyright 2026 KAVREQO GSM.
