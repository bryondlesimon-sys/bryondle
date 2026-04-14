<?php
session_start();

// koneksi db
$c = mysqli_connect("localhost", "root", "", "db_perpustakaan");
if (!$c) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// if login --> dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// proses register
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($c, $_POST['username']);
    $password = mysqli_real_escape_string($c, $_POST['password']);
    $confirm_password = mysqli_real_escape_string($c, $_POST['confirm_password']);
    $kelas = mysqli_real_escape_string($c, $_POST['kelas']);
    $jenis_kelamin = mysqli_real_escape_string($c, $_POST['jenis_kelamin']);
    $email = mysqli_real_escape_string($c, $_POST['email']);
    $no_telepon = mysqli_real_escape_string($c, $_POST['no_telepon']);

    // validasi
    if (empty($username) || empty($password) || empty($kelas) || empty($jenis_kelamin)) {
        $error = "Semua field wajib diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "Password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        // cek username sudah ada
        $check_user = mysqli_query($c, "SELECT id FROM users WHERE username = '$username'");
        if (mysqli_num_rows($check_user) > 0) {
            $error = "Username sudah digunakan!";
        } else {
            // insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($c, "INSERT INTO users (username, password, role) VALUES ('$username', '$hashed_password', 'user')");
            $user_id = mysqli_insert_id($c);
            // insert anggota
            mysqli_query($c, "INSERT INTO anggota (nama, kelas, jenis_kelamin, email, no_telepon, status) VALUES ('$username', '$kelas', '$jenis_kelamin', '$email', '$no_telepon', 'aktif')");
            $success = "Registrasi berhasil! Silakan login.";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Pustaka SMEA</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <div class="container">
        <div class="login-header">
            <h1>📚 Pustaka SMEA</h1>
            <p>Daftar akun baru</p>
        </div>
        <div class="login-form">
            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success-message"><?php echo $success; ?></div>
            <?php endif; ?>
            <form method="POST" action="register.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="kelas">Kelas</label>
                    <input type="text" id="kelas" name="kelas" required>
                </div>
                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">Pilih</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email">
                </div>
                <div class="form-group">
                    <label for="no_telepon">No. Telepon</label>
                    <input type="text" id="no_telepon" name="no_telepon">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn-login">Daftar</button>
            </form>
            <div class="register-link">
                <p>Sudah punya akun? <a href="index.php">Login di sini</a></p>
            </div>
        </div>
    </div>
</body>
</html>