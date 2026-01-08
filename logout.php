<?php
// logout.php
session_start();

// Hapus semua session admin
unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_username']);

// Hapus semua session
session_unset();
session_destroy();

// Redirect ke halaman login
header("Location: login.php");
exit();
?>