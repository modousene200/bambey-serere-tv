<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../admin/login.php?redirect=1');
    exit();
}

if (!defined('DUREE_SESSION')) {
    define('DUREE_SESSION', 1800);
}

if (isset($_SESSION['derniere_activite'])) {
    $inactivite = time() - $_SESSION['derniere_activite'];
    if ($inactivite > DUREE_SESSION) {
        session_unset();
        session_destroy();
        header('Location: ../admin/login.php?expire=1');
        exit();
    }
}

$_SESSION['derniere_activite'] = time();
