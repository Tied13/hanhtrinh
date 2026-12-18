<?php
header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$placeId = $input['placeId'] ?? '';
$moodFit = $input['moodFit'] ?? ''; // 'fit', 'normal', 'not_fit'
$stars   = (int)($input['stars'] ?? 5);
$tags    = $input['tags'] ?? [];

if (!$placeId || !$moodFit) {
    http_response_code(400);
    echo json_encode(['error' => 'Thiếu thông tin đánh giá']);
    exit;
}

$file = __DIR__ . '/../data/feedback.json';
$all = file_exists($file) ? (json_decode(file_get_contents($file), true) ?? []) : [];

$all[] = [
    'placeId' => $placeId,
    'moodFit' => $moodFit,
    'stars' => max(1, min(5, $stars)),
    'tags' => $tags,
    'createdAt' => date('c'),
];

file_put_contents($file, json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo json_encode(['status' => 'ok', 'message' => 'Cảm ơn bạn đã chia sẻ cảm nhận!']);
