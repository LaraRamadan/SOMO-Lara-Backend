<?php
/** @var array|null $profile */
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Health Profile</title>
</head>
<body>

<h1>Edit Health Profile</h1>

<form
    method="POST"
    action="/SOMO/public/index.php?action=update-health-profile"
>
    <div>
        <label for="date_of_birth">Date of Birth</label>
        <br>

        <input
            type="date"
            id="date_of_birth"
            name="date_of_birth"
            value="<?= htmlspecialchars((string) ($profile['date_of_birth'] ?? '')) ?>"
            required
        >
    </div>

    <br>

    <div>
        <label for="gender">Gender</label>
        <br>

        <select id="gender" name="gender" required>
            <option value="">Select gender</option>

            <option
                value="male"
                <?= (($profile['gender'] ?? '') === 'male') ? 'selected' : '' ?>
            >
                Male
            </option>

            <option
                value="female"
                <?= (($profile['gender'] ?? '') === 'female') ? 'selected' : '' ?>
            >
                Female
            </option>
        </select>
    </div>

    <br>

    <div>
        <label for="height">Height in centimeters</label>
        <br>

        <input
            type="number"
            id="height"
            name="height"
            step="0.01"
            min="1"
            value="<?= htmlspecialchars((string) ($profile['height'] ?? '')) ?>"
            required
        >
    </div>

    <br>

    <div>
        <label for="weight">Weight in kilograms</label>
        <br>

        <input
            type="number"
            id="weight"
            name="weight"
            step="0.01"
            min="1"
            value="<?= htmlspecialchars((string) ($profile['weight'] ?? '')) ?>"
            required
        >
    </div>

    <br>

    <div>
        <label for="allergies">Allergies</label>
        <br>

        <textarea
            id="allergies"
            name="allergies"
            rows="4"
        ><?= htmlspecialchars((string) ($profile['allergies'] ?? '')) ?></textarea>
    </div>

    <br>

    <div>
        <label for="chronic_diseases">Chronic Diseases</label>
        <br>

        <textarea
            id="chronic_diseases"
            name="chronic_diseases"
            rows="4"
        ><?= htmlspecialchars((string) ($profile['chronic_diseases'] ?? '')) ?></textarea>
    </div>

    <br>

    <div>
        <label for="address">Address</label>
        <br>

        <textarea
            id="address"
            name="address"
            rows="3"
        ><?= htmlspecialchars((string) ($profile['address'] ?? '')) ?></textarea>
    </div>

    <br>

    <div>
        <input
            type="checkbox"
            id="is_senior_mode"
            name="is_senior_mode"
            value="1"
            <?= !empty($profile['is_senior_mode']) ? 'checked' : '' ?>
        >

        <label for="is_senior_mode">
            Enable senior citizen mode
        </label>
    </div>

    <br>

    <button type="submit">
        Update Health Profile
    </button>
</form>

<br>

<a href="/SOMO/public/index.php?action=profile">
    Back to Health Profile
</a>

</body>
</html>