<?php
// modules/users/index.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireAdmin();

$conn = getDbConnection();

$search = trim($_GET['search'] ?? '');
$role   = $_GET['role'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($search) {
    $where  .= " AND (fullname LIKE ? OR username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types   .= 'ss';
}
if ($role) {
    $where  .= " AND role = ?";
    $params[] = $role;
    $types   .= 's';
}

$countSql = "SELECT COUNT(*) as total FROM users $where";
$stmt = $conn->prepare($countSql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$pager  = paginate($total, $perPage, $page);
$offset = $pager['offset'];

$sql  = "SELECT user_id, fullname, username, role, created_at FROM users $where ORDER BY created_at DESC LIMIT ? OFFSET ?";
$p    = array_merge($params, [$perPage, $offset]);
$t    = $types . 'ii';
$stmt = $conn->prepare($sql);
$stmt->bind_param($t, ...$p);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$baseUrl    = BASE_URL . '/modules/users/index.php?search=' . urlencode($search) . '&role=' . urlencode($role);
$pageTitle  = 'Manage Users';
$activePage = 'users';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Users</h2>
    <a href="<?php echo BASE_URL; ?>/modules/users/create.php" class="btn btn-primary">+ Add User</a>
</div>

<div class="card">
    <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
        <select name="role">
            <option value="">All Roles</option>
            <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Admin</option>
            <option value="staff" <?php echo $role === 'staff' ? 'selected' : ''; ?>>Staff</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <a href="<?php echo BASE_URL; ?>/modules/users/index.php" class="btn btn-outline">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Date Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users): ?>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?php echo $u['user_id']; ?></td>
                        <td><?php echo htmlspecialchars($u['fullname']); ?></td>
                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                        <td>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span class="badge badge-danger">Admin</span>
                            <?php else: ?>
                                <span class="badge badge-info">Staff</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo formatDate($u['created_at']); ?></td>
                        <td class="flex-gap">
                            <a href="<?php echo BASE_URL; ?>/modules/users/edit.php?id=<?php echo $u['user_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            <?php if ($u['user_id'] !== (int)$_SESSION['user_id']): ?>
                            <a href="<?php echo BASE_URL; ?>/modules/users/delete.php?id=<?php echo $u['user_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user? This cannot be undone.')">Delete</a>
                            <?php else: ?>
                            <span class="text-muted text-small">(You)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted">No users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo renderPagination($pager, $baseUrl); ?>
</div>

<?php require_once '../../includes/layout_end.php'; ?>