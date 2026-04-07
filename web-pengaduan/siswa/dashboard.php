<?php
session_start();
// Cek apakah yang akses benar-benar siswa
if (!isset($_SESSION['siswa'])) {
    header("Location: ../index.php");
    exit();
}

// Panggil file koneksi
include '../koneksi.php'; 
$nis = $_SESSION['siswa']; 

// Variabel penampung script SweetAlert
$script_alert = "";

// ==========================================
// 1. PROSES HAPUS (TARIK) LAPORAN
// ==========================================
if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];

    $cek_query = "SELECT ia.foto, a.status 
                  FROM input_aspirasi ia 
                  LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan 
                  WHERE ia.id_pelaporan = ? AND ia.nis = ?";
    $stmt_cek = mysqli_prepare($conn, $cek_query);
    mysqli_stmt_bind_param($stmt_cek, "is", $id_hapus, $nis);
    mysqli_stmt_execute($stmt_cek);
    $result_cek = mysqli_stmt_get_result($stmt_cek);

    if (mysqli_num_rows($result_cek) > 0) {
        $data_hapus = mysqli_fetch_assoc($result_cek);
        $status_laporan = !empty($data_hapus['status']) ? $data_hapus['status'] : 'Menunggu';

        if ($status_laporan == 'Menunggu') {
            if (!empty($data_hapus['foto'])) {
                $path_foto = "../uploads/" . $data_hapus['foto'];
                if (file_exists($path_foto)) {
                    unlink($path_foto); 
                }
            }

            $query_hapus = "DELETE FROM input_aspirasi WHERE id_pelaporan = ?";
            $stmt_hapus = mysqli_prepare($conn, $query_hapus);
            mysqli_stmt_bind_param($stmt_hapus, "i", $id_hapus);
            
            if (mysqli_stmt_execute($stmt_hapus)) {
                $script_alert = "Swal.fire({icon: 'success', title: 'Ditarik!', text: 'Laporan berhasil dibatalkan dan dihapus.', confirmButtonColor: '#2563eb'}).then(() => { window.location='dashboard.php'; });";
            } else {
                $script_alert = "Swal.fire({icon: 'error', title: 'Gagal!', text: 'Sistem gagal menghapus laporan.', confirmButtonColor: '#ef4444'}).then(() => { window.location='dashboard.php'; });";
            }
            mysqli_stmt_close($stmt_hapus);
        } else {
            $script_alert = "Swal.fire({icon: 'warning', title: 'Ditolak!', text: 'Laporan tidak bisa ditarik karena sudah Diproses / Selesai.', confirmButtonColor: '#f59e0b'}).then(() => { window.location='dashboard.php'; });";
        }
    } else {
        $script_alert = "Swal.fire({icon: 'error', title: 'Oops!', text: 'Data tidak ditemukan atau Anda tidak berhak menghapus laporan ini.', confirmButtonColor: '#ef4444'}).then(() => { window.location='dashboard.php'; });";
    }
    mysqli_stmt_close($stmt_cek);
}

// ==========================================
// 2. PROSES KIRIM LAPORAN BARU
// ==========================================
if (isset($_POST['kirim'])) {
    $id_kategori = (int) $_POST['id_kategori']; 
    $lokasi = trim($_POST['lokasi']);
    $pesan = trim($_POST['pesan']);
    
    if (empty($id_kategori) || empty($lokasi) || empty($pesan)) {
        $script_alert = "Swal.fire({icon: 'warning', title: 'Form Tidak Lengkap', text: 'Pastikan Kategori, Lokasi, dan Pesan sudah diisi!', confirmButtonColor: '#f59e0b'});";
    } else {
        $nama_baru = NULL; 
        $upload_ok = true; 

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== 4) {
            if ($_FILES['foto']['error'] === 0) {
                $nama_file = $_FILES['foto']['name'];
                $ukuran_file = $_FILES['foto']['size'];
                $tmp_name = $_FILES['foto']['tmp_name'];

                $ekstensi_diperbolehkan = array('jpg', 'jpeg', 'png');
                $ekstensi = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

                if (in_array($ekstensi, $ekstensi_diperbolehkan)) {
                    if ($ukuran_file <= 2097152) { 
                        $nama_baru = uniqid() . '.' . $ekstensi;
                        $folder = "../uploads/" . $nama_baru; 

                        if (!move_uploaded_file($tmp_name, $folder)) {
                            $script_alert = "Swal.fire({icon: 'error', title: 'Gagal Upload', text: 'Gagal memindahkan file foto ke server.', confirmButtonColor: '#ef4444'});";
                            $upload_ok = false;
                        }
                    } else {
                        $script_alert = "Swal.fire({icon: 'warning', title: 'File Kebesaran', text: 'Ukuran foto terlalu besar! Maksimal 2MB.', confirmButtonColor: '#f59e0b'});";
                        $upload_ok = false; 
                    }
                } else {
                    $script_alert = "Swal.fire({icon: 'warning', title: 'Format Salah', text: 'Hanya diperbolehkan upload file JPG, JPEG, atau PNG.', confirmButtonColor: '#f59e0b'});";
                    $upload_ok = false;
                }
            } else {
                $script_alert = "Swal.fire({icon: 'error', title: 'Error Upload', text: 'Terjadi kesalahan saat upload file.', confirmButtonColor: '#ef4444'});";
                $upload_ok = false;
            }
        }

        if ($upload_ok) {
            date_default_timezone_set('Asia/Jakarta');
            $tanggal_sekarang = date('Y-m-d H:i:s'); 

            $query = "INSERT INTO input_aspirasi (nis, id_kategori, tanggal, lokasi, pesan, foto) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "sissss", $nis, $id_kategori, $tanggal_sekarang, $lokasi, $pesan, $nama_baru);
            
            if (mysqli_stmt_execute($stmt)) {
                $script_alert = "Swal.fire({icon: 'success', title: 'Terkirim!', text: 'Aspirasi Anda berhasil dikirim ke sekolah.', confirmButtonColor: '#2563eb'}).then(() => { window.location='dashboard.php'; });";
            } else {
                $script_alert = "Swal.fire({icon: 'error', title: 'Gagal!', text: 'Terjadi kesalahan sistem, gagal mengirim laporan.', confirmButtonColor: '#ef4444'});";
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/siswa.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    
    <div class="top-bar">
        <h2>Halo, <?php echo htmlspecialchars($_SESSION['nama_siswa']); ?> 👋 <span style="font-size:0.9rem; color:#64748b; font-weight:normal;">(NIS: <?php echo htmlspecialchars($nis); ?>)</span></h2>
        <div class="action-links">
            <a href="ubah_password.php" class="btn-outline">Ubah Password</a> 
            <button onclick="konfirmasiLogout()" class="btn-danger" style="cursor:pointer; font-family:inherit;">Logout</button> 
        </div>
    </div>

    <div class="dashboard-grid">
        
        <div class="card-box">
            <h3>Kirim Laporan Baru</h3>
            <form action="" method="POST" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label>Kategori Laporan</label>
                    <select name="id_kategori" class="form-control" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php
                        $kategori_query = mysqli_query($conn, "SELECT * FROM kategori");
                        while ($k = mysqli_fetch_assoc($kategori_query)) {
                            echo "<option value='".$k['id_kategori']."'>".htmlspecialchars($k['ket_kategori'])."</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Lokasi Kejadian</label>
                    <input type="text" name="lokasi" class="form-control" placeholder="Contoh: Kantin, Kelas 12 RPL, dsb." required>
                </div>

                <div class="form-group">
                    <label>Isi Pesan / Detail Laporan</label>
                    <textarea name="pesan" class="form-control" placeholder="Ceritakan sedetail mungkin..." required></textarea>
                </div>

                <div class="form-group">
                    <label>Lampiran Foto Bukti (Opsional, Maks 2MB)</label>
                    <input type="file" name="foto" class="form-control" style="background:white; padding:9px;" accept="image/png, image/jpeg, image/jpg">
                </div>

                <button type="submit" name="kirim" class="btn-submit">Kirim Laporan Sekarang</button>
            </form>
        </div>

        <div class="card-box">
            <h3>Riwayat Laporan Anda</h3>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Laporan</th>
                            <th>Foto</th>
                            <th>Status</th>
                            <th>Balasan Admin</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query_riwayat = "SELECT ia.*, k.ket_kategori, a.status, a.feedback 
                                          FROM input_aspirasi ia 
                                          JOIN kategori k ON ia.id_kategori = k.id_kategori 
                                          LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan 
                                          WHERE ia.nis = ? 
                                          ORDER BY ia.id_pelaporan DESC";
                        
                        $stmt_riwayat = mysqli_prepare($conn, $query_riwayat);
                        mysqli_stmt_bind_param($stmt_riwayat, "s", $nis);
                        mysqli_stmt_execute($stmt_riwayat);
                        $result_riwayat = mysqli_stmt_get_result($stmt_riwayat);
                        
                        $no = 1;

                        if (mysqli_num_rows($result_riwayat) > 0) {
                            while ($row = mysqli_fetch_assoc($result_riwayat)) {
                                $status = !empty($row['status']) ? $row['status'] : 'Menunggu';
                                $feedback = !empty($row['feedback']) ? $row['feedback'] : '<span style="color:#94a3b8; font-style:italic;">Belum ada balasan</span>';
                                $tanggal = !empty($row['tanggal']) ? date('d M Y', strtotime($row['tanggal'])) : '-';
                                
                                $class_status = '';
                                if ($status == 'Menunggu') $class_status = 'status-menunggu';
                                else if ($status == 'Proses') $class_status = 'status-proses';
                                else if ($status == 'Selesai') $class_status = 'status-selesai';

                                echo "<tr>";
                                echo "<td>".$no++."</td>";
                                echo "<td><strong style='font-size:0.85rem;'>".$tanggal."</strong></td>";
                                
                                echo "<td>
                                        <div style='font-size:0.8rem; color:#64748b; margin-bottom:4px;'>".htmlspecialchars($row['ket_kategori'])." • ".htmlspecialchars($row['lokasi'])."</div>
                                        <div>".nl2br(htmlspecialchars($row['pesan']))."</div>
                                      </td>";
                                
                                if (!empty($row['foto'])) {
                                    echo "<td><img src='../uploads/".htmlspecialchars($row['foto'])."' width='60' height='60' class='foto-bukti' alt='Bukti'></td>";
                                } else {
                                    echo "<td><span style='color:#cbd5e1; font-size:0.8rem;'>Tidak ada</span></td>";
                                }

                                echo "<td><span class='badge $class_status'>".htmlspecialchars($status)."</span></td>";
                                
                                $tampil_feedback = ($feedback === '<span style="color:#94a3b8; font-style:italic;">Belum ada balasan</span>') ? $feedback : nl2br(htmlspecialchars($feedback));
                                echo "<td>".$tampil_feedback."</td>";

                                echo "<td>";
                                if ($status == 'Menunggu') {
                                    // Tombol batal diubah manggil fungsi JS
                                    echo "<button type='button' class='btn-hapus' style='border:none; cursor:pointer; font-family:inherit;' onclick='konfirmasiBatal(".$row['id_pelaporan'].")'>Batal</button>";
                                } else {
                                    echo "<span class='btn-disabled' title='Laporan sudah diproses'>Batal</span>";
                                }
                                echo "</td>";

                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' style='text-align:center; padding:30px; color:#94a3b8;'>Belum ada riwayat laporan yang Anda kirim.</td></tr>";
                        }
                        
                        mysqli_stmt_close($stmt_riwayat);
                        ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <script>
        // Trigger alert PHP
        <?php if (!empty($script_alert)): ?>
            document.addEventListener('DOMContentLoaded', function() {
                <?= $script_alert ?>
            });
        <?php endif; ?>

        // Fungsi konfirmasi logout
        function konfirmasiLogout() {
            Swal.fire({
                title: 'Keluar Akun?',
                text: "Anda akan keluar dari sesi siswa saat ini.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Keluar',
                cancelButtonText: 'Kembali'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '../logout.php';
                }
            })
        }

        // Fungsi konfirmasi tarik laporan (Batal)
        function konfirmasiBatal(id) {
            Swal.fire({
                title: 'Tarik Laporan?',
                text: "Laporan yang belum diproses ini akan dibatalkan dan dihapus secara permanen.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Tarik Laporan!',
                cancelButtonText: 'Biarkan Saja'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'dashboard.php?hapus=' + id;
                }
            })
        }
    </script>

</body>
</html>