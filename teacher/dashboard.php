<?php
// teacher/dashboard.php
require_once '../config/security.php';
require_once '../config/database.php';
require_login('teacher');

// Fetch assigned subjects (assuming they are assigned, or just fetch all for MVP)
$subjStmt = $pdo->query("SELECT * FROM subjects");
$subjects = $subjStmt->fetchAll();

// Fetch all class periods
$clsStmt = $pdo->query("SELECT * FROM classes ORDER BY start_time ASC");
$classes = $clsStmt->fetchAll();

// Analytics: Recent active sessions for this teacher
$teacher_id = $_SESSION['user_id'];
$sessQuery = "
    SELECT qs.id, c.name as class_name, s.name as subject_name, qs.session_date, qs.is_active,
           (SELECT COUNT(*) FROM attendance_records WHERE qr_session_id = qs.id AND status = 'Present') as present_count,
           (SELECT COUNT(*) FROM attendance_records WHERE qr_session_id = qs.id AND status = 'Late') as late_count
    FROM qr_sessions qs
    JOIN classes c ON qs.class_id = c.id
    JOIN subjects s ON qs.subject_id = s.id
    WHERE qs.teacher_id = ?
    ORDER BY qs.created_at DESC LIMIT 5
";
$sessStmt = $pdo->prepare($sessQuery);
$sessStmt->execute([$teacher_id]);
$recent_sessions = $sessStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Smart Attendance</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        @media (max-width: 768px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
        .qr-display {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: #fff;
            border-radius: 12px;
            margin-top: 1rem;
        }
        #qrcode {
            margin-bottom: 1rem;
        }
        #qrcode img {
            max-width: 100%;
        }
        .stats-table {
            width: 100%;
            border-collapse: collapse;
        }
        .stats-table th, .stats-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .stats-table th { color: var(--accent-secondary); }
        .badge {
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
        }
        .badge-active { background: var(--success); color: #000; }
        .badge-inactive { background: var(--text-secondary); color: #000; }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="navbar-brand">Smart<span>Attendance</span></div>
        <ul class="nav-links">
            <li>Welcome, Prof. <?php echo htmlspecialchars($_SESSION['name']); ?></li>
            <li><a href="../api/auth/logout.php" class="btn btn-outline" style="padding: 0.5rem 1rem;">Logout</a></li>
        </ul>
    </nav>

    <div class="container">
        <h2 style="margin-bottom: 2rem;">Teacher Dashboard</h2>
        
        <div class="dashboard-grid">
            <!-- QR Generator Panel -->
            <div class="glass-panel">
                <h3>Generate Class QR Code</h3>
                <p style="color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.9rem;">Select the class and subject to initiate a session.</p>
                
                <div id="alert-container"></div>
                
                <form id="qrForm">
                    <div class="form-group">
                        <label class="form-label">Class Period</label>
                        <select id="class_id" class="form-control" required>
                            <option value="">Select Class...</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?php echo $c['id']; ?>">
                                    <?php echo htmlspecialchars($c['name']) . " (" . date('H:i', strtotime($c['start_time'])) . " - " . date('H:i', strtotime($c['end_time'])) . ")"; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <select id="subject_id" class="form-control" required>
                            <option value="">Select Subject...</option>
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?php echo $s['id']; ?>">
                                    <?php echo htmlspecialchars($s['name']) . " [" . $s['type'] . "]"; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" id="generateBtn" class="btn btn-primary" style="width: 100%;">Generate QR</button>
                </form>
                
                <div id="qrResult" style="display: none;">
                    <div class="qr-display">
                        <div id="qrcode"></div>
                        <p style="color: #333; font-weight: bold; margin-bottom: 0.5rem;">Scan to mark attendance</p>
                        <p id="qrExpiry" style="color: var(--danger); font-size: 0.85rem;"></p>
                    </div>
                </div>
            </div>

            <!-- Recent Sessions Panel -->
            <div class="glass-panel">
                <h3>Recent Class Sessions</h3>
                <div style="overflow-x: auto; margin-top: 1rem;">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Class</th>
                                <th>Subject</th>
                                <th>Present</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($recent_sessions) > 0): ?>
                                <?php foreach($recent_sessions as $sess): ?>
                                    <tr>
                                        <td><?php echo date('d M', strtotime($sess['session_date'])); ?></td>
                                        <td><?php echo htmlspecialchars($sess['class_name']); ?></td>
                                        <td><?php echo htmlspecialchars($sess['subject_name']); ?></td>
                                        <td>
                                            <span style="color: var(--success); font-weight: bold;"><?php echo $sess['present_count']; ?></span> + 
                                            <span style="color: var(--warning);"><?php echo $sess['late_count']; ?></span>
                                        </td>
                                        <td>
                                            <?php if($sess['is_active']): ?>
                                                <span class="badge badge-active">Active</span>
                                            <?php else: ?>
                                                <span class="badge badge-inactive">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align:center;">No recent sessions found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
    <script src="../js/qrcode.min.js"></script>
    <script>
        let qrCodeObj = null;

        document.getElementById('qrForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const class_id = document.getElementById('class_id').value;
            const subject_id = document.getElementById('subject_id').value;
            
            toggleButtonLoader('generateBtn', true);
            
            try {
                const response = await fetchJSON('../api/teacher/generate_qr.php', {
                    method: 'POST',
                    body: { class_id, subject_id }
                });
                
                if (response.status === 'success') {
                    // Display QR
                    document.getElementById('qrResult').style.display = 'block';
                    
                    // Clear previous
                    if (qrCodeObj) {
                        qrCodeObj.clear();
                        document.getElementById('qrcode').innerHTML = '';
                    }
                    
                    qrCodeObj = new QRCode(document.getElementById("qrcode"), {
                        text: response.qr_data,
                        width: 250,
                        height: 250,
                        colorDark : "#000000",
                        colorLight : "#ffffff",
                        correctLevel : QRCode.CorrectLevel.H
                    });
                    
                    document.getElementById('qrExpiry').textContent = `Valid until: ${response.expires_at}`;
                    showAlert(response.message, 'success');
                } else {
                    showAlert(response.message);
                }
            } catch (error) {
                showAlert(error.message);
            } finally {
                toggleButtonLoader('generateBtn', false);
            }
        });
    </script>
</body>
</html>
