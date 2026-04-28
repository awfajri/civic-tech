<?php
require_once __DIR__ . '/includes/functions.php';

if (isMahasiswaLoggedIn()) {
    redirect('/civic-tech/mahasiswa/dashboard.php');
}

$errors = [];
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = trim($_POST['nim'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare('SELECT nim, password FROM students WHERE nim = ? LIMIT 1');
    $stmt->bind_param('s', $nim);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($student && password_verify($password, $student['password'])) {
        $_SESSION['student_nim'] = $student['nim'];
        redirect('/civic-tech/mahasiswa/dashboard.php');
    }
    $errors[] = 'NIM atau password salah.';
}

echo getPageHeader('Login Mahasiswa');
echo getNavbar();
?>
<div class="container py-5" style="max-width: 560px;">
    <div class="bg-white border rounded-4 shadow-sm p-4 p-lg-5">
        <h1 class="h3 fw-bold mb-2">Login Mahasiswa</h1>
        <p class="text-secondary mb-4">Masuk untuk membuat, mengubah, dan memberi vote pada laporan.</p>

        <?php if ($flashSuccess): ?>
            <div class="alert alert-success"><?php echo e($flashSuccess); ?></div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="row g-3">
            <div class="col-12">
                <label class="form-label">NIM</label>
                <input type="text" name="nim" class="form-control" maxlength="13" pattern="[0-9]{13}" required value="<?php echo e($_POST['nim'] ?? ''); ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-12 d-flex justify-content-between align-items-center">
                <a href="/civic-tech/register.php" class="small">Belum punya akun? Daftar</a>
                <button class="btn btn-maroon px-4" type="submit">Login</button>
            </div>
        </form>
    </div>
</div>
<?php echo getPageFooter();
