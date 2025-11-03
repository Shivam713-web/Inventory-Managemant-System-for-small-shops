<?php
require_once __DIR__ . '/../config.php';
require_auth();

$pdo = db();
$search = $_GET['search'] ?? '';
$products = [];

if ($search) {
    $stmt = $pdo->prepare("SELECT p.*, COALESCE(i.quantity,0) AS stock_quantity 
                           FROM products p LEFT JOIN inventory i ON p.id = i.product_id 
                           WHERE p.name LIKE :search ORDER BY p.created_at DESC");
    $stmt->execute([':search' => "%{$search}%"]);
    $products = $stmt->fetchAll();
} else {
    $products = $pdo->query("SELECT p.*, COALESCE(i.quantity,0) AS stock_quantity 
                             FROM products p LEFT JOIN inventory i ON p.id = i.product_id 
                             ORDER BY p.created_at DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main style="padding:20px;">
    <div class="container" style="color: #111827 !important;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="color: #111827 !important;">Products</h1>
            <div style="display: flex; gap: 10px;">
                <a href="/inventory_management_system/php_xampp/views/products_create.php" class="btn btn-primary">Add New Product</a>
            </div>
        </div>

        <div class="search-container">
            <form method="GET" style="display: flex; gap: 10px; margin-bottom: 20px;">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                       placeholder="Search products..." class="search-input" style="flex: 1; padding: 10px; border: 2px solid #e5e7eb; border-radius: 8px;">
                <button type="submit" class="btn btn-primary">Search</button>
            </form>
        </div>

        <div class="table-container">
            <table class="sortable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): 
                        $status = $product['stock_quantity'] <= 10 ? 'low' : 'normal';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($product['name']) ?></td>
                        <td><?= htmlspecialchars($product['category'] ?? '-') ?></td>
                        <td>₹<?= number_format($product['unit_price'], 2) ?></td>
                        <td><?= $product['stock_quantity'] ?></td>
                        <td>
                            <?php if ($status === 'low'): ?>
                                <span class="status-badge status-low-stock">Low Stock</span>
                            <?php else: ?>
                                <span class="status-badge status-active">In Stock</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/inventory_management_system/php_xampp/views/products_edit.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                            <button onclick="deleteProduct(<?= $product['id'] ?>)" class="btn btn-sm btn-danger">Delete</button>
                        </td>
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

<script>
// Table sorting functionality
document.addEventListener('DOMContentLoaded', function() {
    const table = document.querySelector('.sortable');
    if (!table) return;
    
    const headers = table.querySelectorAll('thead th');
    headers.forEach((header, index) => {
        header.style.cursor = 'pointer';
        header.style.userSelect = 'none';
        
        // Add arrow indicator
        const arrow = document.createElement('span');
        arrow.textContent = ' ↕';
        arrow.style.opacity = '0.5';
        arrow.style.marginLeft = '5px';
        header.appendChild(arrow);
        
        header.addEventListener('click', () => {
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            // Determine sort direction
            const currentClass = header.className;
            const isAsc = currentClass.includes('sort-asc');
            
            // Remove all sort classes
            headers.forEach(h => {
                h.className = h.className.replace(/sort-(asc|desc)/g, '').trim();
                h.querySelector('span').textContent = ' ↕';
            });
            
            // Sort rows
            rows.sort((a, b) => {
                const aText = a.cells[index] ? a.cells[index].textContent.trim() : '';
                const bText = b.cells[index] ? b.cells[index].textContent.trim() : '';
                
                // Try numeric comparison first
                const aNum = parseFloat(aText.replace(/[^\d.-]/g, ''));
                const bNum = parseFloat(bText.replace(/[^\d.-]/g, ''));
                
                if (!isNaN(aNum) && !isNaN(bNum)) {
                    return isAsc ? bNum - aNum : aNum - bNum;
                }
                
                // String comparison
                return isAsc 
                    ? bText.localeCompare(aText)
                    : aText.localeCompare(bText);
            });
            
            // Clear tbody and re-append sorted rows
            tbody.innerHTML = '';
            rows.forEach(row => tbody.appendChild(row));
            
            // Update header class and arrow
            header.className += isAsc ? ' sort-desc' : ' sort-asc';
            const arrowSpan = header.querySelector('span');
            arrowSpan.textContent = isAsc ? ' ↓' : ' ↑';
            arrowSpan.style.opacity = '1';
        });
    });
});

async function deleteProduct(id) {
    if (!confirm('Delete this product?')) return;
    try {
        const response = await fetch(`/inventory_management_system/php_xampp/api/products.php?id=${id}`, {
            method: 'DELETE',
            credentials: 'include'
        });
        if (response.ok) {
            location.reload();
        } else {
            alert('Error deleting product');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}
</script>
</body>
</html>
