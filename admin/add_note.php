<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isAdminLoggedIn()) {
    redirect('/civic-tech/admin/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/civic-tech/admin/index.php');
}

$reportId = (int) ($_POST['report_id'] ?? 0);
$note = trim($_POST['note'] ?? '');
$adminId = (int) $_SESSION['admin_id'];

if ($reportId <= 0 || $note === '') {
    $_SESSION['admin_flash_error'] = 'Catatan tidak boleh kosong.';
    redirect('/civic-tech/admin/index.php');
}

$stmt = $conn->prepare('INSERT INTO report_updates (report_id, admin_id, note) VALUES (?, ?, ?)');
$stmt->bind_param('iis', $reportId, $adminId, $note);
$stmt->execute();
$stmt->close();

$_SESSION['admin_flash_success'] = 'Catatan berhasil ditambahkan.';
redirect('/civic-tech/admin/index.php');
