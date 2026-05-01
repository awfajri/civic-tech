<?php
require_once __DIR__ . '/includes/functions.php';

$sql = 'SELECT r.id, r.title, r.description, r.photo, r.status, r.upvote, r.downvote, r.created_at,
               f.name AS faculty_name, c.name AS category_name, sc.name AS subcategory_name
        FROM reports r
        JOIN faculties f ON r.faculty_id = f.id
        JOIN categories c ON r.category_id = c.id
        LEFT JOIN subcategories sc ON r.subcategory_id = sc.id
        ORDER BY (r.upvote - r.downvote) DESC, r.created_at DESC';
$stmt = $conn->prepare($sql);
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$loginModalId = 'loginVoteModal';

echo getPageHeader('Civic Tech – Platform Audit Fasilitas Fisik & Digital Kampus');
echo getNavbar();
?>
<div class="container py-4 py-lg-5">
    <div class="hero-banner p-4 p-lg-5 mb-4 shadow-sm">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge text-bg-light text-maroon mb-3">Platform Audit Kampus</span>
                <h1 class="display-6 fw-bold mb-3">Laporkan kerusakan fasilitas fisik dan gangguan digital kampus secara cepat.</h1>
                <p class="lead text-secondary mb-4">Mahasiswa bisa melaporkan, memberi suara urgensi, dan memantau progres penanganan langsung dari satu platform.</p>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (isMahasiswaLoggedIn()): ?>
                        <a href="/civic-tech/mahasiswa/dashboard.php" class="btn btn-maroon btn-lg"><i class="bi bi-speedometer2 me-2"></i>Buka Dashboard</a>
                        <a href="/civic-tech/mahasiswa/profile.php" class="btn btn-outline-maroon btn-lg">Profile</a>
                    <?php else: ?>
                        <a href="/civic-tech/register.php" class="btn btn-maroon btn-lg"><i class="bi bi-pencil-square me-2"></i>Daftar Mahasiswa</a>
                        <a href="/civic-tech/login.php" class="btn btn-outline-maroon btn-lg">Masuk</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="bg-white rounded-4 border p-4 shadow-sm h-100">
                    <h5 class="fw-bold mb-3">Area Laporan</h5>
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex align-items-center gap-3"><i class="bi bi-wind fs-3 text-maroon"></i><div><div class="fw-semibold">Fasilitas fisik</div><div class="text-secondary small">AC, proyektor, toilet, kursi.</div></div></div>
                        <div class="d-flex align-items-center gap-3"><i class="bi bi-wifi fs-3 text-maroon"></i><div><div class="fw-semibold">Layanan digital</div><div class="text-secondary small">Wi-Fi, SIAKAD, LMS, lab komputer.</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h4 fw-bold mb-0">Wall of Reports</h2>
        <div class="text-secondary small">Urutan berdasarkan net vote tertinggi</div>
    </div>

    <div class="row g-4">
        <?php if (!$reports): ?>
            <div class="col-12">
                <?php echo renderEmptyState('Belum ada laporan', 'Belum ada laporan yang masuk saat ini. Begitu laporan baru dibuat, data akan muncul di sini secara otomatis.'); ?>
            </div>
        <?php else: ?>
            <?php foreach ($reports as $report): ?>
                <?php
                    $netVote = getNetVote($report);
                    $photoPath = '/civic-tech/assets/uploads/' . $report['photo'];
                    $hasPhoto = !empty($report['photo']) && file_exists(__DIR__ . '/assets/uploads/' . $report['photo']);
                    $statusLabel = renderStatusBadge($report['status']);
                    $snippet = mb_strlen($report['description']) > 140 ? mb_substr($report['description'], 0, 140) . '...' : $report['description'];
                    $loggedIn = isMahasiswaLoggedIn();
                    $voteState = $loggedIn ? getVoteState($conn, $report['id'], $_SESSION['student_nim']) : null;
                ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card card-report h-100 shadow-sm">
                        <div class="report-thumb">
                            <?php if ($hasPhoto): ?>
                                <img src="<?php echo e($photoPath); ?>" alt="Foto laporan">
                            <?php else: ?>
                                <div class="bg-soft d-flex align-items-center justify-content-center" style="height:220px;"><i class="bi bi-image text-secondary fs-1"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between gap-2 mb-2">
                                <span class="badge text-bg-light text-maroon"><?php echo e($report['faculty_name']); ?></span>
                                <?php echo $statusLabel; ?>
                            </div>
                            <h3 class="h5 fw-bold"><?php echo e($report['title']); ?></h3>
                            <div class="text-secondary small mb-2"><?php echo e($report['category_name']); ?><?php echo $report['subcategory_name'] ? ' · ' . e($report['subcategory_name']) : ''; ?></div>
                            <p class="text-secondary flex-grow-1"><?php echo e($snippet); ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
                                <div class="fw-semibold text-maroon"><i class="bi bi-bar-chart-line me-1"></i><span data-netvote-count="<?php echo (int) $report['id']; ?>"><?php echo (int) $netVote; ?></span> net vote</div>
                                <div class="small text-secondary"><?php echo e(date('d M Y, H:i', strtotime($report['created_at']))); ?></div>
                            </div>
                            <div class="d-flex gap-2 flex-wrap">
                                <button type="button" class="btn btn-outline-maroon btn-sm vote-button <?php echo $loggedIn ? '' : 'js-login-vote'; ?> <?php echo $voteState === 'up' ? 'active-up' : ''; ?>" data-vote-button="up" data-vote-action="up" data-report-id="<?php echo (int) $report['id']; ?>" data-login-required="<?php echo $loggedIn ? '0' : '1'; ?>" data-login-modal-target="<?php echo e($loginModalId); ?>">
                                    <i class="bi bi-hand-thumbs-up<?php echo $voteState === 'up' ? '-fill' : ''; ?> me-1"></i>Upvote
                                </button>
                                <button type="button" class="btn btn-outline-maroon btn-sm vote-button <?php echo $voteState === 'down' ? 'active-down' : ''; ?>" data-vote-button="down" data-vote-action="down" data-report-id="<?php echo (int) $report['id']; ?>" data-login-required="<?php echo $loggedIn ? '0' : '1'; ?>" data-login-modal-target="<?php echo e($loginModalId); ?>">
                                    <i class="bi bi-hand-thumbs-down<?php echo $voteState === 'down' ? '-fill' : ''; ?> me-1"></i>Downvote
                                </button>
                                <a href="/civic-tech/mahasiswa/report_detail.php?id=<?php echo (int) $report['id']; ?>" class="btn btn-maroon btn-sm ms-auto">Detail</a>
                            </div>
                            <div class="mt-3 small text-secondary">Up: <span data-upvote-count="<?php echo (int) $report['id']; ?>"><?php echo (int) $report['upvote']; ?></span> · Down: <span data-downvote-count="<?php echo (int) $report['id']; ?>"><?php echo (int) $report['downvote']; ?></span></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="<?php echo e($loginModalId); ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Login dulu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Anda harus login sebagai mahasiswa untuk memberi suara pada laporan.
            </div>
            <div class="modal-footer">
                <a href="/civic-tech/login.php" class="btn btn-maroon">Ke Login Mahasiswa</a>
            </div>
        </div>
    </div>
</div>
<?php
echo getPageFooter();
