<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function checkAdminLogin()
{
    if (!isset($_SESSION['admin_id'])) {
        header("Location: ../admin/login.php");
        exit();
    }
}
?>
