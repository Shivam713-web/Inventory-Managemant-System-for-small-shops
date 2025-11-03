<?php
$currentUser = $_SESSION['user'] ?? null;
?>
<header class="bg-blue-600 text-white p-4 flex justify-between items-center">
    <h1 class="text-xl font-bold">MP IMS</h1>
    <nav class="space-x-4">
        <?php if ($currentUser): ?>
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
