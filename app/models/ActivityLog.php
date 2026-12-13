<?php

require_once __DIR__ . '/../../config/database.php';

class ActivityLog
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
            INSERT INTO activity_logs
            (
                user_id,
                recorded_date,
                sleep_hours,
                steps_count,
                activity_minutes
            )
            VALUES (?, ?, ?, ?, ?)
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'ActivityLog create prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        $userId = (int) $data['user_id'];
        $recordedDate = (string) $data['recorded_date'];
        $sleepHours = $data['sleep_hours'] !== null
            ? (float) $data['sleep_hours']
            : null;
        $stepsCount = $data['steps_count'] !== null
            ? (int) $data['steps_count']
            : null;
        $activityMinutes = $data['activity_minutes'] !== null
            ? (int) $data['activity_minutes']
            : null;

        mysqli_stmt_bind_param(
            $stmt,
            'isdii',
            $userId,
            $recordedDate,
            $sleepHours,
            $stepsCount,
            $activityMinutes
        );

        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log(
                'ActivityLog create execute failed: ' .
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
                activity_id,
                user_id,
                recorded_date,
                sleep_hours,
                steps_count,
                activity_minutes,
                created_at
            FROM activity_logs
            WHERE user_id = ?
            ORDER BY recorded_date DESC
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'ActivityLog findByUserId prepare failed: ' .
                mysqli_error($this->conn)
            );

            return [];
        }

        mysqli_stmt_bind_param($stmt, 'i', $userId);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'ActivityLog findByUserId execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'ActivityLog findByUserId result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $logs = mysqli_fetch_all($result, MYSQLI_ASSOC);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $logs;
    }
}