<?php
require_once __DIR__ . '/../config.php';
require_auth();

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: /inventory_management_system/php_xampp/views/products.php');
    exit;
}

// Fetch product data
$stmt = $pdo->prepare("SELECT p.*, i.quantity, i.location 
                       FROM products p 
                       LEFT JOIN inventory i ON p.id = i.product_id 
                       WHERE p.id = :id");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /inventory_management_system/php_xampp/views/products.php');
    exit;
}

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
    
    $url = '/inventory_management_system/php_xampp/api/products.php?id=' . $id;
    $ch = curl_init('http://' . $_SERVER['HTTP_HOST'] . $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        $error = 'Connection error: ' . $curlError;
    } elseif ($httpCode === 200) {
        header('Location: /inventory_management_system/php_xampp/views/products.php');
        exit;
    } else {
        $result = json_decode($response, true);
        if ($result && isset($result['error'])) {
            $error = $result['error'];
        } elseif ($result && isset($result['message'])) {
            header('Location: /inventory_management_system/php_xampp/views/products.php');
            exit;
        } else {
            $error = 'Error updating product. HTTP Code: ' . $httpCode;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - IMS</title>
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/app.css">
    <link rel="stylesheet" href="/inventory_management_system/php_xampp/public/css/components.css">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.3.3/dist/tailwind.min.css" rel="stylesheet">
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<main style="padding:20px;">
    <div class="container" style="color: #111827 !important;">
        <h1 style="color: #111827 !important; margin-bottom: 20px;">Edit Product</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="form">
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Product Name *</label>
                    <input type="text" id="name" name="name" required class="form-control" value="<?= htmlspecialchars($product['name']) ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" class="form-control"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="category">Category</label>
                    <input type="text" id="category" name="category" class="form-control" value="<?= htmlspecialchars($product['category'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="supplier">Supplier</label>
                    <input type="text" id="supplier" name="supplier" class="form-control" value="<?= htmlspecialchars($product['supplier'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="unit_price">Unit Price *</label>
                    <input type="number" id="unit_price" name="unit_price" required step="0.01" min="0" class="form-control" value="<?= htmlspecialchars($product['unit_price']) ?>">
                </div>
                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input type="number" id="quantity" name="quantity" min="0" class="form-control" value="<?= htmlspecialchars($product['quantity'] ?? 0) ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="location">Location *</label>
                    <select id="location" name="location" required class="form-control">
                        <option value="">Select Location</option>
                        <option value="warehouse" <?= ($product['location'] ?? '') === 'warehouse' ? 'selected' : '' ?>>Warehouse</option>
                        <option value="shop" <?= ($product['location'] ?? '') === 'shop' ? 'selected' : '' ?>>Shop</option>
                        <option value="others" <?= ($product['location'] ?? '') === 'others' ? 'selected' : '' ?>>Others</option>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="/inventory_management_system/php_xampp/views/products.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Product</button>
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

