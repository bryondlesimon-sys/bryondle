<?php
session_start();

// cek autentikasi
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
// cek role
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
$edit_member = null;

// simpan anggota
if (isset($_POST['save_member'])) {
    $member_id = isset($_POST['member_id']) ? (int)$_POST['member_id'] : 0;
    $nama = mysqli_real_escape_string($c, trim($_POST['nama']));
    $kelas = mysqli_real_escape_string($c, trim($_POST['kelas']));
    $jenis_kelamin = mysqli_real_escape_string($c, trim($_POST['jenis_kelamin']));
    $email = mysqli_real_escape_string($c, trim($_POST['email']));
    $no_telepon = mysqli_real_escape_string($c, trim($_POST['no_telepon']));
    $status = mysqli_real_escape_string($c, trim($_POST['status']));
    // validasi input
    if (empty($nama) || empty($kelas) || empty($jenis_kelamin)) {
        $message = 'Nama, kelas, dan jenis kelamin wajib diisi.';
    } else {
        if ($member_id > 0) {
            mysqli_query($c, "UPDATE anggota SET nama = '{$nama}', kelas = '{$kelas}', jenis_kelamin = '{$jenis_kelamin}', email = '{$email}', no_telepon = '{$no_telepon}', status = '{$status}' WHERE id = {$member_id}");
            header('Location: anggota.php');
            exit();
        } else {
            mysqli_query($c, "INSERT INTO anggota (nama, kelas, jenis_kelamin, email, no_telepon, status) VALUES ('{$nama}', '{$kelas}', '{$jenis_kelamin}', '{$email}', '{$no_telepon}', '{$status}')");
            header('Location: anggota.php');
            exit();
        }
    }
}

// hapus anggota
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    mysqli_query($c, "DELETE FROM anggota WHERE id = {$delete_id}");
    header('Location: anggota.php');
    exit();
}

// edit anggota
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $edit_result = mysqli_query($c, "SELECT * FROM anggota WHERE id = {$edit_id} LIMIT 1");
    if ($edit_result && mysqli_num_rows($edit_result) > 0) {
        $edit_member = mysqli_fetch_assoc($edit_result);
    }
}

// query anggota
$search = isset($_GET['search']) ? mysqli_real_escape_string($c, trim($_GET['search'])) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($c, trim($_GET['status'])) : '';

// query anggota dengan filter
$query = "SELECT * FROM anggota WHERE 1=1";
if ($search !== '') {
    $query .= " AND (nama LIKE '%{$search}%' OR kelas LIKE '%{$search}%' OR email LIKE '%{$search}%')";
}
if ($status_filter !== '') {
    $query .= " AND status = '{$status_filter}'";
}
$query .= " ORDER BY nama ASC";
$anggota = mysqli_query($c, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anggota - PUSTAKA SMEA</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-brand">
                <h1>ANGGOTA</h1>
            </div>
            <ul class="navbar-menu">
                <li><a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="books.php" class="nav-link"><i class="fas fa-book"></i> Buku</a></li>
                <li><a href="anggota.php" class="nav-link active"><i class="fas fa-users"></i> Anggota</a></li>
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
            <h2>Kelola Anggota</h2>
            <p>Tambah, edit, hapus, dan cari anggota perpustakaan.</p>
        </div>
        <?php if ($message !== ''): ?>
            <div class="empty-state">
                <p><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>
        <div class="form-card">
            <h2><?php echo $edit_member ? 'Edit Anggota' : 'Tambah Anggota Baru'; ?></h2>
            <form method="post" action="anggota.php<?php echo $edit_member ? '?edit_id=' . (int)$edit_member['id'] : ''; ?>">
                <input type="hidden" name="member_id" value="<?php echo $edit_member ? (int)$edit_member['id'] : 0; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nama">Nama</label>
                        <input type="text" id="nama" name="nama" value="<?php echo htmlspecialchars($edit_member['nama'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="kelas">Kelas</label>
                        <input type="text" id="kelas" name="kelas" value="<?php echo htmlspecialchars($edit_member['kelas'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="jenis_kelamin">Jenis Kelamin</label>
                        <select id="jenis_kelamin" name="jenis_kelamin" required>
                            <option value="">Pilih jenis kelamin</option>
                            <option value="Laki-laki" <?php echo (isset($edit_member['jenis_kelamin']) && $edit_member['jenis_kelamin'] === 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                            <option value="Perempuan" <?php echo (isset($edit_member['jenis_kelamin']) && $edit_member['jenis_kelamin'] === 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($edit_member['email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="no_telepon">No. Telepon</label>
                        <input type="text" id="no_telepon" name="no_telepon" value="<?php echo htmlspecialchars($edit_member['no_telepon'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="aktif" <?php echo (isset($edit_member['status']) && $edit_member['status'] === 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                            <option value="nonaktif" <?php echo (isset($edit_member['status']) && $edit_member['status'] === 'nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="save_member" class="btn-primary"><?php echo $edit_member ? 'Perbarui Anggota' : 'Simpan Anggota'; ?></button>
                    <?php if ($edit_member): ?>
                        <a href="anggota.php" class="btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <div class="books-filter">
            <form method="GET" action="anggota.php">
                <div class="filter-group">
                    <div class="filter-field">
                        <label for="search">Cari Nama, Kelas, atau Email</label>
                        <input type="text" id="search" name="search" placeholder="Cari anggota..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">Semua Status</option>
                            <option value="aktif" <?php echo $status_filter === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="nonaktif" <?php echo $status_filter === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Cari</button>
                    <a href="anggota.php" class="btn-filter secondary"><i class="fas fa-times"></i> Reset</a>
                </div>
            </form>
        </div>
        <div class="peminjaman-section">
            <div class="section-header">
                <h2><i class="fas fa-list"></i> Daftar Anggota</h2>
            </div>
            <?php if (mysqli_num_rows($anggota) > 0): ?>
                <div class="table-responsive">
                    <table class="peminjaman-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Jenis Kelamin</th>
                                <th>Email</th>
                                <th>No. Telepon</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($anggota)): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['nama']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['kelas']); ?></td>
                                    <td><?php echo htmlspecialchars($row['jenis_kelamin']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($row['no_telepon'] ?: '-'); ?></td>
                                    <td><span class="status-badge" style="background: <?php echo $row['status'] === 'aktif' ? '#d4edda' : '#f8d7da'; ?>;"><?php echo ucfirst($row['status']); ?></span></td>
                                    <td>
                                        <div class="action-links">
                                            <a href="anggota.php?edit_id=<?php echo $row['id']; ?>" class="edit"><i class="fas fa-edit"></i> Edit</a>
                                            <a href="anggota.php?delete_id=<?php echo $row['id']; ?>" class="delete" onclick="return confirm('Hapus anggota ini?');"><i class="fas fa-trash"></i> Hapus</a>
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
                    <p>Tidak ada anggota.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        // dropdown user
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
