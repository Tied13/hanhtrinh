<?php
/**
 * Tích hợp Google Places API (New): https://places.googleapis.com/v1/places:searchNearby
 * Tự động fallback sang OpenStreetMap Overpass API nếu chưa cấu hình GOOGLE_PLACES_API_KEY.
 */
function fetchLiveNearbyPlaces(
    float $lat,
    float $lng,
    int $groupId,
    string $companion,
    string $weather,
    bool $isLateNight,
    int $radiusMeters = 3500
): array {
    $apiKey = getenv('GOOGLE_PLACES_API_KEY') ?: ($_ENV['GOOGLE_PLACES_API_KEY'] ?? '');

    if ($apiKey !== '') {
        $googleResult = fetchGooglePlacesNew($apiKey, $lat, $lng, $groupId, $companion, $weather, $isLateNight, $radiusMeters);
        if (!empty($googleResult['places'])) {
            return $googleResult;
        }
    }

    $osmPlaces = fetchOverpassPlaces($lat, $lng, $groupId, $companion, $weather, $isLateNight, $radiusMeters);
    return [
        'provider' => 'overpass_osm',
        'places' => $osmPlaces
    ];
}

function fetchGooglePlacesNew(
    string $apiKey,
    float $lat,
    float $lng,
    int $groupId,
    string $companion,
    string $weather,
    bool $isLateNight,
    int $radiusMeters
): array {
    $cacheKey = sprintf('gp_%.2f_%.2f_%d_%d', $lat, $lng, $groupId, $radiusMeters);
    $cacheFile = __DIR__ . '/../data/gplaces_cache_' . md5($cacheKey) . '.json';

    $rawPlaces = null;
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 1800)) {
        $rawPlaces = json_decode(file_get_contents($cacheFile), true);
    }

    if ($rawPlaces === null) {
        $includedTypes = match (true) {
            $isLateNight => ['restaurant', 'cafe', 'fast_food_restaurant'],
            $groupId === 6 => ['bowling_alley', 'amusement_center', 'restaurant', 'park'],
            in_array($groupId, [1, 7]) => ['cafe', 'park', 'art_gallery', 'book_store', 'restaurant'],
            in_array($groupId, [3, 11]) => ['museum', 'art_gallery', 'cafe', 'book_store', 'movie_theater', 'park'],
            default => ['cafe', 'restaurant', 'bakery', 'park', 'movie_theater', 'book_store']
        };

        if ($weather === 'rainy') {
            $includedTypes = array_values(array_diff($includedTypes, ['park']));
        }

        $payload = json_encode([
            'includedTypes' => $includedTypes,
            'maxResultCount' => 20,
            'rankPreference' => 'DISTANCE',
            'languageCode' => 'vi',
            'locationRestriction' => [
                'circle' => [
                    'center' => [
                        'latitude' => $lat,
                        'longitude' => $lng
                    ],
                    'radius' => (float)$radiusMeters
                ]
            ]
        ]);

        $fieldMask = implode(',', [
            'places.id',
            'places.displayName',
            'places.formattedAddress',
            'places.location',
            'places.types',
            'places.rating',
            'places.userRatingCount',
            'places.regularOpeningHours.openNow',
            'places.priceLevel',
            'places.googleMapsUri',
            'places.editorialSummary'
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'timeout' => 4.5,
                'header' => implode("\r\n", [
                    'Content-Type: application/json',
                    'X-Goog-Api-Key: ' . $apiKey,
                    'X-Goog-FieldMask: ' . $fieldMask
                ]) . "\r\n",
                'content' => $payload
            ]
        ]);

        $raw = @file_get_contents('https://places.googleapis.com/v1/places:searchNearby', false, $ctx);
        if ($raw !== false) {
            $parsed = json_decode($raw, true);
            $rawPlaces = $parsed['places'] ?? [];
            if (!empty($rawPlaces)) {
                @file_put_contents($cacheFile, json_encode($rawPlaces, JSON_UNESCAPED_UNICODE));
            }
        } else {
            $rawPlaces = [];
        }
    }

    $mapped = [];
    foreach ($rawPlaces as $gp) {
        $name = trim($gp['displayName']['text'] ?? '');
        $pLat = $gp['location']['latitude'] ?? null;
        $pLng = $gp['location']['longitude'] ?? null;
        if (!$name || $pLat === null || $pLng === null) continue;

        $types = $gp['types'] ?? [];
        $openNow = $gp['regularOpeningHours']['openNow'] ?? null;
        if ($isLateNight && $openNow === false) continue;

        $isPark = in_array('park', $types, true);
        $indoor = !$isPark;
        if ($weather === 'rainy' && !$indoor) continue;

        $stage = 'chill';
        $category = 'Điểm dừng Google Places';
        $activity = 'Dành 15 phút thả lỏng, cất điện thoại và hít thở nhẹ nhàng tại đây.';
        $noise = 'moderate';

        if (array_intersect($types, ['restaurant', 'fast_food_restaurant', 'meal_takeaway'])) {
            $stage = 'eat';
            $category = 'Ăn uống (Google Places)';
            $activity = 'Thưởng thức một bữa ăn nóng hổi để nạp lại năng lượng.';
        } elseif (array_intersect($types, ['cafe', 'coffee_shop', 'bakery'])) {
            $stage = 'chill';
            $category = in_array('bakery', $types, true) ? 'Tiệm bánh & Cafe' : 'Quán Cafe';
            $activity = 'Gọi một món nước yêu thích, ngồi thư giãn và tận hưởng không gian.';
            $noise = 'quiet';
        } elseif ($isPark) {
            $stage = 'activity';
            $category = 'Công viên';
            $activity = 'Đi bộ chậm dưới tán cây xanh để đầu óc thoáng đãng hơn.';
        } elseif (array_intersect($types, ['bowling_alley', 'amusement_center'])) {
            $stage = 'activity';
            $category = 'Vận động & Giải trí';
            $activity = 'Vận động hết mình để giải phóng căng thẳng tích tụ.';
            $noise = 'lively';
        } elseif (array_intersect($types, ['movie_theater', 'museum', 'art_gallery', 'book_store'])) {
            $stage = 'activity';
            $category = match (true) {
                in_array('movie_theater', $types, true) => 'Rạp chiếu phim',
                in_array('book_store', $types, true) => 'Nhà sách',
                default => 'Bảo tàng / Nghệ thuật'
            };
            $activity = 'Dành thời gian cho nghệ thuật, sách hoặc phim ảnh để làm mới tâm trí.';
            $noise = 'quiet';
        }

        if ($companion === 'couple' && in_array($groupId, [2, 4, 7, 8], true) && $noise === 'lively') continue;

        $priceTier = match ($gp['priceLevel'] ?? '') {
            'PRICE_LEVEL_INEXPENSIVE', 'PRICE_LEVEL_FREE' => 'low',
            'PRICE_LEVEL_EXPENSIVE', 'PRICE_LEVEL_VERY_EXPENSIVE' => 'high',
            default => 'medium'
        };

        $address = $gp['formattedAddress'] ?? 'Gần vị trí của bạn';
        $summary = $gp['editorialSummary']['text'] ?? "Địa điểm thực tế gần vị trí của bạn từ Google Places API (New).";

        $mapped[] = [
            'id' => 'gp_' . ($gp['id'] ?? md5($name)),
            'name' => $name,
            'category' => $category,
            'stage' => $stage,
            'district' => 'Gần bạn (Google Places)',
            'lat' => (float)$pLat,
            'lng' => (float)$pLng,
            'open_hour' => 0,
            'close_hour' => 24,
            'is_24h' => ($isLateNight && $openNow === true),
            'indoor' => $indoor,
            'has_glass_rain_view' => in_array('cafe', $types, true),
            'has_ac' => $indoor,
            'noise_level' => $noise,
            'age_restricted' => false,
            'price_tier' => $priceTier,
            'warm_food' => ($stage === 'eat'),
            'emotions' => [$groupId],
            'companions' => [$companion],
            'vibe_tags' => array_values(array_filter([
                'Google Places (New)',
                $openNow === true ? '🟢 Đang mở cửa' : null,
                $indoor ? 'Trong nhà' : 'Ngoài trời'
            ])),
            'suggested_activity' => $activity,
            'description' => $summary,
            'address' => $address,
            'google_rating' => $gp['rating'] ?? null,
            'google_rating_count' => $gp['userRatingCount'] ?? null,
            'open_now' => $openNow,
            'gmaps_search_url' => $gp['googleMapsUri'] ?? ('https://www.google.com/maps/search/?api=1&query=' . urlencode($name . ' ' . $address)),
            'source' => 'google_places_new',
        ];
    }

    return [
        'provider' => 'google_places_new',
        'places' => $mapped
    ];
}

function fetchOverpassPlaces(
    float $lat,
    float $lng,
    int $groupId,
    string $companion,
    string $weather,
    bool $isLateNight,
    int $radiusMeters = 3500
): array {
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

        $stage = 'chill';
        $category = 'Điểm dừng gần bạn';
        $activity = 'Dành 15 phút thả lỏng, cất điện thoại và hít thở nhẹ nhàng tại đây.';
        $noise = 'moderate';

        if (in_array($amenity, ['restaurant', 'fast_food'], true)) {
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
        } elseif (in_array($tourism, ['museum', 'gallery'], true) || in_array($amenity, ['cinema', 'library', 'arts_centre'], true) || in_array($shop, ['books', 'florist'], true)) {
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

        if ($companion === 'couple' && in_array($groupId, [2, 4, 7, 8], true) && $noise === 'lively') continue;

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
            'gmaps_search_url' => 'https://www.google.com/maps/search/?api=1&query=' . urlencode($name . ' ' . $address),
            'source' => 'overpass_osm',
        ];
    }

    return $mapped;
}
