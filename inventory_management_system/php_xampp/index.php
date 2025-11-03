<?php
require_once __DIR__ . '/config.php';
require_auth();

// Fetch dashboard data
$pdo = db();
$stats = [];

// Total products
$row = $pdo->query('SELECT COUNT(*) AS count FROM products')->fetch();
$stats['total_products'] = (int)$row['count'];

// Total revenue
$row = $pdo->query('SELECT COALESCE(SUM(total_amount), 0) AS revenue FROM sales')->fetch();
$stats['total_revenue'] = (float)$row['revenue'];

// Low stock items (threshold: <= 10)
$row = $pdo->query('SELECT COUNT(*) AS count FROM inventory WHERE quantity <= 10')->fetch();
$stats['low_stock_count'] = (int)$row['count'];

// Inventory value
$row = $pdo->query('SELECT COALESCE(SUM(i.quantity * p.unit_price), 0) AS value FROM inventory i JOIN products p ON p.id = i.product_id')->fetch();
$stats['inventory_value'] = (float)$row['value'];

// Recent sales
$row = $pdo->query('SELECT COUNT(*) AS count FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)')->fetch();
$stats['recent_sales'] = (int)$row['count'];

// Low stock items list (threshold: <= 10)
$lowStockItems = $pdo->query('SELECT p.name, i.quantity FROM inventory i JOIN products p ON p.id = i.product_id WHERE i.quantity <= 10 ORDER BY i.quantity ASC LIMIT 10')->fetchAll();

// Recent sales
$recentSales = $pdo->query('SELECT p.name, s.quantity, s.total_amount, s.sale_date FROM sales s JOIN products p ON p.id = s.product_id ORDER BY s.sale_date DESC LIMIT 10')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/views/header.php'; ?>
<main style="padding:20px;">
    <div class="container animate-fade-in" style="color: #111827 !important;">
        <h1 class="text-3xl font-bold mb-8 text-center" style="color: #111827 !important;">Dashboard Overview</h1>

        <!-- Dashboard Stats Cards -->
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-value" style="color: #111827 !important;"><?= $stats['total_products'] ?></div>
                <div class="stat-label" style="color: #6b7280 !important;">Total Products</div>
            </div>
            <div class="stat-card">
                <div class="stat-value text-success" style="color: #16a34a !important;">₹<?= number_format($stats['total_revenue'], 2) ?></div>
                <div class="stat-label" style="color: #6b7280 !important;">Total Revenue</div>
            </div>
            <div class="stat-card">
                <div class="stat-value text-error" style="color: #dc2626 !important;"><?= $stats['low_stock_count'] ?></div>
                <div class="stat-label" style="color: #6b7280 !important;">Low Stock Items</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #111827 !important;">₹<?= number_format($stats['inventory_value'], 2) ?></div>
                <div class="stat-label" style="color: #6b7280 !important;">Inventory Value</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #111827 !important;"><?= $stats['recent_sales'] ?></div>
                <div class="stat-label" style="color: #6b7280 !important;">Recent Sales (30 days)</div>
            </div>
        </div>

        <!-- Low Stock Items -->
        <div class="table-container">
            <h2 class="text-xl font-semibold mb-6 text-center" style="color: #111827 !important;">Low Stock Items</h2>
            <?php if (count($lowStockItems) > 0): ?>
            <table class="sortable">
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Quantity</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lowStockItems as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td>
                            <span class="status-badge status-low-stock">Low Stock</span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📦</div>
                <h3>No Low Stock Items</h3>
                <p>All items are well stocked!</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recent Sales -->
        <div class="table-container">
            <h2 class="text-xl font-semibold mb-6 text-center" style="color: #111827 !important;">Recent Sales</h2>
            <?php if (count($recentSales) > 0): ?>
            <table class="sortable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentSales as $sale): ?>
                    <tr>
                        <td><?= htmlspecialchars($sale['name']) ?></td>
                        <td><?= $sale['quantity'] ?></td>
                        <td>₹<?= number_format($sale['total_amount'], 2) ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($sale['sale_date'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📊</div>
                <h3>No Recent Sales</h3>
                <p>No sales recorded recently.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>
<footer style="text-align: center; padding: 20px; margin-top: 40px; border-top: 1px solid #e5e7eb;">
    <p style="color: #6b7280; margin-bottom: 10px;">Made in India 🇮🇳</p>
    <p style="color: #6b7280;">© 2024 Utsav Raj. All rights reserved.</p>
</footer>
</body>
</html>
