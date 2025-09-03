<?php
require_once 'config.php';
checkAdminLogin();

$stats = getStatistics();
$latestLocations = getLocationRecords('', 1, null, 5)['data'];
$chartData = getChartData(7);
$amap_key = getSetting('amap_key', '');

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理仪表盘 - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .btn-danger { background-color: var(--danger); color: white; }
        .btn-danger:hover { background-color: #b5179e; transform: translateY(-2px); }
        .btn-outline { background-color: transparent; border: 1px solid var(--primary); color: var(--primary); }
        .btn-outline:hover { background-color: rgba(67, 97, 238, 0.1); }
        .card { background-color: white; border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); padding: 1.25rem; margin-bottom: 1.5rem; border: 1px solid var(--border-color); }
        .card-title { font-size: 1.25rem; margin-top: 0; margin-bottom: 1.25rem; color: var(--dark); font-weight: 600; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; }
        .stats-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem; }
        .stat-card { background-color: white; border-radius: 10px; padding: 1.5rem; text-align: left; transition: all 0.3s ease; border-left: 5px solid; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1); }
        .stat-card.primary { border-color: var(--primary); }
        .stat-card.success { border-color: var(--success); }
        .stat-card.warning { border-color: var(--warning); }
        .stat-card.danger { border-color: var(--danger); }
        .stat-value { font-size: 2rem; font-weight: 700; color: var(--dark); margin: 0.5rem 0; line-height: 1.2; }
        .stat-label { color: var(--gray); font-size: 0.9rem; font-weight: 500; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        th { background-color: #f8f9fa; font-weight: 600; color: var(--dark); }
        tr:hover { background-color: rgba(67, 97, 238, 0.05); }
        .badge { display: inline-block; padding: 0.35rem 0.65rem; font-size: 0.75rem; font-weight: 500; line-height: 1; text-align: center; white-space: nowrap; vertical-align: baseline; border-radius: 0.25rem; }
        .badge-primary { background-color: var(--primary); color: white; }
        .map-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 1000; justify-content: center; align-items: center; padding: 1rem; }
        .map-modal-content { background-color: white; padding: 1.5rem; border-radius: 10px; width: 90%; max-width: 1000px; max-height: 90vh; overflow-y: auto; position: relative; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
        .map-modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color); }
        .map-modal-title { font-size: 1.25rem; font-weight: 600; color: var(--dark); }
        .close-btn { background: none; border: none; font-size: 1.75rem; cursor: pointer; color: var(--gray); }
        .map-container { width: 100%; height: 50vh; min-height: 400px; margin-top: 1rem; border-radius: 8px; overflow: hidden; border: 1px solid var(--border-color); }
        .location-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .detail-item { background-color: var(--light); padding: 0.75rem; border-radius: 8px; }
        .detail-label { font-size: 0.8rem; color: var(--gray); margin-bottom: 0.25rem; }
        .detail-value { font-weight: 500; word-break: break-all; }
        .chart-container { height: 350px; }
    </style>
    <script src="https://webapi.amap.com/maps?v=2.0&key=<?php echo htmlspecialchars($amap_key); ?>"></script>
</head>
<body>
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-satellite-dish"></i> 定位系统</h2>
        </div>
        <div class="sidebar-nav">
            <ul>
                <li class="active"><a href="index.php"><i class="fas fa-tachometer-alt fa-fw"></i> 仪表盘</a></li>
                <li><a href="users.php"><i class="fas fa-users fa-fw"></i> 用户管理</a></li>
                <li><a href="locations.php"><i class="fas fa-map-marked-alt fa-fw"></i> 位置记录</a></li>
                <li><a href="commissions.php"><i class="fas fa-sitemap fa-fw"></i> 分销管理</a></li>
                <li><a href="withdrawals.php"><i class="fas fa-hand-holding-usd fa-fw"></i> 提现管理</a></li>
                <li><a href="settings.php"><i class="fas fa-cogs fa-fw"></i> 系统设置</a></li>
                <li><a href="logs.php"><i class="fas fa-clipboard-list fa-fw"></i> 操作日志</a></li>
            </ul>
        </div>
        <div class="sidebar-footer">
            &copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>
        </div>
    </nav>
    <div class="backdrop" id="backdrop"></div>
    <div class="main-content" id="main-content">
        <header class="header">
            <div style="display: flex; align-items: center;">
                <button class="menu-toggle" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <h1 style="margin-left: 1rem;">仪表盘</h1>
            </div>
            <div class="header-actions">
                <span style="color: var(--gray);">欢迎, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> 退出登录</a>
            </div>
        </header>
        <main>
            <div class="stats-container">
                <div class="stat-card primary"><div class="stat-value"><?php echo $stats['total_users']; ?></div><div class="stat-label">总用户数</div></div>
                <div class="stat-card success"><div class="stat-value"><?php echo $stats['today_users']; ?></div><div class="stat-label">今日新增用户</div></div>
                <div class="stat-card warning"><div class="stat-value"><?php echo $stats['total_locations']; ?></div><div class="stat-label">总定位次数</div></div>
                <div class="stat-card danger"><div class="stat-value"><?php echo $stats['pending_withdrawals']; ?></div><div class="stat-label">待处理提现</div></div>
            </div>
            <div class="card">
                <h2 class="card-title">最近7天数据趋势</h2>
                <div class="chart-container"><canvas id="trendsChart"></canvas></div>
            </div>
            <div class="card">
                <h2 class="card-title"><span><i class="fas fa-history"></i> 最新位置记录</span><a href="locations.php" class="btn btn-outline" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;">查看全部</a></h2>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>用户</th><th>IP 地址</th><th>地理位置</th><th>经纬度</th><th>记录时间</th><th>操作</th></tr></thead>
                        <tbody>
                            <?php if (empty($latestLocations)): ?>
                                <tr><td colspan="6" style="text-align: center; padding: 2rem; color: var(--gray);">暂无记录</td></tr>
                            <?php else: ?>
                                <?php foreach ($latestLocations as $loc): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($loc['username'] ?? '未知用户'); ?></td>
                                        <td><?php echo htmlspecialchars($loc['ip']); ?></td>
                                        <td><?php echo htmlspecialchars($loc['location']); ?></td>
                                        <td><?php if (!empty($loc['latitude']) && !empty($loc['longitude'])): ?><span class="badge badge-primary"><?php echo htmlspecialchars($loc['longitude']) . ', ' . htmlspecialchars($loc['latitude']); ?></span><?php else: ?><span style="color:var(--gray);">无数据</span><?php endif; ?></td>
                                        <td><?php echo formatTime($loc['created_at']); ?></td>
                                        <td><?php if (!empty($loc['latitude']) && !empty($loc['longitude'])): ?><button class="btn btn-primary" style="font-size: 0.8rem; padding: 0.4rem 0.8rem;" onclick="showLocationMap('<?php echo htmlspecialchars($loc['longitude'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($loc['latitude'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($loc['accuracy'] ?? '未知', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($loc['location'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($loc['ip'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars(date('Y-m-d H:i:s', strtotime($loc['created_at'])), ENT_QUOTES); ?>')"><i class="fas fa-map-marked-alt"></i> 查看</button><?php endif; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <div class="map-modal" id="mapModal">
        <div class="map-modal-content">
            <div class="map-modal-header"><div class="map-modal-title">位置详情</div><button class="close-btn" onclick="hideMapModal()">&times;</button></div>
            <div class="location-details" id="locationDetails"></div>
            <div class="map-container" id="mapContainer"></div>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menu-toggle');
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('backdrop');
        function toggleSidebar() { sidebar.classList.toggle('active'); backdrop.classList.toggle('active'); document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : ''; }
        menuToggle.addEventListener('click', toggleSidebar);
        backdrop.addEventListener('click', toggleSidebar);

        const ctx = document.getElementById('trendsChart').getContext('2d');
        const chartData = <?php echo json_encode($chartData); ?>;
        const labels = chartData.users.map(item => item.date.substring(5));
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    { label: '新增用户', data: chartData.users.map(item => item.count), borderColor: 'rgba(67, 97, 238, 1)', backgroundColor: 'rgba(67, 97, 238, 0.1)', borderWidth: 2, tension: 0.4, fill: true },
                    { label: '定位次数', data: chartData.locations.map(item => item.count), borderColor: 'rgba(76, 201, 240, 1)', backgroundColor: 'rgba(76, 201, 240, 0.1)', borderWidth: 2, tension: 0.4, fill: true },
                    { label: '分销佣金 (元)', data: chartData.commissions.map(item => item.amount), borderColor: 'rgba(248, 150, 30, 1)', backgroundColor: 'rgba(248, 150, 30, 0.1)', borderWidth: 2, tension: 0.4, fill: true, yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: '数量 (个)' }, grid: { color: 'rgba(0,0,0,0.05)' } },
                    y1: { beginAtZero: true, position: 'right', title: { display: true, text: '金额 (元)' }, grid: { drawOnChartArea: false } }
                },
                plugins: { legend: { position: 'top' }, tooltip: { mode: 'index', intersect: false } },
                interaction: { mode: 'index', intersect: false }
            }
        });
    });
    let mapInstance = null;
    function showLocationMap(longitude, latitude, accuracy, location, ip, time) {
        document.getElementById('locationDetails').innerHTML = `<div class="detail-item"><div class="detail-label">IP地址</div><div class="detail-value">${ip}</div></div><div class="detail-item"><div class="detail-label">地理位置</div><div class="detail-value">${location}</div></div><div class="detail-item"><div class="detail-label">经纬度</div><div class="detail-value">${longitude}, ${latitude}</div></div><div class="detail-item"><div class="detail-label">定位精度</div><div class="detail-value">±${accuracy}米</div></div><div class="detail-item"><div class="detail-label">记录时间</div><div class="detail-value">${time}</div></div>`;
        document.getElementById('mapModal').style.display = 'flex';
        setTimeout(() => {
            if (mapInstance) mapInstance.destroy();
            mapInstance = new AMap.Map('mapContainer', { zoom: 16, center: [parseFloat(longitude), parseFloat(latitude)] });
            const marker = new AMap.Marker({ position: new AMap.LngLat(parseFloat(longitude), parseFloat(latitude)), title: location });
            mapInstance.add(marker);
            if (accuracy !== '未知' && !isNaN(accuracy)) {
                const circle = new AMap.Circle({ center: new AMap.LngLat(parseFloat(longitude), parseFloat(latitude)), radius: parseInt(accuracy), strokeColor: '#4361ee', strokeOpacity: 0.8, strokeWeight: 2, fillColor: '#4361ee', fillOpacity: 0.2 });
                mapInstance.add(circle);
                mapInstance.setFitView([circle]);
            } else {
                mapInstance.setFitView([marker]);
            }
        }, 100);
    }
    function hideMapModal() { document.getElementById('mapModal').style.display = 'none'; if (mapInstance) { mapInstance.destroy(); mapInstance = null; } }
    window.addEventListener('click', function(event) { if (event.target === document.getElementById('mapModal')) hideMapModal(); });
    </script>
</body>
</html>