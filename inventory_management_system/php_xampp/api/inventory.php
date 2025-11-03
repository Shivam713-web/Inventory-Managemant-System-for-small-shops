<?php
require_once __DIR__ . '/../config.php';

require_auth();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $view = $_GET['view'] ?? 'all';
    // Low stock threshold: <= 10
    // Overstock threshold: >= 1000
    if ($view === 'low') {
        $sql = "SELECT i.*, p.name AS product_name, p.unit_price, i.location
                FROM inventory i JOIN products p ON p.id = i.product_id
                WHERE i.quantity <= 10
                ORDER BY i.quantity ASC";
        echo json_encode($pdo->query($sql)->fetchAll());
        exit;
    }
    if ($view === 'over') {
        $sql = "SELECT i.*, p.name AS product_name, p.unit_price, i.location
                FROM inventory i JOIN products p ON p.id = i.product_id
                WHERE i.quantity >= 1000
                ORDER BY i.quantity DESC";
        echo json_encode($pdo->query($sql)->fetchAll());
        exit;
    }

    $sql = "SELECT i.*, p.name AS product_name, p.unit_price, i.location,
            CASE WHEN i.quantity <= 10 THEN 'low'
                 WHEN i.quantity >= 1000 THEN 'high'
                 ELSE 'normal' END AS stock_status
            FROM inventory i JOIN products p ON p.id = i.product_id
            ORDER BY i.last_updated DESC";
    echo json_encode($pdo->query($sql)->fetchAll());
    exit;
}

// Handle PUT via POST
if ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT') {
    $method = 'PUT';
}

if ($method === 'PUT') {
    $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }
    $data = json_input();
    if (empty($data)) {
        $data = $_POST;
    }

    $fields = [];
    $params = [':id' => $id];
    foreach (['quantity','location'] as $f) {
        if (array_key_exists($f, $data)) {
            $fields[] = "$f = :$f";
            $params[":$f"] = $data[$f];
        }
    }
    if (empty($fields)) { http_response_code(400); echo json_encode(['error' => 'No fields']); exit; }

    $sql = "UPDATE inventory SET " . implode(',', $fields) . ", last_updated = NOW() WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Generate low stock alert if needed (threshold: <= 10)
    if (array_key_exists('quantity', $data)) {
        $row = $pdo->query("SELECT product_id, quantity FROM inventory WHERE id = " . (int)$id)->fetch();
        if ($row && (int)$row['quantity'] <= 10) {
            $stmt = $pdo->prepare('INSERT INTO alerts (product_id, alert_type, message, severity) VALUES (:pid, :t, :m, :s)');
            $stmt->execute([
                ':pid' => $row['product_id'],
                ':t' => 'low_stock',
                ':m' => 'Product stock is low: ' . (int)$row['quantity'] . ' units remaining',
                ':s' => 'warning',
            ]);
        }
    }

    echo json_encode(['message' => 'Updated']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);


