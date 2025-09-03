<?php
require_once 'config.php';
checkAdminLogin();

adminLogout();

header('Location: login.php');
exit;
?>