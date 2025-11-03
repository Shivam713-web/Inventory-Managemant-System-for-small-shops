<?php
require_once __DIR__ . '/../config.php';
require_auth();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name' => $_POST['name'] ?? '',
        'description' => $_POST['description'] ?? '',
        'category' => $_POST['category'] ?? '',
        'unit_price' => floatval($_POST['unit_price'] ?? 0),
        'supplier' => $_POST['supplier'] ?? '',
        'quantity' => intval($_POST['quantity'] ?? 0),
        'location' => $_POST['location'] ?? '',
    ];
    
    // Use direct database call for better performance (same server)
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Check for existing duplicate (same name and price)
        $stmt = $pdo->prepare("SELECT id FROM products WHERE name = :name AND unit_price = :price ORDER BY created_at ASC LIMIT 1");
        $stmt->execute([
            ':name' => $data['name'],
            ':price' => $data['unit_price']
        ]);
        $existingProduct = $stmt->fetch();
        
        if ($existingProduct) {
            // Duplicate found - merge into existing product
            $existingId = (int)$existingProduct['id'];
            $newQuantity = (int)$data['quantity'];
            
            // Get existing stock
            $stmt = $pdo->prepare("SELECT COALESCE(quantity, 0) AS qty FROM inventory WHERE product_id = ?");
            $stmt->execute([$existingId]);
            $existingQty = (int)$stmt->fetch()['qty'];
            
            // Update stock
            $totalQty = $existingQty + $newQuantity;
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory WHERE product_id = ?");
            $stmt->execute([$existingId]);
            if ($stmt->fetchColumn() > 0) {
                // Update location if provided
                if (!empty($data['location'])) {
                    $stmt = $pdo->prepare("UPDATE inventory SET quantity = ?, location = ?, last_updated = NOW() WHERE product_id = ?");
                    $stmt->execute([$totalQty, $data['location'], $existingId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE inventory SET quantity = ?, last_updated = NOW() WHERE product_id = ?");
                    $stmt->execute([$totalQty, $existingId]);
                }
            } else {
                // Create inventory entry
                $stmt = $pdo->prepare("INSERT INTO inventory (product_id, quantity, location) VALUES (?, ?, ?)");
                $stmt->execute([$existingId, $totalQty, $data['location'] ?? null]);
            }
            
            $pdo->commit();
            // Success - redirect
            header('Location: /inventory_management_system/php_xampp/views/products.php');
            exit;
        } else {
            // No duplicate - create new product
            $stmt = $pdo->prepare("INSERT INTO products (name, description, category, unit_price, supplier)
                                   VALUES (:name, :description, :category, :unit_price, :supplier)");
            $stmt->execute([
                ':name' => $data['name'],
                ':description' => $data['description'] ?: null,
                ':category' => $data['category'] ?: null,
                ':unit_price' => $data['unit_price'],
                ':supplier' => $data['supplier'] ?: null,
            ]);
            $productId = (int)$pdo->lastInsertId();

            $stmt2 = $pdo->prepare("INSERT INTO inventory (product_id, quantity, location)
                                    VALUES (:pid, :q, :loc)");
            $stmt2->execute([
                ':pid' => $productId,
                ':q' => (int)$data['quantity'],
                ':loc' => $data['location'] ?: null,
            ]);

            $pdo->commit();
            // Success - redirect
            header('Location: /inventory_management_system/php_xampp/views/products.php');
            exit;
        }
    } catch (Throwable $e) {
        $pdo->rollBack();
        $error = 'Failed to create product: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main style="padding:20px;">
    <div class="container" style="color: #111827 !important;">
        <h1 style="color: #111827 !important; margin-bottom: 20px;">Add New Product</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="form">
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" required class="form-control">
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" class="form-control"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="category">Category</label>
                    <input type="text" id="category" name="category" class="form-control">
                </div>
                <div class="form-group">
                    <label for="supplier">Supplier</label>
                    <input type="text" id="supplier" name="supplier" class="form-control">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="unit_price">Unit Price *</label>
                    <input type="number" id="unit_price" name="unit_price" required step="0.01" min="0" class="form-control">
                </div>
                <div class="form-group">
                    <label for="quantity">Initial Quantity</label>
                    <input type="number" id="quantity" name="quantity" min="0" value="0" class="form-control">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="location">Location *</label>
                    <select id="location" name="location" required class="form-control">
                        <option value="">Select Location</option>
                        <option value="warehouse">Warehouse</option>
                        <option value="shop">Shop</option>
                        <option value="others">Others</option>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="/inventory_management_system/php_xampp/views/products.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Create Product</button>
            </div>
        </form>
    </div>
</main>
<footer style="text-align: center; padding: 20px; margin-top: 40px; border-top: 1px solid #e5e7eb;">
    <p style="color: #6b7280; margin-bottom: 10px;">Made in India 🇮🇳</p>
    <p style="color: #6b7280;">© 2024 Utsav Raj. All rights reserved.</p>
</footer>
</body>
</html>
