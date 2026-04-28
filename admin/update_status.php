<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isAdminLoggedIn()) {
    redirect('/civic-tech/admin/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/civic-tech/admin/index.php');
}

$reportId = (int) ($_POST['report_id'] ?? 0);
$status = trim($_POST['status'] ?? '');
$allowed = ['pending', 'processing', 'resolved'];

if ($reportId <= 0 || !in_array($status, $allowed, true)) {
    $_SESSION['admin_flash_error'] = 'Status tidak valid.';
    redirect('/civic-tech/admin/index.php');
}

$stmt = $conn->prepare('UPDATE reports SET status = ? WHERE id = ?');
$stmt->bind_param('si', $status, $reportId);
$stmt->execute();
$stmt->close();

$_SESSION['admin_flash_success'] = 'Status laporan berhasil diperbarui.';
redirect('/civic-tech/admin/index.php');
