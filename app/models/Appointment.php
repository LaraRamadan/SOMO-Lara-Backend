<?php

require_once __DIR__ . '/../../config/database.php';

class Appointment
{
    private mysqli $conn;

    public function __construct()
    {
        global $conn;

        $this->conn = $conn;
    }

public function create(array $data): int
{
    $sql = "
        INSERT INTO appointments
        (
            patient_id,
            doctor_id,
            appointment_date,
            time_slot,
            status
        )
        VALUES (?, ?, ?, ?, ?)
    ";

    $stmt = mysqli_prepare($this->conn, $sql);

    if (!$stmt) {
        error_log(
            'Appointment create prepare failed: ' .
            mysqli_error($this->conn)
        );

        return 0;
    }

    $patientId = (int) $data['patient_id'];
    $doctorId = (int) $data['doctor_id'];
    $appointmentDate = (string) $data['appointment_date'];
    $timeSlot = (string) $data['time_slot'];
    $status = (string) ($data['status'] ?? 'pending');

    mysqli_stmt_bind_param(
        $stmt,
        'iisss',
        $patientId,
        $doctorId,
        $appointmentDate,
        $timeSlot,
        $status
    );

    $success = mysqli_stmt_execute($stmt);

    if (!$success) {
        error_log(
            'Appointment create execute failed: ' .
            mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        return 0;
    }

    $appointmentId = (int) mysqli_insert_id($this->conn);

    mysqli_stmt_close($stmt);

    return $appointmentId;
}
    public function findByPatientId(int $patientId): array
    {
        $sql = "
            SELECT
                a.appointment_id,
                a.patient_id,
                a.doctor_id,
                a.appointment_date,
                a.time_slot,
                a.status,
                a.created_at,
                patient.full_name AS patient_name,
                doctor.full_name AS doctor_name
            FROM appointments AS a
            INNER JOIN users AS patient
                ON patient.user_id = a.patient_id
            INNER JOIN users AS doctor
                ON doctor.user_id = a.doctor_id
            WHERE a.patient_id = ?
            ORDER BY a.appointment_date DESC, a.time_slot DESC
        ";

        return $this->findMany($sql, $patientId);
    }

    public function findByDoctorId(int $doctorId): array
    {
        $sql = "
            SELECT
                a.appointment_id,
                a.patient_id,
                a.doctor_id,
                a.appointment_date,
                a.time_slot,
                a.status,
                a.created_at,
                patient.full_name AS patient_name,
                doctor.full_name AS doctor_name
            FROM appointments AS a
            INNER JOIN users AS patient
                ON patient.user_id = a.patient_id
            INNER JOIN users AS doctor
                ON doctor.user_id = a.doctor_id
            WHERE a.doctor_id = ?
            ORDER BY a.appointment_date ASC, a.time_slot ASC
        ";

        return $this->findMany($sql, $doctorId);
    }

    public function findAll(): array
    {
        $sql = "
            SELECT
                a.appointment_id,
                a.patient_id,
                a.doctor_id,
                a.appointment_date,
                a.time_slot,
                a.status,
                a.created_at,
                patient.full_name AS patient_name,
                doctor.full_name AS doctor_name
            FROM appointments AS a
            INNER JOIN users AS patient
                ON patient.user_id = a.patient_id
            INNER JOIN users AS doctor
                ON doctor.user_id = a.doctor_id
            ORDER BY a.appointment_date ASC, a.time_slot ASC
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'Appointment findAll prepare failed: ' .
                mysqli_error($this->conn)
            );

            return [];
        }

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'Appointment findAll execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'Appointment findAll result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $appointments = mysqli_fetch_all($result, MYSQLI_ASSOC);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $appointments;
    }


    public function findById(int $appointmentId): ?array
{
    $sql = "
        SELECT
            appointment_id,
            patient_id,
            doctor_id,
            appointment_date,
            time_slot,
            status,
            created_at
        FROM appointments
        WHERE appointment_id = ?
        LIMIT 1
    ";

    $stmt = mysqli_prepare($this->conn, $sql);

    if (!$stmt) {
        error_log(
            'Appointment findById prepare failed: ' .
            mysqli_error($this->conn)
        );

        return null;
    }

    mysqli_stmt_bind_param(
        $stmt,
        'i',
        $appointmentId
    );

    if (!mysqli_stmt_execute($stmt)) {
        error_log(
            'Appointment findById execute failed: ' .
            mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        return null;
    }

    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        error_log(
            'Appointment findById result failed: ' .
            mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        return null;
    }

    $appointment = mysqli_fetch_assoc($result);

    mysqli_free_result($result);
    mysqli_stmt_close($stmt);

    return $appointment ?: null;
}

    public function findPatientsByDoctorId(int $doctorId): array
{
    $sql = "
        SELECT DISTINCT
            patient.user_id,
            patient.user_name,
            patient.full_name,
            patient.email,
            patient.phone_number,
            patient_profiles.profile_id,
            patient_profiles.date_of_birth,
            patient_profiles.gender,
            patient_profiles.height,
            patient_profiles.weight,
            patient_profiles.allergies,
            patient_profiles.chronic_diseases,
            patient_profiles.is_senior_mode
        FROM appointments AS a
        INNER JOIN users AS patient
            ON patient.user_id = a.patient_id
        LEFT JOIN patient_profiles
            ON patient_profiles.user_id = patient.user_id
        WHERE a.doctor_id = ?
          AND patient.role = 'patient'
          AND a.status NOT IN ('rejected', 'canceled')
        ORDER BY patient.full_name ASC
    ";

    $stmt = mysqli_prepare($this->conn, $sql);

    if (!$stmt) {
        error_log(
            'Appointment findPatientsByDoctorId prepare failed: ' .
            mysqli_error($this->conn)
        );

        return [];
    }

    mysqli_stmt_bind_param($stmt, 'i', $doctorId);

    if (!mysqli_stmt_execute($stmt)) {
        error_log(
            'Appointment findPatientsByDoctorId execute failed: ' .
            mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        return [];
    }

    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        error_log(
            'Appointment findPatientsByDoctorId result failed: ' .
            mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        return [];
    }

    $patients = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_free_result($result);
    mysqli_stmt_close($stmt);

    return $patients;
}

    public function doctorHasPatient(
    int $doctorId,
    int $patientId
): bool {
    $sql = "
        SELECT appointment_id
        FROM appointments
        WHERE doctor_id = ?
          AND patient_id = ?
          AND status NOT IN ('rejected', 'canceled')
        LIMIT 1
    ";

    $stmt = mysqli_prepare($this->conn, $sql);

    if (!$stmt) {
        error_log(
            'Appointment doctorHasPatient prepare failed: ' .
            mysqli_error($this->conn)
        );

        return false;
    }

    mysqli_stmt_bind_param(
        $stmt,
        'ii',
        $doctorId,
        $patientId
    );

    if (!mysqli_stmt_execute($stmt)) {
        error_log(
            'Appointment doctorHasPatient execute failed: ' .
            mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        return false;
    }

    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        error_log(
            'Appointment doctorHasPatient result failed: ' .
            mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        return false;
    }

    $hasPatient = mysqli_num_rows($result) > 0;

    mysqli_free_result($result);
    mysqli_stmt_close($stmt);

    return $hasPatient;
}


    public function updateStatus(
        int $appointmentId,
        string $status
    ): bool {
        $allowedStatuses = [
            'pending',
            'approved',
            'rejected',
            'completed',
            'canceled'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            error_log('Invalid appointment status: ' . $status);

            return false;
        }

        $sql = "
            UPDATE appointments
            SET status = ?
            WHERE appointment_id = ?
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'Appointment updateStatus prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        mysqli_stmt_bind_param(
            $stmt,
            'si',
            $status,
            $appointmentId
        );

        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log(
                'Appointment updateStatus execute failed: ' .
                mysqli_stmt_error($stmt)
            );
        }

        mysqli_stmt_close($stmt);

        return $success;
    }

    private function findMany(
        string $sql,
        int $userId
    ): array {
        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'Appointment findMany prepare failed: ' .
                mysqli_error($this->conn)
            );

            return [];
        }

        mysqli_stmt_bind_param($stmt, 'i', $userId);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'Appointment findMany execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'Appointment findMany result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $appointments = mysqli_fetch_all($result, MYSQLI_ASSOC);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $appointments;
    }
}