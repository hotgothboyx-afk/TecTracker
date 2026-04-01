<?php
/**
 * User Management Page
 * 
 * TEC Department Certification Tracker
 * Allows read/write users (admins) to:
 * - View all system users
 * - Add new users with specified roles
 * - Delete users (except themselves)
 * 
 * Access Level: Read/Write only
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireWrite();

$error = '';
$success = '';

/* ---- Validate CSRF on POST ---- */
requireCSRF();

/* ---- Handle new user creation ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'add_user') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'read';
        
        /* ---- Validate required fields ---- */
        if (empty($username) || empty($password) || empty($full_name)) {
            $error = 'All fields are required.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            try {
                /* ---- Hash the password for secure storage ---- */
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, role) VALUES (:username, :password, :name, :role)");
                $stmt->execute([
                    ':username' => $username,
                    ':password' => $password_hash,
                    ':name' => $full_name,
                    ':role' => $role
                ]);
                
                $success = "User '$username' created successfully.";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'unique') !== false || strpos($e->getMessage(), 'duplicate') !== false) {
                    $error = 'Username already exists. Please choose a different one.';
                } else {
                    $error = 'Error creating user: ' . $e->getMessage();
                }
            }
        }
    }
    
    /* ---- Handle user deletion ---- */
    if ($_POST['action'] === 'delete_user') {
        $delete_id = $_POST['user_id'] ?? 0;
        
        /* ---- Prevent self-deletion ---- */
        if ($delete_id == $_SESSION['user_id']) {
            $error = 'You cannot delete your own account.';
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
                $stmt->execute([':id' => $delete_id]);
                $success = 'User deleted successfully.';
            } catch (PDOException $e) {
                $error = 'Error deleting user.';
            }
        }
    }
}

/* ---- Fetch all users for display ---- */
$users = $pdo->query("SELECT id, username, full_name, role, created_at FROM users ORDER BY created_at")->fetchAll();

/* ---- Include shared header ---- */
require_once __DIR__ . '/header.php';
?>

<div class="container">
    <h1 class="page-title">User Management</h1>
    
    <!-- Display messages -->
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <!-- ---- Add New User Form ---- -->
    <div class="card">
        <h2>Add New User</h2>
        
        <form method="POST">
            <?php csrfField(); ?>
            <input type="hidden" name="action" value="add_user">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required
                           placeholder="e.g., Jane Doe">
                </div>
                
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" required
                           placeholder="e.g., jdoe">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password * (min 6 characters)</label>
                    <input type="password" id="password" name="password" required
                           minlength="6" placeholder="Enter password">
                </div>
                
                <div class="form-group">
                    <label for="role">Access Level *</label>
                    <select id="role" name="role">
                        <option value="read">Read Only - Can view records and reports</option>
                        <option value="readwrite">Read/Write - Full access to add, edit, delete</option>
                    </select>
                </div>
            </div>
            
            <button type="submit" class="btn btn-success">Create User</button>
        </form>
    </div>
    
    <!-- ---- Existing Users Table ---- -->
    <div class="card">
        <h2>Current Users</h2>
        
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Access Level</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td>
                            <span class="role-badge <?= $user['role'] === 'read' ? 'read-only' : '' ?>">
                                <?= $user['role'] === 'readwrite' ? 'Read/Write' : 'Read Only' ?>
                            </span>
                        </td>
                        <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                        <td>
                            <!-- Cannot delete yourself -->
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <form method="POST" class="delete-form"
                                  onsubmit="return confirm('Delete user <?= htmlspecialchars($user['username']) ?>? This cannot be undone.');">
                                <?php csrfField(); ?>
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                            <?php else: ?>
                            <span style="color: #999; font-size: 0.8rem;">(Current User)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- ---- Access Level Information ---- -->
    <div class="card">
        <h2>Access Level Details</h2>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
                <h3 style="color: #6c757d; margin-bottom: 10px;">Read Only</h3>
                <ul style="padding-left: 20px; color: #666;">
                    <li>View dashboard and statistics</li>
                    <li>View all certification records</li>
                    <li>Search and filter records</li>
                    <li>View all reports</li>
                </ul>
            </div>
            <div>
                <h3 style="color: #e8a735; margin-bottom: 10px;">Read/Write</h3>
                <ul style="padding-left: 20px; color: #666;">
                    <li>All Read permissions</li>
                    <li>Add new certification records</li>
                    <li>Delete certification records</li>
                    <li>Manage users (add/delete)</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
