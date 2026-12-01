<?php
date_default_timezone_set('Asia/Jakarta');

$host = "sql303.infinityfree.com";
$user = "if0_43091477";
$password = "ibx4fGIvoZ0cm";
$database = "if0_43091477_cafemenu";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

// Atur zona waktu MySQL ke WIB (UTC+7)
if (!mysqli_query($conn, "SET time_zone = '+07:00'")) {
    die("Gagal mengatur zona waktu database.");
}

session_start();
?>
