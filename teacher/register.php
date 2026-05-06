<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Registration - Smart Attendance</title>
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
                <h2>Teacher Registration</h2>
                <p>Create your faculty account</p>
            </div>
            
            <div id="alert-container"></div>
            
            <form id="registerForm">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" id="name" class="form-control" placeholder="Prof. Jane Doe" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" id="email" class="form-control" placeholder="jane.doe@nttf.edu" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" id="password" class="form-control" placeholder="Min 8 chars, 1 Uppercase, 1 Number, 1 Special" required>
                </div>
                
                <button type="submit" id="submitBtn" class="btn btn-primary" style="width: 100%;">Register</button>
            </form>
            
            <div class="switch-auth">
                Already registered? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>

    <script src="../js/main.js"></script>
    <script>
        document.getElementById('registerForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const name = document.getElementById('name').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!Validators.isEmail(email)) {
                showAlert('Please enter a valid email address.');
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
                    body: { role: 'teacher', name, email, password }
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
