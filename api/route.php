<?php
header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$points = $input['points'] ?? []; // [[lat, lng], ...]

if (count($points) < 2) {
    echo json_encode(['source' => 'none', 'geometry' => $points]);
    exit;
}

$coordsStr = implode(';', array_map(fn($pt) => "{$pt[1]},{$pt[0]}", $points));
$url = "https://router.project-osrm.org/route/v1/driving/{$coordsStr}?overview=full&geometries=geojson";

$ctx = stream_context_create([
    'http' => [
        'timeout' => 3.5,
        'header' => "User-Agent: WebHanhTrinh/2.0\r\n"
    ]
]);

$raw = @file_get_contents($url, false, $ctx);
if ($raw === false) {
    echo json_encode(['source' => 'fallback', 'geometry' => $points]);
    exit;
}

$data = json_decode($raw, true);
if (empty($data['routes'][0]['geometry']['coordinates'])) {
    echo json_encode(['source' => 'fallback', 'geometry' => $points]);
    exit;
}

$route = $data['routes'][0];
// OSRM trả về [lng, lat], chuyển về [lat, lng] cho Leaflet
$latLngs = array_map(fn($c) => [$c[1], $c[0]], $route['geometry']['coordinates']);

echo json_encode([
    'source' => 'osrm',
    'distance_km' => round(($route['distance'] ?? 0) / 1000, 2),
    'duration_min' => (int)max(3, round(($route['duration'] ?? 0) / 60)),
    'geometry' => $latLngs
], JSON_UNESCAPED_UNICODE);
