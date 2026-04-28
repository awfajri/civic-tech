<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

if (!isMahasiswaLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
    exit;
}

$reportId = (int) ($_POST['report_id'] ?? 0);
$voteType = $_POST['vote_type'] ?? '';
$studentNim = $_SESSION['student_nim'];

if ($reportId <= 0 || !in_array($voteType, ['up', 'down'], true)) {
    echo json_encode(['success' => false, 'message' => 'Data vote tidak valid.']);
    exit;
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('SELECT upvote, downvote FROM reports WHERE id = ? FOR UPDATE');
    $stmt->bind_param('i', $reportId);
    $stmt->execute();
    $report = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$report) {
        throw new Exception('Laporan tidak ditemukan.');
    }

    $stmt = $conn->prepare('SELECT id, vote_type FROM votes WHERE report_id = ? AND student_nim = ? FOR UPDATE');
    $stmt->bind_param('is', $reportId, $studentNim);
    $stmt->execute();
    $existingVote = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $currentState = null;

    if (!$existingVote) {
        $stmt = $conn->prepare('INSERT INTO votes (report_id, student_nim, vote_type) VALUES (?, ?, ?)');
        $stmt->bind_param('iss', $reportId, $studentNim, $voteType);
        $stmt->execute();
        $stmt->close();

        if ($voteType === 'up') {
            $stmt = $conn->prepare('UPDATE reports SET upvote = upvote + 1 WHERE id = ?');
        } else {
            $stmt = $conn->prepare('UPDATE reports SET downvote = downvote + 1 WHERE id = ?');
        }
        $stmt->bind_param('i', $reportId);
        $stmt->execute();
        $stmt->close();
        $currentState = $voteType;
    } elseif ($existingVote['vote_type'] === $voteType) {
        $stmt = $conn->prepare('DELETE FROM votes WHERE report_id = ? AND student_nim = ?');
        $stmt->bind_param('is', $reportId, $studentNim);
        $stmt->execute();
        $stmt->close();

        if ($voteType === 'up') {
            $stmt = $conn->prepare('UPDATE reports SET upvote = GREATEST(upvote - 1, 0) WHERE id = ?');
        } else {
            $stmt = $conn->prepare('UPDATE reports SET downvote = GREATEST(downvote - 1, 0) WHERE id = ?');
        }
        $stmt->bind_param('i', $reportId);
        $stmt->execute();
        $stmt->close();
        $currentState = null;
    } else {
        $oldVote = $existingVote['vote_type'];
        $stmt = $conn->prepare('UPDATE votes SET vote_type = ? WHERE report_id = ? AND student_nim = ?');
        $stmt->bind_param('sis', $voteType, $reportId, $studentNim);
        $stmt->execute();
        $stmt->close();

        if ($oldVote === 'up') {
            $stmt = $conn->prepare('UPDATE reports SET upvote = GREATEST(upvote - 1, 0), downvote = downvote + 1 WHERE id = ?');
        } else {
            $stmt = $conn->prepare('UPDATE reports SET downvote = GREATEST(downvote - 1, 0), upvote = upvote + 1 WHERE id = ?');
        }
        $stmt->bind_param('i', $reportId);
        $stmt->execute();
        $stmt->close();
        $currentState = $voteType;
    }

    $stmt = $conn->prepare('SELECT upvote, downvote FROM reports WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $reportId);
    $stmt->execute();
    $updated = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $conn->commit();

    $upvote = (int) $updated['upvote'];
    $downvote = (int) $updated['downvote'];
    echo json_encode([
        'success' => true,
        'message' => 'Vote berhasil diproses.',
        'data' => [
            'upvote' => $upvote,
            'downvote' => $downvote,
            'net_vote' => $upvote - $downvote,
            'vote_state' => $currentState,
        ],
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
