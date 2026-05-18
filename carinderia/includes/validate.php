<?php
// includes/validate.php

function validateUser($data, $isEdit = false) {
    $errors = [];

    if (empty($data['fullname'])) {
        $errors[] = 'Full name is required.';
    } elseif (strlen($data['fullname']) > 100) {
        $errors[] = 'Full name must not exceed 100 characters.';
    }

    if (empty($data['username'])) {
        $errors[] = 'Username is required.';
    } elseif (strlen($data['username']) < 3 || strlen($data['username']) > 50) {
        $errors[] = 'Username must be 3–50 characters.';
    }

    if (!$isEdit || !empty($data['password'])) {
        if (empty($data['password'])) {
            $errors[] = 'Password is required.';
        } elseif (strlen($data['password']) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        if ($data['password'] !== ($data['confirm_password'] ?? '')) {
            $errors[] = 'Passwords do not match.';
        }
    }

    return $errors;
}

function validateMenu($data) {
    $errors = [];
    if (empty($data['item_name'])) $errors[] = 'Item name is required.';
    if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] < 0) $errors[] = 'Valid price is required.';
    if (empty($data['category'])) $errors[] = 'Category is required.';
    if (!isset($data['stock_quantity']) || !is_numeric($data['stock_quantity']) || $data['stock_quantity'] < 0) $errors[] = 'Valid stock quantity is required.';
    return $errors;
}

function validateInventory($data) {
    $errors = [];
    if (empty($data['item_name'])) $errors[] = 'Item name is required.';
    if (!isset($data['quantity']) || !is_numeric($data['quantity']) || $data['quantity'] < 0) $errors[] = 'Valid quantity is required.';
    if (empty($data['unit'])) $errors[] = 'Unit is required.';
    return $errors;
}

function validateOrder($data) {
    $errors = [];
    if (empty($data['customer_name'])) $data['customer_name'] = 'Walk-in';
    if (empty($data['items']) || !is_array($data['items'])) $errors[] = 'At least one item is required.';
    return $errors;
}