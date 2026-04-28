<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isAdminLoggedIn()) {
    redirect('/civic-tech/admin/login.php');
}

$facultyLabels = [];
$facultyCounts = [];
$categoryLabels = [];
$categoryCounts = [];
$monthLabels = [];
$monthResolvedCounts = [];
$monthPendingCounts = [];
$monthTotalCounts = [];
$monthlySummary = ['total' => 0, 'resolved' => 0, 'pending' => 0];

$stmt = $conn->prepare('SELECT f.name, COUNT(r.id) AS total FROM faculties f LEFT JOIN reports r ON r.faculty_id = f.id GROUP BY f.id, f.name ORDER BY total DESC, f.name ASC LIMIT 5');
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $facultyLabels[] = $row['name'];
    $facultyCounts[] = (int) $row['total'];
}
$stmt->close();

$stmt = $conn->prepare('SELECT c.name, COUNT(r.id) AS total FROM categories c LEFT JOIN reports r ON r.category_id = c.id GROUP BY c.id, c.name ORDER BY c.name ASC');
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $categoryLabels[] = $row['name'];
    $categoryCounts[] = (int) $row['total'];
}
$stmt->close();

for ($i = 5; $i >= 0; $i--) {
    $timestamp = strtotime("first day of -{$i} month");
    $monthKey = date('Y-m', $timestamp);
    $monthLabels[] = date('M Y', $timestamp);
    $monthTotalCounts[$monthKey] = 0;
    $monthResolvedCounts[$monthKey] = 0;
    $monthPendingCounts[$monthKey] = 0;
}

$stmt = $conn->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS total, SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_total FROM reports WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY month_key ORDER BY month_key ASC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $monthKey = $row['month_key'];
    if (array_key_exists($monthKey, $monthTotalCounts)) {
        $monthTotalCounts[$monthKey] = (int) $row['total'];
        $monthResolvedCounts[$monthKey] = (int) $row['resolved_total'];
        $monthPendingCounts[$monthKey] = (int) $row['total'] - (int) $row['resolved_total'];
    }
}
$stmt->close();

$currentMonthKey = date('Y-m');
$monthlySummary['total'] = $monthTotalCounts[$currentMonthKey] ?? 0;
$monthlySummary['resolved'] = $monthResolvedCounts[$currentMonthKey] ?? 0;
$monthlySummary['pending'] = $monthPendingCounts[$currentMonthKey] ?? 0;

echo getPageHeader('Statistik Admin');
echo getNavbar();
?>
<div class="container py-4 py-lg-5">
    <div class="d-flex justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Statistik Laporan</h1>
            <p class="text-secondary mb-0">Grafik diambil realtime dari database.</p>
        </div>
        <a href="/civic-tech/admin/index.php" class="btn btn-outline-secondary">Kembali</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="bg-white border rounded-4 shadow-sm p-4 h-100 stats-card">
                <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <div class="badge text-bg-light text-maroon mb-2"><i class="bi bi-award me-1"></i>Top 5 Fakultas</div>
                        <h2 class="h5 fw-bold mb-0">Fakultas dengan Laporan Terbanyak</h2>
                    </div>
                </div>
                <canvas id="facultyChart" height="180"></canvas>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="bg-white border rounded-4 shadow-sm p-4 h-100 stats-card">
                <div class="badge text-bg-light text-maroon mb-2"><i class="bi bi-pie-chart me-1"></i>Sebaran Kategori Laporan</div>
                <h2 class="h5 fw-bold mb-3">Kategori Utama</h2>
                <canvas id="categoryChart" height="180"></canvas>
            </div>
        </div>
        <div class="col-12">
            <div class="bg-white border rounded-4 shadow-sm p-4 stats-card">
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
                    <div>
                        <div class="badge text-bg-light text-maroon mb-2"><i class="bi bi-calendar3 me-1"></i>Statistik Bulanan</div>
                        <h2 class="h5 fw-bold mb-0">Laporan Masuk per Bulan</h2>
                    </div>
                    <div class="row g-2 stats-meta px-3 py-2">
                        <div class="col-12 col-md-auto text-center text-md-start">
                            <div class="text-secondary small">Masuk bulan ini</div>
                            <div class="fw-bold text-maroon"><?php echo (int) $monthlySummary['total']; ?> laporan</div>
                        </div>
                        <div class="col-6 col-md-auto text-center text-md-start">
                            <div class="text-secondary small">Selesai</div>
                            <div class="fw-bold text-maroon"><?php echo (int) $monthlySummary['resolved']; ?> laporan</div>
                        </div>
                        <div class="col-6 col-md-auto text-center text-md-start">
                            <div class="text-secondary small">Belum selesai</div>
                            <div class="fw-bold text-maroon"><?php echo (int) $monthlySummary['pending']; ?> laporan</div>
                        </div>
                    </div>
                </div>
                <canvas id="monthlyChart" height="115"></canvas>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.ChartDataLabels) {
        Chart.register(ChartDataLabels);
    }

    const facultyCtx = document.getElementById('facultyChart');
    const categoryCtx = document.getElementById('categoryChart');
    const monthlyCtx = document.getElementById('monthlyChart');

    if (facultyCtx) {
        new Chart(facultyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($facultyLabels); ?>,
                datasets: [{
                    label: 'Jumlah Laporan',
                    data: <?php echo json_encode($facultyCounts); ?>,
                    backgroundColor: '#5f10b9',
                    borderRadius: 12,
                    barThickness: 22
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    datalabels: {
                        anchor: 'end',
                        align: 'right',
                        color: '#5f10b9',
                        font: { weight: '700' },
                        formatter: (value) => value
                    }
                },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eadfeb' } },
                    y: { grid: { display: false } }
                }
            }
        });
    }

    if (categoryCtx) {
        new Chart(categoryCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode($categoryLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($categoryCounts); ?>,
                    backgroundColor: ['#5f10b9', '#9f3ac9'],
                    borderWidth: 0,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, pointStyle: 'circle', padding: 20 }
                    },
                    datalabels: {
                        color: '#fff',
                        font: { weight: '700' },
                        formatter: (value, context) => {
                            const data = context.chart.data.datasets[0].data;
                            const total = data.reduce((sum, item) => sum + item, 0);
                            if (!total) return '';
                            return Math.round((value / total) * 100) + '%';
                        }
                    }
                }
            }
        });
    }

    if (monthlyCtx) {
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($monthLabels); ?>,
                datasets: [{
                    label: 'Selesai',
                    data: <?php echo json_encode(array_values($monthResolvedCounts)); ?>,
                    backgroundColor: '#5f10b9',
                    borderRadius: 10,
                    stack: 'bulan'
                }, {
                    label: 'Belum selesai',
                    data: <?php echo json_encode(array_values($monthPendingCounts)); ?>,
                    backgroundColor: '#d8b4fe',
                    borderRadius: 10,
                    stack: 'bulan'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, pointStyle: 'circle', padding: 18 }
                    },
                    datalabels: {
                        display: false
                    }
                },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eadfeb' } }
                }
            }
        });
    }
});
</script>
<?php echo getPageFooter();
