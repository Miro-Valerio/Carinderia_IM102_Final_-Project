<?php
// modules/users/edit.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';
require_once '../../includes/validate.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireAdmin();

$id   = (int)($_GET['id'] ?? 0);
$conn = getDbConnection();

$stmt = $conn->prepare("SELECT user_id, fullname, username, role FROM users WHERE user_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    $conn->close();
    setFlash('error', 'User not found.');
    header('Location: ' . BASE_URL . '/modules/users/index.php');
    exit();
}

$errors = [];
$data   = $user;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $data = [
        'fullname'         => trim($_POST['fullname'] ?? ''),
        'username'         => trim($_POST['username'] ?? ''),
        'password'         => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'role'             => $_POST['role'] ?? 'staff',
    ];
    $errors = validateUser($data, true); // isEdit = true

    if (empty($errors)) {
        // Check username uniqueness (exclude self)
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
        $stmt->bind_param("si", $data['username'], $id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'Username is already taken.';
        }
        $stmt->close();
    }

    if (empty($errors)) {
        $role = in_array($data['role'], ['admin', 'staff']) ? $data['role'] : 'staff';

        if (!empty($data['password'])) {
            $hash = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET fullname=?, username=?, password_hash=?, role=? WHERE user_id=?");
            $stmt->bind_param("ssssi", $data['fullname'], $data['username'], $hash, $role, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET fullname=?, username=?, role=? WHERE user_id=?");
            $stmt->bind_param("sssi", $data['fullname'], $data['username'], $role, $id);
        }
        $stmt->execute();
        $stmt->close();
        $conn->close();
        setFlash('success', 'User updated successfully.');
        header('Location: ' . BASE_URL . '/modules/users/index.php');
        exit();
    }
}
$conn->close();

$pageTitle  = 'Edit User';
$activePage = 'users';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Edit: <?php echo htmlspecialchars($user['fullname']); ?></h2>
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
                <input type="text" name="fullname" value="<?php echo htmlspecialchars($data['fullname']); ?>" required>
            </div>
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($data['username']); ?>" required>
            </div>
            <div class="form-group">
                <label>New Password <span class="text-muted">(leave blank to keep current)</span></label>
                <input type="password" name="password">
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" <?php echo $id === (int)$_SESSION['user_id'] ? 'disabled' : ''; ?>>
                    <option value="staff" <?php echo $data['role'] === 'staff' ? 'selected' : ''; ?>>Staff</option>
                    <option value="admin" <?php echo $data['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
                <?php if ($id === (int)$_SESSION['user_id']): ?>
                <input type="hidden" name="role" value="<?php echo htmlspecialchars($data['role']); ?>">
                <small class="text-muted">You cannot change your own role.</small>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex-gap mt-3">
            <button type="submit" class="btn btn-primary">Update User</button>
            <a href="<?php echo BASE_URL; ?>/modules/users/index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../../includes/layout_end.php'; ?>