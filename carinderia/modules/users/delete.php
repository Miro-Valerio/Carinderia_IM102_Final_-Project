<?php
// modules/users/delete.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$id = (int)($_GET['id'] ?? 0);

// Prevent self-deletion
if ($id === (int)$_SESSION['user_id']) {
    setFlash('error', 'You cannot delete your own account.');
    header('Location: ' . BASE_URL . '/modules/users/index.php');
    exit();
}

if ($id) {
    $conn = getDbConnection();
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    setFlash('success', 'User deleted.');
}

header('Location: ' . BASE_URL . '/modules/users/index.php');
exit();