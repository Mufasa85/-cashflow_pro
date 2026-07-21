<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    logAction('deconnexion', 'User ID: ' . $_SESSION['user_id']);
}

session_destroy();
header('Location: login.php');
exit;
?>
