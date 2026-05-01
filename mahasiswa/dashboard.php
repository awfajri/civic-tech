<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isMahasiswaLoggedIn()) {
    redirect('/civic-tech/login.php');
}

$nim = $_SESSION['student_nim'];
$sql = 'SELECT r.id, r.title, r.description, r.photo, r.status, r.upvote, r.downvote, r.created_at,
               f.name AS faculty_name, c.name AS category_name, sc.name AS subcategory_name
        FROM reports r
        JOIN faculties f ON r.faculty_id = f.id
        JOIN categories c ON r.category_id = c.id
        LEFT JOIN subcategories sc ON r.subcategory_id = sc.id
        WHERE r.student_nim = ?
        ORDER BY r.created_at DESC';
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $nim);
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo getPageHeader('Dashboard Mahasiswa');
echo getNavbar();
?>
<div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Dashboard Mahasiswa</h1>
            <p class="text-secondary mb-0">Kelola semua laporan yang Anda buat.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="/civic-tech/mahasiswa/profile.php" class="btn btn-outline-maroon"><i class="bi bi-person me-2"></i>Profile</a>
            <a href="/civic-tech/mahasiswa/report_create.php" class="btn btn-maroon"><i class="bi bi-plus-lg me-2"></i>Tambah Laporan</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="bg-white border rounded-4 p-4 shadow-sm h-100">
                <div class="text-secondary small mb-1">Total Laporan</div>
                <div class="fs-2 fw-bold text-maroon"><?php echo count($reports); ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bg-white border rounded-4 p-4 shadow-sm h-100">
                <div class="text-secondary small mb-1">Sedang Diproses</div>
                <div class="fs-2 fw-bold text-maroon"><?php echo count(array_filter($reports, fn($item) => $item['status'] === 'processing')); ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="bg-white border rounded-4 p-4 shadow-sm h-100">
                <div class="text-secondary small mb-1">Selesai</div>
                <div class="fs-2 fw-bold text-maroon"><?php echo count(array_filter($reports, fn($item) => $item['status'] === 'resolved')); ?></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <?php if (!$reports): ?>
            <div class="col-12">
                <?php echo renderEmptyState('Belum ada laporan', 'Anda belum membuat laporan apa pun. Mulai dari tombol tambah laporan untuk mendokumentasikan masalah kampus yang ditemukan.', 'Tambah Laporan', '/civic-tech/mahasiswa/report_create.php'); ?>
            </div>
        <?php else: ?>
            <?php foreach ($reports as $report): ?>
                <?php $netVote = getNetVote($report); $hasPhoto = !empty($report['photo']) && file_exists(__DIR__ . '/../assets/uploads/' . $report['photo']); ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card card-report h-100 shadow-sm">
                        <div class="report-thumb">
                            <?php if ($hasPhoto): ?>
                                <img src="/civic-tech/assets/uploads/<?php echo e($report['photo']); ?>" alt="Foto laporan">
                            <?php else: ?>
                                <div class="bg-soft d-flex align-items-center justify-content-center" style="height:220px;"><i class="bi bi-image text-secondary fs-1"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between gap-2 mb-2">
                                <span class="badge text-bg-light text-maroon"><?php echo e($report['faculty_name']); ?></span>
                                <?php echo renderStatusBadge($report['status']); ?>
                            </div>
                            <h2 class="h5 fw-bold"><?php echo e($report['title']); ?></h2>
                            <div class="text-secondary small mb-2"><?php echo e($report['category_name']); ?><?php echo $report['subcategory_name'] ? ' · ' . e($report['subcategory_name']) : ''; ?></div>
                            <p class="text-secondary flex-grow-1"><?php echo e(mb_strlen($report['description']) > 120 ? mb_substr($report['description'], 0, 120) . '...' : $report['description']); ?></p>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="fw-semibold text-maroon"><i class="bi bi-bar-chart-line me-1"></i><?php echo (int) $netVote; ?> net vote</span>
                                <span class="small text-secondary"><?php echo e(date('d M Y, H:i', strtotime($report['created_at']))); ?></span>
                            </div>
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="/civic-tech/mahasiswa/report_detail.php?id=<?php echo (int) $report['id']; ?>" class="btn btn-outline-maroon btn-sm">Detail</a>
                                <a href="/civic-tech/mahasiswa/report_edit.php?id=<?php echo (int) $report['id']; ?>" class="btn btn-maroon btn-sm">Edit</a>
                                <form action="/civic-tech/mahasiswa/report_delete.php" method="post" class="ms-auto" data-confirm-delete>
                                    <input type="hidden" name="id" value="<?php echo (int) $report['id']; ?>">
                                    <button class="btn btn-outline-danger btn-sm" type="submit">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php echo getPageFooter();
