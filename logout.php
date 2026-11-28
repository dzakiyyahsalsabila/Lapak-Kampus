<?php
require_once 'includes/app.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
verify_csrf();
$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
