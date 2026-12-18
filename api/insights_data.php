<?php
header('Content-Type: application/json; charset=utf-8');

$analyticsFile = __DIR__ . '/../data/analytics.json';
$feedbackFile  = __DIR__ . '/../data/feedback.json';

$analytics = file_exists($analyticsFile) ? (json_decode(file_get_contents($analyticsFile), true) ?? []) : [];
$feedbacks = file_exists($feedbackFile) ? (json_decode(file_get_contents($feedbackFile), true) ?? []) : [];

$emotionDist = [];
$weatherDist = [];
$companionDist = [];
foreach ($analytics as $a) {
    $e = $a['emotionGroupName'] ?? 'Khác';
    $emotionDist[$e] = ($emotionDist[$e] ?? 0) + 1;
    $w = $a['weather'] ?? 'cool';
    $weatherDist[$w] = ($weatherDist[$w] ?? 0) + 1;
    $c = $a['companion'] ?? 'solo';
    $companionDist[$c] = ($companionDist[$c] ?? 0) + 1;
}
arsort($emotionDist);

$moodCounts = ['fit' => 0, 'normal' => 0, 'not_fit' => 0];
foreach ($feedbacks as $f) {
    $m = $f['moodFit'] ?? 'normal';
    if (isset($moodCounts[$m])) $moodCounts[$m]++;
}

echo json_encode([
    'totalSessions' => count($analytics),
    'totalFeedbacks' => count($feedbacks),
    'emotionDist' => $emotionDist,
    'weatherDist' => $weatherDist,
    'companionDist' => $companionDist,
    'moodCounts' => $moodCounts
], JSON_UNESCAPED_UNICODE);
