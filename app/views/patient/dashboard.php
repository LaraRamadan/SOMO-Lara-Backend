<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Somo, Cura - لوحة تحكم المريض</title>
    <!-- Bootstrap 5 RTL CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Font (Cairo) -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/SOMO/public/css/style.css">
</head>

<body class="patient-dashboard-page">
    <div class="wow-backdrop" aria-hidden="true">
        <div class="aurora-orb aurora-1"></div>
        <div class="aurora-orb aurora-2"></div>
        <div class="aurora-orb aurora-3"></div>
        <div class="tech-mesh"></div>

        <svg class="ecg-layer" viewBox="0 0 1440 180" preserveAspectRatio="none">
            <defs>
                <linearGradient id="pulseGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#db2777" stop-opacity="0.1" />
                    <stop offset="50%" stop-color="#db2777" stop-opacity="0.85" />
                    <stop offset="100%" stop-color="#9333ea" stop-opacity="0.2" />
                </linearGradient>
            </defs>
            <path class="ecg-path" fill="none" stroke="url(#pulseGrad)" stroke-width="2.5" stroke-linecap="round"
                stroke-linejoin="round"
                d="M0,95 L220,95 L255,95 L278,42 L305,142 L332,25 L356,125 L378,95 L660,95 L695,95 L718,48 L745,138 L772,32 L796,120 L818,95 L1120,95 L1155,95 L1178,45 L1205,140 L1232,28 L1256,122 L1278,95 L1440,95" />
            <circle cx="332" cy="25" r="4" fill="#db2777" opacity="0.65" />
            <circle cx="772" cy="32" r="4" fill="#db2777" opacity="0.65" />
            <circle cx="1232" cy="28" r="4" fill="#9333ea" opacity="0.65" />
        </svg>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <div>
                <!-- تم جعل الاسم ديناميكياً ليأخذ الاسم الأول فقط -->
                <?php
require_once __DIR__ . '/../../core/Session.php';

Session::start();

$dashboardPatientName = (string) Session::get('full_name');

if (trim($dashboardPatientName) === '') {
    $dashboardPatientName = (string) Session::get('username');
}

if (trim($dashboardPatientName) === '') {
    $dashboardPatientName = 'المريض';
}
?>

<h4 class="fw-bold mb-0 text-dark" id="welcome-user-name-server">
    مرحباً
    <?= htmlspecialchars($dashboardPatientName, ENT_QUOTES, 'UTF-8'); ?>
    👋
</h4>
                <p class="text-muted small mb-0">لوحة تحكم المريض - متابعة الحالة الصحية والروتين اليومي</p>
            </div>
            <div class="d-flex align-items-center gap-3">
                <!-- Senior Mode Toggle Button -->
                <button type="button" id="senior-mode-btn"
                    class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold">
                    <i class="bi bi-eye-fill me-1"></i> وضع كبار السن (Senior Mode)
                </button>

                <!-- Status Badge -->
                <span id="risk-status-badge" class="badge badge-risk-low px-3 py-2 rounded-pill fw-bold">
                    <i class="bi bi-shield-check me-1"></i> الحالة مستقرة (Stable)
                </span>
                <!-- زر الإشعارات (الجرس) -->
<!-- زر الإشعارات (الجرس) -->
<div class="dropdown">
<?php
if (!isset($notifications) || !is_array($notifications)) {
    $notifications = [];
}

if (!isset($unreadNotifications)) {
    $unreadNotifications = 0;
}

$unreadNotifications = (int) $unreadNotifications;
?>

    <button
        class="btn btn-light border-0 rounded-circle position-relative p-2"
        type="button"
        data-bs-toggle="dropdown"
        aria-expanded="false"
        title="التنبيهات والإشعارات"
        style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">

        <i class="bi bi-bell-fill fs-5 text-custom-pink"></i>

        <?php if ($unreadNotifications > 0): ?>
            <span
                class="position-absolute top-0 start-0 translate-middle p-1 bg-danger border border-light rounded-circle">

                <span class="visually-hidden">
                    <?= htmlspecialchars(
                        (string) $unreadNotifications,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                    إشعارات جديدة
                </span>
            </span>
        <?php endif; ?>
    </button>

    <ul
        class="dropdown-menu dropdown-menu-start shadow-sm border-0 p-3 rounded-4 mt-2"
        style="width: 320px; font-family: 'Cairo', sans-serif; text-align: right;">

        <li class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
            <h6 class="fw-bold text-dark m-0">
                <i class="bi bi-bell me-1"></i>
                التنبيهات الطبية
            </h6>

            <span class="badge bg-custom-pink rounded-pill">
                <?= htmlspecialchars(
                    (string) $unreadNotifications,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
                غير مقروء
            </span>
        </li>

        <?php if (count($notifications) === 0): ?>

            <li>
                <div class="p-3 rounded-3 bg-light small text-muted text-center">
                    لا توجد تنبيهات حاليًا.
                </div>
            </li>

        <?php else: ?>

            <?php foreach ($notifications as $notification): ?>

                <?php
                $notificationId = (int) (
                    $notification['notification_id'] ?? 0
                );

                $notificationTitle = (string) (
                    $notification['title'] ?? 'تنبيه طبي'
                );

                $notificationMessage = (string) (
                    $notification['message'] ?? ''
                );

                $notificationDate = (string) (
                    $notification['created_at'] ?? ''
                );

                $isRead = (int) (
                    $notification['is_read'] ?? 0
                );
                ?>

                <li class="mb-2">
                    <div
                        class="p-2 rounded-3 small
                        <?= $isRead === 0
                            ? 'bg-light border border-warning-subtle'
                            : 'bg-white border' ?>">

                        <div class="fw-bold text-dark">
                            <i class="bi bi-bell
                                <?= $isRead === 0
                                    ? 'text-danger'
                                    : 'text-secondary' ?> me-1"></i>

                            <?= htmlspecialchars(
                                $notificationTitle,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </div>

                        <div class="text-muted">
                            <?= htmlspecialchars(
                                $notificationMessage,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </div>

                        <?php if ($notificationDate !== ''): ?>
                            <div
                                class="text-end text-muted"
                                style="font-size: 0.75rem;">

                                <?= htmlspecialchars(
                                    $notificationDate,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($isRead === 0 && $notificationId > 0): ?>
                            <form
                                method="POST"
                                action="/SOMO/public/index.php?action=mark-notification-read"
                                class="text-end mt-2">

                                <input
                                    type="hidden"
                                    name="notification_id"
                                    value="<?= $notificationId; ?>">

                                <button
                                    type="submit"
                                    class="btn btn-sm btn-outline-secondary rounded-pill">

                                    تعليم كمقروء
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </li>

            <?php endforeach; ?>

        <?php endif; ?>

        <li class="mt-2 pt-2 border-top text-center">
            <a
                href="/SOMO/public/index.php?action=notifications"
                class="small text-decoration-none text-custom-pink fw-bold">

                عرض كل التنبيهات
            </a>
        </li>
    </ul>
</div>






                
                <div class="dropdown">
                    <button class="btn bg-light p-2 rounded-circle text-custom-pink fw-bold border-0 dropdown-toggle"
                        type="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                        style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; cursor: pointer;">
                        <i class="bi bi-person-fill fs-5"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2"
                        aria-labelledby="profileDropdown" style="font-family: 'Cairo', sans-serif; text-align: right;">
                        <li>
                            <h6 class="dropdown-header text-muted fw-bold">حساب المريض</h6>
                        </li>
                        <!-- رابط صفحة الملف الشخصي -->
                        <li><a class="dropdown-item py-2" href="/SOMO/public/index.php?action=profile"><i
                                    class="bi bi-person-circle me-2 text-pink"></i> الملف الشخصي</a></li>
                        <!-- رابط الإعدادات -->
                        <li>
                            <a
                                class="dropdown-item py-2"
                                href="/SOMO/public/index.php?action=profile"
                            >
                                <i class="bi bi-gear-fill me-2 text-secondary"></i>
                                الإعدادات والملف الشخصي
                            </a>
                        </li>
                            <hr class="dropdown-divider">
                        </li>
                        <!-- رابط تسجيل الخروج -->
                        <li><a class="dropdown-item py-2 text-danger" href="/SOMO/public/index.php?action=logout"><i
                                    class="bi bi-box-arrow-right me-2"></i> تسجيل الخروج</a></li>
                    </ul>
                </div>

            </div>
        </div>

        <!-- AI Risk Status Card (بطاقة ملخص الحالة الصحية للذكاء الاصطناعي) -->
        <div class="row mb-4">
            <div class="col-12">
                <div id="ai-risk-card" class="card-custom p-3 border-success" style="background-color: #f0fdf4;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div id="ai-risk-icon-box"
                                class="bg-success text-white p-3 rounded-circle fs-4 d-flex align-items-center justify-content-center"
                                style="width: 50px; height: 50px;">
                                <i class="bi bi-shield-check"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1" id="ai-risk-title">حالة النظام التنبؤي: مستقر (Stable)</h5>
                                <p class="text-muted mb-0 small" id="ai-risk-desc">لا توجد مؤشرات خطر حالية. العوامل
                                    الحيوية ضمن النطاق الطبيعي الآمن.</p>
                            </div>
                        </div>
                        <button type="button" id="toggle-risk-sim-btn" class="btn btn-sm btn-outline-dark">تبديل محاكاة
                            الحالة (تجريبي)</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats Row -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
    <div class="card-custom">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="text-muted small fw-bold">قراءة ضغط الدم</span>
            <div class="text-custom-pink bg-light p-2 rounded-3">
                <i class="bi bi-activity fs-5"></i>
            </div>
        </div>

        <?php
        $systolic = $latestReading['blood_pressure_systolic'] ?? null;
        $diastolic = $latestReading['blood_pressure_diastolic'] ?? null;

        $hasBloodPressure = (
            $systolic !== null &&
            $diastolic !== null &&
            $systolic !== '' &&
            $diastolic !== ''
        );
        ?>

        <?php if ($hasBloodPressure): ?>
            <h3 class="fw-bold text-dark mb-1">
                <?= htmlspecialchars((string) $systolic, ENT_QUOTES, 'UTF-8'); ?>
                /
                <?= htmlspecialchars((string) $diastolic, ENT_QUOTES, 'UTF-8'); ?>
            </h3>

            <p class="text-success small mb-0">
                <i class="bi bi-database-check me-1"></i>
                آخر قراءة مسجلة
            </p>
        <?php else: ?>
            <h3 class="fw-bold text-dark mb-1">لا توجد قراءة</h3>

            <p class="text-muted small mb-0">
                <i class="bi bi-info-circle me-1"></i>
                لم يتم تسجيل قراءة ضغط بعد
            </p>
        <?php endif; ?>
    </div>
</div>
           <div class="col-md-4">
    <div class="card-custom">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="text-muted small fw-bold">مستوى السكر</span>
            <div class="text-custom-pink bg-light p-2 rounded-3">
                <i class="bi bi-droplet-half fs-5"></i>
            </div>
        </div>

        <?php
        $bloodSugar = $latestReading['blood_sugar'] ?? null;

        $hasBloodSugar = (
            $bloodSugar !== null &&
            $bloodSugar !== ''
        );
        ?>

        <?php if ($hasBloodSugar): ?>
            <h3 class="fw-bold text-dark mb-1">
                <?= htmlspecialchars((string) $bloodSugar, ENT_QUOTES, 'UTF-8'); ?>
                mg/dL
            </h3>

            <p class="text-success small mb-0">
                <i class="bi bi-database-check me-1"></i>
                آخر قراءة مسجلة
            </p>
        <?php else: ?>
            <h3 class="fw-bold text-dark mb-1">لا توجد قراءة</h3>

            <p class="text-muted small mb-0">
                <i class="bi bi-info-circle me-1"></i>
                لم يتم تسجيل قراءة سكر بعد
            </p>
        <?php endif; ?>
    </div>
</div>
            <div class="col-md-4">
                <div class="card-custom">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted small fw-bold">معدل النوم والنشاط</span>
                        <div class="text-custom-pink bg-light p-2 rounded-3"><i class="bi bi-moon-stars fs-5"></i></div>
                    </div>
                    <h3 class="fw-bold text-dark mb-1">7.5 ساعات</h3>
                    <p class="text-muted small mb-0">جودة النوم: جيدة جداً</p>
                </div>
            </div>
        </div>

        <!-- Daily Routine Large Button Section (كبسة الروتين اليومي الكبيرة) -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card-custom text-center p-4" style="background: linear-gradient(135deg, #fdf2f8, #fce7f3);">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-calendar-check text-custom-pink me-2"></i>تسجيل
                        الروتين اليومي والأدوية</h5>
                    <p class="text-muted small mb-4">انقر على الزر أدناه لتسجيل حالتك اليومية، خطوات المشي، وأخذ الأدوية
                        بسهولة.</p>
                    <a href="daily-routine.php"
                        class="btn btn-custom-pink btn-lg rounded-pill px-5 py-3 fw-bold shadow-sm">
                        <i class="bi bi-check2-circle me-2"></i> تسجيل الروتين اليومي الآن (Daily Routine)
                    </a>
                </div>
            </div>
        </div>

        <!-- Predictive Health Twin & PharmaGuard Section -->
        <div class="row g-4">
            <!-- Predictive Twin Summary -->
            <div class="col-lg-8">
                <div class="card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-cpu text-custom-pink me-2"></i>تحليل التوأم
                            الصحي التنبؤي</h5>
                        <span class="badge bg-light text-secondary">تم التحديث اليوم</span>
                    </div>
                    <p class="text-muted small mb-4">يعتمد هذا التحليل على قراءات روتينك الأسبوعي ونماذج اكتشاف الشذوذ
                        (Anomaly Detection) للتنبؤ بأي تغير مستقبلي.</p>

                    <div class="p-3 bg-light rounded-3 mb-3 border-start border-4"
                        style="border-color: #db2777 !important;">
                        <h6 class="fw-bold text-dark mb-1">توصية الذكاء الاصطناعي:</h6>
                        <p class="text-muted small mb-0">الاستقرار ملحوظ في قراءات الضغط والسكر. يُنصح بالاستمرار على
                            جدول المشي الصباحي لتعزيز كفاءة الدورة الدموية.</p>
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                        <a href="/SOMO/public/index.php?action=add-vital">
                            <i class="btn btn-custom-pink rounded-pill px-4 fw-bold"></i> تسجيل قراءة جديدة
                        </a>

                        <a href="/SOMO/public/index.php?action=vitals"
                        class="btn btn-outline-secondary rounded-pill px-4 fw-bold">
                            <i class="bi bi-clock-history me-1"></i> عرض التقرير الزمني (Timeline)
                        </a>
                    </div>
                </div>
            </div>

            <!-- PharmaGuard Quick Card -->
            <div class="col-lg-4">
                <div class="card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-capsule text-custom-pink me-2"></i>مساعد
                            الأدوية</h5>
                        <span class="badge bg-light text-custom-pink">جداول الجرعات</span>
                    </div>
                    <p class="text-muted small mb-3">الوصفات الطبية المعتمدة وجداول الأدوية الخاصة بك:</p>

                    <div class="p-2 border rounded-3 mb-2 bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold small mb-0">فيتامين د (Vitamin D)</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">حبة واحدة بعد الغداء</small>
                        </div>
                        <span class="badge bg-success-subtle text-success">مؤكد</span>
                    </div>

                    <div class="p-2 border rounded-3 mb-3 bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold small mb-0">بانادول (Panadol)</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">عند اللزوم</small>
                        </div>
                        <span class="badge bg-warning-subtle text-warning">مراجعة الصيدلي</span>
                    </div>

                    <a href="upload-prescription.php"
                        class="btn btn-outline-secondary w-100 rounded-pill py-2 fw-bold">
                        <i class="bi bi-camera me-1"></i> رفع وصفة جديدة (OCR)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. زر المساعد الذكي العائم -->
    <button type="button" id="chatbot-toggle-btn" class="btn shadow-lg" title="المساعد الذكي"
        style="position: fixed; bottom: 25px; left: 25px; z-index: 1050; border-radius: 50px; background-color: #db2777; color: white; padding: 10px 20px; border: none; font-family: 'Cairo', sans-serif; cursor: pointer;">
        <span class="ms-2">المساعد الذكي</span> <i class="bi bi-chat-dots-fill"></i>
    </button>

    <!-- 2. نافذة الشات بوت المنبثقة الثابتة -->
    <div id="chatbot-window"
        style="display: none; position: fixed; bottom: 95px; left: 25px; width: 380px; height: 520px; background: white; border-radius: 1rem; box-shadow: 0 15px 40px rgba(0,0,0,0.15); border: 1px solid #fbcfe8; overflow: hidden; z-index: 9999;">
        <!-- رأس نافذة الشات -->
        <div
            style="background: #db2777; color: white; padding: 12px 15px; display: flex; justify-content: space-between; align-items: center; font-family: 'Cairo', sans-serif;">
            <span class="fw-bold small"><i class="bi bi-robot me-1"></i> المساعد الذكي - Somo, Cura</span>
            <button type="button" id="chatbot-close-btn"
                style="background: none; border: none; color: white; font-size: 1.2rem; cursor: pointer;">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <!-- محتوى ملف bot.php بداخله -->
        <iframe src="bot.php" style="width: 100%; height: calc(100% - 45px); border: none;"></iframe>
    </div>

    <!-- 1. نافذة الروتين اليومي -->
    <div class="modal fade" id="dailyRoutineModal" tabindex="-1" aria-labelledby="dailyRoutineModalLabel"
        aria-hidden="true" style="font-family: 'Cairo', sans-serif;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
                <div class="modal-header bg-light border-0">
                    <h5 class="modal-title fw-bold text-dark" id="dailyRoutineModalLabel">
                        <i class="bi bi-calendar-check text-custom-pink me-2"></i>تسجيل الروتين اليومي والأدوية
                    </h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-end">
                    <form>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">هل قمت بتناول أدوية اليوم؟</label>
                            <select class="form-select" required>
                                <option value="yes">نعم، تم تناول الجرعات بالكامل</option>
                                <option value="partial">تم تناول بعض الجرعات</option>
                                <option value="no">لم أتناول الأدوية بعد</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">عدد خطوات المشي التقريبية اليوم</label>
                            <input type="number" class="form-control" placeholder="مثال: 3500 خطوة" required>
                        </div>
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-custom-pink w-100 py-2 fw-bold rounded-pill">إرسال
                                وتحديث الروتين</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. نافذة قراءة الضغط والسكر -->
    <div class="modal fade" id="newReadingModal" tabindex="-1" aria-labelledby="newReadingModalLabel" aria-hidden="true"
        style="font-family: 'Cairo', sans-serif;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
                <div class="modal-header bg-light border-0">
                    <h5 class="modal-title fw-bold text-dark" id="newReadingModalLabel">
                        <i class="bi bi-heart-pulse text-custom-pink me-2"></i>تسجيل قراءة جديدة (ضغط وسكر)
                    </h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-end">
                    <form>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">قراءة ضغط الدم (مثلاً: 120/80)</label>
                            <input type="text" class="form-control" id="bp-val" placeholder="120/80" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">قراءة السكر (mg/dL)</label>
                            <input type="number" class="form-control" id="sugar-val" placeholder="مثال: 110" required>
                        </div>
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-custom-pink w-100 py-2 fw-bold rounded-pill">حفظ
                                القراءة وإرسالها للتحليل</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. نافذة التقرير الزمني (Timeline) -->
    <div class="modal fade" id="timelineModal" tabindex="-1" aria-labelledby="timelineModalLabel" aria-hidden="true"
        style="font-family: 'Cairo', sans-serif;">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
                <div class="modal-header bg-light border-0">
                    <h5 class="modal-title fw-bold text-dark" id="timelineModalLabel">
                        <i class="bi bi-clock-history text-custom-pink me-2"></i>التقرير الزمني للقراءات السابقة
                        (Timeline)
                    </h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-end">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div>
                                <h6 class="fw-bold mb-1 text-dark"><i
                                        class="bi bi-circle-fill text-success small me-2"></i>ضغط: 120/80 | سكر: 110
                                </h6>
                                <p class="text-muted small mb-0">الحالة: مستقرة - صباحاً</p>
                            </div>
                            <span class="badge bg-light text-muted border px-3 py-2 rounded-pill">اليوم</span>
                        </li>
                    </ul>
                    <div class="text-center mt-4">
                        <button type="button" class="btn btn-outline-secondary px-4 rounded-pill"
                            data-bs-dismiss="modal">إغلاق</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. نافذة رفع الوصفة الطبية (OCR) -->
    <div class="modal fade" id="uploadPrescriptionModal" tabindex="-1" aria-labelledby="uploadPrescriptionModalLabel"
        aria-hidden="true" style="font-family: 'Cairo', sans-serif;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
                <div class="modal-header bg-light border-0">
                    <h5 class="modal-title fw-bold text-dark" id="uploadPrescriptionModalLabel">
                        <i class="bi bi-camera text-custom-pink me-2"></i>رفع وصفة طبية جديدة (OCR)
                    </h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-end">
                    <form>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">اختر صورة الوصفة الطبية</label>
                            <input type="file" class="form-control" accept="image/*" required>
                        </div>
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-custom-pink w-100 py-2 fw-bold rounded-pill">رفع وتحليل
                                الوصفة</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- قسم أقسام المستشفى والعيادات المتخصصة الشامل -->
    <!-- قسم أقسام المستشفى والعيادات المتخصصة -->
    <div class="container my-4" id="departments-section"></div>
    <div class="container my-4">
        <div class="d-flex align-items-center mb-3">
            <i class="bi bi-hospital-fill text-custom-pink fs-4 me-2"></i>
            <h4 class="fw-bold text-dark mb-0">أقسام المستشفى والعيادات المتخصصة</h4>
        </div>
        <p class="text-muted small mb-4">انقر على أي قسم لاستعراض سجل قراءاتك السابقة، نصائح الذكاء الاصطناعي المخصصة،
            وحجز موعد:</p>

        <!-- شبكة الأقسام والعيادات -->
        <div class="row g-3">

            <!-- 1. قسم القلب والأوعية -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center department-card"
                    onclick="window.location.href='department.php?type=heart_vascular'">
                    <div class="p-3 rounded-circle bg-light text-custom-pink fs-3 mx-auto mb-3"
                        style="width: 65px; height: 65px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-heart-pulse"></i>
                    </div>
                    <h5 class="fw-bold text-dark">قسم القلب والأوعية</h5>
                    <p class="text-muted small mb-0">متابعة ضغط الدم والتوأم الرقمي.</p>
                </div>
            </div>

            <!-- 2. قسم الباطنية والسكري -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center department-card"
                    onclick="window.location.href='department.php?type=diabetes'">
                    <div class="p-3 rounded-circle bg-light text-custom-pink fs-3 mx-auto mb-3"
                        style="width: 65px; height: 65px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-capsule"></i>
                    </div>
                    <h5 class="fw-bold text-dark">قسم الباطنية والسكري</h5>
                    <p class="text-muted small mb-0">إدارة قراءات السكر والجرعات.</p>
                </div>
            </div>

            <!-- 3. قسم الفحوصات المخبرية -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center department-card"
                    onclick="window.location.href='department.php?type=labs'">
                    <div class="p-3 rounded-circle bg-light text-custom-pink fs-3 mx-auto mb-3"
                        style="width: 65px; height: 65px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-activity"></i>
                    </div>
                    <h5 class="fw-bold text-dark">قسم الفحوصات المخبرية</h5>
                    <p class="text-muted small mb-0">تحليل التقارير والنتائج السابقة.</p>
                </div>
            </div>

            <!-- 4. قسم الروشتات والوصفات -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center department-card"
                    onclick="window.location.href='department.php?type=prescriptions'">
                    <div class="p-3 rounded-circle bg-light text-custom-pink fs-3 mx-auto mb-3"
                        style="width: 65px; height: 65px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-file-medical"></i>
                    </div>
                    <h5 class="fw-bold text-dark">قسم الروشتات والوصفات</h5>
                    <p class="text-muted small mb-0">قراءة وتحليل الروشتات بالـ OCR وجداول الأدوية.</p>
                </div>
            </div>

            <!-- 5. قسم أمراض القلب العام -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center department-card"
                    onclick="window.location.href='department.php?type=general_heart'">
                    <div class="p-3 rounded-circle bg-light text-custom-pink fs-3 mx-auto mb-3"
                        style="width: 65px; height: 65px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-heart-fill"></i>
                    </div>
                    <h5 class="fw-bold text-dark">قسم أمراض القلب العام</h5>
                    <p class="text-muted small mb-0">متابعة صحة القلب الشاملة والتخطيط.</p>
                </div>
            </div>

            <!-- 6. قسم ضغط الدم -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center department-card"
                    onclick="window.location.href='department.php?type=blood_pressure'">
                    <div class="p-3 rounded-circle bg-light text-custom-pink fs-3 mx-auto mb-3"
                        style="width: 65px; height: 65px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-speedometer2"></i>
                    </div>
                    <h5 class="fw-bold text-dark">قسم ضغط الدم</h5>
                    <p class="text-muted small mb-0">مراقبة قياسات الضغط ومتابعة التغيرات.</p>
                </div>
            </div>

            <!-- 7. قسم الكلى -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center department-card"
                    onclick="window.location.href='department.php?type=kidney'">
                    <div class="p-3 rounded-circle bg-light text-custom-pink fs-3 mx-auto mb-3"
                        style="width: 65px; height: 65px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-shield-plus"></i>
                    </div>
                    <h5 class="fw-bold text-dark">قسم الكلى</h5>
                    <p class="text-muted small mb-0">متابعة وظائف الكلى والفحوصات المخبرية.</p>
                </div>
            </div>

            <!-- 8. قسم الكبد والمرارة -->
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center department-card"
                    onclick="window.location.href='department.php?type=liver'">
                    <div class="p-3 rounded-circle bg-light text-custom-pink fs-3 mx-auto mb-3"
                        style="width: 65px; height: 65px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-clipboard2-pulse"></i>
                    </div>
                    <h5 class="fw-bold text-dark">قسم الكبد والمرارة</h5>
                    <p class="text-muted small mb-0">متابعة إنزيمات الكبد والحالة الصحية.</p>
                </div>
            </div>

        </div>
    </div>

    <!-- نافذة منبثقة شاملة (Modal) لكل قسم: قراءات + نصائح AI + حجز موعد -->
    <div class="modal fade" id="departmentDetailsModal" tabindex="-1" aria-hidden="true"
        style="font-family: 'Cairo', sans-serif;">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 1.2rem;">
                <!-- رأس النافذة -->
                <div class="modal-header bg-light border-0 px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="bi bi-hospital text-custom-pink me-2"></i><span id="dept-modal-title">تفاصيل
                            القسم</span>
                    </h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- محتوى النافذة -->
                <div class="modal-body p-4 text-end">

                    <!-- 1. تاريخ القراءات السابقة (جدول مبسط) -->
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark mb-2">
                            <i class="bi bi-graph-up-arrow text-custom-pink me-1"></i> سجل القراءات والفحوصات السابقة
                        </h6>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover mb-0 text-center small">
                                <thead class="table-light">
                                    <tr>
                                        <th>التاريخ</th>
                                        <th>القراءة / الفحص</th>
                                        <th>القيمة المسجلة</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody id="dept-readings-table">
                                    <!-- يتم تعبئتها تلقائياً حسب القسم -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 2. نصائح طبية مخصصة من الذكاء الاصطناعي -->
                    <div class="p-3 rounded-3 mb-4" style="background-color: #fdf2f8; border-right: 4px solid #d63384;">
                        <h6 class="fw-bold text-custom-pink mb-2">
                            <i class="bi bi-robot me-1"></i> توصيات ونصائح الذكاء الاصطناعي (AI) المخصصة لحالتك
                        </h6>
                        <ul class="mb-0 small text-dark pe-3" id="dept-ai-tips">
                            <!-- يتم تعبئتها تلقائياً حسب القسم -->
                        </ul>
                    </div>

                    <hr class="my-3">

                    <!-- 3. نموذج حجز موعد مباشر مع طبيب القسم -->
                    <div>
                        <h6 class="fw-bold text-dark mb-3">
                            <i class="bi bi-calendar-plus text-custom-pink me-1"></i> حجز موعد مباشر مع طبيب مختص في هذا
                            القسم
                        </h6>
                        <form class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">اختر الطبيب المختص</label>
                                <select class="form-select" id="dept-doctor-select" required>
                                    <!-- يتم تعبئة الأطباء حسب القسم -->
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-muted">تاريخ الموعد المفضل</label>
                                <input type="date" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-muted">ملاحظات أو أعراض تود إعلام الطبيب
                                    بها</label>
                                <input type="text" class="form-control" placeholder="اختياري: اكتب أي ملاحظة هنا...">
                            </div>
                            <div class="col-12 text-center mt-4">
                                <button type="submit"
                                    class="btn btn-custom-pink px-5 py-2 fw-bold rounded-pill shadow-sm">
                                    <i class="bi bi-check-circle-fill me-1"></i> تأكيد حجز الموعد الآن
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- قسم التواصل مع السكرتيرة المدمج بالداشبورد -->
    <div class="card border-0 shadow-sm p-4 rounded-4 my-4" id="contact-section">
        <h4 class="fw-bold text-dark mb-3">
            <i class="bi bi-headset text-custom-pink me-2"></i>التواصل مع السكرتيرة الطبية
        </h4>
        <p class="text-muted small">لديك استفسار عن موعد أو تحتاج لمساعدة؟ راسلي السكرتيرة مباشرة من هنا.</p>

        <form id="secretary-contact-form" class="mt-3">
            <div class="mb-3">
                <label class="form-label fw-bold small text-muted">عنوان الاستفسار</label>
                <input type="text" class="form-control" placeholder="مثال: استفسار عن موعد المراجعة القادمة" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold small text-muted">نص الرسالة</label>
                <textarea class="form-control" rows="3" placeholder="اكتبي تفاصيل طلبك هنا..." required></textarea>
            </div>

            <!-- زر الإرسال بالمنتصف بحجم مناسب ومرتب -->
            <div class="text-center mt-4">
                <button type="submit" class="btn btn-custom-pink px-5 py-2 fw-bold rounded-pill shadow-sm">
                    <i class="bi bi-send-fill me-1"></i> إرسال إلى السكرتيرة
                </button>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/SOMO/public/js/main.js"></script>

</body>

</html>