<?php
// student/dashboard.php
require_once '../config/security.php';
require_once '../config/database.php';
require_login('student');

// Fetch overall attendance stats for the student
$student_id = $_SESSION['user_id'];

$statsQuery = "
    SELECT 
        COUNT(*) as total_classes,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN status = 'Exit' THEN 1 ELSE 0 END) as exit_count
    FROM attendance_records 
    WHERE student_id = ?
";
$stmt = $pdo->prepare($statsQuery);
$stmt->execute([$student_id]);
$stats = $stmt->fetch();

$total = $stats['total_classes'] > 0 ? $stats['total_classes'] : 1; // avoid division by zero
$present_percent = round((($stats['present_count'] + $stats['late_count']) / $total) * 100);

// Fetch recent attendance history
$historyQuery = "
    SELECT a.marked_at, a.status, c.name as class_name, s.name as subject_name, s.type 
    FROM attendance_records a
    JOIN qr_sessions qs ON a.qr_session_id = qs.id
    JOIN classes c ON qs.class_id = c.id
    JOIN subjects s ON qs.subject_id = s.id
    WHERE a.student_id = ?
    ORDER BY a.marked_at DESC
    LIMIT 10
";
$histStmt = $pdo->prepare($historyQuery);
$histStmt->execute([$student_id]);
$history = $histStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Smart Attendance</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            text-align: center;
            padding: 1.5rem;
        }
        .stat-card h3 {
            font-size: 2.5rem;
            color: var(--accent-primary);
            margin-bottom: 0.5rem;
        }
        .table-container {
            width: 100%;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        th {
            color: var(--accent-secondary);
            font-family: var(--font-heading);
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: bold;
        }
        .status-Present { background: rgba(0, 230, 118, 0.2); color: var(--success); }
        .status-Late { background: rgba(255, 179, 0, 0.2); color: var(--warning); }
        .status-Exit { background: rgba(255, 75, 75, 0.2); color: var(--danger); }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="navbar-brand">Smart<span>Attendance</span></div>
        <ul class="nav-links">
            <li>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></li>
            <li><a href="../api/auth/logout.php" class="btn btn-outline" style="padding: 0.5rem 1rem;">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="dashboard-header">
            <h2>Your Dashboard</h2>
            <!-- The scanner button relies on the teacher showing the QR code on screen -->
            <p>Scan a QR code to mark attendance</p>
        </div>

        <div class="stats-grid">
            <div class="glass-panel stat-card">
                <h3><?php echo $present_percent; ?>%</h3>
                <p>Overall Attendance</p>
            </div>
            <div class="glass-panel stat-card">
                <h3><?php echo $stats['present_count']; ?></h3>
                <p>Classes Present</p>
            </div>
            <div class="glass-panel stat-card">
                <h3 style="color: var(--warning);"><?php echo $stats['late_count']; ?></h3>
                <p>Classes Late</p>
            </div>
            <div class="glass-panel stat-card">
                <h3 style="color: var(--danger);"><?php echo $stats['exit_count']; ?></h3>
                <p>Classes Exited Early</p>
            </div>
        </div>

        <div class="glass-panel">
            <h3>Recent Attendance History</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Class</th>
                            <th>Subject</th>
                            <th>Type</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($history) > 0): ?>
                            <?php foreach ($history as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y, H:i', strtotime($record['marked_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['type']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $record['status']; ?>">
                                            <?php echo htmlspecialchars($record['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center;">No attendance records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>
