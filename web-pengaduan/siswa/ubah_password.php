<?php
session_start();

// Cek apakah yang akses benar-benar siswa
if (!isset($_SESSION['siswa'])) {
    header("Location: ../index.php");
    exit();
}

include '../koneksi.php';
$nis = $_SESSION['siswa'];

// Siapkan variabel kosong untuk nampung script SweetAlert
$script_alert = "";

if (isset($_POST['ubah_password'])) {
    $pass_lama = $_POST['pass_lama'];
    $pass_baru = $_POST['pass_baru'];
    $konfirmasi = $_POST['konfirmasi'];

    $query = "SELECT password FROM siswa WHERE nis = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $nis);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    if (password_verify($pass_lama, $data['password'])) {
        
        if ($pass_baru === $konfirmasi) {
            
            $hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);

            $query_update = "UPDATE siswa SET password = ? WHERE nis = ?";
            $stmt_update = mysqli_prepare($conn, $query_update);
            mysqli_stmt_bind_param($stmt_update, "ss", $hash_baru, $nis);

            if (mysqli_stmt_execute($stmt_update)) {
                // Alert Sukses (Lalu dialihkan ke dashboard)
                $script_alert = "
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Password berhasil diubah! Silakan ingat password baru Anda.',
                        confirmButtonColor: '#3b82f6',
                        confirmButtonText: 'Kembali ke Dashboard'
                    }).then((result) => {
                        window.location='dashboard.php';
                    });
                ";
            } else {
                // Alert Error Sistem
                $script_alert = "
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: 'Terjadi kesalahan sistem, gagal mengubah password.',
                        confirmButtonColor: '#ef4444'
                    });
                ";
            }
            mysqli_stmt_close($stmt_update);
            
        } else {
            // Alert Konfirmasi Password Beda
            $script_alert = "
                Swal.fire({
                    icon: 'warning',
                    title: 'Tidak Cocok!',
                    text: 'Password baru dan konfirmasi tidak sama!',
                    confirmButtonColor: '#f59e0b'
                });
            ";
        }
    } else {
        // Alert Password Lama Salah
        $script_alert = "
            Swal.fire({
                icon: 'error',
                title: 'Salah!',
                text: 'Password lama yang Anda masukkan salah!',
                confirmButtonColor: '#ef4444'
            });
        ";
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password - Siswa</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="../assets/css/siswa.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .back-link-modern {
            display: inline-block;
            margin-top: 20px;
            color: #64748b;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.2s ease;
        }
        .back-link-modern:hover {
            color: #3b82f6;
        }
    </style>
</head>
<body>

<div style="display: flex; justify-content: center; align-items: center; min-height: 80vh; padding: 20px;">
    
    <div class="card-box" style="width: 100%; max-width: 450px; padding: 40px 30px;">
        <h2 style="text-align: center; margin-bottom: 5px; font-size: 1.5rem;">Ubah Password</h2>
        <p style="text-align: center; color: #64748b; margin-bottom: 30px; font-size: 0.9rem;">Pastikan akun Anda selalu aman</p>
        
        <form action="" method="POST">
            <div class="form-group">
                <label>Password Lama</label>
                <input type="password" name="pass_lama" class="form-control" placeholder="Masukkan password saat ini" required>
            </div>

            <div class="form-group">
                <label>Password Baru</label>
                <input type="password" name="pass_baru" class="form-control" placeholder="Buat password baru" required>
            </div>

            <div class="form-group">
                <label>Konfirmasi Password Baru</label>
                <input type="password" name="konfirmasi" class="form-control" placeholder="Ketik ulang password baru" required>
            </div>

            <button type="submit" name="ubah_password" class="btn-submit" style="margin-top: 20px;">Simpan Password Baru</button>
        </form>

        <div style="text-align: center;">
            <a href="dashboard.php" class="back-link-modern">&larr; Kembali ke halaman Siswa</a>
        </div>
    </div>

</div>

<?php if (!empty($script_alert)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?= $script_alert ?>
        });
    </script>
<?php endif; ?>

</body>
</html>