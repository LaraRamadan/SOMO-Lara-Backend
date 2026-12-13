<?php

require_once __DIR__ . '/../core/Session.php';

class AuthMiddleware
{
    public static function handle(): void
    {
        Session::start();

        if (!Session::has('user_id')) {
            header('Location: /SOMO/public/index.php?action=login');
            exit;
        }
    }

    public static function requireRole(string ...$allowedRoles): void
    {
        self::handle();

        $userRole = (string) Session::get('role');

        if (!in_array($userRole, $allowedRoles, true)) {
            http_response_code(403);
            exit('Access denied.');
        }
    }

    public static function isAuthenticated(): bool
    {
        Session::start();

        return Session::has('user_id');
    }

    public static function currentUserId(): ?int
    {
        if (!self::isAuthenticated()) {
            return null;
        }

        return (int) Session::get('user_id');
    }

    public static function currentUserRole(): ?string
    {
        if (!self::isAuthenticated()) {
            return null;
        }

        return (string) Session::get('role');
    }
}