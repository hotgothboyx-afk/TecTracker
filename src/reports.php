<?php
/**
 * Reports Page
 * 
 * TEC Department Certification Tracker
 * Generates the required reports for funder compliance:
 * - Number of students that attempted certifications
 * - Number of students that earned certifications
 * - Number of attempts per certification, per student
 * - Lists of students with certification details
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

/* ---- Report 1: Number of students that attempted certifications ---- */
$studentsAttempted = $pdo->query("
    SELECT COUNT(DISTINCT student_id) as total 
    FROM certifications
")->fetch()['total'];

/* ---- Report 2: Number of students that earned certifications ---- */
$studentsEarned = $pdo->query("
    SELECT COUNT(DISTINCT student_id) as total 
    FROM certifications 
    WHERE status = 'Passed'
")->fetch()['total'];

/* ---- Report 3: Number of attempts per certification, per student ---- */
$attemptsPerCert = $pdo->query("
    SELECT student_name, student_id, certification_name, 
           COUNT(*) as attempt_count,
           MAX(CASE WHEN status = 'Passed' THEN 'Yes' ELSE 'No' END) as earned
    FROM certifications 
    GROUP BY student_name, student_id, certification_name
    ORDER BY student_name, certification_name
")->fetchAll();

/* ---- Report 4: All students with certifications attempted ---- */
$allAttempted = $pdo->query("
    SELECT DISTINCT student_name, student_id, certification_name, attempt_date, status
    FROM certifications 
    ORDER BY student_name, attempt_date DESC
")->fetchAll();

/* ---- Report 5: All students with certifications completed/passed ---- */
$allCompleted = $pdo->query("
    SELECT student_name, student_id, certification_name, attempt_date, date_passed
    FROM certifications 
    WHERE status = 'Passed'
    ORDER BY student_name, date_passed DESC
")->fetchAll();

/* ---- Report 6: Complete listing - attempted and completed with dates ---- */
$fullReport = $pdo->query("
    SELECT student_name, student_id, certification_name, 
           attempt_date, status, date_passed
    FROM certifications 
    ORDER BY student_name, certification_name, attempt_date DESC
")->fetchAll();

/* ---- Include shared header ---- */
require_once __DIR__ . '/header.php';
?>

<div class="container">
    <h1 class="page-title">Reports</h1>
    
    <!-- ---- Summary Statistics ---- -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $studentsAttempted ?></div>
            <div class="stat-label">Students Attempted Certifications</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $studentsEarned ?></div>
            <div class="stat-label">Students Earned Certifications</div>
        </div>
    </div>
    
    <!-- ---- Report: Attempts Per Certification Per Student ---- -->
    <div class="card report-section">
        <h3>Attempts Per Certification, Per Student</h3>
        <?php if (count($attemptsPerCert) > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Certification</th>
                        <th>Attempts</th>
                        <th>Earned</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attemptsPerCert as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                        <td><?= htmlspecialchars($row['student_id']) ?></td>
                        <td><?= htmlspecialchars($row['certification_name']) ?></td>
                        <td><?= $row['attempt_count'] ?></td>
                        <td>
                            <span class="status-<?= $row['earned'] === 'Yes' ? 'passed' : 'attempted' ?>">
                                <?= $row['earned'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state"><p>No data available.</p></div>
        <?php endif; ?>
    </div>
    
    <!-- ---- Report: All Students and Certifications Attempted ---- -->
    <div class="card report-section">
        <h3>All Students - Certifications Attempted</h3>
        <?php if (count($allAttempted) > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Certification Attempted</th>
                        <th>Attempt Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allAttempted as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                        <td><?= htmlspecialchars($row['student_id']) ?></td>
                        <td><?= htmlspecialchars($row['certification_name']) ?></td>
                        <td><?= htmlspecialchars($row['attempt_date']) ?></td>
                        <td>
                            <span class="status-<?= strtolower($row['status']) ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state"><p>No data available.</p></div>
        <?php endif; ?>
    </div>
    
    <!-- ---- Report: All Students and Certifications Completed ---- -->
    <div class="card report-section">
        <h3>All Students - Certifications Completed</h3>
        <?php if (count($allCompleted) > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Certification Completed</th>
                        <th>Attempt Date</th>
                        <th>Date Passed</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allCompleted as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                        <td><?= htmlspecialchars($row['student_id']) ?></td>
                        <td><?= htmlspecialchars($row['certification_name']) ?></td>
                        <td><?= htmlspecialchars($row['attempt_date']) ?></td>
                        <td><?= $row['date_passed'] ? htmlspecialchars($row['date_passed']) : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state"><p>No certifications completed yet.</p></div>
        <?php endif; ?>
    </div>
    
    <!-- ---- Report: Full Listing - Attempted and Completed ---- -->
    <div class="card report-section">
        <h3>Complete Report - All Attempts and Completions</h3>
        <?php if (count($fullReport) > 0): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Certification</th>
                        <th>Attempt Date</th>
                        <th>Status</th>
                        <th>Date Completed</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fullReport as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['student_name']) ?></td>
                        <td><?= htmlspecialchars($row['student_id']) ?></td>
                        <td><?= htmlspecialchars($row['certification_name']) ?></td>
                        <td><?= htmlspecialchars($row['attempt_date']) ?></td>
                        <td>
                            <span class="status-<?= strtolower($row['status']) ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                        <td><?= $row['date_passed'] ? htmlspecialchars($row['date_passed']) : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state"><p>No data available.</p></div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
