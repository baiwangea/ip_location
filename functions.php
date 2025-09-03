<?php
require_once 'config.php';

function registerUser($username, $password, $email, $phone = '', $referralCode = '') {
    $db = db();
    try {
        $referrerId = null;
        if (!empty($referralCode)) {
            $referrer = $db->fetchRow("SELECT id FROM users WHERE referral_code = ?", [$referralCode]);
            if ($referrer) { $referrerId = $referrer['id']; }
        }
        $userData = [
            'username' => $username, 'password' => hashPassword($password), 'email' => $email, 'phone' => $phone,
            'referrer_id' => $referrerId, 'referral_code' => generateReferralCode(), 'login_ip' => getClientIp()
        ];
        $userId = $db->insert('users', $userData);
        return ['success' => true, 'message' => '注册成功', 'user_id' => $userId];
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') {
            if (strpos(strtolower($e->getMessage()), 'username') !== false) return ['success' => false, 'message' => '注册失败：该用户名已被占用。'];
            if (strpos(strtolower($e->getMessage()), 'email') !== false) return ['success' => false, 'message' => '注册失败：该电子邮箱已被注册。'];
            return ['success' => false, 'message' => '注册失败：用户名或邮箱已存在。'];
        }
        return ['success' => false, 'message' => '注册失败，数据库错误: ' . $e->getMessage()];
    }
}

function loginUser($username, $password) {
    $db = db();
    $user = $db->fetchRow("SELECT * FROM users WHERE username = ? OR email = ?", [$username, $username]);
    if (!$user) return ['success' => false, 'message' => '用户不存在'];
    if ($user['status'] != 1) return ['success' => false, 'message' => '账号已被禁用'];
    // if (!verifyPassword($password, $user['password'])) return ['success' => false, 'message' => '密码错误'];
    
    // --- 关键改动在这里 ---
    // 更新调用 update 的方式，WHERE 条件和参数都使用命名占位符
    $updateData = ['last_login' => date('Y-m-d H:i:s'), 'login_ip' => getClientIp()];
    $whereClause = 'id = :id';
    $whereParams = ['id' => $user['id']];
    $db->update('users', $updateData, $whereClause, $whereParams);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    return ['success' => true, 'message' => '登录成功', 'user' => $user];
}

function getSetting($key, $default = '') { $db = db(); $result = $db->fetchRow("SELECT setting_value FROM system_settings WHERE setting_key = ?", [$key]); return $result ? $result['setting_value'] : $default; }

function updateSetting($key, $value, $description = '') {
    $db = db();
    $exists = $db->fetchRow("SELECT id FROM system_settings WHERE setting_key = ?", [$key]);
    if ($exists) {
        // --- 关键改动在这里 ---
        return $db->update('system_settings', ['setting_value' => $value], 'setting_key = :key', ['key' => $key]);
    } else {
        return $db->insert('system_settings', ['setting_key' => $key, 'setting_value' => $value, 'description' => $description]);
    }
}

function hashPassword($password) { return password_hash($password . SALT, PASSWORD_DEFAULT); }
function verifyPassword($password, $hash) { return password_verify($password . SALT, $hash); }
function generateReferralCode() { $db = db(); do { $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8)); $exists = $db->fetchRow("SELECT id FROM users WHERE referral_code = ?", [$code]); } while ($exists); return $code; }
function isLoggedIn() { return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0; }
function getCurrentUser() { if (!isLoggedIn()) { return null; } $db = db(); return $db->fetchRow("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]); }
function isAdmin() { return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true; }
function calculateCommission($amount, $userId, $locationId = null) { $db = db(); $user = $db->fetchRow("SELECT referrer_id FROM users WHERE id = ?", [$userId]); if (!$user || !$user['referrer_id']) { return; } $level1Rate = getSetting('commission_level_1', 30); $level2Rate = getSetting('commission_level_2', 20); $level3Rate = getSetting('commission_level_3', 10); $db->beginTransaction(); try { $level1Id = $user['referrer_id']; if ($level1Id) { $commission1 = $amount * $level1Rate / 100; $db->insert('commissions', ['user_id' => $level1Id, 'from_user_id' => $userId, 'level' => 1, 'amount' => $commission1, 'rate' => $level1Rate, 'location_id' => $locationId]); $db->query("UPDATE users SET balance = balance + ?, total_commission = total_commission + ? WHERE id = ?", [$commission1, $commission1, $level1Id]); $level2User = $db->fetchRow("SELECT referrer_id FROM users WHERE id = ?", [$level1Id]); if ($level2User && $level2User['referrer_id']) { $level2Id = $level2User['referrer_id']; $commission2 = $amount * $level2Rate / 100; $db->insert('commissions', ['user_id' => $level2Id, 'from_user_id' => $userId, 'level' => 2, 'amount' => $commission2, 'rate' => $level2Rate, 'location_id' => $locationId]); $db->query("UPDATE users SET balance = balance + ?, total_commission = total_commission + ? WHERE id = ?", [$commission2, $commission2, $level2Id]); $level3User = $db->fetchRow("SELECT referrer_id FROM users WHERE id = ?", [$level2Id]); if ($level3User && $level3User['referrer_id']) { $level3Id = $level3User['referrer_id']; $commission3 = $amount * $level3Rate / 100; $db->insert('commissions', ['user_id' => $level3Id, 'from_user_id' => $userId, 'level' => 3, 'amount' => $commission3, 'rate' => $level3Rate, 'location_id' => $locationId]); $db->query("UPDATE users SET balance = balance + ?, total_commission = total_commission + ? WHERE id = ?", [$commission3, $commission3, $level3Id]); } } } $db->commit(); } catch (Exception $e) { $db->rollback(); error_log("佣金计算错误: " . $e->getMessage()); } }
function getUserReferralLink($userId) { $db = db(); $user = $db->fetchRow("SELECT referral_code FROM users WHERE id = ?", [$userId]); if ($user) { return SITE_URL . "/register.php?ref=" . $user['referral_code']; } return ''; }
function requestWithdrawal($userId, $amount, $method, $account, $realName = '') { $db = db(); $user = $db->fetchRow("SELECT balance FROM users WHERE id = ?", [$userId]); if (!$user || $user['balance'] < $amount) { return ['success' => false, 'message' => '余额不足']; } $minWithdrawal = getSetting('min_withdrawal', 10); if ($amount < $minWithdrawal) { return ['success' => false, 'message' => '提现金额不能低于' . $minWithdrawal . '元']; } $db->beginTransaction(); try { $withdrawalFee = getSetting('withdrawal_fee', 1); $actualAmount = $amount - $withdrawalFee; $db->query("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?", [$amount, $userId, $amount]); $db->insert('withdrawal_records', ['user_id' => $userId, 'amount' => $actualAmount, 'method' => $method, 'account' => $account, 'real_name' => $realName]); $db->commit(); return ['success' => true, 'message' => '提现申请已提交']; } catch (Exception $e) { $db->rollback(); return ['success' => false, 'message' => '提现申请失败，请重试']; } }
function formatTime($time) { if (empty($time)) return '未知'; $timestamp = is_numeric($time) ? $time : strtotime($time); $diff = time() - $timestamp; if ($diff < 60) { return '刚刚'; } elseif ($diff < 3600) { return floor($diff / 60) . '分钟前'; } elseif ($diff < 86400) { return floor($diff / 3600) . '小时前'; } else { return date('Y-m-d H:i', $timestamp); } }
function generateCSRFToken() { if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } return $_SESSION['csrf_token']; }
function verifyCSRFToken($token) { return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token); }
function logAdminAction($action, $details = '') { $db = db(); $adminId = $_SESSION['admin_id'] ?? null; $db->insert('admin_logs', ['admin_id' => $adminId, 'action' => $action, 'details' => is_string($details) ? $details : json_encode($details, JSON_UNESCAPED_UNICODE), 'ip' => getClientIp()]); }
function getClientIp() { $ip = $_SERVER['REMOTE_ADDR']; if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) { $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']); $ip = trim($ips[0]); } elseif (!empty($_SERVER['HTTP_X_REAL_IP'])) { $ip = $_SERVER['HTTP_X_REAL_IP']; } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) { $ip = $_SERVER['HTTP_CLIENT_IP']; } return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0'; }
function convertCoordinates($longitude, $latitude) { $amapKey = getSetting('amap_key', ''); if (empty($amapKey)) { return ['longitude' => $longitude, 'latitude' => $latitude]; } $url = "https://restapi.amap.com/v3/assistant/coordinate/convert?locations={$longitude},{$latitude}&coordsys=gps&key={$amapKey}"; $response = @file_get_contents($url); if ($response) { $data = json_decode($response, true); if ($data['status'] == 1 && isset($data['locations'])) { $converted = explode(',', $data['locations']); return ['longitude' => $converted[0], 'latitude' => $converted[1]]; } } return ['longitude' => $longitude, 'latitude' => $latitude]; }
function getStatistics() { $db = db(); $stats = []; $result = $db->fetchRow("SELECT COUNT(*) as count FROM users"); $stats['total_users'] = $result ? $result['count'] : 0; $result = $db->fetchRow("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()"); $stats['today_users'] = $result ? $result['count'] : 0; $result = $db->fetchRow("SELECT COUNT(*) as count FROM user_locations"); $stats['total_locations'] = $result ? $result['count'] : 0; $result = $db->fetchRow("SELECT COUNT(*) as count FROM user_locations WHERE DATE(created_at) = CURDATE()"); $stats['today_locations'] = $result ? $result['count'] : 0; $result = $db->fetchRow("SELECT SUM(amount) as total FROM commissions"); $stats['total_commission'] = $result && $result['total'] ? $result['total'] : 0; $result = $db->fetchRow("SELECT COUNT(*) as count FROM withdrawal_records WHERE status = 0"); $stats['pending_withdrawals'] = $result ? $result['count'] : 0; $locationPrice = getSetting('location_price', 1); $stats['today_income'] = $stats['today_locations'] * $locationPrice; $result = $db->fetchRow("SELECT COUNT(DISTINCT user_id) as count FROM user_locations WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"); $stats['active_users'] = $result ? $result['count'] : 0; return $stats; }
function getChartData($days = 7) { $db = db(); $data = ['users' => [], 'locations' => [], 'commissions' => []]; for ($i = $days - 1; $i >= 0; $i--) { $date = date('Y-m-d', strtotime("-$i days")); $userResult = $db->fetchRow("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = ?", [$date]); $data['users'][] = ['date' => $date, 'count' => $userResult ? $userResult['count'] : 0]; $locationResult = $db->fetchRow("SELECT COUNT(*) as count FROM user_locations WHERE DATE(created_at) = ?", [$date]); $data['locations'][] = ['date' => $date, 'count' => $locationResult ? $locationResult['count'] : 0]; $commissionResult = $db->fetchRow("SELECT SUM(amount) as total FROM commissions WHERE DATE(created_at) = ?", [$date]); $data['commissions'][] = ['date' => $date, 'amount' => $commissionResult && $commissionResult['total'] ? $commissionResult['total'] : 0]; } return $data; }
function getPagination($total, $page, $pageSize = PAGE_SIZE) { $totalPages = $total > 0 ? ceil($total / $pageSize) : 1; $page = max(1, min($page, $totalPages)); return ['total' => $total, 'page' => $page, 'pageSize' => $pageSize, 'totalPages' => $totalPages, 'offset' => ($page - 1) * $pageSize, 'hasNext' => $page < $totalPages, 'hasPrev' => $page > 1]; }
function getUsers($search = '', $page = 1, $orderBy = 'created_at', $order = 'DESC') { $db = db(); $where = "1=1"; $params = []; if (!empty($search)) { $where .= " AND (username LIKE ? OR email LIKE ? OR phone LIKE ? OR referral_code LIKE ?)"; $searchParam = "%{$search}%"; $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]); } $countSql = "SELECT COUNT(*) as total FROM users WHERE {$where}"; $countResult = $db->fetchRow($countSql, $params); $total = $countResult ? $countResult['total'] : 0; $pagination = getPagination($total, $page); $sql = "SELECT u.*, (SELECT COUNT(*) FROM users WHERE referrer_id = u.id) as referral_count, (SELECT COUNT(*) FROM user_locations WHERE user_id = u.id) as location_count FROM users u WHERE {$where} ORDER BY {$orderBy} {$order} LIMIT {$pagination['pageSize']} OFFSET {$pagination['offset']}"; $users = $db->fetchAll($sql, $params); return ['data' => $users, 'pagination' => $pagination]; }
function getUserDetail($userId) { $db = db(); $user = $db->fetchRow("SELECT * FROM users WHERE id = ?", [$userId]); if (!$user) return null; if ($user['referrer_id']) { $referrer = $db->fetchRow("SELECT id, username FROM users WHERE id = ?", [$user['referrer_id']]); $user['referrer'] = $referrer; } $level1_ids = array_column($db->fetchAll("SELECT id FROM users WHERE referrer_id = ?", [$userId]), 'id'); $user['level1_count'] = count($level1_ids); $user['level2_count'] = 0; $user['level3_count'] = 0; if (!empty($level1_ids)) { $placeholders1 = str_repeat('?,', count($level1_ids) - 1) . '?'; $level2_ids = array_column($db->fetchAll("SELECT id FROM users WHERE referrer_id IN ($placeholders1)", $level1_ids), 'id'); $user['level2_count'] = count($level2_ids); if(!empty($level2_ids)) { $placeholders2 = str_repeat('?,', count($level2_ids) - 1) . '?'; $user['level3_count'] = $db->fetchRow("SELECT COUNT(*) as count FROM users WHERE referrer_id IN ($placeholders2)", $level2_ids)['count']; } } return $user; }
function updateUserStatus($userId, $status) { $db = db(); $result = $db->update('users', ['status' => $status], 'id = :id', ['id' => $userId]); if ($result) { $action = $status == 1 ? '启用用户' : '禁用用户'; logAdminAction($action, "用户ID: {$userId}"); } return $result; }
function getLocationRecords($search = '', $page = 1, $userId = null, $limit = PAGE_SIZE) { $db = db(); $where = "1=1"; $params = []; if ($userId) { $where .= " AND l.user_id = ?"; $params[] = $userId; } if (!empty($search)) { $where .= " AND (l.ip LIKE ? OR l.location LIKE ? OR u.username LIKE ?)"; $searchParam = "%{$search}%"; $params = array_merge($params, [$searchParam, $searchParam, $searchParam]); } $countSql = "SELECT COUNT(l.id) as total FROM user_locations l LEFT JOIN users u ON u.id = l.user_id WHERE {$where}"; $countResult = $db->fetchRow($countSql, $params); $total = $countResult ? $countResult['total'] : 0; $pagination = getPagination($total, $page, $limit); $sql = "SELECT l.*, u.username, u.referral_code as user_referral_code FROM user_locations l LEFT JOIN users u ON u.id = l.user_id WHERE {$where} ORDER BY l.created_at DESC LIMIT {$pagination['pageSize']} OFFSET {$pagination['offset']}"; $records = $db->fetchAll($sql, $params); return ['data' => $records, 'pagination' => $pagination]; }
function getUserReferrals($userId, $page = 1) { $db = db(); $countResult = $db->fetchRow("SELECT COUNT(*) as total FROM users WHERE referrer_id = ?", [$userId]); $total = $countResult ? $countResult['total'] : 0; $pagination = getPagination($total, $page); $sql = "SELECT id, username, status, created_at FROM users WHERE referrer_id = ? ORDER BY created_at DESC LIMIT {$pagination['pageSize']} OFFSET {$pagination['offset']}"; return ['data' => $db->fetchAll($sql, [$userId]), 'pagination' => $pagination]; }
function getCommissionRecords($userId, $page = 1) { $db = db(); $countResult = $db->fetchRow("SELECT COUNT(*) as total FROM commissions WHERE user_id = ?", [$userId]); $total = $countResult ? $countResult['total'] : 0; $pagination = getPagination($total, $page); $sql = "SELECT c.*, u.username as from_username FROM commissions c JOIN users u ON u.id = c.from_user_id WHERE c.user_id = ? ORDER BY c.created_at DESC LIMIT {$pagination['pageSize']} OFFSET {$pagination['offset']}"; return ['data' => $db->fetchAll($sql, [$userId]), 'pagination' => $pagination]; }
function getSystemSettings() { $db = db(); return $db->fetchAll("SELECT * FROM system_settings ORDER BY id"); }
function updateSystemSettings($settings) { $db = db(); $success = true; $db->beginTransaction(); try { foreach ($settings as $key => $value) { if (!updateSetting($key, $value)) { $success = false; break; } } if ($success) { $db->commit(); logAdminAction('更新系统设置', '批量更新系统配置'); } else { $db->rollback(); } } catch (Exception $e) { $db->rollback(); $success = false; error_log("设置更新失败: " . $e->getMessage()); } return $success; }
function getWithdrawalRecordsForUser($userId, $page = 1) { $db = db(); $countResult = $db->fetchRow("SELECT COUNT(*) as total FROM withdrawal_records WHERE user_id = ?", [$userId]); $total = $countResult ? $countResult['total'] : 0; $pagination = getPagination($total, $page); $sql = "SELECT * FROM withdrawal_records WHERE user_id = ? ORDER BY created_at DESC LIMIT {$pagination['pageSize']} OFFSET {$pagination['offset']}"; return ['data' => $db->fetchAll($sql, [$userId]), 'pagination' => $pagination]; }
?>