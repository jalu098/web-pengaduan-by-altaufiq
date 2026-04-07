<?php
$data_kategori = mysqli_query($conn, "SELECT k.ket_kategori AS label, COUNT(ia.id_pelaporan) AS total FROM kategori k LEFT JOIN input_aspirasi ia ON k.id_kategori = ia.id_kategori GROUP BY k.id_kategori, k.ket_kategori");
$label_kategori = []; $total_kategori = [];
while($g = mysqli_fetch_assoc($data_kategori)) { $label_kategori[] = $g['label']; $total_kategori[] = $g['total']; }

$data_status = mysqli_query($conn, "SELECT COALESCE(a.status, 'Menunggu') AS label, COUNT(ia.id_pelaporan) AS total FROM input_aspirasi ia LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan GROUP BY COALESCE(a.status, 'Menunggu')");
$label_status = []; $total_status = [];
while($s = mysqli_fetch_assoc($data_status)) { $label_status[] = $s['label']; $total_status[] = $s['total']; }

$filter_waktu = isset($_GET['filter_waktu']) ? $_GET['filter_waktu'] : 'harian';
if ($filter_waktu == 'bulanan') {
    $sql_trend = "SELECT DATE_FORMAT(tanggal, '%Y-%m') AS label, COUNT(id_pelaporan) AS total FROM input_aspirasi WHERE tanggal IS NOT NULL GROUP BY DATE_FORMAT(tanggal, '%Y-%m') ORDER BY label ASC LIMIT 12";
} elseif ($filter_waktu == 'tahunan') {
    $sql_trend = "SELECT YEAR(tanggal) AS label, COUNT(id_pelaporan) AS total FROM input_aspirasi WHERE tanggal IS NOT NULL GROUP BY YEAR(tanggal) ORDER BY label ASC LIMIT 5";
} else {
    $sql_trend = "SELECT DATE(tanggal) AS label, COUNT(id_pelaporan) AS total FROM input_aspirasi WHERE tanggal IS NOT NULL GROUP BY DATE(tanggal) ORDER BY label ASC LIMIT 14";
}
$data_trend = mysqli_query($conn, $sql_trend);
$label_trend = []; $total_trend = [];
while($t = mysqli_fetch_assoc($data_trend)) {
    $lbl = $t['label']; 
    if ($filter_waktu == 'bulanan') $label_trend[] = date('M Y', strtotime($lbl . '-01')); 
    elseif ($filter_waktu == 'tahunan') $label_trend[] = $lbl; 
    else $label_trend[] = date('d M', strtotime($lbl)); 
    $total_trend[] = $t['total'];
}
?>

<style>
    .chart-grid-left { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
    .chart-box-mini { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(10px); padding: 15px; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border: 1px solid rgba(255, 255, 255, 0.5); }
    .chart-box-wide { grid-column: 1 / -1; }
    .chart-title-mini { margin: 0 0 10px 0; font-size: 0.95rem; color: #1e293b; font-weight: 700; border-bottom: 1px dashed #e2e8f0; padding-bottom: 8px;}
</style>

<div class="chart-grid-left">
    <div class="chart-box-mini">
        <h3 class="chart-title-mini">Kategori</h3>
        <div style="height: 160px;"><canvas id="kategoriChart"></canvas></div>
    </div>
    <div class="chart-box-mini">
        <h3 class="chart-title-mini">Status</h3>
        <div style="height: 160px;"><canvas id="statusChart"></canvas></div>
    </div>
    <div class="chart-box-mini chart-box-wide">
        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px dashed #e2e8f0; padding-bottom: 8px; margin-bottom: 10px;">
            <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700;">Tren Masuk</h3>
            <form method="GET" action="" style="margin:0;">
                <select name="filter_waktu" onchange="this.form.submit()" style="padding: 2px 5px; border-radius:4px; font-size:0.8rem; border:1px solid #cbd5e1;">
                    <option value="harian" <?php if($filter_waktu == 'harian') echo 'selected'; ?>>Harian</option>
                    <option value="bulanan" <?php if($filter_waktu == 'bulanan') echo 'selected'; ?>>Bulanan</option>
                    <option value="tahunan" <?php if($filter_waktu == 'tahunan') echo 'selected'; ?>>Tahunan</option>
                </select>
            </form>
        </div>
        <div style="height: 200px;"><canvas id="trendChart"></canvas></div>
    </div>
</div>

<script>
new Chart(document.getElementById('kategoriChart'), { type: 'doughnut', data: { labels: <?php echo json_encode($label_kategori); ?>, datasets: [{ data: <?php echo json_encode($total_kategori); ?>, backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#ef4444'], borderWidth: 2, borderColor: '#ffffff' }] }, options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: {size: 10} } } } } });
new Chart(document.getElementById('statusChart'), { type: 'pie', data: { labels: <?php echo json_encode($label_status); ?>, datasets: [{ data: <?php echo json_encode($total_status); ?>, backgroundColor: ['#f59e0b', '#3b82f6', '#10b981'], borderWidth: 2, borderColor: '#ffffff' }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: {size: 10} } } } } });
new Chart(document.getElementById('trendChart'), { type: 'bar', data: { labels: <?php echo json_encode($label_trend); ?>, datasets: [{ label: 'Laporan', data: <?php echo json_encode($total_trend); ?>, backgroundColor: 'rgba(59, 130, 246, 0.8)', borderRadius: 4 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1, font: {size:10} } }, x: { grid: { display: false }, ticks: { font: {size:10} } } } } });
</script>