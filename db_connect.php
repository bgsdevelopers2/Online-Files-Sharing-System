<?php
/**
 * Central bootstrap for Cloudflare D1 database connection and security helpers.
 */

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/D1Client.php';

if (!function_exists('get_db')) {
    /**
     * Return a shared D1Client instance for the current request.
     *
     * @return D1Client
     */
    function get_db()
    {
        static $client = null;
        if ($client === null) {
            $client = new D1Client();
        }
        return $client;
    }
}

$db = get_db();
