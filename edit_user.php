<?php
require_once __DIR__ . '/db_connect.php';
require_admin(false);

$editUserId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($editUserId <= 0) {
    echo '<div class="alert alert-danger">Invalid user ID.</div>';
    return;
}

$user = $db->fetchOne(
    'SELECT id, firstname, middlename, lastname, contact, address, email, type, avatar FROM users WHERE id = ? LIMIT 1',
    array($editUserId)
);

if (!$user) {
    echo '<div class="alert alert-warning">User not found.</div>';
    return;
}

$userId = (int) $user['id'];
$userFirstname = (string) $user['firstname'];
$userMiddlename = (string) $user['middlename'];
$userLastname = (string) $user['lastname'];
$userContact = (string) $user['contact'];
$userAddress = (string) $user['address'];
$userEmail = (string) $user['email'];
$userType = (int) $user['type'];
$userAvatar = (string) $user['avatar'];

include __DIR__ . '/new_user.php';
