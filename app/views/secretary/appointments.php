<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secretary Dashboard - Somo, Cura</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Google Font Cairo -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/SOMO/public/css/style.css">
</head>

<body class="secretary-dashboard-page">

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
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar / القائمة الجانبية -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse p-3">
                <div class="d-flex align-items-center mb-4 px-2">
                    <i class="bi bi-heart-pulse-fill text-custom-pink fs-4 me-2"></i>
                    <span class="fw-bold fs-5 text-dark">Somo, Cura</span>
                </div>
                <div class="text-muted small px-2 mb-3">RECEPTION PORTAL</div>

                <ul class="nav flex-column gap-2 px-3">
                    <li class="nav-item">
                        <a class="nav-link active-nav rounded-3 px-3 py-2 d-flex align-items-center gap-2" href="#"
                            data-tab="dashboard">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary rounded-3 px-3 py-2 d-flex align-items-center gap-2" href="#"
                            data-tab="appointments">
                            <i class="bi bi-calendar-check"></i> Appointments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary rounded-3 px-3 py-2 d-flex align-items-center gap-2" href="#"
                            data-tab="patients">
                            <i class="bi bi-people"></i> Patients List
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-secondary rounded-3 px-3 py-2 d-flex align-items-center gap-2" href="#"
                            data-tab="queue">
                            <i class="bi bi-clock"></i> Queue Status
                        </a>
                    </li>
                </ul>

                <hr class="my-4 text-muted">

                <div class="px-2">
                    <a href="http://localhost/SOMO/public/index.php?action=logout">Logout</a>
                </div>
            </div>

            <!-- Main Content / المحتوى الرئيسي -->
            <div id="section-dashboard" class="tab-section col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <!-- Navbar Header -->
                <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
                    <div>
                        <h4 class="fw-bold text-dark mb-0">Reception Dashboard</h4>
                        <p class="text-muted small mb-0">Welcome back, Sarah (Receptionist)</p>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <!-- زر الإشعارات مع القائمة المنسدلة -->
                        <div class="dropdown">
                            <button class="btn btn-light border rounded-circle position-relative hide-arrow"
                                type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                                style="width: 40px; height: 40px;">
                                <i class="bi bi-bell text-secondary"></i>
                                <span
                                    class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"></span>
                            </button>

                            <!-- قائمة الإشعارات المنسدلة -->
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-2 rounded-4 mt-2"
                                aria-labelledby="notificationDropdown" style="width: 300px;">
                                <li>
                                    <h6 class="dropdown-header fw-bold text-dark px-2">Notifications</h6>
                                </li>
                                <li>
                                    <hr class="dropdown-divider my-1">
                                </li>
                                <li>
                                    <a class="dropdown-item rounded-3 p-2 mb-1 text-wrap" href="#">
                                        <div class="small fw-semibold text-dark">New Appointment Booked</div>
                                        <div class="text-muted" style="font-size: 11px;">Ahmad Ali booked for 09:30 AM
                                        </div>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item rounded-3 p-2 text-wrap" href="#">
                                        <div class="small fw-semibold text-dark">Patient Checked-In</div>
                                        <div class="text-muted" style="font-size: 11px;">Layla Hassan arrived at clinic
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <button type="button" class="btn btn-custom-pink btn-sm rounded-pill px-3"
                            data-bs-toggle="modal" data-bs-target="#addAppointmentModal">
                            <i class="bi bi-plus-lg me-1"></i> New Appointment
                        </button>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card p-3 bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Today's Total Appointments</p>
                                    <h3 class="fw-bold mb-0 text-dark">28</h3>
                                </div>
                                <div class="p-3 rounded-circle bg-light text-custom-pink fs-4">
                                    <i class="bi bi-calendar-event"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card p-3 bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Waiting in Clinic</p>
                                    <h3 class="fw-bold mb-0 text-warning">5</h3>
                                </div>
                                <div class="p-3 rounded-circle bg-light text-warning fs-4">
                                    <i class="bi bi-hourglass-split"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card p-3 bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="text-muted small mb-1">Completed Visits</p>
                                    <h3 class="fw-bold mb-0 text-success">14</h3>
                                </div>
                                <div class="p-3 rounded-circle bg-light text-success fs-4">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Appointments Table -->
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3 px-2">
                        <h5 class="fw-bold text-dark mb-0">Today's Appointments Queue</h5>
                        <!-- خانة البحث -->
                        <input type="text" id="patientSearchInput" class="form-control form-control-sm w-25"
                            placeholder="Search patient...">
                    </div>

                    <div class="table-responsive">
                        <!-- جدول المواعيد -->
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
                                <tr>
                                    <td class="fw-semibold">Ahmad Ali</td>
                                    <td>09:30 AM</td>
                                    <td>Dr. Rami (Cardiology)</td>
                                    <td><span
                                            class="badge bg-success bg-opacity-10 text-success px-2 py-1 status-badge">Completed</span>
                                    </td>
                                    <td>
                                        <div class="dropdown">
                                            <button
                                                class="btn btn-sm btn-light text-secondary dropdown-toggle hide-arrow"
                                                type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                                style="width: 32px; height: 32px;">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 py-1"
                                                style="min-width: 150px;">
                                                <li><a class="dropdown-item small py-2 view-details-btn" href="#"><i
                                                            class="bi bi-eye me-2 text-muted"></i>View Details</a></li>
                                                <li>
                                                    <hr class="dropdown-divider my-0">
                                                </li>
                                                <li><a class="dropdown-item small py-2 text-danger cancel-btn"
                                                        href="#"><i class="bi bi-x-circle me-2"></i>Cancel
                                                        Appointment</a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Layla Hassan</td>
                                    <td>10:15 AM</td>
                                    <td>Dr. Sarah (Pediatrics)</td>
                                    <td><span
                                            class="badge bg-warning bg-opacity-10 text-warning px-2 py-1 status-badge">Waiting</span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-custom-pink py-0 px-2 checkin-btn"
                                            style="font-size: 12px;">Check In</button>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-semibold">Omar Khaled</td>
                                    <td>11:00 AM</td>
                                    <td>Dr. Rami (Cardiology)</td>
                                    <td><span
                                            class="badge bg-secondary bg-opacity-10 text-secondary px-2 py-1 status-badge">Scheduled</span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-custom-pink py-0 px-2 checkin-btn"
                                            style="font-size: 12px;">Check In</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- 1. قسم المواعيد (Appointments) -->
            <div id="section-appointments" class="tab-section col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 d-none">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-calendar-check text-custom-pink me-2"></i>All
                            Scheduled Appointments</h5>
                        <input type="date" class="form-control form-control-sm w-auto">
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>Patient Name</th>
                                    <th>Date & Time</th>
                                    <th>Department / Doctor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                           <tbody>
    <?php
    $appointments = (
        isset($appointments) &&
        is_array($appointments)
    )
        ? $appointments
        : [];
    ?>

    <?php if (count($appointments) === 0): ?>

        <tr>
            <td colspan="4"
                class="text-center text-muted py-4">

                لا توجد مواعيد مسجلة حاليًا.
            </td>
        </tr>

    <?php else: ?>

        <?php foreach ($appointments as $appointment): ?>

            <?php
            $patientName = trim(
                (string) (
                    $appointment['patient_name'] ??
                    'غير معروف'
                )
            );

            $doctorName = trim(
                (string) (
                    $appointment['doctor_name'] ??
                    'غير معروف'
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
                    'bg-success bg-opacity-10 text-success',
                'canceled' =>
                    'bg-secondary bg-opacity-10 text-secondary'
            ];

            $statusLabel = $statusLabels[$status] ?? $status;

            $statusClass = $statusClasses[$status]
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
                    <span class="badge <?= $statusClass ?> px-2 py-1">
                        <?= htmlspecialchars(
                            $statusLabel,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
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

            <!-- 2. قسم قائمة المرضى (Patients List) -->
            <div id="section-patients" class="tab-section col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 d-none">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-people text-custom-pink me-2"></i>Registered
                            Patients Directory</h5>
                        <input type="text" class="form-control form-control-sm w-25" placeholder="Search patient...">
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
                                <tr>
                                    <td class="text-muted">#P-101</td>
                                    <td class="fw-semibold">Ahmad Ali</td>
                                    <td>079-555-1234</td>
                                    <td>16/11/2026</td>
                                    <td>Cardiology</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">#P-102</td>
                                    <td class="fw-semibold">Sara Mahmoud</td>
                                    <td>078-444-9876</td>
                                    <td>16/11/2026</td>
                                    <td>Diabetes</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">#P-103</td>
                                    <td class="fw-semibold">Laila Hassan</td>
                                    <td>077-333-4567</td>
                                    <td>12/11/2026</td>
                                    <td>Blood Pressure</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 3. قسم حالة الطابور (Queue Status) -->
            <div id="section-queue" class="tab-section col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 d-none">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white border-start border-4"
                            style="border-color: #db2777 !important;">
                            <span
                                class="badge bg-danger bg-opacity-10 text-custom-pink mb-2 w-auto align-self-start">Now
                                Serving</span>
                            <h3 class="fw-bold text-dark mb-1">Ticket #A-04</h3>
                            <p class="text-muted mb-2">Patient: <strong>Sara Mahmoud</strong></p>
                            <small class="text-secondary"><i class="bi bi-person-badge me-1"></i>Clinic: Dr. Sara
                                (Endocrinology & Diabetes)</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                            <span class="badge bg-warning bg-opacity-10 text-warning mb-2 w-auto align-self-start">Next
                                in Line</span>
                            <h3 class="fw-bold text-dark mb-1">Ticket #A-05</h3>
                            <p class="text-muted mb-2">Patient: <strong>Khaled Yousef</strong></p>
                            <small class="text-secondary"><i class="bi bi-clock me-1"></i>Estimated Wait: ~10
                                mins</small>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Modal إضافة موعد جديد -->
    <div class="modal fade" id="addAppointmentModal" tabindex="-1" aria-labelledby="addAppointmentModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="addAppointmentModalLabel">Add New Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Patient Name</label>
                            <input type="text" class="form-control" placeholder="Enter patient name">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Appointment Time</label>
                            <input type="time" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Doctor</label>
                            <select class="form-select">
                                <option selected>Dr. Rami (Cardiology)</option>
                                <option>Dr. Sarah (Pediatrics)</option>
                            </select>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <button type="button" class="btn btn-light btn-sm px-3"
                                data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-custom-pink btn-sm px-3">Save Appointment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal عرض تفاصيل المريض -->
    <div class="modal fade" id="patientDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4 p-3">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark">Patient Appointment Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><strong>Patient Name:</strong> <span id="modalPatientName"
                            class="text-secondary">--</span></div>
                    <div class="mb-2"><strong>Time:</strong> <span id="modalPatientTime"
                            class="text-secondary">--</span></div>
                    <div class="mb-2"><strong>Doctor:</strong> <span id="modalPatientDoctor"
                            class="text-secondary">--</span></div>
                    <div class="mb-2 d-flex align-items-center gap-2">
                        <strong>Status:</strong>
                        <span id="modalPatientStatus" class="badge px-3 py-2" style="font-size: 13px;">--</span>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary btn-sm px-3 rounded-pill"
                        data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/SOMO/public/js/main.js"></script>
</body>

</html>
