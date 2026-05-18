<?php
// includes/functions.php

function sanitize($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount) {
    return '₱' . number_format($amount, 2);
}

function formatDate($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

function formatDateShort($datetime) {
    return date('M d, Y', strtotime($datetime));
}

function redirect($url) {
    header('Location: ' . $url);
    exit();
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function showFlash() {
    $flash = getFlash();
    if ($flash) {
        $type = sanitize($flash['type']);
        $msg  = sanitize($flash['message']);
        echo "<div class='alert alert-{$type}'>{$msg}</div>";
    }
}

function paginate($total, $perPage, $currentPage) {
    $totalPages = ceil($total / $perPage);
    $offset     = ($currentPage - 1) * $perPage;
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $currentPage,
        'total_pages' => $totalPages,
        'offset'      => $offset
    ];
}

function renderPagination($pager, $baseUrl) {
    if ($pager['total_pages'] <= 1) return '';
    $html = "<div class='pagination'>";
    if ($pager['current'] > 1) {
        $html .= "<a href='{$baseUrl}&page=" . ($pager['current'] - 1) . "'>« Prev</a>";
    }
    for ($i = 1; $i <= $pager['total_pages']; $i++) {
        $active = $i === $pager['current'] ? 'active' : '';
        $html .= "<a href='{$baseUrl}&page={$i}' class='{$active}'>{$i}</a>";
    }
    if ($pager['current'] < $pager['total_pages']) {
        $html .= "<a href='{$baseUrl}&page=" . ($pager['current'] + 1) . "'>Next »</a>";
    }
    $html .= "</div>";
    return $html;
}

function getStockStatusLabel($status) {
    $labels = [
        'available'    => '<span class="badge badge-success">Available</span>',
        'low'          => '<span class="badge badge-warning">Low</span>',
        'out_of_stock' => '<span class="badge badge-danger">Out of Stock</span>',
    ];
    return $labels[$status] ?? $status;
}

function getOrderStatusLabel($status) {
    $labels = [
        'pending'   => '<span class="badge badge-warning">Pending</span>',
        'completed' => '<span class="badge badge-success">Completed</span>',
        'cancelled' => '<span class="badge badge-danger">Cancelled</span>',
    ];
    return $labels[$status] ?? $status;
}

function getPaymentStatusLabel($status) {
    $labels = [
        'paid'     => '<span class="badge badge-success">Paid</span>',
        'unpaid'   => '<span class="badge badge-danger">Unpaid</span>',
        'refunded' => '<span class="badge badge-warning">Refunded</span>',
    ];
    return $labels[$status] ?? $status;
}