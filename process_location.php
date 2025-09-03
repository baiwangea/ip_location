<?php
header('Content-Type: application/json');
require_once 'config.php';
require_once 'functions.php';

$input = json_decode(file_get_contents('php://input'), true);

if (json_last_error() !== JSON_ERROR_NONE || !isset($input['lat']) || !isset($input['lon'])) {
    http_response_code(400);
    echo json_encode(['error' => '无效的请求数据']);
    exit;
}

$latitude = (float)$input['lat'];
$longitude = (float)$input['lon'];
$accuracy = isset($input['acc']) ? (float)$input['acc'] : null;
$ref_code = isset($input['ref']) ? trim($input['ref']) : null;
$user_ip = getClientIp();
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

$amap_key = getSetting('amap_key', '');
$location_address = '无法获取详细地址';

if (!empty($amap_key)) {
    $geocode_url = sprintf(
        "https://restapi.amap.com/v3/geocode/regeo?location=%s,%s&output=json&key=%s",
        $longitude, $latitude, $amap_key
    );
    $geocode_response = @file_get_contents($geocode_url);
    if ($geocode_response) {
        $geocode_data = json_decode($geocode_response, true);
        if ($geocode_data['status'] == 1 && !empty($geocode_data['regeocode']['formatted_address'])) {
            $location_address = $geocode_data['regeocode']['formatted_address'];
        }
    }
}

$user_id = null;
if ($ref_code) {
    $user = db()->fetchRow("SELECT id FROM users WHERE referral_code = ?", [$ref_code]);
    if ($user) {
        $user_id = $user['id'];
    }
}

$location_data = [
    'user_id' => $user_id,
    'ip' => $user_ip,
    'latitude' => $latitude,
    'longitude' => $longitude,
    'accuracy' => $accuracy,
    'location' => $location_address,
    'device_info' => $user_agent,
    'referral_code' => $ref_code,
];

$location_id = db()->insert('user_locations', $location_data);

if ($location_id && $user_id) {
    $location_price = (float)getSetting('location_price', 1.00);
    if ($location_price > 0) {
        calculateCommission($location_price, $user_id, $location_id);
    }
}

$redirect_url = getSetting('redirect_url', '');
$response = ['action' => 'none'];

if (filter_var($redirect_url, FILTER_VALIDATE_URL)) {
    $response = [
        'action' => 'redirect',
        'url' => $redirect_url
    ];
}

echo json_encode($response);
?>