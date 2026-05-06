<?php
// api/auth/register.php
require_once '../../config/database.php';
require_once '../../config/security.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Basic input validation
if (!isset($input['role']) || !in_array($input['role'], ['student', 'teacher'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid role']);
    exit;
}

$role = $input['role'];
$name = trim($input['name'] ?? '');
$password = $input['password'] ?? '';

// Regex validators matching JS
$emailRegex = '/^[^\s@]+@[^\s@]+\.[^\s@]+$/';
$mobileRegex = '/^[0-9]{10}$/';
$passwordRegex = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';

if (empty($name)) {
    echo json_encode(['status' => 'error', 'message' => 'Name is required']);
    exit;
}

if (!preg_match($passwordRegex, $password)) {
    echo json_encode(['status' => 'error', 'message' => 'Password does not meet complexity requirements']);
    exit;
}

$identifier = '';
$token_number = null;
$column = '';

if ($role === 'student') {
    $mobile = trim($input['mobile'] ?? '');
    $token_number = trim($input['token_number'] ?? '');
    
    if (!preg_match($mobileRegex, $mobile)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid mobile number format']);
        exit;
    }
    if (empty($token_number)) {
        echo json_encode(['status' => 'error', 'message' => 'Token number is required']);
        exit;
    }
    $identifier = $mobile;
    $column = 'mobile';
} else {
    $email = trim($input['email'] ?? '');
    if (!preg_match($emailRegex, $email)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format']);
        exit;
    }
    $identifier = $email;
    $column = 'email';
}

// Check if user exists
try {
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE $column = ? OR (role = 'student' AND token_number = ?)");
    $checkStmt->execute([$identifier, $token_number]);
    if ($checkStmt->rowCount() > 0) {
        echo json_encode(['status' => 'error', 'message' => 'User already exists with this identifier or token number']);
        exit;
    }

    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    
    $stmt = $pdo->prepare("INSERT INTO users (role, name, $column, token_number, password_hash, is_verified) VALUES (?, ?, ?, ?, ?, ?)");
    
    // For MVP, we auto-verify. In production, we'd send OTP/Email.
    $is_verified = 1; 
    
    $stmt->execute([$role, $name, $identifier, $token_number, $hashed_password, $is_verified]);
    
    echo json_encode(['status' => 'success', 'message' => 'Registration successful! You can now login.']);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error during registration']);
}
?>
