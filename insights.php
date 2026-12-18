<?php
$analyticsFile = __DIR__ . '/data/analytics.json';
$feedbackFile  = __DIR__ . '/data/feedback.json';
$places        = require __DIR__ . '/data/places.php';

$analytics = file_exists($analyticsFile) ? (json_decode(file_get_contents($analyticsFile), true) ?? []) : [];
$feedbacks = file_exists($feedbackFile) ? (json_decode(file_get_contents($feedbackFile), true) ?? []) : [];

$totalSessions = count($analytics);
$fallbackCount = count(array_filter($analytics, fn($a) => !empty($a['fallbackUsed'])));
$fallbackRate  = $totalSessions > 0 ? round(($fallbackCount / $totalSessions) * 100, 1) : 0;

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
    <link rel="stylesheet" href="assets/style.css?v=4">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="theme-neutral">
<div class="sky-layer" aria-hidden="true">
    <div class="cloud-shape cloud-1"></div>
    <div class="cloud-shape cloud-2"></div>
    <div class="cloud-shape cloud-3"></div>
</div>

<nav class="navbar">
    <div class="navbar-inner">
        <div class="nav-brand">☁️ Web Hành Trình</div>
        <div class="nav-tabs">
            <a href="index.php" class="nav-tab">✨ Hành trình</a>
            <a href="insights.php" class="nav-tab active">📊 DA Insights</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="header">
        <h1>📊 Khung Đo Lường DA</h1>
        <p>Theo dõi hành vi cảm xúc, tỷ lệ khớp mood & hiệu quả gợi ý theo thời gian thực</p>
    </div>

    <div class="grid-options" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));">
        <div class="card" style="text-align:center; margin:0; padding:20px;">
            <div style="font-size:1.9rem; font-weight:700; color:var(--accent);"><?= $totalSessions ?></div>
            <div style="color:var(--muted); font-size:0.88rem;">Lượt tạo hành trình</div>
        </div>
        <div class="card" style="text-align:center; margin:0; padding:20px;">
            <div style="font-size:1.9rem; font-weight:700; color:var(--accent);"><?= $fitRate ?>%</div>
            <div style="color:var(--muted); font-size:0.88rem;">Tỷ lệ "Đúng vibe"</div>
        </div>
        <div class="card" style="text-align:center; margin:0; padding:20px;">
            <div style="font-size:1.9rem; font-weight:700; color:var(--accent);"><?= $avgStars ?> ⭐</div>
            <div style="color:var(--muted); font-size:0.88rem;">Điểm TB (<?= $totalFb ?> lượt)</div>
        </div>
        <div class="card" style="text-align:center; margin:0; padding:20px;">
            <div style="font-size:1.9rem; font-weight:700; color:var(--accent);"><?= $fallbackRate ?>%</div>
            <div style="color:var(--muted); font-size:0.88rem;">Tỷ lệ nới bán kính</div>
        </div>
    </div>

    <div class="grid-options" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); margin-top: 16px;">
        <div class="card" style="margin:0;">
            <h3 style="margin-top:0;">Phân bố nhóm cảm xúc</h3>
            <canvas id="emotionChart" height="220"></canvas>
        </div>
        <div class="card" style="margin:0;">
            <h3 style="margin-top:0;">Tỷ lệ khớp Mood (2-Layer Feedback)</h3>
            <canvas id="moodChart" height="220"></canvas>
        </div>
    </div>

    <div class="card" style="margin-top:16px;">
        <h3 style="margin-top:0;">Đánh giá gần nhất</h3>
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

<script>
fetch('api/insights_data.php')
    .then(r => r.json())
    .then(data => {
        const eLabels = Object.keys(data.emotionDist);
        const eValues = Object.values(data.emotionDist);
        new Chart(document.getElementById('emotionChart'), {
            type: 'bar',
            data: {
                labels: eLabels.length ? eLabels : ['Chưa có dữ liệu'],
                datasets: [{
                    label: 'Số lượt',
                    data: eValues.length ? eValues : [0],
                    backgroundColor: '#527960',
                    borderRadius: 8
                }]
            },
            options: { plugins: { legend: { display: false } } }
        });

        new Chart(document.getElementById('moodChart'), {
            type: 'doughnut',
            data: {
                labels: ['Đúng vibe', 'Bình thường', 'Chưa hợp'],
                datasets: [{
                    data: [data.moodCounts.fit, data.moodCounts.normal, data.moodCounts.not_fit],
                    backgroundColor: ['#527960', '#e0b84c', '#cbd5e0']
                }]
            }
        });
    });
</script>
</body>
</html>
