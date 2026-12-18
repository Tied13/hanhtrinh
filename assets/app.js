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
    selectedPlaceId: null
};

const EMOTIONS = [
    { id: 'joyful', label: '☀️ Vui rạng rỡ', reply: 'Thấy bạn vui tự nhiên mình cũng mỉm cười theo! Hôm nay mình đi đâu để giữ trọn năng lượng đẹp này nhé.' },
    { id: 'normal', label: '🍃 Bình thường', reply: 'Một ngày bình thường mà lòng yên ổn cũng đã rất đáng quý rồi. Mình thêm một chút gia vị nhỏ cho hôm nay nhé?' },
    { id: 'moody', label: '☁️ Hơi tâm trạng', reply: 'Chậm lại một chút để lòng mình được thở nhé. Không cần phải gồng lên lúc nào cũng ổn đâu.' },
    { id: 'sad', label: '🌧️ Buồn', reply: 'Lại đây mình ôm một cái thật chặt nhé. Hôm nay chưa ổn cũng không sao cả, cứ để mình đi cùng bạn một đoạn nha.' },
    { id: 'exhausted', label: '🪫 Mệt mỏi / Kiệt sức', reply: 'Pin điện thoại còn cần sạc, huống gì là bạn. Hôm nay bạn đã cố gắng đủ nhiều rồi, giờ là lúc tạm gác mọi thứ lại thôi.' },
    { id: 'frustrated', label: '🌋 Bực bội / Bí bách', reply: 'Thở ra một hơi thật dài nào. Để gió ngoài kia cuốn bớt mấy chuyện khó chịu đi giúp bạn nhé.' }
];

const REASONS = [
    { id: 'work', label: '💼 Áp lực công việc / học tập', reply: 'Hôm nay năng suất thấp một chút cũng không làm giá trị của bạn thấp đi đâu. Việc chưa xong thì mai tính tiếp, tối nay mình nghỉ đã.' },
    { id: 'love', label: '💔 Chuyện tình cảm', reply: 'Buồn vì đã từng thật lòng là chuyện rất bình thường. Đừng vội ép tim mình quên ngay hôm nay, cứ dịu dàng với chính mình trước đã nhé.' },
    { id: 'family', label: '🏠 Gia đình / Bạn bè', reply: 'Có những khoảng cách làm mình thấy chênh vênh lắm, đúng không? Tạm bước ra ngoài một lát để lòng mình có thêm khoảng thở nha.' },
    { id: 'none', label: '🌫️ Chẳng vì lý do gì cả', reply: 'Không sao hết, có những ngày trời bỗng dưng nhiều mây thôi. Không nhất thiết phải hiểu hết mọi chuyện ngay lúc này đâu.' }
];

const BATTERIES = [
    { id: 'low', label: '🪫 Cạn pin (Yên tĩnh)', reply: 'Social battery đang yếu — mình chỉ muốn trốn vào một góc nhỏ thật yên, không phải nói chuyện với ai.' },
    { id: 'half', label: '🔋 Nửa pin (Vừa phải)', reply: 'Muốn ra ngoài hít thở, nghe chút tiếng người rì rầm cho đỡ trống trải nhưng vẫn thật dễ chịu.' },
    { id: 'full', label: '⚡ Đầy pin (Giải tỏa)', reply: 'Muốn hòa vào chỗ đông vui, vận động hoặc ăn một bữa thật đã để ‘xả’ hết mọi suy nghĩ.' }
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

// Theme switcher
document.querySelectorAll('#theme-options .opt-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#theme-options .opt-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        state.theme = btn.dataset.theme;
        document.body.className = 'theme-' + state.theme;
    });
});

// GPS
document.getElementById('btn-gps').addEventListener('click', () => {
    const status = document.getElementById('gps-status');
    if (!navigator.geolocation) {
        status.textContent = 'Trình duyệt không hỗ trợ GPS, bạn chọn quận bên dưới nhé.';
        return;
    }
    status.textContent = 'Đang lấy tọa độ...';
    navigator.geolocation.getCurrentPosition(
        pos => {
            state.lat = pos.coords.latitude;
            state.lng = pos.coords.longitude;
            status.textContent = `Đã lấy GPS (${state.lat.toFixed(4)}, ${state.lng.toFixed(4)})`;
        },
        () => {
            status.textContent = 'Không lấy được GPS, hệ thống sẽ dùng khu vực bạn chọn bên dưới.';
        }
    );
});

function renderOptions(containerId, items, stateKey, replyId, nextBtnId) {
    const container = document.getElementById(containerId);
    container.innerHTML = '';
    items.forEach((item, idx) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'opt-btn';
        btn.style.animationDelay = `${idx * 55}ms`;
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
        };
        container.appendChild(btn);
    });
}

renderOptions('emotion-options', EMOTIONS, 'emotion', 'reply-1', 'next-1');
renderOptions('reason-options', REASONS, 'reason', 'reply-2', 'next-2');
renderOptions('battery-options', BATTERIES, 'battery', 'reply-3', 'next-3');
renderOptions('companion-options', COMPANIONS, 'companion', 'reply-4', 'next-4');

function updateProgress(step) {
    const pct = Math.min(100, Math.round(((step + 1) / 6) * 100));
    document.getElementById('progress-bar').style.width = pct + '%';

    const dots = document.querySelectorAll('#step-dots .step-dot');
    dots.forEach((dot, idx) => {
        dot.classList.remove('active', 'done');
        if (idx < step) dot.classList.add('done');
        else if (idx === step) dot.classList.add('active');
    });
}

function showCardWithTransition(hideEl, showEl, isForward = true) {
    if (hideEl && !hideEl.classList.contains('hidden')) {
        hideEl.classList.remove('anim-enter-next', 'anim-enter-prev');
        hideEl.classList.add('anim-exit');
        setTimeout(() => {
            hideEl.classList.add('hidden');
            hideEl.classList.remove('anim-exit');
            revealCard(showEl, isForward);
        }, 180);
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
        if (document.getElementById('gps-status').textContent.indexOf('Đã lấy GPS') === -1) {
            state.lat = parseFloat(distVal[0]);
            state.lng = parseFloat(distVal[1]);
        }
    }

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

async function submitJourney() {
    state.note = document.getElementById('noteInput').value;
    const step4 = document.getElementById('step-4');
    const loadingEl = document.getElementById('step-loading');
    updateProgress(5);
    showCardWithTransition(step4, loadingEl, true);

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
                hour: clientHour
            })
        }).then(r => r.json()),
        new Promise(resolve => setTimeout(resolve, 2100))
    ]);

    const resultEl = document.getElementById('step-result');
    showCardWithTransition(loadingEl, resultEl, true);

    document.getElementById('result-title').textContent = `Gợi ý cho trạng thái: ${res.emotionGroupName}`;
    const openings = [
        'Mọi vết thương đều cần thời gian, nhưng trước mắt mình đi ăn ngon một bữa cho ấm bụng đã nhé!',
        'Một ly đồ uống ngon không giải quyết hết mọi vấn đề, nhưng uống xong mình sẽ thấy dễ thở và đủ sức đối mặt hơn.',
        'Ở điểm dừng này, thử cất điện thoại 15 phút nha. Hôm nay bạn chỉ cần sống chậm lại một nhịp thôi.'
    ];
    document.getElementById('opening-msg').textContent = openings[Math.floor(Math.random() * openings.length)];

    if (res.careNote) {
        const cb = document.getElementById('care-box');
        cb.textContent = res.careNote;
        cb.classList.remove('hidden');
    }
    if (res.safetyNotice) {
        const sb = document.getElementById('safety-box');
        sb.textContent = '⚠️ ' + res.safetyNotice;
        sb.classList.remove('hidden');
    }
    if (res.fallbackNote) {
        const fb = document.getElementById('fallback-box');
        fb.textContent = '💡 ' + res.fallbackNote;
        fb.classList.remove('hidden');
    }

    document.getElementById('route-summary').innerHTML = `
        <span>🗺️ <strong>Lộ trình gợi ý:</strong> ${res.places.length} điểm dừng</span>
        <span>📏 <strong>Tổng quãng đường:</strong> ~${res.totalRouteKm} km</span>
        <span>🛵 <strong>Di chuyển ước tính:</strong> ~${res.estMinutes} phút (bạn có thể chọn đi theo hoặc ghé 1 điểm bất kỳ)</span>
    `;

    setTimeout(() => renderMapAndPlaces(res.places), 250);
}

function renderMapAndPlaces(places) {
    if (mapInstance) mapInstance.remove();
    mapInstance = L.map('map').setView([state.lat, state.lng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(mapInstance);

    L.marker([state.lat, state.lng]).addTo(mapInstance).bindPopup('📍 Vị trí của bạn').openPopup();

    const list = document.getElementById('places-list');
    list.innerHTML = '';
    const routeCoords = [[state.lat, state.lng]];

    places.forEach((p, idx) => {
        routeCoords.push([p.lat, p.lng]);
        L.marker([p.lat, p.lng]).addTo(mapInstance).bindPopup(`<b>Điểm ${idx + 1}: ${p.name}</b><br>${p.distance_km} km`);

        const stageLabel = STAGE_LABELS[p.stage] || `Điểm dừng ${idx + 1}`;
        const ratingBadge = p.avg_stars
            ? `<span class="badge">⭐ ${p.avg_stars}/5 (${p.mood_fit_pct}% hợp mood)</span>`
            : '';
        const vibeHtml = (p.vibe_tags || []).map(t => `<span class="badge">${t}</span>`).join('');
        const gmapsUrl = `https://www.google.com/maps/dir/?api=1&origin=${state.lat},${state.lng}&destination=${p.lat},${p.lng}`;

        const card = document.createElement('div');
        card.className = 'place-card';
        card.style.animationDelay = `${idx * 110}ms`;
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
                ${ratingBadge}
                ${vibeHtml}
            </div>
            <p style="margin: 6px 0; color: var(--muted); font-size: 0.92rem;">${p.description}</p>
            ${p.suggested_activity ? `<p style="margin: 6px 0; font-size: 0.9rem;">✨ <em>Gợi ý nhỏ: ${p.suggested_activity}</em></p>` : ''}
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-top:12px;">
                <small style="color:var(--muted);">📍 ${p.address}</small>
                <div style="display:flex; gap:8px;">
                    <a href="${gmapsUrl}" target="_blank" class="btn-secondary" style="padding:7px 14px; font-size:0.85rem; text-decoration:none;">🧭 Chỉ đường</a>
                    <button type="button" class="btn-primary btn-fb" style="padding:7px 14px; font-size:0.85rem;">⭐ Đánh giá</button>
                </div>
            </div>
        `;
        card.querySelector('.btn-fb').onclick = () => openFeedback(p);
        list.appendChild(card);
    });

    if (routeCoords.length > 1) {
        L.polyline(routeCoords, { color: '#557a61', weight: 3.5, dashArray: '6, 6' }).addTo(mapInstance);
    }
}

let selectedMoodFit = '';
document.querySelectorAll('#fb-mood-options .opt-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#fb-mood-options .opt-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        selectedMoodFit = btn.dataset.mood;
    });
});

document.querySelectorAll('#fb-tag-pills .tag-pill').forEach(pill => {
    pill.addEventListener('click', () => {
        pill.classList.toggle('active');
    });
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
        alert('Bạn chọn giúp mình mức độ hợp mood nhé!');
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

    alert(res.message || 'Cảm ơn bạn!');
    closeFeedback();
}
