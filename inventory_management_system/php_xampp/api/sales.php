<?php
require_once __DIR__ . '/../config.php';

require_auth();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $start = $_GET['startDate'] ?? null;
    $end = $_GET['endDate'] ?? null;
    $productId = isset($_GET['productId']) ? (int)$_GET['productId'] : null;

    $sql = "SELECT s.*, p.name AS product_name, u.username AS sales_person
            FROM sales s JOIN products p ON p.id = s.product_id
            LEFT JOIN users u ON u.id = s.user_id WHERE 1=1";
    $params = [];
    if ($start) { $sql .= " AND DATE(s.sale_date) >= :start"; $params[':start'] = $start; }
    if ($end) { $sql .= " AND DATE(s.sale_date) <= :end"; $params[':end'] = $end; }
    if ($productId) { $sql .= " AND s.product_id = :pid"; $params[':pid'] = $productId; }
    $sql .= " ORDER BY s.sale_date DESC LIMIT 1000";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($method === 'POST') {
    $data = json_input();
    $product_id = (int)($data['product_id'] ?? 0);
    $quantity = (int)($data['quantity'] ?? 0);
    $unit_price = (float)($data['unit_price'] ?? 0);
    if ($product_id <= 0 || $quantity <= 0 || $unit_price < 0) {
        http_response_code(400); echo json_encode(['error' => 'Invalid input']); exit;
    }

    $pdo->beginTransaction();
    try {
        // Check inventory
        $stmt = $pdo->prepare('SELECT quantity FROM inventory WHERE product_id = :pid FOR UPDATE');
        $stmt->execute([':pid' => $product_id]);
        $inv = $stmt->fetch();
        if (!$inv) { throw new Exception('Inventory not found'); }
        if ((int)$inv['quantity'] < $quantity) { http_response_code(400); echo json_encode(['error' => 'Insufficient stock']); $pdo->rollBack(); exit; }

        // Create sale
        $total = $quantity * $unit_price;
        $stmt = $pdo->prepare('INSERT INTO sales (product_id, quantity, unit_price, total_amount, user_id) VALUES (:pid, :q, :u, :t, :uid)');
        $stmt->execute([
            ':pid' => $product_id,
            ':q' => $quantity,
            ':u' => $unit_price,
            ':t' => $total,
            ':uid' => current_user()['id'] ?? null,
        ]);

        // Update inventory
        $stmt = $pdo->prepare('UPDATE inventory SET quantity = quantity - :q, last_updated = NOW() WHERE product_id = :pid');
        $stmt->execute([':q' => $quantity, ':pid' => $product_id]);

        // Low stock alert (threshold: <= 10)
        $row = $pdo->query('SELECT quantity FROM inventory WHERE product_id = ' . (int)$product_id)->fetch();
        if ($row && (int)$row['quantity'] <= 10) {
            $stmt = $pdo->prepare('INSERT INTO alerts (product_id, alert_type, message, severity) VALUES (:pid, :t, :m, :s)');
            $stmt->execute([
                ':pid' => $product_id,
                ':t' => 'low_stock',
                ':m' => 'Product stock is low after sale: ' . (int)$row['quantity'] . ' units remaining',
                ':s' => 'warning',
            ]);
        }

        $pdo->commit();
        echo json_encode(['message' => 'Sale recorded', 'total_amount' => $total]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        http_response_code(500); echo json_encode(['error' => 'Failed to record sale']);
    }
    exit;
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'stats') {
    $row = $pdo->query('SELECT COUNT(*) AS total_sales, COALESCE(SUM(quantity),0) AS total_quantity, COALESCE(SUM(total_amount),0) AS total_revenue, COALESCE(AVG(total_amount),0) AS avg_sale_amount FROM sales')->fetch();
    echo json_encode($row);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);


