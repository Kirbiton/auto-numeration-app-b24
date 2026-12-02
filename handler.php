<?php

/**
 * ПЕРЕМЕННЫЕ И КОНСТАНТЫ
 */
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
$portalLogFile = null;
header('Content-Type: application/json; charset=utf-8');

/**
 * ФУНКЦИИ
 */

function maskToken(string $value): string
{
    if ($value === '') {
        return '(empty)';
    }
    return substr($value, 0, 4) . '...' . substr($value, -4) . ' (len ' . strlen($value) . ')';
}

function setPortalLog(string $portalId): void
{
    global $portalLogFile;

    if ($portalId === '') return;

    $portalDir = LOG_DIR . '/' . hash('sha256', $portalId);

    if (!is_dir($portalDir) && !@mkdir($portalDir, 0750, true) && !is_dir($portalDir)) {
        error_log('Не удалось создать директорию логов: ' . $portalDir);
        return;
    }

    $portalLogFile = $portalDir . '/handler.log';
}

function logMessage(string $level, string $message, array $context = []): void
{
    global $requestId, $portalLogFile;

    $logFile = $portalLogFile ?: LOG_FILE;
    $logDir = dirname($logFile);

    if (!is_dir($logDir) && !@mkdir($logDir, 0750, true) && !is_dir($logDir)) {
        error_log('Не удалось создать директорию логов: ' . $logDir);
        return;
    }

    if (is_file($logFile) && filesize($logFile) > LOG_MAX_BYTES) {
        @rename($logFile, $logFile . '.1');
    }

    $line = date('Y-m-d H:i:s') . ' [' . $requestId . '] ' . str_pad($level, 5) . ' ' . $message;

    if ($context) {
        $line .= ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    @file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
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
$memberId = (string) ($auth['member_id'] ?? '');
$portalId = $memberId !== '' ? $memberId : $domain;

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

        setPortalLog($portalId);
        logMessage('INFO', 'Портал зарегистрирован для логирования', ['domain' => $domain]);

        respond(200, ['ok' => true, 'message' => 'Application token saved']);
    }

    $storedToken = getResult(restCall($endpoint, 'app.option.get', $accessToken, [
        'option' => APP_TOKEN_OPTION,
    ]));
    setPortalLog($portalId);
    logMessage('INFO', 'Портал идентифицирован', ['domain' => $domain]);

    if (!is_string($storedToken) || $storedToken === '') {

        restCall($endpoint, 'app.option.set', $accessToken, [
            'options' => [APP_TOKEN_OPTION => $applicationToken],
        ]);
    } elseif (!hash_equals($storedToken, $applicationToken)) {
        logMessage('WARN', 'application_token не совпадает с сохранённым', [
            'stored' => maskToken($storedToken),
            'received' => maskToken($applicationToken),
        ]);

        respond(403, ['ok' => false, 'error' => 'Invalid application token']);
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
        respond(200, ['ok' => true, 'message' => 'Event ignored']);
    }

    function toCamelCaseUf(string $fieldName): string
    {
        if (preg_match('/^UF_CRM_(\d+)_(.+)$/i', $fieldName, $matches)) {
            $parts = array_map('strtolower', explode('_', $matches[2]));
            return 'ufCrm' . $matches[1] . implode('', array_map('ucfirst', $parts));
        }

        if (strtoupper($fieldName) === 'UF_CRM_' . INT_FIELD_NAME) {
            return 'ufCrmIntegerAutoNumeration';
        }

        return $fieldName;
    }

    $camelFieldName = toCamelCaseUf($fieldName);

    $readNumerationValue = static function (array $item) use ($fieldName, $camelFieldName): ?int {
        foreach ([$fieldName, strtoupper($fieldName), $camelFieldName] as $key) {
            if (array_key_exists($key, $item) && $item[$key] !== null && $item[$key] !== '' && is_numeric($item[$key])) {
                return (int) $item[$key];
            }
        }
        return null;
    };

    $previousItem = null;
    $previousFieldValue = 0;
    $previousCreatedTime = null;
    $start = 0;
    $itemsScanned = 0;

    do {
        $listResponse = restCall($endpoint, 'crm.item.list', $accessToken, [
            'entityTypeId' => $entityTypeId,
            'select' => ['*'],
            'filter' => ['<id' => $itemId],
            'order' => ['id' => 'DESC'],
            'useOriginalUfNames' => 'Y',
            'start' => $start,
        ]);

        $listResult = getResult($listResponse);
        $items = is_array($listResult) ? ($listResult['items'] ?? []) : [];

        foreach ($items as $item) {
            $itemsScanned++;
            $value = $readNumerationValue($item);

            if ($value !== null) {
                $previousItem = $item;
                $previousFieldValue = $value;
                $previousCreatedTime = $item['createdTime'] ?? $item['DATE_CREATE'] ?? $item['dateCreate'] ?? null;
                break;
            }
        }

        $next = $listResponse['next'] ?? ($listResult['next'] ?? null);

        if ($previousItem !== null || $next === null) {
            break;
        }

        $start = (int) $next;
    } while (true);

    $previousId = (int) ($previousItem['id'] ?? $previousItem['ID'] ?? 0);

    $previousFieldValue += 1;

    $currentDate = new DateTime();
    $previousCreatedDate = $previousCreatedTime ? new DateTime($previousCreatedTime) : null;

    if ($entityTypeId <= 4) {
        $stringFieldName = 'UF_CRM_' . STRING_FIELD_NAME;
        $stringCamelName = 'ufCrmStringAutoNumeration';
        $configField = 'UF_CRM_' . CONFIG_FIELD_NAME;
        $configCamel = 'ufCrmConfigAutoNumeration';
    } else {
        $stringFieldName = 'UF_CRM_' . $configId . '_' . STRING_FIELD_NAME;
        $stringCamelName = 'ufCrm' . $configId . 'StringAutoNumeration';
        $configField = 'UF_CRM_' . $configId . '_' . CONFIG_FIELD_NAME;
        $configCamel = 'ufCrm' . $configId . 'ConfigAutoNumeration';
    }

    $itemResult = getResult(restCall($endpoint, 'crm.item.get', $accessToken, [
        'entityTypeId' => $entityTypeId,
        'id' => $itemId,
    ]));
    $itemData = is_array($itemResult) ? ($itemResult['item'] ?? $itemResult) : [];

    $fieldsResult = getResult(restCall($endpoint, 'crm.item.fields', $accessToken, ['entityTypeId' => $entityTypeId,]));
    $fieldsInfo = $fieldsResult['fields'] ?? [];


    $entityIdMap = [1 => 'CRM_LEAD', 2 => 'CRM_DEAL', 3 => 'CRM_CONTACT', 4 => 'CRM_COMPANY'];
    $userFieldEntityId = $entityIdMap[$entityTypeId] ?? 'CRM_' . $entityTypeId;

    $enumCache = [];
    $userCache = [];
    $crmCache = [];

    $crmEntityTypeMap = [
        1 => ['method' => 'crm.lead.get', 'titleField' => 'TITLE'],
        2 => ['method' => 'crm.deal.get', 'titleField' => 'TITLE'],
        3 => ['method' => 'crm.contact.get', 'titleField' => 'NAME'],
        4 => ['method' => 'crm.company.get', 'titleField' => 'TITLE'],
    ];

    $getCrmEntityTitle = static function (int $entityTypeId, string $id) use ($endpoint, $accessToken, $crmEntityTypeMap) {
        if (isset($crmEntityTypeMap[$entityTypeId])) {
            $config = $crmEntityTypeMap[$entityTypeId];
            $result = getResult(restCall($endpoint, $config['method'], $accessToken, ['id' => $id]));
            if ($entityTypeId === 3) return trim(($result['NAME'] ?? '') . ' ' . ($result['LAST_NAME'] ?? ''));
            return $result[$config['titleField']] ?? '';
        }

        $result = getResult(restCall($endpoint, 'crm.item.get', $accessToken, ['entityTypeId' => $entityTypeId, 'id' => $id]));
        return $result['item']['title'] ?? $result['title'] ?? '';
    };

    $getCrmEntityTypeId = static function (string $entityKey): int {
        $map = [
            'L' => 1,
            'LEAD' => 1,
            'D' => 2,
            'DEAL' => 2,
            'C' => 3,
            'CONTACT' => 3,
            'CO' => 4,
            'COMPANY' => 4,
            'I' => 5,
            'INVOICE' => 5,
            'Q' => 7,
            'QUOTE' => 7,
            'RQ' => 8,
            'REQUISITE' => 8,
            'O' => 14,
            'ORDER' => 14,
            'SI' => 31,
            'SMART_INVOICE' => 31,
            'DO' => 36,
            'SMART_DOCUMENT' => 36,
            'SBD' => 39,
            'SMART_B2E_DOC' => 39,
        ];
        $entityKey = strtoupper($entityKey);
        if (isset($map[$entityKey])) return $map[$entityKey];
        if (preg_match('/^DYNAMIC_(\d+)$/', $entityKey, $matches)) return (int) $matches[1];
        return 0;
    };

    $resolveFieldValue = static function ($value, string $type, string $fieldId, array $fieldInfo) use ($endpoint, $accessToken, &$enumCache, &$userCache, &$crmCache, $getCrmEntityTitle, $getCrmEntityTypeId) {
        if ($value === null || $value === '') return $value;

        $isArray = is_array($value);
        $values = $isArray ? $value : [$value];
        $resolved = [];

        foreach ($values as $item) {
            if ($item === null || $item === '' || $item === 0 || $item === '0') {
                $resolved[] = '';
                continue;
            }

            $id = (string) $item;
            $resultValue = $item;

            if ($type === 'date' || $type === 'datetime') {
                try {
                    $resultValue = (new DateTime($id))->format($type === 'date' ? 'Y.m.d' : 'Y.m.d H:i:s');
                } catch (Throwable $e) {
                    $resultValue = $item;
                }
            } elseif ($type === 'enumeration') {
                if (!isset($enumCache[$fieldId])) {
                    $enumCache[$fieldId] = [];
                    foreach (($fieldInfo['items'] ?? []) as $enumItem) {
                        $enumId = (string) ($enumItem['ID'] ?? $enumItem['id'] ?? '');
                        $enumValue = $enumItem['VALUE'] ?? $enumItem['value'] ?? null;
                        if ($enumId !== '' && $enumValue !== null) $enumCache[$fieldId][$enumId] = $enumValue;
                    }
                }

                $resultValue = $enumCache[$fieldId][$id] ?? $item;
            } elseif ($type === 'user') {
                if (!array_key_exists($id, $userCache)) {
                    $userResult = getResult(restCall($endpoint, 'user.get', $accessToken, ['filter' => ['ID' => $id]]));
                    $user = $userResult[0] ?? $userResult;
                    $userCache[$id] = trim(implode(' ', array_filter([$user['NAME'] ?? '', $user['LAST_NAME'] ?? '', $user['SECOND_NAME'] ?? ''])));
                }

                $resultValue = $userCache[$id] !== '' ? $userCache[$id] : $item;
            } elseif ($type === 'crm_entity') {
                $entityTypeId = (int) ($fieldInfo['settings']['parentEntityTypeId'] ?? 0);
                $cacheKey = 'crm:' . $entityTypeId . ':' . $id;

                if ($entityTypeId > 0) {
                    if (!array_key_exists($cacheKey, $crmCache)) $crmCache[$cacheKey] = $getCrmEntityTitle($entityTypeId, $id);
                    $resultValue = $crmCache[$cacheKey] !== '' ? $crmCache[$cacheKey] : $item;
                }
            } elseif ($type === 'crm') {
                $entityKey = '';
                $entityId = $id;

                if (preg_match('/^(T([0-9a-f]+)|([A-Z]+))_(\d+)$/i', $id, $matches)) {
                    if (!empty($matches[2])) {
                        $entityTypeId = hexdec($matches[2]);
                    } else {
                        $entityTypeId = $getCrmEntityTypeId(strtoupper($matches[3]));
                    }
                    $entityId = $matches[4];
                } else {
                    $allowedTypes = array_keys(array_filter($fieldInfo['settings'] ?? [], static fn($setting) => $setting === 'Y' || $setting === true || $setting === 1));
                    $entityTypeId = count($allowedTypes) === 1 ? $getCrmEntityTypeId($allowedTypes[0]) : 0;
                }

                if ($entityTypeId > 0) {
                    $cacheKey = 'crm:' . $entityTypeId . ':' . $entityId;

                    if (!array_key_exists($cacheKey, $crmCache)) {
                        $crmCache[$cacheKey] = $getCrmEntityTitle($entityTypeId, $entityId);
                    }

                    $resultValue = $crmCache[$cacheKey] !== '' ? $crmCache[$cacheKey] : $item;
                }
            } elseif (in_array($type, ['crm_deal', 'crm_lead', 'crm_contact', 'crm_company'], true)) {
                $methodMap = [
                    'crm_deal' => ['crm.deal.get', 'TITLE'],
                    'crm_lead' => ['crm.lead.get', 'TITLE'],
                    'crm_contact' => ['crm.contact.get', 'NAME'],
                    'crm_company' => ['crm.company.get', 'TITLE']
                ];

                [$method, $titleField] = $methodMap[$type];
                $cacheKey = $type . ':' . $id;

                if (!array_key_exists($cacheKey, $crmCache)) {
                    $crmResult = getResult(restCall($endpoint, $method, $accessToken, ['id' => $id]));

                    if ($type === 'crm_contact') {
                        $crmCache[$cacheKey] = trim(($crmResult['NAME'] ?? '') . ' ' . ($crmResult['LAST_NAME'] ?? ''));
                    } else {
                        $crmCache[$cacheKey] = $crmResult[$titleField] ?? '';
                    }
                }

                $resultValue = $crmCache[$cacheKey] !== '' ? $crmCache[$cacheKey] : $item;
            }

            $resolved[] = $resultValue;
        }

        return $isArray ? $resolved : ($resolved[0] ?? null);
    };


    $itemFields = [];
    $resolvedFieldValues = [];

    foreach ($fieldsInfo as $fieldId => $fieldInfo) {
        $type = strtolower($fieldInfo['type'] ?? $fieldInfo['userTypeId'] ?? '');
        $value = $itemData[$fieldId] ?? null;

        $value = $resolveFieldValue($value, $type, $fieldId, $fieldInfo);

        $itemFields[] = [
            'id' => $fieldId,
            'name' => $fieldInfo['title'] ?? $fieldInfo['formLabel'] ?? $fieldId,
            'type' => $type,
            'value' => $value
        ];

        $resolvedFieldValues[$fieldId] = $value;
    }

    $readUfValue = static function (array $item, string $originalName, string $camelName): string {
        foreach ([$originalName, strtoupper($originalName), $camelName] as $key) {
            if (array_key_exists($key, $item) && $item[$key] !== null) {
                return (string) $item[$key];
            }
        }
        return '';
    };

    $configText = $readUfValue($itemData, $configField, $configCamel);
    $configJson = json_decode($configText, true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($configJson) || !isset($configJson['fullText'])) {
        throw new RuntimeException('Конфигурация автонумерации отсутствует или имеет неверный формат: ' . json_last_error_msg());
    }

    $previousStringValue = $readUfValue($itemData, $stringFieldName, $stringCamelName);
    $noOverwriteNumber = ($configJson['noOverwriteNumber'] ?? 'N') === 'Y';
    $continueInternalNumbering = ($configJson['continueInternalNumbering'] ?? 'N') === 'Y';
    $newDateNumeration = $configJson['newDateNumeration'] ?? 'none';

    if ($previousCreatedDate !== null) {
        if ($newDateNumeration === 'day' && $currentDate->format('d.m.Y') !== $previousCreatedDate->format('d.m.Y')) {
            logMessage('INFO', 'Действие', ['action' => 'Дни не равны']);
            $previousFieldValue = 1;
        } elseif ($newDateNumeration === 'month' && $currentDate->format('m.Y') !== $previousCreatedDate->format('m.Y')) {
            logMessage('INFO', 'Действие', ['action' => 'Месяцы не равны']);
            $previousFieldValue = 1;
        } elseif ($newDateNumeration === 'year' && $currentDate->format('Y') !== $previousCreatedDate->format('Y')) {
            logMessage('INFO', 'Действие', ['action' => 'Годы не равны']);
            $previousFieldValue = 1;
        }
    }

    if (!$noOverwriteNumber || ($noOverwriteNumber && ($previousStringValue === '' || $previousStringValue === null))) {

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

        $stringValue = preg_replace_callback(
            '/\{\{ПОЛЕ~([^}]+)\}\}/u',
            static function (array $matches) use ($resolvedFieldValues): string {
                $fieldId = trim($matches[1]);

                foreach ($resolvedFieldValues as $id => $value) {
                    if (strcasecmp($id, $fieldId) === 0) {
                        if ($value === null) return '';
                        return is_array($value) ? implode(', ', array_map('strval', $value)) : (string) $value;
                    }
                }

                return $matches[0];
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
    } else if ($noOverwriteNumber && ($previousStringValue !== '' && $previousStringValue !== null) && $continueInternalNumbering) {

        restCall($endpoint, 'crm.item.update', $accessToken, [
            'entityTypeId' => $entityTypeId,
            'id' => $itemId,
            'fields' => [
                $fieldName => $previousFieldValue
            ],
            'useOriginalUfNames' => 'Y',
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
