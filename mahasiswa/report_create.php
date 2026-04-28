<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isMahasiswaLoggedIn()) {
    redirect('/civic-tech/login.php');
}

$errors = [];
$faculties = getFaculties($conn);
$categories = getCategories($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = $_SESSION['student_nim'];
    $facultyId = (int) ($_POST['faculty_id'] ?? 0);
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $subcategoryId = (int) ($_POST['subcategory_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($facultyId <= 0) $errors[] = 'Fakultas wajib dipilih.';
    if ($categoryId <= 0) $errors[] = 'Kategori wajib dipilih.';
    if ($title === '') $errors[] = 'Judul wajib diisi.';
    if ($description === '') $errors[] = 'Deskripsi wajib diisi.';

    $subcategoryCheck = null;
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

    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Foto wajib diunggah.';
    } else {
        $file = $_FILES['photo'];
        if ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran foto maksimal 2MB.';
        }
        $tmpName = $file['tmp_name'];
        $mime = function_exists('finfo_open') ? (new finfo(FILEINFO_MIME_TYPE))->file($tmpName) : mime_content_type($tmpName);
        $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($allowedMime[$mime])) {
            $errors[] = 'Foto harus berformat JPG atau PNG.';
        }
    }

    if (!$errors) {
        $extension = $allowedMime[$mime];
        $fileName = time() . '_' . $nim . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $destination = __DIR__ . '/../assets/uploads/' . $fileName;

        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
            $errors[] = 'Gagal menyimpan foto.';
        } else {
            if ($subcategoryId === null) {
                $stmt = $conn->prepare('INSERT INTO reports (student_nim, faculty_id, category_id, subcategory_id, title, description, photo) VALUES (?, ?, ?, NULL, ?, ?, ?)');
                $stmt->bind_param('siisss', $nim, $facultyId, $categoryId, $title, $description, $fileName);
            } else {
                $stmt = $conn->prepare('INSERT INTO reports (student_nim, faculty_id, category_id, subcategory_id, title, description, photo) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('siiisss', $nim, $facultyId, $categoryId, $subcategoryId, $title, $description, $fileName);
            }
            if ($stmt->execute()) {
                redirect('/civic-tech/mahasiswa/dashboard.php');
            }
            if (is_file($destination)) {
                @unlink($destination);
            }
            $errors[] = 'Gagal menyimpan laporan.';
            $stmt->close();
        }
    }
}

echo getPageHeader('Tambah Laporan');
echo getNavbar();
?>
<div class="container py-4 py-lg-5" style="max-width: 960px;">
    <div class="bg-white border rounded-4 shadow-sm p-4 p-lg-5">
        <h1 class="h3 fw-bold mb-2">Buat Laporan Baru</h1>
        <p class="text-secondary mb-4">Unggah foto dan isi detail laporan secara lengkap.</p>

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Fakultas</label>
                <select name="faculty_id" class="form-select" required>
                    <option value="">-- Pilih Fakultas --</option>
                    <?php foreach ($faculties as $faculty): ?>
                        <option value="<?php echo (int) $faculty['id']; ?>" <?php echo (($_POST['faculty_id'] ?? '') == $faculty['id']) ? 'selected' : ''; ?>><?php echo e($faculty['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Kategori</label>
                <select id="category_id" name="category_id" class="form-select" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int) $category['id']; ?>" <?php echo (($_POST['category_id'] ?? '') == $category['id']) ? 'selected' : ''; ?>><?php echo e($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Subkategori</label>
                <select id="subcategory_id" name="subcategory_id" class="form-select">
                    <option value="">-- Pilih Subkategori --</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Foto (JPG/PNG, maks 2MB)</label>
                <input type="file" name="photo" accept="image/png,image/jpeg" class="form-control" required>
            </div>
            <div class="col-12">
                <label class="form-label">Judul Laporan</label>
                <input type="text" name="title" class="form-control" required value="<?php echo e($_POST['title'] ?? ''); ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" rows="6" class="form-control" required><?php echo e($_POST['description'] ?? ''); ?></textarea>
            </div>
            <div class="col-12 d-flex justify-content-between align-items-center">
                <a href="/civic-tech/mahasiswa/dashboard.php" class="btn btn-outline-secondary">Kembali</a>
                <button class="btn btn-maroon px-4" type="submit">Simpan Laporan</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const category = document.getElementById('category_id');
    const subcategory = document.getElementById('subcategory_id');
    const selected = <?php echo json_encode($_POST['subcategory_id'] ?? ''); ?>;
    async function loadSubcategories(categoryId) {
        if (!categoryId) {
            subcategory.innerHTML = '<option value="">-- Pilih Subkategori --</option>';
            return;
        }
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
