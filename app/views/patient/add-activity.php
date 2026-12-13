<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Add Activity Log</title>
</head>
<body>

<h1>Add Daily Activity</h1>

<form
    method="POST"
    action="/SOMO/public/index.php?action=add-activity"
>
    <div>
        <label for="recorded_date">Date</label>
        <br>

        <input
            type="date"
            id="recorded_date"
            name="recorded_date"
            required
        >
    </div>

    <br>

    <div>
        <label for="sleep_hours">Sleep Hours</label>
        <br>

        <input
            type="number"
            id="sleep_hours"
            name="sleep_hours"
            min="0"
            max="24"
            step="0.01"
        >
    </div>

    <br>

    <div>
        <label for="steps_count">Steps Count</label>
        <br>

        <input
            type="number"
            id="steps_count"
            name="steps_count"
            min="0"
            max="200000"
        >
    </div>

    <br>

    <div>
        <label for="activity_minutes">Activity Minutes</label>
        <br>

        <input
            type="number"
            id="activity_minutes"
            name="activity_minutes"
            min="0"
            max="1440"
        >
    </div>

    <br>

    <button type="submit">
        Save Activity Log
    </button>
</form>

<br>

<a href="/SOMO/public/index.php?action=profile">
    Back to Health Profile
</a>

</body>
</html>