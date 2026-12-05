<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'config/db.php';

// এখানে তোমার university এর নাম লেখো
$uniName = 'Northern University Bangladesh';

// আগে থেকেই login করা থাকলে সরাসরি dashboard এ পাঠাও
if (!empty($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);

        $_SESSION['user_id']  = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];

        header("Location: dashboard.php");
        exit;
    }

    $error = 'Username বা password ভুল হয়েছে।';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | Student Course Management System</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
html, body {
    height: 100%;
    margin: 0;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body {
    position: relative;
    overflow: hidden;
    background: #0f172a;
}

/* ---------- Slideshow ---------- */
.slide {
    position: absolute;
    inset: 0;
    opacity: 0;
    background-size: cover;
    background-position: center;
    animation: slideShow 18s infinite;
}

/* ছবি থাকলে ছবি দেখাবে, না থাকলে gradient */
.slide.s1 {
    background-image: url('images/campus1.jpg'),
                      linear-gradient(135deg, #172554, #1d4ed8);
    animation-delay: 0s;
}
.slide.s2 {
    background-image: url('images/campus2.jpg'),
                      linear-gradient(135deg, #1e1b4b, #4338ca);
    animation-delay: 6s;
}
.slide.s3 {
    background-image: url('images/campus3.jpg'),
                      linear-gradient(135deg, #0c4a6e, #0e7490);
    animation-delay: 12s;
}

@keyframes slideShow {
    0%   { opacity: 0; transform: scale(1); }
    8%   { opacity: 1; }
    33%  { opacity: 1; }
    41%  { opacity: 0; transform: scale(1.08); }
    100% { opacity: 0; transform: scale(1.08); }
}

/* ছবির উপর গাঢ় ছায়া, যাতে লেখা পড়া যায় */
.overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(15,23,42,.55), rgba(15,23,42,.75));
}

/* ---------- Content ---------- */
.page {
    position: relative;
    z-index: 2;
    min-height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 24px;
    overflow-y: auto;
}

.brand {
    text-align: center;
    color: white;
    margin-bottom: 26px;
}

.brand .icon { font-size: 52px; }

.brand h1 {
    font-size: 30px;
    font-weight: 700;
    margin: 8px 0 4px;
    letter-spacing: .3px;
}

.brand p {
    margin: 0;
    color: #cbd5e1;
    font-size: 15px;
}

/* Glass login card */
.login-card {
    width: 100%;
    max-width: 400px;
    background: rgba(255,255,255,.14);
    border: 1px solid rgba(255,255,255,.28);
    border-radius: 14px;
    padding: 32px 30px;
    color: white;
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    box-shadow: 0 10px 40px rgba(0,0,0,.35);
}

.login-card h2 {
    font-weight: 700;
    font-size: 24px;
    margin-bottom: 4px;
}

.login-card .sub {
    color: #dbeafe;
    font-size: 14px;
    margin-bottom: 22px;
}

.form-label {
    font-weight: 600;
    font-size: 14px;
    color: #e2e8f0;
}

.input-group-text,
.toggle-btn {
    background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.28);
    color: #e2e8f0;
}

.input-group-text { border-right: 0; }
.toggle-btn { border-left: 0; }

.form-control {
    background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.28);
    border-left: 0;
    color: white;
    padding: 11px 12px;
}

.form-control::placeholder { color: #cbd5e1; }

.form-control:focus {
    background: rgba(255,255,255,.22);
    color: white;
    box-shadow: none;
    border-color: #93c5fd;
}

.input-group:focus-within .input-group-text,
.input-group:focus-within .toggle-btn {
    border-color: #93c5fd;
}

.btn-login {
    background: #2563eb;
    color: white;
    padding: 12px;
    font-weight: 600;
    border: 0;
    border-radius: 8px;
    margin-top: 6px;
}

.btn-login:hover {
    background: #1d4ed8;
    color: white;
}

.register-link {
    text-align: center;
    margin-top: 20px;
    font-size: 14px;
    color: #dbeafe;
}

.register-link a {
    color: white;
    font-weight: 600;
    text-decoration: none;
}

.register-link a:hover { text-decoration: underline; }

.alert-glass {
    background: rgba(239,68,68,.25);
    border: 1px solid rgba(252,165,165,.6);
    color: #fff;
    border-radius: 8px;
    padding: 9px 12px;
    font-size: 14px;
    margin-bottom: 16px;
}

.footer-note {
    margin-top: 22px;
    color: #94a3b8;
    font-size: 13px;
    text-align: center;
}

@media (max-width: 480px) {
    .brand h1 { font-size: 24px; }
    .login-card { padding: 26px 20px; }
}
</style>
</head>

<body>

<!-- Slideshow background -->
<div class="slide s1"></div>
<div class="slide s2"></div>
<div class="slide s3"></div>
<div class="overlay"></div>

<div class="page">

    <div class="brand">
        <div class="icon"><i class="bi bi-mortarboard-fill"></i></div>
        <h1><?= htmlspecialchars($uniName) ?></h1>
        <p>Student Course Management System</p>
    </div>

    <div class="login-card">

        <h2>Sign In</h2>
        <p class="sub">Enter your credentials to access your account.</p>

        <?php if ($error): ?>
            <div class="alert-glass">
                <i class="bi bi-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">

            <div class="mb-3">
                <label class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control"
                           placeholder="Enter your username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="password"
                           class="form-control"
                           placeholder="Enter your password" required>
                    <button type="button" class="toggle-btn px-3" onclick="togglePassword()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-login w-100">Sign In</button>

        </form>

        <div class="register-link">
            Don't have an account?
            <a href="register.php">Register here</a>
        </div>

    </div>

    <div class="footer-note">
        &copy; <?= date('Y') ?> <?= htmlspecialchars($uniName) ?>
    </div>

</div>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon  = document.getElementById('eyeIcon');

    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>

</body>
</html>