<?php
/** @var array $logs */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Activity Logs</title>
</head>
<body>

<h1>My Activity Logs</h1>

<a href="/SOMO/public/index.php?action=add-activity">
    Add Activity Log
</a>

<br><br>

<?php if (empty($logs)): ?>

    <p>No activity logs found.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Date</th>
                <th>Sleep Hours</th>
                <th>Steps Count</th>
                <th>Activity Minutes</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars(
                            (string) $log['recorded_date']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $log['sleep_hours'] ?? '-'
                            )
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $log['steps_count'] ?? '-'
                            )
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $log['activity_minutes'] ?? '-'
                            )
                        ) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php endif; ?>

<br>

<a href="/SOMO/public/index.php?action=dashboard">
    Back to Dashboard
</a>

</body>
</html>