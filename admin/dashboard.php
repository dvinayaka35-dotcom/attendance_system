<?php
// admin/dashboard.php
require_once '../config/security.php';
require_once '../config/database.php';
require_login('admin');

// 1. Get Overall Stats
$stats = [
    'students' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'teachers' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn(),
    'sessions' => $pdo->query("SELECT COUNT(*) FROM qr_sessions")->fetchColumn(),
    'records' => $pdo->query("SELECT COUNT(*) FROM attendance_records")->fetchColumn()
];

// 2. Get Users for Management Table
$usersStmt = $pdo->query("SELECT id, name, role, email, mobile, token_number, is_verified, created_at FROM users WHERE role != 'admin' ORDER BY created_at DESC LIMIT 50");
$users = $usersStmt->fetchAll();

// 3. Get Recent System-wide Attendance Records
$attStmt = $pdo->query("
    SELECT a.id, u.name as student_name, u.token_number, c.name as class_name, s.name as subject_name, a.status, a.marked_at
    FROM attendance_records a
    JOIN users u ON a.student_id = u.id
    JOIN qr_sessions qs ON a.qr_session_id = qs.id
    JOIN classes c ON qs.class_id = c.id
    JOIN subjects s ON qs.subject_id = s.id
    ORDER BY a.marked_at DESC LIMIT 50
");
$records = $attStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Smart Attendance</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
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
        .admin-tables {
            display: grid;
            grid-template-columns: 1fr;
            gap: 2rem;
        }
        .table-container {
            width: 100%;
            overflow-x: auto;
            margin-top: 1rem;
            max-height: 400px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        th {
            color: var(--accent-secondary);
            font-family: var(--font-heading);
            position: sticky;
            top: 0;
            background: var(--bg-panel);
            backdrop-filter: blur(10px);
        }
        .status-Present { color: var(--success); font-weight: bold; }
        .status-Late { color: var(--warning); font-weight: bold; }
        .status-Exit { color: var(--danger); font-weight: bold; }
        .role-badge {
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            background: rgba(255,255,255,0.1);
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="navbar-brand">Smart<span>Attendance</span> Admin</div>
        <ul class="nav-links">
            <li>Welcome, System Admin</li>
            <li><a href="../api/auth/logout.php" class="btn btn-outline" style="padding: 0.5rem 1rem;">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <div class="stats-grid">
            <div class="glass-panel stat-card">
                <h3><?php echo $stats['students']; ?></h3>
                <p>Registered Students</p>
            </div>
            <div class="glass-panel stat-card">
                <h3><?php echo $stats['teachers']; ?></h3>
                <p>Faculty Members</p>
            </div>
            <div class="glass-panel stat-card">
                <h3><?php echo $stats['sessions']; ?></h3>
                <p>Classes Held</p>
            </div>
            <div class="glass-panel stat-card">
                <h3><?php echo $stats['records']; ?></h3>
                <p>Total Check-ins</p>
            </div>
        </div>

        <div class="admin-tables">
            <!-- Recent Attendance -->
            <div class="glass-panel">
                <h3>System-Wide Recent Attendance (Last 50)</h3>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Date/Time</th>
                                <th>Student Name</th>
                                <th>Token</th>
                                <th>Class</th>
                                <th>Subject</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($records as $rec): ?>
                                <tr>
                                    <td><?php echo date('d M Y, H:i', strtotime($rec['marked_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($rec['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($rec['token_number']); ?></td>
                                    <td><?php echo htmlspecialchars($rec['class_name']); ?></td>
                                    <td><?php echo htmlspecialchars($rec['subject_name']); ?></td>
                                    <td class="status-<?php echo $rec['status']; ?>"><?php echo htmlspecialchars($rec['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if(empty($records)): ?>
                                <tr><td colspan="6" style="text-align:center;">No records found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- User Management -->
            <div class="glass-panel">
                <h3>User Directory (Last 50 Registered)</h3>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Joined</th>
                                <th>Role</th>
                                <th>Name</th>
                                <th>Identifier (Email/Mobile/Token)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $user): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                    <td><span class="role-badge"><?php echo ucfirst($user['role']); ?></span></td>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td>
                                        <?php 
                                            if($user['role'] === 'student') echo htmlspecialchars($user['token_number']) . ' / ' . htmlspecialchars($user['mobile']);
                                            else echo htmlspecialchars($user['email']);
                                        ?>
                                    </td>
                                    <td>
                                        <?php if($user['is_verified']): ?>
                                            <span style="color:var(--success)">Verified</span>
                                        <?php else: ?>
                                            <span style="color:var(--warning)">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if(empty($users)): ?>
                                <tr><td colspan="5" style="text-align:center;">No users found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
