<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Session configuration BEFORE starting the session
ini_set('session.gc_maxlifetime', 3600); // 1 hour
ini_set('session.cookie_lifetime', 3600);

// Start session with proper configuration
session_start();

// Debug mode - set to false in production
$debug_mode = false;

if ($debug_mode) {
    echo "<div style='background:#f0f0f0;padding:10px;margin:10px;border:1px solid #ccc;'>";
    echo "<strong>DEBUG INFO:</strong><br>";
    echo "Session ID: " . session_id() . "<br>";
    echo "Admin ID in session: " . (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'NOT SET') . "<br>";
    echo "Session data: <pre>" . print_r($_SESSION, true) . "</pre>";
    echo "</div>";
}

require_once '../config/database.php';

$success = '';
$error = '';
$admin = null;

// Enhanced session validation
function validateAdminSession() {
    global $debug_mode;
    
    if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
        if ($debug_mode) {
            echo "<div style='color:red;'>DEBUG: No admin_id in session</div>";
        }
        return false;
    }
    
    // Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 3600)) {
        if ($debug_mode) {
            echo "<div style='color:red;'>DEBUG: Session expired</div>";
        }
        session_unset();
        session_destroy();
        return false;
    }
    
    $_SESSION['last_activity'] = time();
    return true;
}

// Check if admin is logged in
if (!validateAdminSession()) {
    header("Location: login.php?error=session_expired");
    exit();
}

// Database connection validation
try {
    if (!isset($db) || !$db) {
        throw new Exception("Database connection not established");
    }
    
    // Test database connection
    $db->query("SELECT 1");
    
} catch (Exception $e) {
    $error = "Database connection error: " . $e->getMessage();
    if ($debug_mode) {
        echo "<div style='color:red;'>DEBUG: " . $error . "</div>";
    }
}

// Get current admin info with enhanced error handling
if (empty($error)) {
    try {
        if ($debug_mode) {
            echo "<div style='color:blue;'>DEBUG: Fetching admin with ID: " . $_SESSION['admin_id'] . "</div>";
        }
        
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE id = ? AND is_active = 1");
        if (!$stmt) {
            throw new Exception("Failed to prepare statement: " . implode(" ", $db->errorInfo()));
        }
        
        $result = $stmt->execute([$_SESSION['admin_id']]);
        if (!$result) {
            throw new Exception("Failed to execute query: " . implode(" ", $stmt->errorInfo()));
        }
        
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($debug_mode) {
            echo "<div style='color:blue;'>DEBUG: Query result: " . ($admin ? "Found admin" : "No admin found") . "</div>";
        }
        
        if (!$admin) {
            if ($debug_mode) {
                echo "<div style='color:red;'>DEBUG: Admin not found or inactive in database</div>";
            }
            session_unset();
            session_destroy();
            header("Location: login.php?error=account_not_found");
            exit();
        }
        
        // Update session data
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_role'] = $admin['role'];
        
    } catch (Exception $e) {
        $error = "Failed to load profile information: " . $e->getMessage();
        if ($debug_mode) {
            echo "<div style='color:red;'>DEBUG: " . $error . "</div>";
        }
    }
}

// Handle profile update
if ($_POST && isset($_POST['update_profile']) && $admin) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    
    // Validation
    if (empty($username) || empty($email)) {
        $error = "Username and email are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } elseif (strlen($username) < 3) {
        $error = "Username must be at least 3 characters long";
    } else {
        try {
            // Check if username or email already exists for other users
            $check_stmt = $db->prepare("SELECT id FROM admin_users WHERE (username = ? OR email = ?) AND id != ?");
            $check_stmt->execute([$username, $email, $_SESSION['admin_id']]);
            
            if ($check_stmt->rowCount() > 0) {
                $error = "Username or email already exists";
            } else {
                // Begin transaction
                $db->beginTransaction();
                
                $update_stmt = $db->prepare("UPDATE admin_users SET username = ?, email = ?, updated_at = NOW() WHERE id = ?");
                $result = $update_stmt->execute([$username, $email, $_SESSION['admin_id']]);
                
                if ($result) {
                    $db->commit();
                    
                    // Update session and local variables
                    $_SESSION['admin_username'] = $username;
                    $_SESSION['admin_email'] = $email;
                    $admin['username'] = $username;
                    $admin['email'] = $email;
                    
                    $success = "Profile updated successfully";
                } else {
                    $db->rollBack();
                    $error = "Failed to update profile";
                }
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = "Failed to update profile: " . $e->getMessage();
        }
    }
}

// Handle password change
if ($_POST && isset($_POST['change_password']) && $admin) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "All password fields are required";
    } elseif (!password_verify($current_password, $admin['password_hash'])) {
        $error = "Current password is incorrect";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match";
    } elseif (strlen($new_password) < 8) {
        $error = "New password must be at least 8 characters long";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $new_password)) {
        $error = "Password must contain at least one lowercase letter, one uppercase letter, and one number";
    } else {
        try {
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $db->beginTransaction();
            
            $update_stmt = $db->prepare("UPDATE admin_users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
            $result = $update_stmt->execute([$new_password_hash, $_SESSION['admin_id']]);
            
            if ($result) {
                $db->commit();
                $admin['password_hash'] = $new_password_hash;
                $success = "Password changed successfully";
            } else {
                $db->rollBack();
                $error = "Failed to change password";
            }
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = "Failed to change password: " . $e->getMessage();
        }
    }
}

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - Quiz Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 1rem;
        }
        
        .profile-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
            animation: slideIn 0.5s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .profile-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }
        
        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.1;
        }
        
        .profile-header h1 {
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
            position: relative;
            z-index: 1;
        }
        
        .profile-header p {
            position: relative;
            z-index: 1;
            opacity: 0.9;
        }
        
        .profile-content {
            padding: 2rem;
        }
        
        .profile-section {
            margin-bottom: 2rem;
            padding: 2rem;
            border: 1px solid #e1e8ed;
            border-radius: 12px;
            background: #fafbfc;
            transition: all 0.3s ease;
        }
        
        .profile-section:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .profile-section h2 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid #3498db;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            color: #555;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            transform: translateY(-1px);
        }
        
        .btn {
            padding: 0.875rem 2rem;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
        }
        
        .btn-secondary:hover {
            box-shadow: 0 5px 15px rgba(149, 165, 166, 0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        
        .btn-danger:hover {
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }
        
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: fadeIn 0.5s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .alert-error {
            background: linear-gradient(135deg, #fee, #fdd);
            color: #c33;
            border-left: 4px solid #e74c3c;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #efe, #dfd);
            color: #2d5;
            border-left: 4px solid #27ae60;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .info-item {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid #e1e8ed;
            transition: all 0.3s ease;
        }
        
        .info-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .info-label {
            font-weight: 600;
            color: #7f8c8d;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .info-value {
            color: #2c3e50;
            font-size: 1.1rem;
            font-weight: 500;
        }
        
        .actions {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid #e1e8ed;
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .password-strength {
            margin-top: 0.5rem;
            font-size: 0.8rem;
        }
        
        .strength-weak { color: #e74c3c; }
        .strength-medium { color: #f39c12; }
        .strength-strong { color: #27ae60; }
        
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }
        
        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid #fff;
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-active {
            background: #d5f4e6;
            color: #27ae60;
        }
        
        .status-inactive {
            background: #fadbd8;
            color: #e74c3c;
        }
        
        @media (max-width: 768px) {
            .profile-container {
                margin: 0;
                border-radius: 0;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="profile-header">
            <h1><i class="fas fa-user-shield"></i> Admin Profile</h1>
            <p>Manage your account settings and security</p>
        </div>
        
        <div class="profile-content">
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($admin): ?>
            <!-- Account Information -->
            <div class="profile-section">
                <h2><i class="fas fa-info-circle"></i> Account Information</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-user"></i> Username</div>
                        <div class="info-value"><?php echo htmlspecialchars($admin['username']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-envelope"></i> Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($admin['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-user-tag"></i> Role</div>
                        <div class="info-value"><?php echo ucfirst(htmlspecialchars($admin['role'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-clock"></i> Last Login</div>
                        <div class="info-value">
                            <?php echo $admin['last_login'] ? date('M d, Y H:i', strtotime($admin['last_login'])) : 'Never'; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-calendar-plus"></i> Account Created</div>
                        <div class="info-value"><?php echo date('M d, Y', strtotime($admin['created_at'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-toggle-on"></i> Status</div>
                        <div class="info-value">
                            <span class="status-badge <?php echo $admin['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $admin['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Update Profile -->
            <div class="profile-section">
                <h2><i class="fas fa-edit"></i> Update Profile</h2>
                <form method="POST" id="profileForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username"><i class="fas fa-user"></i> Username:</label>
                            <input type="text" id="username" name="username" required 
                                   value="<?php echo htmlspecialchars($admin['username']); ?>"
                                   minlength="3" maxlength="50">
                        </div>
                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email:</label>
                            <input type="email" id="email" name="email" required 
                                   value="<?php echo htmlspecialchars($admin['email']); ?>"
                                   maxlength="100">
                        </div>
                    </div>
                    <button type="submit" name="update_profile" class="btn">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
            </div>
            
            <!-- Change Password -->
            <div class="profile-section">
                <h2><i class="fas fa-key"></i> Change Password</h2>
                <form method="POST" id="passwordForm">
                    <div class="form-group">
                        <label for="current_password"><i class="fas fa-lock"></i> Current Password:</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password"><i class="fas fa-key"></i> New Password:</label>
                            <input type="password" id="new_password" name="new_password" required 
                                   minlength="8" onkeyup="checkPasswordStrength()">
                            <div id="password-strength" class="password-strength"></div>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password"><i class="fas fa-check-double"></i> Confirm New Password:</label>
                            <input type="password" id="confirm_password" name="confirm_password" required
                                   onkeyup="checkPasswordMatch()">
                            <div id="password-match" class="password-strength"></div>
                        </div>
                    </div>
                    <button type="submit" name="change_password" class="btn">
                        <i class="fas fa-shield-alt"></i> Change Password
                    </button>
                </form>
            </div>
            <?php endif; ?>
            
            <div class="actions">
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="settings.php" class="btn btn-secondary">
                    <i class="fas fa-cog"></i> Settings
                </a>
                <a href="logout.php" class="btn btn-danger" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <script>
        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthDiv = document.getElementById('password-strength');
            
            let strength = 0;
            let feedback = [];
            
            if (password.length >= 8) strength++;
            else feedback.push('At least 8 characters');
            
            if (password.match(/[a-z]/)) strength++;
            else feedback.push('One lowercase letter');
            
            if (password.match(/[A-Z]/)) strength++;
            else feedback.push('One uppercase letter');
            
            if (password.match(/\d/)) strength++;
            else feedback.push('One number');
            
            if (password.match(/[^a-zA-Z\d]/)) strength++;
            
            let strengthText = '';
            let className = '';
            
            if (strength < 2) {
                strengthText = 'Weak';
                className = 'strength-weak';
            } else if (strength < 4) {
                strengthText = 'Medium';
                className = 'strength-medium';
            } else {
                strengthText = 'Strong';
                className = 'strength-strong';
            }
            
            if (password.length > 0) {
                strengthDiv.innerHTML = `<span class="${className}">Password Strength: ${strengthText}</span>`;
                if (feedback.length > 0) {
                    strengthDiv.innerHTML += `<br><small>Missing: ${feedback.join(', ')}</small>`;
                }
            } else {
                strengthDiv.innerHTML = '';
            }
        }
        
        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchDiv = document.getElementById('password-match');
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    matchDiv.innerHTML = '<span class="strength-strong">Passwords match</span>';
                } else {
                    matchDiv.innerHTML = '<span class="strength-weak">Passwords do not match</span>';
                }
            } else {
                matchDiv.innerHTML = '';
            }
        }
        
        // Form submission with loading state
        document.getElementById('profileForm').addEventListener('submit', function() {
            const btn = this.querySelector('button[type="submit"]');
            btn.classList.add('loading');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
        });
        
        document.getElementById('passwordForm').addEventListener('submit', function() {
            const btn = this.querySelector('button[type="submit"]');
            btn.classList.add('loading');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Changing...';
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>