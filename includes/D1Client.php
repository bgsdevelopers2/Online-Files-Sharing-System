<?php
/**
 * Cloudflare D1 (SQLite) REST API Client.
 * Uses parameterized ? bindings, supports atomic batch() execution,
 * provides cURL with TLS file_get_contents stream fallback, and exposes ping().
 * Compatible with PHP 7.4 and PHP 8.2+.
 */

require_once __DIR__ . '/env.php';

class D1Client
{
    /** @var string */
    private $accountId;

    /** @var string */
    private $databaseId;

    /** @var string */
    private $apiToken;

    /** @var string */
    private $endpoint;

    /** @var int */
    private $timeout;

    /**
     * @param string|null $accountId
     * @param string|null $databaseId
     * @param string|null $apiToken
     * @param int         $timeout
     */
    public function __construct($accountId = null, $databaseId = null, $apiToken = null, $timeout = 20)
    {
        $cfg = get_cloudflare_d1_config();

        $this->accountId = $accountId !== null ? trim((string) $accountId) : $cfg['account_id'];
        $this->databaseId = $databaseId !== null ? trim((string) $databaseId) : $cfg['database_id'];
        $this->apiToken = $apiToken !== null ? trim((string) $apiToken) : $cfg['api_token'];
        $this->timeout = max(5, (int) $timeout);

        if ($this->accountId === '' || $this->databaseId === '' || $this->apiToken === '') {
            throw new RuntimeException(
                'Cloudflare D1 credentials are missing. Set CF_ACCOUNT_ID, CF_D1_DATABASE_ID, and API_TOKEN (or CLOUDFLARE_* equivalents).'
            );
        }

        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    /**
     * Execute a single parameterized SQL query and return the full result object.
     *
     * @param string $sql
     * @param array  $params
     * @return array{results:array,meta:array,success:bool}
     */
    public function query($sql, array $params = array())
    {
        $payload = array(
            'sql'    => (string) $sql,
            'params' => $this->normalizeParams($params),
        );

        $decoded = $this->sendRequest($payload);
        $first = isset($decoded['result'][0]) && is_array($decoded['result'][0]) ? $decoded['result'][0] : array();

        return array(
            'results' => isset($first['results']) && is_array($first['results']) ? $first['results'] : array(),
            'meta'    => isset($first['meta']) && is_array($first['meta']) ? $first['meta'] : array(),
            'success' => isset($first['success']) ? (bool) $first['success'] : true,
        );
    }

    /**
     * Execute a SQL statement and return all rows.
     *
     * @param string $sql
     * @param array  $params
     * @return array
     */
    public function fetchAll($sql, array $params = array())
    {
        $res = $this->query($sql, $params);
        return $res['results'];
    }

    /**
     * Execute a SQL statement and return the first row or null.
     *
     * @param string $sql
     * @param array  $params
     * @return array|null
     */
    public function fetchOne($sql, array $params = array())
    {
        $rows = $this->fetchAll($sql, $params);
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : null;
    }

    /**
     * Execute a SQL statement and return the first column of the first row.
     *
     * @param string $sql
     * @param array  $params
     * @param mixed  $default
     * @return mixed
     */
    public function scalar($sql, array $params = array(), $default = null)
    {
        $row = $this->fetchOne($sql, $params);
        if ($row === null) {
            return $default;
        }
        $values = array_values($row);
        return array_key_exists(0, $values) ? $values[0] : $default;
    }

    /**
     * Execute a write statement (INSERT/UPDATE/DELETE) and return D1 metadata.
     *
     * @param string $sql
     * @param array  $params
     * @return array
     */
    public function execute($sql, array $params = array())
    {
        $res = $this->query($sql, $params);
        return $res['meta'];
    }

    /**
     * Execute multiple parameterized statements atomically using Cloudflare D1's batch API.
     *
     * Each entry may be:
     *   ['sql' => '...', 'params' => [...]]
     * or:
     *   ['SQL string', [...]]
     *
     * @param array $statements
     * @return array List of per-statement result arrays.
     */
    public function batch(array $statements)
    {
        if (empty($statements)) {
            return array();
        }

        $batchPayload = array();
        foreach ($statements as $stmt) {
            if (is_string($stmt)) {
                $batchPayload[] = array('sql' => $stmt, 'params' => array());
            } elseif (is_array($stmt) && isset($stmt['sql'])) {
                $batchPayload[] = array(
                    'sql'    => (string) $stmt['sql'],
                    'params' => $this->normalizeParams(isset($stmt['params']) && is_array($stmt['params']) ? $stmt['params'] : array()),
                );
            } elseif (is_array($stmt) && isset($stmt[0])) {
                $batchPayload[] = array(
                    'sql'    => (string) $stmt[0],
                    'params' => $this->normalizeParams(isset($stmt[1]) && is_array($stmt[1]) ? $stmt[1] : array()),
                );
            } else {
                throw new InvalidArgumentException('Invalid batch statement format.');
            }
        }

        $decoded = $this->sendRequest(array('batch' => $batchPayload));
        $out = array();
        if (isset($decoded['result']) && is_array($decoded['result'])) {
            foreach ($decoded['result'] as $item) {
                $out[] = array(
                    'results' => isset($item['results']) && is_array($item['results']) ? $item['results'] : array(),
                    'meta'    => isset($item['meta']) && is_array($item['meta']) ? $item['meta'] : array(),
                    'success' => isset($item['success']) ? (bool) $item['success'] : true,
                );
            }
        }

        return $out;
    }

    /**
     * Execute raw multi-statement SQL (e.g. schema migrations without BEGIN/COMMIT).
     *
     * @param string $sql
     * @return array
     */
    public function execMulti($sql)
    {
        $decoded = $this->sendRequest(array('sql' => (string) $sql));
        return isset($decoded['result']) && is_array($decoded['result']) ? $decoded['result'] : array();
    }

    /**
     * Health check against live Cloudflare D1.
     *
     * @return bool
     */
    public function ping()
    {
        $val = $this->scalar('SELECT 1 AS ok');
        return (int) $val === 1;
    }

    /**
     * Normalize parameter bindings for D1 JSON serialization.
     *
     * @param array $params
     * @return array
     */
    private function normalizeParams(array $params)
    {
        $normalized = array();
        foreach (array_values($params) as $param) {
            if ($param === null) {
                $normalized[] = null;
            } elseif (is_bool($param)) {
                $normalized[] = $param ? 1 : 0;
            } elseif (is_int($param) || is_float($param)) {
                $normalized[] = $param;
            } else {
                $normalized[] = (string) $param;
            }
        }
        return $normalized;
    }

    /**
     * Send JSON POST request to Cloudflare D1 API via cURL, falling back to TLS streams.
     *
     * @param array $payload
     * @return array
     */
    private function sendRequest(array $payload)
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            throw new RuntimeException('Failed to encode D1 request payload as JSON.');
        }

        $headers = array(
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
            'Accept: application/json',
        );

        if (function_exists('curl_init')) {
            list($statusCode, $rawResponse) = $this->sendViaCurl($body, $headers);
        } else {
            list($statusCode, $rawResponse) = $this->sendViaStream($body, $headers);
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Cloudflare D1 returned an invalid JSON response (HTTP ' . $statusCode . ').');
        }

        $success = isset($decoded['success']) ? (bool) $decoded['success'] : false;
        if ($statusCode < 200 || $statusCode >= 300 || !$success) {
            $messages = array();
            if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                foreach ($decoded['errors'] as $err) {
                    if (is_array($err) && isset($err['message'])) {
                        $messages[] = (string) $err['message'];
                    }
                }
            }
            $detail = !empty($messages) ? implode('; ', $messages) : ('HTTP ' . $statusCode);
            throw new RuntimeException('Cloudflare D1 query error: ' . $detail);
        }

        return $decoded;
    }

    /**
     * @param string $body
     * @param array  $headers
     * @return array{0:int,1:string}
     */
    private function sendViaCurl($body, array $headers)
    {
        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            return $this->sendViaStream($body, $headers);
        }

        curl_setopt_array($ch, array(
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ));

        $raw = curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $curlError = curl_error($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $curlErrno !== 0) {
            // Fall back to TLS stream wrapper if cURL fails due to environment/CA issues
            if (ini_get('allow_url_fopen')) {
                return $this->sendViaStream($body, $headers);
            }
            throw new RuntimeException('Cloudflare D1 network error (cURL): ' . $curlError);
        }

        return array($statusCode, (string) $raw);
    }

    /**
     * @param string $body
     * @param array  $headers
     * @return array{0:int,1:string}
     */
    private function sendViaStream($body, array $headers)
    {
        if (!ini_get('allow_url_fopen')) {
            throw new RuntimeException('Neither cURL nor allow_url_fopen is available to contact Cloudflare D1.');
        }

        $context = stream_context_create(array(
            'http' => array(
                'method'        => 'POST',
                'header'        => implode("\r\n", $headers) . "\r\n",
                'content'       => $body,
                'timeout'       => $this->timeout,
                'ignore_errors' => true,
            ),
            'ssl' => array(
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ),
        ));

        $raw = @file_get_contents($this->endpoint, false, $context);
        if ($raw === false) {
            $lastErr = error_get_last();
            $msg = is_array($lastErr) && isset($lastErr['message']) ? $lastErr['message'] : 'unknown stream error';
            throw new RuntimeException('Cloudflare D1 network error (stream): ' . $msg);
        }

        $statusCode = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $hdr) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $hdr, $m)) {
                    $statusCode = (int) $m[1];
                }
            }
        }

        return array($statusCode, (string) $raw);
    }
}
