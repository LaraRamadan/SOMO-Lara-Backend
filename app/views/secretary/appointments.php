<?php

$appointmentsData = [];

if (
    isset($appointments) &&
    is_array($appointments)
) {
    $appointmentsData = $appointments;
}

$patientsData = [];

if (
    isset($patients) &&
    is_array($patients)
) {
    $patientsData = $patients;
}

$today = date('Y-m-d');

$todayAppointments = array_filter(
    $appointmentsData,
    static function (array $appointment) use ($today): bool {
        return (
            ($appointment['appointment_date'] ?? '') ===
            $today
        );
    }
);

$todayAppointmentsCount = count(
    $todayAppointments
);

$waitingAppointmentsCount = count(
    array_filter(
        $todayAppointments,
        static function (array $appointment): bool {
            return (
                ($appointment['status'] ?? '') ===
                'pending'
            );
        }
    )
);

$completedAppointmentsCount = count(
    array_filter(
        $todayAppointments,
        static function (array $appointment): bool {
            return (
                ($appointment['status'] ?? '') ===
                'completed'
            );
        }
    )
);

?>

<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Secretary Dashboard - Somo, Cura</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="/SOMO/public/css/style.css"
    >
</head>

<body class="secretary-dashboard-page">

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

    <div class="container-fluid">
        <div class="row">

            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse p-3">

                <div class="d-flex align-items-center mb-4 px-2">
                    <i
                        class="bi bi-heart-pulse-fill text-custom-pink fs-4 me-2"
                    ></i>

                    <span class="fw-bold fs-5 text-dark">
                        Somo, Cura
                    </span>
                </div>

                <div class="text-muted small px-2 mb-3">
                    RECEPTION PORTAL
                </div>

                <ul class="nav flex-column gap-2 px-3">
                    <li class="nav-item">
                        <a
                            class="nav-link active-nav rounded-3 px-3 py-2 d-flex align-items-center gap-2"
                            href="#"
                            data-tab="dashboard"
                        >
                            <i class="bi bi-speedometer2"></i>
                            Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a
                            class="nav-link text-secondary rounded-3 px-3 py-2 d-flex align-items-center gap-2"
                            href="#"
                            data-tab="appointments"
                        >
                            <i class="bi bi-calendar-check"></i>
                            Appointments
                        </a>
                    </li>

                    <li class="nav-item">
                        <a
                            class="nav-link text-secondary rounded-3 px-3 py-2 d-flex align-items-center gap-2"
                            href="#"
                            data-tab="patients"
                        >
                            <i class="bi bi-people"></i>
                            Patients List
                        </a>
                    </li>

                    <li class="nav-item">
                        <a
                            class="nav-link text-secondary rounded-3 px-3 py-2 d-flex align-items-center gap-2"
                            href="#"
                            data-tab="queue"
                        >
                            <i class="bi bi-clock"></i>
                            Queue Status
                        </a>
                    </li>
                </ul>

                <hr class="my-4 text-muted">

                <div class="px-2">
                    <a
                        href="/SOMO/public/index.php?action=logout"
                    >
                        Logout
                    </a>
                </div>
            </div>

            <div
                id="section-dashboard"
                class="tab-section col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4"
            >

                <div
                    class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom"
                >
                    <div>
                        <h4 class="fw-bold text-dark mb-0">
                            Reception Dashboard
                        </h4>

                        <p class="text-muted small mb-0">
                            Welcome back, Secretary
                        </p>
                    </div>

                    <div class="d-flex align-items-center gap-3">

<?php

                        $secretaryNotifications = [];

                        if (
                            isset($notifications) &&
                            is_array($notifications)
                        ) {
                            $secretaryNotifications = $notifications;
                        }

                        $secretaryUnreadNotifications = (int) (
                            $unreadNotifications ?? 0
                        );

                        ?>

                        <div class="dropdown">
                            <button
                                class="btn btn-light border rounded-circle position-relative hide-arrow"
                                type="button"
                                id="notificationDropdown"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                style="width: 40px; height: 40px;"
                            >
                                <i class="bi bi-bell text-secondary"></i>

                                <?php if ($secretaryUnreadNotifications > 0): ?>

                                    <span
                                        class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"
                                    ></span>

                                <?php endif; ?>
                            </button>

                            <ul
                                class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-2 rounded-4 mt-2"
                                aria-labelledby="notificationDropdown"
                                style="width: 320px;"
                            >
                                <li>
                                    <div
                                        class="d-flex justify-content-between align-items-center px-2"
                                    >
                                        <h6 class="dropdown-header fw-bold text-dark px-0 mb-0">
                                            Notifications
                                        </h6>

                                        <span class="badge bg-danger rounded-pill">
                                            <?= $secretaryUnreadNotifications; ?>
                                        </span>
                                    </div>
                                </li>

                                <li>
                                    <hr class="dropdown-divider my-1">
                                </li>

                                <?php if (empty($secretaryNotifications)): ?>

                                    <li>
                                        <div
                                            class="dropdown-item rounded-3 p-2 text-wrap text-muted small"
                                        >
                                            No notifications found.
                                        </div>
                                    </li>

                                <?php else: ?>

                                    <?php foreach ($secretaryNotifications as $notification): ?>

                                        <?php
                                        $notificationId = (int) (
                                            $notification['notification_id'] ?? 0
                                        );

                                        $notificationTitle = (string) (
                                            $notification['title'] ?? 'Notification'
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
                                                class="dropdown-item rounded-3 p-2 text-wrap
                                                <?= $isRead === 0
                                                    ? 'bg-light border border-warning-subtle'
                                                    : 'bg-white border' ?>"
                                            >
                                                <div
                                                    class="small fw-semibold text-dark"
                                                >
                                                    <i
                                                        class="bi bi-bell
                                                        <?= $isRead === 0
                                                            ? 'text-danger'
                                                            : 'text-secondary' ?> me-1"
                                                    ></i>

                                                    <?= htmlspecialchars(
                                                        $notificationTitle,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>
                                                </div>

                                                <div class="text-muted small">
                                                    <?= htmlspecialchars(
                                                        $notificationMessage,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>
                                                </div>

                                                <?php if ($notificationDate !== ''): ?>

                                                    <div
                                                        class="text-muted mt-1"
                                                        style="font-size: 11px;"
                                                    >
                                                        <?= htmlspecialchars(
                                                            $notificationDate,
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ); ?>
                                                    </div>

                                                <?php endif; ?>

                                                <?php if (
                                                    $isRead === 0 &&
                                                    $notificationId > 0
                                                ): ?>

                                                    <form
                                                        method="POST"
                                                        action="/SOMO/public/index.php?action=mark-notification-read"
                                                        class="mt-2"
                                                    >
                                                        <input
                                                            type="hidden"
                                                            name="notification_id"
                                                            value="<?= $notificationId; ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            class="btn btn-sm btn-outline-secondary rounded-pill"
                                                        >
                                                            Mark as Read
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
                                        class="small text-decoration-none text-custom-pink fw-bold"
                                    >
                                        View All Notifications
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <button
                            type="button"
                            class="btn btn-custom-pink btn-sm rounded-pill px-3"
                            data-bs-toggle="modal"
                            data-bs-target="#addAppointmentModal"
                        >
                            <i class="bi bi-plus-lg me-1"></i>
                            New Appointment
                        </button>
                    </div>
                </div>

                <div class="row g-3 mb-4">

                    <div class="col-md-4">
                        <div class="card stat-card p-3 bg-white">
                            <div
                                class="d-flex justify-content-between align-items-center"
                            >
                                <div>
                                    <p class="text-muted small mb-1">
                                        Today's Total Appointments
                                    </p>

                                    <h3 class="fw-bold mb-0 text-dark">
                                        <?= $todayAppointmentsCount; ?>
                                    </h3>
                                </div>

                                <div
                                    class="p-3 rounded-circle bg-light text-custom-pink fs-4"
                                >
                                    <i class="bi bi-calendar-event"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stat-card p-3 bg-white">
                            <div
                                class="d-flex justify-content-between align-items-center"
                            >
                                <div>
                                    <p class="text-muted small mb-1">
                                        Waiting in Clinic
                                    </p>

                                    <h3 class="fw-bold mb-0 text-warning">
                                        <?= $waitingAppointmentsCount; ?>
                                    </h3>
                                </div>

                                <div
                                    class="p-3 rounded-circle bg-light text-warning fs-4"
                                >
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card stat-card p-3 bg-white">
                            <div
                                class="d-flex justify-content-between align-items-center"
                            >
                                <div>
                                    <p class="text-muted small mb-1">
                                        Completed Visits
                                    </p>

                                    <h3 class="fw-bold mb-0 text-success">
                                        <?= $completedAppointmentsCount; ?>
                                    </h3>
                                </div>

                                <div
                                    class="p-3 rounded-circle bg-light text-success fs-4"
                                >
                                    <i class="bi bi-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">

                    <div
                        class="d-flex justify-content-between align-items-center mb-3 px-2"
                    >
                        <h5 class="fw-bold text-dark mb-0">
                            Today's Appointments Queue
                        </h5>

                        <input
                            type="text"
                            id="patientSearchInput"
                            class="form-control form-control-sm w-25"
                            placeholder="Search patient..."
                        >
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">

                            <thead class="table-light text-muted small">
                                <tr>
                                    <th>Patient Name</th>
                                    <th>Time</th>
                                    <th>Doctor</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody id="appointmentsTableBody">

                                <?php if (empty($todayAppointments)): ?>

                                    <tr>
                                        <td
                                            colspan="5"
                                            class="text-center text-muted py-4"
                                        >
                                            No appointments scheduled for today.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($todayAppointments as $appointment): ?>

                                        <?php
                                        $appointmentId = (int) (
                                            $appointment['appointment_id'] ?? 0
                                        );

                                        $patientName = trim(
                                            (string) (
                                                $appointment['patient_name'] ??
                                                'Unknown Patient'
                                            )
                                        );

                                        $doctorName = trim(
                                            (string) (
                                                $appointment['doctor_name'] ??
                                                'Unknown Doctor'
                                            )
                                        );

                                        $timeSlot = trim(
                                            (string) (
                                                $appointment['time_slot'] ??
                                                ''
                                            )
                                        );

                                        $status = trim(
                                            (string) (
                                                $appointment['status'] ??
                                                'pending'
                                            )
                                        );

                                        $statusLabels = [
                                            'pending' => 'Pending',
                                            'approved' => 'Approved',
                                            'rejected' => 'Rejected',
                                            'completed' => 'Completed',
                                            'canceled' => 'Canceled'
                                        ];

                                        $statusClasses = [
                                            'pending' =>
                                                'bg-warning bg-opacity-10 text-warning',

                                            'approved' =>
                                                'bg-success bg-opacity-10 text-success',

                                            'rejected' =>
                                                'bg-danger bg-opacity-10 text-danger',

                                            'completed' =>
                                                'bg-primary bg-opacity-10 text-primary',

                                            'canceled' =>
                                                'bg-secondary bg-opacity-10 text-secondary'
                                        ];

                                        $statusLabel =
                                            $statusLabels[$status] ?? $status;

                                        $statusClass =
                                            $statusClasses[$status]
                                            ?? 'bg-secondary bg-opacity-10 text-secondary';
                                        ?>

                                        <tr>
                                            <td class="fw-semibold">
                                                <?= htmlspecialchars(
                                                    $patientName,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $timeSlot,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $doctorName,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <span
                                                    class="badge <?= htmlspecialchars(
                                                        $statusClass,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?> px-2 py-1 status-badge"
                                                >
                                                    <?= htmlspecialchars(
                                                        $statusLabel,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div
                                                    class="d-flex flex-wrap gap-1"
                                                >

                                                    <?php if ($status === 'pending'): ?>

                                                        <form
                                                            method="POST"
                                                            action="/SOMO/public/index.php?action=secretary-update-appointment-status"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="appointment_id"
                                                                value="<?= $appointmentId; ?>"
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
                                                                Approve
                                                            </button>
                                                        </form>

                                                        <form
                                                            method="POST"
                                                            action="/SOMO/public/index.php?action=secretary-update-appointment-status"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="appointment_id"
                                                                value="<?= $appointmentId; ?>"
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
                                                                Reject
                                                            </button>
                                                        </form>

                                                    <?php elseif ($status === 'approved'): ?>

                                                        <form
                                                            method="POST"
                                                            action="/SOMO/public/index.php?action=secretary-update-appointment-status"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="appointment_id"
                                                                value="<?= $appointmentId; ?>"
                                                            >

                                                            <input
                                                                type="hidden"
                                                                name="status"
                                                                value="completed"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-primary rounded-pill"
                                                            >
                                                                Complete
                                                            </button>
                                                        </form>

                                                        <form
                                                            method="POST"
                                                            action="/SOMO/public/index.php?action=secretary-update-appointment-status"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="appointment_id"
                                                                value="<?= $appointmentId; ?>"
                                                            >

                                                            <input
                                                                type="hidden"
                                                                name="status"
                                                                value="canceled"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-outline-secondary rounded-pill"
                                                            >
                                                                Cancel
                                                            </button>
                                                        </form>

                                                    <?php else: ?>

                                                        <span
                                                            class="text-muted small"
                                                        >
                                                            No actions
                                                        </span>

                                                    <?php endif; ?>

                                                </div>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div
                id="section-appointments"
                class="tab-section col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 d-none"
            >
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">

                    <div
                        class="d-flex justify-content-between align-items-center mb-3"
                    >
                        <h5 class="fw-bold text-dark mb-0">
                            <i
                                class="bi bi-calendar-check text-custom-pink me-2"
                            ></i>
                            All Scheduled Appointments
                        </h5>

                        <input
                            type="date"
                            class="form-control form-control-sm w-auto"
                        >
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">

                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>Patient Name</th>
                                    <th>Date & Time</th>
                                    <th>Department / Doctor</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($appointmentsData)): ?>

                                    <tr>
                                        <td
                                            colspan="5"
                                            class="text-center text-muted py-4"
                                        >
                                            No appointments found.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($appointmentsData as $appointment): ?>

                                        <?php
                                        $appointmentId = (int) (
                                            $appointment['appointment_id'] ?? 0
                                        );

                                        $patientName = trim(
                                            (string) (
                                                $appointment['patient_name'] ??
                                                'Unknown Patient'
                                            )
                                        );

                                        $doctorName = trim(
                                            (string) (
                                                $appointment['doctor_name'] ??
                                                'Unknown Doctor'
                                            )
                                        );

                                        $appointmentDate = trim(
                                            (string) (
                                                $appointment['appointment_date'] ??
                                                ''
                                            )
                                        );

                                        $timeSlot = trim(
                                            (string) (
                                                $appointment['time_slot'] ??
                                                ''
                                            )
                                        );

                                        $status = trim(
                                            (string) (
                                                $appointment['status'] ??
                                                'pending'
                                            )
                                        );

                                        $statusLabels = [
                                            'pending' => 'Pending',
                                            'approved' => 'Approved',
                                            'rejected' => 'Rejected',
                                            'completed' => 'Completed',
                                            'canceled' => 'Canceled'
                                        ];

                                        $statusClasses = [
                                            'pending' =>
                                                'bg-warning bg-opacity-10 text-warning',

                                            'approved' =>
                                                'bg-success bg-opacity-10 text-success',

                                            'rejected' =>
                                                'bg-danger bg-opacity-10 text-danger',

                                            'completed' =>
                                                'bg-primary bg-opacity-10 text-primary',

                                            'canceled' =>
                                                'bg-secondary bg-opacity-10 text-secondary'
                                        ];

                                        $statusLabel =
                                            $statusLabels[$status] ?? $status;

                                        $statusClass =
                                            $statusClasses[$status]
                                            ?? 'bg-secondary bg-opacity-10 text-secondary';
                                        ?>

                                        <tr>
                                            <td class="fw-semibold">
                                                <?= htmlspecialchars(
                                                    $patientName,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $appointmentDate,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>

                                                <br>

                                                <small class="text-muted">
                                                    <?= htmlspecialchars(
                                                        $timeSlot,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>
                                                </small>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $doctorName,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <span
                                                    class="badge <?= htmlspecialchars(
                                                        $statusClass,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?> px-2 py-1"
                                                >
                                                    <?= htmlspecialchars(
                                                        $statusLabel,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div
                                                    class="d-flex flex-wrap gap-1"
                                                >

                                                    <?php if ($status === 'pending'): ?>

                                                        <form
                                                            method="POST"
                                                            action="/SOMO/public/index.php?action=secretary-update-appointment-status"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="appointment_id"
                                                                value="<?= $appointmentId; ?>"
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
                                                                Approve
                                                            </button>
                                                        </form>

                                                        <form
                                                            method="POST"
                                                            action="/SOMO/public/index.php?action=secretary-update-appointment-status"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="appointment_id"
                                                                value="<?= $appointmentId; ?>"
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
                                                                Reject
                                                            </button>
                                                        </form>

                                                    <?php elseif ($status === 'approved'): ?>

                                                        <form
                                                            method="POST"
                                                            action="/SOMO/public/index.php?action=secretary-update-appointment-status"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="appointment_id"
                                                                value="<?= $appointmentId; ?>"
                                                            >

                                                            <input
                                                                type="hidden"
                                                                name="status"
                                                                value="completed"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-primary rounded-pill"
                                                            >
                                                                Complete
                                                            </button>
                                                        </form>

                                                        <form
                                                            method="POST"
                                                            action="/SOMO/public/index.php?action=secretary-update-appointment-status"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="appointment_id"
                                                                value="<?= $appointmentId; ?>"
                                                            >

                                                            <input
                                                                type="hidden"
                                                                name="status"
                                                                value="canceled"
                                                            >

                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-outline-secondary rounded-pill"
                                                            >
                                                                Cancel
                                                            </button>
                                                        </form>

                                                    <?php else: ?>

                                                        <span
                                                            class="text-muted small"
                                                        >
                                                            No actions
                                                        </span>

                                                    <?php endif; ?>

                                                </div>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div
                id="section-patients"
                class="tab-section col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 d-none"
            >
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">

                    <div
                        class="d-flex justify-content-between align-items-center mb-3"
                    >
                        <h5 class="fw-bold text-dark mb-0">
                            <i
                                class="bi bi-people text-custom-pink me-2"
                            ></i>
                            Registered Patients Directory
                        </h5>

                        <input
                            type="text"
                            class="form-control form-control-sm w-25"
                            placeholder="Search patient..."
                        >
                    </div>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">

                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>ID</th>
                                    <th>Patient Name</th>
                                    <th>Phone Number</th>
                                    <th>Last Visit</th>
                                    <th>Primary Condition</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($patientsData)): ?>

                                    <tr>
                                        <td
                                            colspan="5"
                                            class="text-center text-muted py-4"
                                        >
                                            No registered patients found.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($patientsData as $patient): ?>

                                        <?php
                                        $patientId = (int) (
                                            $patient['user_id'] ?? 0
                                        );

                                        $patientName = trim(
                                            (string) (
                                                $patient['full_name'] ??
                                                $patient['user_name'] ??
                                                'Unknown Patient'
                                            )
                                        );

                                        $phoneNumber = trim(
                                            (string) (
                                                $patient['phone_number'] ??
                                                'Not registered'
                                            )
                                        );
                                        ?>

                                        <tr>
                                            <td class="text-muted">
                                                #P-<?= $patientId; ?>
                                            </td>

                                            <td class="fw-semibold">
                                                <?= htmlspecialchars(
                                                    $patientName,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $phoneNumber,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            </td>

                                            <td>
                                                <span class="text-muted">
                                                    Not available
                                                </span>
                                            </td>

                                            <td>
                                                <span class="text-muted">
                                                    Not registered
                                                </span>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div
                id="section-queue"
                class="tab-section col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 d-none"
            >
                <div class="row g-3">

                    <div class="col-md-6">
                        <div
                            class="card border-0 shadow-sm rounded-4 p-4 bg-white border-start border-4"
                            style="border-color: #db2777 !important;"
                        >
                            <span
                                class="badge bg-danger bg-opacity-10 text-custom-pink mb-2 w-auto align-self-start"
                            >
                                Now Serving
                            </span>

                            <h3 class="fw-bold text-dark mb-1">
                                Queue data not connected
                            </h3>

                            <p class="text-muted mb-2">
                                The queue system has not been implemented yet.
                            </p>

                            <small class="text-secondary">
                                No queue table exists in the current database.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div
                            class="card border-0 shadow-sm rounded-4 p-4 bg-white"
                        >
                            <span
                                class="badge bg-warning bg-opacity-10 text-warning mb-2 w-auto align-self-start"
                            >
                                Next in Line
                            </span>

                            <h3 class="fw-bold text-dark mb-1">
                                Not available
                            </h3>

                            <p class="text-muted mb-2">
                                Queue status will be connected later.
                            </p>

                            <small class="text-secondary">
                                No queue data is currently stored.
                            </small>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <div
        class="modal fade"
        id="addAppointmentModal"
        tabindex="-1"
        aria-labelledby="addAppointmentModalLabel"
        aria-hidden="true"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">

                <div class="modal-header border-bottom-0 pb-0">
                    <h5
                        class="modal-title fw-bold text-dark"
                        id="addAppointmentModalLabel"
                    >
                        Add New Appointment
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"
                    ></button>
                </div>

                <div class="modal-body">
                    <form
                        method="GET"
                        action="/SOMO/public/index.php"
                    >
                        <input
                            type="hidden"
                            name="action"
                            value="add-appointment"
                        >

                        <p class="text-muted small">
                            New appointments are currently created from the patient account.
                        </p>

                        <div
                            class="d-flex justify-content-end gap-2 mt-4"
                        >
                            <button
                                type="button"
                                class="btn btn-light btn-sm px-3"
                                data-bs-dismiss="modal"
                            >
                                Close
                            </button>

                            <a
                                href="/SOMO/public/index.php?action=add-appointment"
                                class="btn btn-custom-pink btn-sm px-3"
                            >
                                Open Appointment Page
                            </a>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
    ></script>

    <script src="/SOMO/public/js/main.js"></script>

</body>

</html>