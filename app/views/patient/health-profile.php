<?php
if (!isset($profile)) {
    $profile = [];
}

if (!is_array($profile)) {
    $profile = [];
}

function escapeHealthProfileValue(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$hasProfile = count($profile) > 0;
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Health Profile</title>

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

    <link rel="stylesheet"
        href="/SOMO/public/css/style.css">
</head>

<body class="bg-light">

    <div class="container py-5">

        <div class="card shadow-sm border-0 rounded-4 p-4">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 fw-bold mb-0">
                    Health Profile
                </h1>

                <a href="/SOMO/public/index.php?action=dashboard"
                    class="btn btn-outline-secondary rounded-pill">

                    Back to Dashboard
                </a>
            </div>

            <?php if ($hasProfile): ?>

                <div class="alert alert-info">
                    Your health profile already exists.
                    Use the edit page to update your information.
                </div>

                <div class="row g-3">

                    <div class="col-md-6">
                        <strong>Date of Birth:</strong>
                        <div>
                            <?= escapeHealthProfileValue($profile['date_of_birth'] ?? '') ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <strong>Gender:</strong>
                        <div>
                            <?= escapeHealthProfileValue($profile['gender'] ?? '') ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <strong>Height:</strong>
                        <div>
                            <?= escapeHealthProfileValue($profile['height'] ?? '') ?>
                            cm
                        </div>
                    </div>

                    <div class="col-md-6">
                        <strong>Weight:</strong>
                        <div>
                            <?= escapeHealthProfileValue($profile['weight'] ?? '') ?>
                            kg
                        </div>
                    </div>

                    <div class="col-md-6">
                        <strong>Allergies:</strong>
                        <div>
                            <?= escapeHealthProfileValue(
                                $profile['allergies'] ?? 'None'
                            ) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <strong>Chronic Diseases:</strong>
                        <div>
                            <?= escapeHealthProfileValue(
                                $profile['chronic_diseases'] ?? 'None'
                            ) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <strong>Address:</strong>
                        <div>
                            <?= escapeHealthProfileValue(
                                $profile['address'] ?? 'Not provided'
                            ) ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <strong>Senior Mode:</strong>
                        <div>
                            <?= !empty($profile['is_senior_mode'])
                                ? 'Enabled'
                                : 'Disabled' ?>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <a href="/SOMO/public/index.php?action=edit-health-profile"
                        class="btn btn-primary rounded-pill px-4">

                        Edit Health Profile
                    </a>
                </div>

            <?php else: ?>

                <p class="text-muted mb-4">
                    Create your health profile by entering the following information.
                </p>

                <form method="POST"
                    action="/SOMO/public/index.php?action=health-profile">

                    <div class="mb-3">
                        <label for="date_of_birth"
                            class="form-label fw-bold">

                            Date of Birth
                        </label>

                        <input type="date"
                            id="date_of_birth"
                            name="date_of_birth"
                            class="form-control"
                            required>
                    </div>

                    <div class="mb-3">
                        <label for="gender"
                            class="form-label fw-bold">

                            Gender
                        </label>

                        <select id="gender"
                            name="gender"
                            class="form-select"
                            required>

                            <option value="">
                                Select gender
                            </option>

                            <option value="male">
                                Male
                            </option>

                            <option value="female">
                                Female
                            </option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="height"
                            class="form-label fw-bold">

                            Height in centimeters
                        </label>

                        <input type="number"
                            id="height"
                            name="height"
                            class="form-control"
                            step="0.01"
                            min="1"
                            required>
                    </div>

                    <div class="mb-3">
                        <label for="weight"
                            class="form-label fw-bold">

                            Weight in kilograms
                        </label>

                        <input type="number"
                            id="weight"
                            name="weight"
                            class="form-control"
                            step="0.01"
                            min="1"
                            required>
                    </div>

                    <div class="mb-3">
                        <label for="allergies"
                            class="form-label fw-bold">

                            Allergies
                        </label>

                        <textarea id="allergies"
                            name="allergies"
                            class="form-control"
                            rows="4"
                            placeholder="Write any allergies, or write None"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="chronic_diseases"
                            class="form-label fw-bold">

                            Chronic Diseases
                        </label>

                        <textarea id="chronic_diseases"
                            name="chronic_diseases"
                            class="form-control"
                            rows="4"
                            placeholder="Write any chronic diseases, or write None"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="address"
                            class="form-label fw-bold">

                            Address
                        </label>

                        <textarea id="address"
                            name="address"
                            class="form-control"
                            rows="3"></textarea>
                    </div>

                    <div class="form-check mb-4">
                        <input type="checkbox"
                            id="is_senior_mode"
                            name="is_senior_mode"
                            value="1"
                            class="form-check-input">

                        <label for="is_senior_mode"
                            class="form-check-label">

                            Enable senior citizen mode
                        </label>
                    </div>

                    <button type="submit"
                        class="btn btn-primary rounded-pill px-4">

                        Save Health Profile
                    </button>
                </form>

            <?php endif; ?>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js">
    </script>

</body>

</html>