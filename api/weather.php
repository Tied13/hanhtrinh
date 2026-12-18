<?php
header('Content-Type: application/json; charset=utf-8');

$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : 10.7769;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : 106.7009;

$url = "https://api.open-meteo.com/v1/forecast?latitude={$lat}&longitude={$lng}&current=temperature_2m,weather_code,is_day&timezone=Asia%2FBangkok";

$ctx = stream_context_create([
    'http' => [
        'timeout' => 3,
        'header' => "User-Agent: WebHanhTrinh/2.0\r\n"
    ]
]);

$raw = @file_get_contents($url, false, $ctx);
if ($raw === false) {
    echo json_encode([
        'source' => 'fallback',
        'temperature' => 29,
        'weather' => 'cool',
        'label' => 'Trời mát mẻ (Dự phòng)',
        'code' => 0
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode($raw, true);
$temp = $data['current']['temperature_2m'] ?? 29;
$code = (int)($data['current']['weather_code'] ?? 0);
$hour = (int)date('G');

// WMO weather codes: 51-99 là mưa/dông
$weather = 'cool';
$label = 'Trời mát / Dễ chịu';
if ($code >= 51) {
    $weather = 'rainy';
    $label = 'Có mưa nhẹ / Mưa rào';
} elseif ($temp >= 33 && $hour >= 11 && $hour <= 15) {
    $weather = 'hot';
    $label = 'Nắng gắt';
} elseif ($code <= 2) {
    $label = 'Trời quang / Ít mây';
} elseif ($code === 3) {
    $label = 'Nhiều mây dịu nhẹ';
}

echo json_encode([
    'source' => 'open-meteo',
    'temperature' => round($temp, 1),
    'weather' => $weather,
    'label' => $label,
    'code' => $code
], JSON_UNESCAPED_UNICODE);
