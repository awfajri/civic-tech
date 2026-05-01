<?php
require_once __DIR__ . '/../includes/functions.php';

$reportId = (int) ($_GET['id'] ?? 0);
$report = getReportById($conn, $reportId);
if (!$report) {
    redirect('/civic-tech/index.php');
}

$updates = getReportUpdates($conn, $reportId);
$voteState = isMahasiswaLoggedIn() ? getVoteState($conn, $reportId, $_SESSION['student_nim']) : null;
$hasPhoto = !empty($report['photo']) && file_exists(__DIR__ . '/../assets/uploads/' . $report['photo']);
$adminView = isset($_GET['admin_view']);

echo getPageHeader('Detail Laporan');
echo getNavbar();
?>
<div class="container py-4 py-lg-5">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="bg-white border rounded-4 shadow-sm p-4 p-lg-5">
                <div class="d-flex flex-wrap justify-content-between gap-3 align-items-start mb-3">
                    <div>
                        <span class="badge text-bg-light text-maroon mb-2"><?php echo e($report['faculty_name']); ?></span>
                        <h1 class="h3 fw-bold mb-2"><?php echo e($report['title']); ?></h1>
                        <div class="text-secondary">
                            <span><?php echo e($report['category_name']); ?></span>
                            <?php if ($report['subcategory_name']): ?>
                                <span> · <?php echo e($report['subcategory_name']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php echo renderStatusBadge($report['status']); ?>
                </div>

                <?php if ($hasPhoto): ?>
                    <img src="/civic-tech/assets/uploads/<?php echo e($report['photo']); ?>" class="img-fluid rounded-4 mb-4" alt="Foto laporan">
                <?php endif; ?>

                <div class="mb-4">
                    <h2 class="h5 fw-bold">Deskripsi</h2>
                    <p class="text-secondary mb-0"><?php echo nl2br(e($report['description'])); ?></p>
                </div>

                <div class="bg-soft rounded-4 p-3 p-lg-4 mb-4">
                    <div class="row g-3 text-center">
                        <div class="col-4">
                            <div class="fw-bold fs-4 text-maroon" data-upvote-count="<?php echo (int) $reportId; ?>"><?php echo (int) $report['upvote']; ?></div>
                            <div class="text-secondary small">Upvote</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-4 text-maroon" data-downvote-count="<?php echo (int) $reportId; ?>"><?php echo (int) $report['downvote']; ?></div>
                            <div class="text-secondary small">Downvote</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-4 text-maroon" data-netvote-count="<?php echo (int) $reportId; ?>"><?php echo (int) getNetVote($report); ?></div>
                            <div class="text-secondary small">Net Vote</div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php if (isMahasiswaLoggedIn()): ?>
                        <button class="btn btn-outline-maroon vote-button <?php echo $voteState === 'up' ? 'active-up' : ''; ?>" data-vote-button="up" data-vote-action="up" data-report-id="<?php echo (int) $reportId; ?>" data-login-required="0"><i class="bi bi-hand-thumbs-up<?php echo $voteState === 'up' ? '-fill' : ''; ?> me-1"></i>Upvote</button>
                        <button class="btn btn-outline-maroon vote-button <?php echo $voteState === 'down' ? 'active-down' : ''; ?>" data-vote-button="down" data-vote-action="down" data-report-id="<?php echo (int) $reportId; ?>" data-login-required="0"><i class="bi bi-hand-thumbs-down<?php echo $voteState === 'down' ? '-fill' : ''; ?> me-1"></i>Downvote</button>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline-maroon" data-bs-toggle="modal" data-bs-target="#loginVoteModal"><i class="bi bi-hand-thumbs-up me-1"></i>Upvote</button>
                        <button type="button" class="btn btn-outline-maroon" data-bs-toggle="modal" data-bs-target="#loginVoteModal"><i class="bi bi-hand-thumbs-down me-1"></i>Downvote</button>
                    <?php endif; ?>
                </div>

                <div class="text-secondary small">Dilaporkan oleh <?php echo e($report['student_name']); ?> · <?php echo e(date('d M Y, H:i', strtotime($report['created_at']))); ?></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="bg-white border rounded-4 shadow-sm p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Timeline Progres</h2>
                <?php if (!$updates): ?>
                    <?php echo renderEmptyState('Belum ada progres', 'Admin belum menambahkan catatan progres pada laporan ini.'); ?>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($updates as $update): ?>
                            <div class="timeline-item">
                                <div class="d-flex justify-content-between gap-2 align-items-start">
                                    <div class="fw-semibold"><?php echo e($update['username']); ?></div>
                                    <span class="badge text-bg-light text-secondary"><?php echo e(date('d M Y, H:i', strtotime($update['created_at']))); ?></span>
                                </div>
                                <div class="mt-2 text-secondary"><?php echo nl2br(e($update['note'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="bg-white border rounded-4 shadow-sm p-4">
                <h2 class="h5 fw-bold mb-3">Informasi</h2>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><strong>Status:</strong> <?php echo renderStatusBadge($report['status']); ?></li>
                    <li class="mb-2"><strong>Fakultas:</strong> <?php echo e($report['faculty_name']); ?></li>
                    <li class="mb-2"><strong>Kategori:</strong> <?php echo e($report['category_name']); ?></li>
                    <li><strong>Vote:</strong> Up <?php echo (int) $report['upvote']; ?> / Down <?php echo (int) $report['downvote']; ?></li>
                </ul>
                <?php if ($adminView && isAdminLoggedIn()): ?>
                    <a href="/civic-tech/admin/index.php" class="btn btn-outline-secondary w-100 mt-3">Kembali ke Admin</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="loginVoteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Login diperlukan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">Silakan login sebagai mahasiswa untuk memberikan vote.</div>
            <div class="modal-footer">
                <a href="/civic-tech/login.php" class="btn btn-maroon">Login Mahasiswa</a>
            </div>
        </div>
    </div>
</div>
<?php echo getPageFooter();
