<?php
// modules/menu/delete.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';
require_once '../../includes/functions.php';

requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/modules/menu/index.php');
    exit();
}

$conn = getDbConnection();
$stmt = $conn->prepare("DELETE FROM menu WHERE menu_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();
$conn->close();

setFlash('success', 'Menu item deleted.');
header('Location: ' . BASE_URL . '/modules/menu/index.php');
exit();