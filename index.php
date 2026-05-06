<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Attendance System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Landing Page Specific Styles */
        .hero {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 80px); /* subtract navbar */
            text-align: center;
            padding: 2rem;
        }

        .hero h1 {
            font-size: 4rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--accent-primary), #fff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: var(--neon-glow);
        }

        .hero p {
            font-size: 1.2rem;
            color: var(--text-secondary);
            max-width: 600px;
            margin-bottom: 3rem;
        }

        .module-cards {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .card {
            width: 300px;
            text-align: center;
            transition: transform var(--transition-smooth);
            text-decoration: none;
            color: inherit;
        }

        .card:hover {
            transform: translateY(-10px);
        }

        .card h2 {
            color: var(--accent-primary);
            margin-bottom: 1rem;
        }

        .card p {
            font-size: 0.95rem;
            margin-bottom: 2rem;
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="navbar-brand">Smart<span>Attendance</span></div>
    </nav>

    <div class="hero">
        <h1>Welcome to the Future of Attendance</h1>
        <p>A secure, geofenced, QR-based smart attendance tracking system designed for absolute precision and reliability.</p>
        
        <div class="module-cards">
            <a href="student/login.php" class="card glass-panel">
                <h2>👨‍🎓 Student Portal</h2>
                <p>Scan QR codes within the campus geofence to securely mark your attendance.</p>
                <div class="btn btn-outline">Enter Portal</div>
            </a>
            
            <a href="teacher/login.php" class="card glass-panel">
                <h2>👩‍🏫 Teacher Portal</h2>
                <p>Generate secure, time-bound QR codes and track class attendance analytics.</p>
                <div class="btn btn-outline">Enter Portal</div>
            </a>
            
            <a href="admin/login.php" class="card glass-panel">
                <h2>⚙️ Admin Portal</h2>
                <p>Manage users, configure geofences, and oversee system operations.</p>
                <div class="btn btn-outline">Enter Portal</div>
            </a>
        </div>
    </div>

</body>
</html>
