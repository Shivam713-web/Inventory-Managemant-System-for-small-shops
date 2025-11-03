<?php
require_once __DIR__ . '/../config.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    require_auth();
    $search = $_GET['search'] ?? null;
    $category = $_GET['category'] ?? null;

    $sql = "SELECT p.*, COALESCE(i.quantity,0) AS stock_quantity, i.location
            FROM products p
            LEFT JOIN inventory i ON p.id = i.product_id
            WHERE 1=1";
    $params = [];
    if ($search) {
        $sql .= " AND p.name LIKE :s";
        $params[':s'] = "%{$search}%";
    }
    if ($category) {
        $sql .= " AND p.category = :c";
        $params[':c'] = $category;
    }
    $sql .= " ORDER BY p.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($method === 'POST') {
    require_auth();
    $data = json_input();
    $pdo->beginTransaction();
    try {
        // Check for existing duplicate (same name and price)
        $stmt = $pdo->prepare("SELECT id FROM products WHERE name = :name AND unit_price = :price ORDER BY created_at ASC LIMIT 1");
        $stmt->execute([
            ':name' => $data['name'] ?? '',
            ':price' => $data['unit_price'] ?? 0
        ]);
        $existingProduct = $stmt->fetch();
        
        if ($existingProduct) {
            // Duplicate found - merge into existing product
            $existingId = (int)$existingProduct['id'];
            $newQuantity = (int)($data['quantity'] ?? 0);
            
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
            http_response_code(200);
            echo json_encode([
                'message' => 'Product merged with existing duplicate', 
                'productId' => $existingId,
                'merged' => true,
                'totalStock' => $totalQty
            ]);
        } else {
            // No duplicate - create new product
            $stmt = $pdo->prepare("INSERT INTO products (name, description, category, unit_price, supplier)
                                   VALUES (:name, :description, :category, :unit_price, :supplier)");
            $stmt->execute([
                ':name' => $data['name'] ?? '',
                ':description' => $data['description'] ?? null,
                ':category' => $data['category'] ?? null,
                ':unit_price' => $data['unit_price'] ?? 0,
                ':supplier' => $data['supplier'] ?? null,
            ]);
            $productId = (int)$pdo->lastInsertId();

            $stmt2 = $pdo->prepare("INSERT INTO inventory (product_id, quantity, location)
                                    VALUES (:pid, :q, :loc)");
            $stmt2->execute([
                ':pid' => $productId,
                ':q' => (int)($data['quantity'] ?? 0),
                ':loc' => $data['location'] ?? null,
            ]);

            $pdo->commit();
            http_response_code(201);
            echo json_encode(['message' => 'Product created', 'productId' => $productId, 'merged' => false]);
        }
    } catch (Throwable $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create product: ' . $e->getMessage()]);
    }
    exit;
}

// Handle PUT/DELETE via POST with _method override (for XAMPP compatibility)
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = $_POST['_method'];
}

if ($method === 'PUT') {
    require_auth();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }
    $data = json_input();
    if (empty($data)) {
        $data = $_POST;
    }

    // Build dynamic update for products
    $fields = ['name','description','category','unit_price','supplier'];
    $set = [];
    $params = [];
    foreach ($fields as $f) {
        if (array_key_exists($f, $data)) {
            $set[":{$f}"] = $data[$f];
        }
    }
    if (!empty($set)) {
        $pairs = [];
        foreach ($set as $k => $v) { $pairs[] = substr($k,1) . " = {$k}"; }
        $sql = "UPDATE products SET " . implode(',', $pairs) . " WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($set + [':id' => $id]);
    }

    // Inventory update
    $invFields = ['quantity','location'];
    $invSet = [];
    foreach ($invFields as $f) {
        if (array_key_exists($f, $data)) {
            $invSet[":{$f}"] = $data[$f];
        }
    }
    if (!empty($invSet)) {
        $pairs = [];
        foreach ($invSet as $k => $v) { $pairs[] = substr($k,1) . " = {$k}"; }
        $sql = "UPDATE inventory SET " . implode(',', $pairs) . ", last_updated = NOW() WHERE product_id = :pid";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($invSet + [':pid' => $id]);
        
        // If inventory doesn't exist, create it
        if ($stmt->rowCount() === 0) {
            $stmt = $pdo->prepare("INSERT INTO inventory (product_id, quantity, location) VALUES (:pid, :q, :loc)");
            $stmt->execute([
                ':pid' => $id,
                ':q' => $invSet[':quantity'] ?? 0,
                ':loc' => $invSet[':location'] ?? null
            ]);
        }
    }

    http_response_code(200);
    echo json_encode(['message' => 'Updated']);
    exit;
}

if ($method === 'DELETE' || ($method === 'POST' && ($_POST['_method'] ?? '') === 'DELETE')) {
    require_auth();
    $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
    echo json_encode(['message' => 'Deleted']);
    exit;
}

// Merge duplicates endpoint
if ($method === 'POST' && ($_GET['action'] ?? '') === 'merge') {
    require_auth();
    $data = json_input();
    $productIds = $data['product_ids'] ?? [];
    
    if (count($productIds) < 2) {
        http_response_code(400);
        echo json_encode(['error' => 'Need at least 2 products to merge']);
        exit;
    }
    
    $pdo->beginTransaction();
    try {
        // Keep the first product (oldest), merge others into it
        $mainId = (int)$productIds[0];
        $duplicateIds = array_map('intval', array_slice($productIds, 1));
        $placeholders = implode(',', array_fill(0, count($duplicateIds), '?'));
        
        // Get total stock from all duplicates
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) AS total_qty FROM inventory WHERE product_id IN ($placeholders)");
        $stmt->execute($duplicateIds);
        $totalQty = (int)$stmt->fetch()['total_qty'];
        
        // Get main product's current stock
        $stmt = $pdo->prepare("SELECT COALESCE(quantity, 0) AS qty FROM inventory WHERE product_id = ?");
        $stmt->execute([$mainId]);
        $mainQty = (int)$stmt->fetch()['qty'];
        
        // Update main product's stock
        $newQty = $mainQty + $totalQty;
        // Check if inventory exists for main product
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory WHERE product_id = ?");
        $stmt->execute([$mainId]);
        if ($stmt->fetchColumn() > 0) {
            $stmt = $pdo->prepare("UPDATE inventory SET quantity = ? WHERE product_id = ?");
            $stmt->execute([$newQty, $mainId]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO inventory (product_id, quantity) VALUES (?, ?)");
            $stmt->execute([$mainId, $newQty]);
        }
        
        // Update sales records to point to main product
        $stmt = $pdo->prepare("UPDATE sales SET product_id = ? WHERE product_id IN ($placeholders)");
        $stmt->execute(array_merge([$mainId], $duplicateIds));
        
        // Update alerts to point to main product
        $stmt = $pdo->prepare("UPDATE alerts SET product_id = ? WHERE product_id IN ($placeholders)");
        $stmt->execute(array_merge([$mainId], $duplicateIds));
        
        // Delete duplicate products (inventory will cascade delete)
        $stmt = $pdo->prepare("DELETE FROM products WHERE id IN ($placeholders)");
        $stmt->execute($duplicateIds);
        
        $pdo->commit();
        http_response_code(200);
        echo json_encode(['message' => 'Products merged successfully', 'main_id' => $mainId, 'merged_count' => count($duplicateIds)]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to merge products: ' . $e->getMessage()]);
    }
    exit;
}

// Find duplicates endpoint
if ($method === 'GET' && ($_GET['action'] ?? '') === 'duplicates') {
    require_auth();
    
    // Find products with same name and price
    $sql = "SELECT p.id, p.name, p.unit_price, 
                   COALESCE(i.quantity, 0) AS stock_quantity,
                   GROUP_CONCAT(DISTINCT p.id ORDER BY p.created_at ASC) AS duplicate_ids,
                   COUNT(*) AS duplicate_count
            FROM products p
            LEFT JOIN inventory i ON p.id = i.product_id
            GROUP BY p.name, p.unit_price
            HAVING duplicate_count > 1
            ORDER BY p.name, p.unit_price";
    
    $duplicates = $pdo->query($sql)->fetchAll();
    
    // Format the results
    $result = [];
    foreach ($duplicates as $dup) {
        $ids = explode(',', $dup['duplicate_ids']);
        $result[] = [
            'name' => $dup['name'],
            'price' => (float)$dup['unit_price'],
            'count' => (int)$dup['duplicate_count'],
            'product_ids' => array_map('intval', $ids),
            'total_stock' => (int)$dup['stock_quantity']
        ];
    }
    
    echo json_encode(['duplicates' => $result]);
    exit;
}

// Auto-merge all duplicates endpoint
if ($method === 'POST' && ($_GET['action'] ?? '') === 'auto-merge-all') {
    require_auth();
    
    // Find all duplicate groups
    $sql = "SELECT GROUP_CONCAT(DISTINCT p.id ORDER BY p.created_at ASC) AS duplicate_ids,
                   COUNT(*) AS duplicate_count
            FROM products p
            GROUP BY p.name, p.unit_price
            HAVING duplicate_count > 1";
    
    $duplicateGroups = $pdo->query($sql)->fetchAll();
    
    if (empty($duplicateGroups)) {
        echo json_encode(['message' => 'No duplicates found', 'merged' => 0]);
        exit;
    }
    
    $pdo->beginTransaction();
    $totalMerged = 0;
    try {
        foreach ($duplicateGroups as $group) {
            $ids = explode(',', $group['duplicate_ids']);
            if (count($ids) < 2) continue;
            
            $mainId = (int)$ids[0];
            $duplicateIds = array_map('intval', array_slice($ids, 1));
            $placeholders = implode(',', array_fill(0, count($duplicateIds), '?'));
            
            // Get total stock from duplicates
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) AS total_qty FROM inventory WHERE product_id IN ($placeholders)");
            $stmt->execute($duplicateIds);
            $totalQty = (int)$stmt->fetch()['total_qty'];
            
            // Get main product's current stock
            $stmt = $pdo->prepare("SELECT COALESCE(quantity, 0) AS qty FROM inventory WHERE product_id = ?");
            $stmt->execute([$mainId]);
            $mainQty = (int)$stmt->fetch()['qty'];
            
            // Update main product's stock
            $newQty = $mainQty + $totalQty;
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventory WHERE product_id = ?");
            $stmt->execute([$mainId]);
            if ($stmt->fetchColumn() > 0) {
                $stmt = $pdo->prepare("UPDATE inventory SET quantity = ? WHERE product_id = ?");
                $stmt->execute([$newQty, $mainId]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO inventory (product_id, quantity) VALUES (?, ?)");
                $stmt->execute([$mainId, $newQty]);
            }
            
            // Update sales records
            $stmt = $pdo->prepare("UPDATE sales SET product_id = ? WHERE product_id IN ($placeholders)");
            $stmt->execute(array_merge([$mainId], $duplicateIds));
            
            // Update alerts
            $stmt = $pdo->prepare("UPDATE alerts SET product_id = ? WHERE product_id IN ($placeholders)");
            $stmt->execute(array_merge([$mainId], $duplicateIds));
            
            // Delete duplicates
            $stmt = $pdo->prepare("DELETE FROM products WHERE id IN ($placeholders)");
            $stmt->execute($duplicateIds);
            
            $totalMerged += count($duplicateIds);
        }
        
        $pdo->commit();
        http_response_code(200);
        echo json_encode([
            'message' => 'All duplicates merged successfully', 
            'merged' => $totalMerged,
            'groups' => count($duplicateGroups)
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to auto-merge: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);


