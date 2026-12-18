<?php
/**
 * Tìm địa điểm thực tế quanh tọa độ người dùng thông qua OpenStreetMap Overpass API
 * Kết hợp dữ liệu bản đồ trực tiếp với các link mở thẳng Google Maps.
 */
function fetchLiveNearbyPlaces(
    float $lat,
    float $lng,
    int $groupId,
    string $companion,
    string $weather,
    bool $isLateNight,
    int $radiusMeters = 3000
): array {
    // Cache 30 phút theo vùng tọa độ làm tròn 2 chữ số (~1.1km) để phản hồi nhanh
    $cacheKey = sprintf('%.2f_%.2f_%d', $lat, $lng, $radiusMeters);
    $cacheFile = __DIR__ . '/../data/overpass_cache_' . md5($cacheKey) . '.json';

    $elements = null;
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 1800)) {
        $elements = json_decode(file_get_contents($cacheFile), true);
    }

    if ($elements === null) {
        $query = "[out:json][timeout:4];("
            . "node[\"amenity\"~\"^(cafe|restaurant|fast_food|cinema|library|arts_centre)$\"](around:{$radiusMeters},{$lat},{$lng});"
            . "node[\"leisure\"~\"^(park|bowling_alley)$\"](around:{$radiusMeters},{$lat},{$lng});"
            . "node[\"tourism\"~\"^(museum|gallery)$\"](around:{$radiusMeters},{$lat},{$lng});"
            . "node[\"shop\"~\"^(books|bakery|florist)$\"](around:{$radiusMeters},{$lat},{$lng});"
            . ");out body 35;";

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'timeout' => 4,
                'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: WebHanhTrinh/2.0\r\n",
                'content' => 'data=' . urlencode($query)
            ]
        ]);

        $raw = @file_get_contents('https://overpass-api.de/api/interpreter', false, $ctx);
        if ($raw !== false) {
            $parsed = json_decode($raw, true);
            $elements = $parsed['elements'] ?? [];
            @file_put_contents($cacheFile, json_encode($elements, JSON_UNESCAPED_UNICODE));
        } else {
            $elements = [];
        }
    }

    if (empty($elements)) return [];

    $mapped = [];
    foreach ($elements as $el) {
        $tags = $el['tags'] ?? [];
        $name = trim($tags['name'] ?? '');
        if (!$name || !isset($el['lat'], $el['lon'])) continue;

        $amenity = $tags['amenity'] ?? '';
        $leisure = $tags['leisure'] ?? '';
        $tourism = $tags['tourism'] ?? '';
        $shop    = $tags['shop'] ?? '';
        $opening = $tags['opening_hours'] ?? '';

        $is24h = str_contains($opening, '24/7');
        if ($isLateNight && !$is24h) continue;

        $indoor = ($leisure !== 'park');
        if ($weather === 'rainy' && !$indoor) continue;

        // Phân loại stage & category tiếng Việt
        $stage = 'chill';
        $category = 'Điểm dừng gần bạn';
        $activity = 'Dành 15 phút thả lỏng, cất điện thoại và hít thở nhẹ nhàng tại đây.';
        $noise = 'moderate';

        if (in_array($amenity, ['restaurant', 'fast_food'])) {
            $stage = 'eat';
            $category = 'Ăn uống gần bạn';
            $activity = 'Chọn một món ăn nóng hoặc món bạn thích để tiếp thêm năng lượng.';
        } elseif ($amenity === 'cafe' || $shop === 'bakery') {
            $stage = 'chill';
            $category = $shop === 'bakery' ? 'Tiệm bánh & Cafe' : 'Quán Cafe gần bạn';
            $activity = 'Gọi một món nước ấm hoặc mát lạnh, ngồi ngắm phố phường một lát.';
            $noise = 'quiet';
        } elseif ($leisure === 'park') {
            $stage = 'activity';
            $category = 'Công viên gần bạn';
            $activity = 'Đi bộ chậm dưới tán cây xanh để đầu óc thoáng đãng hơn.';
        } elseif (in_array($tourism, ['museum', 'gallery']) || in_array($amenity, ['cinema', 'library', 'arts_centre']) || in_array($shop, ['books', 'florist'])) {
            $stage = 'activity';
            $category = match (true) {
                $amenity === 'cinema' => 'Rạp chiếu phim',
                $amenity === 'library' || $shop === 'books' => 'Thư viện / Nhà sách',
                $shop === 'florist' => 'Tiệm hoa tươi',
                default => 'Không gian nghệ thuật / Triển lãm'
            };
            $activity = 'Khám phá không gian mới mẻ xung quanh để tâm trí được làm mới.';
            $noise = 'quiet';
        }

        // Lọc ồn theo bạn đồng hành
        if ($companion === 'couple' && in_array($groupId, [2, 4, 7, 8]) && $noise === 'lively') continue;

        $street = $tags['addr:street'] ?? '';
        $house  = $tags['addr:housenumber'] ?? '';
        $district = $tags['addr:district'] ?? ($tags['addr:suburb'] ?? 'Khu vực gần bạn');
        $address = trim(($house ? $house . ' ' : '') . $street . ($district ? ', ' . $district : ''));
        if ($address === '' || $address === ', Khu vực gần bạn') {
            $address = 'Gần vị trí của bạn (Dữ liệu bản đồ thực tế)';
        }

        $mapped[] = [
            'id' => 'osm_' . $el['id'],
            'name' => $name,
            'category' => $category,
            'stage' => $stage,
            'district' => $district,
            'lat' => (float)$el['lat'],
            'lng' => (float)$el['lon'],
            'open_hour' => 0,
            'close_hour' => 24,
            'is_24h' => $is24h,
            'indoor' => $indoor,
            'has_glass_rain_view' => ($amenity === 'cafe'),
            'has_ac' => $indoor,
            'noise_level' => $noise,
            'age_restricted' => false,
            'price_tier' => 'low',
            'warm_food' => ($stage === 'eat'),
            'emotions' => [$groupId],
            'companions' => [$companion],
            'vibe_tags' => ['Bản đồ quanh đây', $indoor ? 'Trong nhà' : 'Ngoài trời'],
            'suggested_activity' => $activity,
            'description' => "Địa điểm thực tế gần vị trí hiện tại của bạn được tìm thấy trên bản đồ khu vực {$district}.",
            'address' => $address,
            'source' => 'live_map',
        ];
    }

    return $mapped;
}
