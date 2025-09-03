<?php
require_once 'config.php';
checkAdminLogin();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$action = isset($_POST['action']) ? $_POST['action'] : '';
$userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$status = isset($_POST['status']) ? (int)$_POST['status'] : 0;
$message = '';
$message_type = '';

if ($action === 'update_status' && $userId > 0) {
    if (updateUserStatus($userId, $status)) {
        $message = '用户状态更新成功！';
        $message_type = 'success';
    } else {
        $message = '用户状态更新失败。';
        $message_type = 'danger';
    }
}

$usersData = getUsers($search, $page);
$users = $usersData['data'];
$pagination = $usersData['pagination'];

$page_title = '用户管理';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #4361ee; --primary-dark: #3f37c9; --success: #4cc9f0; --danger: #f72585; --warning: #f8961e; --light: #f8f9fa; --dark: #212529; --gray: #6c757d; --border-color: #e9ecef; --sidebar-bg: #2c3e50; --sidebar-text: #ecf0f1; --sidebar-active: var(--primary); --content-bg: #f5f7fa; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: var(--content-bg); color: var(--dark); line-height: 1.6; display: flex; }
        .sidebar { width: 260px; background-color: var(--sidebar-bg); color: var(--sidebar-text); position: fixed; top: 0; left: 0; height: 100%; padding-top: 20px; transition: transform 0.3s ease; z-index: 100; display: flex; flex-direction: column; }
        .sidebar-header { padding: 0 20px 20px 20px; text-align: center; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar-header h2 { color: white; font-size: 1.5rem; display: flex; align-items: center; justify-content: center; gap: 10px; }
        .sidebar-nav { flex-grow: 1; overflow-y: auto; }
        .sidebar-nav ul { list-style: none; padding: 20px 0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 15px; padding: 15px 25px; color: var(--sidebar-text); text-decoration: none; transition: background-color 0.3s ease, color 0.3s ease; font-size: 1rem; border-left: 4px solid transparent; }
        .sidebar-nav li a:hover { background-color: rgba(255, 255, 255, 0.05); }
        .sidebar-nav li.active a { background-color: var(--sidebar-active); color: white; font-weight: 600; border-left-color: var(--success); }
        .sidebar-nav li a .fa-fw { width: 20px; text-align: center; }
        .sidebar-footer { padding: 20px; text-align: center; font-size: 0.8rem; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        .main-content { margin-left: 260px; width: calc(100% - 260px); transition: margin-left 0.3s ease, width 0.3s ease; padding: 1.5rem; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; background-color: white; padding: 1rem 1.5rem; border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); }
        .header h1 { color: var(--primary); font-weight: 600; font-size: 1.5rem; margin: 0; }
        .menu-toggle { display: none; font-size: 1.5rem; background: none; border: none; cursor: pointer; color: var(--dark); }
        .header-actions { display: flex; align-items: center; gap: 1rem; }
        @media (max-width: 992px) { .sidebar { transform: translateX(-100%); } .sidebar.active { transform: translateX(0); box-shadow: 5px 0 15px rgba(0,0,0,0.2); } .main-content { margin-left: 0; width: 100%; } .menu-toggle { display: block; } .backdrop { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 99; display: none; } .backdrop.active { display: block; } }
        .btn { padding: 0.65rem 1.25rem; border-radius: 8px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; transition: all 0.3s ease; border: none; cursor: pointer; font-size: 0.9rem; gap: 0.5rem; white-space: nowrap; }
        .btn-sm { padding: 0.4rem 0.8rem; font-size: 0.8rem; }
        .btn-primary { background-color: var(--primary); color: white; }
        .btn-primary:hover { background-color: var(--primary-dark); }
        .btn-danger { background-color: var(--danger); color: white; }
        .btn-danger:hover { background-color: #b5179e; }
        .btn-success { background-color: var(--success); color: var(--dark); }
        .btn-success:hover { background-color: #4895ef; }
        .card { background-color: white; border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); padding: 1.5rem; margin-bottom: 1.5rem; border: 1px solid var(--border-color); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color); }
        .card-title { font-size: 1.25rem; margin: 0; color: var(--dark); font-weight: 600; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
        th { background-color: #f8f9fa; font-weight: 600; color: var(--dark); white-space: nowrap; }
        tr:hover { background-color: rgba(67, 97, 238, 0.05); }
        .badge { display: inline-block; padding: 0.35em 0.65em; font-size: 75%; font-weight: 700; line-height: 1; color: #fff; text-align: center; white-space: nowrap; vertical-align: baseline; border-radius: .25rem; }
        .badge-success { background-color: #28a745; }
        .badge-danger { background-color: #dc3545; }
        .badge-warning { background-color: var(--warning); color: white; }
        .search-form { display: flex; gap: 1rem; margin-bottom: 1rem; }
        .form-control { width: 100%; padding: 0.65rem 1rem; border: 1px solid #ddd; border-radius: 8px; font-size: 0.9rem; transition: border-color 0.3s; }
        .form-control:focus { border-color: var(--primary); outline: none; }
        .pagination { display: flex; justify-content: center; align-items: center; margin-top: 1.5rem; gap: 0.5rem; }
        .pagination a, .pagination span { padding: 0.5rem 1rem; border: 1px solid var(--border-color); text-decoration: none; color: var(--primary); background-color: white; border-radius: 5px; transition: all 0.2s; }
        .pagination a:hover { background-color: var(--primary); color: white; }
        .pagination .current { background-color: var(--primary); color: white; font-weight: bold; cursor: default; }
        .pagination .disabled { color: var(--gray); background-color: var(--light); cursor: not-allowed; }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; color: white; }
        .alert-success { background-color: var(--success); }
        .alert-danger { background-color: var(--danger); }
    </style>
</head>
<body>
    <?php include '_sidebar.php'; ?>
    <div class="backdrop" id="backdrop"></div>
    <div class="main-content" id="main-content">
        <header class="header">
            <div style="display: flex; align-items: center;">
                <button class="menu-toggle" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <h1 style="margin-left: 1rem;"><?php echo $page_title; ?></h1>
            </div>
            <div class="header-actions">
                <span style="color: var(--gray);">欢迎, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> 退出登录</a>
            </div>
        </header>

        <main>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">用户列表</h2>
                    <form method="get" class="search-form" style="width: 40%;">
                        <input type="text" name="search" class="form-control" placeholder="搜索用户名/邮箱/手机号/推荐码..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">搜索</button>
                    </form>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>用户名</th>
                                <th>联系方式</th>
                                <th>余额</th>
                                <th>下级数</th>
                                <th>状态</th>
                                <th>注册时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr><td colspan="8" style="text-align: center; padding: 2rem;">没有找到符合条件的用户。</td></tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($user['username']); ?></strong><br>
                                            <small style="color: var(--gray);">推荐码: <?php echo htmlspecialchars($user['referral_code']); ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($user['email']); ?><br>
                                            <small style="color: var(--gray);"><?php echo htmlspecialchars($user['phone'] ?: '未设置手机'); ?></small>
                                        </td>
                                        <td><span class="badge badge-warning">¥ <?php echo number_format($user['balance'], 2); ?></span></td>
                                        <td>
                                            <span title="总下级数"><?php echo $user['referral_count']; ?></span>
                                        </td>
                                        <td>
                                            <form method="post" style="display: inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="status" value="<?php echo $user['status'] == 1 ? 0 : 1; ?>">
                                                <button type="submit" class="badge <?php echo $user['status'] == 1 ? 'badge-success' : 'badge-danger'; ?>" style="border:none; cursor:pointer;">
                                                    <?php echo $user['status'] == 1 ? '正常' : '禁用'; ?>
                                                </button>
                                            </form>
                                        </td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <a href="user_detail.php?id=<?php echo $user['id']; ?>" class="btn btn-primary btn-sm">详情</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pagination">
                    <?php if ($pagination['hasPrev']): ?>
                        <a href="?page=<?php echo $pagination['page'] - 1; ?>&search=<?php echo urlencode($search); ?>">« 上一页</a>
                    <?php else: ?>
                        <span class="disabled">« 上一页</span>
                    <?php endif; ?>

                    <span class="current"><?php echo $pagination['page']; ?> / <?php echo $pagination['totalPages']; ?></span>

                    <?php if ($pagination['hasNext']): ?>
                        <a href="?page=<?php echo $pagination['page'] + 1; ?>&search=<?php echo urlencode($search); ?>">下一页 »</a>
                    <?php else: ?>
                        <span class="disabled">下一页 »</span>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menu-toggle');
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('backdrop');
        function toggleSidebar() { sidebar.classList.toggle('active'); backdrop.classList.toggle('active'); document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : ''; }
        menuToggle.addEventListener('click', toggleSidebar);
        backdrop.addEventListener('click', toggleSidebar);
    });
    </script>
</body>
</html>