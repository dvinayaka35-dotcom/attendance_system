<?php
// api/student/mark_attendance.php
require_once '../../config/database.php';
require_once '../../config/security.php';
require_once '../geofence_helper.php';

header('Content-Type: application/json');

require_login('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$token = $input['token'] ?? '';
$lat = $input['lat'] ?? null;
$lng = $input['lng'] ?? null;

if (empty($token) || $lat === null || $lng === null) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required data (token or location).']);
    exit;
}

try {
    // 1. Verify Token
    $stmt = $pdo->prepare("
        SELECT qs.*, c.start_time, c.end_time 
        FROM qr_sessions qs
        JOIN classes c ON qs.class_id = c.id
        WHERE qs.token = ? AND qs.is_active = TRUE AND qs.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $session = $stmt->fetch();

    if (!$session) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid or expired QR code.']);
        exit;
    }

    // 2. Verify Geofence (Assuming Geofence ID 1 is the College)
    // In a full implementation, the class might have a specific geofence ID linked to it.
    $geofenceCheck = isWithinGeofence($pdo, 1, $lat, $lng);
    
    if (!$geofenceCheck['is_valid']) {
        $dist = round($geofenceCheck['distance']);
        echo json_encode([
            'status' => 'error', 
            'message' => "You are outside the allowed area. Distance: {$dist}m from center. Allowed: {$geofenceCheck['radius']}m."
        ]);
        exit;
    }

    // 3. Determine Late Status
    $current_time = time();
    $start_time = strtotime(date('Y-m-d') . ' ' . $session['start_time']);
    
    // If more than 10 mins past start time
    $status = 'Present';
    if (($current_time - $start_time) > 600) {
        $status = 'Late';
    }

    // 4. Mark Attendance
    // We use INSERT IGNORE or check first to prevent duplicate marking
    $checkStmt = $pdo->prepare("SELECT id FROM attendance_records WHERE student_id = ? AND qr_session_id = ?");
    $checkStmt->execute([$_SESSION['user_id'], $session['id']]);
    
    if ($checkStmt->rowCount() > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Attendance already marked for this class.']);
        exit;
    }

    $insertStmt = $pdo->prepare("
        INSERT INTO attendance_records (student_id, qr_session_id, status, latitude, longitude) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $insertStmt->execute([$_SESSION['user_id'], $session['id'], $status, $lat, $lng]);

    echo json_encode([
        'status' => 'success', 
        'message' => "Attendance marked successfully as $status!"
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Database error while marking attendance.']);
}
?>
