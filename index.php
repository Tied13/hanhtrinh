<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Web Hành Trình — Chạm Cảm Xúc & Gợi Ý Điểm Đến</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/style.css?v=4">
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

<nav class="navbar">
    <div class="navbar-inner">
        <div class="nav-brand">☁️ Web Hành Trình</div>
        <div class="nav-tabs">
            <button type="button" class="nav-tab active" id="tab-journey" onclick="switchMainView('journey')">✨ Hành trình</button>
            <button type="button" class="nav-tab" id="tab-explore" onclick="switchMainView('explore')">🗺️ Khám phá điểm đến</button>
            <a href="insights.php" class="nav-tab">📊 DA Insights</a>
        </div>
    </div>
</nav>

<div class="container">
    <!-- VIEW 1: HÀNH TRÌNH 5 BƯỚC -->
    <div id="view-journey">
        <div class="header">
            <h1>☁️ Web Hành Trình</h1>
            <p>Một khoảng trời dịu dàng lắng nghe bạn và gợi ý điểm dừng bình yên</p>
            <div class="cloud-whisper-wrap">
                <div class="cloud-whisper" id="cloud-whisper">☁️ Chọn nhẹ một tông màu và để tụi mình đồng hành cùng bạn nhé.</div>
            </div>
            <div class="step-dots" id="step-dots">
                <span class="step-dot active"></span>
                <span class="step-dot"></span>
                <span class="step-dot"></span>
                <span class="step-dot"></span>
                <span class="step-dot"></span>
                <span class="step-dot"></span>
            </div>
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
                    <button type="button" class="opt-btn active" data-theme="neutral">🌿 Trung tính (Tự chọn)</button>
                    <button type="button" class="opt-btn" data-theme="male">🌊 Dịu mát (Nam)</button>
                    <button type="button" class="opt-btn" data-theme="female">🌸 Ấm áp (Nữ)</button>
                </div>
            </div>
            <div class="form-row">
                <label>Vị trí hiện tại (Hỗ trợ GPS + Định vị tên đường/quận)</label>
                <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                    <button type="button" class="btn-secondary" id="btn-gps">📍 Lấy vị trí GPS</button>
                    <span id="gps-status" style="font-size: 0.9rem; color: var(--muted);">Hoặc chọn khu vực thủ công bên dưới:</span>
                </div>
                <select id="districtFallback" style="margin-top: 8px;">
                    <option value="10.7769,106.7009">Quận 1 (Trung tâm)</option>
                    <option value="10.7820,106.6880">Quận 3</option>
                    <option value="10.8010,106.7100">Bình Thạnh</option>
                    <option value="10.7970,106.6820">Phú Nhuận</option>
                    <option value="10.7740,106.7150">TP. Thủ Đức</option>
                    <option value="10.7320,106.7210">Quận 7</option>
                    <option value="10.7730,106.6690">Quận 10</option>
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
            <h2>Bước 3: Mức pin xã hội của bạn lúc này?</h2>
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
            <p id="loading-sub" class="cloud-text-fade" style="color: var(--muted); animation-delay: 0.25s;">Gửi theo đám mây chút nhẹ nhàng, chờ mình một xíu nhé...</p>
        </div>

        <!-- Kết quả & Bản đồ OSRM -->
        <div id="step-result" class="card hidden">
            <h2 id="result-title" style="font-family: 'Playfair Display', serif; font-size: 1.55rem;">Hành trình dành riêng cho bạn</h2>
            <div id="opening-msg" class="reply-box"></div>
            <div id="care-box" class="reply-box hidden"></div>
            <div id="safety-box" class="safety-box hidden"></div>
            <div id="fallback-box" class="reply-box hidden"></div>

            <div class="route-summary" id="route-summary"></div>
            <div id="map"></div>
            <div id="places-list"></div>

            <div class="nav-actions">
                <button type="button" class="btn-primary" onclick="shuffleJourney()">🔄 Đổi gợi ý khác</button>
                <button type="button" class="btn-secondary" onclick="copyItinerary()">📋 Sao chép lịch trình</button>
                <button type="button" class="btn-secondary" onclick="location.reload()">↺ Làm lại từ đầu</button>
            </div>
        </div>
    </div>

    <!-- VIEW 2: KHÁM PHÁ ĐỊA ĐIỂM -->
    <div id="view-explore" class="hidden">
        <div class="card anim-enter-next">
            <h2>🗺️ Khám phá kho địa điểm chữa lành</h2>
            <p style="color: var(--muted); margin-top: 0;">Tìm kiếm tự do theo khu vực, tên quán hoặc từ khóa cảm xúc.</p>
            <div class="explorer-controls">
                <input type="text" id="exp-search" placeholder="Tìm theo tên quán, gốm, phở, 24h...">
                <select id="exp-district">
                    <option value="">Tất cả quận</option>
                    <option value="Quận 1">Quận 1</option>
                    <option value="Quận 3">Quận 3</option>
                    <option value="Bình Thạnh">Bình Thạnh</option>
                    <option value="Phú Nhuận">Phú Nhuận</option>
                    <option value="Thủ Đức">Thủ Đức</option>
                    <option value="Quận 7">Quận 7</option>
                    <option value="Quận 10">Quận 10</option>
                </select>
                <select id="exp-stage">
                    <option value="">Tất cả loại</option>
                    <option value="eat">🍜 Ăn uống ấm bụng</option>
                    <option value="chill">☕ Cafe / Thư giãn</option>
                    <option value="activity">🎨 Workshop / Vận động</option>
                </select>
            </div>
            <div id="explorer-count" style="font-size: 0.9rem; color: var(--muted); margin-bottom: 12px;"></div>
            <div class="explorer-grid" id="explorer-grid"></div>
        </div>
    </div>

    <div class="footer">
        Web Hành Trình V2 (BA & DA) • Tích hợp Open-Meteo, Nominatim & OSRM Routing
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
<script src="assets/app.js?v=4"></script>
</body>
</html>
