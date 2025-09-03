<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($csrf_token)) {
        $message = '无效的请求，请刷新页面重试。';
        $message_type = 'danger';
    } elseif (empty($username) || empty($password)) {
        $message = '用户名和密码不能为空。';
        $message_type = 'danger';
    } else {
        $result = loginUser($username, $password);
        if ($result['success']) {
            header('Location: dashboard.php');
            exit;
        } else {
            $message = $result['message'];
            $message_type = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户登录 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #4361ee; --primary-hover: #3a56d4; --secondary: #f8f9fa; --text: #212529; --text-light: #6c757d; --border: #dee2e6; --white: #ffffff; --error: #dc3545; --error-bg: #f8d7da; --success: #28a745; --success-bg: #d4edda; --radius: 12px; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%); display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .auth-container { background-color: var(--white); padding: 2.5rem; border-radius: var(--radius); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08); width: 100%; max-width: 480px; animation: fadeInUp 0.6s ease; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .auth-header { text-align: center; margin-bottom: 2rem; }
        .auth-header h1 { color: var(--text); margin-bottom: 0.5rem; font-size: 1.75rem; }
        .auth-header p { color: var(--text-light); font-size: 1rem; }
        .auth-header p a { color: var(--primary); text-decoration: none; font-weight: 600; }
        .form-group { margin-bottom: 1.5rem; position: relative; }
        .form-control { width: 100%; padding: 1rem 1.25rem; border: 1px solid var(--border); border-radius: 8px; font-size: 1rem; transition: all 0.3s ease; }
        .form-control:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.15); }
        .btn { display: block; width: 100%; padding: 1rem; border-radius: 8px; font-weight: 600; text-align: center; cursor: pointer; transition: all 0.3s ease; border: none; font-size: 1rem; color: var(--white); background: linear-gradient(90deg, var(--primary), #4895ef); }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(67, 97, 238, 0.4); }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 500; }
        .alert-danger { background-color: var(--error-bg); color: #721c24; border: 1px solid #f5c6cb; }
        .footer { text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-light); }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <h1>登录到您的账户</h1>
            <p>还没有账户? <a href="register.php">立即注册</a></p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <div class="form-group">
                <input type="text" name="username" class="form-control" placeholder="用户名或邮箱" required>
            </div>
            <div class="form-group">
                <input type="password" name="password" class="form-control" placeholder="密码" required>
            </div>
            <button type="submit" class="btn">安全登录</button>
        </form>

        <div class="footer">
            © <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>
        </div>
    </div>
</body>
</html>