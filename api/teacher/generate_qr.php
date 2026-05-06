<?php
// api/teacher/generate_qr.php
require_once '../../config/database.php';
require_once '../../config/security.php';

header('Content-Type: application/json');

require_login('teacher');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$class_id = $input['class_id'] ?? '';
$subject_id = $input['subject_id'] ?? '';

if (empty($class_id) || empty($subject_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Class and Subject are required']);
    exit;
}

try {
    // 1. Check if class time is valid (Can't generate QR for a class that has already ended)
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ?");
    $stmt->execute([$class_id]);
    $classInfo = $stmt->fetch();

    if (!$classInfo) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid class selected']);
        exit;
    }

    $current_time = date('H:i:s');
    // Note: For testing, you might want to disable this strict time check
    /*
    if ($current_time > $classInfo['end_time']) {
        echo json_encode(['status' => 'error', 'message' => 'This class period has already ended today.']);
        exit;
    }
    */

    // 2. Generate unique secure token
    $token = bin2hex(random_bytes(32));
    
    // Set expiry to class end time
    $today = date('Y-m-d');
    $expires_at = $today . ' ' . $classInfo['end_time'];

    // 3. Invalidate previous active sessions for this teacher/class today
    $updateStmt = $pdo->prepare("UPDATE qr_sessions SET is_active = FALSE WHERE teacher_id = ? AND class_id = ? AND session_date = ?");
    $updateStmt->execute([$_SESSION['user_id'], $class_id, $today]);

    // 4. Create new QR session
    $insertStmt = $pdo->prepare("
        INSERT INTO qr_sessions (class_id, subject_id, teacher_id, session_date, token, is_active, expires_at)
        VALUES (?, ?, ?, ?, ?, TRUE, ?)
    ");
    
    $insertStmt->execute([$class_id, $subject_id, $_SESSION['user_id'], $today, $token, $expires_at]);

    // Return the URL that will be encoded into the QR code
    $host = $_SERVER['HTTP_HOST'];
    $protocol = isset($_SERVER['HTTPS']) ? 'https://' : 'http://';
    $qr_url = $protocol . $host . "/smart_attendance/student/mark.php?token=" . $token;

    echo json_encode([
        'status' => 'success',
        'message' => 'QR Code generated successfully',
        'qr_data' => $qr_url,
        'expires_at' => $expires_at
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error during QR generation']);
}
?>
