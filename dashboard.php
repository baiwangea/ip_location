<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = getCurrentUser();
if (!$user) {
    session_destroy();
    header('Location: login.php?msg=session_error');
    exit;
}

// --- 关键修复 1: 预先计算所有数据 ---
$referralLink = getUserReferralLink($user['id']);
$level1_referrals = getUserReferrals($user['id']);
$commission_records = getCommissionRecords($user['id']);
$withdrawal_records = getWithdrawalRecordsForUser($user['id']);

// 预先获取直推下级人数，避免在HTML中调用数据库
$directReferralResult = db()->fetchRow("SELECT COUNT(*) as count FROM users WHERE referrer_id = ?", [$user['id']]);
$directReferralCount = $directReferralResult ? $directReferralResult['count'] : 0;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'withdraw') {
    $amount = (float)($_POST['amount'] ?? 0);
    $method = $_POST['method'] ?? '';
    $account = $_POST['account'] ?? '';
    $real_name = $_POST['real_name'] ?? '';
    $withdraw_result = requestWithdrawal($user['id'], $amount, $method, $account, $real_name);
    header('Location: dashboard.php?msg=' . urlencode($withdraw_result['message']) . '&type=' . ($withdraw_result['success'] ? 'success' : 'danger'));
    exit;
}

$message = $_GET['msg'] ?? '';
$message_type = $_GET['type'] ?? '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户中心 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #4361ee; --secondary: #f8f9fa; --success: #28a745; --danger: #dc3545; --warning: #ffc107; --dark: #212529; --gray: #6c757d; --light-gray: #f1f3f5; --white: #ffffff; --radius: 12px; --border: #dee2e6; }
        body { font-family: 'Inter', sans-serif; background-color: var(--light-gray); color: var(--dark); margin: 0; }
        .dashboard-container { display: flex; min-height: 100vh; position: relative; }
        .sidebar { width: 250px; background-color: var(--white); box-shadow: 2px 0 10px rgba(0,0,0,0.05); display: flex; flex-direction: column; padding: 1.5rem; transition: transform 0.3s ease-in-out; z-index: 1000; position: fixed; top: 0; left: 0; height: 100%; }
        .header-bar { display: none; }
        .main-content { flex-grow: 1; padding: 2rem; margin-left: 300px; transition: margin-left 0.3s ease-in-out; }
        .sidebar-header { text-align: center; margin-bottom: 2rem; }
        .sidebar-header h2 { color: var(--primary); }
        .sidebar-nav ul { list-style: none; padding: 0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 1rem; padding: 1rem; text-decoration: none; color: var(--dark); font-weight: 500; border-radius: 8px; margin-bottom: 0.5rem; transition: all 0.2s; }
        .sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary); color: var(--white); }
        .card { background-color: var(--white); border-radius: var(--radius); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem; }
        .stat-card { text-align: center; }
        .stat-card .value { font-size: 2rem; font-weight: 700; color: var(--primary); }
        .stat-card .label { color: var(--gray); font-size: 1rem; }
        .referral-link-box { display: flex; align-items: center; background-color: var(--light-gray); border-radius: 8px; padding: 0.5rem; }
        .referral-link-box input { flex-grow: 1; border: none; background: transparent; font-size: 1rem; padding: 0.5rem; outline: none; }
        .copy-btn { padding: 0.75rem 1.25rem; border: none; background-color: var(--primary); color: var(--white); border-radius: 8px; cursor: pointer; }
        .tab-container { display: flex; border-bottom: 2px solid var(--light-gray); margin-bottom: 1.5rem; overflow-x: auto; }
        .tab-link { padding: 0.75rem 1.5rem; cursor: pointer; font-weight: 600; color: var(--gray); border-bottom: 3px solid transparent; white-space: nowrap; }
        .tab-link.active { color: var(--primary); border-bottom-color: var(--primary); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--light-gray); }
        th { font-weight: 600; color: var(--gray); }
        .modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4); }
        .modal-content { background-color: #fefefe; margin: 10% auto; padding: 2rem; border-radius: var(--radius); width: 90%; max-width: 500px; position: relative; }
        .close-btn { color: #aaa; position: absolute; top: 1rem; right: 1.5rem; font-size: 28px; font-weight: bold; cursor: pointer; }
        .form-group { margin-bottom: 1rem; }
        .form-control { width: 100%; padding: 0.75rem; border-radius: 8px; border: 1px solid var(--border); box-sizing: border-box; }
        .btn { padding: 0.75rem 1.5rem; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; }
        .btn-primary { background-color: var(--primary); color: var(--white); }
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .alert-success { background-color: #d4edda; color: #155724; }
        .alert-danger { background-color: #f8d7da; color: #721c24; }
        .backdrop { display: none; }
        
        /* --- 关键修复 2: 响应式布局 --- */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .header-bar { display: flex; justify-content: space-between; align-items: center; background: var(--white); padding: 1rem; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
            .menu-toggle { font-size: 1.5rem; background: none; border: none; cursor: pointer; }
            .backdrop { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999; }
            .backdrop.active { display: block; }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2><?php echo SITE_NAME; ?></h2>
                <p>欢迎, <strong><?php echo htmlspecialchars($user['username']); ?></strong></p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="#" class="active"><i class="fas fa-tachometer-alt fa-fw"></i> 仪表盘</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt fa-fw"></i> 退出登录</a></li>
                </ul>
            </nav>
        </aside>

        <div class="backdrop" id="backdrop"></div>

        <div class="main-content">
            <header class="header-bar">
                <button class="menu-toggle" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <h1>用户中心</h1>
            </header>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <div class="card stats-grid">
                <div class="stat-card"><div class="value">¥ <?php echo number_format($user['balance'], 2); ?></div><div class="label">可用余额</div></div>
                <div class="stat-card"><div class="value">¥ <?php echo number_format($user['total_commission'], 2); ?></div><div class="label">累计佣金</div></div>
                <div class="stat-card"><div class="value"><?php echo $directReferralCount; ?></div><div class="label">直推下级</div></div>
                <div class="stat-card"><button class="btn btn-primary" id="withdrawBtn">申请提现</button></div>
            </div>

            <div class="card">
                <h2>您的专属推广链接</h2>
                <div class="referral-link-box"><input type="text" value="<?php echo $referralLink; ?>" id="referralLinkInput" readonly><button class="copy-btn" onclick="copyLink()">复制</button></div>
            </div>

            <div class="card">
                <div class="tab-container">
                    <div class="tab-link active" onclick="openTab(event, 'referrals')">我的下级</div>
                    <div class="tab-link" onclick="openTab(event, 'commissions')">佣金记录</div>
                    <div class="tab-link" onclick="openTab(event, 'withdrawals')">提现记录</div>
                </div>
                <div id="referrals" class="tab-content active"><div class="table-responsive"><table><thead><tr><th>用户名</th><th>注册时间</th></tr></thead><tbody><?php if(empty($level1_referrals['data'])): ?><tr><td colspan="2" style="text-align:center;">暂无下级</td></tr><?php else: ?><?php foreach($level1_referrals['data'] as $ref): ?><tr><td><?php echo htmlspecialchars($ref['username']); ?></td><td><?php echo date('Y-m-d H:i', strtotime($ref['created_at'])); ?></td></tr><?php endforeach; ?><?php endif; ?></tbody></table></div></div>
                <div id="commissions" class="tab-content"><div class="table-responsive"><table><thead><tr><th>来源</th><th>金额</th><th>时间</th></tr></thead><tbody><?php if(empty($commission_records['data'])): ?><tr><td colspan="3" style="text-align:center;">暂无记录</td></tr><?php else: ?><?php foreach($commission_records['data'] as $com): ?><tr><td>来自用户 <?php echo htmlspecialchars($com['from_username']); ?></td><td>+ ¥<?php echo number_format($com['amount'], 2); ?></td><td><?php echo date('Y-m-d H:i', strtotime($com['created_at'])); ?></td></tr><?php endforeach; ?><?php endif; ?></tbody></table></div></div>
                <div id="withdrawals" class="tab-content"><div class="table-responsive"><table><thead><tr><th>金额</th><th>方式</th><th>状态</th><th>时间</th></tr></thead><tbody><?php if(empty($withdrawal_records['data'])): ?><tr><td colspan="4" style="text-align:center;">暂无记录</td></tr><?php else: ?><?php foreach($withdrawal_records['data'] as $wd): ?><tr><td>¥<?php echo number_format($wd['amount'], 2); ?></td><td><?php echo htmlspecialchars($wd['method']); ?></td><td><?php if ($wd['status'] == 0) echo '处理中'; elseif ($wd['status'] == 1) echo '已到账'; else echo '已拒绝'; ?></td><td><?php echo date('Y-m-d H:i', strtotime($wd['created_at'])); ?></td></tr><?php endforeach; ?><?php endif; ?></tbody></table></div></div>
            </div>
        </div>
    </div>

    <div id="withdrawModal" class="modal">
      <div class="modal-content"><span class="close-btn">&times;</span><h2>申请提现</h2><p>当前可提现余额: ¥ <?php echo number_format($user['balance'], 2); ?></p><form method="post"><input type="hidden" name="action" value="withdraw"><div class="form-group"><label>提现金额</label><input type="number" name="amount" class="form-control" step="0.01" max="<?php echo $user['balance']; ?>" required></div><div class="form-group"><label>提现方式 (如: 支付宝)</label><input type="text" name="method" class="form-control" required></div><div class="form-group"><label>收款账户</label><input type="text" name="account" class="form-control" required></div><div class="form-group"><label>真实姓名</label><input type="text" name="real_name" class="form-control" required></div><button type="submit" class="btn btn-primary">确认提交</button></form></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menu-toggle');
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('backdrop');
            function toggleSidebar() { sidebar.classList.toggle('active'); backdrop.classList.toggle('active'); }
            if(menuToggle) { menuToggle.addEventListener('click', toggleSidebar); }
            if(backdrop) { backdrop.addEventListener('click', toggleSidebar); }
        });
        function openTab(evt, tabName) { var i, tabcontent, tablinks; tabcontent = document.getElementsByClassName("tab-content"); for (i = 0; i < tabcontent.length; i++) { tabcontent[i].style.display = "none"; } tablinks = document.getElementsByClassName("tab-link"); for (i = 0; i < tablinks.length; i++) { tablinks[i].className = tablinks[i].className.replace(" active", ""); } document.getElementById(tabName).style.display = "block"; evt.currentTarget.className += " active"; }
        function copyLink() { var copyText = document.getElementById("referralLinkInput"); copyText.select(); copyText.setSelectionRange(0, 99999); document.execCommand("copy"); alert("推广链接已复制到剪贴板"); }
        var modal = document.getElementById("withdrawModal"); var btn = document.getElementById("withdrawBtn"); var span = document.getElementsByClassName("close-btn")[0]; if(btn) { btn.onclick = function() { modal.style.display = "block"; } } if(span) { span.onclick = function() { modal.style.display = "none"; } } window.onclick = function(event) { if (event.target == modal) { modal.style.display = "none"; } }
    </script>
</body>
</html>