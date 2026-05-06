<?php
// api/auth/login.php
require_once '../../config/database.php';
require_once '../../config/security.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['role']) || !in_array($input['role'], ['student', 'teacher', 'admin'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid role']);
    exit;
}

$role = $input['role'];
$password = $input['password'] ?? '';

if (empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password is required']);
    exit;
}

$identifier = '';
$column = '';

if ($role === 'student') {
    $identifier = trim($input['token_number'] ?? '');
    $column = 'token_number';
    if (empty($identifier)) {
        echo json_encode(['status' => 'error', 'message' => 'Token number is required']);
        exit;
    }
} else if ($role === 'teacher') {
    $identifier = trim($input['email'] ?? '');
    $column = 'email';
    if (empty($identifier)) {
        echo json_encode(['status' => 'error', 'message' => 'Email is required']);
        exit;
    }
} else if ($role === 'admin') {
    // Admins might login with email or username, assuming email here based on standard
    $identifier = trim($input['email'] ?? '');
    $column = 'email';
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE $column = ? AND role = ?");
    $stmt->execute([$identifier, $role]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        // Successful login
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['name'] = $user['name'];
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Login successful',
            'redirect' => "/smart_attendance/{$role}/dashboard.php"
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid credentials']);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error during login']);
}
?>
