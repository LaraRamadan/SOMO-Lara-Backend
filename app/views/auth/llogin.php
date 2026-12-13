<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Somo, Cura - Login</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="/SOMO/public/css/style.css"
    >
</head>

<body class="login-page">

    <div class="wow-backdrop" aria-hidden="true">
        <div class="aurora-orb aurora-1"></div>
        <div class="aurora-orb aurora-2"></div>
        <div class="aurora-orb aurora-3"></div>
        <div class="tech-mesh"></div>

        <svg
            class="ecg-layer"
            viewBox="0 0 1440 180"
            preserveAspectRatio="none"
        >
            <defs>
                <linearGradient
                    id="pulseGrad"
                    x1="0%"
                    y1="0%"
                    x2="100%"
                    y2="0%"
                >
                    <stop
                        offset="0%"
                        stop-color="#db2777"
                        stop-opacity="0.1"
                    />

                    <stop
                        offset="50%"
                        stop-color="#db2777"
                        stop-opacity="0.85"
                    />

                    <stop
                        offset="100%"
                        stop-color="#9333ea"
                        stop-opacity="0.2"
                    />
                </linearGradient>
            </defs>

            <path
                class="ecg-path"
                fill="none"
                stroke="url(#pulseGrad)"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M0,95 L220,95 L255,95 L278,42 L305,142 L332,25 L356,125 L378,95 L660,95 L695,95 L718,48 L745,138 L772,32 L796,120 L818,95 L1120,95 L1155,95 L1178,45 L1205,140 L1232,28 L1256,122 L1278,95 L1440,95"
            />

            <circle
                cx="332"
                cy="25"
                r="4"
                fill="#db2777"
                opacity="0.65"
            />

            <circle
                cx="772"
                cy="32"
                r="4"
                fill="#db2777"
                opacity="0.65"
            />

            <circle
                cx="1232"
                cy="28"
                r="4"
                fill="#9333ea"
                opacity="0.65"
            />
        </svg>
    </div>

    <div class="main-card">
        <div class="row g-0">

            <div
                class="col-md-5 brand-side d-flex flex-column justify-content-center align-items-center text-center p-4 p-md-5"
            >
                <div class="position-relative z-1">
                    <div class="icon-circle">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </div>

                    <h3 class="fw-bold mb-2">
                        Somo, Cura
                    </h3>

                    <p class="small opacity-75 mb-4">
                        Your Smart Healthcare & Daily Routine Companion
                    </p>

                    <div
                        class="d-flex justify-content-center gap-2 small opacity-90 flex-wrap"
                    >
                        <span
                            class="badge bg-white text-custom-pink rounded-pill px-3 py-2 fw-medium"
                        >
                            <i class="bi bi-shield-check me-1"></i>
                            Secure Care
                        </span>

                        <span
                            class="badge bg-white text-custom-pink rounded-pill px-3 py-2 fw-medium"
                        >
                            <i class="bi bi-activity me-1"></i>
                            AI Insights
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-md-7 p-4 p-md-5">
                <div class="mb-4">
                    <h4 class="fw-bold text-dark mb-1">
                        Welcome Back
                    </h4>

                    <p class="text-muted mb-0">
                        Sign in to continue to your account.
                    </p>
                </div>

                <form
                    method="POST"
                    action="/SOMO/public/index.php?action=login"
                >
                    <div class="mb-3">
                        <label
                            for="email"
                            class="form-label"
                        >
                            Email Address
                        </label>

                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-envelope"></i>
                            </span>

                            <input
                                type="email"
                                class="form-control py-2"
                                id="email"
                                name="email"
                                autocomplete="email"
                                required
                            >
                        </div>
                    </div>

                    <div class="mb-3">
                        <label
                            for="password"
                            class="form-label"
                        >
                            Password
                        </label>

                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-lock"></i>
                            </span>

                            <input
                                type="password"
                                class="form-control py-2"
                                id="password"
                                name="password"
                                autocomplete="current-password"
                                required
                            >
                        </div>
                    </div>

                    <div
                        class="d-flex justify-content-between align-items-center mb-4"
                        style="font-size: 0.8rem;"
                    >
                        <div class="form-check">
                            <input
                                type="checkbox"
                                class="form-check-input"
                                id="rememberMe"
                                name="remember_me"
                                value="1"
                            >

                            <label
                                class="form-check-label text-muted"
                                for="rememberMe"
                            >
                                Remember me
                            </label>
                        </div>

                        <a
                            href="/SOMO/public/index.php?action=forgot-password"
                            class="text-decoration-none"
                            style="color: #db2777; font-size: 0.85rem; font-weight: 600;"
                        >
                            Forgot password?
                        </a>
                    </div>

                    <div class="d-grid gap-2 mb-2">
                        <button
                            type="submit"
                            class="btn btn-custom-pink py-2 fw-bold"
                        >
                            Login
                        </button>
                    </div>

                    <div class="divider-line">
                        <span>Or Continue With</span>
                    </div>

                    <div
                        class="d-flex justify-content-center align-items-center gap-3 mb-3"
                    >
                        <button
                            type="button"
                            class="social-btn"
                            aria-label="Continue with Google"
                            title="Google"
                        >
                            <svg
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    fill="#4285F4"
                                    d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.54-1.14 2.85-2.4 3.72v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.22z"
                                />

                                <path
                                    fill="#34A853"
                                    d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"
                                />

                                <path
                                    fill="#FBBC05"
                                    d="M5.28 15.04c-.24-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V7.32H1.29C.47 8.93 0 10.71 0 12.75s.47 3.82 1.29 5.43l3.99-3.14z"
                                />

                                <path
                                    fill="#EA4335"
                                    d="M12 4.98c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"
                                />
                            </svg>
                        </button>

                        <button
                            type="button"
                            class="social-btn"
                            aria-label="Continue with Facebook"
                            title="Facebook"
                        >
                            <i
                                class="bi bi-facebook fs-5"
                                style="color: #1877F2;"
                            ></i>
                        </button>

                        <button
                            type="button"
                            class="social-btn"
                            aria-label="Continue with Apple"
                            title="Apple"
                        >
                            <i class="bi bi-apple fs-5 text-dark"></i>
                        </button>
                    </div>

                    <div
                        class="text-center"
                        style="font-size: 0.8rem;"
                    >
                        <span class="text-muted">
                            Don't have an account?
                        </span>

                        <a
                            href="/SOMO/public/index.php?action=register"
                            class="link-custom"
                        >
                            Sign Up
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"
    ></script>

    <script src="/SOMO/public/js/main.js"></script>

</body>
</html>