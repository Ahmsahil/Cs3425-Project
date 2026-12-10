<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/db_cust.php';
require_once __DIR__ . '/db_cart.php';

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function isLoggedIn($role) {
    return !empty($_SESSION['role']) && $_SESSION['role'] === $role;
}

function require_login($role) {
    if (!isLoggedIn($role)) {
        redirect($role === 'employee' ? 'emp_login.php' : 'login.php');
    }
}

function flash($msg, $type = 'ok') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function redirect($url) { header('Location: ' . $url); exit; }
function money($x) { return '$' . number_format((float)$x, 2); }
