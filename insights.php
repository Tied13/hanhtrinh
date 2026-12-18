<?php
$analyticsFile = __DIR__ . '/data/analytics.json';
$feedbackFile  = __DIR__ . '/data/feedback.json';
$places        = require __DIR__ . '/data/places.php';

$analytics = file_exists($analyticsFile) ? (json_decode(file_get_contents($analyticsFile), true) ?? []) : [];
$feedbacks = file_exists($feedbackFile) ? (json_decode(file_get_contents($feedbackFile), true) ?? []) : [];

$totalSessions = count($analytics);
$fallbackCount = count(array_filter($analytics, fn($a) => !empty($a['fallbackUsed'])));
$fallbackRate  = $totalSessions > 0 ? round(($fallbackCount / $totalSessions) * 100, 1) : 0;

$emotionDist = [];
foreach ($analytics as $a) {
    $name = $a['emotionGroupName'] ?? 'Khác';
    $emotionDist[$name] = ($emotionDist[$name] ?? 0) + 1;
}
arsort($emotionDist);

$totalFb = count($feedbacks);
$fitCount = count(array_filter($feedbacks, fn($f) => ($f['moodFit'] ?? '') === 'fit'));
$fitRate = $totalFb > 0 ? round(($fitCount / $totalFb) * 100, 1) : 0;
$avgStars = $totalFb > 0 ? round(array_sum(array_column($feedbacks, 'stars')) / $totalFb, 2) : 0;

$placeNames = [];
foreach ($places as $p) {
    $placeNames[$p['id']] = $p['name'];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DA Insights — Web Hành Trình</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="theme-neutral">
<div class="container">
    <div class="header">
        <h1>📊 Khung Đo Lường DA — Web Hành Trình</h1>
        <p style="color: var(--muted);">Theo dõi hành vi cảm xúc, tỷ lệ khớp mood & chất lượng gợi ý</p>
        <a href="index.php" class="btn-secondary" style="display:inline-block; text-decoration:none; margin-top:8px;">← Quay lại Web Hành Trình</a>
    </div>

    <div class="grid-options" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
        <div class="card" style="text-align:center; margin:0;">
            <div style="font-size:1.8rem; font-weight:700; color:var(--accent);"><?= $totalSessions ?></div>
            <div style="color:var(--muted); font-size:0.9rem;">Lượt tạo hành trình</div>
        </div>
        <div class="card" style="text-align:center; margin:0;">
            <div style="font-size:1.8rem; font-weight:700; color:var(--accent);"><?= $fitRate ?>%</div>
            <div style="color:var(--muted); font-size:0.9rem;">Tỷ lệ "Đúng vibe"</div>
        </div>
        <div class="card" style="text-align:center; margin:0;">
            <div style="font-size:1.8rem; font-weight:700; color:var(--accent);"><?= $avgStars ?> ⭐</div>
            <div style="color:var(--muted); font-size:0.9rem;">Điểm trải nghiệm TB (<?= $totalFb ?> lượt)</div>
        </div>
        <div class="card" style="text-align:center; margin:0;">
            <div style="font-size:1.8rem; font-weight:700; color:var(--accent);"><?= $fallbackRate ?>%</div>
            <div style="color:var(--muted); font-size:0.9rem;">Tỷ lệ nới bán kính (Fallback)</div>
        </div>
    </div>

    <div class="card" style="margin-top:16px;">
        <h3>Phân bố 12 nhóm cảm xúc</h3>
        <?php if (empty($emotionDist)): ?>
            <p style="color:var(--muted);">Chưa có dữ liệu phiên nào. Hãy thử trải nghiệm một hành trình trước nhé!</p>
        <?php else: ?>
            <?php foreach ($emotionDist as $name => $count): ?>
                <div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--border);">
                    <span><?= htmlspecialchars($name) ?></span>
                    <strong><?= $count ?> lượt</strong>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Đánh giá gần nhất</h3>
        <?php if (empty($feedbacks)): ?>
            <p style="color:var(--muted);">Chưa có đánh giá nào.</p>
        <?php else: ?>
            <?php foreach (array_reverse(array_slice($feedbacks, -10)) as $fb): ?>
                <div style="padding:10px 0; border-bottom:1px solid var(--border);">
                    <strong><?= htmlspecialchars($placeNames[$fb['placeId']] ?? $fb['placeId']) ?></strong>
                    <span class="badge"><?= htmlspecialchars($fb['moodFit']) ?></span>
                    <span class="badge"><?= (int)$fb['stars'] ?> ⭐</span>
                    <?php if (!empty($fb['tags'])): ?>
                        <div style="font-size:0.85rem; color:var(--muted); margin-top:4px;">
                            Tags: <?= htmlspecialchars(implode(', ', $fb['tags'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
