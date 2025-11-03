<?php
require_once __DIR__ . '/../config.php';

require_auth();
$pdo = db();

// Dashboard metrics
if (($_GET['action'] ?? '') === 'dashboard') {
    $metrics = [];

    $row = $pdo->query('SELECT COALESCE(SUM(total_amount),0) AS total_revenue FROM sales')->fetch();
    $metrics['total_revenue'] = (float)$row['total_revenue'];

    $row = $pdo->query('SELECT COUNT(*) AS total_products FROM products')->fetch();
    $metrics['total_products'] = (int)$row['total_products'];

    $row = $pdo->query('SELECT COUNT(*) AS low_stock_count FROM inventory WHERE quantity <= 10')->fetch();
    $metrics['low_stock_count'] = (int)$row['low_stock_count'];

    $row = $pdo->query('SELECT COALESCE(SUM(i.quantity * p.unit_price),0) AS inventory_value FROM inventory i JOIN products p ON p.id = i.product_id')->fetch();
    $metrics['inventory_value'] = (float)$row['inventory_value'];

    $row = $pdo->query("SELECT COUNT(*) AS recent_sales_count FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetch();
    $metrics['recent_sales_count'] = (int)$row['recent_sales_count'];

    // Top products
    $stmt = $pdo->query('SELECT p.name, SUM(s.quantity) AS total_sold, SUM(s.total_amount) AS revenue
                         FROM sales s JOIN products p ON p.id = s.product_id
                         GROUP BY p.id, p.name ORDER BY total_sold DESC LIMIT 10');
    $top = $stmt->fetchAll();

    echo json_encode([ 'metrics' => $metrics, 'top_products' => $top ]);
    exit;
}

// Sales trends (day/week/month)
if (($_GET['action'] ?? '') === 'sales-trends') {
    $period = $_GET['period'] ?? 'week';
    if ($period === 'day') {
        $sql = "SELECT DATE(sale_date) AS period, COUNT(*) AS sales_count, SUM(quantity) AS total_quantity, SUM(total_amount) AS revenue
                FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 180 DAY)
                GROUP BY DATE(sale_date) ORDER BY period ASC";
    } elseif ($period === 'month') {
        $sql = "SELECT DATE_FORMAT(sale_date,'%Y-%m') AS period, COUNT(*) AS sales_count, SUM(quantity) AS total_quantity, SUM(total_amount) AS revenue
                FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 18 MONTH)
                GROUP BY DATE_FORMAT(sale_date,'%Y-%m') ORDER BY period ASC";
    } else {
        $sql = "SELECT DATE_FORMAT(sale_date,'%x-%v') AS period, COUNT(*) AS sales_count, SUM(quantity) AS total_quantity, SUM(total_amount) AS revenue
                FROM sales WHERE sale_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(sale_date,'%x-%v') ORDER BY period ASC";
    }
    echo json_encode($pdo->query($sql)->fetchAll());
    exit;
}

// Category performance
if (($_GET['action'] ?? '') === 'category-performance') {
    $sql = "SELECT p.category, COUNT(DISTINCT s.product_id) AS product_count, SUM(s.quantity) AS total_sold,
            SUM(s.total_amount) AS revenue, AVG(s.total_amount) AS avg_sale
            FROM sales s JOIN products p ON p.id = s.product_id
            WHERE p.category IS NOT NULL GROUP BY p.category ORDER BY revenue DESC";
    echo json_encode($pdo->query($sql)->fetchAll());
    exit;
}

// Profitability (using unit_price instead of cost_price)
if (($_GET['action'] ?? '') === 'profitability') {
    $sql = "SELECT p.id, p.name, SUM(s.quantity) AS total_sold, SUM(s.total_amount) AS revenue,
            SUM(s.quantity * p.unit_price) AS total_cost,
            (SUM(s.total_amount) - SUM(s.quantity * p.unit_price)) AS profit
            FROM sales s JOIN products p ON p.id = s.product_id
            GROUP BY p.id, p.name HAVING total_sold > 0 ORDER BY revenue DESC LIMIT 20";
    echo json_encode($pdo->query($sql)->fetchAll());
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Not found']);


