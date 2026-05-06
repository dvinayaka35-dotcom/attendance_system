<?php
// student/mark.php
require_once '../config/security.php';
require_login('student');

$token = $_GET['token'] ?? '';

if (empty($token)) {
    die("Invalid access. No token provided.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - Smart Attendance</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .mark-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 80px);
            text-align: center;
            padding: 2rem;
        }
        .status-box {
            max-width: 500px;
            width: 100%;
        }
        .icon-large {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <a href="dashboard.php" class="navbar-brand">Smart<span>Attendance</span></a>
    </nav>

    <div class="mark-container">
        <div class="glass-panel status-box">
            <h2>Marking Attendance...</h2>
            <p>Fetching your location to verify geofence.</p>
            <div id="loader" class="loader" style="display: block; margin-top: 2rem; width: 40px; height: 40px;"></div>
            
            <div id="result" style="display: none; margin-top: 2rem;">
                <div id="resultIcon" class="icon-large"></div>
                <h3 id="resultTitle"></h3>
                <p id="resultMsg"></p>
                <a href="dashboard.php" class="btn btn-primary" style="margin-top: 1.5rem;">Return to Dashboard</a>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
    <script>
        const token = "<?php echo htmlspecialchars($token); ?>";
        
        function showResult(isSuccess, title, message) {
            document.getElementById('loader').style.display = 'none';
            document.querySelector('.status-box h2').style.display = 'none';
            document.querySelector('.status-box p').style.display = 'none';
            
            const resultDiv = document.getElementById('result');
            resultDiv.style.display = 'block';
            
            document.getElementById('resultIcon').textContent = isSuccess ? '✅' : '❌';
            document.getElementById('resultTitle').textContent = title;
            document.getElementById('resultTitle').style.color = isSuccess ? 'var(--success)' : 'var(--danger)';
            document.getElementById('resultMsg').textContent = message;
        }

        async function markAttendance(lat, lng) {
            try {
                const response = await fetchJSON('../api/student/mark_attendance.php', {
                    method: 'POST',
                    body: { token, lat, lng }
                });
                
                if (response.status === 'success') {
                    showResult(true, 'Success!', response.message);
                } else {
                    showResult(false, 'Failed', response.message);
                }
            } catch (error) {
                showResult(false, 'Error', error.message);
            }
        }

        // Get Location
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    markAttendance(lat, lng);
                },
                (error) => {
                    let msg = "Location error.";
                    if (error.code === error.PERMISSION_DENIED) {
                        msg = "You denied the request for Geolocation. Cannot mark attendance.";
                    }
                    showResult(false, 'Location Required', msg);
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        } else {
            showResult(false, 'Not Supported', 'Geolocation is not supported by your browser.');
        }
    </script>
</body>
</html>
