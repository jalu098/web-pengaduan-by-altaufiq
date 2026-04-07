<?php
session_start();
if (!isset($_SESSION['admin'])) { header("Location: ../index.php"); exit(); }
include '../koneksi.php'; 

$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$limit = 5; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$query_count = "SELECT COUNT(*) AS total FROM input_aspirasi ia
                LEFT JOIN siswa s ON ia.nis = s.nis
                JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan
                WHERE a.status = 'Selesai' AND (COALESCE(s.nama, '[Akun Dihapus]') LIKE ? OR ia.nis LIKE ? OR ia.pesan LIKE ?)";
$stmt_count = mysqli_prepare($conn, $query_count);
$search_term = "%$cari%";
mysqli_stmt_bind_param($stmt_count, "sss", $search_term, $search_term, $search_term);
mysqli_stmt_execute($stmt_count);
$result_count = mysqli_stmt_get_result($stmt_count);
$total_data = mysqli_fetch_assoc($result_count)['total'];
$total_pages = ceil($total_data / $limit);

$query = "SELECT ia.*, s.nama, k.ket_kategori, a.status 
          FROM input_aspirasi ia
          LEFT JOIN siswa s ON ia.nis = s.nis
          JOIN kategori k ON ia.id_kategori = k.id_kategori
          JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan
          WHERE a.status = 'Selesai' AND (COALESCE(s.nama, '[Akun Dihapus]') LIKE ? OR ia.nis LIKE ? OR ia.pesan LIKE ?)
          ORDER BY ia.id_pelaporan DESC LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "sssii", $search_term, $search_term, $search_term, $limit, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { margin: 0; padding-top: 80px; } 
        
        .navbar-pro {
            position: fixed; top: 0; left: 0; width: 100%;
            background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px);
            padding: 15px 40px; display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); z-index: 1000; border-bottom: 1px solid #e2e8f0;
        }
        .navbar-brand { font-size: 1.4rem; font-weight: 800; color: #1e293b; display: flex; align-items: center; gap: 10px; }
        .nav-buttons { display: flex; gap: 15px; align-items: center; }
        
        .dashboard-layout {
            display: grid; grid-template-columns: 4fr 6fr; gap: 25px; padding: 25px 40px;
        }
        @media (max-width: 1000px) { .dashboard-layout { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <div class="navbar-pro">
        <div class="navbar-brand"><i class="fas fa-shield-alt" style="color:#2563eb;"></i> Portal Admin</div>
        <div class="nav-buttons">
            <a href="laporan_masuk.php" class="btn-nav" style="background:#f59e0b; color:white; box-shadow: 0 4px 10px rgba(245, 158, 11, 0.3);"><i class="fas fa-inbox"></i> Cek Laporan Masuk</a>
            <a href="data_siswa.php" class="btn-nav" style="background:#10b981; color:white; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);"><i class="fas fa-users"></i> Data Siswa</a>
            <a href="tambah_siswa.php" class="btn-nav" style="background:#f1f5f9; color:#2563eb;"><i class="fas fa-user-plus"></i> Tambah Siswa</a>
            <a href="../logout.php" class="btn-nav" style="background:#fee2e2; color:#ef4444;"><i class="fas fa-power-off"></i></a>
        </div>
    </div>

    <div class="dashboard-layout">
        
        <div>
            <?php include 'grafik.php'; ?>
        </div>

        <div class="glass-box">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
                <h3 style="margin:0; font-size:1.1rem; color:#1e293b;"><i class="fas fa-check-circle" style="color:#10b981;"></i> Riwayat Selesai</h3>
                
                <form method="GET" style="display:flex; gap:5px;">
                    <input type="text" name="cari" placeholder="Cari..." value="<?php echo htmlspecialchars($cari); ?>" style="padding:6px 10px; border-radius:6px; border:1px solid #cbd5e1; outline:none; font-size:0.85rem;">
                    <button type="submit" class="btn-nav" style="background:#2563eb; color:white; padding:6px 12px;"><i class="fas fa-search"></i></button>
                    <?php if($cari != ''): ?><a href="dashboard.php" class="btn-nav" style="background:#94a3b8; color:white; padding:6px 12px;"><i class="fas fa-times"></i></a><?php endif; ?>
                </form>
            </div>

            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th> 
                            <th>Pelapor</th>
                            <th>Laporan</th>
                            <th>Foto</th>
                            </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = $offset + 1;
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $tgl = !empty($row['tanggal']) ? date('d/m/y, H:i', strtotime($row['tanggal'])) : '-';
                                
                                $nama_tampil = !empty($row['nama']) ? htmlspecialchars($row['nama']) : "<span style='color:#ef4444; font-style:italic;'>[Akun Dihapus]</span>";

                                echo "<tr>";
                                echo "<td><span style='font-size:0.85rem; color:#64748b;'>".$no++."</span></td>";
                                echo "<td style='font-size:0.8rem; font-weight:600;'>".$tgl."</td>"; 
                                echo "<td><strong style='font-size:0.9rem;'>".$nama_tampil."</strong><br><span style='font-size:0.75rem; color:#64748b;'>".htmlspecialchars($row['ket_kategori'])."</span></td>";
                                echo "<td style='font-size:0.85rem;'>".substr(htmlspecialchars($row['pesan']), 0, 50)."...</td>"; 
                                echo "<td>" . (!empty($row['foto']) ? "<img src='../uploads/".htmlspecialchars($row['foto'])."' width='45' height='45' style='border-radius:6px; object-fit:cover;'>" : "<i style='font-size:0.8rem; color:#cbd5e1;'>Null</i>") . "</td>";

                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center; padding: 20px; color: #94a3b8; font-size:0.9rem;'>Belum ada laporan selesai.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php for($i=1; $i<=$total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>&cari=<?= urlencode($cari) ?>" class="page-link <?= ($page == $i) ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>