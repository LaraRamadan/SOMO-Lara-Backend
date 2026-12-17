<?php

require_once __DIR__ . '/../../core/Session.php';

Session::start();

$notificationsData = [];

if (
    isset($notifications) &&
    is_array($notifications)
) {
    $notificationsData = $notifications;
}

$unreadNotificationsCount = (int) (
    $unreadCount ?? 0
);

$currentRole = (string) (
    Session::get('role') ?? 'patient'
);

$appointmentsUrl =
    '/SOMO/public/index.php?action=appointments';

$dashboardUrl =
    '/SOMO/public/index.php?action=dashboard';

if ($currentRole === 'doctor') {
    $appointmentsUrl =
        '/SOMO/public/index.php?action=doctor-appointments';

    $dashboardUrl =
        '/SOMO/public/index.php?action=doctor-dashboard';
}

if (
    $currentRole === 'secretary' ||
    $currentRole === 'admin'
) {
    $appointmentsUrl =
        '/SOMO/public/index.php?action=secretary-appointments';

    $dashboardUrl =
        '/SOMO/public/index.php?action=secretary-appointments';
}

if ($currentRole === 'doctor') {
    $appointmentsUrl =
        '/SOMO/public/index.php?action=doctor-appointments';

    $dashboardUrl =
        '/SOMO/public/index.php?action=doctor-dashboard';
}

if (
    $currentRole === 'secretary' ||
    $currentRole === 'admin'
) {
    $appointmentsUrl =
        '/SOMO/public/index.php?action=secretary-appointments';

    $dashboardUrl =
        '/SOMO/public/index.php?action=secretary-appointments';
}

function escapeNotificationValue(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Notifications</title>
</head>

<body>

<h1>My Notifications</h1>

<p>
    Unread notifications:
    <?= $unreadNotificationsCount; ?>
</p>

<?php if (empty($notificationsData)): ?>

    <p>No notifications found.</p>

<?php else: ?>

    <?php foreach ($notificationsData as $notification): ?>

        <?php
        $notificationTitle = $notification['title'] ?? '';
        $notificationMessage = $notification['message'] ?? '';
        $notificationDate = $notification['created_at'] ?? '';
        $notificationId = (int) (
            $notification['notification_id'] ?? 0
        );
        $isRead = (int) (
            $notification['is_read'] ?? 0
        );
        ?>

        <article>
            <h2>
                <?= escapeNotificationValue(
                    $notificationTitle
                ) ?>
            </h2>

            <p>
                <?= escapeNotificationValue(
                    $notificationMessage
                ) ?>
            </p>

            <p>
                Date:
                <?= escapeNotificationValue(
                    $notificationDate
                ) ?>
            </p>

            <p>
                Status:
                <?= $isRead === 1
                    ? 'Read'
                    : 'Unread' ?>
            </p>

            <?php if ($isRead === 0 && $notificationId > 0): ?>

                <form
                    method="POST"
                    action="/SOMO/public/index.php?action=mark-notification-read"
                >
                    <input
                        type="hidden"
                        name="notification_id"
                        value="<?= $notificationId; ?>"
                    >

                    <button type="submit">
                        Mark as Read
                    </button>
                </form>

            <?php endif; ?>

            <hr>
        </article>

    <?php endforeach; ?>

<?php endif; ?>

<br>

<a href="<?= htmlspecialchars(
    $appointmentsUrl,
    ENT_QUOTES,
    'UTF-8'
); ?>">
    <?php if ($currentRole === 'doctor'): ?>
        Doctor Appointments
    <?php elseif (
        $currentRole === 'secretary' ||
        $currentRole === 'admin'
    ): ?>
        Secretary Appointments
    <?php else: ?>
        My Appointments
    <?php endif; ?>
</a>

<br><br>

<a href="<?= htmlspecialchars(
    $dashboardUrl,
    ENT_QUOTES,
    'UTF-8'
); ?>">
    Back to Dashboard
</a>

</body>

</html>