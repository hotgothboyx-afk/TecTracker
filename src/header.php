  <?php
/**
 * Header Template
 * 
 * Shared navigation bar displayed on all authenticated pages.
 * Shows navigation links, user info, and role badge.
 */

require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TEC Certification Tracker - PGCC</title>
    <!-- Windows 2000 / MS Office 2000 Style Theme -->
    <link rel="stylesheet" href="../css/style.css">
    <!-- Prevent caching for development -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
</head>
<body>
    <!-- ---- Navigation Bar ---- -->
    <div class="navbar">
        <!-- Brand / Logo area -->
        <div class="brand">
            TEC Certification Tracker
            <small>Prince George's Community College</small>
        </div>
        
        <?php if (isLoggedIn()): ?>
        <!-- Navigation links - visible only when logged in -->
        <nav>
            <a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="certifications.php" class="<?= basename($_SERVER['PHP_SELF']) == 'certifications.php' ? 'active' : '' ?>">All Records</a>
            <?php if (canWrite()): ?>
            <!-- Add Record link only visible to users with write permissions -->
            <a href="add.php" class="<?= basename($_SERVER['PHP_SELF']) == 'add.php' ? 'active' : '' ?>">Add Record</a>
            <?php endif; ?>
            <a href="reports.php" class="<?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : '' ?>">Reports</a>
            <?php if (canWrite()): ?>
            <a href="manage_users.php" class="<?= basename($_SERVER['PHP_SELF']) == 'manage_users.php' ? 'active' : '' ?>">Users</a>
            <?php endif; ?>
        </nav>
        
        <!-- User info and logout -->
        <div class="user-info">
            <span><?= htmlspecialchars($_SESSION['full_name']) ?></span>
            <span class="role-badge <?= getUserRole() === 'read' ? 'read-only' : '' ?>">
                <?= getUserRole() === 'readwrite' ? 'Read/Write' : 'Read Only' ?>
            </span>
            <a href="logout.php" class="btn btn-sm btn-secondary">Logout</a>
        </div>
        <?php endif; ?>
    </div>
