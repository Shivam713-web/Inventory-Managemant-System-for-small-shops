<?php
require_once __DIR__ . '/../config.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $path = $_GET['action'] ?? '';
    $data = json_input();
    
    // Check if this is a form submission (not JSON)
    // Form submissions have Content-Type: application/x-www-form-urlencoded or multipart/form-data
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isFormSubmission = !empty($_POST) && (
        empty($data) || 
        strpos($contentType, 'application/x-www-form-urlencoded') !== false ||
        strpos($contentType, 'multipart/form-data') !== false
    );
    
    // Handle form-based login FIRST (before JSON handler)
    if ($path === 'login' && $isFormSubmission) {
        // Clear any JSON headers that might have been set
        header_remove('Content-Type');
        
        $usernameOrEmail = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :u OR email = :u LIMIT 1');
        $stmt->execute([':u' => $usernameOrEmail]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $_SESSION['error'] = 'Invalid credentials';
            header('Location: /inventory_management_system/php_xampp/views/login.php?error=Invalid+credentials');
            exit;
        }
        
        $_SESSION['user'] = [ 'id' => (int)$user['id'], 'username' => $user['username'], 'role' => $user['role'] ];
        header('Location: /inventory_management_system/php_xampp/index.php');
        exit;
    }
    
    // Handle form-based register FIRST (before JSON handler)
    if ($path === 'register' && $isFormSubmission) {
        // Clear any JSON headers that might have been set
        header_remove('Content-Type');
        
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (strlen($username) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $_SESSION['error'] = 'Invalid input';
            header('Location: /inventory_management_system/php_xampp/views/register.php?error=Invalid+input');
            exit;
        }
        
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e');
        $stmt->execute([':u' => $username, ':e' => $email]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = 'Username or email already exists';
            header('Location: /inventory_management_system/php_xampp/views/register.php?error=Username+or+email+already+exists');
            exit;
        }
        
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (:u, :e, :p)');
        $stmt->execute([':u' => $username, ':e' => $email, ':p' => $hash]);
        $id = $pdo->lastInsertId();
        
        $_SESSION['user'] = [ 'id' => (int)$id, 'username' => $username, 'role' => 'user' ];
        header('Location: /inventory_management_system/php_xampp/index.php');
        exit;
    }
    
    // Handle JSON-based requests (for API calls)
    // Set $data to $_POST if it's a form submission that wasn't handled above
    if ($isFormSubmission) {
        $data = $_POST;
    }

    if ($path === 'register') {
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if (strlen($username) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid input']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e');
        $stmt->execute([':u' => $username, ':e' => $email]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['error' => 'Username or email already exists']);
            exit;
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (:u, :e, :p)');
        $stmt->execute([':u' => $username, ':e' => $email, ':p' => $hash]);
        $id = $pdo->lastInsertId();

        $_SESSION['user'] = [ 'id' => (int)$id, 'username' => $username, 'role' => 'user' ];
        echo json_encode(['message' => 'Registered', 'user' => $_SESSION['user']]);
        exit;
    }

    if ($path === 'login') {
        $usernameOrEmail = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';

        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :u OR email = :u LIMIT 1');
        $stmt->execute([':u' => $usernameOrEmail]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
            exit;
        }

        $_SESSION['user'] = [ 'id' => (int)$user['id'], 'username' => $user['username'], 'role' => $user['role'] ];
        echo json_encode(['message' => 'Login successful', 'user' => $_SESSION['user']]);
        exit;
    }

    if ($path === 'logout') {
        // Clear any JSON headers that might have been set
        header_remove('Content-Type');
        
        session_destroy();
        header('Location: /inventory_management_system/php_xampp/views/login.php');
        exit;
    }
}

if ($method === 'GET') {
    $path = $_GET['action'] ?? '';
    
    if ($path === 'logout') {
        // Clear any JSON headers that might have been set
        header_remove('Content-Type');
        
        session_destroy();
        header('Location: /inventory_management_system/php_xampp/views/login.php');
        exit;
    }
    
    if ($path === 'me') {
        echo json_encode(['user' => current_user()]);
        exit;
    }
}

http_response_code(404);
echo json_encode(['error' => 'Not found']);


