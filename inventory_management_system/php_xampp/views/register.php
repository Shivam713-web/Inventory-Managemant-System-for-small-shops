<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - IMS</title>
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
            <h1 class="login-title">Create Account</h1>
            <p class="login-subtitle">Sign up for a new account</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <ul class="error-list">
                    <li><?= htmlspecialchars($_GET['error']) ?></li>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="/inventory_management_system/php_xampp/api/auth.php?action=register" class="login-form" id="registerForm">
            <div class="form-group">
                <label for="username">Username</label>
                <input id="username" type="text" name="username" required autofocus placeholder="Enter your username" minlength="3">
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" required placeholder="Enter your email">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required placeholder="Enter your password" minlength="6">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg login-btn">
                    Register
                </button>
            </div>
        </form>

        <div class="register-container">
            <p class="register-text">
                Already have an account? 
                <a href="/inventory_management_system/php_xampp/views/login.php" class="register-link">Sign in here</a>
            </p>
        </div>
    </div>

    <script>
        // Form submits normally to PHP backend
    </script>
</body>
</html>
