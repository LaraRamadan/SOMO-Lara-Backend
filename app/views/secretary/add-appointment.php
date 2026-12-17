<?php

$patientsData = [];

if (
    isset($patients) &&
    is_array($patients)
) {
    $patientsData = $patients;
}

$doctorsData = [];

if (
    isset($doctors) &&
    is_array($doctors)
) {
    $doctorsData = $doctors;
}

function escapeSecretaryAppointmentValue(
    mixed $value
): string {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add New Appointment</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css"
        rel="stylesheet"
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

    <div class="container py-5">

        <div class="row justify-content-center">

            <div class="col-lg-7 col-md-9">

                <div class="card border-0 shadow-sm rounded-4">

                    <div class="card-body p-4 p-md-5">

                        <div class="text-center mb-4">

                            <div
                                class="bg-light text-custom-pink rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 64px; height: 64px;"
                            >
                                <i class="bi bi-calendar-plus fs-3"></i>
                            </div>

                            <h2 class="fw-bold text-dark mb-2">
                                Add New Appointment
                            </h2>

                            <p class="text-muted mb-0">
                                Create an appointment for a registered patient.
                            </p>

                        </div>

                        <form
                            method="POST"
                            action="/SOMO/public/index.php?action=secretary-save-appointment"
                        >

                            <div class="mb-3">

                                <label
                                    for="patient_id"
                                    class="form-label fw-semibold"
                                >
                                    Patient
                                </label>

                                <select
                                    id="patient_id"
                                    name="patient_id"
                                    class="form-select"
                                    required
                                >
                                    <option value="">
                                        Select a patient
                                    </option>

                                    <?php if (empty($patientsData)): ?>

                                        <option
                                            value=""
                                            disabled
                                        >
                                            No registered patients found
                                        </option>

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
                                                    ''
                                                )
                                            );

                                            $patientEmail = trim(
                                                (string) (
                                                    $patient['email'] ?? ''
                                                )
                                            );
                                            ?>

                                            <?php if ($patientId > 0): ?>

                                                <option
                                                    value="<?= $patientId; ?>"
                                                >
                                                    <?= escapeSecretaryAppointmentValue(
                                                        $patientName
                                                    ); ?>

                                                    <?php if ($patientEmail !== ''): ?>

                                                        -
                                                        <?= escapeSecretaryAppointmentValue(
                                                            $patientEmail
                                                        ); ?>

                                                    <?php endif; ?>
                                                </option>

                                            <?php endif; ?>

                                        <?php endforeach; ?>

                                    <?php endif; ?>
                                </select>

                            </div>

                            <div class="mb-3">

                                <label
                                    for="doctor_id"
                                    class="form-label fw-semibold"
                                >
                                    Doctor
                                </label>

                                <select
                                    id="doctor_id"
                                    name="doctor_id"
                                    class="form-select"
                                    required
                                >
                                    <option value="">
                                        Select a doctor
                                    </option>

                                    <?php if (empty($doctorsData)): ?>

                                        <option
                                            value=""
                                            disabled
                                        >
                                            No registered doctors found
                                        </option>

                                    <?php else: ?>

                                        <?php foreach ($doctorsData as $doctor): ?>

                                            <?php
                                            $doctorId = (int) (
                                                $doctor['user_id'] ?? 0
                                            );

                                            $doctorName = trim(
                                                (string) (
                                                    $doctor['full_name'] ??
                                                    $doctor['user_name'] ??
                                                    ''
                                                )
                                            );

                                            $doctorEmail = trim(
                                                (string) (
                                                    $doctor['email'] ?? ''
                                                )
                                            );
                                            ?>

                                            <?php if ($doctorId > 0): ?>

                                                <option
                                                    value="<?= $doctorId; ?>"
                                                >
                                                    <?= escapeSecretaryAppointmentValue(
                                                        $doctorName
                                                    ); ?>

                                                    <?php if ($doctorEmail !== ''): ?>

                                                        -
                                                        <?= escapeSecretaryAppointmentValue(
                                                            $doctorEmail
                                                        ); ?>

                                                    <?php endif; ?>
                                                </option>

                                            <?php endif; ?>

                                        <?php endforeach; ?>

                                    <?php endif; ?>
                                </select>

                            </div>

                            <div class="row">

                                <div class="col-md-6 mb-3">

                                    <label
                                        for="appointment_date"
                                        class="form-label fw-semibold"
                                    >
                                        Appointment Date
                                    </label>

                                    <input
                                        type="date"
                                        id="appointment_date"
                                        name="appointment_date"
                                        class="form-control"
                                        min="<?= date('Y-m-d'); ?>"
                                        required
                                    >

                                </div>

                                <div class="col-md-6 mb-3">

                                    <label
                                        for="time_slot"
                                        class="form-label fw-semibold"
                                    >
                                        Appointment Time
                                    </label>

                                    <input
                                        type="time"
                                        id="time_slot"
                                        name="time_slot"
                                        class="form-control"
                                        required
                                    >

                                </div>

                            </div>

                            <div
                                class="alert alert-info border-0 rounded-3 small"
                            >
                                <i class="bi bi-info-circle me-1"></i>
                                The appointment will be created with
                                <strong>Pending</strong> status and the
                                patient and doctor will receive notifications.
                            </div>

                            <div
                                class="d-flex justify-content-between align-items-center gap-2 mt-4"
                            >

                                <a
                                    href="/SOMO/public/index.php?action=secretary-appointments"
                                    class="btn btn-light rounded-pill px-4"
                                >
                                    <i class="bi bi-arrow-left me-1"></i>
                                    Back to Appointments
                                </a>

                                <button
                                    type="submit"
                                    class="btn btn-custom-pink rounded-pill px-4"
                                >
                                    <i class="bi bi-calendar-check me-1"></i>
                                    Create Appointment
                                </button>

                            </div>

                        </form>

                    </div>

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