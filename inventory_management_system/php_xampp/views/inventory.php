<?php
require_once __DIR__ . '/../config.php';
require_auth();

$pdo = db();
$view = $_GET['view'] ?? 'all';

// Low stock threshold: <= 10
// Overstock threshold: >= 1000
if ($view === 'low') {
    $inventory = $pdo->query("SELECT i.*, p.name AS product_name, p.unit_price, i.location
                              FROM inventory i JOIN products p ON p.id = i.product_id
                              WHERE i.quantity <= 10
                              ORDER BY i.quantity ASC")->fetchAll();
} elseif ($view === 'over') {
    $inventory = $pdo->query("SELECT i.*, p.name AS product_name, p.unit_price, i.location
                              FROM inventory i JOIN products p ON p.id = i.product_id
                              WHERE i.quantity >= 1000
                              ORDER BY i.quantity DESC")->fetchAll();
} else {
    $inventory = $pdo->query("SELECT i.*, p.name AS product_name, p.unit_price, i.location,
                               CASE WHEN i.quantity <= 10 THEN 'low'
                                    WHEN i.quantity >= 1000 THEN 'high'
                                    ELSE 'normal' END AS stock_status
                              FROM inventory i JOIN products p ON p.id = i.product_id
                              ORDER BY i.last_updated DESC")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main style="padding:20px;">
    <div class="container" style="color: #111827 !important;">
        <h1 style="color: #111827 !important; margin-bottom: 20px;">Inventory Management</h1>

        <div style="display: flex; gap: 10px; margin-bottom: 20px;">
            <a href="/inventory_management_system/php_xampp/views/inventory.php" class="btn <?= $view === 'all' ? 'btn-primary' : 'btn-outline' ?>">All Items</a>
            <a href="/inventory_management_system/php_xampp/views/inventory.php?view=low" class="btn <?= $view === 'low' ? 'btn-primary' : 'btn-outline' ?>">Low Stock (≤10)</a>
            <a href="/inventory_management_system/php_xampp/views/inventory.php?view=over" class="btn <?= $view === 'over' ? 'btn-primary' : 'btn-outline' ?>">Overstock (≥1000)</a>
        </div>

        <div class="table-container">
            <table class="sortable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Current Stock</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inventory as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td><?= htmlspecialchars($item['location'] ?? '-') ?></td>
                        <td>
                            <?php if ($item['stock_status'] === 'low'): ?>
                                <span class="status-badge status-low-stock">Low Stock</span>
                            <?php elseif ($item['stock_status'] === 'high'): ?>
                                <span class="status-badge status-pending">Overstock</span>
                            <?php else: ?>
                                <span class="status-badge status-active">Normal</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button onclick="updateQuantity(<?= $item['id'] ?>, '<?= htmlspecialchars($item['product_name']) ?>', <?= $item['quantity'] ?>)" 
                                    class="btn btn-sm btn-primary">Update</button>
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

<!-- Update Modal -->
<div id="updateModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: white; padding: 30px; border-radius: 12px; max-width: 400px; width: 90%;">
        <h3 style="margin-bottom: 20px;">Update Inventory Quantity</h3>
        <form id="updateForm">
            <input type="hidden" id="inventoryId">
            <div class="form-group">
                <label>Product: <span id="productName"></span></label>
            </div>
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" required class="form-control">
            </div>
            <div class="form-actions">
                <button type="button" onclick="closeModal()" class="btn btn-outline">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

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

function updateQuantity(id, name, current) {
    document.getElementById('inventoryId').value = id;
    document.getElementById('productName').textContent = name;
    document.getElementById('quantity').value = current;
    document.getElementById('updateModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('updateModal').style.display = 'none';
}

document.getElementById('updateForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('inventoryId').value;
    const quantity = document.getElementById('quantity').value;
    
    try {
    const response = await fetch(`/inventory_management_system/php_xampp/api/inventory.php?id=${id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ quantity: parseInt(quantity) }),
            credentials: 'include'
        });
        
        if (response.ok) {
            location.reload();
        } else {
            alert('Error updating inventory');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
});
</script>
</body>
</html>
