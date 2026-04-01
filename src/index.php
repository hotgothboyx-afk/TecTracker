<?php
/**
 * Dashboard Page (index.php)
 * 
 * TEC Department Certification Tracker
 * Main landing page after login showing key statistics
 * and summary data for the certification tracking system.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

/* ---- Query: Total number of certification attempts ---- */
$totalAttempts = $pdo->query("SELECT COUNT(*) as total FROM certifications")->fetch()['total'];

/* ---- Query: Number of students who attempted certifications (unique) ---- */
$studentsAttempted = $pdo->query("SELECT COUNT(DISTINCT student_id) as total FROM certifications")->fetch()['total'];

/* ---- Query: Number of students who passed/earned certifications ---- */
$studentsPassed = $pdo->query("SELECT COUNT(DISTINCT student_id) as total FROM certifications WHERE status = 'Passed'")->fetch()['total'];

/* ---- Query: Total certifications passed ---- */
$certsPassed = $pdo->query("SELECT COUNT(*) as total FROM certifications WHERE status = 'Passed'")->fetch()['total'];

/* ---- Query: Recent certification records (last 10) ---- */
$recentStmt = $pdo->query("SELECT * FROM certifications ORDER BY created_at DESC LIMIT 10");
$recentRecords = $recentStmt->fetchAll();

/* ---- Include shared header with navigation ---- */
require_once __DIR__ . '/header.php';
?>

<div class="container">
    <h1 class="page-title">Dashboard</h1>
    
    <!-- Display success/error messages from session -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <!-- ---- Statistics Summary Cards ---- -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $totalAttempts ?></div>
            <div class="stat-label">Total Attempts</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $studentsAttempted ?></div>
            <div class="stat-label">Students Attempted</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $studentsPassed ?></div>
            <div class="stat-label">Students Certified</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $certsPassed ?></div>
            <div class="stat-label">Certifications Earned</div>
        </div>
    </div>
    
    <!-- ---- Recent Records Table ---- -->
    <div class="card">
        <h2>Recent Certification Records</h2>
        
        <?php if (count($recentRecords) > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Certification</th>
                        <th>Attempt Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentRecords as $record): ?>
                    <tr>
                        <td><?= htmlspecialchars($record['student_name']) ?></td>
                        <td><?= htmlspecialchars($record['student_id']) ?></td>
                        <td><?= htmlspecialchars($record['certification_name']) ?></td>
                        <td><?= htmlspecialchars($record['attempt_date']) ?></td>
                        <td>
                            <!-- Apply color-coded status badge -->
                            <span class="status-<?= strtolower($record['status']) ?>">
                                <?= htmlspecialchars($record['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <!-- Show empty state when no records exist -->
        <div class="empty-state">
            <p>No certification records yet.</p>
            <?php if (canWrite()): ?>
            <a href="add.php" class="btn btn-primary">Add First Record</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
