<?php
require_once __DIR__ . '/../src/model/auth.php';
if (is_logged_in()) {
    $roles = get_user_roles();
    if (in_array('seller', $roles, true) || in_array('admin', $roles, true)) {
        header('Location: ./admin/pages/index.php');
        exit;
    }
    header('Location: ./commerce/pages/index.html');
    exit;
}
header('Location: ./login.php');
exit;
?>