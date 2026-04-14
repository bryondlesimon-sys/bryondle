<?php
// konfigurasi db
define('DB_HOST', 'localhost'); 
define('DB_USER', 'root'); 
define('DB_PASS', '');
define('DB_NAME', 'db_perpustakaan'); 

// koneksi db
$c = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$c) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// set charset 
mysqli_set_charset($c, "utf8mb4");

// fungsi umum
function escape($string, $conn) { 
    return mysqli_real_escape_string($conn, $string);
}
// fungsi untuk cek role
function select_query($query, $conn) { 
    $result = mysqli_query($conn, $query);
    // cek error
    if (!$result) {
        die("Query Error: " . mysqli_error($conn));
    }
    return $result;
}

// fungsi untuk ambil 1 row
function get_row($query, $conn) { 
    $result = select_query($query, $conn); 
    return mysqli_fetch_assoc($result);
}

// fungsi untuk ambil banyak row
function get_all($query, $conn) { 
    $result = select_query($query, $conn); 
    $data = array(); 
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }
    return $data; 
}

// fungsi untuk cek role
function execute_query($query, $conn) {
    $result = mysqli_query($conn, $query);
    if (!$result) {
        die("Query Error: " . mysqli_error($conn));
    }
    return $result;
}

// fungsi untuk cek role
function format_rupiah($angka) { // format harga menjadi rupiah
    return "Rp " . number_format($angka, 0, ',', '.'); // format dengan titik sebagai pemisah ribuan
}

// fungsi untuk format tanggal
function format_tanggal($tanggal) {
    $bulan = array(
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    );
    
    $pecah = explode('-', $tanggal);
    return $pecah[2] . ' ' . $bulan[(int)$pecah[1]] . ' ' . $pecah[0];
}
?>
