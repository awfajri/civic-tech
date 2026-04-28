<?php
require_once __DIR__ . '/../includes/functions.php';

if (isAdminLoggedIn()) {
    redirect('/civic-tech/admin/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare('SELECT id, username, password FROM admin WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        redirect('/civic-tech/admin/index.php');
    }
    $error = 'Username atau password admin salah.';
}

echo getPageHeader('Login Admin');
echo getNavbar();
?>
<div class="container py-5" style="max-width: 560px;">
    <div class="bg-white border rounded-4 shadow-sm p-4 p-lg-5">
        <h1 class="h3 fw-bold mb-2">Login Admin</h1>
        <p class="text-secondary mb-4">Gunakan akun admin untuk mengelola laporan dan statistik.</p>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
        <form method="post" class="row g-3">
            <div class="col-12">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required value="<?php echo e($_POST['username'] ?? ''); ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-12 d-flex justify-content-end">
                <button class="btn btn-maroon px-4" type="submit">Login</button>
            </div>
        </form>
    </div>
</div>
<?php echo getPageFooter();
