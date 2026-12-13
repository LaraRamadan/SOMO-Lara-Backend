<?php
/** @var string $doctorName */
/** @var array $appointments */
/** @var array $patients */

$today = date('Y-m-d');

$todayAppointments = array_filter(
    $appointments,
    static function (array $appointment) use ($today): bool {
        return $appointment['appointment_date'] === $today;
    }
);

$statusLabels = [
    'pending' => 'قيد الانتظار',
    'approved' => 'مؤكد',
    'rejected' => 'مرفوض',
    'completed' => 'مكتمل',
    'canceled' => 'ملغى'
];

$statusClasses = [
    'pending' => 'bg-warning-subtle text-warning-emphasis',
    'approved' => 'bg-success-subtle text-success',
    'rejected' => 'bg-danger-subtle text-danger',
    'completed' => 'bg-primary-subtle text-primary',
    'canceled' => 'bg-secondary-subtle text-secondary'
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>لوحة تحكم الطبيب - Somo, Cura</title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="/SOMO/public/css/style.css"
    >
</head>

<body class="doctor-dashboard-page">

    <div class="wow-backdrop" aria-hidden="true">
        <div class="aurora-orb aurora-1"></div>
        <div class="aurora-orb aurora-2"></div>
        <div class="aurora-orb aurora-3"></div>
        <div class="tech-mesh"></div>

        <svg
            class="ecg-layer"
            viewBox="0 0 1440 180"
            preserveAspectRatio="none"
        >
            <defs>
                <linearGradient
                    id="pulseGrad"
                    x1="0%"
                    y1="0%"
                    x2="100%"
                    y2="0%"
                >
                    <stop
                        offset="0%"
                        stop-color="#db2777"
                        stop-opacity="0.1"
                    />

                    <stop
                        offset="50%"
                        stop-color="#db2777"
                        stop-opacity="0.85"
                    />

                    <stop
                        offset="100%"
                        stop-color="#9333ea"
                        stop-opacity="0.2"
                    />
                </linearGradient>
            </defs>

            <path
                class="ecg-path"
                fill="none"
                stroke="url(#pulseGrad)"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M0,95 L220,95 L255,95 L278,42 L305,142 L332,25 L356,125 L378,95 L660,95 L695,95 L718,48 L745,138 L772,32 L796,120 L818,95 L1120,95 L1155,95 L1178,45 L1205,140 L1232,28 L1256,122 L1278,95 L1440,95"
            />

            <circle
                cx="332"
                cy="25"
                r="4"
                fill="#db2777"
                opacity="0.65"
            />

            <circle
                cx="772"
                cy="32"
                r="4"
                fill="#db2777"
                opacity="0.65"
            />

            <circle
                cx="1232"
                cy="28"
                r="4"
                fill="#9333ea"
                opacity="0.65"
            />
        </svg>
    </div>

    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3">
        <div class="container">
            <a
                class="navbar-brand fw-bold text-custom-pink d-flex align-items-center gap-2"
                href="/SOMO/public/index.php?action=doctor-dashboard"
                style="font-size: 1.3rem;"
            >
                <span>Somo, Cura</span>
                <i class="bi bi-heart-pulse-fill fs-4"></i>
            </a>

            <div class="d-flex align-items-center gap-4">
                <a
                    href="/SOMO/public/index.php?action=notifications"
                    class="btn btn-light border-0 rounded-circle position-relative p-2"
                    title="التنبيهات"
                    style="width: 40px; height: 40px;"
                >
                    <i class="bi bi-bell-fill fs-5 text-custom-pink"></i>
                </a>

                <div class="dropdown">
                    <a
                        href="#"
                        class="d-flex align-items-center text-decoration-none gap-3 text-dark"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                    >
                        <div
                            class="text-end"
                            style="line-height: 1.3;"
                        >
                            <span class="fw-bold d-block small text-dark">
                                د. <?= htmlspecialchars($doctorName) ?>
                            </span>

                            <span
                                class="text-muted"
                                style="font-size: 0.75rem;"
                            >
                                طبيب
                            </span>
                        </div>

                        <div
                            class="bg-light border rounded-circle d-flex align-items-center justify-content-center text-custom-pink shadow-sm"
                            style="width: 40px; height: 40px;"
                        >
                            <i class="bi bi-person-badge-fill fs-5"></i>
                        </div>
                    </a>

                    <ul
                        class="dropdown-menu dropdown-menu-start shadow border-0 rounded-3 text-end mt-2"
                    >
                        <li>
                            <a
                                class="dropdown-item py-2"
                                href="/SOMO/public/index.php?action=doctor-patients"
                            >
                                <i class="bi bi-people me-2 text-custom-pink"></i>
                                مرضاي
                            </a>
                        </li>

                        <li>
                            <a
                                class="dropdown-item py-2"
                                href="/SOMO/public/index.php?action=doctor-appointments"
                            >
                                <i class="bi bi-calendar-check me-2 text-custom-pink"></i>
                                مواعيدي
                            </a>
                        </li>

                        <li>
                            <hr class="dropdown-divider">
                        </li>

                        <li>
                            <a
                                class="dropdown-item py-2 text-danger"
                                href="/SOMO/public/index.php?action=logout"
                            >
                                <i class="bi bi-box-arrow-right me-2"></i>
                                تسجيل الخروج
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <main class="container py-5">

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-3 rounded-4 bg-white text-center">
                    <h6 class="text-muted small">مواعيد اليوم</h6>

                    <h3 class="fw-bold text-custom-pink mt-2">
                        <?= count($todayAppointments) ?>
                    </h3>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-3 rounded-4 bg-white text-center">
                    <h6 class="text-muted small">
                        إجمالي المرضى المتابعين
                    </h6>

                    <h3 class="fw-bold text-dark mt-2">
                        <?= count($patients) ?>
                    </h3>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-3 rounded-4 bg-white text-center">
                    <h6 class="text-muted small">
                        إجمالي المواعيد
                    </h6>

                    <h3 class="fw-bold text-warning mt-2">
                        <?= count($appointments) ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm p-4 rounded-4 mb-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h4 class="fw-bold text-dark m-0">
                        <i class="bi bi-calendar-check text-custom-pink me-2"></i>
                        طلبات المواعيد والمراجعات الطبية
                    </h4>

                    <p class="text-muted small mb-0 mt-1">
                        مواعيد المرضى المرتبطين بك.
                    </p>
                </div>

                <span class="badge bg-custom-pink rounded-pill px-3 py-2">
                    <?= count($appointments) ?> موعد
                </span>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light">
                            <i class="bi bi-search text-custom-pink"></i>
                        </span>

                        <input
                            type="text"
                            id="appointmentSearch"
                            class="form-control bg-light"
                            placeholder="ابحث باسم المريض أو الحالة..."
                        >
                    </div>
                </div>
            </div>

            <div class="table-responsive border rounded-3">
                <table
                    class="table table-hover align-middle mb-0 text-center"
                    id="appointmentsTable"
                >
                    <thead class="table-light">
                        <tr>
                            <th>اسم المريض</th>
                            <th>تاريخ الموعد</th>
                            <th>الوقت</th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($appointments)): ?>
                            <tr>
                                <td colspan="5">
                                    لا توجد مواعيد حاليًا.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($appointments as $appointment): ?>
                                <?php
                                $status = (string) $appointment['status'];

                                $statusLabel =
                                    $statusLabels[$status] ?? $status;

                                $statusClass =
                                    $statusClasses[$status]
                                    ?? 'bg-secondary-subtle text-secondary';
                                ?>

                                <tr>
                                    <td class="fw-bold">
                                        <?= htmlspecialchars(
                                            (string) $appointment['patient_name']
                                        ) ?>
                                    </td>

                                    <td dir="ltr">
                                        <?= htmlspecialchars(
                                            (string) $appointment['appointment_date']
                                        ) ?>
                                    </td>

                                    <td dir="ltr">
                                        <?= htmlspecialchars(
                                            (string) $appointment['time_slot']
                                        ) ?>
                                    </td>

                                    <td>
                                        <span
                                            class="badge <?= htmlspecialchars($statusClass) ?> px-2 py-1 rounded-pill"
                                        >
                                            <?= htmlspecialchars($statusLabel) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="d-flex justify-content-center align-items-center gap-1 flex-wrap">
                                            <?php if ($status === 'pending'): ?>
                                                <form
                                                    method="POST"
                                                    action="/SOMO/public/index.php?action=update-appointment-status"
                                                >
                                                    <input
                                                        type="hidden"
                                                        name="appointment_id"
                                                        value="<?= (int) $appointment['appointment_id'] ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="status"
                                                        value="approved"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-success rounded-pill"
                                                    >
                                                        قبول
                                                    </button>
                                                </form>

                                                <form
                                                    method="POST"
                                                    action="/SOMO/public/index.php?action=update-appointment-status"
                                                >
                                                    <input
                                                        type="hidden"
                                                        name="appointment_id"
                                                        value="<?= (int) $appointment['appointment_id'] ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="status"
                                                        value="rejected"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-outline-danger rounded-pill"
                                                    >
                                                        رفض
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <a
                                                href="/SOMO/public/index.php?action=doctor-patient-profile&patient_id=<?= (int) $appointment['patient_id'] ?>"
                                                class="btn btn-sm btn-outline-primary rounded-pill"
                                            >
                                                السجل الطبي
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="d-flex gap-2 flex-wrap">
            <a
                href="/SOMO/public/index.php?action=doctor-patients"
                class="btn btn-outline-primary"
            >
                <i class="bi bi-people me-1"></i>
                عرض المرضى
            </a>

            <a
                href="/SOMO/public/index.php?action=doctor-appointments"
                class="btn btn-outline-success"
            >
                <i class="bi bi-calendar-check me-1"></i>
                عرض المواعيد
            </a>

            <a
                href="/SOMO/public/index.php?action=logout"
                class="btn btn-outline-danger"
            >
                <i class="bi bi-box-arrow-right me-1"></i>
                تسجيل الخروج
            </a>
        </div>

    </main>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
    ></script>

    <script src="/SOMO/public/js/main.js"></script>

</body>
</html>