<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

function require_role($role) {
    if ($_SESSION['role'] !== $role) {
        header('Location: ../index.php');
        exit;
    }
}
?>