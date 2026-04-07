<?php
session_start();
include 'koneksi.php';

if (isset($_POST['login'])) {
    $role = $_POST['role'];

    if ($role == 'admin') {
        $username = trim($_POST['username']);
        $password = $_POST['password']; 

        $query = "SELECT * FROM admin WHERE username = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $data = mysqli_fetch_assoc($result);
            
            if (password_verify($password, $data['password'])) {
                session_unset(); 
                session_regenerate_id(true); 
                
                $_SESSION['admin'] = $data['username'];
                header("Location: admin/dashboard.php");
                exit();
            } else {
                echo "<script>alert('Password Admin salah!'); window.location='index.php';</script>";
            }
        } else {
            echo "<script>alert('Username Admin tidak ditemukan!'); window.location='index.php';</script>";
        }
        mysqli_stmt_close($stmt);

    } else if ($role == 'siswa') {
        $nis = trim($_POST['nis']);
        $password = $_POST['password_siswa']; 

        $query = "SELECT * FROM siswa WHERE nis = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $nis);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $data = mysqli_fetch_assoc($result);
            
            if (password_verify($password, $data['password'])) {
                session_unset(); 
                session_regenerate_id(true); 
                
                $_SESSION['siswa'] = $data['nis'];
                $_SESSION['nama_siswa'] = $data['nama'];
                header("Location: siswa/dashboard.php");
                exit();
            } else {
                echo "<script>alert('Password Siswa salah!'); window.location='index.php';</script>";
            }
        } else {
            echo "<script>alert('NIS tidak ditemukan!'); window.location='index.php';</script>";
        }
        mysqli_stmt_close($stmt);
    }
}
?>