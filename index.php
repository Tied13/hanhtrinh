<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Web Hành Trình — Chạm Cảm Xúc & Gợi Ý Điểm Đến</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/style.css?v=7">
</head>
<body class="theme-neutral">
<div class="sky-layer" aria-hidden="true">
    <div class="cloud-shape cloud-1"></div>
    <div class="cloud-shape cloud-2"></div>
    <div class="cloud-shape cloud-3"></div>
    <div class="cloud-shape cloud-4"></div>
    <div class="cloud-shape cloud-5"></div>
</div>
<div class="rain-layer" aria-hidden="true"></div>

<div class="container">
    <div class="header">
        <h1>☁️ Web Hành Trình</h1>
        <p>Một khoảng trời dịu dàng lắng nghe bạn và gợi ý những điểm dừng bình yên quanh đây</p>
        <div class="cloud-whisper-wrap">
            <div class="cloud-whisper" id="cloud-whisper">☁️ Chọn nhẹ một tông màu và để tụi mình đồng hành cùng bạn nhé.</div>
        </div>
        <div class="step-dots" id="step-dots">
            <span class="step-dot active" title="Thiết lập"></span>
            <span class="step-dot" title="Cảm xúc"></span>
            <span class="step-dot" title="Lý do"></span>
            <span class="step-dot" title="Pin xã hội"></span>
            <span class="step-dot" title="Đồng hành"></span>
            <span class="step-dot" title="Hành trình"></span>
        </div>
        <div class="step-label-pill" id="step-label-pill">Bước 0 / 5 • Thiết lập ban đầu</div>
        <div class="progress-wrap">
            <div class="progress-bar" id="progress-bar"></div>
        </div>
    </div>

    <!-- Bước 0: Thiết lập ban đầu -->
    <div id="step-0" class="card anim-enter-next">
        <div class="live-weather-pill" id="live-weather-pill">
            <span class="pulse-dot"></span>
            <span id="live-weather-text">Đang cập nhật thời tiết thực tế (Open-Meteo)...</span>
        </div>
        <h2>Bước 0: Thiết lập ban đầu</h2>
        <div class="form-row">
            <label>Độ tuổi của bạn</label>
            <select id="ageGroup">
                <option value="under18">Dưới 18 tuổi</option>
                <option value="18-22" selected>18 – 22 tuổi</option>
                <option value="23-27">23 – 27 tuổi</option>
                <option value="28+">28+ tuổi</option>
            </select>
        </div>
        <div class="form-row">
            <label>Giao diện màu sắc (Theme)</label>
            <div class="grid-options" id="theme-options">
                <button type="button" class="opt-btn active" data-theme="neutral"><span class="swatch" style="background:#2c5e43;"></span> Rừng rêu (Trung tính)</button>
                <button type="button" class="opt-btn" data-theme="male"><span class="swatch" style="background:#1d4e7a;"></span> Đại dương (Nam)</button>
                <button type="button" class="opt-btn" data-theme="female"><span class="swatch" style="background:#a63a46;"></span> Hoa hồng trầm (Nữ)</button>
            </div>
        </div>
        <div class="form-row">
            <label>Vị trí hiện tại (Hỗ trợ GPS tìm điểm thực tế quanh bạn)</label>
            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <button type="button" class="btn-secondary" id="btn-gps">📍 Lấy vị trí GPS</button>
                <span id="gps-status" style="font-size: 0.9rem; color: var(--muted);">Hoặc chọn khu vực thủ công bên dưới:</span>
            </div>
            <select id="districtFallback" style="margin-top: 8px;">
                <option value="10.7769,106.7009">Quận 1 (Trung tâm)</option>
                <option value="10.7820,106.6880">Quận 3</option>
                <option value="10.7556,106.6660">Quận 5</option>
                <option value="10.7290,106.7200">Quận 7 (Phú Mỹ Hưng)</option>
                <option value="10.7710,106.6690">Quận 10</option>
                <option value="10.7429,106.6122">Quận Bình Tân (Khu Tên Lửa / AEON Mall)</option>
                <option value="10.8030,106.7120">Bình Thạnh</option>
                <option value="10.7990,106.6850">Phú Nhuận</option>
                <option value="10.7960,106.6550">Tân Bình</option>
                <option value="10.7960,106.6340">Tân Phú</option>
                <option value="10.8310,106.6680">Gò Vấp</option>
                <option value="10.7980,106.7280">TP. Thủ Đức (Thảo Điền / Thủ Thiêm)</option>
            </select>
        </div>
        <div class="grid-options" style="margin-top: 0;">
            <div class="form-row" style="margin:0;">
                <label>Thời tiết hiện tại</label>
                <select id="weather">
                    <option value="cool">🌤️ Trời mát / Chập tối</option>
                    <option value="rainy">🌧️ Trời mưa</option>
                    <option value="hot">☀️ Nắng gắt (11h–15h)</option>
                </select>
            </div>
            <div class="form-row" style="margin:0;">
                <label>Khung giờ trải nghiệm</label>
                <select id="hourOverride">
                    <option value="">🕒 Giờ thực tế hiện tại</option>
                    <option value="9">🌅 Buổi sáng (9h)</option>
                    <option value="13">☀️ Buổi trưa (13h)</option>
                    <option value="17">🌇 Chiều hoàng hôn (17h)</option>
                    <option value="20">🌃 Buổi tối (20h)</option>
                    <option value="23">🌙 Nửa đêm (23h - Mở đêm/24h)</option>
                </select>
            </div>
        </div>
        <div class="nav-actions">
            <button type="button" class="btn-primary" onclick="goToStep(1)">Bắt đầu hành trình →</button>
        </div>
    </div>

    <!-- Bước 1 -->
    <div id="step-1" class="card hidden">
        <h2>Bước 1: Hôm nay bạn thế nào?</h2>
        <div class="grid-options" id="emotion-options"></div>
        <div id="reply-1" class="reply-box hidden"></div>
        <div class="nav-actions">
            <button type="button" class="btn-secondary" onclick="goToStep(0)">← Quay lại</button>
            <button type="button" id="next-1" class="btn-primary hidden" onclick="goToStep(2)">Tiếp tục →</button>
        </div>
    </div>

    <!-- Bước 2 -->
    <div id="step-2" class="card hidden">
        <h2 id="step-2-title">Bước 2: Chuyện gì làm lòng bạn chùng xuống vậy?</h2>
        <div class="grid-options" id="reason-options"></div>
        <div class="form-row">
            <textarea id="noteInput" rows="2" placeholder="Nếu muốn, bạn có thể gõ vài dòng chia sẻ ở đây..."></textarea>
        </div>
        <div id="reply-2" class="reply-box hidden"></div>
        <div class="nav-actions">
            <button type="button" class="btn-secondary" onclick="goToStep(1)">← Quay lại</button>
            <button type="button" id="next-2" class="btn-primary hidden" onclick="goToStep(3)">Tiếp tục →</button>
            <button type="button" id="skip-reason-btn" class="btn-secondary" onclick="skipReason()">Hôm nay mình chưa muốn kể, chỉ muốn đi đâu đó thôi</button>
        </div>
    </div>

    <!-- Bước 3 -->
    <div id="step-3" class="card hidden">
        <h2>Bước 3: Lúc này bạn muốn không gian quanh mình thế nào?</h2>
        <div class="grid-options" id="battery-options"></div>
        <div id="reply-3" class="reply-box hidden"></div>
        <div class="nav-actions">
            <button type="button" class="btn-secondary" onclick="goToStep(2)">← Quay lại</button>
            <button type="button" id="next-3" class="btn-primary hidden" onclick="goToStep(4)">Tiếp tục →</button>
        </div>
    </div>

    <!-- Bước 4 -->
    <div id="step-4" class="card hidden">
        <h2>Bước 4: Ai sẽ đi cùng bạn hôm nay?</h2>
        <div class="grid-options" id="companion-options"></div>
        <div id="reply-4" class="reply-box hidden"></div>
        <div class="nav-actions">
            <button type="button" class="btn-secondary" onclick="goToStep(3)">← Quay lại</button>
            <button type="button" id="next-4" class="btn-primary hidden" onclick="submitJourney()">Xem gợi ý hành trình ✨</button>
        </div>
    </div>

    <!-- Bước 5: Màn hình chờ đám mây -->
    <div id="step-loading" class="card loading-screen hidden">
        <div class="cloud-loader">
            <div class="cloud-loader-body"></div>
        </div>
        <h3 id="loading-title" class="cloud-text-fade" style="font-family: 'Playfair Display', serif; font-size: 1.45rem;">Đang gói ghém một góc nhỏ bình yên dành riêng cho bạn...</h3>
        <p id="loading-sub" class="cloud-text-fade" style="color: var(--muted); animation-delay: 0.25s;">Gửi theo đám mây chút nhẹ nhàng, tìm các điểm đến gần bạn trên bản đồ...</p>
    </div>

    <!-- Kết quả & Bản đồ OSRM + Google Maps -->
    <div id="step-result" class="card hidden">
        <h2 id="result-title" style="font-family: 'Playfair Display', serif; font-size: 1.55rem;">Hành trình dành riêng cho bạn</h2>
        <div id="opening-msg" class="reply-box"></div>
        <div id="care-box" class="reply-box hidden"></div>
        <div id="safety-box" class="safety-box hidden"></div>
        <div id="fallback-box" class="reply-box hidden"></div>

        <div class="route-summary" id="route-summary"></div>
        <div id="map"></div>

        <h3 style="margin: 18px 0 12px; font-size: 1.12rem;">✨ Lộ trình 3 chặng gợi ý cho bạn</h3>
        <div id="places-list"></div>

        <div id="more-nearby-section" class="hidden" style="margin-top: 26px;">
            <h3 style="margin: 0 0 6px; font-size: 1.1rem;">📍 Thêm điểm đến gần khu vực của bạn</h3>
            <p style="margin: 0 0 14px; font-size: 0.9rem; color: var(--muted);">Các lựa chọn khác quanh đây đang mở cửa, bạn có thể bấm để xem vị trí hoặc chỉ đường trên Google Maps.</p>
            <div class="more-nearby-grid" id="more-nearby-grid"></div>
        </div>

        <div class="nav-actions">
            <button type="button" class="btn-primary" onclick="shuffleJourney()">🔄 Đổi gợi ý khác</button>
            <button type="button" class="btn-secondary" onclick="copyItinerary()">📋 Sao chép lịch trình</button>
            <button type="button" class="btn-secondary" onclick="location.reload()">↺ Làm lại từ đầu</button>
        </div>
    </div>

    <div class="footer">
        Web Hành Trình V2 • Tích hợp bản đồ thực tế, thời tiết Open-Meteo & Google Maps Directions
    </div>
</div>

<!-- Modal Đánh giá 2 lớp -->
<div id="feedback-modal" class="modal-backdrop hidden">
    <div class="card modal-card">
        <h3 style="margin-top: 0;">Đánh giá trải nghiệm: <span id="fb-place-name" style="color: var(--accent);"></span></h3>
        <div class="form-row">
            <label>1. Địa điểm này có hợp mood/cảm xúc của bạn không?</label>
            <div class="grid-options" id="fb-mood-options">
                <button type="button" class="opt-btn" data-mood="fit">💚 Đúng vibe</button>
                <button type="button" class="opt-btn" data-mood="normal">💛 Bình thường</button>
                <button type="button" class="opt-btn" data-mood="not_fit">🤍 Chưa hợp</button>
            </div>
        </div>
        <div class="form-row">
            <label>2. Chất lượng trải nghiệm chung (1–5 sao)</label>
            <select id="fb-stars">
                <option value="5">⭐⭐⭐⭐⭐ (5 sao - Tuyệt vời)</option>
                <option value="4">⭐⭐⭐⭐ (4 sao - Dễ chịu)</option>
                <option value="3">⭐⭐⭐ (3 sao - Ổn)</option>
                <option value="2">⭐⭐ (2 sao - Chưa ưng lắm)</option>
                <option value="1">⭐ (1 sao - Không ổn)</option>
            </select>
        </div>
        <div class="form-row">
            <label>Chọn nhanh cảm nhận</label>
            <div id="fb-tag-pills">
                <span class="tag-pill" data-tag="Yên tĩnh">Yên tĩnh</span>
                <span class="tag-pill" data-tag="Đồ ăn ngon">Đồ ăn ngon</span>
                <span class="tag-pill" data-tag="Dễ chịu">Dễ chịu</span>
                <span class="tag-pill" data-tag="Đúng tâm trạng">Đúng tâm trạng</span>
                <span class="tag-pill" data-tag="Giá hợp lý">Giá hợp lý</span>
                <span class="tag-pill" data-tag="Hơi ồn">Hơi ồn</span>
            </div>
        </div>
        <div class="nav-actions">
            <button type="button" class="btn-primary" onclick="submitFeedback()">Gửi đánh giá</button>
            <button type="button" class="btn-secondary" onclick="closeFeedback()">Đóng</button>
        </div>
    </div>
</div>

<div id="toast" class="toast hidden"></div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/app.js?v=7"></script>
</body>
</html>
