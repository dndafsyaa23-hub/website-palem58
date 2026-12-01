
<?php
require_once "auth.php";

// =====================================
// CEK NOMOR PESANAN
// =====================================

if (!isset($_GET['id'])) {
    die("Nomor pesanan tidak ditemukan.");
}

$pesanan_id = intval($_GET['id']);

// =====================================
// AMBIL DATA PESANAN
// =====================================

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

// =====================================
// AMBIL DETAIL PESANAN + CATATAN
// =====================================

$stmt_detail = mysqli_prepare(
    $conn,
    "SELECT
        menu.nama AS nama_menu,
        detail_pesanan.jumlah,
        detail_pesanan.harga,
        detail_pesanan.catatan
    FROM detail_pesanan
    LEFT JOIN menu
        ON menu.id = detail_pesanan.menu_id
    WHERE detail_pesanan.pesanan_id = ?"
);

mysqli_stmt_bind_param($stmt_detail, "i", $pesanan_id);
mysqli_stmt_execute($stmt_detail);

$detail_result = mysqli_stmt_get_result($stmt_detail);

$daftar_menu = [];
while ($item = mysqli_fetch_assoc($detail_result)) {
    $daftar_menu[] = $item;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tiket Pesanan - Palém58</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            background: #F3E7D7;
            font-family: Arial, sans-serif;
            color: #4B2E20;
        }

        .ticket {
            max-width: 500px;
            margin: auto;
            padding: 28px;
            background: #fff;
            border: 1px solid #d8c4ad;
            border-radius: 12px;
        }

        .header-ticket {
            text-align: center;
            border-bottom: 2px dashed #8B6245;
            padding-bottom: 15px;
            margin-bottom: 18px;
        }

        .header-ticket h1 {
            margin: 0;
            font-size: 28px;
            color: #4B2E20;
        }

        .header-ticket p {
            margin: 5px 0;
            color: #8B6245;
        }

        .judul-ticket {
            text-align: center;
            font-weight: bold;
            font-size: 18px;
            margin: 15px 0;
        }

        .info {
            margin-bottom: 18px;
            font-size: 14px;
        }

        .info p {
            margin: 8px 0;
        }

        .menu-section {
            border-top: 1px dashed #8B6245;
            border-bottom: 1px dashed #8B6245;
            padding: 15px 0;
        }

        .menu-item {
            margin-bottom: 16px;
        }

        .menu-item:last-child {
            margin-bottom: 0;
        }

        .menu-name {
            font-weight: bold;
            font-size: 15px;
        }

        .menu-detail {
            display: flex;
            justify-content: space-between;
            margin-top: 5px;
            font-size: 14px;
        }

        .catatan {
            background: #F3E7D7;
            padding: 9px 11px;
            margin-top: 8px;
            border-radius: 6px;
            font-size: 13px;
            color: #4B2E20;
        }

        .catatan strong {
            color: #8B6245;
        }

        .total {
            text-align: right;
            font-weight: bold;
            margin-top: 15px;
            font-size: 15px;
        }

        .footer-ticket {
            text-align: center;
            margin-top: 22px;
            padding-top: 15px;
            border-top: 2px dashed #8B6245;
            font-size: 13px;
        }

        .btn-print {
            display: block;
            max-width: 500px;
            width: 100%;
            margin: 20px auto;
            padding: 13px;
            border: none;
            border-radius: 8px;
            background: #4B2E20;
            color: white;
            font-weight: bold;
            cursor: pointer;
            font-size: 15px;
        }

        .btn-print:hover {
            background: #8B6245;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .ticket {
                border: none;
                border-radius: 0;
                max-width: 100%;
            }

            .btn-print {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="ticket">

    <div class="header-ticket">
        <h1>Palém58</h1>
        <p>Caffe and Resto</p>
        <p>Tiket Internal Pesanan</p>
    </div>

    <div class="judul-ticket">
        TIKET PESANAN #<?= (int)$pesanan['id_pelanggan'] ?>
    </div>

    <div class="info">

        <p>
            <strong>Nama Pelanggan:</strong>
            <?= htmlspecialchars($pesanan['nama_pelanggan']) ?>
        </p>

        <p>
            <strong>Nomor Meja:</strong>
            <?= htmlspecialchars($pesanan['no_meja']) ?>
        </p>

        <p>
            <strong>Tanggal:</strong>
            <?= htmlspecialchars($pesanan['tanggal'] ?? '-') ?>
        </p>

        <p>
            <strong>Status Pesanan:</strong>
            <?= htmlspecialchars($pesanan['status']) ?>
        </p>

        <p>
            <strong>Metode Pembayaran:</strong>
            <?= htmlspecialchars($pesanan['metode_pembayaran']) ?>
        </p>

    </div>

    <div class="menu-section">

        <strong>DAFTAR MENU</strong>

        <br><br>

        <?php if (count($daftar_menu) > 0) : ?>

            <?php foreach ($daftar_menu as $item) : ?>

                <div class="menu-item">

                    <div class="menu-name">
                        <?= htmlspecialchars($item['nama_menu'] ?? 'Menu tidak ditemukan') ?>
                    </div>

                    <div class="menu-detail">
                        <span>
                            Jumlah: <?= (int)$item['jumlah'] ?>
                        </span>

                        <span>
                            Rp <?= number_format(
                                (float)$item['harga'] * (int)$item['jumlah'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </span>
                    </div>

                    <?php if (!empty($item['catatan'])) : ?>

                        <div class="catatan">
                            <strong>Catatan Pelanggan:</strong><br>
                            <?= nl2br(htmlspecialchars($item['catatan'])) ?>
                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else : ?>

            <p>Detail menu tidak ditemukan.</p>

        <?php endif; ?>

    </div>

    <div class="total">
        Total Pesanan:
        Rp <?= number_format(
            (float)$pesanan['total'],
            0,
            ',',
            '.'
        ) ?>
    </div>

    <div class="footer-ticket">
        <strong>Palém58 - Caffe and Resto</strong>
        <p>Tiket ini digunakan untuk keperluan karyawan.</p>
        <p>Bukan bukti pembayaran pelanggan.</p>
    </div>

</div>

<button class="btn-print" onclick="window.print()">
    Cetak Tiket Pesanan
</button>

</body>
</html>
