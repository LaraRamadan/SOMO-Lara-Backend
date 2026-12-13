<?php

require_once __DIR__ . '/../../config/database.php';

class PatientProfile
{
    private mysqli $conn;

    public function __construct()
    {
        global $conn;

        $this->conn = $conn;
    }

    public function findByUserId(int $userId): ?array
    {
        $sql = "
            SELECT
                profile_id,
                user_id,
                date_of_birth,
                gender,
                height,
                weight,
                allergies,
                chronic_diseases,
                is_senior_mode,
                address
            FROM patient_profiles
            WHERE user_id = ?
            LIMIT 1
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'PatientProfile findByUserId prepare failed: ' .
                mysqli_error($this->conn)
            );

            return null;
        }

        mysqli_stmt_bind_param($stmt, 'i', $userId);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'PatientProfile findByUserId execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return null;
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'PatientProfile findByUserId result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return null;
        }

        $profile = mysqli_fetch_assoc($result);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $profile ?: null;
    }

    public function create(array $data): bool
    {
        $requiredFields = [
            'user_id',
            'date_of_birth',
            'gender',
            'height',
            'weight',
            'is_senior_mode'
        ];

        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $data)) {
                error_log(
                    "PatientProfile create failed: missing field {$field}"
                );

                return false;
            }
        }

        $sql = "
            INSERT INTO patient_profiles
            (
                user_id,
                date_of_birth,
                gender,
                height,
                weight,
                allergies,
                chronic_diseases,
                is_senior_mode,
                address
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'PatientProfile create prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        $userId = (int) $data['user_id'];
        $dateOfBirth = (string) $data['date_of_birth'];
        $gender = (string) $data['gender'];
        $height = (float) $data['height'];
        $weight = (float) $data['weight'];
        $allergies = (string) ($data['allergies'] ?? '');
        $chronicDiseases = (string) ($data['chronic_diseases'] ?? '');
        $isSeniorMode = (int) $data['is_senior_mode'];
        $address = (string) ($data['address'] ?? '');

        mysqli_stmt_bind_param(
            $stmt,
            'issddssis',
            $userId,
            $dateOfBirth,
            $gender,
            $height,
            $weight,
            $allergies,
            $chronicDiseases,
            $isSeniorMode,
            $address
        );

        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log(
                'PatientProfile create execute failed: ' .
                mysqli_stmt_error($stmt)
            );
        }

        mysqli_stmt_close($stmt);

        return $success;
    }

    public function update(int $userId, array $data): bool
    {
        $requiredFields = [
            'date_of_birth',
            'gender',
            'height',
            'weight',
            'is_senior_mode'
        ];

        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $data)) {
                error_log(
                    "PatientProfile update failed: missing field {$field}"
                );

                return false;
            }
        }

        $sql = "
            UPDATE patient_profiles
            SET
                date_of_birth = ?,
                gender = ?,
                height = ?,
                weight = ?,
                allergies = ?,
                chronic_diseases = ?,
                is_senior_mode = ?,
                address = ?
            WHERE user_id = ?
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'PatientProfile update prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        $dateOfBirth = (string) $data['date_of_birth'];
        $gender = (string) $data['gender'];
        $height = (float) $data['height'];
        $weight = (float) $data['weight'];
        $allergies = (string) ($data['allergies'] ?? '');
        $chronicDiseases = (string) ($data['chronic_diseases'] ?? '');
        $isSeniorMode = (int) $data['is_senior_mode'];
        $address = (string) ($data['address'] ?? '');

        mysqli_stmt_bind_param(
            $stmt,
            'ssddssisi',
            $dateOfBirth,
            $gender,
            $height,
            $weight,
            $allergies,
            $chronicDiseases,
            $isSeniorMode,
            $address,
            $userId
        );
 
        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log(
                'PatientProfile update execute failed: ' .
                mysqli_stmt_error($stmt)
            );
        }

        mysqli_stmt_close($stmt);

        return $success;
    }
}