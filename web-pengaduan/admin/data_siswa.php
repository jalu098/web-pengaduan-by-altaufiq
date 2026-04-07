<?php
session_start();
if (!isset($_SESSION['admin'])) { header("Location: ../index.php"); exit(); }
include '../koneksi.php'; 

// ==========================================
// 1. PROSES HAPUS DENGAN SWEETALERT2
// ==========================================
if (isset($_GET['hapus'])) {
    $nis_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=0");
    
    $query_hapus = "DELETE FROM siswa WHERE nis = ?";
    $stmt_hapus = mysqli_prepare($conn, $query_hapus);
    mysqli_stmt_bind_param($stmt_hapus, "s", $nis_hapus);
    
    if (mysqli_stmt_execute($stmt_hapus)) {
        mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1");
        echo "
        <!DOCTYPE html>
        <html lang='id'>
        <head>
            <meta charset='utf-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1'>
            <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <style>body { font-family: 'Poppins', sans-serif; background: #f8fafc; }</style>
        </head>
        <body>
            <script>
                Swal.fire({
                    title: 'Dihapus!',
                    text: 'Akun siswa berhasil dihapus! Laporan mereka tetap tersimpan di sistem.',
                    icon: 'success',
                    confirmButtonColor: '#2563eb',
                    confirmButtonText: 'Oke'
                }).then((result) => {
                    window.location='data_siswa.php';
                });
            </script>
        </body>
        </html>
        ";
        exit();
    } else {
        mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1");
        echo "
        <!DOCTYPE html>
        <html lang='id'>
        <head>
            <meta charset='utf-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1'>
            <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <style>body { font-family: 'Poppins', sans-serif; background: #f8fafc; }</style>
        </head>
        <body>
            <script>
                Swal.fire({
                    title: 'Gagal!',
                    text: 'Terjadi kesalahan, gagal menghapus akun.',
                    icon: 'error',
                    confirmButtonColor: '#ef4444',
                    confirmButtonText: 'Kembali'
                }).then((result) => {
                    window.location='data_siswa.php';
                });
            </script>
        </body>
        </html>
        ";
        exit();
    }
    mysqli_stmt_close($stmt_hapus);
}

// ==========================================
// 2. LOGIKA PENCARIAN & PAGINATION
// ==========================================
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$query_count = "SELECT COUNT(*) AS total FROM siswa WHERE nis LIKE ? OR nama LIKE ?";
$stmt_count = mysqli_prepare($conn, $query_count);
$search_term = "%$cari%";
mysqli_stmt_bind_param($stmt_count, "ss", $search_term, $search_term);
mysqli_stmt_execute($stmt_count);
$total_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_count))['total'];
$total_pages = ceil($total_data / $limit);

$query_siswa = "SELECT * FROM siswa WHERE nis LIKE ? OR nama LIKE ? ORDER BY nama ASC LIMIT ? OFFSET ?";
$stmt_siswa = mysqli_prepare($conn, $query_siswa);
mysqli_stmt_bind_param($stmt_siswa, "ssii", $search_term, $search_term, $limit, $offset);
mysqli_stmt_execute($stmt_siswa);
$result_siswa = mysqli_stmt_get_result($stmt_siswa);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Akun Siswa</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { margin: 0; padding-top: 100px; }
        .navbar-pro {
            position: fixed; top: 0; left: 0; width: 100%;
            background: #ffffff;
            padding: 15px 40px; display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05); z-index: 1000; border-bottom: 1px solid #e2e8f0;
        }
        .btn-nav { padding: 10px 18px; border-radius: 6px; font-weight: 600; font-size: 0.9rem; text-decoration: none; display: flex; align-items: center; gap: 8px; transition: 0.2s; border:none; cursor:pointer;}
    </style>
</head>
<body>

    <div class="navbar-pro">
        <div style="font-size: 1.4rem; font-weight: 800; color: #1e293b;"><i class="fas fa-users" style="color:#2563eb;"></i> Data Akun Siswa</div>
        <div style="display:flex; gap:10px;">
            <a href="tambah_siswa.php" class="btn-nav" style="background:#2563eb; color:white;"><i class="fas fa-user-plus"></i> Tambah Siswa</a>
            <a href="dashboard.php" class="btn-nav" style="background:#f1f5f9; color:#1e293b;"><i class="fas fa-arrow-left"></i> Dashboard</a>
        </div>
    </div>

    <div style="padding: 0 40px;">
        <div class="glass-box">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h3 style="margin:0;">Daftar Akun Terdaftar (Total: <?= $total_data ?>)</h3>
                
                <form method="GET" style="display:flex; gap:10px;">
                    <input type="text" name="cari" placeholder="Cari NIS atau Nama..." value="<?= htmlspecialchars($cari) ?>" style="padding:10px; border-radius:8px; border:1px solid #cbd5e1; width:250px; outline:none;">
                    <button type="submit" class="btn-nav" style="background:#2563eb; color:white;"><i class="fas fa-search"></i></button>
                </form>
            </div>

            <table style="width: 100%; table-layout: fixed;">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 20%;">NIS</th>
                        <th style="width: 55%;">Nama Lengkap</th>
                        <th style="width: 20%; text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = $offset + 1;
                    if(mysqli_num_rows($result_siswa) > 0):
                        while($s = mysqli_fetch_assoc($result_siswa)): 
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($s['nis']) ?></strong></td>
                            <td style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($s['nama']) ?></td>
                            <td style="text-align:center;">
                                <div style="display: flex; justify-content: center;">
                                    <button onclick="konfirmasiHapus('<?= $s['nis'] ?>')" class="btn-nav" style="background:#fee2e2; color:#ef4444; font-size:0.8rem; padding:8px 15px;">
                                        <i class="fas fa-trash"></i> Hapus Akun
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="4" style="text-align:center; padding:30px; color:#94a3b8;">Tidak ada data siswa ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if($total_pages > 1): ?>
            <div class="pagination" style="margin-top:20px; display:flex; justify-content:center; gap:5px;">
                <?php for($i=1; $i<=$total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>&cari=<?= urlencode($cari) ?>" class="page-link <?= ($page == $i) ? 'active' : '' ?>" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; text-decoration:none; color:#1e293b;"><?= $i ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function konfirmasiHapus(nis) {
            Swal.fire({
                title: 'Yakin hapus akun ini?',
                text: "Laporan dari siswa ini tidak akan terhapus, tapi namanya akan berubah menjadi [Akun Dihapus].",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444', 
                cancelButtonColor: '#64748b', 
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'data_siswa.php?hapus=' + nis;
                }
            })
        }
    </script>

</body>
</html>