<?php

require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/core/Session.php';
require_once __DIR__ . '/../app/controllers/PatientProfileController.php';

$action = $_GET['action'] ?? 'home';

$authController = new AuthController();
$patientProfileController = new PatientProfileController();

if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $authController->showRegister();
    exit;
}

if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $authController->register();
    exit;
}

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $authController->showLogin();
    exit;
}

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $authController->login();
    exit;
}
if (
    $action === 'logout' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    $authController->logout();
    exit;
}

if (
    $action === 'health-profile' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::handle();

    $patientProfileController->save();
    exit;
}


if (
    $action === 'profile' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::handle();

    $patientProfileController->showProfile();
    exit;
}

if (
    $action === 'edit-health-profile' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::handle();

    $patientProfileController->edit();
    exit;
}

if (
    $action === 'update-health-profile' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::handle();

    $patientProfileController->update();
    exit;
}
if (
    $action === 'health-profile' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->showForm();
    exit;
}

if (
    $action === 'health-profile' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->save();
    exit;
}

if (
    $action === 'profile' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->showProfile();
    exit;
}

if (
    $action === 'edit-health-profile' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->edit();
    exit;
}

if (
    $action === 'update-health-profile' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->update();
    exit;
}

if (
    $action === 'add-vital' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->showVitalForm();
    exit;
}

if (
    $action === 'add-vital' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->saveVital();
    exit;
}

if (
    $action === 'vitals' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->showVitals();
    exit;
}

if (
    $action === 'add-activity' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->showActivityForm();
    exit;
}

if (
    $action === 'add-activity' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->saveActivity();
    exit;
}

if (
    $action === 'activities' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->showActivities();
    exit;
}


if (
    $action === 'appointments' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->showAppointments();
    exit;
}

if (
    $action === 'add-appointment' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->showAppointmentForm();
    exit;
}
if (
    $action === 'secretary-add-appointment' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole(
        'secretary',
        'admin'
    );

    $patientProfileController
        ->showSecretaryAppointmentForm();

    exit;
}

if (
    $action === 'add-appointment' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->saveAppointment();
    exit;
}

if (
    $action === 'secretary-save-appointment' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::requireRole(
        'secretary',
        'admin'
    );

    $patientProfileController
        ->saveSecretaryAppointment();

    exit;
}

if (
    $action === 'doctor-appointments' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('doctor');

    $patientProfileController->showDoctorAppointments();
    exit;
}

if (
    $action === 'update-appointment-status' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::requireRole('doctor');

    $patientProfileController->updateAppointmentStatus();
    exit;
}
if (
    $action === 'secretary-appointments' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('secretary', 'admin');

    $patientProfileController->showAllAppointments();
    exit;
}

if (
    $action === 'secretary-update-appointment-status' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::requireRole('secretary', 'admin');

    $patientProfileController->updateAppointmentStatusBySecretary();
    exit;
}

if (
    $action === 'notifications' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole(
        'patient',
        'doctor',
        'secretary',
        'admin'
    );

    $patientProfileController->showNotifications();
    exit;
}

if (
    $action === 'mark-notification-read' &&
    $_SERVER['REQUEST_METHOD'] === 'POST'
) {
    AuthMiddleware::requireRole(
        'patient',
        'doctor',
        'secretary',
        'admin'
    );

    $patientProfileController->markNotificationAsRead();
    exit;
}

if (
    $action === 'doctor-patients' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('doctor');

    $patientProfileController->showDoctorPatients();
    exit;
}

if (
    $action === 'doctor-patient-profile' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('doctor');

    $patientProfileController->showDoctorPatientProfile();
    exit;
}

if (
    $action === 'doctor-dashboard' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('doctor');

    $patientProfileController->showDoctorDashboard();
    exit;
}

if (
    $action === 'dashboard' &&
    $_SERVER['REQUEST_METHOD'] === 'GET'
) {
    AuthMiddleware::requireRole('patient');

    $patientProfileController->showPatientDashboard();
    exit;
}

header('Location: /SOMO/public/index.php?action=login');
exit;
?>