<?php
require_once __DIR__ . '/../src/model/auth.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
do_logout();
header('Location: login.php');
exit;
?>