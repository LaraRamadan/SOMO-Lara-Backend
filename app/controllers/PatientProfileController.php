<?php

require_once __DIR__ . '/../models/PatientProfile.php';
require_once __DIR__ . '/../models/VitalReading.php';
require_once __DIR__ . '/../models/ActivityLog.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/RiskIndicator.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../models/User.php';

class PatientProfileController
{
   public function showProfile(): void
{
    $userId = $this->getAuthenticatedUserId();

    if ($userId === null) {
        return;
    }

    $userModel = new User();
    $user = $userModel->findById($userId);

    $profileModel = new PatientProfile();
    $profile = $profileModel->findByUserId($userId);

    if (!$user) {
        echo 'User account was not found.';
        return;
    }

    if (!$profile) {
        header(
            'Location: /SOMO/public/index.php?action=health-profile'
        );
        exit;
    }

    require_once __DIR__ . '/../views/patient/profile.php';
}

    public function showForm(): void
    {
        $userId = $this->getAuthenticatedUserId();

        if ($userId === null) {
            return;
        }

        $profileModel = new PatientProfile();
        $profile = $profileModel->findByUserId($userId);

        require_once __DIR__ . '/../views/patient/health-profile.php';
    }

    public function save(): void
    {
        $userId = $this->getAuthenticatedUserId();

        if ($userId === null) {
            return;
        }

        $data = $this->validateProfileInput();

        if ($data === null) {
            return;
        }

        $profileModel = new PatientProfile();
        $existingProfile = $profileModel->findByUserId($userId);

        if ($existingProfile) {
            echo 'Your health profile already exists.';
            return;
        }

        $data['user_id'] = $userId;

        if ($profileModel->create($data)) {
            header('Location: /SOMO/public/index.php?action=profile');
            exit;
        }

        echo 'Failed to create health profile.';
    }

    public function edit(): void
    {
        $userId = $this->getAuthenticatedUserId();

        if ($userId === null) {
            return;
        }

        $profileModel = new PatientProfile();
        $profile = $profileModel->findByUserId($userId);

        if (!$profile) {
            header(
                'Location: /SOMO/public/index.php?action=health-profile'
            );
            exit;
        }

        require_once __DIR__ . '/../views/patient/edit-health-profile.php';
    }

    public function update(): void
    {
        $userId = $this->getAuthenticatedUserId();

        if ($userId === null) {
            return;
        }

        $data = $this->validateProfileInput();

        if ($data === null) {
            return;
        }

        $profileModel = new PatientProfile();

        if ($profileModel->update($userId, $data)) {
            header('Location: /SOMO/public/index.php?action=profile');
            exit;
        }

        echo 'Failed to update health profile.';
    }

    public function showVitalForm(): void
    {
        $this->getAuthenticatedUserId();

        require_once __DIR__ . '/../views/patient/add-vital.php';
    }

    public function saveVital(): void
    {
        $userId = $this->getAuthenticatedUserId();

        if ($userId === null) {
            return;
        }

        $data = $this->validateVitalInput();

        if ($data === null) {
            return;
        }

        $data['user_id'] = $userId;

        $vitalReadingModel = new VitalReading();

        if ($vitalReadingModel->create($data)) {
            header(
                'Location: /SOMO/public/index.php?action=vitals'
            );
            exit;
        }

        echo 'Failed to save vital reading.';
    }

    public function showVitals(): void
{
    $userId = $this->getAuthenticatedUserId();

    if ($userId === null) {
        return;
    }

    $vitalReadingModel = new VitalReading();
    $readings = $vitalReadingModel->findByUserId($userId);

    require_once __DIR__ . '/../views/patient/timeline.php';
}

public function showActivityForm(): void
{
    $this->getAuthenticatedUserId();

    require_once __DIR__ . '/../views/patient/add-activity.php';
}

public function saveActivity(): void
{
    $userId = $this->getAuthenticatedUserId();

    if ($userId === null) {
        return;
    }

    $data = $this->validateActivityInput();

    if ($data === null) {
        return;
    }

    $data['user_id'] = $userId;

    $activityModel = new ActivityLog();

    if ($activityModel->create($data)) {
        header(
            'Location: /SOMO/public/index.php?action=activities'
        );
        exit;
    }

    echo 'Failed to save activity log.';
}

public function showActivities(): void
{
    $userId = $this->getAuthenticatedUserId();

    if ($userId === null) {
        return;
    }

    $activityModel = new ActivityLog();
    $logs = $activityModel->findByUserId($userId);

    require_once __DIR__ . '/../views/patient/activities.php';
}

private function validateActivityInput(): ?array
{
    $recordedDate = trim($_POST['recorded_date'] ?? '');
    $sleepHours = trim($_POST['sleep_hours'] ?? '');
    $stepsCount = trim($_POST['steps_count'] ?? '');
    $activityMinutes = trim($_POST['activity_minutes'] ?? '');

    if (
        $recordedDate === '' &&
        $sleepHours === '' &&
        $stepsCount === '' &&
        $activityMinutes === ''
    ) {
        echo 'Enter at least one activity value.';
        return null;
    }

    if ($recordedDate === '') {
        $recordedDate = date('Y-m-d');
    }

    $date = DateTime::createFromFormat(
        'Y-m-d',
        $recordedDate
    );

    $dateErrors = DateTime::getLastErrors();

    if (
        !$date ||
        (
            $dateErrors !== false &&
            (
                $dateErrors['warning_count'] > 0 ||
                $dateErrors['error_count'] > 0
            )
        ) ||
        $date->format('Y-m-d') !== $recordedDate
    ) {
        echo 'Invalid activity date.';
        return null;
    }

    if ($sleepHours !== '' && !is_numeric($sleepHours)) {
        echo 'Sleep hours must be a number.';
        return null;
    }

    if ($stepsCount !== '' && !ctype_digit($stepsCount)) {
        echo 'Steps count must be a whole number.';
        return null;
    }

    if (
        $activityMinutes !== '' &&
        !ctype_digit($activityMinutes)
    ) {
        echo 'Activity minutes must be a whole number.';
        return null;
    }

    if (
        $sleepHours !== '' &&
        ((float) $sleepHours < 0 || (float) $sleepHours > 24)
    ) {
        echo 'Sleep hours must be between 0 and 24.';
        return null;
    }

    if (
        $stepsCount !== '' &&
        (int) $stepsCount > 200000
    ) {
        echo 'Steps count is invalid.';
        return null;
    }

    if (
        $activityMinutes !== '' &&
        (int) $activityMinutes > 1440
    ) {
        echo 'Activity minutes are invalid.';
        return null;
    }

    return [
        'recorded_date' => $recordedDate,

        'sleep_hours' => $sleepHours === ''
            ? null
            : (float) $sleepHours,

        'steps_count' => $stepsCount === ''
            ? null
            : (int) $stepsCount,

        'activity_minutes' => $activityMinutes === ''
            ? null
            : (int) $activityMinutes
    ];
}

    
    public function showAppointments(): void
{
    $userId = $this->getAuthenticatedUserId();

    if ($userId === null) {
        return;
    }

    $appointmentModel = new Appointment();
    $appointments = $appointmentModel->findByPatientId($userId);

    require_once __DIR__ . '/../views/patient/appointments.php';
}

public function showSecretaryAppointmentForm(): void
{
    $this->getAuthenticatedUserId();

    $userModel = new User();

    $patients = $userModel->findByRole('patient');
    $doctors = $userModel->findByRole('doctor');

    require_once __DIR__ . '/../views/secretary/add-appointment.php';
}

public function saveSecretaryAppointment(): void
{
    $this->getAuthenticatedUserId();

    $data = $this->validateSecretaryAppointmentInput();

    if ($data === null) {
        return;
    }

    $appointmentModel = new Appointment();
    $appointmentId = $appointmentModel->create($data);

    if ($appointmentId <= 0) {
        echo 'Failed to create appointment.';
        return;
    }

    $notificationModel = new Notification();

    $notificationModel->create([
        'user_id' => (int) $data['patient_id'],
        'appointment_id' => $appointmentId,
        'notification_type' => 'appointment_created_by_secretary',
        'title' => 'Appointment Created',
        'message' =>
            'An appointment has been created for you by the secretary.'
    ]);

    $notificationModel->create([
        'user_id' => (int) $data['doctor_id'],
        'appointment_id' => $appointmentId,
        'notification_type' => 'new_appointment_request',
        'title' => 'New Appointment Request',
        'message' =>
            'A new appointment has been created by the secretary.'
    ]);

    header(
        'Location: /SOMO/public/index.php?action=secretary-appointments'
    );

    exit;
}

private function validateSecretaryAppointmentInput(): ?array
{
    $patientId = trim($_POST['patient_id'] ?? '');
    $doctorId = trim($_POST['doctor_id'] ?? '');
    $appointmentDate = trim($_POST['appointment_date'] ?? '');
    $timeSlot = trim($_POST['time_slot'] ?? '');

    if (
        $patientId === '' ||
        $doctorId === '' ||
        $appointmentDate === '' ||
        $timeSlot === ''
    ) {
        echo 'Please fill in all appointment fields.';
        return null;
    }

    if (
        !ctype_digit($patientId) ||
        (int) $patientId <= 0
    ) {
        echo 'Invalid patient.';
        return null;
    }

    if (
        !ctype_digit($doctorId) ||
        (int) $doctorId <= 0
    ) {
        echo 'Invalid doctor.';
        return null;
    }

    $userModel = new User();

    $patient = $userModel->findById((int) $patientId);
    $doctor = $userModel->findById((int) $doctorId);

    if (
        !$patient ||
        ($patient['role'] ?? '') !== 'patient'
    ) {
        echo 'Selected user is not a valid patient.';
        return null;
    }

    if (
        !$doctor ||
        ($doctor['role'] ?? '') !== 'doctor'
    ) {
        echo 'Selected user is not a valid doctor.';
        return null;
    }

    $date = DateTime::createFromFormat(
        'Y-m-d',
        $appointmentDate
    );

    $dateErrors = DateTime::getLastErrors();

    if (
        !$date ||
        (
            $dateErrors !== false &&
            (
                $dateErrors['warning_count'] > 0 ||
                $dateErrors['error_count'] > 0
            )
        ) ||
        $date->format('Y-m-d') !== $appointmentDate
    ) {
        echo 'Invalid appointment date.';
        return null;
    }

    if ($date < new DateTime('today')) {
        echo 'Appointment date cannot be in the past.';
        return null;
    }

    $time = DateTime::createFromFormat(
        'H:i',
        $timeSlot
    );

    $timeErrors = DateTime::getLastErrors();

    if (
        !$time ||
        (
            $timeErrors !== false &&
            (
                $timeErrors['warning_count'] > 0 ||
                $timeErrors['error_count'] > 0
            )
        ) ||
        $time->format('H:i') !== $timeSlot
    ) {
        echo 'Invalid appointment time.';
        return null;
    }

    return [
        'patient_id' => (int) $patientId,
        'doctor_id' => (int) $doctorId,
        'appointment_date' => $appointmentDate,
        'time_slot' => $timeSlot,
        'status' => 'pending'
    ];
}

public function showAppointmentForm(): void
{
    $this->getAuthenticatedUserId();

    $userModel = new User();
    $doctors = $userModel->findByRole('doctor');

    require_once __DIR__ . '/../views/patient/add-appointment.php';
}

public function saveAppointment(): void
{
    $patientId = $this->getAuthenticatedUserId();

    if ($patientId === null) {
        return;
    }

    $data = $this->validateAppointmentInput();

    if ($data === null) {
        return;
    }

    $data['patient_id'] = $patientId;

    $appointmentModel = new Appointment();

    $appointmentId = $appointmentModel->create($data);

    if ($appointmentId <= 0) {
        echo 'Failed to create appointment.';
        return;
    }

    $notificationModel = new Notification();

    $patientNotificationData = [
        'user_id' => $patientId,
        'appointment_id' => $appointmentId,
        'notification_type' => 'appointment_created',
        'title' => 'Appointment request submitted',
        'message' =>
            'Your appointment request has been submitted successfully.'
    ];

    $notificationModel->create($patientNotificationData);

    $doctorNotificationData = [
        'user_id' => (int) $data['doctor_id'],
        'appointment_id' => $appointmentId,
        'notification_type' => 'new_appointment_request',
        'title' => 'New appointment request',
        'message' =>
            'You have received a new appointment request.'
    ];

    $notificationModel->create($doctorNotificationData);

    header(
        'Location: /SOMO/public/index.php?action=appointments'
    );

    exit;
}

private function validateAppointmentInput(): ?array
{
    $doctorId = trim($_POST['doctor_id'] ?? '');
    $appointmentDate = trim($_POST['appointment_date'] ?? '');
    $timeSlot = trim($_POST['time_slot'] ?? '');

    if (
        $doctorId === '' ||
        $appointmentDate === '' ||
        $timeSlot === ''
    ) {
        echo 'Please fill in all appointment fields.';
        return null;
    }

    if (!ctype_digit($doctorId) || (int) $doctorId <= 0) {
        echo 'Invalid doctor.';
        return null;
    }

    $date = DateTime::createFromFormat(
        'Y-m-d',
        $appointmentDate
    );

    $dateErrors = DateTime::getLastErrors();

    if (
        !$date ||
        (
            $dateErrors !== false &&
            (
                $dateErrors['warning_count'] > 0 ||
                $dateErrors['error_count'] > 0
            )
        ) ||
        $date->format('Y-m-d') !== $appointmentDate
    ) {
        echo 'Invalid appointment date.';
        return null;
    }

    $today = new DateTime('today');

    if ($date < $today) {
        echo 'Appointment date cannot be in the past.';
        return null;
    }

    $time = DateTime::createFromFormat(
        'H:i',
        $timeSlot
    );

    $timeErrors = DateTime::getLastErrors();

    if (
        !$time ||
        (
            $timeErrors !== false &&
            (
                $timeErrors['warning_count'] > 0 ||
                $timeErrors['error_count'] > 0
            )
        ) ||
        $time->format('H:i') !== $timeSlot
    ) {
        echo 'Invalid appointment time.';
        return null;
    }

    return [
        'doctor_id' => (int) $doctorId,
        'appointment_date' => $appointmentDate,
        'time_slot' => $timeSlot,
        'status' => 'pending'
    ];
}

    public function showDoctorAppointments(): void
{
    $doctorId = $this->getAuthenticatedUserId();

    if ($doctorId === null) {
        return;
    }

    $appointmentModel = new Appointment();
    $appointments = $appointmentModel->findByDoctorId($doctorId);

    require_once __DIR__ . '/../views/doctor/appointments.php';
}

public function updateAppointmentStatus(): void
{
    $doctorId = $this->getAuthenticatedUserId();

    if ($doctorId === null) {
        return;
    }

    $appointmentId = trim($_POST['appointment_id'] ?? '');
    $status = trim($_POST['status'] ?? '');

    if (
        $appointmentId === '' ||
        !ctype_digit($appointmentId)
    ) {
        echo 'Invalid appointment.';
        return;
    }

    $allowedStatuses = [
        'approved',
        'rejected',
        'completed',
        'canceled'
    ];

    if (!in_array($status, $allowedStatuses, true)) {
        echo 'Invalid appointment status.';
        return;
    }

    $appointmentModel = new Appointment();
    $doctorAppointments = $appointmentModel->findByDoctorId($doctorId);

    $ownsAppointment = false;

    foreach ($doctorAppointments as $appointment) {
        if (
            (int) $appointment['appointment_id'] ===
            (int) $appointmentId
        ) {
            $ownsAppointment = true;
            break;
        }
    }

    if (!$ownsAppointment) {
        http_response_code(403);
        exit('You are not allowed to update this appointment.');
    }

    if (
    $appointmentModel->updateStatus(
        (int) $appointmentId,
        $status
    )
) {
    $this->createAppointmentStatusNotification(
        (int) $appointmentId,
        $status
    );

    header(
        'Location: /SOMO/public/index.php?action=doctor-appointments'
    );
    exit;
}

    echo 'Failed to update appointment status.';
}

public function showAllAppointments(): void
{
    $userId = $this->getAuthenticatedUserId();

    if ($userId === null) {
        return;
    }

    $appointmentModel = new Appointment();
    $appointments = $appointmentModel->findAll();

    $userModel = new User();
    $patients = $userModel->findByRole('patient');

    $notificationModel = new Notification();

    $notifications = $notificationModel
        ->findByUserId($userId);

    $unreadNotifications = $notificationModel
        ->countUnreadByUserId($userId);

    require_once __DIR__ . '/../views/secretary/appointments.php';
}

public function updateAppointmentStatusBySecretary(): void
{
    $this->getAuthenticatedUserId();

    $appointmentId = trim($_POST['appointment_id'] ?? '');
    $status = trim($_POST['status'] ?? '');

    if (
        $appointmentId === '' ||
        !ctype_digit($appointmentId)
    ) {
        echo 'Invalid appointment.';
        return;
    }

    $allowedStatuses = [
        'approved',
        'rejected',
        'completed',
        'canceled'
    ];

    if (!in_array($status, $allowedStatuses, true)) {
        echo 'Invalid appointment status.';
        return;
    }

    $appointmentModel = new Appointment();

    if (
    $appointmentModel->updateStatus(
        (int) $appointmentId,
        $status
    )
) {
    $this->createAppointmentStatusNotification(
        (int) $appointmentId,
        $status
    );

    header(
        'Location: /SOMO/public/index.php?action=secretary-appointments'
    );
    exit;
}

    echo 'Failed to update appointment status.';
}

private function createAppointmentStatusNotification(
    int $appointmentId,
    string $status
): void {
    $appointmentModel = new Appointment();
    $appointment = $appointmentModel->findById($appointmentId);

    if (!$appointment) {
        error_log(
            'Notification skipped: appointment not found.'
        ); 

        return;
    }

    $statusMessages = [
        'approved' => [
            'title' => 'Appointment Approved',
            'message' => 'Your appointment has been approved.'
        ],
        'rejected' => [
            'title' => 'Appointment Rejected',
            'message' => 'Your appointment has been rejected.'
        ],
        'completed' => [
            'title' => 'Appointment Completed',
            'message' => 'Your appointment has been marked as completed.'
        ],
        'canceled' => [
            'title' => 'Appointment Canceled',
            'message' => 'Your appointment has been canceled.'
        ]
    ];

    if (!isset($statusMessages[$status])) {
        return;
    }

    $notificationModel = new Notification();

    $notificationModel->create([
        'user_id' => (int) $appointment['patient_id'],
        'appointment_id' => $appointmentId,
        'notification_type' => 'appointment_status',
        'title' => $statusMessages[$status]['title'],
        'message' => $statusMessages[$status]['message']
    ]);
}


    public function showNotifications(): void
{
    $userId = $this->getAuthenticatedUserId();

    if ($userId === null) {
        return;
    }

    $notificationModel = new Notification();
    $notifications = $notificationModel->findByUserId($userId);
    $unreadCount = $notificationModel->countUnreadByUserId($userId);

    require_once __DIR__ . '/../views/patient/notifications.php';
}

public function markNotificationAsRead(): void
{
    $userId = $this->getAuthenticatedUserId();

    if ($userId === null) {
        return;
    }

    $notificationId = trim(
        $_POST['notification_id'] ?? ''
    );

    if (
        $notificationId === '' ||
        !ctype_digit($notificationId)
    ) {
        echo 'Invalid notification.';
        return;
    }

    $notificationModel = new Notification();

    if (
        $notificationModel->markAsRead(
            (int) $notificationId,
            $userId
        )
    ) {
        header(
            'Location: /SOMO/public/index.php?action=notifications'
        );
        exit;
    }

    echo 'Failed to mark notification as read.';
}

    public function showDoctorPatients(): void
{
    $doctorId = $this->getAuthenticatedUserId();

    if ($doctorId === null) {
        return;
    }

    $appointmentModel = new Appointment();
    $patients = $appointmentModel->findPatientsByDoctorId($doctorId);

    require_once __DIR__ . '/../views/doctor/patients.php';
}


    public function showDoctorPatientProfile(): void
{
    $doctorId = $this->getAuthenticatedUserId();

    if ($doctorId === null) {
        return;
    }

    $patientId = trim($_GET['patient_id'] ?? '');

    if (
        $patientId === '' ||
        !ctype_digit($patientId) ||
        (int) $patientId <= 0
    ) {
        http_response_code(400);
        exit('Invalid patient.');
    }

    $patientId = (int) $patientId;

    $appointmentModel = new Appointment();

    if (
        !$appointmentModel->doctorHasPatient(
            $doctorId,
            $patientId
        )
    ) {
        http_response_code(403);
        exit('You are not allowed to view this patient.');
    }

    $profileModel = new PatientProfile();
    $profile = $profileModel->findByUserId($patientId);

    if (!$profile) {
        http_response_code(404);
        exit('Patient profile not found.');
    }

    $vitalReadingModel = new VitalReading();
    $readings = $vitalReadingModel->findByUserId($patientId);

    require_once __DIR__ . '/../views/doctor/patient-profile.php';
}

    public function showDoctorDashboard(): void
{
    $doctorId = $this->getAuthenticatedUserId();

    if ($doctorId === null) {
        return;
    }

    $doctorName = (string) Session::get('full_name');

    $appointmentModel = new Appointment();

    $appointments = $appointmentModel->findByDoctorId($doctorId);
    $patients = $appointmentModel->findPatientsByDoctorId($doctorId);

    require_once __DIR__ . '/../views/doctor/dashboard.php';
}
    public function showPatientDashboard(): void
{
    $userId = $this->getAuthenticatedUserId();

    if ($userId === null) {
        return;
    }

    $profileModel = new PatientProfile();
    $profile = $profileModel->findByUserId($userId);

    $vitalReadingModel = new VitalReading();
    $readings = $vitalReadingModel->findByUserId($userId);
    $latestReading = $readings[0] ?? null;

    $activityLogModel = new ActivityLog();
    $activityLogs = $activityLogModel->findByUserId($userId);
    $latestActivity = $activityLogs[0] ?? null;

    $riskIndicatorModel = new RiskIndicator();
    $latestRisk = $riskIndicatorModel->findLatestByUserId($userId);

    $appointmentModel = new Appointment();
    $appointments = $appointmentModel->findByPatientId($userId);

    $notificationModel = new Notification();
    $notifications = $notificationModel->findByUserId($userId);
    $unreadNotifications = $notificationModel
        ->countUnreadByUserId($userId);

    $patientName = (string) Session::get('full_name');

    require_once __DIR__ . '/../views/patient/dashboard.php';
}

    private function getAuthenticatedUserId(): ?int
    {
        Session::start();

        $userId = Session::get('user_id');

        if (!$userId) {
            header(
                'Location: /SOMO/public/index.php?action=login'
            );
            exit;
        }

        return (int) $userId;
    }

    private function validateProfileInput(): ?array
    {
        $dateOfBirth = trim($_POST['date_of_birth'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $height = trim($_POST['height'] ?? '');
        $weight = trim($_POST['weight'] ?? '');
        $allergies = trim($_POST['allergies'] ?? '');
        $chronicDiseases = trim($_POST['chronic_diseases'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $isSeniorMode = isset($_POST['is_senior_mode']) ? 1 : 0;

        if (
            $dateOfBirth === '' ||
            $gender === '' ||
            $height === '' ||
            $weight === ''
        ) {
            echo 'Please fill in all required health information.';
            return null;
        }

        if (!in_array($gender, ['male', 'female'], true)) {
            echo 'Invalid gender value.';
            return null;
        }

        if (
            !is_numeric($height) ||
            !is_numeric($weight) ||
            (float) $height <= 0 ||
            (float) $weight <= 0
        ) {
            echo 'Height and weight must be positive numbers.';
            return null;
        }

        $birthDate = DateTime::createFromFormat(
            'Y-m-d',
            $dateOfBirth
        );

        $dateErrors = DateTime::getLastErrors();

        if (
            !$birthDate ||
            (
                $dateErrors !== false &&
                (
                    $dateErrors['warning_count'] > 0 ||
                    $dateErrors['error_count'] > 0
                )
            ) ||
            $birthDate->format('Y-m-d') !== $dateOfBirth
        ) {
            echo 'Invalid date of birth.';
            return null;
        }

        if ($birthDate > new DateTime()) {
            echo 'Date of birth cannot be in the future.';
            return null;
        }

        return [
            'date_of_birth' => $dateOfBirth,
            'gender' => $gender,
            'height' => (float) $height,
            'weight' => (float) $weight,
            'allergies' => $allergies,
            'chronic_diseases' => $chronicDiseases,
            'is_senior_mode' => $isSeniorMode,
            'address' => $address
        ];
    }

    private function validateVitalInput(): ?array
    {
        $systolic = trim($_POST['blood_pressure_systolic'] ?? '');
        $diastolic = trim($_POST['blood_pressure_diastolic'] ?? '');
        $bloodSugar = trim($_POST['blood_sugar'] ?? '');
        $heartRate = trim($_POST['heart_rate'] ?? '');
        $weight = trim($_POST['weight'] ?? '');
        $measuredAt = trim($_POST['measured_at'] ?? '');

        if (
            $systolic === '' &&
            $diastolic === '' &&
            $bloodSugar === '' &&
            $heartRate === '' &&
            $weight === ''
        ) {
            echo 'Enter at least one vital reading.';
            return null;
        }

        if ($systolic !== '' && !ctype_digit($systolic)) {
            echo 'Systolic blood pressure must be a whole number.';
            return null;
        }

        if ($diastolic !== '' && !ctype_digit($diastolic)) {
            echo 'Diastolic blood pressure must be a whole number.';
            return null;
        }

        if ($bloodSugar !== '' && !is_numeric($bloodSugar)) {
            echo 'Blood sugar must be a number.';
            return null;
        }

        if ($heartRate !== '' && !ctype_digit($heartRate)) {
            echo 'Heart rate must be a whole number.';
            return null;
        }

        if ($weight !== '' && !is_numeric($weight)) {
            echo 'Weight must be a number.';
            return null;
        }

        if ($systolic !== '' && ((int) $systolic < 40 || (int) $systolic > 300)) {
            echo 'Invalid systolic blood pressure value.';
            return null;
        }

        if ($diastolic !== '' && ((int) $diastolic < 20 || (int) $diastolic > 200)) {
            echo 'Invalid diastolic blood pressure value.';
            return null;
        }

        if ($bloodSugar !== '' && ((float) $bloodSugar < 1 || (float) $bloodSugar > 1000)) {
            echo 'Invalid blood sugar value.';
            return null;
        }

        if ($heartRate !== '' && ((int) $heartRate < 20 || (int) $heartRate > 250)) {
            echo 'Invalid heart rate value.';
            return null;
        }

        if ($weight !== '' && ((float) $weight <= 0 || (float) $weight > 500)) {
            echo 'Invalid weight value.';
            return null;
        }

        if ($measuredAt === '') {
            $measuredAt = date('Y-m-d H:i:s');
        } else {
            $date = DateTime::createFromFormat(
                'Y-m-d\TH:i',
                $measuredAt
            );

            if (!$date) {
                echo 'Invalid measurement date.';
                return null;
            }

            $measuredAt = $date->format('Y-m-d H:i:s');
        }

        return [
            'blood_pressure_systolic' => $systolic === ''
                ? null
                : (int) $systolic,

            'blood_pressure_diastolic' => $diastolic === ''
                ? null
                : (int) $diastolic,

            'blood_sugar' => $bloodSugar === ''
                ? null
                : (float) $bloodSugar,

            'heart_rate' => $heartRate === ''
                ? null
                : (int) $heartRate,

            'weight' => $weight === ''
                ? null
                : (float) $weight,

            'measured_at' => $measuredAt
        ];
    }
}