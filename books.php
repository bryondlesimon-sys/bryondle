<?php
session_start();

// cek autentikasi
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// hanya admin yang bisa akses
if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

// koneksi db
$c = mysqli_connect('localhost', 'root', '', 'db_perpustakaan');
if (!$c) {
    die('Koneksi gagal: ' . mysqli_connect_error());
}

$message = '';
$edit_book = null;

// simpan buku
if (isset($_POST['save_book'])) {
    $book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
    $judul = mysqli_real_escape_string($c, trim($_POST['judul']));
    $penulis = mysqli_real_escape_string($c, trim($_POST['penulis']));
    $stok = max(0, (int)$_POST['stok']);
    // validasi input
    if (empty($judul)) {
        $message = 'Judul buku tidak boleh kosong.';
    } else {
        $id_penulis = 'NULL';
        if (!empty($penulis)) {
            $penulis_result = mysqli_query($c, "SELECT id FROM penulis WHERE nama_penulis = '{$penulis}' LIMIT 1");
            if ($penulis_result && mysqli_num_rows($penulis_result) > 0) {
                $penulis_row = mysqli_fetch_assoc($penulis_result);
                $id_penulis = (int)$penulis_row['id'];
            } else {
                mysqli_query($c, "INSERT INTO penulis (nama_penulis) VALUES ('{$penulis}')");
                $id_penulis = mysqli_insert_id($c);
            }
        }

        if ($book_id > 0) {
            mysqli_query($c, "UPDATE books SET judul = '{$judul}', id_penulis = {$id_penulis}, stok = {$stok} WHERE id = {$book_id}");
            header('Location: books.php');
            exit();
        } else {
            mysqli_query($c, "INSERT INTO books (judul, id_penulis, stok) VALUES ('{$judul}', {$id_penulis}, {$stok})");
            header('Location: books.php');
            exit();
        }
    }
}

// hapus buku
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    mysqli_query($c, "DELETE FROM books WHERE id = {$delete_id}");
    header('Location: books.php');
    exit();
}

// edit buku 
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $edit_result = mysqli_query($c, "SELECT b.*, p.nama_penulis FROM books b LEFT JOIN penulis p ON b.id_penulis = p.id WHERE b.id = {$edit_id} LIMIT 1");
    if ($edit_result && mysqli_num_rows($edit_result) > 0) {
        $edit_book = mysqli_fetch_assoc($edit_result);
    }
}

$search = isset($_GET['search']) ? mysqli_real_escape_string($c, trim($_GET['search'])) : '';

// query buku
$query = "SELECT b.*, p.nama_penulis FROM books b LEFT JOIN penulis p ON b.id_penulis = p.id WHERE 1=1";
if ($search !== '') {
    $query .= " AND (b.judul LIKE '%{$search}%' OR p.nama_penulis LIKE '%{$search}%')";
}
$query .= " ORDER BY b.judul ASC";
$books = mysqli_query($c, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koleksi Buku - Pustaka SMEA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/books.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <h1>KOLEKSI BUKU</h1>
            </div>
            <ul class="navbar-menu">
                <li><a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a></li>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <li><a href="books.php" class="nav-link active"><i class="fas fa-book"></i> Buku</a></li>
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
            <h2>Manajemen Buku</h2>
            <p>Tambah, edit, hapus, dan cari buku dengan mudah.</p>
        </div>
        <?php if ($message !== ''): ?>
            <div class="empty-state">
                <p><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>
        <div class="form-card">
            <h2><?php echo $edit_book ? 'Edit Buku' : 'Tambah Buku Baru'; ?></h2>
            <form method="post" action="books.php<?php echo $edit_book ? '?edit_id=' . (int)$edit_book['id'] : ''; ?>">
                <input type="hidden" name="book_id" value="<?php echo $edit_book ? (int)$edit_book['id'] : 0; ?>">
                <div class="form-group">
                    <label for="judul">Judul Buku</label>
                    <input type="text" id="judul" name="judul" value="<?php echo htmlspecialchars($edit_book['judul'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="penulis">Penulis</label>
                    <input type="text" id="penulis" name="penulis" value="<?php echo htmlspecialchars($edit_book['nama_penulis'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="stok">Stok</label>
                    <input type="number" id="stok" name="stok" min="0" value="<?php echo htmlspecialchars($edit_book['stok'] ?? '0'); ?>" required>
                </div>
                <div class="form-actions">
                    <button type="submit" name="save_book" class="btn-primary"><?php echo $edit_book ? 'Perbarui Buku' : 'Simpan Buku'; ?></button>
                    <?php if ($edit_book): ?>
                        <a href="books.php" class="btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <div class="books-filter">
            <form method="GET" action="books.php">
                <div class="filter-group">
                    <div class="filter-field">
                        <label for="search">Cari Judul atau Penulis</label>
                        <input type="text" id="search" name="search" placeholder="Ketik judul atau penulis" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Cari</button>
                    <a href="books.php" class="btn-filter secondary"><i class="fas fa-times"></i> Reset</a>
                </div>
            </form>
        </div>
        <div class="book-count">
            Menampilkan <strong><?php echo mysqli_num_rows($books); ?></strong> buku
        </div>
        <div class="books-grid">
            <?php if (mysqli_num_rows($books) > 0): ?>
                <?php while ($book = mysqli_fetch_assoc($books)): ?>
                    <div class="book-card">
                        <div class="book-cover">
                            <div class="cover-placeholder"><i class="fas fa-book"></i></div>
                        </div>
                        <div class="book-info">
                            <h4><?php echo htmlspecialchars($book['judul']); ?></h4>
                            <p class="author"><?php echo htmlspecialchars($book['nama_penulis'] ?? 'Unknown'); ?></p>
                            <div class="book-meta">
                                <span class="stok-badge <?php echo $book['stok'] > 0 ? 'available' : 'unavailable'; ?>">
                                    <?php echo $book['stok'] > 0 ? 'Tersedia (' . $book['stok'] . ')' : 'Kosong'; ?>
                                </span>
                            </div>
                            <div class="action-links">
                                <a href="books.php?edit_id=<?php echo $book['id']; ?>" class="edit"><i class="fas fa-edit"></i> Edit</a>
                                <a href="books.php?delete_id=<?php echo $book['id']; ?>" class="delete" onclick="return confirm('Hapus buku ini?');"><i class="fas fa-trash"></i> Hapus</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1;">
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <p>Buku tidak ditemukan</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        // dropdown user menu
        document.querySelector('.user-btn')?.addEventListener('click', function(e) {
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
