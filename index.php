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

// proses login
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') { 
    $username = mysqli_real_escape_string($c, $_POST['username']);
    $password = mysqli_real_escape_string($c, $_POST['password']); 
    
    // cek user
    $query = "SELECT * FROM users WHERE username = '$username'"; 
    $result = mysqli_query($c, $query);
    $user = mysqli_fetch_assoc($result);
    
    // login user (user ditemukan)
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Username atau password salah!";
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Pustaka SMEA</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
    <div class="container">
        <div class="login-header">
            <h1>📚 Perpustakaan</h1>
            <p>Sistem Manajemen Perpustakaan</p>
        </div>
        
        <?php if ($error): ?>
        <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn-login">Login</button>
        </form>
        
        <div class="register-link">
            <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
        </div>
    </div>

</body>
</html>