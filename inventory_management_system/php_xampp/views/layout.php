<?php
// Session is already started in config.php, no need to start again
$isLoggedIn = isset($_SESSION['user']);
$currentUser = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IMS - Inventory Management System</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
</head>
<body>
<header class="bg-blue-600 text-white p-4 flex justify-between items-center">
    <h1 class="text-xl font-bold">MP IMS</h1>
    <nav class="space-x-4">
        <?php if ($isLoggedIn): ?>
            <a href="/inventory_management_system/php_xampp/index.php" class="hover:underline">Dashboard</a>
            <a href="/inventory_management_system/php_xampp/views/products.php" class="hover:underline">Products</a>
            <a href="/inventory_management_system/php_xampp/views/inventory.php" class="hover:underline">Inventory</a>
            <a href="/inventory_management_system/php_xampp/views/sales.php" class="hover:underline">Sales</a>
            <a href="/inventory_management_system/php_xampp/views/analytics.php" class="hover:underline">Analytics</a>
            <a href="/inventory_management_system/php_xampp/views/alerts.php" class="hover:underline">Alerts</a>
            <span class="text-blue-200"><?= htmlspecialchars($currentUser['username']) ?></span>
            <a href="/inventory_management_system/php_xampp/api/auth.php?action=logout" class="hover:underline">Logout</a>
        <?php else: ?>
            <a href="/inventory_management_system/php_xampp/views/login.php" class="hover:underline">Login</a>
            <a href="/inventory_management_system/php_xampp/views/register.php" class="hover:underline">Register</a>
        <?php endif; ?>
    </nav>
</header>

<?php if (isset($_SESSION['success'])): ?>
    <div style="background: #d4edda; color: #155724; padding: 10px; margin: 15px; border-radius: 5px;">
        <?= htmlspecialchars($_SESSION['success']) ?>
        <?php unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div style="background: #f8d7da; color: #721c24; padding: 10px; margin: 15px; border-radius: 5px;">
        <?= htmlspecialchars($_SESSION['error']) ?>
        <?php unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<main style="padding:20px;">
    <?php echo $content ?? ''; ?>
</main>
</body>
</html>
