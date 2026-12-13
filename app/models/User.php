<?php

require_once __DIR__ . '/../../config/database.php';

class User
{
    private mysqli $conn;

    public function __construct()
    {
        global $conn;

        $this->conn = $conn;
    }

    public function findById(int $userId): ?array
    {
        $sql = "
            SELECT
                user_id,
                user_name,
                full_name,
                email,
                role,
                national_id,
                phone_number
            FROM users
            WHERE user_id = ?
            LIMIT 1
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'User findById prepare failed: ' .
                mysqli_error($this->conn)
            );

            return null;
        }

        mysqli_stmt_bind_param($stmt, 'i', $userId);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'User findById execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return null;
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'User findById result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return null;
        }

        $user = mysqli_fetch_assoc($result);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $user ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $sql = "
            SELECT
                user_id,
                user_name,
                full_name,
                email,
                password_hash,
                role,
                national_id,
                phone_number
            FROM users
            WHERE email = ?
            LIMIT 1
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'User findByEmail prepare failed: ' .
                mysqli_error($this->conn)
            );

            return null;
        }

        mysqli_stmt_bind_param($stmt, 's', $email);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'User findByEmail execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return null;
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'User findByEmail result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return null;
        }

        $user = mysqli_fetch_assoc($result);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $user ?: null;
    }

    public function emailExists(string $email): bool
    {
        $sql = "
            SELECT user_id
            FROM users
            WHERE email = ?
            LIMIT 1
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'User emailExists prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        mysqli_stmt_bind_param($stmt, 's', $email);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'User emailExists execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return false;
        }

        $result = mysqli_stmt_get_result($stmt);
        $exists = $result && mysqli_num_rows($result) > 0;

        if ($result) {
            mysqli_free_result($result);
        }

        mysqli_stmt_close($stmt);

        return $exists;
    }

    public function findByRole(string $role): array
    {
        $allowedRoles = [
            'patient',
            'doctor',
            'secretary',
            'admin'
        ];

        if (!in_array($role, $allowedRoles, true)) {
            error_log('Invalid role requested: ' . $role);

            return [];
        }

        $sql = "
            SELECT
                user_id,
                user_name,
                full_name,
                email,
                role
            FROM users
            WHERE role = ?
            ORDER BY full_name ASC
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'User findByRole prepare failed: ' .
                mysqli_error($this->conn)
            );

            return [];
        }

        mysqli_stmt_bind_param($stmt, 's', $role);

        if (!mysqli_stmt_execute($stmt)) {
            error_log(
                'User findByRole execute failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            error_log(
                'User findByRole result failed: ' .
                mysqli_stmt_error($stmt)
            );

            mysqli_stmt_close($stmt);

            return [];
        }

        $users = mysqli_fetch_all($result, MYSQLI_ASSOC);

        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        return $users;
    }

    public function create(array $data): bool
    {
        $requiredFields = [
            'username',
            'full_name',
            'email',
            'password',
            'national_id',
            'phone_number'
        ];

        foreach ($requiredFields as $field) {
            if (
                !isset($data[$field]) ||
                trim((string) $data[$field]) === ''
            ) {
                error_log(
                    "User create failed: missing field {$field}"
                );

                return false;
            }
        }

        $passwordHash = password_hash(
            (string) $data['password'],
            PASSWORD_DEFAULT
        );

        if ($passwordHash === false) {
            error_log('User password hashing failed');

            return false;
        }

        $sql = "
            INSERT INTO users
            (
                user_name,
                full_name,
                email,
                password_hash,
                role,
                national_id,
                phone_number
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ";

        $stmt = mysqli_prepare($this->conn, $sql);

        if (!$stmt) {
            error_log(
                'User create prepare failed: ' .
                mysqli_error($this->conn)
            );

            return false;
        }

        $username = trim((string) $data['username']);
        $fullName = trim((string) $data['full_name']);
        $email = trim((string) $data['email']);
        $role = $data['role'] ?? 'patient';
        $nationalId = trim((string) $data['national_id']);
        $phoneNumber = trim((string) $data['phone_number']);

        mysqli_stmt_bind_param(
            $stmt,
            'sssssss',
            $username,
            $fullName,
            $email,
            $passwordHash,
            $role,
            $nationalId,
            $phoneNumber
        );

        $success = mysqli_stmt_execute($stmt);

        if (!$success) {
            error_log(
                'User create execute failed: ' .
                mysqli_stmt_error($stmt)
            );
        }

        mysqli_stmt_close($stmt);

        return $success;
    }
}