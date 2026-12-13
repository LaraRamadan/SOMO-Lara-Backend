<?php

require_once __DIR__ . '/../../config/database.php';

class Notification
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
            INSERT INTO notifications
            (
                user_id,
                appointment_id,
                notification_type,
                title,
                message
            )
            VALUES (?, ?, ?, ?, ?)
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'Notification create prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        $userId = (int) $data['user_id'];

        $appointmentId = $data['appointment_id'] !== null
            ? (int) $data['appointment_id']
            : null;

        $notificationType = (string) $data['notification_type'];
        $title = (string) $data['title'];
        $message = (string) $data['message'];

        mysqli_stmt_bind_param(
            $stmt,
            'iisss',
            $userId,
            $appointmentId,
            $notificationType,
            $title,
            $message
        );

        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log(
                'Notification create execute failed: ' .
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
                notification_id,
                user_id,
                appointment_id,
                notification_type,
                title,
                message,
                is_read,
                created_at
            FROM notifications
            WHERE user_id = ?
            ORDER BY created_at DESC
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'Notification findByUserId prepare failed: ' .
                mysqli_error($this->conn)
            );

            return [];
        }

        mysqli_stmt_bind_param($stmt, 'i', $userId);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'Notification findByUserId execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'Notification findByUserId result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $notifications = mysqli_fetch_all($result, MYSQLI_ASSOC);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $notifications;
    }

    public function countUnreadByUserId(int $userId): int
    {
        $sql = "
            SELECT COUNT(*) AS unread_count
            FROM notifications
            WHERE user_id = ?
              AND is_read = 0
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'Notification countUnread prepare failed: ' .
                mysqli_error($this->conn)
            );

            return 0;
        }

        mysqli_stmt_bind_param($stmt, 'i', $userId);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'Notification countUnread execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return 0;
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'Notification countUnread result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return 0;
        }

        $row = mysqli_fetch_assoc($result);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return (int) ($row['unread_count'] ?? 0);
    }

    public function markAsRead(
        int $notificationId,
        int $userId
    ): bool {
        $sql = "
            UPDATE notifications
            SET is_read = 1
            WHERE notification_id = ?
              AND user_id = ?
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'Notification markAsRead prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        mysqli_stmt_bind_param(
            $stmt,
            'ii',
            $notificationId,
            $userId
        );

        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log(
                'Notification markAsRead execute failed: ' .
                mysqli_stmt_error($stmt)
            );
        }

        mysqli_stmt_close($stmt);

        return $success;
    }
}