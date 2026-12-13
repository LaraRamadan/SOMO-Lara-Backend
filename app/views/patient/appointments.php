<?php
/** @var array $appointments */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Appointments</title>
</head>
<body>

<h1>My Appointments</h1>

<a href="/SOMO/public/index.php?action=add-appointment">
    Book New Appointment
</a>

<br><br>

<?php if (empty($appointments)): ?>

    <p>No appointments found.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Doctor</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($appointments as $appointment): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars(
                        (string) $appointment['doctor_name']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) $appointment['appointment_date']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) $appointment['time_slot']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) $appointment['status']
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