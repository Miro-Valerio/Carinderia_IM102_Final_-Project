<?php
// profile.php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$conn     = getDbConnection();
$userId   = (int)$_SESSION['user_id'];
$errors   = [];
$success  = '';

// Fetch current user data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $action = $_POST['action'] ?? '';

    // ── UPDATE PROFILE INFO ──
    if ($action === 'update_info') {
        $fullname = trim($_POST['fullname'] ?? '');
        $username = trim($_POST['username'] ?? '');

        if (empty($fullname)) {
            $errors[] = 'Full name is required.';
        }
        if (empty($username) || strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters.';
        }

        if (empty($errors)) {
            // Check username uniqueness (exclude self)
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
            $stmt->bind_param("si", $username, $userId);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = 'Username is already taken.';
            }
            $stmt->close();
        }

        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE users SET fullname = ?, username = ? WHERE user_id = ?");
            $stmt->bind_param("ssi", $fullname, $username, $userId);
            $stmt->execute();
            $stmt->close();

            // Update session
            $_SESSION['fullname'] = $fullname;
            $_SESSION['username'] = $username;

            // Refresh user data
            $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            setFlash('success', 'Profile updated successfully.');
            header('Location: ' . BASE_URL . '/profile.php');
            $conn->close();
            exit();
        }
    }

    // ── CHANGE PASSWORD ──
    elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword)) {
            $errors[] = 'Current password is required.';
        } elseif (!password_verify($currentPassword, $user['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        }
        if (empty($newPassword) || strlen($newPassword) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match.';
        }

        if (empty($errors)) {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $stmt->bind_param("si", $hash, $userId);
            $stmt->execute();
            $stmt->close();

            setFlash('success', 'Password changed successfully.');
            header('Location: ' . BASE_URL . '/profile.php');
            $conn->close();
            exit();
        }
    }

    // ── UPLOAD PHOTO ──
    elseif ($action === 'upload_photo') {
        if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] === 4) {
            $errors[] = 'Please select a photo to upload.';
        } else {
            $file     = $_FILES['profile_photo'];
            $maxSize  = 2 * 1024 * 1024; // 2MB
            $allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

            if ($file['error'] !== 0) {
                $errors[] = 'Upload failed. Please try again.';
            } elseif ($file['size'] > $maxSize) {
                $errors[] = 'File too large. Maximum size is 2MB.';
            } elseif (!in_array($file['type'], $allowed)) {
                $errors[] = 'Only JPG, PNG, GIF, and WEBP files are allowed.';
            } else {
                // Create uploads folder if not exists
                $uploadDir = __DIR__ . '/assets/uploads/profiles/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                // Delete old photo if exists
                if (!empty($user['profile_photo'])) {
                    $oldFile = $uploadDir . $user['profile_photo'];
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }

                // Generate safe unique filename
                $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $newName  = 'profile_' . $userId . '_' . uniqid() . '.' . $ext;
                $destPath = $uploadDir . $newName;

                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $stmt = $conn->prepare("UPDATE users SET profile_photo = ? WHERE user_id = ?");
                    $stmt->bind_param("si", $newName, $userId);
                    $stmt->execute();
                    $stmt->close();

                    $_SESSION['profile_photo'] = $newName;

                    setFlash('success', 'Profile photo updated successfully.');
                    header('Location: ' . BASE_URL . '/profile.php');
                    $conn->close();
                    exit();
                } else {
                    $errors[] = 'Failed to save photo. Please try again.';
                }
            }
        }
    }

    // ── REMOVE PHOTO ──
    elseif ($action === 'remove_photo') {
        if (!empty($user['profile_photo'])) {
            $filePath = __DIR__ . '/assets/uploads/profiles/' . $user['profile_photo'];
            if (file_exists($filePath)) unlink($filePath);

            $stmt = $conn->prepare("UPDATE users SET profile_photo = NULL WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['profile_photo'] = null;

            setFlash('success', 'Profile photo removed.');
            header('Location: ' . BASE_URL . '/profile.php');
            $conn->close();
            exit();
        }
    }
}

$conn->close();

$photoUrl = !empty($user['profile_photo'])
    ? BASE_URL . '/assets/uploads/profiles/' . htmlspecialchars($user['profile_photo'])
    : null;

$pageTitle  = 'My Profile';
$activePage = '';

require_once __DIR__ . '/includes/layout.php';
?>

<?php showFlash(); ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <?php foreach ($errors as $e): ?><div><?php echo htmlspecialchars($e); ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:280px 1fr;gap:20px;align-items:start;">

    <!-- LEFT: Photo Card -->
    <div>
        <div class="card" style="text-align:center;">
            <div class="card-title" style="text-align:left;">Profile Photo</div>

            <!-- Photo Display -->
            <div style="margin:16px auto;width:120px;height:120px;border-radius:50%;overflow:hidden;border:3px solid var(--border);background:var(--surface-2);display:flex;align-items:center;justify-content:center;">
                <?php if ($photoUrl): ?>
                    <img id="profile_photo_preview" src="<?php echo $photoUrl; ?>" alt="Profile Photo" style="width:100%;height:100%;object-fit:cover;">
                    <span id="photo_placeholder" style="font-size:48px;display:none;">👤</span>
                <?php else: ?>
                    <img id="profile_photo_preview" src="" alt="" style="width:100%;height:100%;object-fit:cover;display:none;">
                    <span id="photo_placeholder" style="font-size:48px;">👤</span>
                <?php endif; ?>
            </div>

            <div style="font-weight:600;font-size:15px;"><?php echo htmlspecialchars($user['fullname']); ?></div>
            <div style="margin-top:4px;">
                <?php if ($user['role'] === 'admin'): ?>
                    <span class="badge badge-danger">Admin</span>
                <?php else: ?>
                    <span class="badge badge-info">Staff</span>
                <?php endif; ?>
            </div>
            <div class="text-muted text-small" style="margin-top:6px;">@<?php echo htmlspecialchars($user['username']); ?></div>
            <div class="text-muted text-small">Joined <?php echo formatDateShort($user['created_at']); ?></div>

            <hr class="divider">

            <!-- Upload Photo Form -->
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="upload_photo">
                <div class="form-group" style="text-align:left;">
                    <label>Upload New Photo</label>
                    <input type="file" id="profile_photo_input" name="profile_photo" accept="image/*" style="font-size:12px;">
                    <small class="text-muted">JPG, PNG, GIF, WEBP — max 2MB</small>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:8px;">
                    Upload Photo
                </button>
            </form>

            <?php if (!empty($user['profile_photo'])): ?>
            <form method="POST" style="margin-top:8px;">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="remove_photo">
                <button type="submit" class="btn btn-outline" style="width:100%;justify-content:center;" onclick="return confirm('Remove your profile photo?')">
                    Remove Photo
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- RIGHT: Info + Password -->
    <div>
        <!-- Edit Profile Info -->
        <div class="card" style="margin-bottom:20px;">
            <div class="card-title">Edit Profile Information</div>
            <form method="POST">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="update_info">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <input type="text" value="<?php echo ucfirst(htmlspecialchars($user['role'])); ?>" disabled style="background:var(--surface-2);color:var(--text-muted);">
                    </div>
                    <div class="form-group">
                        <label>Member Since</label>
                        <input type="text" value="<?php echo formatDateShort($user['created_at']); ?>" disabled style="background:var(--surface-2);color:var(--text-muted);">
                    </div>
                </div>
                <div class="flex-gap mt-3">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>

        <!-- Change Password -->
        <div class="card">
            <div class="card-title">Change Password</div>
            <form method="POST">
                <?php echo csrfInput(); ?>
                <input type="hidden" name="action" value="change_password">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>Current Password *</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password *</label>
                        <input type="password" name="new_password" required>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password *</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                </div>
                <div class="flex-gap mt-3">
                    <button type="submit" class="btn btn-warning">Change Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>