<?php
/**
 * Authentication Helper Functions
 * 
 * TEC Department Certification Tracker
 * Prince George's Community College
 * 
 * This file provides functions for user authentication,
 * session management, and role-based access control.
 * Two access levels: 'read' (view only) and 'readwrite' (full access).
 */

/* ---- Start session if not already started ---- */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if the current user is logged in
 * Returns true if a valid session exists
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get the current user's role
 * Returns 'read' or 'readwrite', or null if not logged in
 */
function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Check if the current user has write permissions
 * Only 'readwrite' role users can add/edit/delete records
 */
function canWrite() {
    return getUserRole() === 'readwrite';
}

/**
 * Require authentication - redirect to login if not authenticated
 * Call this at the top of any page that requires login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Require write access - show error if user only has read permissions
 * Call this before any add/edit/delete operations
 */
function requireWrite() {
    requireLogin();
    if (!canWrite()) {
        $_SESSION['error'] = 'You do not have permission to perform this action.';
        header('Location: index.php');
        exit;
    }
}

/**
 * Authenticate a user with username and password
 * Returns user data array on success, false on failure
 */
function authenticateUser($pdo, $username, $password) {
    /* ---- Prepare statement to prevent SQL injection ---- */
    $stmt = $pdo->prepare("SELECT id, username, full_name, role, password_hash FROM users WHERE username = :username");
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    /* ---- Verify password against stored hash ---- */
    if ($user && password_verify($password, $user['password_hash'])) {
        return $user;
    }
    return false;
}

/**
 * Create a new user session after successful login
 * Stores user details in the session for subsequent requests
 */
function createSession($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
}

/**
 * Destroy the current session (logout)
 * Clears all session data and redirects to login
 */
function logout() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

/**
 * Generate a CSRF token and store it in the session
 * Returns the token for embedding in forms
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a submitted CSRF token against the session token
 * Returns true if the token is valid
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Output a hidden CSRF token input field for forms
 */
function csrfField() {
    $token = generateCSRFToken();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Verify CSRF token on POST requests
 * Redirects back with error if token is invalid
 */
function requireCSRF() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Invalid form submission. Please try again.';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        }
    }
}
?>
