<?php
session_start();

// cek autentikasi
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

//  koneksi db
$c = mysqli_connect('localhost', 'root', '', 'db_perpustakaan');
if (!$c) {
    die('Koneksi gagal: ' . mysqli_connect_error());
}

$user_id = $_SESSION['user_id'];

// query transaksi user
$query = "SELECT 
            t.id as id_transaksi,
            b.judul as judul_buku,
            p.nama_penulis,
            t.tanggal_pinjam,
            t.tanggal_kembali,
            t.status,
            t.denda
        FROM transaksi t
        JOIN books b ON t.id_buku = b.id
        LEFT JOIN penulis p ON b.id_penulis = p.id
        WHERE t.id_anggota = (SELECT id FROM anggota WHERE nama = (SELECT username FROM users WHERE id = {$user_id}) LIMIT 1)
        ORDER BY t.tanggal_pinjam DESC";

$history = mysqli_query($c, $query);

// if admin --> query semua transaksi
if ($_SESSION['role'] === 'admin') {
    $query = "SELECT 
                t.id as id_transaksi,
                a.nama as nama_anggota,
                b.judul as judul_buku,
                p.nama_penulis,
                t.tanggal_pinjam,
                t.tanggal_kembali,
                t.status,
                t.denda
            FROM transaksi t
            JOIN anggota a ON t.id_anggota = a.id
            JOIN books b ON t.id_buku = b.id
            LEFT JOIN penulis p ON b.id_penulis = p.id
            ORDER BY t.tanggal_pinjam DESC";
    $history = mysqli_query($c, $query);
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History - Pustaka SMEA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <h1>HISTORY TRANSAKSI</h1>
            </div>
            <ul class="navbar-menu">
                <li><a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a></li>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <li><a href="books.php" class="nav-link"><i class="fas fa-book"></i> Buku</a></li>
                <li><a href="anggota.php" class="nav-link"><i class="fas fa-users"></i> Anggota</a></li>
                <?php endif; ?>
                <li><a href="peminjaman.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Transaksi</a></li>
                <li><a href="history.php" class="nav-link active"><i class="fas fa-history"></i> History</a></li>
            </ul>
            <div class="navbar-end">
                <div class="user-dropdown">
                    <button class="user-btn">
                        <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </button>
                    <div class="dropdown-content">
                        <p class="role-info"><strong>Role:</strong> <?php echo ucfirst($_SESSION['role']); ?></p>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="welcome-section">
            <h2><i class="fas fa-history"></i> Riwayat Transaksi</h2>
            <p>Lihat semua transaksi peminjaman dan pengembalian.</p>
        </div>
        
        <div class="peminjaman-section">
            <div class="section-header">
                <h2><i class="fas fa-list"></i> Daftar Transaksi</h2>
            </div>
            
            <?php if (mysqli_num_rows($history) > 0): ?>
            <div class="table-responsive">
                <table class="peminjaman-table">
                    <thead>
                        <tr>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <th>Anggota</th>
                            <?php endif; ?>
                            <th>Buku</th>
                            <th>Penulis</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                            <th>Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($history)): ?>
                        <tr>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <td><?php echo htmlspecialchars($row['nama_anggota']); ?></td>
                            <?php endif; ?>
                            <td><?php echo htmlspecialchars($row['judul_buku']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_penulis'] ?? '-'); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                            <td><?php echo $row['tanggal_kembali'] ? date('d/m/Y', strtotime($row['tanggal_kembali'])) : '-'; ?></td>
                            <td><span class="status-badge" style="background: <?php 
                                if ($row['status'] === 'dikembalikan') echo '#d4edda';
                                elseif ($row['status'] === 'dibatalkan') echo '#f8d7da';
                                else echo '#fff3cd';
                            ?>;"><?php echo ucfirst($row['status']); ?></span></td>
                            <td><?php 
                                $denda_display = $row['denda'];
                                if ($row['status'] === 'dipinjam') {
                                    $today = new DateTime();
                                    if (!empty($row['tanggal_kembali'])) {
                                        $due = new DateTime($row['tanggal_kembali']);
                                    } else {
                                        $due = new DateTime($row['tanggal_pinjam']);
                                        $due->modify('+7 days');
                                    }
                                    if ($today > $due) {
                                        $seconds_late = $today->getTimestamp() - $due->getTimestamp();
                                        $days_late = ceil($seconds_late / 86400);
                                        $denda_display = $days_late * 5000;
                                    }
                                }
                                echo 'Rp ' . number_format($denda_display, 0, ',', '.');
                            ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <p>Belum ada riwayat transaksi.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        // toggle dropdown menu
        document.querySelector('.user-btn')?.addEventListener('click', function(e) {
            e.stopPropagation();
            this.nextElementSibling.classList.toggle('active');
        });

        document.addEventListener('click', function() {
            document.querySelectorAll('.dropdown-content.active').forEach(d => d.classList.remove('active'));
        });
    </script>
</body>
</html>