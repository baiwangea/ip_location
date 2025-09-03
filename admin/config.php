<?php
if (session_status() == PHP_SESSION_NONE) {
    session_name('admin_session');
    session_start();
}

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/functions.php';

define('ADMIN_LOGIN_EXPIRE', 3600 * 2);

function checkAdminLogin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: login.php');
        exit;
    }
    
    if (isset($_SESSION['admin_login_time']) && (time() - $_SESSION['admin_login_time']) > ADMIN_LOGIN_EXPIRE) {
        adminLogout();
        header('Location: login.php?msg=expired');
        exit;
    }
    
    $_SESSION['admin_login_time'] = time();
}

function adminLogin($username, $password) {
    $adminUsername = getSetting('admin_username', 'admin');
    $adminPassword = getSetting('admin_password', '123456');
    
    if ($username === $adminUsername && $password === $adminPassword) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_login_time'] = time();
        $_SESSION['admin_username'] = $username;
        $_SESSION['admin_id'] = 0;
        
        logAdminAction('管理员登录', '登录成功');
        return true;
    }
    
    return false;
}

function adminLogout() {
    logAdminAction('管理员退出', '正常退出');
    
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
?>