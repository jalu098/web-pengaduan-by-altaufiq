<?php
session_start();
if (!isset($_SESSION['admin'])) { header("Location: ../index.php"); exit(); }
include '../koneksi.php'; 

// ==========================================
// UNIVERSAL SEARCH & FILTER STATUS
// ==========================================
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$filter_status = isset($_GET['filter_status']) ? trim($_GET['filter_status']) : '';

// 1. Logika Filter Dropdown Status (Menunggu/Proses)
$where_clause = "(a.status IS NULL OR a.status = 'Menunggu' OR a.status = 'Proses')";
if ($filter_status != '') {
    if ($filter_status == 'Menunggu') {
        $where_clause = "(a.status IS NULL OR a.status = 'Menunggu')";
    } else {
        $where_clause = "a.status = 'Proses'";
    }
}

// 2. Query Universal Search (Nyari ke 7 kolom sekaligus)
$query = "SELECT ia.*, s.nama, k.ket_kategori, a.status 
          FROM input_aspirasi ia
          JOIN siswa s ON ia.nis = s.nis
          JOIN kategori k ON ia.id_kategori = k.id_kategori
          LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan
          WHERE $where_clause AND (
              s.nama LIKE ? OR 
              ia.nis LIKE ? OR 
              ia.pesan LIKE ? OR 
              k.ket_kategori LIKE ? OR 
              ia.lokasi LIKE ? OR 
              COALESCE(a.status, 'Menunggu') LIKE ? OR 
              ia.tanggal LIKE ?
          )
          ORDER BY ia.id_pelaporan DESC";

$stmt = mysqli_prepare($conn, $query);

// Menyiapkan 7 variabel pencarian untuk 7 tanda tanya (?) di query atas
$search_term = "%$cari%";
mysqli_stmt_bind_param($stmt, "sssssss", 
    $search_term, 
    $search_term, 
    $search_term, 
    $search_term, 
    $search_term, 
    $search_term, 
    $search_term
);

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Masuk</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { margin: 0; padding: 100px 40px 40px 40px; } 
        
        .navbar-pro {
            position: fixed; top: 0; left: 0; width: 100%;
            background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px);
            padding: 15px 40px; display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); z-index: 1000; border-bottom: 1px solid #e2e8f0;
        }
        .navbar-brand { font-size: 1.4rem; font-weight: 800; color: #1e293b; display: flex; align-items: center; gap: 10px; }
        .btn-nav { padding: 10px 18px; border-radius: 8px; font-weight: 600; font-size: 0.9rem; text-decoration: none; display: flex; align-items: center; gap: 8px; transition: 0.2s; border:none; cursor:pointer;}
        
        .glass-box { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border-radius: 16px; padding: 25px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); border: 1px solid rgba(255, 255, 255, 0.5); }
        table { width: 100%; border-collapse: collapse; } th, td { padding: 15px; border-bottom: 1px solid #e2e8f0; text-align: left;} th { background: #f8fafc; font-size: 0.85rem; color: #64748b; }
        
        /* Modifikasi untuk memperbesar input search universal */
        .search-input {
            padding:10px 15px; border-radius:8px; border:1px solid #cbd5e1; outline:none; font-size:0.95rem; width: 400px;
            transition: all 0.3s ease;
        }
        .search-input:focus { border-color: #2563eb; box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15); width: 450px; }
    </style>
</head>
<body>
    
    <div class="navbar-pro">
        <div class="navbar-brand"><i class="fas fa-inbox" style="color:#f59e0b;"></i> Antrean Laporan Masuk</div>
        <a href="dashboard.php" class="btn-nav" style="background:#f1f5f9; color:#1e293b;"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
    </div>

    <div class="glass-box">
        <form method="GET" style="display:flex; gap:10px; margin-bottom:20px; align-items:center; flex-wrap: wrap;">
            <input type="text" name="cari" class="search-input" placeholder="Cari nama, pesan, kategori, lokasi..." value="<?php echo htmlspecialchars($cari); ?>">
            
            <select name="filter_status" style="padding:10px 15px; border-radius:8px; border:1px solid #cbd5e1; outline:none; font-size:0.95rem;">
                <option value="">-- Semua Status --</option>
                <option value="Menunggu" <?php if($filter_status == 'Menunggu') echo 'selected'; ?>>🟡 Menunggu</option>
                <option value="Proses" <?php if($filter_status == 'Proses') echo 'selected'; ?>>🔵 Proses</option>
            </select>

            <button type="submit" class="btn-nav" style="background:#2563eb; color:white;"><i class="fas fa-search"></i> Cari Data</button>
            <?php if($cari != '' || $filter_status != ''): ?>
                <a href="laporan_masuk.php" class="btn-nav" style="background:#ef4444; color:white;"><i class="fas fa-times"></i> Reset</a>
            <?php endif; ?>
        </form>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th> 
                        <th>Pelapor</th>
                        <th>Kategori & Lokasi</th>
                        <th>Isi Laporan</th>
                        <th>Foto</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    if (mysqli_num_rows($result) > 0) {
                        while ($row = mysqli_fetch_assoc($result)) {
                            $tgl = !empty($row['tanggal']) ? date('d M Y, H:i', strtotime($row['tanggal'])) : '-';
                            $status_tampil = !empty($row['status']) ? $row['status'] : 'Menunggu';
                            
                            $badge = ($status_tampil == 'Menunggu') ? "background:#fef3c7; color:#d97706;" : "background:#dbeafe; color:#2563eb;";

                            echo "<tr>";
                            echo "<td>".$no++."</td>";
                            echo "<td style='font-size:0.85rem;'>".$tgl."</td>"; 
                            echo "<td><strong>".htmlspecialchars($row['nama'])."</strong><br><span style='font-size:0.8rem; color:#64748b;'>NIS: ".htmlspecialchars($row['nis'])."</span></td>";
                            echo "<td>".htmlspecialchars($row['ket_kategori'])."<br><span style='font-size:0.8rem; color:#64748b;'>Lok: ".htmlspecialchars($row['lokasi'])."</span></td>";
                            echo "<td style='font-size:0.9rem;'>".nl2br(htmlspecialchars($row['pesan']))."</td>"; 
                            echo "<td>" . (!empty($row['foto']) ? "<img src='../uploads/".htmlspecialchars($row['foto'])."' width='60' height='60' style='border-radius:8px; object-fit:cover;'>" : "<span style='color:#cbd5e1; font-size:0.85rem;'>Null</span>") . "</td>";
                            echo "<td><span style='".$badge." padding:6px 12px; border-radius:20px; font-weight:bold; font-size:0.85rem;'>".$status_tampil."</span></td>";
                            echo "<td><a href='proses_tanggapan.php?id=".$row['id_pelaporan']."' class='btn-nav' style='background:#2563eb; color:white; padding:8px 15px; font-size:0.85rem;'>Tanggapi</a></td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='8' style='text-align:center; padding: 40px; color: #94a3b8; font-size:1rem;'>Tidak ada data laporan yang sesuai.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>