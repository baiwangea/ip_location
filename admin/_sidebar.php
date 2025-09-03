<?php
//后台共享侧边栏组件
?>
<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2><i class="fas fa-satellite-dish"></i> 定位系统</h2>
    </div>
    <div class="sidebar-nav">
        <ul>
            <?php
            $current_page = basename($_SERVER['PHP_SELF']);
            ?>
            <li class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <a href="index.php"><i class="fas fa-tachometer-alt fa-fw"></i> 仪表盘</a>
            </li>
            <li class="<?php echo ($current_page == 'users.php' || $current_page == 'user_detail.php') ? 'active' : ''; ?>">
                <a href="users.php"><i class="fas fa-users fa-fw"></i> 用户管理</a>
            </li>
            <li class="<?php echo ($current_page == 'locations.php') ? 'active' : ''; ?>">
                <a href="locations.php"><i class="fas fa-map-marked-alt fa-fw"></i> 位置记录</a>
            </li>
            <li class="<?php echo ($current_page == 'commissions.php') ? 'active' : ''; ?>">
                <a href="commissions.php"><i class="fas fa-sitemap fa-fw"></i> 分销管理</a>
            </li>
            <li class="<?php echo ($current_page == 'withdrawals.php') ? 'active' : ''; ?>">
                <a href="withdrawals.php"><i class="fas fa-hand-holding-usd fa-fw"></i> 提现管理</a>
            </li>
            <li class="<?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>">
                <a href="settings.php"><i class="fas fa-cogs fa-fw"></i> 系统设置</a>
            </li>
            <li class="<?php echo ($current_page == 'logs.php') ? 'active' : ''; ?>">
                <a href="logs.php"><i class="fas fa-clipboard-list fa-fw"></i> 操作日志</a>
            </li>
        </ul>
    </div>
    <div class="sidebar-footer">
        &copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>
    </div>
</nav>