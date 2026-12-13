<?php
if (!isset($user) || !is_array($user)) {
    $user = [];
}

if (!isset($profile) || !is_array($profile)) {
    $profile = [];
}

function escapeProfileValue(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$fullName = trim((string) ($user['full_name'] ?? ''));

if ($fullName === '') {
    $fullName = 'اسم المريض';
}

$email = trim((string) ($user['email'] ?? ''));

if ($email === '') {
    $email = 'غير مسجل';
}

$phoneNumber = trim((string) ($user['phone_number'] ?? ''));

if ($phoneNumber === '') {
    $phoneNumber = 'غير مسجل';
}

$dateOfBirth = trim((string) ($profile['date_of_birth'] ?? ''));

$ageText = 'غير مسجل';

if ($dateOfBirth !== '') {
    try {
        $birthDate = new DateTime($dateOfBirth);
        $today = new DateTime();

        $age = $today->diff($birthDate)->y;

        $ageText = $age . ' سنة';
    } catch (Exception $exception) {
        $ageText = 'غير مسجل';
    }
}

$gender = trim((string) ($profile['gender'] ?? ''));

$genderText = match ($gender) {
    'male' => 'ذكر',
    'female' => 'أنثى',
    default => 'غير مسجل'
};

$height = $profile['height'] ?? null;
$weight = $profile['weight'] ?? null;

$heightText = (
    $height !== null &&
    $height !== ''
)
    ? number_format((float) $height, 2) . ' cm'
    : 'غير مسجل';

$weightText = (
    $weight !== null &&
    $weight !== ''
)
    ? number_format((float) $weight, 2) . ' kg'
    : 'غير مسجل';

$allergies = trim((string) ($profile['allergies'] ?? ''));

if ($allergies === '') {
    $allergies = 'لا توجد بيانات';
}

$chronicDiseases = trim(
    (string) ($profile['chronic_diseases'] ?? '')
);

if ($chronicDiseases === '') {
    $chronicDiseases = 'لا توجد بيانات';
}

$address = trim((string) ($profile['address'] ?? ''));

if ($address === '') {
    $address = 'غير مسجل';
}

$seniorModeText = !empty($profile['is_senior_mode'])
    ? 'مفعّل'
    : 'غير مفعّل';

$bloodTypeText = 'غير مسجلة';
$healthStatusText = 'غير محددة';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Somo, Cura - الملف الشخصي للمريض</title>

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
        rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet"
        href="/SOMO/public/css/style.css">
</head>

<body class="patient-profile-page">

    <div class="wow-backdrop" aria-hidden="true">
        <div class="aurora-orb aurora-1"></div>
        <div class="aurora-orb aurora-2"></div>
        <div class="aurora-orb aurora-3"></div>
        <div class="tech-mesh"></div>

        <svg class="ecg-layer"
            viewBox="0 0 1440 180"
            preserveAspectRatio="none">

            <defs>
                <linearGradient id="pulseGrad"
                    x1="0%"
                    y1="0%"
                    x2="100%"
                    y2="0%">

                    <stop offset="0%"
                        stop-color="#db2777"
                        stop-opacity="0.1" />

                    <stop offset="50%"
                        stop-color="#db2777"
                        stop-opacity="0.85" />

                    <stop offset="100%"
                        stop-color="#9333ea"
                        stop-opacity="0.2" />
                </linearGradient>
            </defs>

            <path class="ecg-path"
                fill="none"
                stroke="url(#pulseGrad)"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M0,95 L220,95 L255,95 L278,42 L305,142 L332,25 L356,125 L378,95 L660,95 L695,95 L718,48 L745,138 L772,32 L796,120 L818,95 L1120,95 L1155,95 L1178,45 L1205,140 L1232,28 L1256,122 L1278,95 L1440,95" />

            <circle cx="332"
                cy="25"
                r="4"
                fill="#db2777"
                opacity="0.65" />

            <circle cx="772"
                cy="32"
                r="4"
                fill="#db2777"
                opacity="0.65" />

            <circle cx="1232"
                cy="28"
                r="4"
                fill="#9333ea"
                opacity="0.65" />
        </svg>
    </div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">

                <div class="mb-3">
                    <a href="/SOMO/public/index.php?action=dashboard"
                        class="btn btn-outline-secondary btn-sm rounded-pill px-3">

                        <i class="bi bi-arrow-right me-1"></i>
                        العودة إلى لوحة التحكم
                    </a>
                </div>

                <div class="card-custom">

                    <div class="text-center">
                        <div class="profile-avatar">
                            <i class="bi bi-person-fill"></i>
                        </div>

                        <h3 class="fw-bold text-dark mb-1"
                            id="profile-name">

                            <?= escapeProfileValue($fullName); ?>
                        </h3>

                        <p class="text-muted small">
    المستخدم:
    <?= escapeProfileValue($user['user_name'] ?? 'غير معروف'); ?>
</p>
                    </div>

                    <hr class="my-4 text-muted opacity-25">

                    <h5 class="fw-bold mb-3"
                        style="color: #db2777;">

                        <i class="bi bi-info-circle me-2"></i>
                        المعلومات الشخصية والطبية
                    </h5>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    البريد الإلكتروني
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($email); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    رقم الهاتف
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($phoneNumber); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    فصيلة الدم
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($bloodTypeText); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    العمر
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($ageText); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    الجنس
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($genderText); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    الطول
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($heightText); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    الوزن
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($weightText); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    الحساسية
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($allergies); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    الأمراض المزمنة
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($chronicDiseases); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    العنوان
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($address); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    Senior Mode
                                </span>

                                <strong class="text-dark">
                                    <?= escapeProfileValue($seniorModeText); ?>
                                </strong>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted small d-block">
                                    الحالة الصحية العامة
                                </span>

                                <strong class="text-secondary">
                                    <?= escapeProfileValue($healthStatusText); ?>
                                </strong>
                            </div>
                        </div>
                    </div>

                    <div class="text-center">
                        <a href="/SOMO/public/index.php?action=edit-health-profile"
                            class="btn btn-custom-pink px-4">

                            <i class="bi bi-pencil-square me-1"></i>
                            تعديل الملف الصحي
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js">
    </script>

    <script src="/SOMO/public/js/main.js"></script>

</body>

</html>