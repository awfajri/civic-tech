<?php
require_once __DIR__ . '/includes/functions.php';

if (isMahasiswaLoggedIn()) {
    redirect('/civic-tech/mahasiswa/dashboard.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = trim($_POST['nim'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!preg_match('/^\d{13}$/', $nim)) {
        $errors[] = 'NIM harus 13 digit angka.';
    }
    if ($name === '') {
        $errors[] = 'Nama wajib diisi.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (!$errors) {
        $stmt = $conn->prepare('SELECT nim FROM students WHERE nim = ? OR email = ? LIMIT 1');
        $stmt->bind_param('ss', $nim, $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            $errors[] = 'NIM atau email sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare('INSERT INTO students (nim, name, email, password) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $nim, $name, $email, $hash);
            if ($stmt->execute()) {
                $_SESSION['flash_success'] = 'Registrasi berhasil. Silakan login.';
                redirect('/civic-tech/login.php');
            }
            $errors[] = 'Registrasi gagal. Silakan coba lagi.';
            $stmt->close();
        }
    }
}

echo getPageHeader('Daftar Mahasiswa');
echo getNavbar();
?>
<div class="container py-5" style="max-width: 720px;">
    <div class="bg-white border rounded-4 shadow-sm p-4 p-lg-5">
        <h1 class="h3 fw-bold mb-2">Registrasi Mahasiswa</h1>
        <p class="text-secondary mb-4">Gunakan NIM aktif untuk membuat akun dan mulai melaporkan masalah kampus.</p>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">NIM</label>
                <input type="text" name="nim" class="form-control" maxlength="13" pattern="[0-9]{13}" required value="<?php echo e($_POST['nim'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" class="form-control" required value="<?php echo e($_POST['name'] ?? ''); ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required value="<?php echo e($_POST['email'] ?? ''); ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Konfirmasi Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <div class="col-12 d-flex justify-content-between align-items-center">
                <a href="/civic-tech/login.php" class="small">Sudah punya akun? Login</a>
                <button class="btn btn-maroon px-4" type="submit">Daftar</button>
            </div>
        </form>
    </div>
</div>
<?php echo getPageFooter();
