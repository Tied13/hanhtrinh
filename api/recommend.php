<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/nearby.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];

$ageGroup   = $input['ageGroup'] ?? '18-22';
$lat        = isset($input['lat']) ? (float)$input['lat'] : 10.7769;
$lng        = isset($input['lng']) ? (float)$input['lng'] : 106.7009;
$emotion    = $input['emotion'] ?? 'normal';
$reason     = $input['reason'] ?? 'skip';
$note       = mb_strtolower($input['note'] ?? '', 'UTF-8');
$battery    = $input['battery'] ?? 'half';
$companion  = $input['companion'] ?? 'solo';
$weather    = $input['weather'] ?? 'cool';
$excludeIds = $input['excludeIds'] ?? [];
$hour       = (isset($input['hour']) && $input['hour'] !== '' && $input['hour'] !== null)
    ? (int)$input['hour']
    : (int)date('G');

// 1. Ánh xạ 5 bước -> 12 nhóm cảm xúc
function mapEmotionGroup(string $emotion, string $reason, string $note, int $hour): array {
    if ($hour >= 22 || $hour < 3) {
        return [12, 'Nửa đêm chưa ngủ (22h–3h)', true];
    }
    if ($emotion === 'exhausted' && $reason === 'work') {
        return [1, 'Burnout / Kiệt sức', false];
    }
    if (in_array($emotion, ['sad', 'moody']) && $reason === 'love') {
        return [2, 'Suy tình / Thất tình', false];
    }
    if (in_array($emotion, ['sad', 'moody']) && $reason === 'work' && (str_contains($note, 'so sánh') || str_contains($note, 'tự ti') || str_contains($note, 'kém'))) {
        return [4, 'Áp lực đồng trang lứa / Tự ti', false];
    }
    if (in_array($emotion, ['moody', 'exhausted']) && (str_contains($note, 'lo') || str_contains($note, 'nghĩ') || str_contains($note, 'tương lai'))) {
        return [7, 'Lo âu / Overthinking', false];
    }
    if ($emotion === 'sad' && $reason === 'family') {
        return [8, 'Tủi thân / Tổn thương nhẹ', false];
    }
    if (in_array($emotion, ['sad', 'exhausted']) && $reason === 'family') {
        return [5, 'Cô đơn giữa thành phố / Nhớ nhà', false];
    }
    if ($emotion === 'frustrated') {
        return [6, 'Bực bội / Bí bách', false];
    }
    if (in_array($emotion, ['joyful', 'normal']) && ($reason === 'done_deadline' || str_contains($note, 'xong') || str_contains($note, 'deadline') || str_contains($note, 'vượt qua'))) {
        return [9, 'Vừa vượt qua chuyện khó / Nhẹ nhõm', false];
    }
    if ($emotion === 'joyful') {
        return [10, 'Vui rạng rỡ / Năng lượng cao', false];
    }
    if ((in_array($emotion, ['normal', 'moody']) && in_array($reason, ['none', 'empty_bored'])) || ($emotion === 'moody' && $reason === 'skip')) {
        return [3, 'Trống rỗng / Chán không lý do', false];
    }

    return [11, 'Bình thường / Self-date', false];
}

function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
}

function isPlaceOpenAtHour(array $p, int $hour, bool $isLateNight): bool {
    if ($p['is_24h']) return true;
    if ($isLateNight) return false;
    $open  = (int)$p['open_hour'];
    $close = (int)$p['close_hour'];
    if ($hour >= $open && $hour < $close) return true;
    if ($close > 24 && ($hour + 24) < $close) return true;
    return false;
}

[$groupId, $groupName, $isLateNight] = mapEmotionGroup($emotion, $reason, $note, $hour);
$curatedPlaces = require __DIR__ . '/../data/places.php';
foreach ($curatedPlaces as &$cp) {
    $cp['source'] = 'curated';
}
unset($cp);

// Lấy thêm điểm thực tế quanh tọa độ người dùng (Google Places API New hoặc Overpass fallback)
$liveResp = fetchLiveNearbyPlaces($lat, $lng, $groupId, $companion, $weather, $isLateNight, 3500);
$liveProvider = $liveResp['provider'] ?? 'overpass_osm';
$livePlaces = $liveResp['places'] ?? [];

// Gộp kho địa điểm và loại trùng tên
$places = $curatedPlaces;
$seenNames = array_map(fn($p) => mb_strtolower($p['name'], 'UTF-8'), $curatedPlaces);
foreach ($livePlaces as $lp) {
    $normName = mb_strtolower($lp['name'], 'UTF-8');
    if (!in_array($normName, $seenNames, true)) {
        $places[] = $lp;
        $seenNames[] = $normName;
    }
}

// Đọc feedback cộng đồng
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

foreach ($places as &$p) {
    $p['distance_km'] = haversineKm($lat, $lng, $p['lat'], $p['lng']);
    if (empty($p['gmaps_search_url'])) {
        $p['gmaps_search_url'] = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($p['name'] . ' ' . $p['address']);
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
}
unset($p);

// Bộ lọc 3 lớp
function filterPlaces(
    array $places,
    int $groupId,
    string $companion,
    string $ageGroup,
    string $battery,
    string $weather,
    int $hour,
    bool $isLateNight,
    float $maxRadiusKm,
    bool $strictWeather = true
): array {
    return array_values(array_filter($places, function ($p) use (
        $groupId, $companion, $ageGroup, $battery, $weather, $hour, $isLateNight, $maxRadiusKm, $strictWeather
    ) {
        if ($ageGroup === 'under18' && $p['age_restricted']) return false;
        if (!in_array($groupId, $p['emotions']) && $groupId !== 11) return false;
        if (!in_array($companion, $p['companions'])) return false;

        if ($companion === 'couple' && in_array($groupId, [2, 4, 7, 8]) && $p['noise_level'] === 'lively') return false;
        if ($companion === 'group' && in_array($groupId, [1, 2, 6, 8]) && $p['noise_level'] === 'quiet') return false;
        if ($battery === 'low' && $p['noise_level'] === 'lively') return false;

        if (!isPlaceOpenAtHour($p, $hour, $isLateNight)) return false;

        if ($p['distance_km'] > $maxRadiusKm) return false;
        if ($strictWeather) {
            if ($weather === 'rainy' && !$p['indoor']) return false;
            if ($weather === 'hot' && $hour >= 11 && $hour <= 15 && !$p['indoor']) return false;
        }
        return true;
    }));
}

$baseRadius = ($weather === 'rainy') ? (($companion === 'solo') ? 2.0 : 3.0) : 5.0;
$results = filterPlaces($places, $groupId, $companion, $ageGroup, $battery, $weather, $hour, $isLateNight, $baseRadius, true);
$fallbackNote = null;

if (empty($results)) {
    for ($r = $baseRadius + 1.0; $r <= 9.0; $r += 1.0) {
        $results = filterPlaces($places, $groupId, $companion, $ageGroup, $battery, $weather, $hour, $isLateNight, $r, true);
        if (!empty($results)) {
            $fallbackNote = "Mình đã nhẹ nhàng nới rộng bán kính lên {$r} km để tìm được góc phù hợp nhất quanh bạn lúc này nhé.";
            break;
        }
    }
}

// Fallback nếu người dùng ở khu vực xa chưa có trong kho curated: ưu tiên điểm mở cửa & gần nhất
if (empty($results)) {
    $results = array_values(array_filter($places, fn($p) =>
        !($ageGroup === 'under18' && $p['age_restricted'])
        && isPlaceOpenAtHour($p, $hour, $isLateNight)
        && ($weather !== 'rainy' || $p['indoor'])
    ));
    usort($results, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);
    $results = array_slice($results, 0, 8);
    $fallbackNote = "Mình đã mở rộng tiêu chí để gợi ý các điểm gần vị trí của bạn nhất và đang mở cửa.";
}

// Chấm điểm ưu tiên
usort($results, function ($a, $b) use ($weather, $ageGroup) {
    $scoreA = -$a['distance_km'] + (($a['source'] === 'curated') ? 0.8 : 0);
    $scoreB = -$b['distance_km'] + (($b['source'] === 'curated') ? 0.8 : 0);

    if ($weather === 'rainy') {
        $scoreA += ($a['has_glass_rain_view'] ? 2.0 : 0) + ($a['warm_food'] ? 1.5 : 0);
        $scoreB += ($b['has_glass_rain_view'] ? 2.0 : 0) + ($b['warm_food'] ? 1.5 : 0);
    }
    if (in_array($ageGroup, ['under18', '18-22'])) {
        $scoreA += ($a['price_tier'] === 'low') ? 1.0 : 0;
        $scoreB += ($b['price_tier'] === 'low') ? 1.0 : 0;
    }
    return $scoreB <=> $scoreA;
});

// Lộ trình 3 chặng chính
$picked = [];
$usedIds = [];
$pool = array_values(array_filter($results, fn($p) => !in_array($p['id'], $excludeIds)));
if (empty($pool)) $pool = $results;

foreach (['eat', 'chill', 'activity'] as $stage) {
    foreach ($pool as $p) {
        if ($p['stage'] === $stage && !in_array($p['id'], $usedIds)) {
            $picked[] = $p;
            $usedIds[] = $p['id'];
            break;
        }
    }
}
foreach ($pool as $p) {
    if (count($picked) >= 3) break;
    if (!in_array($p['id'], $usedIds)) {
        $picked[] = $p;
        $usedIds[] = $p['id'];
    }
}

// Lấy thêm tối đa 6 điểm gợi ý gần khu vực đó ngoài 3 chặng chính
$moreNearby = [];
$allCandidates = array_values(array_filter($places, fn($p) =>
    !in_array($p['id'], $usedIds)
    && !($ageGroup === 'under18' && $p['age_restricted'])
    && isPlaceOpenAtHour($p, $hour, $isLateNight)
    && ($weather !== 'rainy' || $p['indoor'])
    && $p['distance_km'] <= 6.0
));
usort($allCandidates, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);
$moreNearby = array_slice($allCandidates, 0, 6);

// Tính tổng quãng đường lộ trình
$totalRouteKm = 0.0;
$prevLat = $lat;
$prevLng = $lng;
foreach ($picked as &$stop) {
    $legKm = haversineKm($prevLat, $prevLng, $stop['lat'], $stop['lng']);
    $stop['leg_km'] = $legKm;
    $totalRouteKm += $legKm;
    $prevLat = $stop['lat'];
    $prevLng = $stop['lng'];
}
unset($stop);
$totalRouteKm = round($totalRouteKm, 2);
$estMinutes = (int)max(5, round($totalRouteKm * 3.5));

$careNote = null;
if (in_array($emotion, ['sad', 'exhausted']) && in_array($reason, ['love', 'family'])) {
    $careNote = 'Nếu hôm nay mọi thứ hơi quá tải, bạn không cần phải tự gánh một mình đâu. Hãy cho phép bản thân nghỉ ngơi hoặc nhắn cho một người bạn tin tưởng nhé.';
}

echo json_encode([
    'emotionGroupId' => $groupId,
    'emotionGroupName' => $groupName,
    'isLateNight' => $isLateNight,
    'safetyNotice' => $isLateNight ? 'Khung giờ khuya (22h–3h): Bạn nhớ đi đường lớn sáng đèn, chia sẻ vị trí với người thân và giữ an toàn khi di chuyển nhé.' : null,
    'careNote' => $careNote,
    'fallbackNote' => $fallbackNote,
    'totalRouteKm' => $totalRouteKm,
    'estMinutes' => $estMinutes,
    'liveProvider' => $liveProvider,
    'liveMapCount' => count($livePlaces),
    'places' => $picked,
    'moreNearby' => $moreNearby,
], JSON_UNESCAPED_UNICODE);
