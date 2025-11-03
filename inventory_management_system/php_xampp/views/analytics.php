<?php
require_once __DIR__ . '/../config.php';
require_auth();

$pdo = db();
$period = $_GET['period'] ?? 'week';

// Dashboard metrics
$metrics = [];
$row = $pdo->query('SELECT COALESCE(SUM(total_amount),0) AS total_revenue FROM sales')->fetch();
$metrics['total_revenue'] = (float)$row['total_revenue'];

$row = $pdo->query('SELECT COUNT(*) AS total_products FROM products')->fetch();
$metrics['total_products'] = (int)$row['total_products'];

$row = $pdo->query('SELECT COUNT(*) AS low_stock_count FROM inventory WHERE quantity <= 10')->fetch();
$metrics['low_stock_count'] = (int)$row['low_stock_count'];

$row = $pdo->query('SELECT COALESCE(SUM(i.quantity * p.unit_price),0) AS inventory_value FROM inventory i JOIN products p ON p.id = i.product_id')->fetch();
$metrics['inventory_value'] = (float)$row['inventory_value'];

// Top products
$topProducts = $pdo->query('SELECT p.name, SUM(s.quantity) AS total_sold, SUM(s.total_amount) AS revenue
                            FROM sales s JOIN products p ON p.id = s.product_id
                            GROUP BY p.id, p.name ORDER BY total_sold DESC LIMIT 10')->fetchAll();

// Sales trends
if ($period === 'day') {
    $trends = $pdo->query("SELECT DATE(sale_date) AS period, COUNT(*) AS sales_count, SUM(total_amount) AS revenue
                           FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                           GROUP BY DATE(sale_date) ORDER BY period ASC")->fetchAll();
} elseif ($period === 'month') {
    $trends = $pdo->query("SELECT DATE_FORMAT(sale_date,'%Y-%m') AS period, COUNT(*) AS sales_count, SUM(total_amount) AS revenue
                           FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                           GROUP BY DATE_FORMAT(sale_date,'%Y-%m') ORDER BY period ASC")->fetchAll();
} else {
    $trends = $pdo->query("SELECT DATE_FORMAT(sale_date,'%x-%v') AS period, COUNT(*) AS sales_count, SUM(total_amount) AS revenue
                           FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                           GROUP BY DATE_FORMAT(sale_date,'%x-%v') ORDER BY period ASC")->fetchAll();
}

// Category performance
$categories = $pdo->query("SELECT p.category, COUNT(DISTINCT s.product_id) AS product_count, SUM(s.quantity) AS total_sold,
                          SUM(s.total_amount) AS revenue
                          FROM sales s JOIN products p ON p.id = s.product_id
                          WHERE p.category IS NOT NULL GROUP BY p.category ORDER BY revenue DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main style="padding:20px;">
    <div class="container" style="color: #111827 !important;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="color: #111827 !important;">Analytics & Reports</h1>
            <select id="period" onchange="window.location.href='?period='+this.value" class="form-control" style="width: auto;">
                <option value="day" <?= $period === 'day' ? 'selected' : '' ?>>Daily</option>
                <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Weekly</option>
                <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Monthly</option>
            </select>
        </div>

        <!-- Metrics -->
        <div class="dashboard-stats" style="margin-bottom: 30px;">
            <div class="stat-card">
                <div class="stat-value text-success">₹<?= number_format($metrics['total_revenue'], 2) ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $metrics['total_products'] ?></div>
                <div class="stat-label">Total Products</div>
            </div>
            <div class="stat-card">
                <div class="stat-value text-error"><?= $metrics['low_stock_count'] ?></div>
                <div class="stat-label">Low Stock Items</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">₹<?= number_format($metrics['inventory_value'], 2) ?></div>
                <div class="stat-label">Inventory Value</div>
            </div>
        </div>

        <!-- Sales Trends Chart -->
        <div class="chart-container">
            <h2 class="text-xl font-semibold mb-6 text-center">Sales Trends</h2>
            <canvas id="trendsChart" width="600" height="300"></canvas>
        </div>

        <!-- Top Products -->
        <div class="table-container" style="margin-top: 30px;">
            <h2 class="text-xl font-semibold mb-6 text-center">Top Selling Products</h2>
            <table class="sortable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Units Sold</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topProducts as $product): ?>
                    <tr>
                        <td><?= htmlspecialchars($product['name']) ?></td>
                        <td><?= $product['total_sold'] ?></td>
                        <td>₹<?= number_format($product['revenue'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Category Performance -->
        <?php if (count($categories) > 0): ?>
        <div class="table-container" style="margin-top: 30px;">
            <h2 class="text-xl font-semibold mb-6 text-center">Category Performance</h2>
            <table class="sortable">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Products</th>
                        <th>Units Sold</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?= htmlspecialchars($cat['category']) ?></td>
                        <td><?= $cat['product_count'] ?></td>
                        <td><?= $cat['total_sold'] ?></td>
                        <td>₹<?= number_format($cat['revenue'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
const trendsData = <?= json_encode($trends) ?>;
const ctx = document.getElementById('trendsChart');

if (ctx && trendsData && trendsData.length > 0) {
    const chart = new Chart(ctx.getContext('2d'), {
        type: 'line',
        data: {
            labels: trendsData.map(d => d.period || ''),
            datasets: [{
                label: 'Sales Count',
                data: trendsData.map(d => parseInt(d.sales_count) || 0),
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.1
            }, {
                label: 'Revenue (₹)',
                data: trendsData.map(d => parseFloat(d.revenue) || 0),
                borderColor: 'rgb(34, 197, 94)',
                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                tension: 0.1,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { position: 'top' },
                title: { display: true, text: 'Sales Trends' }
            },
            scales: {
                y: { 
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                },
                y1: { 
                    type: 'linear', 
                    position: 'right', 
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₹' + value.toLocaleString('en-IN');
                        }
                    }
                }
            }
        }
    });
} else {
    // Show empty state if no data
    if (ctx && ctx.parentElement) {
        ctx.parentElement.innerHTML = '<div style="text-align: center; padding: 40px; color: #6b7280;"><p>No sales data available yet. Record some sales to see trends here.</p></div>';
    }
}
</script>
</body>
</html>
