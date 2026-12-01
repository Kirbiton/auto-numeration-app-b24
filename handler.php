<?php
const HANDLER_SECRET = 'b3faf5b59faee6b97dced60141d976d0984dab72496639c2';
const APP_TOKEN_OPTION = 'auto_numeration_application_token';
const ALLOWED_DOMAINS = [];
const LOG_DIR = __DIR__ . '/logs';
const LOG_FILE = LOG_DIR . '/handler.log';
const LOG_MAX_BYTES = 5 * 1024 * 1024;

const INT_FIELD_NAME = 'INTEGER_AUTO_NUMERATION';
const STRING_FIELD_NAME = 'STRING_AUTO_NUMERATION';
const CONFIG_FIELD_NAME = 'CONFIG_AUTO_NUMERATION';

const STANDARD_EVENTS = [
    'ONCRMDEALADD' => ['entityTypeId' => 2, 'fieldName' =>  "UF_CRM_" . INT_FIELD_NAME],
    'ONCRMLEADADD' => ['entityTypeId' => 1, 'fieldName' => "UF_CRM_" . INT_FIELD_NAME],
    'ONCRMCONTACTADD' => ['entityTypeId' => 3, 'fieldName' => "UF_CRM_" . INT_FIELD_NAME],
    'ONCRMCOMPANYADD' => ['entityTypeId' => 4, 'fieldName' => "UF_CRM_" . INT_FIELD_NAME],
];

const NUMERIC_FIELD_TYPES = ['integer', 'double'];
$requestId = substr(bin2hex(random_bytes(4)), 0, 8);
$startedAt = microtime(true);
header('Content-Type: application/json; charset=utf-8');

function maskToken(string $value): string
{
    if ($value === '') {
        return '(empty)';
    }
    return substr($value, 0, 4) . '...' . substr($value, -4) . ' (len ' . strlen($value) . ')';
}

function logMessage(string $level, string $message, array $context = []): void
{
    global $requestId;

    if (!is_dir(LOG_DIR)) {
        @mkdir(LOG_DIR, 0750, true);
    }

    if (is_file(LOG_FILE) && filesize(LOG_FILE) > LOG_MAX_BYTES) {
        @rename(LOG_FILE, LOG_FILE . '.1');
    }

    $line = date('Y-m-d H:i:s') . ' [' . $requestId . '] ' . str_pad($level, 5) . ' ' . $message;
    if ($context) {
        $line .= ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    @file_put_contents(LOG_FILE, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function respond(int $status, array $body): void
{
    global $startedAt;

    logMessage($status >= 400 ? 'WARN' : 'INFO', 'Ответ ' . $status, [
        'body' => $body,
        'durationMs' => (int) round((microtime(true) - $startedAt) * 1000),
    ]);

    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);

    exit;
}

function restCall(string $endpoint, string $method, string $accessToken, array $params = []): array
{
    $url = rtrim($endpoint, '/') . '/' . $method . '.json';
    $loggedParams = $params;
    $params['auth'] = $accessToken;

    logMessage('DEBUG', 'REST -> ' . $method, ['params' => $loggedParams]);

    $callStartedAt = microtime(true);
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($params),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $durationMs = (int) round((microtime(true) - $callStartedAt) * 1000);

    if ($raw === false) {
        logMessage('ERROR', 'REST <- ' . $method . ': ошибка соединения', [
            'curlError' => $curlError,
            'durationMs' => $durationMs,
        ]);

        throw new RuntimeException('Ошибка соединения с Bitrix24: ' . $curlError);
    }

    $json = json_decode($raw, true);
    if (!is_array($json)) {
        logMessage('ERROR', 'REST <- ' . $method . ': некорректный JSON', [
            'httpCode' => $httpCode,
            'raw' => substr($raw, 0, 500),
            'durationMs' => $durationMs,
        ]);

        throw new RuntimeException('Bitrix24 вернул некорректный JSON');
    }

    if ($httpCode >= 400 || isset($json['error'])) {
        $error = (string) ($json['error'] ?? ('HTTP ' . $httpCode));
        $description = (string) ($json['error_description'] ?? '');
        logMessage('ERROR', 'REST <- ' . $method . ': ' . $error, [
            'httpCode' => $httpCode,
            'description' => $description,
            'durationMs' => $durationMs,
        ]);

        throw new RuntimeException($error . ': ' . $description);
    }

    logMessage('DEBUG', 'REST <- ' . $method . ': OK', [
        'httpCode' => $httpCode,
        'durationMs' => $durationMs,
        'total' => $json['total'] ?? null,
    ]);

    return $json;
}

function getResult(array $response)
{
    return $response['result'] ?? null;
}

function isAllowedEndpoint(string $endpoint, string $domain): bool
{
    if (strpos($endpoint, 'https://') !== 0 || !filter_var($endpoint, FILTER_VALIDATE_URL)) {
        return false;
    }

    $host = strtolower((string) parse_url($endpoint, PHP_URL_HOST));

    if ($domain !== '' && $host !== strtolower($domain)) {
        return false;
    }

    if (ALLOWED_DOMAINS && !in_array($host, ALLOWED_DOMAINS, true)) {
        return false;
    }

    return true;
}

function formatDateTemplate(?string $format, DateTimeInterface $date): string
{
    $values = [
        'd' => $date->format('d'),
        'm' => $date->format('m'),
        'M' => $date->format('F'),
        'Y' => $date->format('Y'),
    ];

    // Названия месяцев на русском языке
    $months = [
        1 => 'января',
        2 => 'февраля',
        3 => 'марта',
        4 => 'апреля',
        5 => 'мая',
        6 => 'июня',
        7 => 'июля',
        8 => 'августа',
        9 => 'сентября',
        10 => 'октября',
        11 => 'ноября',
        12 => 'декабря',
    ];

    $values['M'] = $months[(int) $date->format('n')];

    if (!$format) {
        return $date->format('d.m.Y');
    }

    return preg_replace_callback(
        '/[dmMY]/',
        static fn(array $matches): string => $values[$matches[0]],
        $format
    );
}

$rawBody = (string) file_get_contents('php://input');

logMessage('INFO', 'Запрос', [
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
    'userAgent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    'contentType' => $_SERVER['CONTENT_TYPE'] ?? '',
    'bodyLength' => strlen($rawBody),
    'hasKey' => isset($_GET['key']),
]);

$providedSecret = (string) ($_GET['key'] ?? '');

if ($providedSecret === '' || !hash_equals(HANDLER_SECRET, $providedSecret)) {
    logMessage('WARN', 'Неверный или отсутствующий key');
    respond(403, ['ok' => false, 'error' => 'Forbidden']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    logMessage('WARN', 'Запрос не POST - это не событие Bitrix24');
    respond(405, ['ok' => false, 'error' => 'Method not allowed']);
}

$eventData = json_decode($rawBody, true);
$bodyFormat = 'json';

if (!is_array($eventData)) {
    $eventData = $_POST;
    $bodyFormat = 'form';
}

if (!is_array($eventData) || empty($eventData['event'])) {
    logMessage('WARN', 'В теле нет поля event', [
        'bodyFormat' => $bodyFormat,
        'keys' => is_array($eventData) ? array_keys($eventData) : null,
    ]);

    respond(400, ['ok' => false, 'error' => 'Invalid event']);
}

$eventName = strtoupper((string) $eventData['event']);
$fields = $eventData['data']['FIELDS'] ?? [];
$itemId = (int) ($fields['ID'] ?? 0);
$auth = $eventData['auth'] ?? [];
$accessToken = (string) ($auth['access_token'] ?? '');
$applicationToken = (string) ($auth['application_token'] ?? '');
$endpoint = (string) ($auth['client_endpoint'] ?? '');
$domain = (string) ($auth['domain'] ?? '');

logMessage('INFO', 'Событие ' . $eventName, [
    'bodyFormat' => $bodyFormat,
    'eventHandlerId' => $eventData['event_handler_id'] ?? null,
    'ts' => $eventData['ts'] ?? null,
    'fields' => $fields,
    'domain' => $domain,
    'memberId' => $auth['member_id'] ?? null,
    'userId' => $auth['user_id'] ?? null,
    'endpoint' => $endpoint,
    'accessToken' => maskToken($accessToken),
    'applicationToken' => maskToken($applicationToken),
]);

if ($accessToken === '' || $applicationToken === '' || $endpoint === '') {
    logMessage('WARN', 'В событии отсутствуют необходимые данные авторизации');
    respond(401, ['ok' => false, 'error' => 'Event authorization data is missing']);
}

if (!isAllowedEndpoint($endpoint, $domain)) {
    logMessage('WARN', 'client_endpoint не прошёл проверку', [
        'endpoint' => $endpoint,
        'domain' => $domain,
        'allowedDomains' => ALLOWED_DOMAINS,
    ]);

    respond(403, ['ok' => false, 'error' => 'Endpoint is not allowed']);
}

if (!ALLOWED_DOMAINS) {
    logMessage('WARN', 'Список ALLOWED_DOMAINS пуст - домен портала не ограничен', ['domain' => $domain]);
}

try {
    if ($eventName === 'ONAPPINSTALL' || $eventName === 'ONAPPUPDATE') {
        restCall($endpoint, 'app.option.set', $accessToken, [
            'options' => [APP_TOKEN_OPTION => $applicationToken],
        ]);

        logMessage('INFO', 'application_token сохранён по событию ' . $eventName);

        respond(200, ['ok' => true, 'message' => 'Application token saved']);
    }

    $storedToken = getResult(restCall($endpoint, 'app.option.get', $accessToken, [
        'option' => APP_TOKEN_OPTION,
    ]));

    if (!is_string($storedToken) || $storedToken === '') {
        logMessage('INFO', 'application_token ещё не сохранён - сохраняем при первом событии', [
            'applicationToken' => maskToken($applicationToken),
        ]);

        restCall($endpoint, 'app.option.set', $accessToken, [
            'options' => [APP_TOKEN_OPTION => $applicationToken],
        ]);
    } elseif (!hash_equals($storedToken, $applicationToken)) {
        logMessage('WARN', 'application_token не совпадает с сохранённым', [
            'stored' => maskToken($storedToken),
            'received' => maskToken($applicationToken),
        ]);

        respond(403, ['ok' => false, 'error' => 'Invalid application token']);
    } else {
        logMessage('DEBUG', 'application_token совпадает');
    }

    if ($itemId <= 0) {
        logMessage('WARN', 'В событии нет ID элемента');
        respond(200, ['ok' => true, 'message' => 'No item ID']);
    }

    $entityTypeId = 0;
    $fieldName = '';
    $configId = 0;

    if (isset(STANDARD_EVENTS[$eventName])) {
        $entityTypeId = STANDARD_EVENTS[$eventName]['entityTypeId'];
        $fieldName = STANDARD_EVENTS[$eventName]['fieldName'];
        logMessage('INFO', 'Стандартная сущность', [
            'entityTypeId' => $entityTypeId,
            'fieldName' => $fieldName,
            'itemId' => $itemId,
        ]);
    } elseif ($eventName === 'ONCRMDYNAMICITEMADD') {
        $entityTypeId = (int) ($fields['ENTITY_TYPE_ID'] ?? 0);

        if ($entityTypeId <= 0) {
            logMessage('WARN', 'В событии смарт-процесса нет ENTITY_TYPE_ID');
            respond(200, ['ok' => true, 'message' => 'No entity type ID']);
        }

        $configId = 0;

        try {
            $typeResult = getResult(restCall($endpoint, 'crm.type.getByEntityTypeId', $accessToken, [
                'entityTypeId' => $entityTypeId,
            ]));

            if (is_array($typeResult) && (int) ($typeResult['type']['entityTypeId'] ?? 0) === $entityTypeId) {
                $configId = (int) ($typeResult['type']['id'] ?? 0);
            }
        } catch (Throwable $e) {
            logMessage('WARN', 'crm.type.getByEntityTypeId не сработал', ['error' => $e->getMessage()]);
        }

        if ($configId <= 0) {
            logMessage('DEBUG', 'crm.type.get не дал конфигурацию - ищем через crm.type.list');
            $typesResult = getResult(restCall($endpoint, 'crm.type.list', $accessToken, [
                'filter' => ['entityTypeId' => $entityTypeId],
            ]));

            foreach ((is_array($typesResult) ? ($typesResult['types'] ?? []) : []) as $type) {
                if ((int) ($type['entityTypeId'] ?? 0) === $entityTypeId) {
                    $configId = (int) ($type['id'] ?? 0);
                    break;
                }
            }
        }

        if ($configId <= 0) {
            logMessage('WARN', 'Смарт-процесс не найден', ['entityTypeId' => $entityTypeId]);
            respond(200, ['ok' => true, 'message' => 'Smart process not found']);
        }

        $fieldName = 'UF_CRM_' . $configId . '_' . INT_FIELD_NAME;

        logMessage('INFO', 'Смарт-процесс', [
            'entityTypeId' => $entityTypeId,
            'configId' => $configId,
            'fieldName' => $fieldName,
            'itemId' => $itemId,
        ]);

        $configResult = getResult(restCall($endpoint, 'userfieldconfig.list', $accessToken, [
            'moduleId' => 'crm',
            'filter' => ['entityId' => 'CRM_' . $configId],
        ]));
        $configFields = is_array($configResult) ? ($configResult['fields'] ?? []) : [];
        $foundType = null;

        foreach ($configFields as $configField) {
            if (($configField['fieldName'] ?? '') === $fieldName) {
                $foundType = strtolower((string) ($configField['userTypeId'] ?? ''));
                break;
            }
        }

        if ($foundType === null) {
            logMessage('INFO', 'Поле у смарт-процесса не создано - пропускаем', ['fieldName' => $fieldName]);
            respond(200, ['ok' => true, 'message' => 'Field is not configured']);
        }

        if (!in_array($foundType, NUMERIC_FIELD_TYPES, true)) {
            logMessage('WARN', 'Поле есть, но тип не числовой', [
                'fieldName' => $fieldName,
                'userTypeId' => $foundType,
            ]);
            respond(200, ['ok' => true, 'message' => 'Field type is not numeric']);
        }
    } else {
        logMessage('INFO', 'Событие не обрабатывается', ['event' => $eventName]);
        respond(200, ['ok' => true, 'message' => 'Event ignored']);
    }

    function toCamelCaseUf(string $fieldName): string
    {
        if (preg_match('/^UF_CRM_(\d+)_(.+)$/i', $fieldName, $matches)) {
            return 'ufCrm' . $matches[1] . '_' . $matches[2];
        }

        if (strtoupper($fieldName) === "UF_CRM_" . INT_FIELD_NAME) {
            return 'ufCrmIntegerAutoNumeration';
        }

        return $fieldName;
    }

    function toCamelCaseUfTogether(string $fieldName): string
    {
        if (preg_match('/^UF_CRM_(\d+)_(.+)$/i', $fieldName, $matches)) {
            return 'ufCrm' . $matches[1] . '_' . $matches[2];
        }

        if (strtoupper($fieldName) === "UF_CRM_" . INT_FIELD_NAME) {
            return 'ufCrmIntegerAutoNumeration';
        }

        return $fieldName;
    }

    $camelFieldName = toCamelCaseUf($fieldName);
    logMessage('DEBUG', 'Наше поля вида Camel', [$fieldName => $camelFieldName]);
    // 'id', $camelFieldName, $fieldName, 'UF_CRM_32_INTEGER_AUTO_NUMERATION'
    $listResult = getResult(restCall($endpoint, 'crm.item.list', $accessToken, [
        'entityTypeId' => $entityTypeId,
        'select' => ['*'],
        'filter' => [
            '<id' => $itemId,
            '!=' . $camelFieldName => '',
            '!=' . $fieldName => '',
        ],
        'order' => ['id' => 'DESC'],
        'useOriginalUfNames' => 'Y',
        'start' => 0,
    ]));
    $items = is_array($listResult) ? ($listResult['items'] ?? []) : [];

    $candidateIds = array_map(function ($item) {
        return (int) ($item['id'] ?? $item['ID'] ?? 0);
    }, $items);

    $numerationValues = array_map(
        function ($item) use ($camelFieldName, $fieldName) {
            return $item[$camelFieldName] ?? $item[$fieldName] ?? 0;
        },
        $items
    );

    logMessage('DEBUG', 'Кандидаты в предшественники', [
        'count' => count($items),
        'firstIds' => array_slice($candidateIds, 0, 5),
        'firstNumerations' => array_slice($numerationValues, 0, 5),
        'firstItemKeys' => $items ? array_keys($items[0]) : [],
    ]);

    $previousId = $candidateIds[0] ?? 0;
    $previousFieldValue = $numerationValues[0] ?? 0;

    if (!$items) {
        logMessage('INFO', 'Предшественника нет - начинаем нумерацию');
    } else {
        logMessage('INFO', 'Найден предшественник', [
            'entityTypeId' => $entityTypeId,
            'itemId' => $itemId,
            'previousId' => $previousId,
            'previousFieldValue' => $previousFieldValue,
        ]);
    }

    $previousFieldValue += 1;

    // INTEGER_AUTO_NUMERATION выше обновляется существующей логикой — её не меняем.
    // После этого формируем строковое значение: текст до + номер + текст после.
    if ($entityTypeId <= 4) {
        $stringFieldName = 'UF_CRM_' . STRING_FIELD_NAME;
        $stringCamelName = 'ufCrmStringAutoNumeration';
        $configField = 'UF_CRM_' . CONFIG_FIELD_NAME;
        $configCamel = 'ufCrmConfigAutoNumeration';
    } else {
        $stringFieldName = 'UF_CRM_' . $configId . '_' . STRING_FIELD_NAME;
        $stringCamelName = 'ufCrm' . $configId . '_' . STRING_FIELD_NAME;
        $configField = 'UF_CRM_' . $configId . '_' . CONFIG_FIELD_NAME;
        $configCamel = 'ufCrm' . $configId . '_' . CONFIG_FIELD_NAME;
    }

    // restCall($endpoint, 'crm.item.update', $accessToken, [
    //     'entityTypeId' => $entityTypeId,
    //     'id' => $itemId,
    //     'fields' => [$fieldName => $previousFieldValue],
    //     'useOriginalUfNames' => 'Y',
    // ]);

    // logMessage('INFO', 'Поле записано', [
    //     'entityTypeId' => $entityTypeId,
    //     'itemId' => $itemId,
    //     'fieldName' => $fieldName,
    //     'previousId' => $previousId,
    // ]);

    $itemResult = getResult(restCall($endpoint, 'crm.item.get', $accessToken, [
        'entityTypeId' => $entityTypeId,
        'id' => $itemId,
        'useOriginalUfNames' => 'Y',
    ]));
    $itemData = is_array($itemResult) ? ($itemResult['item'] ?? $itemResult) : [];

    $readUfValue = static function (array $item, string $originalName, string $camelName): string {
        foreach ([$originalName, strtoupper($originalName), $camelName] as $key) {
            if (array_key_exists($key, $item) && $item[$key] !== null) {
                return (string) $item[$key];
            }
        }
        return '';
    };


    // $beforeText = $readUfValue($itemData, $textBeforeField, $beforeCamel);
    // $afterText = $readUfValue($itemData, $textAfterField, $afterCamel);

    $configText = $readUfValue($itemData, $configField, $configCamel);
    $configJson = json_decode($configText, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new \RuntimeException(
            'Ошибка JSON: ' . json_last_error_msg()
        );
    }

    $previousStringValue = $readUfValue($itemData, $stringFieldName, $stringCamelName);
    $NoOverwriteNumber = ($configJson['NoOverwriteNumber'] ?? 'N') === 'Y';
    $continueInternalNumbering = ($configJson['continueInternalNumbering'] ?? 'N') === 'Y';
    $newDateNumeration = $configJson['newDateNumeration'] ?? 'none';

    logMessage('INFO', 'Данные', [
        'previousStringValue' => $previousStringValue,
        'NoOverwriteNumber' => $NoOverwriteNumber,
        'continueInternalNumbering' => $continueInternalNumbering,
    ]);

    if(!$NoOverwriteNumber || ($NoOverwriteNumber && ($previousStringValue === '' || $previousStringValue === null))){

        logMessage('INFO', 'Действие', [
            'action' => "Перезаписываем",
        ]);

        $stringValue = $configJson['fullText'] ?? '';
        $minNumber = (int) ($configJson['minNumber'] ?? 1);

        $numberString = (string) $previousFieldValue;
        $numberLength = strlen($numberString);
        if ($numberLength < $minNumber) {
            $numberString = str_pad($numberString, $minNumber, '0', STR_PAD_LEFT);
        }

        $date = new DateTime();

        $stringValue = preg_replace_callback(
            '/\{\{ДАТА(?:~([^}]*))?\}\}/u',
            static function (array $matches) use ($date): string {
                return formatDateTemplate($matches[1] ?? '', $date);
            },
            $stringValue
        );

        $stringValue = str_replace(
            '{{НОМЕР}}',
            $numberString,
            $stringValue
        );
        restCall($endpoint, 'crm.item.update', $accessToken, [
            'entityTypeId' => $entityTypeId,
            'id' => $itemId,
            'fields' => [
                $stringFieldName => $stringValue,
                $fieldName => $previousFieldValue
            ],
            'useOriginalUfNames' => 'Y',
        ]);

        logMessage('INFO', 'Строковое поле записи сформировано', [
            'entityTypeId' => $entityTypeId,
            'itemId' => $itemId,
            'fieldName' => $stringFieldName,
            'number' => $previousFieldValue,
            'value' => $stringValue,
        ]);
    }else if($NoOverwriteNumber && ($previousStringValue !== '' && $previousStringValue !== null) && $continueInternalNumbering){

        logMessage('INFO', 'Действие', [
            'action' => "Не перезаписываем, но продолжаем нумеровать",
        ]);

        restCall($endpoint, 'crm.item.update', $accessToken, [
            'entityTypeId' => $entityTypeId,
            'id' => $itemId,
            'fields' => [
                $fieldName => $previousFieldValue
            ],
            'useOriginalUfNames' => 'Y',
        ]);

        logMessage('INFO', 'Строковое поле записи сформировано', [
            'entityTypeId' => $entityTypeId,
            'itemId' => $itemId,
            'fieldName' => $stringFieldName,
            'number' => $previousFieldValue,
        ]);

    } else{
        logMessage('INFO', 'Действие', [
            'action' => "Не перезаписываем и не продолжаем нумеровать",
        ]);
    }




    respond(200, [
        'ok' => true,
        'entityTypeId' => $entityTypeId,
        'itemId' => $itemId,
        'previousId' => $previousId,
    ]);
} catch (Throwable $e) {
    logMessage('ERROR', 'Исключение: ' . $e->getMessage(), [
        'class' => get_class($e),
        'file' => basename($e->getFile()) . ':' . $e->getLine(),
    ]);

    respond(500, ['ok' => false, 'error' => $e->getMessage()]);
}
