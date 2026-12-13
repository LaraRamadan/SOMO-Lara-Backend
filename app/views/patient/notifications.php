<?php
/** @var array $notifications */
/** @var int $unreadCount */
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
    <?= (int) $unreadCount ?>
</p>

<?php if (empty($notifications)): ?>

    <p>No notifications found.</p>

<?php else: ?>

    <?php foreach ($notifications as $notification): ?>
        <article>
            <h2>
                <?= htmlspecialchars(
                    (string) $notification['title']
                ) ?>
            </h2>

            <p>
                <?= htmlspecialchars(
                    (string) $notification['message']
                ) ?>
            </p>

            <p>
                Date:
                <?= htmlspecialchars(
                    (string) $notification['created_at']
                ) ?>
            </p>

            <p>
                Status:
                <?= ((int) $notification['is_read'] === 1)
                    ? 'Read'
                    : 'Unread' ?>
            </p>

            <?php if ((int) $notification['is_read'] === 0): ?>
                <form
                    method="POST"
                    action="/SOMO/public/index.php?action=mark-notification-read"
                >
                    <input
                        type="hidden"
                        name="notification_id"
                        value="<?= (int) $notification['notification_id'] ?>"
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

<a href="/SOMO/public/index.php?action=appointments">
    My Appointments
</a>

<br><br>

<a href="/SOMO/public/index.php?action=dashboard">
    Back to Dashboard
</a>

</body>
</html>