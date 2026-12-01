
<?php
include "config.php";

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$cek = mysqli_query($conn, "SELECT COUNT(*) AS jumlah FROM admin_users");
$data = mysqli_fetch_assoc($cek);
$sudahAda = (int)$data['jumlah'] > 0;

$pesan = "";
$error = "";

if (isset($_POST['buat']) && !$sudahAda) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak sama.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO admin_users (username, password) VALUES (?, ?)"
        );

        mysqli_stmt_bind_param($stmt, "ss", $username, $hash);

        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Akun admin berhasil dibuat. Hapus file setup_admin.php, lalu login.";
            $sudahAda = true;
        } else {
            $error = "Akun gagal dibuat. Periksa username atau database.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Buat Akun Admin - Palém58</title>
<style>
body {
    margin: 0;
    padding: 25px;
    background: #F3E7D7;
    font-family: Arial, sans-serif;
    color: #4B2E20;
}
.box {
    max-width: 400px;
    margin: 50px auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.08);
}
h2 { text-align: center; }
input {
    width: 100%;
    box-sizing: border-box;
    padding: 12px;
    margin: 8px 0 15px;
    border: 1px solid #d8c4ad;
    border-radius: 7px;
}
button {
    width: 100%;
    padding: 12px;
    border: 0;
    border-radius: 7px;
    color: white;
    background: #4B2E20;
    cursor: pointer;
}
.pesan { background: #e4f4e8; padding: 12px; border-radius: 7px; }
.error { background: #ffe5e5; padding: 12px; border-radius: 7px; }
</style>
</head>
<body>
<div class="box">
    <h2>Palém58</h2>
    <p style="text-align:center">Buat Akun Admin</p>

    <?php if ($pesan): ?>
        <div class="pesan"><?= htmlspecialchars($pesan) ?></div>
    <?php elseif ($sudahAda): ?>
        <div class="pesan">Akun admin sudah tersedia. Silakan hapus file setup_admin.php dan buka login.php.</div>
    <?php else: ?>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <label>Username</label>
            <input type="text" name="username" required maxlength="50">

            <label>Password</label>
            <input type="password" name="password" required minlength="8">

            <label>Ulangi Password</label>
            <input type="password" name="konfirmasi" required minlength="8">

            <button type="submit" name="buat">Buat Akun Admin</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
