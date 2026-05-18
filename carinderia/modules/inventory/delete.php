<?php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

requireAdmin();
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $conn = getDbConnection();
    $stmt = $conn->prepare("DELETE FROM inventory WHERE inventory_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    setFlash('success', 'Inventory item deleted.');
}
header('Location: ' . BASE_URL . '/modules/inventory/index.php');
exit();