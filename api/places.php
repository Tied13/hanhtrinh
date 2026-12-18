<?php
header('Content-Type: application/json; charset=utf-8');

$places = require __DIR__ . '/../data/places.php';
$fbFile = __DIR__ . '/../data/feedback.json';
$feedbacks = file_exists($fbFile) ? (json_decode(file_get_contents($fbFile), true) ?? []) : [];

$fbStats = [];
foreach ($feedbacks as $fb) {
    $pid = $fb['placeId'] ?? '';
    if (!$pid) continue;
    $fbStats[$pid]['count'] = ($fbStats[$pid]['count'] ?? 0) + 1;
    $fbStats[$pid]['stars_sum'] = ($fbStats[$pid]['stars_sum'] ?? 0) + (int)($fb['stars'] ?? 5);
    if (($fb['moodFit'] ?? '') === 'fit') {
        $fbStats[$pid]['fit_count'] = ($fbStats[$pid]['fit_count'] ?? 0) + 1;
    }
}

$district = trim($_GET['district'] ?? '');
$q = mb_strtolower(trim($_GET['q'] ?? ''), 'UTF-8');
$stage = trim($_GET['stage'] ?? '');

$filtered = [];
foreach ($places as $p) {
    if ($district && $p['district'] !== $district) continue;
    if ($stage && $p['stage'] !== $stage) continue;
    if ($q) {
        $haystack = mb_strtolower($p['name'] . ' ' . $p['category'] . ' ' . $p['description'] . ' ' . implode(' ', $p['vibe_tags'] ?? []), 'UTF-8');
        if (!str_contains($haystack, $q)) continue;
    }
    $pid = $p['id'];
    if (isset($fbStats[$pid])) {
        $cnt = $fbStats[$pid]['count'];
        $p['rating_count'] = $cnt;
        $p['avg_stars'] = round($fbStats[$pid]['stars_sum'] / $cnt, 1);
        $p['mood_fit_pct'] = (int)round((($fbStats[$pid]['fit_count'] ?? 0) / $cnt) * 100);
    } else {
        $p['rating_count'] = 0;
        $p['avg_stars'] = null;
        $p['mood_fit_pct'] = null;
    }
    $filtered[] = $p;
}

echo json_encode([
    'total' => count($filtered),
    'places' => $filtered
], JSON_UNESCAPED_UNICODE);
