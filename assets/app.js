const state = {
    currentStep: 0,
    ageGroup: '18-22',
    theme: 'neutral',
    lat: 10.7769,
    lng: 106.7009,
    weather: 'cool',
    hourOverride: '',
    emotion: null,
    reason: 'skip',
    note: '',
    battery: null,
    companion: null,
    selectedPlaceId: null,
    lastPlaces: [],
    excludeIds: []
};

const CLOUD_WHISPERS = {
    0: '☁️ Chọn nhẹ một tông màu và để tụi mình đồng hành cùng bạn nhé.',
    1: '☁️ Gió đang thổi nhè nhẹ... Hôm nay lòng bạn đang ở trạng thái nào?',
    2: '☁️ Mây trôi chậm lại một chút để lắng nghe câu chuyện của bạn.',
    3: '☁️ Chọn một bầu không khí khiến bạn thấy dễ thở nhất lúc này.',
    4: '☁️ Đi một mình hay đi cùng ai đều có nét bình yên riêng.',
    5: '☁️ Đám mây đang tìm kiếm những điểm dừng chân gần bạn nhất...'
};

const EMOTIONS = [
    { id: 'joyful', label: '☀️ Vui rạng rỡ', reply: 'Thấy bạn vui tự nhiên mình cũng mỉm cười theo! Hôm nay mình đi đâu để giữ trọn năng lượng đẹp này nhé.' },
    { id: 'normal', label: '🍃 Bình thường', reply: 'Một ngày bình thường mà lòng yên ổn cũng đã rất đáng quý rồi. Mình thêm một chút gia vị nhỏ cho hôm nay nhé?' },
    { id: 'moody', label: '☁️ Hơi tâm trạng', reply: 'Chậm lại một chút để lòng mình được thở nhé. Không cần phải gồng lên lúc nào cũng ổn đâu.' },
    { id: 'sad', label: '🌧️ Buồn', reply: 'Lại đây mình ôm một cái thật chặt nhé. Hôm nay chưa ổn cũng không sao cả, cứ để mình đi cùng bạn một đoạn nha.' },
    { id: 'exhausted', label: '🪫 Mệt mỏi / Kiệt sức', reply: 'Pin điện thoại còn cần sạc, huống gì là bạn. Hôm nay bạn đã cố gắng đủ nhiều rồi, giờ là lúc tạm gác mọi thứ lại thôi.' },
    { id: 'frustrated', label: '🌋 Bực bội / Bí bách', reply: 'Thở ra một hơi thật dài nào. Để gió ngoài kia cuốn bớt mấy chuyện khó chịu đi giúp bạn nhé.' }
];

const STEP2_BY_EMOTION = {
    joyful: {
        title: 'Bước 2: Điều gì làm hôm nay của bạn rạng rỡ thế?',
        placeholder: 'Chia sẻ thêm niềm vui hôm nay nếu bạn muốn (ví dụ: vừa xong deadline, nhận tin vui...)',
        skipText: 'Hôm nay mình chỉ muốn đi tận hưởng luôn, khỏi cần kể lý do',
        options: [
            { id: 'done_deadline', label: '🎉 Vừa xong việc khó / Hết deadline', reply: 'Chúc mừng bạn nha! Cảm giác trút được gánh nặng thật sự rất nhẹ nhõm, hôm nay mình tự thưởng cho bản thân một chút nhé.' },
            { id: 'love_happy', label: '💖 Chuyện tình cảm / Người thương', reply: 'Ngọt ngào quá đi! Giữ trọn niềm vui này bằng một điểm hẹn thật xinh hôm nay nhé.' },
            { id: 'family_happy', label: '🌿 Gặp gỡ bạn bè / Gia đình', reply: 'Ở bên những người mình thương lúc nào cũng tiếp thêm thật nhiều năng lượng vui vẻ.' },
            { id: 'spontaneous_joy', label: '✨ Tự nhiên thấy yêu đời thôi', reply: 'Năng lượng tích cực tự nhiên thế này quý lắm đó, cùng đi tận hưởng một ngày thật đẹp nào!' }
        ]
    },
    normal: {
        title: 'Bước 2: Hôm nay điều gì đang hiện hữu trong tâm trí bạn?',
        placeholder: 'Bạn có thể ghi vài dòng về ngày hôm nay (ví dụ: muốn đi đâu đó đổi gió, vừa xong việc...)',
        skipText: 'Hôm nay mình chỉ muốn đi dạo đâu đó cho mới mẻ',
        options: [
            { id: 'done_deadline', label: '🏁 Vừa hoàn thành xong việc / Nhẹ nhõm', reply: 'Vậy là xong xuôi rồi! Tự thưởng cho mình một khoảng thời gian thảnh thơi nhé.' },
            { id: 'self_date_chill', label: '🍃 Chỉ là một ngày bình lặng muốn đổi gió', reply: 'Một ngày bình thường mà biết tự chiều mình là một ngày rất đáng nhớ rồi.' },
            { id: 'empty_bored', label: '🌫️ Hơi chán / Trống rỗng không rõ lý do', reply: 'Không sao hết, có những ngày trời bỗng dưng nhiều mây nhẹ thôi. Mình đi đâu đó đổi không khí chút nha.' },
            { id: 'work', label: '💼 Vẫn còn chút dư âm công việc / học tập', reply: 'Tạm gác lại một nhịp, ra ngoài hít thở rồi mọi thứ sẽ trôi chảy hơn thôi.' }
        ]
    },
    down: {
        title: 'Bước 2: Chuyện gì làm lòng bạn chùng xuống vậy?',
        placeholder: 'Nếu muốn, bạn có thể gõ vài dòng tâm sự ở đây (ví dụ: hơi lo lắng, áp lực, nhớ nhà...)',
        skipText: 'Hôm nay mình chưa muốn kể, chỉ muốn đi đâu đó thôi',
        options: [
            { id: 'work', label: '💼 Áp lực công việc / học tập', reply: 'Hôm nay năng suất thấp một chút cũng không làm giá trị của bạn thấp đi đâu. Việc chưa xong thì mai tính tiếp, tối nay mình nghỉ đã.' },
            { id: 'love', label: '💔 Chuyện tình cảm', reply: 'Buồn vì đã từng thật lòng là chuyện rất bình thường. Đừng vội ép tim mình quên ngay hôm nay, cứ dịu dàng với chính mình trước đã nhé.' },
            { id: 'family', label: '🏠 Gia đình / Bạn bè', reply: 'Có những khoảng cách làm mình thấy chênh vênh lắm, đúng không? Tạm bước ra ngoài một lát để lòng mình có thêm khoảng thở nha.' },
            { id: 'none', label: '🌫️ Chẳng vì lý do gì cả', reply: 'Không sao hết, có những ngày trời bỗng dưng nhiều mây thôi. Không nhất thiết phải hiểu hết mọi chuyện ngay lúc này đâu.' }
        ]
    }
};

const BATTERIES = [
    { id: 'low', label: '🤫 Một góc thật yên, ít tiếng ồn', reply: 'Mình sẽ ưu tiên những nơi thật tĩnh lặng, ánh sáng dịu để bạn thoải mái ở một mình hoặc trò chuyện khẽ.' },
    { id: 'half', label: '☕ Thoáng nhẹ, có chút rì rầm dễ chịu', reply: 'Không quá vắng cũng chẳng ồn ào, vừa đủ nghe tiếng phố xá hoặc nhạc nhẹ cho lòng đỡ trống.' },
    { id: 'full', label: '🎉 Rộn ràng, có hoạt động để giải tỏa', reply: 'Chọn những nơi đông vui, có vận động hoặc ăn uống rôm rả để xả hết năng lượng nhé!' }
];

const COMPANIONS = [
    { id: 'solo', label: '🧍 Đi 1 mình', reply: 'Hẹn hò với chính mình cũng tuyệt lắm đó. Ngồi một mình mà vẫn thấy bình yên là một điều rất ngầu rồi.' },
    { id: 'couple', label: '👩‍❤️‍👨 Đi đôi', reply: 'Chúc hai bạn có những phút giây thật êm đềm và đáng nhớ bên nhau.' },
    { id: 'group', label: '👨‍👩‍👧‍👦 Hội bạn / Gia đình', reply: 'Đôi khi chỉ cần một bữa ăn ngon cùng những người mình thương là đủ nạp lại cả tuần.' }
];

const STAGE_LABELS = {
    eat: 'Chặng 1: Ấm bụng / Nạp năng lượng',
    chill: 'Chặng 2: Dừng chân / Chữa lành',
    activity: 'Chặng 3: Trải nghiệm / Đổi gió'
};

function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.classList.remove('hidden');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.add('hidden'), 3200);
}

function applyAtmosphere() {
    const weather = document.getElementById('weather').value;
    const hourVal = document.getElementById('hourOverride').value;
    const hour = hourVal !== '' ? parseInt(hourVal, 10) : new Date().getHours();

    document.body.classList.remove('sky-rainy', 'sky-night');
    if (hour >= 22 || hour < 4) {
        document.body.classList.add('sky-night');
    } else if (weather === 'rainy') {
        document.body.classList.add('sky-rainy');
    }
}

async function fetchLiveWeather(lat, lng) {
    const pillText = document.getElementById('live-weather-text');
    try {
        const res = await fetch(`api/weather.php?lat=${lat}&lng=${lng}`).then(r => r.json());
        const srcTag = res.source === 'open-meteo' ? 'Open-Meteo Live' : 'Dự phòng';
        pillText.textContent = `🌡️ ${res.temperature}°C • ${res.label} (${srcTag})`;
        document.getElementById('weather').value = res.weather;
        state.weather = res.weather;
        applyAtmosphere();
    } catch {
        pillText.textContent = '🌤️ Đang dùng thời tiết mặc định';
    }
}

document.querySelectorAll('#theme-options .opt-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#theme-options .opt-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        state.theme = btn.dataset.theme;
        document.body.classList.remove('theme-neutral', 'theme-male', 'theme-female');
        document.body.classList.add('theme-' + state.theme);
    });
});

document.getElementById('weather').addEventListener('change', applyAtmosphere);
document.getElementById('hourOverride').addEventListener('change', applyAtmosphere);
document.getElementById('districtFallback').addEventListener('change', e => {
    const [lat, lng] = e.target.value.split(',').map(Number);
    state.lat = lat;
    state.lng = lng;
    fetchLiveWeather(lat, lng);
});

document.getElementById('btn-gps').addEventListener('click', () => {
    const status = document.getElementById('gps-status');
    if (!navigator.geolocation) {
        status.textContent = 'Trình duyệt không hỗ trợ GPS, bạn chọn quận bên dưới nhé.';
        return;
    }
    status.textContent = 'Đang xác định vị trí & tên khu vực...';
    navigator.geolocation.getCurrentPosition(
        async pos => {
            state.lat = pos.coords.latitude;
            state.lng = pos.coords.longitude;
            fetchLiveWeather(state.lat, state.lng);
            try {
                const geo = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${state.lat}&lon=${state.lng}`).then(r => r.json());
                const addr = geo.address || {};
                const area = addr.suburb || addr.quarter || addr.city_district || addr.road || 'Vị trí của bạn';
                status.textContent = `📍 Đã định vị: ${area} (${state.lat.toFixed(4)}, ${state.lng.toFixed(4)})`;
            } catch {
                status.textContent = `📍 Đã lấy GPS (${state.lat.toFixed(4)}, ${state.lng.toFixed(4)})`;
            }
        },
        () => {
            status.textContent = 'Không lấy được GPS, hệ thống sẽ dùng khu vực bạn chọn bên dưới.';
        }
    );
});

function renderOptions(containerId, items, stateKey, replyId, nextBtnId, onSelectExtra = null) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';
    items.forEach((item, idx) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'opt-btn';
        btn.style.animationDelay = `${idx * 60}ms`;
        btn.textContent = item.label;
        btn.onclick = () => {
            container.querySelectorAll('.opt-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            state[stateKey] = item.id;
            const replyBox = document.getElementById(replyId);
            replyBox.classList.add('hidden');
            void replyBox.offsetWidth;
            replyBox.textContent = item.reply;
            replyBox.classList.remove('hidden');
            document.getElementById(nextBtnId).classList.remove('hidden');
            if (onSelectExtra) onSelectExtra(item.id);
        };
        container.appendChild(btn);
    });
}

let lastStep2Emotion = null;
function setupStep2ByEmotion() {
    if (lastStep2Emotion === state.emotion) return;
    lastStep2Emotion = state.emotion;
    const cfg = STEP2_BY_EMOTION[state.emotion] || STEP2_BY_EMOTION.down;
    document.getElementById('step-2-title').textContent = cfg.title;
    document.getElementById('noteInput').placeholder = cfg.placeholder;
    document.getElementById('skip-reason-btn').textContent = cfg.skipText;
    document.getElementById('reply-2').classList.add('hidden');
    document.getElementById('next-2').classList.add('hidden');
    state.reason = 'skip';
    renderOptions('reason-options', cfg.options, 'reason', 'reply-2', 'next-2');
}

renderOptions('emotion-options', EMOTIONS, 'emotion', 'reply-1', 'next-1', () => setupStep2ByEmotion());
renderOptions('battery-options', BATTERIES, 'battery', 'reply-3', 'next-3');
renderOptions('companion-options', COMPANIONS, 'companion', 'reply-4', 'next-4');

function updateCloudWhisper(text) {
    const el = document.getElementById('cloud-whisper');
    el.style.animation = 'none';
    void el.offsetWidth;
    el.textContent = text;
    el.style.animation = 'cloudGlideText 0.9s cubic-bezier(0.16, 1, 0.3, 1) both';
}

const STEP_TITLES = [
    'Bước 0 / 5 • Thiết lập ban đầu',
    'Bước 1 / 5 • Chạm cảm xúc',
    'Bước 2 / 5 • Lắng nghe câu chuyện',
    'Bước 3 / 5 • Không gian mong muốn',
    'Bước 4 / 5 • Bạn đồng hành',
    'Bước 5 / 5 • Gợi ý lộ trình'
];

function updateProgress(step) {
    const pct = Math.min(100, Math.round(((step + 1) / 6) * 100));
    document.getElementById('progress-bar').style.width = pct + '%';

    const labelEl = document.getElementById('step-label-pill');
    if (labelEl && STEP_TITLES[step]) labelEl.textContent = STEP_TITLES[step];

    const dots = document.querySelectorAll('#step-dots .step-dot');
    dots.forEach((dot, idx) => {
        dot.classList.remove('active', 'done');
        if (idx < step) dot.classList.add('done');
        else if (idx === step) dot.classList.add('active');
    });

    if (CLOUD_WHISPERS[step]) updateCloudWhisper(CLOUD_WHISPERS[step]);
}

function showCardWithTransition(hideEl, showEl, isForward = true) {
    if (hideEl && !hideEl.classList.contains('hidden')) {
        hideEl.classList.remove('anim-enter-next', 'anim-enter-prev');
        hideEl.classList.add('anim-exit');
        setTimeout(() => {
            hideEl.classList.add('hidden');
            hideEl.classList.remove('anim-exit');
            revealCard(showEl, isForward);
        }, 230);
    } else {
        revealCard(showEl, isForward);
    }
}

function revealCard(el, isForward) {
    el.classList.remove('hidden', 'anim-enter-next', 'anim-enter-prev');
    void el.offsetWidth;
    el.classList.add(isForward ? 'anim-enter-next' : 'anim-enter-prev');
}

function goToStep(step) {
    if (step === 1) {
        state.ageGroup = document.getElementById('ageGroup').value;
        state.weather = document.getElementById('weather').value;
        state.hourOverride = document.getElementById('hourOverride').value;
        const distVal = document.getElementById('districtFallback').value.split(',');
        if (document.getElementById('gps-status').textContent.indexOf('Đã định vị') === -1) {
            state.lat = parseFloat(distVal[0]);
            state.lng = parseFloat(distVal[1]);
        }
    }
    if (step === 2) setupStep2ByEmotion();

    const isForward = step >= state.currentStep;
    const prevEl = document.getElementById('step-' + state.currentStep);
    const nextEl = document.getElementById('step-' + step);
    state.currentStep = step;
    updateProgress(step);
    showCardWithTransition(prevEl, nextEl, isForward);
}

function skipReason() {
    state.reason = 'skip';
    goToStep(3);
}

let mapInstance = null;

async function submitJourney(isShuffle = false) {
    state.note = document.getElementById('noteInput').value;
    const fromEl = isShuffle ? document.getElementById('step-result') : document.getElementById('step-4');
    const loadingEl = document.getElementById('step-loading');
    updateProgress(5);
    showCardWithTransition(fromEl, loadingEl, true);

    const clientHour = state.hourOverride !== '' ? parseInt(state.hourOverride, 10) : new Date().getHours();

    const [res] = await Promise.all([
        fetch('api/recommend.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                ageGroup: state.ageGroup,
                lat: state.lat,
                lng: state.lng,
                emotion: state.emotion,
                reason: state.reason,
                note: state.note,
                battery: state.battery,
                companion: state.companion,
                weather: state.weather,
                hour: clientHour,
                excludeIds: isShuffle ? state.excludeIds : []
            })
        }).then(r => r.json()),
        new Promise(resolve => setTimeout(resolve, isShuffle ? 1200 : 2100))
    ]);

    state.lastPlaces = res.places;
    state.excludeIds = [...new Set([...state.excludeIds, ...res.places.map(p => p.id)])];

    const routePoints = [[state.lat, state.lng], ...res.places.map(p => [p.lat, p.lng])];
    let osrm = { source: 'fallback', geometry: routePoints };
    try {
        osrm = await fetch('api/route.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ points: routePoints })
        }).then(r => r.json());
    } catch {}

    const resultEl = document.getElementById('step-result');
    updateCloudWhisper(`☁️ Đã tìm thấy hành trình cho trạng thái: ${res.emotionGroupName}`);
    showCardWithTransition(loadingEl, resultEl, true);

    document.getElementById('result-title').textContent = `Gợi ý cho trạng thái: ${res.emotionGroupName}`;
    const openings = state.emotion === 'joyful'
        ? [
            'Hôm nay năng lượng của bạn thật rạng rỡ! Hãy giữ trọn cảm giác tuyệt vời này qua những điểm dừng dưới đây nhé.',
            'Một ngày vui lại thêm một chuyến đi nhẹ nhàng — cùng lưu giữ khoảnh khắc đẹp hôm nay nào!'
        ]
        : [
            'Mọi vết thương đều cần thời gian, nhưng trước mắt mình đi ăn ngon một bữa cho ấm bụng đã nhé!',
            'Một ly đồ uống ngon không giải quyết hết mọi vấn đề, nhưng uống xong mình sẽ thấy dễ thở và đủ sức đối mặt hơn.',
            'Ở điểm dừng này, thử cất điện thoại 15 phút nha. Hôm nay bạn chỉ cần sống chậm lại một nhịp thôi.'
        ];
    document.getElementById('opening-msg').textContent = openings[Math.floor(Math.random() * openings.length)];

    document.getElementById('care-box').classList.toggle('hidden', !res.careNote);
    if (res.careNote) document.getElementById('care-box').textContent = res.careNote;

    document.getElementById('safety-box').classList.toggle('hidden', !res.safetyNotice);
    if (res.safetyNotice) document.getElementById('safety-box').textContent = '⚠️ ' + res.safetyNotice;

    document.getElementById('fallback-box').classList.toggle('hidden', !res.fallbackNote);
    if (res.fallbackNote) document.getElementById('fallback-box').textContent = '💡 ' + res.fallbackNote;

    const totalKm = osrm.distance_km || res.totalRouteKm;
    const estMin = osrm.duration_min || res.estMinutes;
    const routeSrc = osrm.source === 'osrm' ? 'Đường thực tế OSRM' : 'Ước lượng';
    const providerLabel = res.liveProvider === 'google_places_new' ? 'Google Places API (New)' : 'Bản đồ thực tế & Kho chọn lọc';

    document.getElementById('route-summary').innerHTML = `
        <span>🗺️ <strong>Lộ trình:</strong> ${res.places.length} điểm chính</span>
        <span>📏 <strong>Quãng đường (${routeSrc}):</strong> ~${totalKm} km</span>
        <span>🛵 <strong>Di chuyển:</strong> ~${estMin} phút</span>
        <span>🌐 <strong>Nguồn dữ liệu:</strong> ${providerLabel}</span>
    `;

    setTimeout(() => renderMapAndPlaces(res.places, res.moreNearby || [], osrm.geometry), 280);
}

function shuffleJourney() {
    submitJourney(true);
}

function copyItinerary() {
    if (!state.lastPlaces.length) return;
    const lines = state.lastPlaces.map((p, i) => `${i + 1}. ${p.name} (${p.district}) — ${p.address}\n   Google Maps: ${p.gmaps_search_url}`);
    const text = `🌿 Lịch trình Web Hành Trình của mình hôm nay:\n${lines.join('\n')}`;
    navigator.clipboard?.writeText(text).then(() => {
        showToast('📋 Đã sao chép lịch trình kèm link Google Maps!');
    }).catch(() => {
        showToast('Không thể sao chép tự động trên trình duyệt này.');
    });
}

function renderMapAndPlaces(places, moreNearby, routeGeometry) {
    if (mapInstance) mapInstance.remove();
    mapInstance = L.map('map').setView([state.lat, state.lng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(mapInstance);

    L.marker([state.lat, state.lng]).addTo(mapInstance).bindPopup('📍 Vị trí của bạn').openPopup();

    const list = document.getElementById('places-list');
    list.innerHTML = '';

    places.forEach((p, idx) => {
        const gmapsDir = `https://www.google.com/maps/dir/?api=1&origin=${state.lat},${state.lng}&destination=${p.lat},${p.lng}`;
        const gmapsView = p.gmaps_search_url || `https://www.google.com/maps/search/?api=1&query=${p.lat},${p.lng}`;

        L.marker([p.lat, p.lng]).addTo(mapInstance).bindPopup(
            `<b>Điểm ${idx + 1}: ${p.name}</b><br>${p.distance_km} km<br><a href="${gmapsView}" target="_blank">Mở trên Google Maps</a>`
        );

        const stageLabel = STAGE_LABELS[p.stage] || `Điểm dừng ${idx + 1}`;
        const googleRatingBadge = p.google_rating
            ? `<span class="badge">🌟 Google ${p.google_rating} (${p.google_rating_count || 0})</span>`
            : '';
        const ratingBadge = p.avg_stars
            ? `<span class="badge">⭐ ${p.avg_stars}/5 (${p.mood_fit_pct}% hợp mood)</span>`
            : '';
        const vibeHtml = (p.vibe_tags || []).map(t => `<span class="badge">${t}</span>`).join('');
        const savedIds = JSON.parse(localStorage.getItem('savedPlaces') || '[]');
        const isSaved = savedIds.includes(p.id);

        const card = document.createElement('div');
        card.className = 'place-card';
        card.style.animationDelay = `${idx * 130}ms`;
        card.innerHTML = `
            <div style="font-size:0.82rem; color:var(--accent); font-weight:600; margin-bottom:4px;">${stageLabel}</div>
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                <strong style="font-size:1.06rem;">${idx + 1}. ${p.name}</strong>
                <span class="badge">Cách bạn ${p.distance_km} km</span>
            </div>
            <div style="margin: 8px 0;">
                <span class="badge">${p.category}</span>
                <span class="badge">${p.district}</span>
                ${p.is_24h ? '<span class="badge">🌙 Mở đêm / 24h</span>' : ''}
                ${googleRatingBadge}
                ${ratingBadge}
                ${vibeHtml}
            </div>
            <p style="margin: 6px 0; color: var(--muted); font-size: 0.92rem;">${p.description}</p>
            ${p.suggested_activity ? `<p style="margin: 6px 0; font-size: 0.9rem;">✨ <em>Gợi ý nhỏ: ${p.suggested_activity}</em></p>` : ''}
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-top:12px;">
                <small style="color:var(--muted);">📍 ${p.address}</small>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" class="btn-save ${isSaved ? 'saved' : ''}">${isSaved ? '❤️ Đã lưu' : '🤍 Lưu'}</button>
                    <a href="${gmapsView}" target="_blank" class="btn-secondary" style="padding:7px 12px; font-size:0.84rem; text-decoration:none;">🗺️ Xem Google Maps</a>
                    <a href="${gmapsDir}" target="_blank" class="btn-secondary" style="padding:7px 12px; font-size:0.84rem; text-decoration:none;">🧭 Chỉ đường</a>
                    <button type="button" class="btn-primary btn-fb" style="padding:7px 14px; font-size:0.84rem;">⭐ Đánh giá</button>
                </div>
            </div>
        `;
        card.querySelector('.btn-save').onclick = (e) => toggleSavePlace(p.id, e.currentTarget);
        card.querySelector('.btn-fb').onclick = () => openFeedback(p);
        list.appendChild(card);
    });

    // Hiển thị thêm các điểm gần khu vực của bạn
    const moreSection = document.getElementById('more-nearby-section');
    const moreGrid = document.getElementById('more-nearby-grid');
    moreGrid.innerHTML = '';

    if (moreNearby.length > 0) {
        moreSection.classList.remove('hidden');
        moreNearby.forEach((p, idx) => {
            const gmapsDir = `https://www.google.com/maps/dir/?api=1&origin=${state.lat},${state.lng}&destination=${p.lat},${p.lng}`;
            const gmapsView = p.gmaps_search_url || `https://www.google.com/maps/search/?api=1&query=${p.lat},${p.lng}`;

            L.circleMarker([p.lat, p.lng], {
                radius: 7,
                color: '#527960',
                fillColor: '#84a98c',
                fillOpacity: 0.85
            }).addTo(mapInstance).bindPopup(
                `<b>${p.name}</b><br>${p.distance_km} km<br><a href="${gmapsView}" target="_blank">Xem trên Google Maps</a>`
            );

            const card = document.createElement('div');
            card.className = 'place-card';
            card.style.marginBottom = '0';
            card.style.animationDelay = `${(idx + 3) * 80}ms`;
            const vibes = (p.vibe_tags || []).map(v => `<span class="badge">${v}</span>`).join('');
            card.innerHTML = `
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                    <strong style="font-size:0.98rem;">${p.name}</strong>
                    <span class="badge">${p.distance_km} km</span>
                </div>
                <div style="margin:6px 0;">
                    <span class="badge">${p.category}</span>
                    <span class="badge">${p.district}</span>
                    ${vibes}
                </div>
                <p style="font-size:0.86rem; color:var(--muted); margin:6px 0;">${p.description}</p>
                <small style="display:block; color:var(--muted); margin-bottom:10px;">📍 ${p.address}</small>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a href="${gmapsView}" target="_blank" class="btn-secondary" style="padding:6px 11px; font-size:0.82rem; text-decoration:none;">🗺️ Google Maps</a>
                    <a href="${gmapsDir}" target="_blank" class="btn-secondary" style="padding:6px 11px; font-size:0.82rem; text-decoration:none;">🧭 Chỉ đường</a>
                </div>
            `;
            moreGrid.appendChild(card);
        });
    } else {
        moreSection.classList.add('hidden');
    }

    if (routeGeometry && routeGeometry.length > 1) {
        const line = L.polyline(routeGeometry, { color: '#527960', weight: 4.5, opacity: 0.85 }).addTo(mapInstance);
        mapInstance.fitBounds(line.getBounds(), { padding: [30, 30] });
    }
}

// Feedback modal
let selectedMoodFit = '';
document.querySelectorAll('#fb-mood-options .opt-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#fb-mood-options .opt-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        selectedMoodFit = btn.dataset.mood;
    });
});

document.querySelectorAll('#fb-tag-pills .tag-pill').forEach(pill => {
    pill.addEventListener('click', () => pill.classList.toggle('active'));
});

document.getElementById('feedback-modal').addEventListener('click', e => {
    if (e.target.id === 'feedback-modal') closeFeedback();
});

function openFeedback(place) {
    state.selectedPlaceId = place.id;
    selectedMoodFit = '';
    document.querySelectorAll('#fb-mood-options .opt-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('#fb-tag-pills .tag-pill').forEach(p => p.classList.remove('active'));
    document.getElementById('fb-place-name').textContent = place.name;
    document.getElementById('feedback-modal').classList.remove('hidden');
}

function closeFeedback() {
    document.getElementById('feedback-modal').classList.add('hidden');
}

async function submitFeedback() {
    if (!selectedMoodFit) {
        showToast('Bạn chọn giúp mình mức độ hợp mood nhé!');
        return;
    }
    const stars = document.getElementById('fb-stars').value;
    const tags = Array.from(document.querySelectorAll('#fb-tag-pills .tag-pill.active')).map(p => p.dataset.tag);

    const res = await fetch('api/feedback.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            placeId: state.selectedPlaceId,
            moodFit: selectedMoodFit,
            stars: parseInt(stars, 10),
            tags
        })
    }).then(r => r.json());

    showToast(res.message || 'Cảm ơn bạn đã chia sẻ!');
    closeFeedback();
}

function toggleSavePlace(placeId, btnEl) {
    let saved = JSON.parse(localStorage.getItem('savedPlaces') || '[]');
    if (saved.includes(placeId)) {
        saved = saved.filter(id => id !== placeId);
        btnEl.classList.remove('saved');
        btnEl.textContent = '🤍 Lưu';
        showToast('Đã bỏ khỏi danh sách yêu thích.');
    } else {
        saved.push(placeId);
        btnEl.classList.add('saved');
        btnEl.textContent = '❤️ Đã lưu';
        showToast('❤️ Đã lưu điểm đến vào bộ sưu tập của bạn!');
    }
    localStorage.setItem('savedPlaces', JSON.stringify(saved));
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeFeedback();
});

applyAtmosphere();
fetchLiveWeather(state.lat, state.lng);
