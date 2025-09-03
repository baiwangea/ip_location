<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (isLoggedIn()) {
    // 清除所有 session 變數
    $_SESSION = array();

    // 如果有的話，刪除 session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // 最後銷毀 session
    session_destroy();
}
header('Location: login.php');
exit;