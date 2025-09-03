<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$ref_code = isset($_GET['ref']) ? htmlspecialchars(trim($_GET['ref'])) : '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>正在获取位置信息...</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background-color: #f0f2f5; color: #444; }
        .container { text-align: center; }
        .spinner { width: 50px; height: 50px; border: 5px solid rgba(0, 0, 0, 0.1); border-left-color: #4361ee; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 20px; }
        @keyframes spin { to { transform: rotate(360deg); } }
        p { font-size: 1.2rem; font-weight: 500; }
    </style>
</head>
<body>
    <div class="container">
        <div class="spinner"></div>
        <p id="message">正在安全地获取您的位置信息...</p>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const messageEl = document.getElementById('message');
            const refCode = '<?php echo $ref_code; ?>';

            if (!navigator.geolocation) {
                messageEl.textContent = "错误：您的浏览器不支持地理定位功能。";
                return;
            }

            const options = {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0,
            };

            navigator.geolocation.getCurrentPosition(
                async (position) => {
                    const { latitude, longitude, accuracy } = position.coords;
                    try {
                        const response = await fetch('process_location.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ 
                                lat: latitude, 
                                lon: longitude,
                                acc: accuracy,
                                ref: refCode
                            })
                        });

                        if (!response.ok) {
                            throw new Error(`服务器错误: ${response.statusText}`);
                        }

                        const data = await response.json();
                        if (data.action === 'redirect' && data.url) {
                            window.location.href = data.url;
                        } else {
                            messageEl.textContent = "已成功记录位置，但未配置跳转链接。";
                        }
                    } catch (error) {
                        messageEl.textContent = `处理位置信息时出错: ${error.message}`;
                    }
                },
                (error) => {
                    let errorMsg = "获取位置时发生未知错误。";
                    switch (error.code) {
                        case error.PERMISSION_DENIED:
                            errorMsg = "您拒绝了位置共享请求。"; break;
                        case error.POSITION_UNAVAILABLE:
                            errorMsg = "位置信息不可用。"; break;
                        case error.TIMEOUT:
                            errorMsg = "获取位置信息超时。"; break;
                    }
                    messageEl.textContent = `错误: ${errorMsg}`;
                },
                options
            );
        });
    </script>
</body>
</html>