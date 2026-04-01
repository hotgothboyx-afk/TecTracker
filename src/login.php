<?php
/**
 * Login Page
 * 
 * Handles user authentication with username and pass.
 * Redirects to dashboard.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/* ---- Redirect to dashboard if already logged in ---- */
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

/* ---- Process login form submission ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    /* ---- Validate CSRF token ---- */
    requireCSRF();
    
    /* ---- Validate that both fields are filled ---- */
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        /* ---- Attempt to authenticate the user ---- */
        $user = authenticateUser($pdo, $username, $password);
        
        if ($user) {
            /* ---- Create session and redirect to dashboard ---- */
            createSession($user);
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TEC Certification Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- ---- Login Form Container ---- -->
    <div class="login-container">
        <div class="login-card">
            <h1>TEC Certification Tracker</h1>
            <p class="subtitle">Prince George's Community College<br>Technology, Engineering &amp; Construction Management</p>
            
            <!-- Display error message if login fails -->
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <!-- Login form -->
            <form method="POST" action="login.php">
                <?php csrfField(); ?>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required 
                           value="<?= htmlspecialchars($username ?? '') ?>"
                           placeholder="Enter your username">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required
                           placeholder="Enter your password">
                </div>
                
                <button type="submit" class="btn btn-primary">Log In</button>
            </form>
        </div>
    </div>
</body>
</html>
