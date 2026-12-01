<?php
include "config.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    die("Nomor pesanan tidak valid.");
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM pesanan WHERE id_pelanggan = ?"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($result);

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

if (strtolower(trim($pesanan['status_pembayaran'])) !== 'sudah dibayar') {
    die("Struk belum tersedia. Pembayaran belum dikonfirmasi oleh kasir.");
}

$sql = mysqli_prepare(
    $conn,
    "SELECT dp.jumlah AS jumlah_pesanan,
            dp.harga AS harga_pesanan,
            m.*
     FROM detail_pesanan dp
     JOIN menu m ON m.id = dp.menu_id
     WHERE dp.pesanan_id = ?"
);

mysqli_stmt_bind_param($sql, "i", $id);
mysqli_stmt_execute($sql);
$detail = mysqli_stmt_get_result($sql);

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
}

function namaMenu($menu) {
    foreach (['nama_menu', 'nama', 'menu', 'nama_produk'] as $kolom) {
        if (isset($menu[$kolom]) && $menu[$kolom] !== '') {
            return $menu[$kolom];
        }
    }
    return 'Menu #' . ($menu['id'] ?? '');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Café Palém58</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 25px 12px;
            background: #f3e7d7;
            color: #38271d;
            font-family: Arial, sans-serif;
        }

        .struk {
            width: 100%;
            max-width: 420px;
            margin: auto;
            padding: 25px;
            background: white;
            border-radius: 12px;
        }

        .header-struk {
            text-align: center;
            border-bottom: 1px dashed #8b7565;
            padding-bottom: 16px;
            margin-bottom: 16px;
        }

        h1 {
            margin: 0 0 5px;
            color: #4b2e20;
        }

        .info p {
            margin: 8px 0;
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            margin-top: 18px;
        }

        th, td {
            padding: 9px 3px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th:last-child, td:last-child {
            text-align: right;
        }

        .total {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding-top: 16px;
            font-weight: bold;
            font-size: 17px;
        }

        .lunas {
            text-align: center;
            margin: 18px 0;
            padding: 10px;
            border: 1px solid #4b8060;
            border-radius: 8px;
            color: #28613b;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            font-size: 12px;
            margin-top: 22px;
            color: #76665b;
        }

        .tombol {
            display: block;
            width: 100%;
            max-width: 420px;
            margin: 12px auto;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: #4b2e20;
            color: white;
            font-size: 15px;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
        }

        @media print {
            body { background: white; padding: 0; }
            .struk { max-width: none; padding: 10px; }
            .tombol { display: none; }
        }
    </style>
</head>

<body>

<div class="struk">
    <div class="header-struk">
        <h1>Palém58</h1>
        <p>Caffe and Resto</p>
        <p>STRUK PEMBAYARAN</p>
    </div>

    <div class="info">
        <p>Nomor Pesanan:
            <strong>#<?= (int)$pesanan['id_pelanggan'] ?></strong>
        </p>
        <p>Nama: <?= htmlspecialchars($pesanan['nama_pelanggan']) ?></p>
        <p>Nomor Meja: <?= htmlspecialchars($pesanan['no_meja']) ?></p>
        <p>Metode Pembayaran:
            <?= htmlspecialchars($pesanan['metode_pembayaran']) ?>
        </p>
        <p>Tanggal: <?= htmlspecialchars($pesanan['tanggal'] ?? '-') ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Menu</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $jumlah_item = 0;

        while ($item = mysqli_fetch_assoc($detail)):
            $jumlah_item += (int)$item['jumlah_pesanan'];
            $subtotal = (float)$item['harga_pesanan']
                      * (int)$item['jumlah_pesanan'];
        ?>
            <tr>
                <td><?= htmlspecialchars(namaMenu($item)) ?></td>
                <td><?= (int)$item['jumlah_pesanan'] ?></td>
                <td><?= rupiah($subtotal) ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <div class="total">
        <span>Total</span>
        <span><?= rupiah($pesanan['total']) ?></span>
    </div>

    <div class="lunas">PEMBAYARAN SUDAH DIKONFIRMASI</div>

    <div class="footer">
        <p>Terima kasih telah berkunjung ke Palém58.</p>
        <p>Semoga harimu menyenangkan!</p>
    </div>
</div>

<button class="tombol" onclick="window.print()">Cetak Struk</button>
<a class="tombol" href="index.php">Kembali ke Menu</a>

</body>
</html>
