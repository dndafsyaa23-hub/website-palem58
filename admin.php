
<?php
require_once "auth.php";

// =====================================
// UPDATE STATUS PESANAN
// =====================================

if (isset($_POST['update'])) {
    $id = intval($_POST['id']);

    $status = $_POST['status'] ?? 'Menunggu';
    $status_pembayaran = $_POST['status_pembayaran'] ?? 'Belum Dibayar';

    $daftar_status = ['Menunggu', 'Diproses', 'Selesai'];
    $daftar_pembayaran = ['Belum Dibayar', 'Sudah Dibayar'];

    if (
        !in_array($status, $daftar_status, true) ||
        !in_array($status_pembayaran, $daftar_pembayaran, true)
    ) {
        die("Status tidak valid.");
    }

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE pesanan
         SET status = ?, status_pembayaran = ?
         WHERE id_pelanggan = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssi",
        $status,
        $status_pembayaran,
        $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        die("Gagal memperbarui pesanan.");
    }

    header("Location: admin.php");
    exit;
}

// =====================================
// AMBIL DATA PESANAN
// =====================================

$query = mysqli_query(
    $conn,
    "SELECT * FROM pesanan ORDER BY id_pelanggan DESC"
);

if (!$query) {
    die("Gagal mengambil data pesanan: " . mysqli_error($conn));
}

// =====================================
// RINGKASAN DASHBOARD
// =====================================

$query_menu = mysqli_query($conn, "SELECT COUNT(*) AS total FROM menu");
$total_menu = mysqli_fetch_assoc($query_menu)['total'] ?? 0;

$query_pesanan = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pesanan");
$total_pesanan = mysqli_fetch_assoc($query_pesanan)['total'] ?? 0;

$query_proses = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM pesanan WHERE status = 'Diproses'"
);
$total_proses = mysqli_fetch_assoc($query_proses)['total'] ?? 0;

$query_pendapatan = mysqli_query(
    $conn,
    "SELECT SUM(total) AS pendapatan
     FROM pesanan
     WHERE status_pembayaran = 'Sudah Dibayar'"
);
$total_pendapatan = mysqli_fetch_assoc($query_pendapatan)['pendapatan'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard - Palém58</title>

<link rel="stylesheet" href="style.css">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #F3E7D7;
    font-family: 'DM Sans', sans-serif;
    color: #35251c;
}

/* HEADER */

.header {
    background: #4B2E20;
    color: white;
    padding: 20px 30px;
}

.header-content {
    max-width: 1250px;
    margin: auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.brand h1 {
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    margin: 0;
}

.brand p {
    margin: 4px 0 0;
    font-size: 12px;
    color: #e4d2bd;
    letter-spacing: 1px;
}

.admin-label {
    background: rgba(255,255,255,0.12);
    padding: 9px 16px;
    border-radius: 20px;
    font-size: 13px;
}

/* MAIN */

.admin {
    max-width: 1250px;
    margin: auto;
    padding: 30px 22px;
}

.welcome {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.welcome h2 {
    font-family: 'Playfair Display', serif;
    font-size: 27px;
    margin: 0 0 6px;
    color: #4B2E20;
}

.welcome p {
    color: #887568;
    margin: 0;
    font-size: 14px;
}

/* NAVIGATION */

.welcome-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.admin-menu-button,
.logout-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    color: white;
    text-decoration: none;
    padding: 12px 18px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    transition: 0.2s;
}

.admin-menu-button {
    background: #4B2E20;
}

.admin-menu-button:hover {
    background: #8B6245;
    transform: translateY(-2px);
}

.logout-button {
    background: #8B6245;
}

.logout-button:hover {
    background: #6B3929;
    transform: translateY(-2px);
}

/* SUMMARY */

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 30px;
}

.summary-card {
    background: white;
    border-radius: 13px;
    padding: 20px;
    border: 1px solid #eee3d8;
    box-shadow: 0 3px 12px rgba(75,46,32,0.04);
}

.summary-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.summary-icon {
    width: 39px;
    height: 39px;
    display: flex;
    justify-content: center;
    align-items: center;
    background: #F3E7D7;
    border-radius: 10px;
    font-size: 19px;
}

.summary-card h3 {
    margin: 0;
    font-size: 25px;
    color: #4B2E20;
}

.summary-card p {
    margin: 6px 0 0;
    color: #938174;
    font-size: 13px;
}

/* ORDER SECTION */

.order-section {
    background: white;
    border-radius: 14px;
    padding: 22px;
    border: 1px solid #eee3d8;
    box-shadow: 0 3px 12px rgba(75,46,32,0.04);
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.section-heading h2 {
    margin: 0;
    font-family: 'Playfair Display', serif;
    font-size: 21px;
    color: #4B2E20;
}

.order-count {
    background: #F3E7D7;
    color: #8B6245;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

/* TABLE */

.table-container {
    width: 100%;
    overflow-x: auto;
}

.table-container table {
    width: 100%;
    min-width: 1250px;
    border-collapse: collapse;
    background: white;
}

.table-container th {
    background: #f7f2ec;
    color: #725541;
    padding: 14px 12px;
    font-size: 12px;
    font-weight: 700;
    text-align: left;
    white-space: nowrap;
    border-bottom: 1px solid #eadfd3;
}

.table-container td {
    padding: 14px 12px;
    font-size: 13px;
    border-bottom: 1px solid #f0e9e1;
    vertical-align: middle;
}

.table-container tbody tr:hover {
    background: #fcfaf7;
}

.order-id {
    font-weight: 700;
    color: #4B2E20;
}

.order-name {
    font-weight: 600;
    color: #49372c;
}

.price {
    font-weight: 700;
    white-space: nowrap;
}

/* STATUS BADGES */

.status-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

.status-menunggu,
.status-belum {
    background: #fff2d8;
    color: #946200;
}

.status-diproses {
    background: #e8efff;
    color: #365d9d;
}

.status-selesai,
.status-lunas {
    background: #e3f4e8;
    color: #287444;
}

/* JENIS PESANAN */

.status-dinein {
    background: #e8efff;
    color: #365d9d;
}

.status-takeaway {
    background: #fff0df;
    color: #a45c22;
}

/* FORM STATUS */

.form-status {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 140px;
}

.form-status select {
    width: 100%;
    padding: 8px 9px;
    border: 1px solid #e5d9cd;
    border-radius: 7px;
    background: white;
    font-family: inherit;
    font-size: 12px;
    color: #49372c;
    outline: none;
}

.form-status select:focus {
    border-color: #8B6245;
}

.form-status button {
    width: 100%;
    padding: 9px;
    background: #4B2E20;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
}

.form-status button:hover {
    background: #8B6245;
}

/* STRUK */

.struk-actions {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 115px;
}

.btn-struk,
.btn-tiket {
    display: inline-block;
    padding: 9px 10px;
    border-radius: 7px;
    text-decoration: none;
    text-align: center;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    transition: 0.2s;
}

.btn-struk {
    background: #4B2E20;
    color: white;
}

.btn-struk:hover {
    background: #8B6245;
}

.btn-tiket {
    background: #F3E7D7;
    color: #4B2E20;
    border: 1px solid #dfcbb6;
}

.btn-tiket:hover {
    background: #e8d5bf;
}

.not-available {
    color: #a49a90;
    font-size: 11px;
    text-align: center;
}

.empty-data {
    text-align: center;
    padding: 40px 15px !important;
    color: #948477;
}

/* FOOTER */

.footer {
    text-align: center;
    padding: 25px 15px;
    color: #9b8a7b;
    font-size: 12px;
}

/* RESPONSIVE */

@media (max-width: 850px) {
    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .header {
        padding: 17px 18px;
    }

    .brand h1 {
        font-size: 25px;
    }

    .admin {
        padding: 23px 14px;
    }

    .welcome {
        align-items: flex-start;
        flex-direction: column;
    }

    .welcome h2 {
        font-size: 24px;
    }

    .welcome-actions {
        width: 100%;
    }

    .admin-menu-button,
    .logout-button {
        flex: 1;
        padding: 12px 10px;
        font-size: 12px;
    }

    .summary-grid {
        gap: 10px;
    }

    .summary-card {
        padding: 15px;
    }

    .summary-card h3 {
        font-size: 21px;
    }

    .summary-card p {
        font-size: 11px;
    }

    .summary-icon {
        width: 34px;
        height: 34px;
        font-size: 16px;
    }

    .order-section {
        padding: 15px 12px;
    }

    .section-heading h2 {
        font-size: 19px;
    }

    .admin-label {
        font-size: 11px;
        padding: 7px 10px;
    }
}
</style>
</head>

<body>

<header class="header">
    <div class="header-content">

        <div class="brand">
            <h1>Palém58</h1>
            <p>CAFFE AND RESTO · ADMIN DASHBOARD</p>
        </div>


    </div>
</header>

<main class="admin">

    <!-- WELCOME -->

    <section class="welcome">

        <div>
            <h2>Dashboard Admin</h2>
            <p>Selamat datang di pengelolaan Café Palém58.</p>
        </div>

        <div class="welcome-actions">

            <a href="kelola_menu.php" class="admin-menu-button">
                🍽️ Kelola Menu
            </a>

            <a
                href="logout.php"
                class="logout-button"
                onclick="return confirm('Yakin ingin keluar dari halaman admin?')"
            >
                ↪ Logout
            </a>

        </div>

    </section>

    <!-- SUMMARY -->

    <section class="summary-grid">

        <div class="summary-card">
            <div class="summary-top">
                <div class="summary-icon">🍽️</div>
            </div>
            <h3><?= number_format((int)$total_menu) ?></h3>
            <p>Total Menu</p>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <div class="summary-icon">🧾</div>
            </div>
            <h3><?= number_format((int)$total_pesanan) ?></h3>
            <p>Total Pesanan</p>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <div class="summary-icon">⏳</div>
            </div>
            <h3><?= number_format((int)$total_proses) ?></h3>
            <p>Pesanan Diproses</p>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <div class="summary-icon">💰</div>
            </div>

            <h3 style="font-size:21px;">
                Rp <?= number_format((float)$total_pendapatan, 0, ',', '.') ?>
            </h3>

            <p>Total Pendapatan Dibayar</p>
        </div>

    </section>

    <!-- DAFTAR PESANAN -->

    <section class="order-section">

        <div class="section-heading">
            <h2>Daftar Pesanan</h2>

            <span class="order-count">
                <?= number_format((int)$total_pesanan) ?> Pesanan
            </span>
        </div>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Pelanggan</th>
                        <th>Meja</th>
                        <th>Jenis Pesanan</th>
                        <th>Total</th>
                        <th>Metode Bayar</th>
                        <th>Status Bayar</th>
                        <th>Status Pesanan</th>
                        <th>Tanggal</th>
                        <th>Perbarui Status</th>
                        <th>Struk</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($query) > 0) : ?>

                    <?php while ($pesanan = mysqli_fetch_assoc($query)) : ?>

                        <?php
                        $statusPesanan = $pesanan['status'] ?? 'Menunggu';
                        $statusBayar = $pesanan['status_pembayaran'] ?? 'Belum Dibayar';
                        $jenisPesanan = $pesanan['jenis_pesanan'] ?? '';

                        $classPesanan = 'status-menunggu';

                        if ($statusPesanan === 'Diproses') {
                            $classPesanan = 'status-diproses';
                        } elseif ($statusPesanan === 'Selesai') {
                            $classPesanan = 'status-selesai';
                        }

                        $classBayar = ($statusBayar === 'Sudah Dibayar')
                            ? 'status-lunas'
                            : 'status-belum';

                        $classJenis = ($jenisPesanan === 'Take Away')
                            ? 'status-takeaway'
                            : 'status-dinein';
                        ?>

                        <tr>

                            <td class="order-id">
                                #<?= (int)$pesanan['id_pelanggan'] ?>
                            </td>

                            <td class="order-name">
                                <?= htmlspecialchars($pesanan['nama_pelanggan']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($pesanan['no_meja'] ?: '-') ?>
                            </td>

                            <!-- JENIS PESANAN -->

                            <td>
                                <span class="status-badge <?= $classJenis ?>">
                                    <?= htmlspecialchars($jenisPesanan ?: 'Belum Diatur') ?>
                                </span>
                            </td>

                            <td class="price">
                                Rp <?= number_format(
                                    (float)$pesanan['total'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($pesanan['metode_pembayaran']) ?>
                            </td>

                            <td>
                                <span class="status-badge <?= $classBayar ?>">
                                    <?= htmlspecialchars($statusBayar) ?>
                                </span>
                            </td>

                            <td>
                                <span class="status-badge <?= $classPesanan ?>">
                                    <?= htmlspecialchars($statusPesanan) ?>
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars($pesanan['tanggal'] ?? '-') ?>
                            </td>

                            <!-- UPDATE STATUS -->

                            <td>

                                <form method="POST" class="form-status">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$pesanan['id_pelanggan'] ?>"
                                    >

                                    <select name="status_pembayaran" required>

                                        <option
                                            value="Belum Dibayar"
                                            <?= $statusBayar === 'Belum Dibayar' ? 'selected' : '' ?>
                                        >
                                            Belum Dibayar
                                        </option>

                                        <option
                                            value="Sudah Dibayar"
                                            <?= $statusBayar === 'Sudah Dibayar' ? 'selected' : '' ?>
                                        >
                                            Sudah Dibayar
                                        </option>

                                    </select>

                                    <select name="status" required>

                                        <?php foreach (['Menunggu', 'Diproses', 'Selesai'] as $pilihan) : ?>

                                            <option
                                                value="<?= $pilihan ?>"
                                                <?= $statusPesanan === $pilihan ? 'selected' : '' ?>
                                            >
                                                <?= $pilihan ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit" name="update">
                                        Simpan Perubahan
                                    </button>

                                </form>

                            </td>

                            <!-- STRUK -->

                            <td>

                                <div class="struk-actions">

                                    <a
                                        class="btn-tiket"
                                        href="struk_admin.php?id=<?= (int)$pesanan['id_pelanggan'] ?>"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        Tiket Pesanan
                                    </a>

                                    <?php if ($statusBayar === 'Sudah Dibayar') : ?>

                                        <a
                                            class="btn-struk"
                                            href="bill.php?id=<?= (int)$pesanan['id_pelanggan'] ?>"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            Struk Pembeli
                                        </a>

                                    <?php else : ?>

                                        <span class="not-available">
                                            Struk pembeli menunggu pembayaran
                                        </span>

                                    <?php endif; ?>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else : ?>

                    <tr>
                        <td colspan="11" class="empty-data">
                            Belum ada pesanan masuk.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<footer class="footer">
    © <?= date('Y') ?> Palém58 Caffe and Resto
</footer>

</body>
</html>
