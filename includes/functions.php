<?php
require_once __DIR__ . '/../koneksi.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function isMahasiswaLoggedIn()
{
    return isset($_SESSION['student_nim']);
}

function isAdminLoggedIn()
{
    return isset($_SESSION['admin_id']);
}

function getFaculties($conn)
{
    $data = [];
    $stmt = $conn->prepare('SELECT id, name FROM faculties ORDER BY name ASC');
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    $stmt->close();
    return $data;
}

function getCategories($conn)
{
    $data = [];
    $stmt = $conn->prepare('SELECT id, name FROM categories ORDER BY name ASC');
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    $stmt->close();
    return $data;
}

function getSubcategoriesByCategory($conn, $categoryId)
{
    $data = [];
    $stmt = $conn->prepare('SELECT id, name FROM subcategories WHERE category_id = ? ORDER BY name ASC');
    $stmt->bind_param('i', $categoryId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    $stmt->close();
    return $data;
}

function getNetVote(array $report)
{
    return (int) $report['upvote'] - (int) $report['downvote'];
}

function getVoteState($conn, $reportId, $studentNim)
{
    $stmt = $conn->prepare('SELECT vote_type FROM votes WHERE report_id = ? AND student_nim = ? LIMIT 1');
    $stmt->bind_param('is', $reportId, $studentNim);
    $stmt->execute();
    $result = $stmt->get_result();
    $vote = $result->fetch_assoc();
    $stmt->close();
    return $vote ? $vote['vote_type'] : null;
}

function getReportById($conn, $reportId)
{
    $sql = 'SELECT r.*, s.name AS student_name, s.email AS student_email, f.name AS faculty_name, c.name AS category_name, sc.name AS subcategory_name
            FROM reports r
            JOIN students s ON r.student_nim = s.nim
            JOIN faculties f ON r.faculty_id = f.id
            JOIN categories c ON r.category_id = c.id
            LEFT JOIN subcategories sc ON r.subcategory_id = sc.id
            WHERE r.id = ?
            LIMIT 1';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $reportId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row;
}

function getReportUpdates($conn, $reportId)
{
    $updates = [];
    $sql = 'SELECT ru.note, ru.created_at, a.username
            FROM report_updates ru
            JOIN admin a ON ru.admin_id = a.id
            WHERE ru.report_id = ?
            ORDER BY ru.created_at ASC';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $reportId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $updates[] = $row;
    }
    $stmt->close();
    return $updates;
}

function getPageHeader($title)
{
    return '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($title) . '</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="/civic-tech/assets/css/style.css" rel="stylesheet"></head><body class="app-shell">';
}

function getNavbar()
{
    $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $isStudent = isMahasiswaLoggedIn();
    $isAdmin = isAdminLoggedIn();

    if ($isAdmin) {
        $items = [
            ['label' => 'Dashboard', 'icon' => 'bi-grid', 'href' => '/civic-tech/admin/index.php'],
            ['label' => 'Statistik', 'icon' => 'bi-bar-chart', 'href' => '/civic-tech/admin/statistics.php'],
            ['label' => 'Logout', 'icon' => 'bi-box-arrow-right', 'href' => '/civic-tech/admin/logout.php'],
        ];
    } elseif ($isStudent) {
        $items = [
            ['label' => 'Home', 'icon' => 'bi-house', 'href' => '/civic-tech/index.php'],
            ['label' => 'Dashboard', 'icon' => 'bi-journal-text', 'href' => '/civic-tech/mahasiswa/dashboard.php'],
            ['label' => 'Profile', 'icon' => 'bi-person', 'href' => '/civic-tech/mahasiswa/profile.php'],
            ['label' => 'Logout', 'icon' => 'bi-box-arrow-right', 'href' => '/civic-tech/logout.php'],
        ];
    } else {
        $items = [
            ['label' => 'Home', 'icon' => 'bi-house', 'href' => '/civic-tech/index.php'],
            ['label' => 'Masuk', 'icon' => 'bi-person-lock', 'href' => '/civic-tech/login.php'],
            ['label' => 'Daftar', 'icon' => 'bi-pencil-square', 'href' => '/civic-tech/register.php'],
        ];
    }

    ob_start();
    ?>
    <nav class="bottom-nav-wrap" aria-label="Navigasi utama">
        <div class="bottom-nav">
            <?php foreach ($items as $item): ?>
                <?php
                    $isActive = $currentPath === $item['href'] || ($item['href'] === '/civic-tech/index.php' && $currentPath === '/civic-tech/');
                    $labelClass = $isActive ? 'nav-label nav-label-active' : 'nav-label';
                ?>
                <a class="bottom-nav-link <?php echo $isActive ? 'active' : ''; ?>" href="<?php echo e($item['href']); ?>">
                    <span class="nav-icon"><i class="bi <?php echo e($item['icon']); ?>"></i></span>
                    <span class="<?php echo e($labelClass); ?>"><?php echo e($item['label']); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
    <?php
    return ob_get_clean();
}

function getPageFooter()
{
    return '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/civic-tech/assets/js/script.js"></script></body></html>';
}

function renderStatusBadge($status)
{
    $map = [
        'pending' => 'bg-warning text-dark',
        'processing' => 'bg-info text-dark',
        'resolved' => 'bg-success',
    ];
    $label = [
        'pending' => 'Menunggu',
        'processing' => 'Diproses',
        'resolved' => 'Selesai',
    ];
    $class = $map[$status] ?? 'bg-secondary';
    $text = $label[$status] ?? ucfirst($status);
    return '<span class="badge ' . $class . '">' . e($text) . '</span>';
}
