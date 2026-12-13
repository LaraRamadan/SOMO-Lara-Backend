<?php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add Vital Reading</title>
</head>
<body>

<h1>Add Vital Reading</h1>

<p>
    You can enter one or more health measurements.
</p>

<form
    method="POST"
    action="/SOMO/public/index.php?action=add-vital"
>
    <div>
        <label for="blood_pressure_systolic">
            Systolic Blood Pressure
        </label>

        <br>

        <input
            type="number"
            id="blood_pressure_systolic"
            name="blood_pressure_systolic"
            min="40"
            max="300"
        >
    </div>

    <br>

    <div>
        <label for="blood_pressure_diastolic">
            Diastolic Blood Pressure
        </label>

        <br>

        <input
            type="number"
            id="blood_pressure_diastolic"
            name="blood_pressure_diastolic"
            min="20"
            max="200"
        >
    </div>

    <br>

    <div>
        <label for="blood_sugar">
            Blood Sugar
        </label>

        <br>

        <input
            type="number"
            id="blood_sugar"
            name="blood_sugar"
            min="1"
            max="1000"
            step="0.01"
        >
    </div>

    <br>

    <div>
        <label for="heart_rate">
            Heart Rate
        </label>

        <br>

        <input
            type="number"
            id="heart_rate"
            name="heart_rate"
            min="20"
            max="250"
        >
    </div>

    <br>

    <div>
        <label for="weight">
            Weight in kilograms
        </label>

        <br>

        <input
            type="number"
            id="weight"
            name="weight"
            min="0.1"
            max="500"
            step="0.01"
        >
    </div>

    <br>

    <div>
        <label for="measured_at">
            Measurement Date and Time
        </label>

        <br>

        <input
            type="datetime-local"
            id="measured_at"
            name="measured_at"
        >
    </div>

    <br>

    <button type="submit">
        Save Vital Reading
    </button>
</form>

<br>

<a href="/SOMO/public/index.php?action=profile">
    Back to Health Profile
</a>

</body>
</html>
