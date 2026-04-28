<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isMahasiswaLoggedIn()) {
    redirect('/civic-tech/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/civic-tech/mahasiswa/dashboard.php');
}

$reportId = (int) ($_POST['id'] ?? 0);
$nim = $_SESSION['student_nim'];

$stmt = $conn->prepare('SELECT photo FROM reports WHERE id = ? AND student_nim = ? LIMIT 1');
$stmt->bind_param('is', $reportId, $nim);
$stmt->execute();
$report = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($report) {
    $stmt = $conn->prepare('DELETE FROM reports WHERE id = ? AND student_nim = ?');
    $stmt->bind_param('is', $reportId, $nim);
    $stmt->execute();
    $stmt->close();

    $photoPath = __DIR__ . '/../assets/uploads/' . $report['photo'];
    if (is_file($photoPath)) {
        @unlink($photoPath);
    }
}

redirect('/civic-tech/mahasiswa/dashboard.php');
