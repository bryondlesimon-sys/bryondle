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

// query statistik
$total_buku = mysqli_fetch_assoc(mysqli_query($c, 'SELECT COUNT(*) as count FROM books'))['count'];
$total_anggota = mysqli_fetch_assoc(mysqli_query($c, 'SELECT COUNT(*) as count FROM anggota'))['count'];
$total_transaksi = mysqli_fetch_assoc(mysqli_query($c, "SELECT COUNT(*) as count FROM transaksi"))['count'];
$total_dipinjam = mysqli_fetch_assoc(mysqli_query($c, "SELECT COUNT(*) as count FROM transaksi WHERE status = 'dipinjam'"))['count'];

$recent_books = mysqli_query($c, "SELECT b.judul, p.nama_penulis, k.nama_kategori, b.stok FROM books b LEFT JOIN penulis p ON b.id_penulis = p.id LEFT JOIN kategori k ON b.id_kategori = k.id ORDER BY b.id DESC LIMIT 4");
$recent_transaksi = mysqli_query($c, "SELECT t.id, a.nama as nama_anggota, b.judul as judul_buku, t.tanggal_pinjam, t.tanggal_kembali, t.status FROM transaksi t JOIN anggota a ON t.id_anggota = a.id JOIN books b ON t.id_buku = b.id ORDER BY t.tanggal_pinjam DESC LIMIT 5");

// untuk user, query semua buku
if ($_SESSION['role'] === 'user') {
    $search = isset($_GET['search']) ? mysqli_real_escape_string($c, trim($_GET['search'])) : ''; 
    $query = "SELECT b.*, p.nama_penulis FROM books b LEFT JOIN penulis p ON b.id_penulis = p.id WHERE 1=1"; 
    if ($search !== '') { 
        $query .= " AND (b.judul LIKE '%{$search}%' OR p.nama_penulis LIKE '%{$search}%')"; 
    }
    $query .= " ORDER BY b.judul ASC";
    $books = mysqli_query($c, $query);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - PUSTAKA SMEA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <h1>PUSTAKA SMEA</h1>
            </div>
            <ul class="navbar-menu">
                <li><a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Dashboard</a></li>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <li><a href="books.php" class="nav-link"><i class="fas fa-book"></i> Buku</a></li>
                <li><a href="anggota.php" class="nav-link"><i class="fas fa-users"></i> Anggota</a></li>
                <?php endif; ?>
                <li><a href="peminjaman.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Transaksi</a></li>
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
            <h2>Selamat Datang, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <p>Kelola koleksi buku, anggota, dan transaksi perpustakaan secara sederhana.</p>
            <?php else: ?>
            <p>Jelajahi koleksi buku perpustakaan dan pinjam buku favorit Anda.</p>
            <?php endif; ?>
        </div>

        <?php if ($_SESSION['role'] === 'admin'): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"></div>
                <div class="stat-content">
                    <h3>Total Buku</h3>
                    <p class="stat-number"><?php echo $total_buku; ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"></div>
                <div class="stat-content">
                    <h3>Total Anggota</h3>
                    <p class="stat-number"><?php echo $total_anggota; ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"></div>
                <div class="stat-content">
                    <h3>Total Transaksi</h3>
                    <p class="stat-number"><?php echo $total_transaksi; ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"></div>
                <div class="stat-content">
                    <h3>Sedang Dipinjam</h3>
                    <p class="stat-number"><?php echo $total_dipinjam; ?></p>
                </div>
            </div>
        </div>

        <div class="quick-grid">
            <a href="books.php" class="quick-card">
                <h3><i class="fas fa-book"></i> Manajemen Buku</h3>
                <p>Tambah, edit, hapus, dan cari koleksi buku.</p>
            </a>
            <a href="anggota.php" class="quick-card">
                <h3><i class="fas fa-users"></i> Manajemen Anggota</h3>
                <p>Kelola data anggota perpustakaan dengan cepat.</p>
            </a>
            <a href="peminjaman.php" class="quick-card">
                <h3><i class="fas fa-exchange-alt"></i> Transaksi</h3>
                <p>Buat peminjaman baru, kembalikan buku, dan lihat status.</p>
            </a>
        </div>
        <?php endif; ?>

        <?php if ($_SESSION['role'] === 'admin'): ?>
        <section class="popular-section">
            <div class="section-header">
                <h2><i class="fas fa-star"></i> Buku Terbaru</h2>
                <a href="books.php" class="view-all">Kelola Buku →</a>
            </div>
            <div class="books-grid">
                <?php while ($book = mysqli_fetch_assoc($recent_books)): ?>
                <div class="book-card">
                    <div class="book-cover">
                        <div class="cover-placeholder"><i class="fas fa-book"></i></div>
                    </div>
                    <div class="book-info">
                        <h4><?php echo htmlspecialchars($book['judul']); ?></h4>
                        <p class="author"><?php echo htmlspecialchars($book['nama_penulis'] ?? 'Unknown'); ?></p>
                        <p class="category"><?php echo htmlspecialchars($book['nama_kategori'] ?? 'Umum'); ?></p>
                        <div class="book-meta">
                            <span class="stok-badge <?php echo $book['stok'] > 0 ? 'available' : 'unavailable'; ?>">
                                <?php echo $book['stok'] > 0 ? 'Tersedia (' . $book['stok'] . ')' : 'Kosong'; ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </section>

        <section class="peminjaman-section">
            <div class="section-header">
                <h2><i class="fas fa-history"></i> Transaksi Terbaru</h2>
                <a href="peminjaman.php" class="view-all">Kelola Transaksi →</a>
            </div>
            <?php if (mysqli_num_rows($recent_transaksi) > 0): ?>
            <div class="table-responsive">
                <table class="peminjaman-table">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th>Buku</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($recent_transaksi)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['nama_anggota']); ?></td>
                            <td><?php echo htmlspecialchars($row['judul_buku']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($row['tanggal_kembali'])); ?></td>
                            <td><span class="status-badge"><?php echo ucfirst($row['status']); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>Tidak ada transaksi terbaru</p>
            </div>
            <?php endif; ?>
        </section>
        <?php else: ?>
        <div class="books-filter">
            <form method="GET" action="dashboard.php">
                <div class="filter-group">
                    <div class="filter-field">
                        <label for="search">Cari Judul atau Penulis</label>
                        <input type="text" id="search" name="search" placeholder="Ketik judul atau penulis" value="<?php echo htmlspecialchars($search ?? ''); ?>">
                    </div>
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Cari</button>
                    <a href="dashboard.php" class="btn-filter secondary"><i class="fas fa-times"></i> Reset</a>
                </div>
            </form>
        </div>

        <div class="book-count">
            Menampilkan <strong><?php echo mysqli_num_rows($books); ?></strong> buku
        </div>
        
        <div class="books-grid">
            <?php 
            if (mysqli_num_rows($books) > 0) {
                while ($book = mysqli_fetch_assoc($books)): 
            ?>
            <div class="book-card">
                <div class="book-cover">
                    <div class="cover-placeholder">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
                <div class="book-info">
                    <h4><?php echo htmlspecialchars($book['judul']); ?></h4>
                    <p class="author"><?php echo htmlspecialchars($book['nama_penulis'] ?? 'Unknown'); ?></p>
                    <div class="book-meta">
                        <span class="stok-badge <?php echo $book['stok'] > 0 ? 'available' : 'unavailable'; ?>">
                            <?php echo $book['stok'] > 0 ? 'Tersedia (' . $book['stok'] . ')' : 'Tidak Tersedia'; ?>
                        </span>
                    </div>
                    <?php if ($book['stok'] > 0): ?>
                    <button type="button" class="btn-pinjam" data-book-id="<?php echo $book['id']; ?>">
                        <i class="fas fa-download"></i> Pinjam
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php 
                endwhile;
            } else {
            ?>
            <div style="grid-column: 1/-1;">
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <p>Buku tidak ditemukan</p>
                </div>
            </div>
            <?php 
            }
            ?>
        </div>
        <?php endif; ?>
    </div>
    <script>
        // toggle dropdown menu
        document.querySelector('.user-btn')?.addEventListener('click', function(e) {
            e.stopPropagation();
            this.nextElementSibling.classList.toggle('active');
        });
        document.addEventListener('click', function() {
            document.querySelectorAll('.dropdown-content.active').forEach(function(element) {
                element.classList.remove('active');
            });
        });

        // pinjam buku
        document.querySelectorAll('.btn-pinjam').forEach(button => {
            button.addEventListener('click', function() {
                const bookId = this.getAttribute('data-book-id');
                if (confirm('Apakah Anda ingin meminjam buku ini?')) {
                    window.location.href = 'peminjaman.php?pinjam=' + bookId;
                }
            });
        });
    </script>
</body>
</html>