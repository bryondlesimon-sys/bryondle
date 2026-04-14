<?php
session_start(); 

$_SESSION = array();

// hapus cookie session jika ada
if (ini_get("session.use_cookies")) { 
    $params = session_get_cookie_params(); 
    setcookie(session_name(), '', time() - 42000, 
        $params["path"], $params["domain"], 
        $params["secure"], $params["httponly"]
    );
}

// session hancur
session_destroy();
header("Location: index.php");
exit();