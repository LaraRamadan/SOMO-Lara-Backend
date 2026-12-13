<?php

require_once __DIR__ . '/../../config/database.php';

class VitalReading
{
    private mysqli $conn;

    public function __construct()
    {
        global $conn;

        $this->conn = $conn;
    }

    public function create(array $data): bool
    {
        $sql = "
            INSERT INTO vital_readings
            (
                user_id,
                blood_pressure_systolic,
                blood_pressure_diastolic,
                blood_sugar,
                heart_rate,
                weight,
                measured_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'VitalReading create prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        $userId = (int) $data['user_id'];

        $systolic = $data['blood_pressure_systolic'] !== null
            ? (int) $data['blood_pressure_systolic']
            : null;

        $diastolic = $data['blood_pressure_diastolic'] !== null
            ? (int) $data['blood_pressure_diastolic']
            : null;

        $bloodSugar = $data['blood_sugar'] !== null
            ? (float) $data['blood_sugar']
            : null;

        $heartRate = $data['heart_rate'] !== null
            ? (int) $data['heart_rate']
            : null;

        $weight = $data['weight'] !== null
            ? (float) $data['weight']
            : null;

        $measuredAt = (string) $data['measured_at'];

        mysqli_stmt_bind_param(
            $stmt,
            'iiidids',
            $userId,
            $systolic,
            $diastolic,
            $bloodSugar,
            $heartRate,
            $weight,
            $measuredAt
        );

        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log(
                'VitalReading create execute failed: ' .
                mysqli_stmt_error($stmt)
            );
        }

        mysqli_stmt_close($stmt);

        return $success;
    }

    public function findByUserId(int $userId): array
    {
        $sql = "
            SELECT
                reading_id,
                user_id,
                blood_pressure_systolic,
                blood_pressure_diastolic,
                blood_sugar,
                heart_rate,
                weight,
                measured_at,
                created_at
            FROM vital_readings
            WHERE user_id = ?
            ORDER BY measured_at DESC
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'VitalReading findByUserId prepare failed: ' .
                mysqli_error($this->conn)
            );

            return [];
        }

        mysqli_stmt_bind_param($stmt, 'i', $userId);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'VitalReading findByUserId execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'VitalReading findByUserId result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $readings = mysqli_fetch_all($result, MYSQLI_ASSOC);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $readings;
    }
}