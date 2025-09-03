<?php
require_once 'config.php';
checkAdminLogin();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['settings'])) {
        $settings = $_POST['settings'];
        
        $new_password = $settings['admin_password'] ?? '';
        unset($settings['admin_password']);

        if (updateSystemSettings($settings)) {
             $message = '系统设置已成功更新！';
             $message_type = 'success';
        } else {
             $message = '设置更新失败，请重试。';
             $message_type = 'danger';
        }

        if (!empty($new_password)) {
            if (strlen($new_password) < 6) {
                $message .= ' 管理员密码更新失败：长度不能少于6位。';
                $message_type = 'danger';
            } else {
                if(updateSetting('admin_password', $new_password)) {
                    $message .= ' 管理员密码已更新。';
                } else {
                    $message .= ' 管理员密码更新失败。';
                    $message_type = 'danger';
                }
            }
        }
    }
}

$settings_data = getSystemSettings();
$settings_map = [];
foreach ($settings_data as $setting) {
    $settings_map[$setting['setting_key']] = $setting['setting_value'];
}

$page_title = '系统设置';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #4361ee; --primary-dark: #3f37c9; --success: #28a745; --danger: #f72585; --warning: #f8961e; --light: #f8f9fa; --dark: #212529; --gray: #6c757d; --border-color: #e9ecef; --sidebar-bg: #2c3e50; --sidebar-text: #ecf0f1; --sidebar-active: var(--primary); --content-bg: #f5f7fa; }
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
        .btn { padding: 0.65rem 1.25rem; border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; transition: all 0.3s ease; border: none; cursor: pointer; font-size: 0.9rem; gap: 0.5rem; white-space: nowrap; }
        .btn-primary { background-color: var(--primary); color: white; }
        .btn-primary:hover { background-color: var(--primary-dark); transform: translateY(-2px); }
        .btn-danger { background-color: var(--danger); color: white; }
        .card { background-color: white; border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); margin-bottom: 1.5rem; border: 1px solid var(--border-color); overflow: hidden; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 0.5rem; color: var(--dark); }
        .form-group small { color: var(--gray); font-size: 0.85rem; }
        .form-control { width: 100%; padding: 0.75rem 1rem; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s; background-color: var(--light); }
        .form-control:focus { border-color: var(--primary); outline: none; background-color: white; }
        .alert { padding: 1rem; border-radius: 8px; margin: 0 1.5rem 1.5rem; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .tab-container { display: flex; border-bottom: 1px solid var(--border-color); }
        .tab-link { padding: 1rem 1.5rem; cursor: pointer; font-weight: 600; color: var(--gray); border-bottom: 3px solid transparent; transition: all 0.3s ease; }
        .tab-link.active { color: var(--primary); border-bottom-color: var(--primary); }
        .tab-content { display: none; padding: 1.5rem; animation: fadeIn 0.5s; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .input-group { display: flex; }
        .input-group .input-group-text { background-color: var(--light); border: 1px solid #ddd; padding: 0 1rem; border-right: none; border-radius: 8px 0 0 8px; }
        .input-group .form-control { border-radius: 0 8px 8px 0; }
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
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="card">
                    <div class="tab-container">
                        <div class="tab-link active" onclick="openTab(event, 'basic')">基础设置</div>
                        <div class="tab-link" onclick="openTab(event, 'commission')">分销与提现</div>
                        <div class="tab-link" onclick="openTab(event, 'api')">API & 跳转</div>
                    </div>
                    <div id="basic" class="tab-content active">
                        <div class="form-group"><label for="admin_username">管理员用户名</label><input type="text" id="admin_username" name="settings[admin_username]" class="form-control" value="<?php echo htmlspecialchars($settings_map['admin_username'] ?? 'admin'); ?>"><small>用于登录后台的管理员账号。</small></div>
                        <div class="form-group"><label for="admin_password">管理员密码</label><input type="password" id="admin_password" name="settings[admin_password]" class="form-control" placeholder="留空表示不修改"><small>登录后台的密码，请确保密码足够复杂。至少6位字符。</small></div>
                    </div>
                    <div id="commission" class="tab-content">
                        <div class="form-group"><label for="location_price">单次定位价格</label><div class="input-group"><span class="input-group-text">¥</span><input type="number" step="0.01" id="location_price" name="settings[location_price]" class="form-control" value="<?php echo htmlspecialchars($settings_map['location_price'] ?? '1.00'); ?>"></div><small>每次成功定位后，用于计算分销佣金的基础价格。</small></div>
                        <div class="form-group"><label for="commission_level_1">一级分销佣金比例</label><div class="input-group"><input type="number" step="1" id="commission_level_1" name="settings[commission_level_1]" class="form-control" value="<?php echo htmlspecialchars($settings_map['commission_level_1'] ?? '30'); ?>"><span class="input-group-text">%</span></div><small>直接推荐的用户产生消费时，推荐人获得的分成比例。</small></div>
                        <div class="form-group"><label for="commission_level_2">二级分销佣金比例</label><div class="input-group"><input type="number" step="1" id="commission_level_2" name="settings[commission_level_2]" class="form-control" value="<?php echo htmlspecialchars($settings_map['commission_level_2'] ?? '20'); ?>"><span class="input-group-text">%</span></div><small>二级下线用户产生消费时，推荐人获得的分成比例。</small></div>
                        <div class="form-group"><label for="commission_level_3">三级分销佣金比例</label><div class="input-group"><input type="number" step="1" id="commission_level_3" name="settings[commission_level_3]" class="form-control" value="<?php echo htmlspecialchars($settings_map['commission_level_3'] ?? '10'); ?>"><span class="input-group-text">%</span></div><small>三级下线用户产生消费时，推荐人获得的分成比例。</small></div>
                        <hr style="margin: 2rem 0; border: none; border-top: 1px solid var(--border-color);">
                        <div class="form-group"><label for="min_withdrawal">最低提现金额</label><div class="input-group"><span class="input-group-text">¥</span><input type="number" step="0.01" id="min_withdrawal" name="settings[min_withdrawal]" class="form-control" value="<?php echo htmlspecialchars($settings_map['min_withdrawal'] ?? '10.00'); ?>"></div><small>用户申请提现时，允许的最低金额。</small></div>
                        <div class="form-group"><label for="withdrawal_fee">提现手续费</label><div class="input-group"><span class="input-group-text">¥</span><input type="number" step="0.01" id="withdrawal_fee" name="settings[withdrawal_fee]" class="form-control" value="<?php echo htmlspecialchars($settings_map['withdrawal_fee'] ?? '1.00'); ?>"></div><small>每笔提现将扣除的固定手续费。</small></div>
                    </div>
                    <div id="api" class="tab-content">
                        <div class="form-group"><label for="amap_key">高德地图API Key</label><input type="text" id="amap_key" name="settings[amap_key]" class="form-control" value="<?php echo htmlspecialchars($settings_map['amap_key'] ?? ''); ?>"><small>请在高德开放平台申请Web服务API Key，用于逆地址解析（将经纬度转换为地址）。</small></div>
                        <div class="form-group"><label for="redirect_url">全局跳转URL</label><input type="url" id="redirect_url" name="settings[redirect_url]" class="form-control" value="<?php echo htmlspecialchars($settings_map['redirect_url'] ?? ''); ?>" placeholder="https://example.com"><small>用户获取位置成功后将自动跳转到此链接。留空则不跳转。</small></div>
                    </div>
                </div>
                <div style="padding: 1.5rem; background-color: var(--light); border-top: 1px solid var(--border-color); text-align: right;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> 保存设置</button>
                </div>
            </form>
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