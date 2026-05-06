<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - Smart Attendance</title>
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
            max-width: 500px;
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
        .form-row {
            display: flex;
            gap: 1rem;
        }
        .form-row .form-group {
            flex: 1;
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
                <h2>Student Registration</h2>
                <p>Create your attendance profile</p>
            </div>
            
            <div id="alert-container"></div>
            
            <form id="registerForm">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" id="name" class="form-control" placeholder="John Doe" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Token Number</label>
                        <input type="text" id="token_number" class="form-control" placeholder="NTTF1234" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Mobile Number</label>
                        <input type="tel" id="mobile" class="form-control" placeholder="10-digit number" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" id="password" class="form-control" placeholder="Min 8 chars, 1 Uppercase, 1 Number, 1 Special" required>
                </div>
                
                <button type="submit" id="submitBtn" class="btn btn-primary" style="width: 100%;">Register</button>
            </form>
            
            <div class="switch-auth">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
    <script>
        document.getElementById('registerForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const name = document.getElementById('name').value;
            const token_number = document.getElementById('token_number').value;
            const mobile = document.getElementById('mobile').value;
            const password = document.getElementById('password').value;
            
            // Client-side validation
            if (!Validators.isMobile(mobile)) {
                showAlert('Please enter a valid 10-digit mobile number.');
                return;
            }
            
            if (!Validators.isStrongPassword(password)) {
                showAlert('Password must be at least 8 characters and include uppercase, lowercase, number, and special character.');
                return;
            }
            
            toggleButtonLoader('submitBtn', true);
            
            try {
                const response = await fetchJSON('../api/auth/register.php', {
                    method: 'POST',
                    body: { role: 'student', name, token_number, mobile, password }
                });
                
                if (response.status === 'success') {
                    showAlert(response.message, 'success');
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 2000);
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
