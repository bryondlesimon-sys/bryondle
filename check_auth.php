<?php
// check_auth.php - File untuk cek autentikasi user

session_start();

// koneksi db
$c = mysqli_connect("localhost", "root", "", "db_perpustakaan");
if (!$c) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// cek if sudah or belum
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// cek valid 
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id = '$user_id'";
$result = mysqli_query($c, $query);

// jika tidak valid, logout
if (mysqli_num_rows($result) == 0) {
    // tidak valid, logout
    session_destroy();
    header("Location: index.php");
    exit();
}

// cek role
function check_role($required_role) {
    if ($_SESSION['role'] !== $required_role && $_SESSION['role'] !== 'admin') {
        die("Akses ditolak! Anda tidak memiliki izin untuk mengakses halaman ini.");
    }
}

?>
