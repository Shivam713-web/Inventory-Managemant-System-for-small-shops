<?php
require_once __DIR__ . '/../config.php';
require_auth();

$pdo = db();
$duplicates = [];
$error = '';
$success = '';

// Fetch duplicates
$sql = "SELECT p.id, p.name, p.unit_price, p.created_at,
               COALESCE(i.quantity, 0) AS stock_quantity,
               GROUP_CONCAT(DISTINCT p.id ORDER BY p.created_at ASC) AS duplicate_ids,
               COUNT(*) AS duplicate_count
        FROM products p
        LEFT JOIN inventory i ON p.id = i.product_id
        GROUP BY p.name, p.unit_price
        HAVING duplicate_count > 1
        ORDER BY p.name, p.unit_price";

$duplicates = $pdo->query($sql)->fetchAll();

// Process merge if POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productIds = $_POST['product_ids'] ?? [];
    
    if (count($productIds) < 2) {
        $error = 'Please select at least 2 products to merge';
    } else {
        $url = '/inventory_management_system/php_xampp/api/products.php?action=merge';
        $ch = curl_init('http://' . $_SERVER['HTTP_HOST'] . $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['product_ids' => array_map('intval', $productIds)]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            $success = $result['message'] ?? 'Products merged successfully';
            // Refresh duplicates list
            header('Location: /inventory_management_system/php_xampp/views/products_merge.php?merged=1');
            exit;
        } else {
            $result = json_decode($response, true);
            $error = $result['error'] ?? 'Error merging products';
        }
    }
}

if (isset($_GET['merged'])) {
    $success = 'Products merged successfully!';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Merge Duplicate Products - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
    <style>
        .duplicate-group {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            background: #f9fafb;
        }
        .duplicate-item {
            display: flex;
            align-items: center;
            padding: 10px;
            margin: 5px 0;
            background: white;
            border-radius: 4px;
        }
        .checkbox-wrapper {
            margin-right: 15px;
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main style="padding:20px;">
    <div class="container" style="color: #111827 !important;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h1 style="color: #111827 !important;">Merge Duplicate Products</h1>
            <a href="/inventory_management_system/php_xampp/views/products.php" class="btn btn-outline">Back to Products</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom: 20px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" style="margin-bottom: 20px; background: #d1fae5; color: #065f46; padding: 12px; border-radius: 6px;">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($duplicates)): ?>
            <div class="alert alert-success" style="background: #dbeafe; color: #1e40af; padding: 20px; border-radius: 8px; text-align: center;">
                <strong>✓ No Duplicates Found!</strong><br>
                All products have unique names and prices.
            </div>
        <?php else: ?>
            <div style="margin-bottom: 20px; padding: 15px; background: #fef3c7; border: 2px solid #f59e0b; border-radius: 8px;">
                <h3 style="margin: 0 0 10px 0; color: #92400e;">⚠ Auto-Merge Option</h3>
                <p style="margin: 0 0 15px 0; color: #78350f;">
                    Found <strong><?= count($duplicates) ?></strong> duplicate group(s). 
                    Click below to automatically merge all duplicates at once (keeps oldest product, combines stock).
                </p>
                <form method="POST" action="/inventory_management_system/php_xampp/api/products.php?action=auto-merge-all" 
                      style="display: inline;" onsubmit="return confirm('This will merge ALL duplicate groups automatically. Continue?');">
                    <button type="submit" class="btn btn-primary" style="background: #f59e0b; border-color: #f59e0b;">
                        🚀 Auto-Merge All Duplicates
                    </button>
                </form>
                <hr style="margin: 20px 0; border-color: #fbbf24;">
                <p style="margin-top: 15px; color: #78350f; font-size: 14px;">
                    Or manually select products below to merge specific groups.
                </p>
            </div>

            <p style="margin-bottom: 20px; color: #6b7280;">
                Found <strong><?= count($duplicates) ?></strong> group(s) of duplicate products. 
                Select products to merge. The first product (oldest) will be kept and stock will be combined.
            </p>

            <form method="POST" id="mergeForm">
                <?php foreach ($duplicates as $group): 
                    $ids = explode(',', $group['duplicate_ids']);
                    // Get details for each duplicate
                    $details = [];
                    foreach ($ids as $pid) {
                        $stmt = $pdo->prepare("SELECT p.*, COALESCE(i.quantity, 0) AS stock_quantity, i.location 
                                               FROM products p 
                                               LEFT JOIN inventory i ON p.id = i.product_id 
                                               WHERE p.id = ?");
                        $stmt->execute([$pid]);
                        $details[] = $stmt->fetch();
                    }
                    $totalStock = array_sum(array_column($details, 'stock_quantity'));
                ?>
                <div class="duplicate-group">
                    <h3 style="margin-bottom: 15px; color: #111827;">
                        "<?= htmlspecialchars($group['name']) ?>" - ₹<?= number_format($group['unit_price'], 2) ?>
                        <span style="color: #ef4444; font-size: 14px;">(<?= $group['duplicate_count'] ?> duplicates)</span>
                    </h3>
                    
                    <p style="color: #6b7280; margin-bottom: 10px; font-size: 14px;">
                        Total Stock: <strong><?= $totalStock ?></strong> units
                    </p>

                    <?php foreach ($details as $idx => $prod): ?>
                    <div class="duplicate-item">
                        <div class="checkbox-wrapper">
                            <input type="checkbox" name="product_ids[]" value="<?= $prod['id'] ?>" 
                                   <?= $idx === 0 ? 'checked disabled' : 'checked' ?> 
                                   style="width: 18px; height: 18px;">
                        </div>
                        <div style="flex: 1;">
                            <strong>ID <?= $prod['id'] ?></strong> - 
                            Stock: <?= $prod['stock_quantity'] ?> | 
                            Location: <?= htmlspecialchars($prod['location'] ?? '-') ?> |
                            Created: <?= date('Y-m-d', strtotime($prod['created_at'])) ?>
                            <?php if ($idx === 0): ?>
                                <span style="background: #dbeafe; color: #1e40af; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-left: 10px;">KEEP (Oldest)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>

                <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #e5e7eb;">
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Merge selected products? Stock will be combined and duplicates will be deleted.')">
                        Merge Selected Products
                    </button>
                    <a href="/inventory_management_system/php_xampp/views/products.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>
<footer style="text-align: center; padding: 20px; margin-top: 40px; border-top: 1px solid #e5e7eb;">
    <p style="color: #6b7280; margin-bottom: 10px;">Made in India 🇮🇳</p>
    <p style="color: #6b7280;">© 2024 Utsav Raj. All rights reserved.</p>
</footer>
</body>
</html>

