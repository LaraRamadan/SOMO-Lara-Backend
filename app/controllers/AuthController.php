<?php

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../core/Session.php';

class AuthController
{
    public function showRegister(): void
    {
        require_once __DIR__ . '/../views/auth/register.php';
    }

    public function register(): void
    {
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $nationalId = trim($_POST['national_id'] ?? '');
        $phoneNumber = trim($_POST['phone_number'] ?? '');

        if (
            $username === '' ||
            $fullName === '' ||
            $email === '' ||
            $password === '' ||
            $nationalId === '' ||
            $phoneNumber === ''
        ) {
            echo 'Please fill in all required fields.';
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo 'Please enter a valid email.';
            return;
        }

        if (strlen($password) < 6) {
            echo 'Password must be at least 6 characters.';
            return;
        }

        if (!preg_match('/^[0-9]{10}$/', $nationalId)) {
            echo 'National ID must contain exactly 10 digits.';
            return;
        }

        $userModel = new User();

        if ($userModel->emailExists($email)) {
            echo 'This email is already registered.';
            return;
        }

        $data = [
            'username' => $username,
            'full_name' => $fullName,
            'email' => $email,
            'password' => $password,
            'role' => 'patient',
            'national_id' => $nationalId,
            'phone_number' => $phoneNumber
        ];

        if ($userModel->create($data)) {
            header(
                'Location: /SOMO/public/index.php?action=login'
            );
            exit;
        }

        echo 'Failed to create account.';
    }

    public function showLogin(): void
    {
        require_once __DIR__ . '/../views/auth/llogin.php';
    }

    public function login(): void
    {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            echo 'Please enter email and password.';
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo 'Please enter a valid email.';
            return;
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user) {
            echo 'Email or password is incorrect.';
            return;
        }

        if (!password_verify($password, $user['password_hash'])) {
            echo 'Email or password is incorrect.';
            return;
        }

        Session::start();
        session_regenerate_id(true);

        Session::set('user_id', $user['user_id']);
        Session::set('username', $user['user_name']);
        Session::set('full_name', $user['full_name']);
        Session::set('email', $user['email']);
        Session::set('role', $user['role']);

        $role = $user['role'];

        if ($role === 'doctor') {
            header(
                'Location: /SOMO/public/index.php?action=doctor-dashboard'
            );
            exit;
        }

        if ($role === 'secretary') {
            header(
                'Location: /SOMO/public/index.php?action=secretary-appointments'
            );
            exit;
        }

        if ($role === 'admin') {
            header(
                'Location: /SOMO/public/index.php?action=secretary-appointments'
            );
            exit;
        }

        header(
            'Location: /SOMO/public/index.php?action=dashboard'
        );
        exit;
    }
    public function logout(): void
{
    Session::destroy();

    header(
        'Location: /SOMO/public/index.php?action=login'
    );

    exit;
}
}