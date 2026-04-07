<?php
session_start();
if (isset($_SESSION['admin'])) { header("Location: admin/dashboard.php"); exit(); }
if (isset($_SESSION['siswa'])) { header("Location: siswa/dashboard.php"); exit(); }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Pengaduan Siswa</title>
    <link rel="stylesheet" href="assets/css/main.css">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <div class="hero-section">
        <h1 class="hero-title">Layanan Aspirasi Siswa</h1>
        <p class="hero-subtitle">Sampaikan aspirasi, kritik, dan saran Anda demi sekolah yang lebih baik. Silakan masuk untuk melanjutkan.</p>
        
        <div class="action-cards">
            <button class="btn-huge" onclick="openModal('modalSiswa')">
                <i class="fas fa-user-graduate" style="font-size: 2.5rem; margin-bottom: 5px;"></i>
                Login Siswa
            </button>

            <button class="btn-huge" onclick="openModal('modalAdmin')">
                <i class="fas fa-shield-alt" style="font-size: 2.5rem; margin-bottom: 5px;"></i>
                Login Admin
            </button>
        </div>
    </div>

    <div id="modalSiswa" class="modal-overlay" onclick="closeModalOutside(event, 'modalSiswa')">
        <div class="modal-box">
            <span class="close-btn" onclick="closeModal('modalSiswa')">&times;</span>
            <h2 class="modal-title">Halo, Siswa!</h2>
            <p class="modal-desc">Masukkan NIS dan password Anda</p>
            
            <form action="proses_login.php" method="POST">
                <input type="hidden" name="role" value="siswa">
                
                <div class="input-group">
                    <label>NIS (Nomor Induk Siswa)</label>
                    <input type="text" name="nis" placeholder="Contoh: 1001" required>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password_siswa" placeholder="Masukkan password" required>
                </div>
                <button type="submit" name="login" class="btn-submit">Masuk Sekarang</button>
            </form>
        </div>
    </div>

    <div id="modalAdmin" class="modal-overlay" onclick="closeModalOutside(event, 'modalAdmin')">
        <div class="modal-box">
            <span class="close-btn" onclick="closeModal('modalAdmin')">&times;</span>
            <h2 class="modal-title">Login Admin</h2>
            <p class="modal-desc">Masuk untuk mengelola aspirasi siswa</p>
            
            <form action="proses_login.php" method="POST">
                <input type="hidden" name="role" value="admin">
                
                <div class="input-group">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Masukkan username admin" required>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>
                <button type="submit" name="login" class="btn-submit">Masuk Sekarang</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function closeModalOutside(event, modalId) {
            if (event.target.id === modalId) {
                closeModal(modalId);
            }
        }
    </script>

</body>
</html>