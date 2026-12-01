
<?php
include "config.php";

// =====================================
// CEK PESANAN YANG SUDAH DIBUAT
// =====================================

$pesanan = null;
$total = 0;

if (isset($_GET['sukses'])) {

    $pesanan_id = intval($_GET['sukses']);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM pesanan WHERE id_pelanggan = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $pesanan_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pesanan = mysqli_fetch_assoc($result);

    if (!$pesanan) {
        die("Pesanan tidak ditemukan.");
    }

} else {

    // =====================================
    // CEK KERANJANG
    // =====================================

    if (empty($_SESSION['keranjang'])) {
        header("Location: index.php");
        exit;
    }

    // =====================================
    // HITUNG TOTAL
    // =====================================

    foreach ($_SESSION['keranjang'] as $id => $jumlah) {

        $id = intval($id);
        $jumlah = max(0, intval($jumlah));

        $result = mysqli_query(
            $conn,
            "SELECT harga FROM menu WHERE id = $id"
        );

        $menu = mysqli_fetch_assoc($result);

        if ($menu) {
            $total += (float)$menu['harga'] * $jumlah;
        }
    }

    // =====================================
    // PROSES BUAT PESANAN
    // =====================================

    if (isset($_POST['pesan'])) {

        $nama = trim($_POST['nama'] ?? '');
        $jenis_pesanan = $_POST['jenis_pesanan'] ?? '';
        $meja = trim($_POST['meja'] ?? '');
        $metode_pembayaran = $_POST['metode_pembayaran'] ?? '';

        // Validasi nama
        if ($nama === '') {
            die("Nama wajib diisi.");
        }

        // Validasi jenis pesanan
        if (!in_array($jenis_pesanan, ['Dine In', 'Take Away'], true)) {
            die("Jenis pesanan tidak valid.");
        }

        // Validasi nomor meja
        if ($jenis_pesanan === 'Dine In' && $meja === '') {
            die("Nomor meja wajib diisi.");
        }

        // Take Away tidak menggunakan nomor meja
        if ($jenis_pesanan === 'Take Away') {
            $meja = '-';
        }

        // Validasi pembayaran
        if (!in_array($metode_pembayaran, ['Kasir', 'QRIS'], true)) {
            die("Metode pembayaran tidak valid.");
        }

        // =====================================
        // SIMPAN PESANAN KE DATABASE
        // =====================================

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO pesanan
            (
                nama_pelanggan,
                no_meja,
                jenis_pesanan,
                total,
                status,
                metode_pembayaran,
                status_pembayaran
            )
            VALUES (?, ?, ?, ?, 'Menunggu', ?, 'Belum Dibayar')"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sssds",
            $nama,
            $meja,
            $jenis_pesanan,
            $total,
            $metode_pembayaran
        );

        if (!mysqli_stmt_execute($stmt)) {
            die("Pesanan gagal disimpan: " . mysqli_error($conn));
        }

        $pesanan_id = mysqli_insert_id($conn);

        // =====================================
        // SIMPAN DETAIL PESANAN + CATATAN
        // =====================================

        foreach ($_SESSION['keranjang'] as $id => $jumlah) {

            $id = intval($id);
            $jumlah = max(0, intval($jumlah));

            if ($jumlah < 1) {
                continue;
            }

            $result = mysqli_query(
                $conn,
                "SELECT harga FROM menu WHERE id = $id"
            );

            $menu = mysqli_fetch_assoc($result);

            if (!$menu) {
                continue;
            }

            $harga = (float)$menu['harga'];

            $catatan = trim($_SESSION['catatan'][$id] ?? '');

            $detail_stmt = mysqli_prepare(
                $conn,
                "INSERT INTO detail_pesanan
                (pesanan_id, menu_id, jumlah, harga, catatan)
                VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $detail_stmt,
                "iiids",
                $pesanan_id,
                $id,
                $jumlah,
                $harga,
                $catatan
            );

            if (!mysqli_stmt_execute($detail_stmt)) {
                die("Detail pesanan gagal disimpan.");
            }
        }

        // Kosongkan keranjang
        $_SESSION['keranjang'] = [];
        $_SESSION['catatan'] = [];

        header("Location: checkout.php?sukses=" . $pesanan_id);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Café Palem58 - Pesanan</title>

    <link rel="stylesheet" href="style.css">

    <style>

        .qris-box {
            background: #f7f5f2;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }

        .qris-image-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin: 15px auto;
            max-width: 300px;
        }

        .qris-image {
            display: block;
            width: 100%;
            max-width: 250px;
            height: auto;
            margin: 15px auto;
            border-radius: 10px;
        }

        .info-box {
            background: #f7f5f2;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
        }

        .info-box p {
            margin: 10px 0;
        }

        .status-box {
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0 20px;
            text-align: center;
            background: #fff3cd;
        }

        .status-lunas {
            background: #e4f4e8;
            color: #245b34;
        }

        .btn-struk {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 13px;
            margin: 12px 0;
            background: #4b2e20;
            color: white;
            text-decoration: none;
            text-align: center;
            border-radius: 8px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .btn-struk:hover {
            opacity: .9;
        }

        .pilihan-pesanan {
            background: #f7f5f2;
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
        }

        .pilihan-pesanan label {
            font-weight: bold;
        }

        .jenis-info {
            font-size: 13px;
            color: #777;
            margin-top: 5px;
        }

        #nomor-meja {
            margin-top: 15px;
        }

    </style>

</head>

<body>

<header class="header">

    <div class="header-content">

        <h1>Palém58</h1>
        <p>Caffe and Resto</p>

        <p>
            <?= isset($_GET['sukses'])
                ? 'Pesanan Berhasil'
                : 'Checkout Pesanan' ?>
        </p>

    </div>

</header>

<main class="checkout">

<?php if (isset($_GET['sukses'])) : ?>

    <!-- =====================================
         HALAMAN PESANAN BERHASIL
    ====================================== -->

    <div class="success">

        <div style="font-size:50px;">✅</div>

        <h2>Pesanan Berhasil!</h2>

        <p>Terima kasih, pesanan kamu sudah diterima.</p>

        <div class="info-box">

            <p>Nomor Pesanan:
                <strong>#<?= (int)$pesanan['id_pelanggan'] ?></strong>
            </p>

            <p>Nama:
                <strong>
                    <?= htmlspecialchars($pesanan['nama_pelanggan']) ?>
                </strong>
            </p>

            <p>Jenis Pesanan:
                <strong>
                    <?= htmlspecialchars($pesanan['jenis_pesanan']) ?>
                </strong>
            </p>

            <?php if ($pesanan['jenis_pesanan'] === 'Dine In') : ?>

                <p>Nomor Meja:
                    <strong>
                        <?= htmlspecialchars($pesanan['no_meja']) ?>
                    </strong>
                </p>

            <?php else : ?>

                <p>
                    <strong>Pesanan dibawa pulang.</strong>
                </p>

            <?php endif; ?>

            <p>Total:
                <strong>
                    Rp <?= number_format(
                        (float)$pesanan['total'],
                        0,
                        ',',
                        '.'
                    ) ?>
                </strong>
            </p>

            <p>Metode Pembayaran:
                <strong>
                    <?= htmlspecialchars($pesanan['metode_pembayaran']) ?>
                </strong>
            </p>

            <p>Status Pembayaran:
                <strong>
                    <?= htmlspecialchars($pesanan['status_pembayaran']) ?>
                </strong>
            </p>

            <p>Tanggal:
                <strong>
                    <?= htmlspecialchars($pesanan['tanggal'] ?? '-') ?>
                </strong>
            </p>

        </div>

        <!-- PEMBAYARAN QRIS -->

        <?php if ($pesanan['metode_pembayaran'] === 'QRIS') : ?>

            <div class="qris-box">

                <h3>📱 Pembayaran QRIS</h3>

                <p>Silakan lakukan pembayaran menggunakan QRIS.</p>

                <div class="qris-image-container">

                    <strong>QRIS Café Palem58</strong>

                    <img
                        src="images/Qris.jpeg"
                        alt="QRIS Café Palem58"
                        class="qris-image"
                    >

                    <p style="font-size:14px;">
                        Scan QRIS di atas untuk melakukan pembayaran.
                    </p>

                </div>

                <p style="font-size:14px;">
                    Setelah membayar, tunggu konfirmasi dari kasir.
                </p>

            </div>

        <?php else : ?>

            <div class="status-box">

                <strong>💵 Pembayaran di Kasir</strong>

                <p>Silakan lakukan pembayaran langsung kepada kasir.</p>

            </div>

        <?php endif; ?>

        <!-- STATUS PEMBAYARAN -->

        <?php if ($pesanan['status_pembayaran'] === 'Sudah Dibayar') : ?>

            <div class="status-box status-lunas">

                <strong>✅ Pembayaran sudah dikonfirmasi!</strong>

                <p>Struk pesanan kamu sudah tersedia.</p>

            </div>

            <a
                class="btn-struk"
                href="bill.php?id=<?= (int)$pesanan['id_pelanggan'] ?>"
                target="_blank"
                rel="noopener"
            >
                Cetak Struk
            </a>

        <?php else : ?>

            <div class="status-box">

                <strong>Status Pesanan</strong>

                <p><?= htmlspecialchars($pesanan['status']) ?></p>

                <p>
                    Struk dapat dicetak setelah kasir mengonfirmasi pembayaran.
                </p>

            </div>

            <button
                type="button"
                class="btn-struk"
                onclick="location.reload()"
            >
                Periksa Status Pembayaran
            </button>

        <?php endif; ?>

        <a href="index.php" class="btn-secondary">
            Kembali ke Menu
        </a>

    </div>

<?php else : ?>

    <!-- =====================================
         FORM CHECKOUT
    ====================================== -->

    <h2>Data Pemesan</h2>

    <form method="POST">

        <label>Nama</label>

        <input
            type="text"
            name="nama"
            placeholder="Masukkan nama kamu"
            required
        >

        <!-- JENIS PESANAN -->

        <div class="pilihan-pesanan">

            <label>Jenis Pesanan</label>

            <select name="jenis_pesanan" id="jenis_pesanan" required>

                <option value="">
                    -- Pilih Jenis Pesanan --
                </option>

                <option value="Dine In">
                    🍽️ Dine In
                </option>

                <option value="Take Away">
                    🛍️ Take Away
                </option>

            </select>

            <p class="jenis-info">
                Pilih makan di tempat atau dibawa pulang.
            </p>

        </div>

        <!-- NOMOR MEJA -->

        <div id="nomor-meja">

            <label>Nomor Meja</label>

            <input
                type="text"
                name="meja"
                id="meja"
                placeholder="Contoh: 05"
            >

        </div>

        <!-- METODE PEMBAYARAN -->

        <label>Metode Pembayaran</label>

        <select
            name="metode_pembayaran"
            id="metode_pembayaran"
            required
        >

            <option value="">
                -- Pilih Pembayaran --
            </option>

            <option value="Kasir">
                💵 Bayar di Kasir
            </option>

            <option value="QRIS">
                📱 QRIS
            </option>

        </select>

        <!-- INFORMASI QRIS -->

        <div id="qris-info" class="qris-box" style="display:none;">

            <h3>📱 Pembayaran QRIS</h3>

            <p>Pembayaran dilakukan menggunakan QRIS.</p>

            <div class="qris-image-container">

                <strong>QRIS Café Palem58</strong>

                <img
                    src="images/Qris.jpeg"
                    alt="QRIS Café Palem58"
                    class="qris-image"
                >

                <p style="font-size:14px;">
                    Scan QRIS di atas untuk melakukan pembayaran.
                </p>

            </div>

        </div>

        <!-- TOTAL PESANAN -->

        <div class="checkout-total">

            <span>Total Pesanan</span>

            <strong>
                Rp <?= number_format($total, 0, ',', '.') ?>
            </strong>

        </div>

        <button
            type="submit"
            name="pesan"
            class="btn-main full"
        >
            Buat Pesanan
        </button>

    </form>

<?php endif; ?>

</main>

<!-- =====================================
     JAVASCRIPT
====================================== -->

<script>

// Pengaturan QRIS

const metodePembayaran =
    document.getElementById('metode_pembayaran');

const qrisInfo =
    document.getElementById('qris-info');

if (metodePembayaran && qrisInfo) {

    metodePembayaran.addEventListener('change', function () {

        qrisInfo.style.display =
            this.value === 'QRIS' ? 'block' : 'none';

    });

}


// Pengaturan Dine In dan Take Away

const jenisPesanan =
    document.getElementById('jenis_pesanan');

const nomorMeja =
    document.getElementById('nomor-meja');

const inputMeja =
    document.getElementById('meja');

if (jenisPesanan && nomorMeja && inputMeja) {

    function aturJenisPesanan() {

        if (jenisPesanan.value === 'Dine In') {

            nomorMeja.style.display = 'block';
            inputMeja.required = true;

        } else {

            nomorMeja.style.display = 'none';
            inputMeja.required = false;
            inputMeja.value = '';

        }

    }

    jenisPesanan.addEventListener(
        'change',
        aturJenisPesanan
    );

    aturJenisPesanan();

}

</script>

</body>
</html>
