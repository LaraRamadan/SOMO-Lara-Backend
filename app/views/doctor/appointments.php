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

    <title>Doctor Appointments</title>
</head>
<body>

<h1>Doctor Appointments</h1>

<?php if (empty($appointments)): ?>

    <p>No appointments found.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                <th>Patient</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Update Status</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($appointments as $appointment): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars(
                            (string) $appointment['patient_name']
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

                    <td>
                        <form
                            method="POST"
                            action="/SOMO/public/index.php?action=update-appointment-status"
                        >
                            <input
                                type="hidden"
                                name="appointment_id"
                                value="<?= (int) $appointment['appointment_id'] ?>"
                            >

                            <select name="status" required>
                                <option value="">
                                    Select status
                                </option>

                                <option value="approved">
                                    Approved
                                </option>

                                <option value="rejected">
                                    Rejected
                                </option>

                                <option value="completed">
                                    Completed
                                </option>

                                <option value="canceled">
                                    Canceled
                                </option>
                            </select>

                            <button type="submit">
                                Update
                            </button>
                        </form>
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