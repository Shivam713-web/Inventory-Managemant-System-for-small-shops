<?php
require_once __DIR__ . '/../config.php';
require_auth();

$pdo = db();

// Get stats
$stats = $pdo->query('SELECT COUNT(*) AS total_sales, COALESCE(SUM(quantity),0) AS total_quantity, 
                      COALESCE(SUM(total_amount),0) AS total_revenue, COALESCE(AVG(total_amount),0) AS avg_sale_amount 
                      FROM sales')->fetch();

// Get sales
$startDate = $_GET['startDate'] ?? null;
$endDate = $_GET['endDate'] ?? null;

$sql = "SELECT s.*, p.name AS product_name, u.username AS sales_person
        FROM sales s JOIN products p ON p.id = s.product_id
        LEFT JOIN users u ON u.id = s.user_id WHERE 1=1";
$params = [];

if ($startDate) {
    $sql .= " AND DATE(s.sale_date) >= :start";
    $params[':start'] = $startDate;
}
if ($endDate) {
    $sql .= " AND DATE(s.sale_date) <= :end";
    $params[':end'] = $endDate;
}
$sql .= " ORDER BY s.sale_date DESC LIMIT 1000";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main style="padding:20px;">
    <div class="container" style="color: #111827 !important;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="color: #111827 !important;">Sales</h1>
            <button onclick="showSaleModal()" class="btn btn-primary">Record Sale</button>
        </div>

        <!-- Stats Cards -->
        <div class="dashboard-stats" style="margin-bottom: 30px;">
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_sales'] ?></div>
                <div class="stat-label">Total Sales</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $stats['total_quantity'] ?></div>
                <div class="stat-label">Total Quantity</div>
            </div>
            <div class="stat-card">
                <div class="stat-value text-success">₹<?= number_format($stats['total_revenue'], 2) ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">₹<?= number_format($stats['avg_sale_amount'], 2) ?></div>
                <div class="stat-label">Average Sale</div>
            </div>
        </div>

        <!-- Filter -->
        <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px;">
            <input type="date" name="startDate" value="<?= htmlspecialchars($startDate ?? '') ?>" class="form-control">
            <input type="date" name="endDate" value="<?= htmlspecialchars($endDate ?? '') ?>" class="form-control">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="/inventory_management_system/php_xampp/views/sales.php" class="btn btn-outline">Clear</a>
        </form>

        <div class="table-container">
            <table class="sortable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Total Amount</th>
                        <th>Sales Person</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td><?= date('Y-m-d H:i', strtotime($sale['sale_date'])) ?></td>
                        <td><?= htmlspecialchars($sale['product_name']) ?></td>
                        <td><?= $sale['quantity'] ?></td>
                        <td>₹<?= number_format($sale['unit_price'], 2) ?></td>
                        <td>₹<?= number_format($sale['total_amount'], 2) ?></td>
                        <td><?= htmlspecialchars($sale['sales_person'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<footer style="text-align: center; padding: 20px; margin-top: 40px; border-top: 1px solid #e5e7eb;">
    <p style="color: #6b7280; margin-bottom: 10px;">Made in India 🇮🇳</p>
    <p style="color: #6b7280;">© 2024 Utsav Raj. All rights reserved.</p>
</footer>

<!-- Sale Modal -->
<div id="saleModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 30px; border-radius: 12px; max-width: 500px; width: 90%;">
        <h3 style="margin-bottom: 20px;">Record New Sale</h3>
        <form id="saleForm">
            <div class="form-group">
                <label for="product_id">Product</label>
                <select id="product_id" name="product_id" required class="form-control"></select>
            </div>
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" required min="1" class="form-control">
            </div>
            <div class="form-group">
                <label for="unit_price">Unit Price</label>
                <input type="number" id="unit_price" name="unit_price" required step="0.01" min="0" class="form-control">
            </div>
            <div class="form-actions">
                <button type="button" onclick="closeSaleModal()" class="btn btn-outline">Cancel</button>
                <button type="submit" class="btn btn-primary">Record Sale</button>
            </div>
        </form>
    </div>
</div>

<script>
async function showSaleModal() {
    // Load products
    const response = await fetch('/inventory_management_system/php_xampp/api/products.php', { credentials: 'include' });
    const products = await response.json();
    
    const select = document.getElementById('product_id');
    select.innerHTML = '<option value="">Select Product</option>';
    products.forEach(p => {
        const option = document.createElement('option');
        option.value = p.id;
        option.textContent = `${p.name} (Stock: ${p.stock_quantity || 0})`;
        option.dataset.price = p.unit_price;
        select.appendChild(option);
    });
    
    select.addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        if (selected.dataset.price) {
            document.getElementById('unit_price').value = selected.dataset.price;
        }
    });
    
    document.getElementById('saleModal').style.display = 'flex';
}

function closeSaleModal() {
    document.getElementById('saleModal').style.display = 'none';
}

document.getElementById('saleForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = {
        product_id: parseInt(formData.get('product_id')),
        quantity: parseInt(formData.get('quantity')),
        unit_price: parseFloat(formData.get('unit_price'))
    };
    
    try {
        const response = await fetch('/inventory_management_system/php_xampp/api/sales.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
            credentials: 'include'
        });
        
        if (response.ok) {
            location.reload();
        } else {
            const result = await response.json();
            alert(result.error || 'Error recording sale');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
});
</script>
</body>
</html>
