<?php
/** @var array $profile */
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

    <title>Patient Health Profile</title>
</head>
<body>

<h1>Patient Health Profile</h1>

<section>
    <h2>Basic Information</h2>

    <p>
        <strong>Date of Birth:</strong>
        <?= htmlspecialchars(
            (string) $profile['date_of_birth']
        ) ?>
    </p>

    <p>
        <strong>Gender:</strong>
        <?= htmlspecialchars(
            (string) $profile['gender']
        ) ?>
    </p>

    <p>
        <strong>Height:</strong>
        <?= htmlspecialchars(
            (string) ($profile['height'] ?? '-')
        ) ?>
        cm
    </p>

    <p>
        <strong>Weight:</strong>
        <?= htmlspecialchars(
            (string) ($profile['weight'] ?? '-')
        ) ?>
        kg
    </p>

    <p>
        <strong>Allergies:</strong>
        <?= htmlspecialchars(
            (string) ($profile['allergies'] ?? '-')
        ) ?>
    </p>

    <p>
        <strong>Chronic Diseases:</strong>
        <?= htmlspecialchars(
            (string) ($profile['chronic_diseases'] ?? '-')
        ) ?>
    </p>

    <p>
        <strong>Senior Mode:</strong>
        <?= !empty($profile['is_senior_mode'])
            ? 'Enabled'
            : 'Disabled' ?>
    </p>
</section>

<hr>

<section>
    <h2>Vital Readings</h2>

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
                                    $reading[
                                        'blood_pressure_systolic'
                                    ] ?? '-'
                                )
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                (string) (
                                    $reading[
                                        'blood_pressure_diastolic'
                                    ] ?? '-'
                                )
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                (string) (
                                    $reading['blood_sugar'] ?? '-'
                                )
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                (string) (
                                    $reading['heart_rate'] ?? '-'
                                )
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                (string) (
                                    $reading['weight'] ?? '-'
                                )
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

<a href="/SOMO/public/index.php?action=dashboard">
    Back to Dashboard
</a>

</body>
</html>