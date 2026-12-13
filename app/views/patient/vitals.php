<?php
/** @var array $readings */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Vital Readings</title>
</head>
<body>

<h1>My Vital Readings</h1>

<a href="/SOMO/public/index.php?action=add-vital">
    Add New Vital Reading
</a>

<br><br>

<?php if (empty($readings)): ?>

    <p>No vital readings found.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Measured At</th>
                <th>Systolic BP</th>
                <th>Diastolic BP</th>
                <th>Blood Sugar</th>
                <th>Heart Rate</th>
                <th>Weight</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($readings as $reading): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars(
                            (string) $reading['measured_at']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $reading['blood_pressure_systolic']
                                ?? '-'
                            )
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $reading['blood_pressure_diastolic']
                                ?? '-'
                            )
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $reading['blood_sugar']
                                ?? '-'
                            )
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $reading['heart_rate']
                                ?? '-'
                            )
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $reading['weight']
                                ?? '-'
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