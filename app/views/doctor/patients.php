<?php

$patientsData = [];

if (
    isset($patients) &&
    is_array($patients)
) {
    $patientsData = $patients;
}

function escapeDoctorPatientsValue(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? '-'),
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

    <title>My Patients</title>
</head>

<body>

<h1>My Patients</h1>

<?php if (empty($patientsData)): ?>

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
            <?php foreach ($patientsData as $patient): ?>
                <tr>
                    <td>
                        <?= escapeDoctorPatientsValue(
                            $patient['full_name'] ?? '-'
                        ) ?>
                    </td>

                    <td>
                        <?= escapeDoctorPatientsValue(
                            $patient['email'] ?? '-'
                        ) ?>
                    </td>

                    <td>
                        <?= escapeDoctorPatientsValue(
                            $patient['phone_number'] ?? '-'
                        ) ?>
                    </td>

                    <td>
                        <?= escapeDoctorPatientsValue(
                            $patient['date_of_birth'] ?? '-'
                        ) ?>
                    </td>

                    <td>
                        <?= escapeDoctorPatientsValue(
                            $patient['gender'] ?? '-'
                        ) ?>
                    </td>

                    <td>
                        <?= escapeDoctorPatientsValue(
                            $patient['weight'] ?? '-'
                        ) ?>
                    </td>

                    <td>
                        <?= escapeDoctorPatientsValue(
                            $patient['chronic_diseases'] ?? '-'
                        ) ?>
                    </td>

                    <td>
                        <a
                            href="/SOMO/public/index.php?action=doctor-patient-profile&patient_id=<?= (int) ($patient['user_id'] ?? 0) ?>"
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

<a href="/SOMO/public/index.php?action=doctor-dashboard">
    Back to Dashboard
</a>

</body>

</html>