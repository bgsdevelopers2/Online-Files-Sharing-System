<?php
/**
 * Minimal .env loader that never overwrites already-defined environment variables
 * (so Render / Docker runtime env vars always take precedence over local .env files).
 * Supports both CLOUDFLARE_* and CF_* naming conventions.
 */

if (!function_exists('load_env_file')) {
    function load_env_file($path = null)
    {
        if ($path === null) {
            $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
        }

        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#') {
                continue;
            }

            if (strpos($trimmed, 'export ') === 0) {
                $trimmed = trim(substr($trimmed, 7));
            }

            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $pos));
            $value = trim(substr($trimmed, $pos + 1));

            if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
                continue;
            }

            // Strip matching surrounding quotes
            $len = strlen($value);
            if ($len >= 2) {
                $first = $value[0];
                $last = $value[$len - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                    if ($first === '"') {
                        $value = str_replace(
                            array('\\n', '\\r', '\\t', '\\"', '\\\\'),
                            array("\n", "\r", "\t", '"', '\\'),
                            $value
                        );
                    }
                }
            }

            // Never overwrite existing environment variables (e.g. Render dashboard vars)
            $existing = getenv($key);
            if ($existing !== false) {
                continue;
            }
            if (array_key_exists($key, $_ENV) || array_key_exists($key, $_SERVER)) {
                continue;
            }

            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

if (!function_exists('env_get')) {
    /**
     * Retrieve the first non-empty environment variable among the provided names.
     *
     * @param array|string $keys
     * @param mixed $default
     * @return mixed
     */
    function env_get($keys, $default = null)
    {
        if (!is_array($keys)) {
            $keys = array($keys);
        }

        foreach ($keys as $key) {
            $val = getenv($key);
            if ($val !== false && trim($val) !== '') {
                return trim($val);
            }
            if (isset($_ENV[$key]) && trim((string) $_ENV[$key]) !== '') {
                return trim((string) $_ENV[$key]);
            }
            if (isset($_SERVER[$key]) && trim((string) $_SERVER[$key]) !== '') {
                return trim((string) $_SERVER[$key]);
            }
        }

        return $default;
    }
}

if (!function_exists('get_cloudflare_d1_config')) {
    /**
     * Resolve Cloudflare D1 credentials supporting CLOUDFLARE_*, CF_*, and API_TOKEN aliases.
     *
     * @return array{account_id:string,database_id:string,api_token:string}
     */
    function get_cloudflare_d1_config()
    {
        return array(
            'account_id'  => (string) env_get(array('CLOUDFLARE_ACCOUNT_ID', 'CF_ACCOUNT_ID'), ''),
            'database_id' => (string) env_get(array('CLOUDFLARE_D1_DATABASE_ID', 'CF_D1_DATABASE_ID', 'D1_DATABASE_ID'), ''),
            'api_token'   => (string) env_get(array('CLOUDFLARE_API_TOKEN', 'CF_API_TOKEN', 'API_TOKEN'), ''),
        );
    }
}

load_env_file();
