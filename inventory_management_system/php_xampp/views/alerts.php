<?php
require_once __DIR__ . '/../config.php';
require_auth();

$pdo = db();
$unread = isset($_GET['unread']) && $_GET['unread'] === 'true';

$sql = "SELECT a.*, p.name AS product_name
        FROM alerts a LEFT JOIN products p ON p.id = a.product_id WHERE 1=1";
$params = [];

if ($unread) {
    $sql .= ' AND a.is_read = 0';
}

$sql .= ' ORDER BY a.created_at DESC LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$alerts = $stmt->fetchAll();

$unreadCount = $pdo->query('SELECT COUNT(*) AS c FROM alerts WHERE is_read = 0')->fetch()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alerts - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main style="padding:20px;">
    <div class="container" style="color: #111827 !important;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="color: #111827 !important;">Alerts & Notifications</h1>
            <div style="display: flex; gap: 10px;">
                <a href="/inventory_management_system/php_xampp/views/alerts.php?unread=true" class="btn <?= $unread ? 'btn-primary' : 'btn-outline' ?>">
                    Unread (<?= $unreadCount ?>)
                </a>
                <a href="/inventory_management_system/php_xampp/views/alerts.php" class="btn <?= !$unread ? 'btn-primary' : 'btn-outline' ?>">
                    All Alerts
                </a>
                <button onclick="markAllRead()" class="btn btn-secondary">Mark All as Read</button>
            </div>
        </div>

        <div class="table-container">
            <table class="sortable">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Message</th>
                        <th>Product</th>
                        <th>Severity</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alerts as $alert): ?>
                    <tr>
                        <td><?= htmlspecialchars($alert['alert_type']) ?></td>
                        <td><?= htmlspecialchars($alert['message']) ?></td>
                        <td><?= htmlspecialchars($alert['product_name'] ?? '-') ?></td>
                        <td>
                            <span class="badge badge-<?= $alert['severity'] === 'error' ? 'error' : ($alert['severity'] === 'warning' ? 'warning' : 'info') ?>">
                                <?= ucfirst($alert['severity']) ?>
                            </span>
                        </td>
                        <td><?= date('Y-m-d H:i', strtotime($alert['created_at'])) ?></td>
                        <td>
                            <?php if ($alert['is_read']): ?>
                                <span class="badge badge-gray">Read</span>
                            <?php else: ?>
                                <span class="badge badge-primary">Unread</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$alert['is_read']): ?>
                                <button onclick="markRead(<?= $alert['id'] ?>)" class="btn btn-sm btn-primary">Mark Read</button>
                            <?php endif; ?>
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

async function markRead(id) {
    try {
        const response = await fetch(`/inventory_management_system/php_xampp/api/alerts.php?id=${id}&action=read`, {
            method: 'PUT',
            credentials: 'include'
        });
        if (response.ok) {
            location.reload();
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

async function markAllRead() {
    if (!confirm('Mark all alerts as read?')) return;
    try {
        const response = await fetch('/inventory_management_system/php_xampp/api/alerts.php?action=read-all', {
            method: 'PUT',
            credentials: 'include'
        });
        if (response.ok) {
            location.reload();
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}
</script>
</body>
</html>
