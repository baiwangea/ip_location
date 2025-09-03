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
$ref_code = isset($_GET['ref']) ? htmlspecialchars(trim($_GET['ref'])) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $referral_code = $_POST['referral_code'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($csrf_token)) {
        $message = '无效的请求，请刷新页面重试。';
        $message_type = 'danger';
    } elseif (empty($username) || empty($email) || empty($password)) {
        $message = '用户名、邮箱和密码不能为空。';
        $message_type = 'danger';
    } elseif (strlen($password) < 6) {
        $message = '密码长度不能少于6位。';
        $message_type = 'danger';
    } elseif ($password !== $password_confirm) {
        $message = '两次输入的密码不一致。';
        $message_type = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '请输入有效的邮箱地址。';
        $message_type = 'danger';
    } else {
        $result = registerUser($username, $password, $email, $phone, $referral_code);
        if ($result['success']) {
            $message = '注册成功！正在跳转到登录页面...';
            $message_type = 'success';
            header('Refresh: 3; url=login.php');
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
    <title>用户注册 - <?php echo SITE_NAME; ?></title>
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
        .alert-success { background-color: var(--success-bg); color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background-color: var(--error-bg); color: #721c24; border: 1px solid #f5c6cb; }
        .footer { text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-light); }

        /* 新增的响应式样式 */
        @media (max-width: 576px) {
            body { padding: 10px; }
            .auth-container {
                padding: 1.5rem;
            }
            .auth-header h1 {
                font-size: 1.5rem;
            }
            .form-control {
                padding: 0.8rem 1rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <h1>创建您的账户</h1>
            <p>已经有账户了? <a href="login.php">立即登录</a></p>
        </div>
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <div class="form-group"><input type="text" name="username" class="form-control" placeholder="用户名" required></div>
            <div class="form-group"><input type="email" name="email" class="form-control" placeholder="电子邮箱" required></div>
            <div class="form-group"><input type="password" name="password" class="form-control" placeholder="密码 (至少6位)" required></div>
            <div class="form-group"><input type="password" name="password_confirm" class="form-control" placeholder="确认密码" required></div>
            <div class="form-group"><input type="text" name="phone" class="form-control" placeholder="手机号 (可选)"></div>
            <div class="form-group"><input type="text" name="referral_code" class="form-control" placeholder="推荐码 (可选)" value="<?php echo htmlspecialchars($ref_code); ?>"></div>
            <button type="submit" class="btn">立即注册</button>
        </form>
        <div class="footer">© <?php echo date('Y'); ?> <?php echo SITE_NAME; ?></div>
    </div>
</body>
</html>