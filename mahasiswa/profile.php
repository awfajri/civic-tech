<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isMahasiswaLoggedIn()) {
    redirect('/civic-tech/login.php');
}

$nim = $_SESSION['student_nim'];
$stmt = $conn->prepare('SELECT nim, name, email, created_at FROM students WHERE nim = ? LIMIT 1');
$stmt->bind_param('s', $nim);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare('SELECT r.id, r.title, r.description, r.status, r.upvote, r.downvote, r.created_at, f.name AS faculty_name, c.name AS category_name, sc.name AS subcategory_name
    FROM reports r
    JOIN faculties f ON r.faculty_id = f.id
    JOIN categories c ON r.category_id = c.id
    LEFT JOIN subcategories sc ON r.subcategory_id = sc.id
    WHERE r.student_nim = ?
    ORDER BY r.created_at DESC');
$stmt->bind_param('s', $nim);
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalReports = count($reports);
$resolvedReports = count(array_filter($reports, fn($item) => $item['status'] === 'resolved'));
$processingReports = count(array_filter($reports, fn($item) => $item['status'] === 'processing'));

$latestReports = array_slice($reports, 0, 5);

echo getPageHeader('Profile Mahasiswa');
echo getNavbar();
?>
<div class="container py-4 py-lg-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="bg-white border rounded-4 shadow-sm p-4 h-100">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-soft text-maroon" style="width:72px;height:72px;"><i class="bi bi-person fs-1"></i></div>
                    <div>
                        <div class="badge text-bg-light text-maroon mb-2">Profile Mahasiswa</div>
                        <h1 class="h4 fw-bold mb-1"><?php echo e($student['name']); ?></h1>
                        <div class="text-secondary small"><?php echo e($student['nim']); ?></div>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="text-secondary small">Email</div>
                    <div class="fw-semibold"><?php echo e($student['email']); ?></div>
                </div>
                <div class="mb-3">
                    <div class="text-secondary small">Bergabung</div>
                    <div class="fw-semibold"><?php echo e(date('d M Y', strtotime($student['created_at']))); ?></div>
                </div>
                <div class="d-grid gap-2">
                    <a href="/civic-tech/mahasiswa/report_create.php" class="btn btn-maroon"><i class="bi bi-plus-lg me-2"></i>Tambah Laporan</a>
                    <a href="/civic-tech/mahasiswa/dashboard.php" class="btn btn-outline-maroon">Kembali ke Dashboard</a>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="bg-white border rounded-4 shadow-sm p-4 h-100 stats-card">
                        <div class="text-secondary small">Total Laporan</div>
                        <div class="fs-2 fw-bold text-maroon"><?php echo (int) $totalReports; ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bg-white border rounded-4 shadow-sm p-4 h-100 stats-card">
                        <div class="text-secondary small">Sedang Diproses</div>
                        <div class="fs-2 fw-bold text-maroon"><?php echo (int) $processingReports; ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bg-white border rounded-4 shadow-sm p-4 h-100 stats-card">
                        <div class="text-secondary small">Selesai</div>
                        <div class="fs-2 fw-bold text-maroon"><?php echo (int) $resolvedReports; ?></div>
                    </div>
                </div>
            </div>

            <div class="bg-white border rounded-4 shadow-sm p-4">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Riwayat Laporan</h2>
                        <div class="text-secondary small">Laporan terbaru Anda</div>
                    </div>
                    <a href="/civic-tech/mahasiswa/dashboard.php" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
                </div>

                <?php if (!$latestReports): ?>
                    <div class="alert alert-light border mb-0">Belum ada laporan.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Fakultas</th>
                                    <th>Status</th>
                                    <th>Vote</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($latestReports as $report): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?php echo e($report['title']); ?></div>
                                            <div class="small text-secondary"><?php echo e(date('d M Y, H:i', strtotime($report['created_at']))); ?></div>
                                        </td>
                                        <td><?php echo e($report['faculty_name']); ?></td>
                                        <td><?php echo renderStatusBadge($report['status']); ?></td>
                                        <td class="text-maroon fw-semibold"><?php echo (int) getNetVote($report); ?></td>
                                        <td class="text-end"><a href="/civic-tech/mahasiswa/report_detail.php?id=<?php echo (int) $report['id']; ?>" class="btn btn-sm btn-outline-maroon">Detail</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php echo getPageFooter();
