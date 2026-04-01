<?php
/**
 * Add Certification Record Page
 * 
 * TEC Department Certification Tracker
 * Form to add new certification attempt records.
 * Only accessible by users with read/write permissions.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireWrite();

$error = '';
$success = '';

/* ---- Validate CSRF on POST ---- */
requireCSRF();

/* ---- Process form submission ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /* ---- Collect and sanitize form data ---- */
    $student_name = trim($_POST['student_name'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $certification_name = trim($_POST['certification_name'] ?? '');
    $attempt_date = $_POST['attempt_date'] ?? '';
    $status = $_POST['status'] ?? 'Attempted';
    $date_passed = ($status === 'Passed' && !empty($_POST['date_passed'])) ? $_POST['date_passed'] : null;
    
    /* ---- Validate required fields ---- */
    if (empty($student_name) || empty($student_id) || empty($certification_name) || empty($attempt_date)) {
        $error = 'All required fields must be filled in.';
    } else {
        try {
            /* ---- Insert new certification record using prepared statement ---- */
            $stmt = $pdo->prepare("
                INSERT INTO certifications (student_name, student_id, certification_name, attempt_date, status, date_passed, created_by)
                VALUES (:student_name, :student_id, :cert_name, :attempt_date, :status, :date_passed, :created_by)
            ");
            
            $stmt->execute([
                ':student_name' => $student_name,
                ':student_id' => $student_id,
                ':cert_name' => $certification_name,
                ':attempt_date' => $attempt_date,
                ':status' => $status,
                ':date_passed' => $date_passed,
                ':created_by' => $_SESSION['user_id']
            ]);
            
            $_SESSION['success'] = 'Certification record added successfully.';
            header('Location: certifications.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Error adding record: ' . $e->getMessage();
        }
    }
}

/* ---- Include shared header ---- */
require_once __DIR__ . '/header.php';
?>

<div class="container">
    <h1 class="page-title">Add Certification Record</h1>
    
    <!-- Display validation errors -->
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <!-- ---- Certification Record Entry Form ---- -->
    <div class="card">
        <h2>New Certification Attempt</h2>
        
        <form method="POST" action="add.php">
            <?php csrfField(); ?>
            <!-- Student name and ID in a two-column row -->
            <div class="form-row">
                <div class="form-group">
                    <label for="student_name">Student Name *</label>
                    <input type="text" id="student_name" name="student_name" required
                           value="<?= htmlspecialchars($student_name ?? '') ?>"
                           placeholder="e.g., John Smith">
                </div>
                
                <div class="form-group">
                    <label for="student_id">Student ID *</label>
                    <input type="text" id="student_id" name="student_id" required
                           value="<?= htmlspecialchars($student_id ?? '') ?>"
                           placeholder="e.g., STU-001234">
                </div>
            </div>
            
            <!-- Certification name -->
            <div class="form-group">
                <label for="certification_name">Certification Name *</label>
                <input type="text" id="certification_name" name="certification_name" required
                       value="<?= htmlspecialchars($certification_name ?? '') ?>"
                       placeholder="e.g., CompTIA A+, AWS Cloud Practitioner">
            </div>
            
            <!-- Attempt date and status in a two-column row -->
            <div class="form-row">
                <div class="form-group">
                    <label for="attempt_date">Attempt Date *</label>
                    <input type="date" id="attempt_date" name="attempt_date" required
                           value="<?= htmlspecialchars($attempt_date ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label for="status">Status *</label>
                    <select id="status" name="status" onchange="toggleDatePassed(this.value)">
                        <option value="Attempted" <?= ($status ?? '') === 'Attempted' ? 'selected' : '' ?>>Attempted</option>
                        <option value="Passed" <?= ($status ?? '') === 'Passed' ? 'selected' : '' ?>>Passed</option>
                        <option value="Failed" <?= ($status ?? '') === 'Failed' ? 'selected' : '' ?>>Failed</option>
                    </select>
                </div>
            </div>
            
            <!-- Date passed - only shown when status is 'Passed' -->
            <div class="form-group" id="date_passed_group" style="display: none;">
                <label for="date_passed">Date Passed</label>
                <input type="date" id="date_passed" name="date_passed"
                       value="<?= htmlspecialchars($date_passed ?? '') ?>">
            </div>
            
            <!-- Submit button -->
            <button type="submit" class="btn btn-success">Add Certification Record</button>
            <a href="certifications.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- JavaScript to show/hide Date Passed field based on status -->
<script>
    /**
     * Toggle the visibility of the Date Passed field
     * Only shown when the certification status is 'Passed'
     */
    function toggleDatePassed(status) {
        var dateGroup = document.getElementById('date_passed_group');
        dateGroup.style.display = (status === 'Passed') ? 'block' : 'none';
    }
    
    /* ---- Initialize on page load ---- */
    toggleDatePassed(document.getElementById('status').value);
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
