<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - Smart Attendance</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .auth-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 80px);
            padding: 2rem;
        }
        .auth-card {
            width: 100%;
            max-width: 400px;
        }
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .auth-header h2 {
            color: var(--accent-primary);
        }
        .switch-auth {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <a href="../index.php" class="navbar-brand">Smart<span>Attendance</span></a>
    </nav>

    <div class="auth-container">
        <div class="glass-panel auth-card">
            <div class="auth-header">
                <h2>Student Portal</h2>
                <p>Login to mark attendance</p>
            </div>
            
            <div id="alert-container"></div>
            
            <form id="loginForm">
                <div class="form-group">
                    <label class="form-label">Token Number</label>
                    <input type="text" id="token_number" class="form-control" placeholder="Enter your token number" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" id="password" class="form-control" placeholder="Enter password" required>
                </div>
                
                <button type="submit" id="submitBtn" class="btn btn-primary" style="width: 100%;">Login</button>
            </form>
            
            <div class="switch-auth">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
    <script>
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const token_number = document.getElementById('token_number').value;
            const password = document.getElementById('password').value;
            
            if(!token_number || !password) {
                showAlert('All fields are required');
                return;
            }
            
            toggleButtonLoader('submitBtn', true);
            
            try {
                const response = await fetchJSON('../api/auth/login.php', {
                    method: 'POST',
                    body: { role: 'student', token_number, password }
                });
                
                if (response.status === 'success') {
                    window.location.href = response.redirect;
                } else {
                    showAlert(response.message);
                }
            } catch (error) {
                showAlert(error.message);
            } finally {
                toggleButtonLoader('submitBtn', false);
            }
        });
    </script>
</body>
</html>
