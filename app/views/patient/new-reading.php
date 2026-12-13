<?php
require_once __DIR__ . '/../../core/Session.php';

Session::start();

if (!Session::has('user_id')) {
    header('Location: /SOMO/public/index.php?action=login');
    exit;
}

$successMessage = $_SESSION['vital_success_message'] ?? null;
$errorMessage = $_SESSION['vital_error_message'] ?? null;

unset($_SESSION['vital_success_message']);
unset($_SESSION['vital_error_message']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Somo, Cura - تسجيل قراءة جديدة</title>

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
        rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="/SOMO/public/css/style.css">
</head>

<body class="new-reading-page">

    <div class="wow-backdrop">
        <div class="aurora-orb aurora-1"></div>
        <div class="aurora-orb aurora-2"></div>
        <div class="aurora-orb aurora-3"></div>
        <div class="tech-mesh"></div>

        <svg class="ecg-layer" viewBox="0 0 1440 180" preserveAspectRatio="none">
            <defs>
                <linearGradient id="pulseGrad"
                    x1="0%"
                    y1="0%"
                    x2="100%"
                    y2="0%">
                    <stop offset="0%"
                        stop-color="#db2777"
                        stop-opacity="0.1" />

                    <stop offset="50%"
                        stop-color="#db2777"
                        stop-opacity="0.85" />

                    <stop offset="100%"
                        stop-color="#9333ea"
                        stop-opacity="0.2" />
                </linearGradient>
            </defs>

            <path class="ecg-path"
                fill="none"
                stroke="url(#pulseGrad)"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M0,95 L220,95 L255,95 L278,42 L305,142 L332,25 L356,125 L378,95 L660,95 L695,95 L718,48 L745,138 L772,32 L796,120 L818,95 L1120,95 L1155,95 L1178,45 L1205,140 L1232,28 L1256,122 L1278,95 L1440,95" />

            <circle cx="332"
                cy="25"
                r="4"
                fill="#db2777"
                opacity="0.65" />

            <circle cx="772"
                cy="32"
                r="4"
                fill="#db2777"
                opacity="0.65" />

            <circle cx="1232"
                cy="28"
                r="4"
                fill="#9333ea"
                opacity="0.65" />
        </svg>
    </div>

    <div class="container position-relative"
        style="max-width: 720px; z-index: 1;">

        <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded-4 border shadow-sm"
            style="border-color: #fbcfe8 !important;">

            <span class="fw-bold text-custom-pink fs-5">
                <i class="bi bi-heart-pulse-fill me-1"></i>
                Somo, Cura
            </span>

            <a href="/SOMO/public/index.php?action=dashboard"
                class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold">

                <i class="bi bi-arrow-right me-1"></i>
                العودة للوحة التحكم
            </a>
        </div>

        <div class="card-custom p-4 p-md-5">

            <div class="text-center mb-4">

                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                    style="width: 64px; height: 64px; background-color: #fce7f3; color: #db2777; font-size: 1.7rem;">

                    <i class="bi bi-heart-pulse"></i>
                </div>

                <h4 class="fw-bold text-dark mb-1">
                    تسجيل قراءة جديدة
                </h4>

                <p class="text-muted small mb-0">
                    أدخل قراءاتك الحالية لحفظها في سجلك الصحي.
                </p>
            </div>

            <?php if ($successMessage !== null): ?>
                <div class="alert alert-success rounded-3 mb-4">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    <?= htmlspecialchars(
                        (string) $successMessage,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </div>
            <?php endif; ?>

            <?php if ($errorMessage !== null): ?>
                <div class="alert alert-danger rounded-3 mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <?= htmlspecialchars(
                        (string) $errorMessage,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </div>
            <?php endif; ?>

            <form method="POST"
                action="/SOMO/public/index.php?action=add-vital">

                <div class="mb-3">
                    <label for="blood_pressure_systolic"
                        class="form-label fw-bold small text-muted">

                        الضغط الانقباضي
                        <span class="text-muted">(Systolic)</span>
                    </label>

                    <input type="number"
                        class="form-control rounded-3"
                        id="blood_pressure_systolic"
                        name="blood_pressure_systolic"
                        min="40"
                        max="300"
                        placeholder="مثال: 120">
                </div>

                <div class="mb-3">
                    <label for="blood_pressure_diastolic"
                        class="form-label fw-bold small text-muted">

                        الضغط الانبساطي
                        <span class="text-muted">(Diastolic)</span>
                    </label>

                    <input type="number"
                        class="form-control rounded-3"
                        id="blood_pressure_diastolic"
                        name="blood_pressure_diastolic"
                        min="20"
                        max="200"
                        placeholder="مثال: 80">
                </div>

                <div class="mb-3">
                    <label for="blood_sugar"
                        class="form-label fw-bold small text-muted">

                        مستوى السكر
                        <span class="text-muted">(mg/dL)</span>
                    </label>

                    <input type="number"
                        step="0.01"
                        class="form-control rounded-3"
                        id="blood_sugar"
                        name="blood_sugar"
                        min="1"
                        max="1000"
                        placeholder="مثال: 110">
                </div>

                <div class="mb-3">
                    <label for="heart_rate"
                        class="form-label fw-bold small text-muted">

                        معدل ضربات القلب
                        <span class="text-muted">(Heart Rate)</span>
                    </label>

                    <input type="number"
                        class="form-control rounded-3"
                        id="heart_rate"
                        name="heart_rate"
                        min="20"
                        max="250"
                        placeholder="مثال: 75">
                </div>

                <div class="mb-3">
                    <label for="weight"
                        class="form-label fw-bold small text-muted">

                        الوزن
                        <span class="text-muted">(kg)</span>
                    </label>

                    <input type="number"
                        step="0.01"
                        class="form-control rounded-3"
                        id="weight"
                        name="weight"
                        min="0.01"
                        max="500"
                        placeholder="مثال: 70.5">
                </div>

                <div class="mb-4">
                    <label for="measured_at"
                        class="form-label fw-bold small text-muted">

                        تاريخ ووقت القياس
                    </label>

                    <input type="datetime-local"
                        class="form-control rounded-3"
                        id="measured_at"
                        name="measured_at">
                </div>

                <div class="d-grid gap-2">

                    <button type="submit"
                        class="btn btn-custom-pink py-2 rounded-pill fw-bold">

                        <i class="bi bi-save me-1"></i>
                        حفظ القراءة
                    </button>

                    <a href="/SOMO/public/index.php?action=dashboard"
                        class="btn btn-light border rounded-pill py-2 fw-bold text-muted">

                        إلغاء والعودة
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js">
    </script>

    <script src="/SOMO/public/js/main.js"></script>

</body>

</html>