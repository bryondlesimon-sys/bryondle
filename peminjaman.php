<?php
session_start();

// cek autentikasi
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// koneksi db
$c = mysqli_connect('localhost', 'root', '', 'db_perpustakaan');
if (!$c) {
    die('Koneksi gagal: ' . mysqli_connect_error());
}

$message = '';

// preselect buku jika ada parameter pinjam
$preselect_book = 0;
if (isset($_GET['pinjam'])) {
    $preselect_book = (int)$_GET['pinjam'];
}

// hanya admin yang bisa akses
if (isset($_POST['save_transaction'])) {
    if ($_SESSION['role'] === 'admin') {
        $id_anggota = (int)$_POST['id_anggota'];
    } else {
        // untuk user, ambil id anggota berdasarkan username
        $user_result = mysqli_query($c, "SELECT id FROM anggota WHERE nama = '{$_SESSION['username']}' LIMIT 1");
        $user_data = mysqli_fetch_assoc($user_result);
        $id_anggota = $user_data ? (int)$user_data['id'] : 0;
    }
    $id_buku = (int)$_POST['id_buku'];
    $stok_info = mysqli_fetch_assoc(mysqli_query($c, "SELECT stok FROM books WHERE id = {$id_buku} LIMIT 1"));
    $stok = $stok_info ? (int)$stok_info['stok'] : 0;

    // validasi input
    if ($id_anggota <= 0 || $id_buku <= 0) {
        $message = 'Anggota dan buku harus dipilih.';
    } elseif ($stok <= 0) {
        $message = 'Stok buku tidak mencukupi.';
    } else {
        $tanggal_pinjam = date('Y-m-d H:i:s');
        $tanggal_kembali = date('Y-m-d H:i:s', strtotime('+7 days'));
        $result = mysqli_query($c, "INSERT INTO transaksi (id_anggota, id_buku, tanggal_pinjam, tanggal_kembali, status, denda) VALUES ({$id_anggota}, {$id_buku}, '{$tanggal_pinjam}', '{$tanggal_kembali}', 'dipinjam', 0)");
        if ($result && mysqli_affected_rows($c) > 0) {
            mysqli_query($c, "UPDATE books SET stok = stok - 1 WHERE id = {$id_buku} AND stok > 0");
            header('Location: peminjaman.php');
            exit();
        } else {
            $message = 'Gagal meminjam buku. Coba lagi.';
        }
    }
}

// proses pengembalian
if (isset($_GET['return_id'])) {
    $return_id = (int)$_GET['return_id'];
    $row = mysqli_fetch_assoc(mysqli_query($c, "SELECT * FROM transaksi WHERE id = {$return_id} LIMIT 1"));
    if ($row && $row['status'] === 'dipinjam') {
        // Check if user can return this transaction
        $user_data = mysqli_fetch_assoc(mysqli_query($c, "SELECT id FROM anggota WHERE nama = '{$_SESSION['username']}' LIMIT 1"));
        $can_return = ($_SESSION['role'] === 'admin') || ($row['id_anggota'] == ($user_data ? (int)$user_data['id'] : 0));
        if ($can_return) {
            $denda = 0;
            if (!empty($row['tanggal_kembali'])) {
                $today = new DateTime();
                $due = new DateTime($row['tanggal_kembali']);
                if ($today > $due) {
                    $seconds_late = $today->getTimestamp() - $due->getTimestamp();
                    $days_late = ceil($seconds_late / 86400);
                    $denda = $days_late * 5000;
                }
            }
            mysqli_query($c, "UPDATE transaksi SET status = 'dikembalikan', denda = {$denda} WHERE id = {$return_id}");
            mysqli_query($c, "UPDATE books SET stok = stok + 1 WHERE id = {$row['id_buku']}");
        }
    }
    header('Location: peminjaman.php');
    exit();
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($c, trim($_GET['search'])) : '';
$status = isset($_GET['status']) ? mysqli_real_escape_string($c, trim($_GET['status'])) : '';

// ambil data transaksi
$query = "SELECT t.*, a.nama AS nama_anggota, b.judul AS judul_buku, p.nama_penulis FROM transaksi t JOIN anggota a ON t.id_anggota = a.id JOIN books b ON t.id_buku = b.id LEFT JOIN penulis p ON b.id_penulis = p.id WHERE 1=1";
if ($_SESSION['role'] === 'user') {
    $query .= " AND a.nama = '{$_SESSION['username']}'";
}
if ($search !== '') {
    $query .= " AND (a.nama LIKE '%{$search}%' OR b.judul LIKE '%{$search}%')";
}
if ($status !== '') {
    $query .= " AND t.status = '{$status}'";
}
$query .= " ORDER BY t.tanggal_pinjam DESC";

// untuk filter dropdown 
$peminjaman = mysqli_query($c, $query);
$anggota_list = mysqli_query($c, "SELECT * FROM anggota ORDER BY nama ASC");
$buku_list = mysqli_query($c, "SELECT * FROM books ORDER BY judul ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - PUSTAKA SMEA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <h1>TRANSAKSI</h1>
            </div>
            <ul class="navbar-menu">
                <li><a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a></li>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <li><a href="books.php" class="nav-link"><i class="fas fa-book"></i> Buku</a></li>
                <li><a href="anggota.php" class="nav-link"><i class="fas fa-users"></i> Anggota</a></li>
                <?php endif; ?>
                <li><a href="peminjaman.php" class="nav-link active"><i class="fas fa-exchange-alt"></i> Transaksi</a></li>
                <li><a href="history.php" class="nav-link"><i class="fas fa-history"></i> History</a></li>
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
            <h2>Atur Transaksi Peminjaman</h2>
            <p>Tambah peminjaman baru, kembalikan buku, dan cari transaksi dengan mudah.</p>
        </div>
        <?php if ($message !== ''): ?>
            <div class="empty-state">
                <p><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>
        <div class="form-card">
            <h2>Tambah Transaksi Baru</h2>
            <form method="post" action="peminjaman.php">
                <div class="form-grid">
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                    <div class="form-group">
                        <label for="id_anggota">Anggota</label>
                        <select id="id_anggota" name="id_anggota" required>
                            <option value="0">Pilih anggota</option>
                            <?php while ($angg = mysqli_fetch_assoc($anggota_list)): ?>
                                <option value="<?php echo $angg['id']; ?>"><?php echo htmlspecialchars($angg['nama']); ?> - <?php echo htmlspecialchars($angg['kelas']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="id_buku">Buku</label>
                        <select id="id_buku" name="id_buku" required>
                            <option value="0">Pilih buku</option>
                            <?php while ($buku = mysqli_fetch_assoc($buku_list)): ?>
                                <option value="<?php echo $buku['id']; ?>" <?php echo $buku['id'] == $preselect_book ? 'selected' : ''; ?>><?php echo htmlspecialchars($buku['judul']); ?> (Stok: <?php echo $buku['stok']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="save_transaction" class="btn-primary">Buat Transaksi</button>
                </div>
            </form>
        </div>
        <div class="books-filter">
            <form method="GET" action="peminjaman.php">
                <div class="filter-group">
                    <div class="filter-field">
                        <label for="search">Cari Anggota atau Buku</label>
                        <input type="text" id="search" name="search" placeholder="Cari..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">Semua Status</option>
                            <option value="dipinjam" <?php echo $status === 'dipinjam' ? 'selected' : ''; ?>>Dipinjam</option>
                            <option value="dikembalikan" <?php echo $status === 'dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                            <option value="hilang" <?php echo $status === 'hilang' ? 'selected' : ''; ?>>Hilang</option>
                        </select>
                    </div>
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Filter</button>
                    <a href="peminjaman.php" class="btn-filter secondary"><i class="fas fa-times"></i> Reset</a>
                </div>
            </form>
        </div>
        <div class="peminjaman-section">
            <div class="section-header">
                <h2><i class="fas fa-list"></i> Semua Transaksi</h2>
            </div>
            <?php if (mysqli_num_rows($peminjaman) > 0): ?> 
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
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($peminjaman)): ?>
                            <tr>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                <td><?php echo htmlspecialchars($row['nama_anggota']); ?></td>
                                <?php endif; ?>
                                    <td><?php echo htmlspecialchars($row['judul_buku']); ?></td>
                                    <td><?php echo htmlspecialchars($row['nama_penulis'] ?? '-'); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['tanggal_kembali'])); ?></td>
                                    <td><span class="status-badge" style="background: <?php 
                                        if ($row['status'] === 'dikembalikan') echo '#d4edda';
                                        elseif ($row['status'] === 'dibatalkan') echo '#f8d7da';
                                        else echo '#fff3cd';
                                    ?>;"><?php echo ucfirst($row['status']); ?></span></td>
                                    <td><?php 
                                        $denda_display = $row['denda'];
                                        if ($row['status'] === 'dipinjam') { // hitung denda jika masih dipinjam dan sudah lewat tanggal kembali
                                            $today = new DateTime(); // tanggal hari ini
                                            if (!empty($row['tanggal_kembali'])) {
                                                $due = new DateTime($row['tanggal_kembali']); // tanggal kembali yang dijadwalkan
                                            } else {
                                                $due = new DateTime($row['tanggal_pinjam']); // jika tanggal kembali kosong, gunakan tanggal pinjam + 7 hari sebagai due date
                                                $due->modify('+7 days');
                                            }
                                            if ($today > $due) { // jika hari ini sudah lewat due date
                                                $seconds_late = $today->getTimestamp() - $due->getTimestamp(); // hitung selisih waktu dalam detik
                                                $days_late = ceil($seconds_late / 86400);
                                                $denda_display = $days_late * 5000;
                                            }
                                        }
                                        echo $denda_display > 0 ? 'Rp ' . number_format($denda_display, 0, ',', '.') : '-';
                                    ?></td>
                                    <td>
                                        <div class="action-links">
                                            <?php if ($row['status'] === 'dipinjam'): ?>
                                                <a href="peminjaman.php?return_id=<?php echo $row['id']; ?>" class="return" onclick="return confirm('Tandai sebagai dikembalikan?');"><i class="fas fa-undo"></i> Kembalikan</a>
                                                <a href="peminjaman.php?cancel_id=<?php echo $row['id']; ?>" class="cancel" onclick="return confirm('Batalkan peminjaman ini?');"><i class="fas fa-times"></i> Batal</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>Tidak ada transaksi.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        // dropdown user menu (profil gitu)
        document.querySelector('.user-btn')?.addEventListener('click', function(e) { //
            e.stopPropagation();
            this.nextElementSibling.classList.toggle('active');
        });
        document.addEventListener('click', function() {
            document.querySelectorAll('.dropdown-content.active').forEach(function(element) {
                element.classList.remove('active');
            });
        });
    </script>
</body>
</html>
