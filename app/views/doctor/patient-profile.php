<?php

$profileData = [];

if (
    isset($profile) &&
    is_array($profile)
) {
    $profileData = $profile;
}

$readingsData = [];

if (
    isset($readings) &&
    is_array($readings)
) {
    $readingsData = $readings;
}
function escapeDoctorPatientProfileValue(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? '-'),
        ENT_QUOTES,
        'UTF-8'
    );
}

$dateOfBirth = $profileData['date_of_birth'] ?? '-';
$gender = $profileData['gender'] ?? '-';
$height = $profileData['height'] ?? '-';
$weight = $profileData['weight'] ?? '-';
$allergies = $profileData['allergies'] ?? '-';
$chronicDiseases = $profileData['chronic_diseases'] ?? '-';

$seniorMode = !empty($profileData['is_senior_mode'])
    ? 'Enabled'
    : 'Disabled';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Patient Health Profile</title>
</head>

<body>

<h1>Patient Health Profile</h1>

<section>
    <h2>Basic Information</h2>

    <p>
        <strong>Date of Birth:</strong>
        <?= escapeDoctorPatientProfileValue($dateOfBirth) ?>
    </p>

    <p>
        <strong>Gender:</strong>
        <?= escapeDoctorPatientProfileValue($gender) ?>
    </p>

    <p>
        <strong>Height:</strong>
        <?= escapeDoctorPatientProfileValue($height) ?>
        cm
    </p>

    <p>
        <strong>Weight:</strong>
        <?= escapeDoctorPatientProfileValue($weight) ?>
        kg
    </p>

    <p>
        <strong>Allergies:</strong>
        <?= escapeDoctorPatientProfileValue($allergies) ?>
    </p>

    <p>
        <strong>Chronic Diseases:</strong>
        <?= escapeDoctorPatientProfileValue($chronicDiseases) ?>
    </p>

    <p>
        <strong>Senior Mode:</strong>
        <?= $seniorMode ?>
    </p>
</section>

<hr>

<section>
    <h2>Vital Readings</h2>

    <?php if (empty($readingsData)): ?>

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
                <?php foreach ($readingsData as $reading): ?>
                    <tr>
                        <td>
                            <?= escapeDoctorPatientProfileValue(
                                $reading['measured_at'] ?? '-'
                            ) ?>
                        </td>

                        <td>
                            <?= escapeDoctorPatientProfileValue(
                                $reading[
                                    'blood_pressure_systolic'
                                ] ?? '-'
                            ) ?>
                        </td>

                        <td>
                            <?= escapeDoctorPatientProfileValue(
                                $reading[
                                    'blood_pressure_diastolic'
                                ] ?? '-'
                            ) ?>
                        </td>

                        <td>
                            <?= escapeDoctorPatientProfileValue(
                                $reading['blood_sugar'] ?? '-'
                            ) ?>
                        </td>

                        <td>
                            <?= escapeDoctorPatientProfileValue(
                                $reading['heart_rate'] ?? '-'
                            ) ?>
                        </td>

                        <td>
                            <?= escapeDoctorPatientProfileValue(
                                $reading['weight'] ?? '-'
                            ) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>
</section>

<br>

<a href="/SOMO/public/index.php?action=doctor-patients">
    Back to My Patients
</a>

<br><br>

<a href="/SOMO/public/index.php?action=doctor-dashboard">
    Back to Dashboard
</a>

</body>

</html>