
<?php
require_once "config.php";

// Jika admin sudah login, langsung ke dashboard
if (!empty($_SESSION['admin_id'])) {
    header("Location: admin.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, username, password FROM admin_users WHERE username = ? LIMIT 1"
        );

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);

            mysqli_stmt_bind_result(
                $stmt,
                $admin_id,
                $admin_username,
                $admin_password
            );

            if (mysqli_stmt_fetch($stmt)) {

                if (password_verify($password, $admin_password)) {

                    session_regenerate_id(true);

                    $_SESSION['admin_id'] = $admin_id;
                    $_SESSION['admin_username'] = $admin_username;

                    mysqli_stmt_close($stmt);

                    header("Location: admin.php");
                    exit;

                } else {
                    $error = "Username atau password salah.";
                }

            } else {
                $error = "Username atau password salah.";
            }

            mysqli_stmt_close($stmt);

        } else {
            $error = "Terjadi kesalahan pada database. Periksa tabel admin_users.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login Admin - Palém58</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: #F3E7D7;
    font-family: Arial, sans-serif;
    color: #4B2E20;
}

.login-box {
    width: 100%;
    max-width: 390px;
    background: white;
    padding: 32px 26px;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(75, 46, 32, 0.12);
}

h1 {
    text-align: center;
    margin: 0;
    color: #4B2E20;
}

.subtitle {
    text-align: center;
    color: #8B6245;
    margin: 8px 0 25px;
}

label {
    font-weight: bold;
}

input {
    width: 100%;
    padding: 12px;
    margin: 8px 0 18px;
    border: 1px solid #d8c4ad;
    border-radius: 7px;
}

button {
    width: 100%;
    padding: 13px;
    border: none;
    border-radius: 7px;
    background: #4B2E20;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #8B6245;
}

.error {
    padding: 11px;
    margin-bottom: 15px;
    background: #ffe5e5;
    color: #a94442;
    border-radius: 7px;
}
</style>
</head>

<body>

<div class="login-box">

    <h1>Palém58</h1>
    <p class="subtitle">Caffe and Resto · Admin Login</p>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="login.php">

        <label>Username</label>
        <input
            type="text"
            name="username"
            required
            autocomplete="username"
        >

        <label>Password</label>
        <input
            type="password"
            name="password"
            required
            autocomplete="current-password"
        >

        <button type="submit">Masuk</button>

    </form>

</div>

</body>
</html>
