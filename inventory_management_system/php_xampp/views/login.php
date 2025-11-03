<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/login.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1 class="login-title">Welcome Back</h1>
            <p class="login-subtitle">Sign in to your account</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <li><?= htmlspecialchars($_GET['error']) ?></li>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="/inventory_management_system/php_xampp/api/auth.php?action=login" class="login-form" id="loginForm">
            <div class="form-group">
                <label for="username">Username or Email</label>
                <input id="username" type="text" name="username" required autofocus placeholder="Enter your username or email">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required placeholder="Enter your password">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg login-btn">
                    Sign In
                </button>
            </div>
        </form>

        <div class="register-container">
            <p class="register-text">
                Don't have an account? 
                <a href="/inventory_management_system/php_xampp/views/register.php" class="register-link">Create one here</a>
            </p>
        </div>
    </div>

    <script>
        // Form will submit normally, but we can add AJAX as fallback
        // The PHP backend handles both form POST and JSON POST
    </script>
</body>
</html>
