<?php
session_start();

// Check if user confirmed logout
if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    // Destroy all session data
    session_unset();
    session_destroy();
    
    // Clear the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Redirect to login page
    header("Location: login.php?logged_out=1");
    exit();
}

// If no confirmation, show confirmation page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout Confirmation</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .logout-container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .logout-icon {
            font-size: 4rem;
            color: #e74c3c;
            margin-bottom: 1rem;
        }
        
        .logout-header h1 {
            color: #2c3e50;
            margin-bottom: 1rem;
        }
        
        .logout-header p {
            color: #7f8c8d;
            margin-bottom: 2rem;
        }
        
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }
        
        .btn {
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-yes {
            background: #e74c3c;
            color: white;
        }
        
        .btn-yes:hover {
            background: #c0392b;
        }
        
        .btn-no {
            background: #95a5a6;
            color: white;
        }
        
        .btn-no:hover {
            background: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <div class="logout-icon">⚠️</div>
        <div class="logout-header">
            <h1>Confirm Logout</h1>
            <p>Are you sure you want to logout from the admin dashboard?</p>
        </div>
        
        <div class="btn-group">
            <a href="logout.php?confirm=yes" class="btn btn-yes">Yes, Logout</a>
            <a href="index.php" class="btn btn-no">No, Stay</a>
        </div>
    </div>
</body>
</html>