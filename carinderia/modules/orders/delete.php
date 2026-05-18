<?php
// modules/orders/delete.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/modules/orders/index.php');
    exit();
}

$conn = getDbConnection();
$stmt = $conn->prepare("UPDATE orders SET order_status='cancelled' WHERE order_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();
$conn->close();

setFlash('success', 'Order #' . $id . ' cancelled.');
header('Location: ' . BASE_URL . '/modules/orders/index.php');
exit();