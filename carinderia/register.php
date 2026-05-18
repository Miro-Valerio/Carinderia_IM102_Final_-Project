<?php
// register.php
session_start();
require_once 'includes/config.php';
require_once 'includes/csrf.php';
require_once 'includes/validate.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit();
}

$errors = [];
$data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $data = [
        'fullname'         => trim($_POST['fullname'] ?? ''),
        'username'         => trim($_POST['username'] ?? ''),
        'password'         => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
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
            $hash = password_hash($data['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (fullname, username, password_hash, role) VALUES (?, ?, ?, 'staff')");
            $stmt->bind_param("sss", $data['fullname'], $data['username'], $hash);
            $stmt->execute();
            $stmt->close();
            $conn->close();
            header('Location: ' . BASE_URL . '/login.php?registered=1');
            exit();
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Check'N Jos</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-box">
        <div class="login-logo">
            <h1>🍽 Check'N Jos</h1>
            <p>Create a Staff Account</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e): ?>
                    <div><?php echo htmlspecialchars($e); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?php echo csrfInput(); ?>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="fullname" value="<?php echo htmlspecialchars($data['fullname'] ?? ''); ?>" required>
            </div>
            <div class="form-group" style="margin-top:12px;">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($data['username'] ?? ''); ?>" required>
            </div>
            <div class="form-group" style="margin-top:12px;">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group" style="margin-top:12px;">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:18px;padding:12px;">
                Register
            </button>
        </form>
        <div class="login-footer">
            Already have an account? <a href="<?php echo BASE_URL; ?>/login.php">Login</a>
        </div>
    </div>
</div>
</body>
</html>