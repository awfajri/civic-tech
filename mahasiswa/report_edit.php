<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isMahasiswaLoggedIn()) {
    redirect('/civic-tech/login.php');
}

$errors = [];
$reportId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$nim = $_SESSION['student_nim'];

$stmt = $conn->prepare('SELECT * FROM reports WHERE id = ? AND student_nim = ? LIMIT 1');
$stmt->bind_param('is', $reportId, $nim);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$report) {
    redirect('/civic-tech/mahasiswa/dashboard.php');
}

$faculties = getFaculties($conn);
$categories = getCategories($conn);
$existingSubcategories = getSubcategoriesByCategory($conn, (int) $report['category_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $facultyId = (int) ($_POST['faculty_id'] ?? 0);
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $subcategoryId = (int) ($_POST['subcategory_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $photoName = $report['photo'];

    if ($facultyId <= 0) $errors[] = 'Fakultas wajib dipilih.';
    if ($categoryId <= 0) $errors[] = 'Kategori wajib dipilih.';
    if ($title === '') $errors[] = 'Judul wajib diisi.';
    if ($description === '') $errors[] = 'Deskripsi wajib diisi.';

    if ($subcategoryId > 0) {
        $stmt = $conn->prepare('SELECT id FROM subcategories WHERE id = ? AND category_id = ? LIMIT 1');
        $stmt->bind_param('ii', $subcategoryId, $categoryId);
        $stmt->execute();
        $subcategoryCheck = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$subcategoryCheck) {
            $errors[] = 'Subkategori tidak valid untuk kategori yang dipilih.';
        }
    } else {
        $subcategoryId = null;
    }

    $newPhotoUploaded = isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK && $_FILES['photo']['size'] > 0;
    if ($newPhotoUploaded) {
        if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran foto maksimal 2MB.';
        }
        $tmpName = $_FILES['photo']['tmp_name'];
        $mime = function_exists('finfo_open') ? (new finfo(FILEINFO_MIME_TYPE))->file($tmpName) : mime_content_type($tmpName);
        $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($allowedMime[$mime])) {
            $errors[] = 'Foto harus berformat JPG atau PNG.';
        }
    }

    if (!$errors) {
        $newPhotoName = $report['photo'];
        $oldPhotoPath = __DIR__ . '/../assets/uploads/' . $report['photo'];
        $newUploadedPath = null;

        if ($newPhotoUploaded) {
            $extension = $allowedMime[$mime];
            $fileName = time() . '_' . $nim . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
            $destination = __DIR__ . '/../assets/uploads/' . $fileName;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
                $errors[] = 'Gagal menyimpan foto baru.';
            } else {
                $newUploadedPath = $destination;
                $newPhotoName = $fileName;
            }
        }

        if (!$errors) {
            if ($subcategoryId === null) {
                $stmt = $conn->prepare('UPDATE reports SET faculty_id = ?, category_id = ?, subcategory_id = NULL, title = ?, description = ?, photo = ? WHERE id = ? AND student_nim = ?');
                $stmt->bind_param('iisssis', $facultyId, $categoryId, $title, $description, $newPhotoName, $reportId, $nim);
            } else {
                $stmt = $conn->prepare('UPDATE reports SET faculty_id = ?, category_id = ?, subcategory_id = ?, title = ?, description = ?, photo = ? WHERE id = ? AND student_nim = ?');
                $stmt->bind_param('iiisssis', $facultyId, $categoryId, $subcategoryId, $title, $description, $newPhotoName, $reportId, $nim);
            }
            if ($stmt->execute()) {
                if ($newPhotoUploaded && is_file($oldPhotoPath) && $newPhotoName !== $report['photo']) {
                    @unlink($oldPhotoPath);
                }
                redirect('/civic-tech/mahasiswa/dashboard.php');
            }
            if ($newUploadedPath && is_file($newUploadedPath)) {
                @unlink($newUploadedPath);
            }
            $errors[] = 'Gagal memperbarui laporan.';
            $stmt->close();
        }
    }
}

echo getPageHeader('Edit Laporan');
echo getNavbar();
?>
<div class="container py-4 py-lg-5" style="max-width: 960px;">
    <div class="bg-white border rounded-4 shadow-sm p-4 p-lg-5">
        <h1 class="h3 fw-bold mb-2">Edit Laporan</h1>
        <p class="text-secondary mb-4">Perbarui data laporan dan foto jika diperlukan.</p>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="row g-3">
            <input type="hidden" name="id" value="<?php echo (int) $report['id']; ?>">
            <div class="col-md-6">
                <label class="form-label">Fakultas</label>
                <select name="faculty_id" class="form-select" required>
                    <option value="">-- Pilih Fakultas --</option>
                    <?php foreach ($faculties as $faculty): ?>
                        <option value="<?php echo (int) $faculty['id']; ?>" <?php echo $report['faculty_id'] == $faculty['id'] ? 'selected' : ''; ?>><?php echo e($faculty['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Kategori</label>
                <select id="category_id" name="category_id" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int) $category['id']; ?>" <?php echo $report['category_id'] == $category['id'] ? 'selected' : ''; ?>><?php echo e($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Subkategori</label>
                <select id="subcategory_id" name="subcategory_id" class="form-select">
                    <option value="">-- Pilih Subkategori --</option>
                    <?php foreach ($existingSubcategories as $subcategory): ?>
                        <option value="<?php echo (int) $subcategory['id']; ?>" <?php echo $report['subcategory_id'] == $subcategory['id'] ? 'selected' : ''; ?>><?php echo e($subcategory['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Ganti Foto (opsional)</label>
                <input type="file" name="photo" accept="image/png,image/jpeg" class="form-control">
            </div>
            <div class="col-12">
                <label class="form-label">Judul Laporan</label>
                <input type="text" name="title" class="form-control" required value="<?php echo e($_POST['title'] ?? $report['title']); ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" rows="6" class="form-control" required><?php echo e($_POST['description'] ?? $report['description']); ?></textarea>
            </div>
            <div class="col-12 d-flex justify-content-between align-items-center">
                <a href="/civic-tech/mahasiswa/dashboard.php" class="btn btn-outline-secondary">Kembali</a>
                <button class="btn btn-maroon px-4" type="submit">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const category = document.getElementById('category_id');
    const subcategory = document.getElementById('subcategory_id');
    const selected = <?php echo json_encode((string) ($report['subcategory_id'] ?? '')); ?>;
    async function loadSubcategories(categoryId) {
        const response = await fetch('/civic-tech/get_subcategories.php?category_id=' + encodeURIComponent(categoryId));
        const json = await response.json();
        const options = ['<option value="">-- Pilih Subkategori --</option>'];
        json.data.forEach((item) => {
            const selectedAttr = String(item.id) === String(selected) ? ' selected' : '';
            options.push('<option value="' + item.id + '"' + selectedAttr + '>' + item.name + '</option>');
        });
        subcategory.innerHTML = options.join('');
    }
    if (category.value) {
        await loadSubcategories(category.value);
    }
    category.addEventListener('change', () => loadSubcategories(category.value));
});
</script>
<?php echo getPageFooter();
