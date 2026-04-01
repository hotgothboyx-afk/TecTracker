<?php
/**
 * Initial Setup Script
 * 
 * Creates default admin and viewer accounts.
 * Run this once to initialize the system.
 * This script only works when no users exist in the database.
 */

require_once __DIR__ . '/db.php';

/* ---- Security: Only allow setup if no users exist ---- */
$existingCheck = $pdo->query("SELECT COUNT(*) as cnt FROM users")->fetch()['cnt'];
if ($existingCheck > 0) {
    echo "<p>Setup has already been completed. <a href='login.php'>Go to Login</a></p>";
    exit;
}

/* ---- Create default admin user with read/write permissions ---- */
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$viewer_password = password_hash('viewer123', PASSWORD_DEFAULT);

try {
    /* ---- Check if users already exist ---- */
    $check = $pdo->query("SELECT COUNT(*) as cnt FROM users");
    $count = $check->fetch()['cnt'];
    
    if ($count == 0) {
        /* ---- Insert default admin (read/write access) ---- */
        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, role) VALUES (:username, :password, :name, :role)");
        
        $stmt->execute([
            ':username' => 'admin',
            ':password' => $admin_password,
            ':name' => 'TEC Admin',
            ':role' => 'readwrite'
        ]);
        
        /* ---- Insert default viewer (read-only access) ---- */
        $stmt->execute([
            ':username' => 'viewer',
            ':password' => $viewer_password,
            ':name' => 'IET Staff Viewer',
            ':role' => 'read'
        ]);
        
        echo "<h2>Setup Complete!</h2>";
        echo "<p><strong>Admin Account:</strong> username: admin, password: admin123 (Read/Write)</p>";
        echo "<p><strong>Viewer Account:</strong> username: viewer, password: viewer123 (Read Only)</p>";
        echo "<p><a href='login.php'>Go to Login</a></p>";
    } else {
        echo "<p>Users already exist. Setup has already been run.</p>";
        echo "<p><a href='login.php'>Go to Login</a></p>";
    }
} catch (PDOException $e) {
    echo "Setup error: " . $e->getMessage();
}
?>
