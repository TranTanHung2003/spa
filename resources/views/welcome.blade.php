<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fffdf5">
    <meta name="csrf-token" content="{{ $csrfToken }}">
    <title>Lịch hẹn · Elys Beauty &amp; Spa</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="/" aria-label="Elys Beauty & Spa - Trang chủ">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 40 40" fill="none"><path d="M20 31c-7.2-4.1-9-9.2-6.1-14.2 1.4-2.4 3.8-4.1 6.1-5.8 2.3 1.7 4.7 3.4 6.1 5.8C29 21.8 27.2 26.9 20 31Z" stroke="currentColor" stroke-width="1.7"/><path d="M20 29c-.3-6.5 1.4-11 5.4-14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M19.8 24c-1.6-2-3.3-3-5.4-3.3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                </span>
                <span class="brand-copy"><strong>Elys</strong><small>BEAUTY &amp; SPA</small></span>
            </a>

            <div class="sidebar-label">MENU CHÍNH</div>
            <nav class="main-nav" aria-label="Menu chính">
                <a class="nav-link active" id="appointments-nav" href="#appointments"><span class="nav-icon">▦</span><span>Lịch hẹn</span><span class="nav-indicator"></span></a>
                <a class="nav-link" id="customers-nav" href="#customers"><span class="nav-icon">♙</span><span>Khách hàng</span><span class="nav-indicator"></span></a>
                <a class="nav-link" id="services-nav" href="#services"><span class="nav-icon">✿</span><span>Dịch vụ</span><span class="nav-indicator" hidden></span></a>
                <a class="nav-link" id="staff-nav" href="#staff"><span class="nav-icon">♧</span><span>Nhân viên</span><span class="nav-indicator" hidden></span></a>
            </nav>

            <div class="sidebar-bottom">
                <div class="help-card">
                    <span class="help-sparkle">✳</span>
                    <strong>Cần hỗ trợ?</strong>
                    <p>Chúng tôi luôn sẵn sàng giúp bạn.</p>
                    <a href="{{ route('spa.support-chat') }}">Chat với hỗ trợ <span>↗</span></a>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="profile-button" type="submit">
                        <span class="avatar avatar-owner">E</span>
                        <span class="profile-copy"><strong>Elys Beauty</strong><small>Đăng xuất</small></span>
                        <span class="profile-more">↗</span>
                    </button>
                </form>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="breadcrumb"><span>Quản lý</span><span class="crumb-separator">/</span><strong id="breadcrumb-title">Lịch hẹn</strong></div>
                <div class="topbar-actions">
                    <span class="preview-badge"><span></span> Elys Beauty &amp; Spa</span>
                    <button class="icon-button notification-button" type="button" aria-label="Thông báo">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg>
                        <i></i>
                    </button>
                    <span class="avatar avatar-small">E</span>
                </div>
            </header>

            <section class="page-content" id="appointments-page">
                <div class="page-heading">
                    <div>
                        <p class="eyebrow">ELYS BEAUTY &amp; SPA <span>
                        <h1>Lịch hẹn</h1>
                        <p class="page-subtitle">Theo dõi lịch đặt và sắp xếp thời gian cho đội ngũ của bạn.</p>
                    </div>
                    <button class="primary-button" id="new-appointment" type="button">
                        <span class="plus-icon">＋</span> Tạo lịch hẹn
                    </button>
                </div>

                <section class="summary-row" aria-label="Tổng quan lịch hôm nay">
                    <article class="summary-card">
                        <span class="summary-icon summary-icon-lilac">▦</span>
                        <div><span class="summary-label">Lịch hôm nay</span><strong id="today-count">— <small>lịch hẹn</small></strong></div>
                        <span class="summary-note">Trong ngày</span>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon summary-icon-peach">◷</span>
                        <div><span class="summary-label">Khung giờ trống</span><strong id="free-count">— <small>khung giờ</small></strong></div>
                        <span class="summary-note">Tối đa 10 khách / khung</span>
                    </article>
                    <article class="summary-card">
                        <span class="summary-icon summary-icon-mint">♙</span>
                        <div><span class="summary-label">Đội ngũ hôm nay</span><strong id="active-staff-count">— <small>nhân viên</small></strong></div>
                        <span class="summary-note">Đang hoạt động</span>
                    </article>
                </section>

                <section class="calendar-card" aria-label="Lịch làm việc">
                    <div class="calendar-toolbar">
                        <div class="calendar-date-controls">
                            <button class="today-button" id="today-button" type="button">Hôm nay</button>
                            <div class="arrow-controls">
                                <button class="arrow-button" id="previous-week" type="button" aria-label="Tuần trước">‹</button>
                                <button class="arrow-button" id="next-week" type="button" aria-label="Tuần sau">›</button>
                            </div>
                            <h2 id="week-label">—</h2>
                        </div>
                        <div class="calendar-tools">
                            <label class="staff-filter">
                                <span class="filter-icon">♙</span>
                                <select id="staff-filter" aria-label="Lọc theo nhân viên"></select>
                            </label>
                            <div class="view-toggle" aria-label="Chế độ xem">
                                <button class="view-option active" type="button">Tuần</button>
                                <button class="view-option" type="button" disabled title="Chế độ ngày sắp ra mắt">Ngày</button>
                            </div>
                        </div>
                    </div>
                    <div class="report-toolbar">
                        <label class="report-date-field" for="report-date">
                            <span>Ngày báo cáo</span>
                            <input id="report-date" type="date" aria-label="Chọn ngày xuất báo cáo">
                        </label>
                        <button class="export-button" id="export-report" type="button">↓ Xuất báo cáo Excel</button>
                    </div>
                    <div class="calendar-scroll">
                        <div class="calendar-grid" id="calendar-grid"></div>
                    </div>
                    <div class="calendar-legend">
                        <span class="legend-title">NHÂN VIÊN</span>
                        <span><i class="legend-dot dot-mai"></i>Mai Nguyễn</span>
                        <span><i class="legend-dot dot-huong"></i>Hương Lê</span>
                        <span><i class="legend-dot dot-vy"></i>Vy Phạm</span>
                        <span><i class="legend-dot dot-linh"></i>Linh Đỗ</span>
                        <span class="legend-hint"><span>＋</span> Mỗi nhóm lịch chừa 1 cột trống để thêm suất · tối đa 10 suất / khung 30 phút</span>
                    </div>
                </section>

                <p class="data-note"><span>ⓘ</span> Lịch hẹn, khách hàng, dịch vụ và nhân viên được lưu trong cơ sở dữ liệu dùng chung.</p>
            </section>
            <section class="page-content" id="customers-page" hidden>
                <div class="page-heading">
                    <div>
                        <p class="eyebrow">ELYS BEAUTY &amp; SPA</p>
                        <h1>Khách hàng</h1>
                        <p class="page-subtitle">Quản lý folio, ngày lưu trú và lịch sử dịch vụ của khách.</p>
                    </div>
                    <button class="primary-button" id="new-customer" type="button"><span class="plus-icon">＋</span> Thêm khách hàng</button>
                </div>
                <div class="customer-toolbar">
                    <label class="customer-search-field">
                        <span aria-hidden="true">⌕</span>
                        <input id="customer-search" type="search" placeholder="Tìm theo tên hoặc số folio" aria-label="Tìm khách hàng">
                    </label>
                    <span class="customer-count" id="customer-count"></span>
                </div>
                <div class="customer-list" id="customer-list"></div>
            </section>
            <section class="page-content" id="services-page" hidden>
                <div class="page-heading">
                    <div><p class="eyebrow">ELYS BEAUTY &amp; SPA</p><h1>Dịch vụ</h1><p class="page-subtitle">Danh mục dịch vụ được lưu trong cơ sở dữ liệu.</p></div>
                </div>
                <section class="management-card" aria-label="Quản lý dịch vụ">
                    <form id="service-form" class="management-form">
                        <label class="form-field"><span>Tên dịch vụ <b>*</b></span><input id="service-name" maxlength="255" required></label>
                        <label class="form-field"><span>Thời lượng (phút) <b>*</b></span><input id="service-duration" type="number" min="15" max="1440" step="15" value="60" required></label>
                        <label class="management-checkbox"><input id="service-active" type="checkbox" checked> Đang hoạt động</label>
                        <button class="primary-button" id="save-service" type="submit"><span class="plus-icon">＋</span> Thêm dịch vụ</button>
                        <button class="cancel-button" id="cancel-service-edit" type="button" hidden>Hủy sửa</button>
                        <p class="form-error management-error" id="service-error" role="alert"></p>
                    </form>
                    <div class="management-table-wrap"><table class="management-table"><thead><tr><th>Tên dịch vụ</th><th>Thời lượng</th><th>Trạng thái</th><th></th></tr></thead><tbody id="services-table"></tbody></table></div>
                </section>
            </section>
            <section class="page-content" id="staff-page" hidden>
                <div class="page-heading">
                    <div><p class="eyebrow">ELYS BEAUTY &amp; SPA</p><h1>Nhân viên</h1><p class="page-subtitle">Quản lý nhân viên và màu hiển thị trên lịch.</p></div>
                </div>
                <section class="management-card" aria-label="Quản lý nhân viên">
                    <form id="staff-form" class="management-form">
                        <label class="form-field"><span>Tên nhân viên <b>*</b></span><input id="staff-name" maxlength="255" required></label>
                        <label class="form-field"><span>Màu trên lịch <b>*</b></span><input id="staff-color" type="color" value="#9a7abe" required></label>
                        <label class="management-checkbox"><input id="staff-active" type="checkbox" checked> Đang hoạt động</label>
                        <button class="primary-button" id="save-staff" type="submit"><span class="plus-icon">＋</span> Thêm nhân viên</button>
                        <button class="cancel-button" id="cancel-staff-edit" type="button" hidden>Hủy sửa</button>
                        <p class="form-error management-error" id="staff-error" role="alert"></p>
                    </form>
                    <div class="management-table-wrap"><table class="management-table"><thead><tr><th>Tên nhân viên</th><th>Màu lịch</th><th>Trạng thái</th><th></th></tr></thead><tbody id="staff-table"></tbody></table></div>
                </section>
            </section>
        </main>
    </div>

    <div class="modal-backdrop" id="appointment-modal" hidden>
        <section class="appointment-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
            <div class="modal-heading">
                <div><p class="eyebrow">ELYS BEAUTY &amp; SPA</p><h2 id="modal-title">Tạo lịch hẹn</h2><p>Điền thông tin để giữ khung giờ cho khách.</p></div>
                <button class="modal-close" id="close-modal" type="button" aria-label="Đóng">×</button>
            </div>
            <form id="appointment-form">
                <div class="form-details-grid">
                    <label class="form-field"><span>Số folio</span><input id="folio-number" name="folio" type="text" placeholder="Nhập số folio" maxlength="40"></label>
                    <label class="form-field"><span>Số phòng</span><input id="room-number" name="room" type="text" inputmode="numeric" placeholder="Ví dụ: 01" maxlength="20"></label>
                    <label class="form-field"><span>Tên khách hàng <small>(không bắt buộc)</small></span><input id="customer-name" name="customer" type="text" placeholder="Ví dụ: Nguyễn Minh Anh" maxlength="60"></label>
                    <label class="form-field"><span>Dịch vụ <b>*</b></span>
                        <select id="service-select" name="service" required>
                        </select>
                    </label>
                    <label class="form-field"><span>Nhân viên thực hiện <b>*</b></span>
                        <select id="staff-select" name="staff" required>
                        </select>
                    </label>
                    <label class="form-field"><span>Mã voucher</span><input id="voucher-code" name="voucher" type="text" placeholder="Nhập mã voucher" maxlength="40"></label>
                    <label class="form-field"><span>Ngày khách in</span><input id="check-in-date" name="checkIn" type="date"></label>
                    <label class="form-field"><span>Ngày khách out</span><input id="check-out-date" name="checkOut" type="date"></label>
                    <label class="form-field"><span>Ngày dịch vụ <b>*</b></span><input id="date-select" name="date" type="date" required></label>
                </div>
                <div class="form-time-row">
                    <label class="form-field"><span>Bắt đầu <b>*</b></span><select id="start-select" name="start" required></select></label>
                    <label class="form-field"><span>Kết thúc <b>*</b></span><select id="end-select" name="end" required></select></label>
                </div>
                <p class="form-error" id="form-error" role="alert"></p>
                <div class="modal-actions"><button class="delete-button" id="delete-appointment" type="button" hidden>Xóa lịch</button><button class="cancel-button" id="cancel-modal" type="button">Hủy</button><button class="primary-button" type="submit"><span class="plus-icon">＋</span> Lưu lịch hẹn</button></div>
            </form>
        </section>
    </div>

    <div class="modal-backdrop" id="customer-modal" hidden>
        <section class="appointment-modal customer-modal" role="dialog" aria-modal="true" aria-labelledby="customer-modal-title">
            <div class="modal-heading">
                <div><p class="eyebrow">ELYS BEAUTY &amp; SPA</p><h2 id="customer-modal-title">Thêm khách hàng</h2><p>Thông tin này được lưu riêng và có thể liên kết lịch sử dịch vụ bằng số folio.</p></div>
                <button class="modal-close" id="close-customer-modal" type="button" aria-label="Đóng">×</button>
            </div>
            <form id="customer-form">
                <label class="form-field"><span>Số folio</span><input id="customer-folio" name="folio" type="text" maxlength="40"></label>
                <label class="form-field"><span>Tên khách hàng <b>*</b></span><input id="customer-record-name" name="name" type="text" maxlength="60" required></label>
                <div class="form-time-row">
                    <label class="form-field"><span>Ngày khách in</span><input id="customer-check-in" name="checkIn" type="date"></label>
                    <label class="form-field"><span>Ngày khách out</span><input id="customer-check-out" name="checkOut" type="date"></label>
                </div>
                <p class="form-error" id="customer-form-error" role="alert"></p>
                <div class="modal-actions"><button class="cancel-button" id="cancel-customer-modal" type="button">Hủy</button><button class="primary-button" type="submit"><span class="plus-icon">＋</span> Lưu khách hàng</button></div>
            </form>
        </section>
    </div>
</body>
</html>
