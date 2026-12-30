<?php
/**
 * Shared security, session, authorization, escaping, CSRF, upload, and routing helpers.
 * Compatible with both PHP 7.4 and PHP 8.2+.
 */

require_once __DIR__ . '/env.php';

if (!function_exists('is_https_request')) {
    function is_https_request()
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'https') {
                return true;
            }
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
            return true;
        }
        return false;
    }
}

if (!function_exists('send_security_headers')) {
    function send_security_headers()
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

if (!function_exists('start_secure_session')) {
    function start_secure_session()
    {
        send_security_headers();

        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (headers_sent()) {
            return;
        }

        $isHttps = is_https_request();
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_set_cookie_params(array(
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ));

        session_name('ODSSSESSID');
        session_start();
    }
}

if (!function_exists('e')) {
    /**
     * Escape output for safe HTML rendering.
     *
     * @param mixed $value
     * @return string
     */
    function e($value)
    {
        return htmlspecialchars((string) ($value === null ? '' : $value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token()
    {
        start_secure_session();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token = null)
    {
        start_secure_session();
        if ($token === null) {
            if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $token = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
            } elseif (isset($_POST['csrf_token'])) {
                $token = (string) $_POST['csrf_token'];
            } else {
                $token = '';
            }
        }

        if (empty($_SESSION['csrf_token']) || $token === '') {
            return false;
        }

        return hash_equals((string) $_SESSION['csrf_token'], (string) $token);
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in()
    {
        start_secure_session();
        return isset($_SESSION['login_id']) && (int) $_SESSION['login_id'] > 0;
    }
}

if (!function_exists('current_user_id')) {
    function current_user_id()
    {
        start_secure_session();
        return isset($_SESSION['login_id']) ? (int) $_SESSION['login_id'] : 0;
    }
}

if (!function_exists('current_user_type')) {
    function current_user_type()
    {
        start_secure_session();
        return isset($_SESSION['login_type']) ? (int) $_SESSION['login_type'] : 0;
    }
}

if (!function_exists('is_admin')) {
    function is_admin()
    {
        return is_logged_in() && current_user_type() === 1;
    }
}

if (!function_exists('require_login')) {
    function require_login($asJson = false)
    {
        if (!is_logged_in()) {
            if ($asJson) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('status' => 0, 'error' => 'Authentication required.'));
            } else {
                header('Location: login.php');
            }
            exit;
        }
    }
}

if (!function_exists('require_admin')) {
    function require_admin($asJson = false)
    {
        require_login($asJson);
        if (!is_admin()) {
            if ($asJson) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('status' => 0, 'error' => 'Administrator privileges required.'));
            } else {
                http_response_code(403);
                echo '<div class="alert alert-danger m-3"><strong>Access Denied:</strong> Administrator privileges are required to view this page.</div>';
            }
            exit;
        }
    }
}

if (!function_exists('allowed_pages')) {
    /**
     * Strict allowlist for index.php?page= routing (prevents LFI).
     * Value is required role: 'user' (any logged-in user) or 'admin'.
     */
    function allowed_pages()
    {
        return array(
            'home'          => 'user',
            'document_list' => 'user',
            'new_document'  => 'user',
            'edit_document' => 'user',
            'view_document' => 'user',
            'user_list'     => 'admin',
            'new_user'      => 'admin',
            'edit_user'     => 'admin',
        );
    }
}

if (!function_exists('resolve_page')) {
    /**
     * Returns a safe allowlisted page name or null if disallowed.
     */
    function resolve_page($requested)
    {
        $page = is_string($requested) ? trim($requested) : 'home';
        if ($page === '') {
            $page = 'home';
        }
        $pages = allowed_pages();
        if (!array_key_exists($page, $pages)) {
            return null;
        }
        return $page;
    }
}

if (!function_exists('base_url')) {
    /**
     * Proxy-aware base URL for the current application root (no trailing slash).
     */
    function base_url()
    {
        $scheme = is_https_request() ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : 'localhost';
        // Strip unexpected characters from Host header
        if (!preg_match('/^[A-Za-z0-9\.\-\:\[\]]+$/', $host)) {
            $host = 'localhost';
        }

        $scriptDir = isset($_SERVER['SCRIPT_NAME']) ? dirname((string) $_SERVER['SCRIPT_NAME']) : '';
        $scriptDir = str_replace('\\', '/', $scriptDir);
        if ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '\\') {
            $scriptDir = '';
        }
        $scriptDir = rtrim($scriptDir, '/');

        return $scheme . '://' . $host . $scriptDir;
    }
}

if (!function_exists('upload_dir_path')) {
    function upload_dir_path()
    {
        $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }
}

if (!function_exists('safe_upload_filename')) {
    /**
     * Validate a stored filename (no directory traversal, single basename).
     */
    function safe_upload_filename($fname)
    {
        if (!is_string($fname)) {
            return '';
        }
        $fname = trim($fname);
        if ($fname === '' || $fname === '.' || $fname === '..') {
            return '';
        }
        if (strpos($fname, '/') !== false || strpos($fname, '\\') !== false || strpos($fname, "\0") !== false) {
            return '';
        }
        if (basename($fname) !== $fname) {
            return '';
        }
        if (!preg_match('/^[A-Za-z0-9_\-\.\(\) ]+$/', $fname)) {
            return '';
        }
        return $fname;
    }
}

if (!function_exists('resolve_upload_file')) {
    /**
     * Return absolute path inside assets/uploads/ or null if invalid/missing.
     */
    function resolve_upload_file($fname)
    {
        $safe = safe_upload_filename($fname);
        if ($safe === '') {
            return null;
        }
        $baseDir = realpath(upload_dir_path());
        if ($baseDir === false) {
            return null;
        }
        $candidate = realpath($baseDir . DIRECTORY_SEPARATOR . $safe);
        if ($candidate === false || !is_file($candidate)) {
            return null;
        }
        $prefix = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($candidate, $prefix) !== 0) {
            return null;
        }
        return $candidate;
    }
}

if (!function_exists('display_upload_name')) {
    /**
     * Strip leading numeric timestamp prefix (e.g. "1605080340_Sample_Doc.doc" -> "Sample_Doc.doc").
     */
    function display_upload_name($storedName)
    {
        $parts = explode('_', (string) $storedName, 2);
        return (count($parts) === 2 && $parts[1] !== '') ? $parts[1] : (string) $storedName;
    }
}

if (!function_exists('allowed_document_extensions')) {
    function allowed_document_extensions()
    {
        return array('pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'zip');
    }
}

if (!function_exists('allowed_avatar_extensions')) {
    function allowed_avatar_extensions()
    {
        return array('jpg', 'jpeg', 'png', 'gif', 'webp');
    }
}

if (!function_exists('detect_mime_type')) {
    function detect_mime_type($filePath)
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = @finfo_file($finfo, $filePath);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return $mime;
                }
            }
        }
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($filePath);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
        return 'application/octet-stream';
    }
}

if (!function_exists('validate_and_store_upload')) {
    /**
     * Validate an uploaded file entry from $_FILES and store it safely.
     *
     * @param array $file
     * @param array $allowedExts
     * @param int   $maxBytes
     * @return array{ok:bool,filename?:string,error?:string}
     */
    function validate_and_store_upload(array $file, array $allowedExts, $maxBytes = 15728640)
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return array('ok' => false, 'error' => 'Invalid file upload request.');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return array('ok' => false, 'error' => 'Upload failed with error code ' . (int) $file['error'] . '.');
        }

        if (!isset($file['size']) || (int) $file['size'] <= 0) {
            return array('ok' => false, 'error' => 'Uploaded file is empty.');
        }

        if ((int) $file['size'] > $maxBytes) {
            return array('ok' => false, 'error' => 'File exceeds maximum allowed size (' . round($maxBytes / 1048576) . ' MB).');
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return array('ok' => false, 'error' => 'Invalid uploaded file source.');
        }

        $origName = basename((string) (isset($file['name']) ? $file['name'] : ''));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if ($ext === '' || !in_array($ext, $allowedExts, true)) {
            return array('ok' => false, 'error' => 'File type not allowed. Allowed: ' . implode(', ', $allowedExts) . '.');
        }

        // Verify MIME type for images strictly
        $mime = strtolower(detect_mime_type($file['tmp_name']));
        if (in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true)) {
            $imageMimes = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
            if (!in_array($mime, $imageMimes, true)) {
                return array('ok' => false, 'error' => 'Uploaded image file content does not match its extension.');
            }
        }

        // Disallow dangerous MIME types even if extension was renamed
        $blockedMimes = array('text/x-php', 'application/x-php', 'application/x-httpd-php', 'text/html', 'application/javascript', 'text/javascript');
        if (in_array($mime, $blockedMimes, true)) {
            return array('ok' => false, 'error' => 'Executable or script file content is not allowed.');
        }

        $baseName = pathinfo($origName, PATHINFO_FILENAME);
        $baseName = preg_replace('/[^A-Za-z0-9\-\(\) ]+/', '_', $baseName);
        $baseName = trim($baseName, '._ ');
        if ($baseName === '') {
            $baseName = 'file';
        }
        $baseName = substr($baseName, 0, 80);

        $storedName = time() . '_' . bin2hex(random_bytes(4)) . '_' . $baseName . '.' . $ext;
        $targetDir = upload_dir_path();
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return array('ok' => false, 'error' => 'Failed to save uploaded file.');
        }

        return array('ok' => true, 'filename' => $storedName);
    }
}

if (!function_exists('generate_share_token')) {
    function generate_share_token()
    {
        return bin2hex(random_bytes(16));
    }
}

if (!function_exists('sanitize_html')) {
    /**
     * Allow safe rich-text HTML from Summernote while stripping scripts, iframes,
     * inline event handlers, and dangerous URL schemes.
     */
    function sanitize_html($html)
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        // Decode legacy double-encoded HTML if present
        if (strpos($html, '&lt;') !== false && strpos($html, '<') === false) {
            $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $allowedTags = '<p><br><b><strong><i><em><u><s><sub><sup><h1><h2><h3><h4><h5><h6><ul><ol><li><blockquote><pre><code><hr><span><div><a><table><thead><tbody><tfoot><tr><th><td>';
        $clean = strip_tags($html, $allowedTags);

        // Remove event handlers (onclick, onerror, onload, etc.)
        $clean = preg_replace('/\s+on[a-zA-Z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);

        // Neutralize javascript:, vbscript:, data: URIs inside href/src/style
        $clean = preg_replace('/(href|src)\s*=\s*(["\']?)\s*(javascript|vbscript|data):[^"\'>\s]*/i', '$1=$2#', $clean);
        $clean = preg_replace('/expression\s*\([^)]*\)/i', '', $clean);

        return trim($clean);
    }
}
