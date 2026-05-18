<?php
// modules/users/create.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';
require_once '../../includes/validate.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireAdmin();

$errors = [];
$data   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $data = [
        'fullname'         => trim($_POST['fullname'] ?? ''),
        'username'         => trim($_POST['username'] ?? ''),
        'password'         => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'role'             => $_POST['role'] ?? 'staff',
    ];
    $errors = validateUser($data);

    if (empty($errors)) {
        $conn = getDbConnection();

        // Check username uniqueness
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->bind_param("s", $data['username']);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'Username is already taken.';
        }
        $stmt->close();

        if (empty($errors)) {
            $role = in_array($data['role'], ['admin', 'staff']) ? $data['role'] : 'staff';
            $hash = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (fullname, username, password_hash, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $data['fullname'], $data['username'], $hash, $role);
            $stmt->execute();
            $stmt->close();
            $conn->close();
            setFlash('success', 'User created successfully.');
            header('Location: ' . BASE_URL . '/modules/users/index.php');
            exit();
        }
        $conn->close();
    }
}

$pageTitle  = 'Add User';
$activePage = 'users';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Add User</h2>
    <a href="<?php echo BASE_URL; ?>/modules/users/index.php" class="btn btn-outline">← Back</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <?php foreach ($errors as $e): ?><div><?php echo htmlspecialchars($e); ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card">
    <form method="POST">
        <?php echo csrfInput(); ?>
        <div class="form-grid">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="fullname" value="<?php echo htmlspecialchars($data['fullname'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($data['username'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role">
                    <option value="staff" <?php echo ($data['role'] ?? 'staff') === 'staff' ? 'selected' : ''; ?>>Staff</option>
                    <option value="admin" <?php echo ($data['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
        </div>
        <div class="flex-gap mt-3">
            <button type="submit" class="btn btn-primary">Create User</button>
            <a href="<?php echo BASE_URL; ?>/modules/users/index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../../includes/layout_end.php'; ?>