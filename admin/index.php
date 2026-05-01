<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isAdminLoggedIn()) {
    redirect('/civic-tech/admin/login.php');
}

$faculties = getFaculties($conn);
$categories = getCategories($conn);
$statusList = ['pending' => 'Menunggu', 'processing' => 'Diproses', 'resolved' => 'Selesai'];
$filters = [
    'faculty_id' => (int) ($_GET['faculty_id'] ?? 0),
    'category_id' => (int) ($_GET['category_id'] ?? 0),
    'status' => trim($_GET['status'] ?? ''),
];

$sql = 'SELECT r.id, r.title, r.description, r.photo, r.status, r.upvote, r.downvote, r.created_at,
               s.name AS student_name, s.nim, f.name AS faculty_name, c.name AS category_name, sc.name AS subcategory_name
        FROM reports r
        JOIN students s ON r.student_nim = s.nim
        JOIN faculties f ON r.faculty_id = f.id
        JOIN categories c ON r.category_id = c.id
        LEFT JOIN subcategories sc ON r.subcategory_id = sc.id
        WHERE 1=1';
$types = '';
$params = [];
if ($filters['faculty_id'] > 0) {
    $sql .= ' AND r.faculty_id = ?';
    $types .= 'i';
    $params[] = $filters['faculty_id'];
}
if ($filters['category_id'] > 0) {
    $sql .= ' AND r.category_id = ?';
    $types .= 'i';
    $params[] = $filters['category_id'];
}
if ($filters['status'] !== '' && array_key_exists($filters['status'], $statusList)) {
    $sql .= ' AND r.status = ?';
    $types .= 's';
    $params[] = $filters['status'];
}
$sql .= ' ORDER BY r.created_at DESC';

$stmt = $conn->prepare($sql);
if (count($params) === 1) {
    $stmt->bind_param($types, $params[0]);
} elseif (count($params) === 2) {
    $stmt->bind_param($types, $params[0], $params[1]);
} elseif (count($params) === 3) {
    $stmt->bind_param($types, $params[0], $params[1], $params[2]);
}
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$flashSuccess = $_SESSION['admin_flash_success'] ?? '';
$flashError = $_SESSION['admin_flash_error'] ?? '';
unset($_SESSION['admin_flash_success'], $_SESSION['admin_flash_error']);

echo getPageHeader('Dashboard Admin');
echo getNavbar();
?>
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Dashboard Admin</h1>
            <p class="text-secondary mb-0">Pantau semua laporan, ubah status, dan tambahkan catatan progres.</p>
        </div>
        <a href="/civic-tech/admin/statistics.php" class="btn btn-outline-maroon"><i class="bi bi-bar-chart me-2"></i>Statistik</a>
    </div>

    <?php if ($flashSuccess): ?><div class="alert alert-success"><?php echo e($flashSuccess); ?></div><?php endif; ?>
    <?php if ($flashError): ?><div class="alert alert-danger"><?php echo e($flashError); ?></div><?php endif; ?>

    <div class="bg-white border rounded-4 shadow-sm p-3 p-lg-4 mb-4">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Fakultas</label>
                <select name="faculty_id" class="form-select">
                    <option value="0">Semua Fakultas</option>
                    <?php foreach ($faculties as $faculty): ?>
                        <option value="<?php echo (int) $faculty['id']; ?>" <?php echo $filters['faculty_id'] === (int) $faculty['id'] ? 'selected' : ''; ?>><?php echo e($faculty['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Kategori</label>
                <select name="category_id" class="form-select">
                    <option value="0">Semua Kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int) $category['id']; ?>" <?php echo $filters['category_id'] === (int) $category['id'] ? 'selected' : ''; ?>><?php echo e($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <?php foreach ($statusList as $key => $label): ?>
                        <option value="<?php echo e($key); ?>" <?php echo $filters['status'] === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-maroon w-100" type="submit">Filter</button>
            </div>
        </form>
    </div>

    <div class="bg-white border rounded-4 shadow-sm p-3 p-lg-4">
        <?php if (!$reports): ?>
            <?php echo renderEmptyState('Belum ada laporan', 'Belum ada laporan yang cocok dengan filter yang Anda pilih. Coba ubah filter atau tunggu laporan baru masuk.'); ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle table-civic">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Mahasiswa</th>
                            <th>Fakultas</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Vote</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $report): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo e($report['title']); ?></div>
                                    <div class="small text-secondary"><?php echo e(mb_strlen($report['description']) > 80 ? mb_substr($report['description'], 0, 80) . '...' : $report['description']); ?></div>
                                </td>
                                <td><?php echo e($report['student_name']); ?><br><span class="small text-secondary"><?php echo e($report['nim']); ?></span></td>
                                <td><?php echo e($report['faculty_name']); ?></td>
                                <td><?php echo e($report['category_name']); ?><?php echo $report['subcategory_name'] ? ' / ' . e($report['subcategory_name']) : ''; ?></td>
                                <td>
                                    <form action="/civic-tech/admin/update_status.php" method="post" class="d-flex gap-2 align-items-center">
                                        <input type="hidden" name="report_id" value="<?php echo (int) $report['id']; ?>">
                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                            <?php foreach ($statusList as $key => $label): ?>
                                                <option value="<?php echo e($key); ?>" <?php echo $report['status'] === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-maroon">Up <?php echo (int) $report['upvote']; ?> / Down <?php echo (int) $report['downvote']; ?></div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-outline-maroon btn-sm" data-note-trigger data-report-id="<?php echo (int) $report['id']; ?>" data-report-title="<?php echo e($report['title']); ?>" data-bs-toggle="modal" data-bs-target="#noteModal">Tambah Catatan</button>
                                        <a href="/civic-tech/mahasiswa/report_detail.php?id=<?php echo (int) $report['id']; ?>&admin_view=1" class="btn btn-outline-secondary btn-sm">Detail</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="noteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="/civic-tech/admin/add_note.php" method="post">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Catatan Progres</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="report_id" value="">
                    <div class="small text-secondary mb-2">Laporan: <span class="fw-semibold" data-note-report-title></span></div>
                    <label class="form-label">Catatan</label>
                    <textarea name="note" rows="5" class="form-control" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-maroon">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php echo getPageFooter();
