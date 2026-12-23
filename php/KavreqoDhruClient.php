<?php

declare(strict_types=1);

/*
 * KAVREQO GSM reusable PHP API client.
 *
 * Save privately as client.php.
 * Requires PHP 8.1+ with the cURL extension.
 * No request is executed automatically.
 *
 * Keep credentials in a protected server configuration.
 */

final class KavreqoDhruClient
{
    public function __construct(
        private string $username,
        private string $apiKey,
        private string $url
    ) {
        $parts = parse_url($this->url);

        if (!is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['fragment'])) {
            throw new InvalidArgumentException('HTTPS API URL required.');
        }

        if (trim($this->username) === '' || $this->apiKey === '') {
            throw new InvalidArgumentException('API credentials required.');
        }
    }

    public function call(
        string $action,
        ?string $parameters = null,
        ?string $requestId = null
    ): array {
        $fields = [
            'username' => $this->username,
            'apiaccesskey' => $this->apiKey,
            'requestformat' => 'JSON',
            'action' => $action,
        ];

        if ($parameters !== null) {
            $fields['parameters'] = $parameters;
        }

        if ($requestId !== null) {
            $fields['requestid'] = $requestId;
        }

        $ch = curl_init($this->url);

        if ($ch === false) {
            throw new RuntimeException('Cannot initialize API client.');
        }

        try {
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($fields),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);

            $body = curl_exec($ch);
            $http = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

            if ($body === false) {
                throw new RuntimeException(
                    'API connection failed. Paid request outcome may be uncertain.'
                );
            }

            if ($http !== 200) {
                throw new RuntimeException('API HTTP status: '.$http);
            }

            $result = json_decode(
                $body, true, 512, JSON_THROW_ON_ERROR
            );

            if (!is_array($result)) {
                throw new RuntimeException('Invalid API response.');
            }

            // Caller must inspect SUCCESS / ERROR and each bulk item.
            return $result;

        } finally {
            curl_close($ch);
        }
    }

    public function accountInfo(): array
    {
        return $this->call('accountinfo');
    }

    public function catalogue(string $type = 'imei'): array
    {
        $action = match ($type) {
            'imei' => 'imeiservicelist',
            'server' => 'serverservicelist',
            'remote' => 'remoteservicelist',
            'file' => 'fileservicelist',
            default => throw new InvalidArgumentException('Invalid service type.'),
        };

        return $this->call($action);
    }

    private static function encodeFields(array $fields): string
    {
        return base64_encode(json_encode(
            (object) $fields,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));
    }

    private function orderParameters(
        int $serviceId,
        string $identifier,
        int $quantity,
        array $customFields
    ): string {
        if ($serviceId < 1 || $quantity < 1 || $quantity > 10000) {
            throw new InvalidArgumentException('Invalid service or quantity.');
        }

        $custom = self::encodeFields($customFields);

        if ('base64' === 'base64') {
            $fields = [
                'ID' => $serviceId,
                'Qnt' => $quantity,
                'customfield' => $custom,
            ];

            if ($identifier !== '') {
                $fields['IMEI'] = $identifier;
            }

            return base64_encode(json_encode(
                $fields,
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ));
        }

        $xml = '<PARAMETERS><ID>'.$serviceId.'</ID>'
            .'<QNT>'.$quantity.'</QNT>';

        if ($identifier !== '') {
            $xml .= '<IMEI>'.htmlspecialchars(
                $identifier,
                ENT_XML1 | ENT_QUOTES,
                'UTF-8'
            ).'</IMEI>';
        }

        return $xml.'<CUSTOMFIELD>'.$custom
            .'</CUSTOMFIELD></PARAMETERS>';
    }

    // Paid action. Call only when a customer confirms an order.
    public function placeImeiOrder(
        int $serviceId,
        string $identifier,
        array $customFields = [],
        int $quantity = 1,
        ?string $requestId = null
    ): array {
        return $this->call(
            'placeimeiorder',
            $this->orderParameters(
                $serviceId, $identifier, $quantity, $customFields
            ),
            $requestId
        );
    }

    // Paid action for supported Server and Remote services.
    public function placeServerOrder(
        int $serviceId,
        array $customFields = [],
        int $quantity = 1,
        string $identifier = '',
        ?string $requestId = null
    ): array {
        return $this->call(
            'placeserverorder',
            $this->orderParameters(
                $serviceId, $identifier, $quantity, $customFields
            ),
            $requestId
        );
    }

    public static function bulkItem(
        int $serviceId,
        array $customFields = [],
        int $quantity = 1,
        string $identifier = ''
    ): array {
        if ($serviceId < 1 || $quantity < 1 || $quantity > 10000) {
            throw new InvalidArgumentException('Invalid service or quantity.');
        }

        $item = [
            'ID' => $serviceId,
            'QNT' => $quantity,
            'CUSTOMFIELD' => self::encodeFields($customFields),
        ];

        if ($identifier !== '') {
            $item['IMEI'] = $identifier;
        }

        return $item;
    }

    private static function encodeBulk(array $items): string
    {
        if (count($items) < 1 || count($items) > 20) {
            throw new InvalidArgumentException('Use 1 to 20 items.');
        }

        foreach (array_keys($items) as $reference) {
            if (!preg_match(
                '/\A[1-9][0-9]{0,17}\z/D',
                (string) $reference
            )) {
                throw new InvalidArgumentException('Invalid external reference.');
            }
        }

        $json = json_encode(
            (object) $items,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        if (strlen($json) > 262144) {
            throw new InvalidArgumentException('Bulk payload too large.');
        }

        return base64_encode($json);
    }

    // Paid action. Each item can be charged separately.
    public function placeBulkOrder(array $items): array
    {
        return $this->call(
            'placebulkorder',
            self::encodeBulk($items)
        );
    }

    public function getOrder(
        int $orderId,
        string $action = 'getimeiorder'
    ): array {
        if ($orderId < 1 || !in_array($action, [
            'getimeiorder',
            'getserverorder',
            'getremoteorder',
            'getfileorder',
        ], true)) {
            throw new InvalidArgumentException('Invalid order request.');
        }

        return $this->call(
            $action,
            '<PARAMETERS><ID>'.$orderId.'</ID></PARAMETERS>'
        );
    }

    public function getBulkOrders(array $references): array
    {
        $items = [];

        foreach ($references as $externalId => $orderId) {
            if (!preg_match('/\A[1-9][0-9]{0,18}\z/D', (string)$orderId)) {
                throw new InvalidArgumentException('Invalid order ID.');
            }

            $items[$externalId] = ['ID' => (string)$orderId];
        }

        return $this->call(
            'getimeiorderbulk',
            self::encodeBulk($items)
        );
    }
}

/*
 * READ-ONLY EXAMPLE (uncomment to use):
 *
 * $api = new KavreqoDhruClient(
 *     (string) getenv('KQ_API_USERNAME'),
 *     (string) getenv('KQ_API_KEY'),
 *     (string) getenv('KQ_API_URL')
 * );
 *
 * $account = $api->accountInfo();
 * $catalogue = $api->catalogue();
 * $order = $api->getOrder(1002);
 * $orders = $api->getBulkOrders([201 => 1001, 202 => 1002]);
 *
 * PAID METHODS:
 * placeImeiOrder()
 * placeServerOrder()
 * placeBulkOrder()
 *
 * Call paid methods only after checkout confirmation.
 * Do not automatically retry an uncertain paid submission.
 */
