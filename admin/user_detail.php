<?php
require_once 'config.php';
checkAdminLogin();

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($userId === 0) {
    header('Location: users.php');
    exit;
}

$user = getUserDetail($userId);
if (!$user) {
    die('未找到该用户。');
}

$page_title = '用户详情 - ' . htmlspecialchars($user['username']);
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
        .btn-danger { background-color: var(--danger); color: white; }
        .card { background-color: white; border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); margin-bottom: 1.5rem; border: 1px solid var(--border-color); }
        .profile-header { display: flex; align-items: center; gap: 1.5rem; padding: 1.5rem; border-bottom: 1px solid var(--border-color); }
        .profile-avatar { width: 80px; height: 80px; border-radius: 50%; background-color: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; font-weight: bold; }
        .profile-info h2 { margin: 0 0 0.5rem 0; font-size: 1.75rem; }
        .profile-info .badge { font-size: 0.9rem; }
        .badge { display: inline-block; padding: 0.35em 0.65em; font-size: 75%; font-weight: 700; line-height: 1; color: #fff; text-align: center; white-space: nowrap; vertical-align: baseline; border-radius: .25rem; }
        .badge-success { background-color: #28a745; }
        .badge-danger { background-color: #dc3545; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1px; background-color: var(--border-color); }
        .stat-item { background-color: white; padding: 1rem; }
        .stat-item .label { color: var(--gray); font-size: 0.9rem; margin-bottom: 0.25rem; }
        .stat-item .value { font-size: 1.25rem; font-weight: 600; color: var(--dark); }
        .tab-container { display: flex; border-bottom: 1px solid var(--border-color); background-color: var(--light); }
        .tab-link { padding: 1rem 1.5rem; cursor: pointer; font-weight: 600; color: var(--gray); border-bottom: 3px solid transparent; }
        .tab-link.active { color: var(--primary); border-bottom-color: var(--primary); background-color: white; }
        .tab-content { display: none; padding: 1.5rem; animation: fadeIn 0.5s; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
        th { background-color: #f8f9fa; font-weight: 600; color: var(--dark); }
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
                <a href="users.php" class="btn btn-primary btn-sm"><i class="fas fa-arrow-left"></i> 返回列表</a>
                <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i></a>
            </div>
        </header>

        <main>
            <div class="card">
                <div class="profile-header">
                    <div class="profile-avatar"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></div>
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($user['username']); ?></h2>
                        <span class="badge <?php echo $user['status'] == 1 ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo $user['status'] == 1 ? '正常' : '禁用'; ?>
                        </span>
                    </div>
                </div>
                <div class="stats-grid">
                    <div class="stat-item"><div class="label">邮箱</div><div class="value"><?php echo htmlspecialchars($user['email']); ?></div></div>
                    <div class="stat-item"><div class="label">手机号</div><div class="value"><?php echo htmlspecialchars($user['phone'] ?: '未设置'); ?></div></div>
                    <div class="stat-item"><div class="label">当前余额</div><div class="value">¥ <?php echo number_format($user['balance'], 2); ?></div></div>
                    <div class="stat-item"><div class="label">累计佣金</div><div class="value">¥ <?php echo number_format($user['total_commission'], 2); ?></div></div>
                    <div class="stat-item"><div class="label">推荐码</div><div class="value"><?php echo htmlspecialchars($user['referral_code']); ?></div></div>
                    <div class="stat-item"><div class="label">推荐人</div><div class="value"><?php echo isset($user['referrer']) ? htmlspecialchars($user['referrer']['username']) . ' (ID: ' . $user['referrer']['id'] . ')' : '无'; ?></div></div>
                    <div class="stat-item"><div class="label">一级下线</div><div class="value"><?php echo $user['level1_count']; ?> 人</div></div>
                    <div class="stat-item"><div class="label">二级下线</div><div class="value"><?php echo $user['level2_count']; ?> 人</div></div>
                    <div class="stat-item"><div class="label">三级下线</div><div class="value"><?php echo $user['level3_count']; ?> 人</div></div>
                    <div class="stat-item"><div class="label">注册时间</div><div class="value"><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></div></div>
                </div>
            </div>

            <div class="card">
                <div class="tab-container">
                    <div class="tab-link active" onclick="openTab(event, 'referrals')">下级列表</div>
                    <div class="tab-link" onclick="openTab(event, 'commissions')">佣金记录</div>
                    <div class="tab-link" onclick="openTab(event, 'locations')">位置记录</div>
                </div>

                <div id="referrals" class="tab-content active">
                    <h3>下级用户列表</h3>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>ID</th><th>用户名</th><th>状态</th><th>注册时间</th></tr></thead>
                            <tbody>
                                <?php $referrals = getUserReferrals($userId)['data']; ?>
                                <?php if(empty($referrals)): ?>
                                    <tr><td colspan="4" style="text-align:center; padding: 2rem;">该用户暂无下级。</td></tr>
                                <?php else: ?>
                                    <?php foreach($referrals as $ref): ?>
                                    <tr>
                                        <td><?php echo $ref['id']; ?></td>
                                        <td><?php echo htmlspecialchars($ref['username']); ?></td>
                                        <td><span class="badge <?php echo $ref['status'] == 1 ? 'badge-success' : 'badge-danger'; ?>"><?php echo $ref['status'] == 1 ? '正常' : '禁用'; ?></span></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($ref['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="commissions" class="tab-content">
                    <h3>佣金收入记录</h3>
                     <div class="table-responsive">
                        <table>
                            <thead><tr><th>来源用户</th><th>级别</th><th>金额</th><th>状态</th><th>时间</th></tr></thead>
                            <tbody>
                                <?php $commissions = getCommissionRecords($userId)['data']; ?>
                                <?php if(empty($commissions)): ?>
                                    <tr><td colspan="5" style="text-align:center; padding: 2rem;">暂无佣金记录。</td></tr>
                                <?php else: ?>
                                    <?php foreach($commissions as $com): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($com['from_username']); ?></td>
                                        <td><?php echo $com['level']; ?> 级</td>
                                        <td>¥ <?php echo number_format($com['amount'], 2); ?></td>
                                        <td><?php echo $com['status'] == 1 ? '已结算' : '待结算'; ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($com['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="locations" class="tab-content">
                    <h3>位置获取记录</h3>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>IP地址</th><th>地理位置</th><th>时间</th></tr></thead>
                            <tbody>
                                <?php $locations = getLocationRecords('', 1, $userId)['data']; ?>
                                <?php if(empty($locations)): ?>
                                    <tr><td colspan="3" style="text-align:center; padding: 2rem;">暂无位置记录。</td></tr>
                                <?php else: ?>
                                    <?php foreach($locations as $loc): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($loc['ip']); ?></td>
                                        <td><?php echo htmlspecialchars($loc['location']); ?></td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($loc['created_at'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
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

    function openTab(evt, tabName) {
        var i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("tab-content");
        for (i = 0; i < tabcontent.length; i++) { tabcontent[i].style.display = "none"; }
        tablinks = document.getElementsByClassName("tab-link");
        for (i = 0; i < tablinks.length; i++) { tablinks[i].className = tablinks[i].className.replace(" active", ""); }
        document.getElementById(tabName).style.display = "block";
        evt.currentTarget.className += " active";
    }
    </script>
</body>
</html>