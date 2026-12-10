<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/db_cust.php';
require_once __DIR__ . '/db_cart.php';

/* Escape anything printed to the page (prevents XSS) */
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* $role is 'customer' or 'employee' */
function isLoggedIn($role) {
    return !empty($_SESSION['role']) && $_SESSION['role'] === $role;
}

/* Call at the top of every protected page */
function require_login($role) {
    if (!isLoggedIn($role)) {
        header('Location: login.php');
        exit;
    }
}

/* One-time message shown by header.php. $type is 'ok' or 'error' */
function flash($msg, $type = 'ok') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

/*
 * Session keys (both partners use exactly these):
 *   $_SESSION['role']         'customer' or 'employee'
 *   $_SESSION['customer_id']  customers only
 *   $_SESSION['employee_id']  employees only
 *   $_SESSION['name']         shown in the welcome message
 */
