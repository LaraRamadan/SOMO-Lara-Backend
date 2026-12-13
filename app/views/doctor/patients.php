<?php
/** @var array $patients */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Patients</title>
</head>
<body>

<h1>My Patients</h1>

<?php if (empty($patients)): ?>

    <p>No patients are currently linked to you.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <thead>
            <tr>
                
                <th>Patient</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Date of Birth</th>
                <th>Gender</th>
                <th>Weight</th>
                <th>Chronic Diseases</th>
                <th>Profile</th>
                
            </tr>
        </thead>

        <tbody>
            <?php foreach ($patients as $patient): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars(
                            (string) $patient['full_name']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) $patient['email']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) $patient['phone_number']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $patient['date_of_birth'] ?? '-'
                            )
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $patient['gender'] ?? '-'
                            )
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $patient['weight'] ?? '-'
                            )
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            (string) (
                                $patient['chronic_diseases'] ?? '-'
                            )
                        ) ?>
                    </td>
                    <td>
    <a
        href="/SOMO/public/index.php?action=doctor-patient-profile&patient_id=<?= (int) $patient['user_id'] ?>"
    >
        View Health Profile
    </a>
</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php endif; ?>

<br>

<a href="/SOMO/public/index.php?action=doctor-appointments">
    Doctor Appointments
</a>

<br><br>

<a href="/SOMO/public/index.php?action=dashboard">
    Back to Dashboard
</a>

</body>
</html>