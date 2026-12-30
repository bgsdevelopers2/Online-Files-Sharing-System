<?php
require_once __DIR__ . '/db_connect.php';

start_secure_session();
ini_set('display_errors', getenv('APP_ENV') === 'development' ? '1' : '0');

class Action
{
    /** @var D1Client */
    private $db;

    public function __construct()
    {
        $this->db = get_db();
    }

    public function login()
    {
        $email = isset($_POST['email']) ? trim((string) $_POST['email']) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if ($email === '' || $password === '') {
            return 3;
        }

        $user = $this->db->fetchOne(
            "SELECT id, firstname, lastname, middlename, contact, address, email, password, type, avatar,
                    TRIM(lastname || ', ' || firstname || CASE WHEN middlename != '' THEN ' ' || middlename ELSE '' END) AS name
             FROM users
             WHERE LOWER(email) = LOWER(?)
             LIMIT 1",
            array($email)
        );

        if (!$user || !isset($user['password']) || !password_verify($password, (string) $user['password'])) {
            return 3;
        }

        // Prevent session fixation
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        foreach ($user as $key => $value) {
            if ($key !== 'password') {
                $_SESSION['login_' . $key] = $value;
            }
        }
        $_SESSION['login_id'] = (int) $user['id'];
        $_SESSION['login_type'] = (int) $user['type'];
        // Rotate CSRF token on login
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        return 1;
    }

    public function register()
    {
        $firstname = isset($_POST['firstname']) ? trim((string) $_POST['firstname']) : '';
        $middlename = isset($_POST['middlename']) ? trim((string) $_POST['middlename']) : '';
        $lastname = isset($_POST['lastname']) ? trim((string) $_POST['lastname']) : '';
        $contact = isset($_POST['contact']) ? trim((string) $_POST['contact']) : '';
        $address = isset($_POST['address']) ? trim((string) $_POST['address']) : '';
        $email = isset($_POST['email']) ? trim((string) $_POST['email']) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $cpass = isset($_POST['cpass']) ? (string) $_POST['cpass'] : '';

        if ($firstname === '' || $lastname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return json_encode(array('status' => 0, 'error' => 'Please provide valid name and email address.'));
        }
        if (strlen($password) < 6) {
            return json_encode(array('status' => 0, 'error' => 'Password must be at least 6 characters long.'));
        }
        if ($password !== $cpass) {
            return json_encode(array('status' => 0, 'error' => 'Passwords do not match.'));
        }

        $exists = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?)',
            array($email),
            0
        );
        if ($exists > 0) {
            return json_encode(array('status' => 2, 'error' => 'An account with this email already exists.'));
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, array('cost' => 10));
        $now = gmdate('Y-m-d H:i:s');

        // Self-registration always assigns standard User role (type = 2)
        $this->db->execute(
            'INSERT INTO users (firstname, lastname, middlename, contact, address, email, password, type, avatar, date_created)
             VALUES (?, ?, ?, ?, ?, ?, ?, 2, ?, ?)',
            array($firstname, $lastname, $middlename, $contact, $address, strtolower($email), $hash, '', $now)
        );

        return json_encode(array('status' => 1));
    }

    public function logout()
    {
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        header('Location: login.php');
        exit;
    }

    public function save_user()
    {
        require_admin(true);

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $firstname = isset($_POST['firstname']) ? trim((string) $_POST['firstname']) : '';
        $middlename = isset($_POST['middlename']) ? trim((string) $_POST['middlename']) : '';
        $lastname = isset($_POST['lastname']) ? trim((string) $_POST['lastname']) : '';
        $contact = isset($_POST['contact']) ? trim((string) $_POST['contact']) : '';
        $address = isset($_POST['address']) ? trim((string) $_POST['address']) : '';
        $email = isset($_POST['email']) ? trim((string) $_POST['email']) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $type = isset($_POST['type']) ? (int) $_POST['type'] : 2;

        if (!in_array($type, array(1, 2), true)) {
            $type = 2;
        }

        if ($firstname === '' || $lastname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            return 0;
        }

        if ($id === 0) {
            if (strlen($password) < 6) {
                http_response_code(400);
                return 0;
            }
            $dup = (int) $this->db->scalar(
                'SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?)',
                array($email),
                0
            );
        } else {
            if ($password !== '' && strlen($password) < 6) {
                http_response_code(400);
                return 0;
            }
            $dup = (int) $this->db->scalar(
                'SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?) AND id != ?',
                array($email, $id),
                0
            );
        }

        if ($dup > 0) {
            return 2;
        }

        $avatarFilename = null;
        if (isset($_FILES['img']) && isset($_FILES['img']['error']) && $_FILES['img']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = validate_and_store_upload($_FILES['img'], allowed_avatar_extensions(), 5242880);
            if (!$upload['ok']) {
                http_response_code(400);
                return 0;
            }
            $avatarFilename = $upload['filename'];
        }

        if ($id === 0) {
            $hash = password_hash($password, PASSWORD_BCRYPT, array('cost' => 10));
            $now = gmdate('Y-m-d H:i:s');
            $this->db->execute(
                'INSERT INTO users (firstname, lastname, middlename, contact, address, email, password, type, avatar, date_created)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array(
                    $firstname,
                    $lastname,
                    $middlename,
                    $contact,
                    $address,
                    strtolower($email),
                    $hash,
                    $type,
                    $avatarFilename !== null ? $avatarFilename : '',
                    $now,
                )
            );
        } else {
            $existing = $this->db->fetchOne('SELECT id, avatar FROM users WHERE id = ? LIMIT 1', array($id));
            if (!$existing) {
                http_response_code(404);
                return 0;
            }

            $sets = array('firstname = ?', 'lastname = ?', 'middlename = ?', 'contact = ?', 'address = ?', 'email = ?', 'type = ?');
            $params = array($firstname, $lastname, $middlename, $contact, $address, strtolower($email), $type);

            if ($password !== '') {
                $sets[] = 'password = ?';
                $params[] = password_hash($password, PASSWORD_BCRYPT, array('cost' => 10));
            }
            if ($avatarFilename !== null) {
                $sets[] = 'avatar = ?';
                $params[] = $avatarFilename;
            }
            $params[] = $id;

            $this->db->execute('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

            if ($avatarFilename !== null && !empty($existing['avatar'])) {
                $oldPath = resolve_upload_file((string) $existing['avatar']);
                if ($oldPath !== null) {
                    @unlink($oldPath);
                }
            }

            if ($id === current_user_id()) {
                $this->refreshSessionUser($id);
            }
        }

        return 1;
    }

    public function update_user()
    {
        require_login(true);

        $currentId = current_user_id();
        $requestedId = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : $currentId;

        if (!is_admin() && $requestedId !== $currentId) {
            http_response_code(403);
            return 0;
        }

        $existing = $this->db->fetchOne('SELECT id, type, avatar FROM users WHERE id = ? LIMIT 1', array($requestedId));
        if (!$existing) {
            http_response_code(404);
            return 0;
        }

        $firstname = isset($_POST['firstname']) ? trim((string) $_POST['firstname']) : '';
        $middlename = isset($_POST['middlename']) ? trim((string) $_POST['middlename']) : '';
        $lastname = isset($_POST['lastname']) ? trim((string) $_POST['lastname']) : '';
        $email = isset($_POST['email']) ? trim((string) $_POST['email']) : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if ($firstname === '' || $lastname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            return 0;
        }
        if ($password !== '' && strlen($password) < 6) {
            http_response_code(400);
            return 0;
        }

        $dup = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(?) AND id != ?',
            array($email, $requestedId),
            0
        );
        if ($dup > 0) {
            return 2;
        }

        $avatarFilename = null;
        if (isset($_FILES['img']) && isset($_FILES['img']['error']) && $_FILES['img']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = validate_and_store_upload($_FILES['img'], allowed_avatar_extensions(), 5242880);
            if (!$upload['ok']) {
                http_response_code(400);
                return 0;
            }
            $avatarFilename = $upload['filename'];
        }

        $sets = array('firstname = ?', 'lastname = ?', 'middlename = ?', 'email = ?');
        $params = array($firstname, $lastname, $middlename, strtolower($email));

        if ($password !== '') {
            $sets[] = 'password = ?';
            $params[] = password_hash($password, PASSWORD_BCRYPT, array('cost' => 10));
        }
        if ($avatarFilename !== null) {
            $sets[] = 'avatar = ?';
            $params[] = $avatarFilename;
        }
        $params[] = $requestedId;

        $this->db->execute('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

        if ($avatarFilename !== null && !empty($existing['avatar'])) {
            $oldPath = resolve_upload_file((string) $existing['avatar']);
            if ($oldPath !== null) {
                @unlink($oldPath);
            }
        }

        if ($requestedId === $currentId) {
            $this->refreshSessionUser($currentId);
        }

        return 1;
    }

    public function delete_user()
    {
        require_admin(true);

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0 || $id === current_user_id()) {
            http_response_code(400);
            return 0;
        }

        $user = $this->db->fetchOne('SELECT id, avatar FROM users WHERE id = ? LIMIT 1', array($id));
        if (!$user) {
            http_response_code(404);
            return 0;
        }

        $docs = $this->db->fetchAll('SELECT file_json FROM documents WHERE user_id = ?', array($id));

        // Atomic batch delete (documents + user)
        $this->db->batch(array(
            array('sql' => 'DELETE FROM documents WHERE user_id = ?', 'params' => array($id)),
            array('sql' => 'DELETE FROM users WHERE id = ?', 'params' => array($id)),
        ));

        // Clean up files on disk safely
        if (!empty($user['avatar'])) {
            $avatarPath = resolve_upload_file((string) $user['avatar']);
            if ($avatarPath !== null) {
                @unlink($avatarPath);
            }
        }
        foreach ($docs as $doc) {
            $files = json_decode((string) $doc['file_json'], true);
            if (is_array($files)) {
                foreach ($files as $fname) {
                    $path = resolve_upload_file((string) $fname);
                    if ($path !== null) {
                        @unlink($path);
                    }
                }
            }
        }

        return 1;
    }

    public function upload_file()
    {
        require_login(true);

        if (!isset($_FILES['file'])) {
            http_response_code(400);
            return json_encode(array('status' => 0, 'error' => 'No file provided.'));
        }

        $res = validate_and_store_upload($_FILES['file'], allowed_document_extensions(), 15728640);
        if (!$res['ok']) {
            http_response_code(400);
            return json_encode(array('status' => 0, 'error' => $res['error']));
        }

        return json_encode(array('status' => 1, 'fname' => $res['filename']));
    }

    public function remove_file()
    {
        require_login(true);

        $fname = isset($_POST['fname']) ? safe_upload_filename((string) $_POST['fname']) : '';
        if ($fname === '') {
            http_response_code(400);
            return 0;
        }

        // Prevent deleting another user's saved document file
        $matches = $this->db->fetchAll(
            'SELECT id, user_id, file_json FROM documents WHERE file_json LIKE ?',
            array('%' . $fname . '%')
        );
        foreach ($matches as $row) {
            $files = json_decode((string) $row['file_json'], true);
            if (is_array($files) && in_array($fname, $files, true)) {
                if (!is_admin() && (int) $row['user_id'] !== current_user_id()) {
                    http_response_code(403);
                    return 0;
                }
            }
        }

        $path = resolve_upload_file($fname);
        if ($path !== null) {
            @unlink($path);
        }

        return 1;
    }

    public function delete_file()
    {
        require_login(true);

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            http_response_code(400);
            return 0;
        }

        $doc = $this->db->fetchOne('SELECT id, user_id, file_json FROM documents WHERE id = ? LIMIT 1', array($id));
        if (!$doc) {
            http_response_code(404);
            return 0;
        }

        if (!is_admin() && (int) $doc['user_id'] !== current_user_id()) {
            http_response_code(403);
            return 0;
        }

        $this->db->execute('DELETE FROM documents WHERE id = ?', array($id));

        $files = json_decode((string) $doc['file_json'], true);
        if (is_array($files)) {
            foreach ($files as $fname) {
                $path = resolve_upload_file((string) $fname);
                if ($path !== null) {
                    @unlink($path);
                }
            }
        }

        return 1;
    }

    public function save_upload()
    {
        require_login(true);

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : 0;
        $title = isset($_POST['title']) ? trim((string) $_POST['title']) : '';
        $description = isset($_POST['description']) ? sanitize_html((string) $_POST['description']) : '';

        if ($title === '') {
            http_response_code(400);
            return 0;
        }

        $rawFiles = isset($_POST['fname']) && is_array($_POST['fname']) ? $_POST['fname'] : array();
        $cleanFiles = array();
        foreach ($rawFiles as $f) {
            $safe = safe_upload_filename((string) $f);
            if ($safe !== '' && resolve_upload_file($safe) !== null && !in_array($safe, $cleanFiles, true)) {
                $cleanFiles[] = $safe;
            }
        }

        $fileJson = json_encode(array_values($cleanFiles), JSON_UNESCAPED_SLASHES);
        $now = gmdate('Y-m-d H:i:s');

        if ($id === 0) {
            $token = generate_share_token();
            $this->db->execute(
                'INSERT INTO documents (title, description, file_json, share_token, user_id, date_created, date_updated)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                array($title, $description, $fileJson, $token, current_user_id(), $now, $now)
            );
        } else {
            $existing = $this->db->fetchOne('SELECT id, user_id FROM documents WHERE id = ? LIMIT 1', array($id));
            if (!$existing) {
                http_response_code(404);
                return 0;
            }
            if (!is_admin() && (int) $existing['user_id'] !== current_user_id()) {
                http_response_code(403);
                return 0;
            }

            $this->db->execute(
                'UPDATE documents SET title = ?, description = ?, file_json = ?, date_updated = ? WHERE id = ?',
                array($title, $description, $fileJson, $now, $id)
            );
        }

        return 1;
    }

    private function refreshSessionUser($userId)
    {
        $user = $this->db->fetchOne(
            "SELECT id, firstname, lastname, middlename, contact, address, email, type, avatar,
                    TRIM(lastname || ', ' || firstname || CASE WHEN middlename != '' THEN ' ' || middlename ELSE '' END) AS name
             FROM users
             WHERE id = ?
             LIMIT 1",
            array((int) $userId)
        );
        if ($user) {
            foreach ($user as $key => $value) {
                $_SESSION['login_' . $key] = $value;
            }
            $_SESSION['login_id'] = (int) $user['id'];
            $_SESSION['login_type'] = (int) $user['type'];
        }
    }
}
