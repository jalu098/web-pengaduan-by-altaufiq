<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: ../index.php");
    exit();
}

include '../koneksi.php';

$id_pelaporan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_pelaporan <= 0) {
    echo "ID tidak valid!";
    exit();
}

$query_laporan = "SELECT Input_Aspirasi.*, Siswa.nama, Kategori.ket_kategori 
                  FROM Input_Aspirasi 
                  JOIN Siswa ON Input_Aspirasi.nis = Siswa.nis
                  JOIN Kategori ON Input_Aspirasi.id_kategori = Kategori.id_kategori
                  WHERE id_pelaporan = '$id_pelaporan'";

$result_laporan = mysqli_query($conn, $query_laporan);
$data = mysqli_fetch_assoc($result_laporan);

if (!$data) {
    echo "Data tidak ditemukan!";
    exit();
}

$query_tanggapan = "SELECT * FROM Aspirasi WHERE id_pelaporan = '$id_pelaporan'";
$result_tanggapan = mysqli_query($conn, $query_tanggapan);
$data_tanggapan = mysqli_fetch_assoc($result_tanggapan);

if (isset($_POST['simpan'])) {
    $status = $_POST['status'];
    $feedback = mysqli_real_escape_string($conn, $_POST['feedback']);
    $id_kategori = $data['id_kategori'];

    if ($data_tanggapan) {
        $query_update = "UPDATE Aspirasi 
                         SET status='$status', feedback='$feedback' 
                         WHERE id_pelaporan='$id_pelaporan'";
        mysqli_query($conn, $query_update);
    } else {
        $query_insert = "INSERT INTO Aspirasi (id_pelaporan, status, id_kategori, feedback) 
                         VALUES ('$id_pelaporan', '$status', '$id_kategori', '$feedback')";
        mysqli_query($conn, $query_insert);
    }

    // ========================================================
    // SWEETALERT2 UNTUK POP-UP BERHASIL
    // ========================================================
    echo "
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='utf-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1'>
        <title>Berhasil</title>
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <style>
            body { font-family: 'Poppins', sans-serif; background: #f8fafc; }
        </style>
    </head>
    <body>
        <script>
            Swal.fire({
                title: 'Berhasil!',
                text: 'Tanggapan untuk siswa berhasil disimpan.',
                icon: 'success',
                confirmButtonColor: '#2563eb', // Warna biru seragam dengan tombol web
                confirmButtonText: 'Kembali ke Daftar'
            }).then((result) => {
                // Arahkan ke laporan_masuk.php setelah pop-up di-close
                window.location='laporan_masuk.php';
            });
        </script>
    </body>
    </html>
    ";
    exit(); // Hentikan script di sini agar halaman lamanya tidak ikut di-load
    // ========================================================
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tanggapi Pengaduan - Admin</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            padding: 40px 20px; 
            display: flex; 
            justify-content: center; 
            align-items: flex-start; 
            min-height: 100vh; 
        }
        .tanggapan-wrapper { 
            width: 100%; 
            max-width: 900px;
            margin: 0 auto;
            display: flex; 
            flex-direction: column; 
            gap: 20px; 
        }
        .grid-layout {
            display: grid;
            grid-template-columns: 1fr 1fr; 
            gap: 20px;
        }
        @media (max-width: 768px) {
            .grid-layout { grid-template-columns: 1fr; } 
        }
    </style>
</head>
<body>

<div class="tanggapan-wrapper">

    <div class="glass-box" style="display: flex; justify-content: space-between; align-items: center; padding: 20px 25px;">
        <h2 style="margin: 0; color: #1e293b; font-size: 1.4rem;">
            <i class="fas fa-reply" style="color: #2563eb;"></i> Tanggapi Pengaduan
        </h2>
        <a href="laporan_masuk.php" class="btn-nav" style="background:#f1f5f9; color:#1e293b; border: 1px solid #cbd5e1;">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="grid-layout">
        
        <div style="display: flex; flex-direction: column; gap: 20px;">
            
            <div class="glass-box">
                <h3 style="margin-top: 0; border-bottom: 2px solid #f8fafc; padding-bottom: 10px; color: #3b82f6; font-size: 1.1rem;">
                    <i class="fas fa-info-circle"></i> Detail Laporan
                </h3>
                
                <div style="margin-bottom: 10px;">
                    <span style="font-size: 0.85rem; color: #64748b;">Nama Pelapor</span><br>
                    <strong style="color: #1e293b;"><?= htmlspecialchars($data['nama']) ?></strong>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                    <div>
                        <span style="font-size: 0.85rem; color: #64748b;">Kategori</span><br>
                        <strong><?= htmlspecialchars($data['ket_kategori']) ?></strong>
                    </div>
                    <div>
                        <span style="font-size: 0.85rem; color: #64748b;">Lokasi</span><br>
                        <strong><?= htmlspecialchars($data['lokasi']) ?></strong>
                    </div>
                </div>

                <div style="margin-bottom: 5px;">
                    <span style="font-size: 0.85rem; color: #64748b;">Isi Pesan:</span>
                </div>
                <div style="background:#f8fafc; padding:15px; border-radius:8px; border: 1px solid #e2e8f0; font-size: 0.95rem; color: #334155;">
                    <?= nl2br(htmlspecialchars($data['pesan'])) ?>
                </div>
            </div>

            <div class="glass-box">
                <h3 style="margin-top: 0; border-bottom: 2px solid #f8fafc; padding-bottom: 10px; color: #3b82f6; font-size: 1.1rem;">
                    <i class="fas fa-image"></i> Foto Bukti
                </h3>
                
                <?php if (!empty($data['foto'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($data['foto']) ?>" style="width: 100%; border-radius: 8px; border: 1px solid #cbd5e1; object-fit: cover;">
                <?php else: ?>
                    <div style="padding: 30px 20px; text-align: center; background: #f8fafc; border-radius: 8px; color: #94a3b8; border: 1px dashed #cbd5e1;">
                        <i class="fas fa-camera-slash" style="font-size: 2.5rem; margin-bottom: 10px;"></i><br>
                        Tidak ada lampiran foto.
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <div class="glass-box" style="height: fit-content;">
            <h3 style="margin-top: 0; border-bottom: 2px solid #f8fafc; padding-bottom: 10px; color: #10b981; font-size: 1.1rem;">
                <i class="fas fa-edit"></i> Form Tindakan
            </h3>
            
            <form method="POST">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; color: #1e293b;">Ubah Status</label>
                    <select name="status" class="form-control" style="width: 100%; padding: 12px;">
                        <option value="Menunggu" <?= (isset($data_tanggapan['status']) && $data_tanggapan['status']=='Menunggu')?'selected':'' ?>>🟡 Menunggu</option>
                        <option value="Proses" <?= (isset($data_tanggapan['status']) && $data_tanggapan['status']=='Proses')?'selected':'' ?>>🔵 Sedang Diproses</option>
                        <option value="Selesai" <?= (isset($data_tanggapan['status']) && $data_tanggapan['status']=='Selesai')?'selected':'' ?>>🟢 Selesai Ditangani</option>
                    </select>
                </div>

                <div style="margin-bottom: 25px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; color: #1e293b;">Pesan Balasan (Feedback)</label>
                    <textarea name="feedback" class="form-control" rows="10" style="width: 100%; resize: vertical; padding: 15px;" placeholder="Tuliskan tindakan atau balasan untuk siswa di sini..." required><?= isset($data_tanggapan['feedback']) ? htmlspecialchars($data_tanggapan['feedback']) : '' ?></textarea>
                </div>

                <button type="submit" name="simpan" class="btn" style="background:#2563eb; color:white; width: 100%; padding: 14px; font-size: 1rem;">
                    <i class="fas fa-paper-plane"></i> Simpan Tanggapan
                </button>
            </form>
        </div>

    </div>

</div>

</body>
</html>