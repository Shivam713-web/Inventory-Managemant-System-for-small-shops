<?php
require_once __DIR__ . '/../config.php';

require_auth();
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $unread = ($_GET['unread'] ?? '') === 'true';
    $severity = $_GET['severity'] ?? null;
    $sql = "SELECT a.*, p.name AS product_name
            FROM alerts a LEFT JOIN products p ON p.id = a.product_id WHERE 1=1";
    $params = [];
    if ($unread) { $sql .= ' AND a.is_read = 0'; }
    if ($severity) { $sql .= ' AND a.severity = :s'; $params[':s'] = $severity; }
    $sql .= ' ORDER BY a.created_at DESC LIMIT 100';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($method === 'GET' && ($_GET['action'] ?? '') === 'unread-count') {
    $row = $pdo->query('SELECT COUNT(*) AS c FROM alerts WHERE is_read = 0')->fetch();
    echo json_encode(['unread_count' => (int)$row['c']]);
    exit;
}

// Handle PUT via POST
if ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT') {
    $method = 'PUT';
}

if ($method === 'PUT') {
    $id = $_GET['id'] ?? $_POST['id'] ?? null;
    $action = $_GET['action'] ?? $_POST['action'] ?? null;
    if ($id && $action === 'read') {
        $stmt = $pdo->prepare('UPDATE alerts SET is_read = 1 WHERE id = :id');
        $stmt->execute([':id' => (int)$id]);
        echo json_encode(['message' => 'Alert marked as read']);
        exit;
    }
    if ($action === 'read-all') {
        $pdo->exec('UPDATE alerts SET is_read = 1 WHERE is_read = 0');
        echo json_encode(['message' => 'All alerts marked as read']);
        exit;
    }
}

if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'Missing id']); exit; }
    $stmt = $pdo->prepare('DELETE FROM alerts WHERE id = :id');
    $stmt->execute([':id' => $id]);
    echo json_encode(['message' => 'Deleted']);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);


