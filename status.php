<?php
include "config.php";

// Cek apakah ada ID pesanan
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = intval($_GET['id']);

// Ambil data pesanan
$query = mysqli_query(
    $conn,
    "SELECT * FROM pesanan WHERE id_pelanggan = $id"
);

$pesanan = mysqli_fetch_assoc($query);

// Kalau pesanan tidak ditemukan
if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Status Pesanan - Café Palem58</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f3f1;
            color: #333;
        }

        .header {
            background: #3e2723;
            color: white;
            text-align: center;
            padding: 35px 20px;
        }

        .header h1 {
            margin: 0;
            font-size: 32px;
        }

        .header p {
            margin-top: 8px;
            font-size: 18px;
        }

        .container {
            width: 90%;
            max-width: 650px;
            margin: 35px auto;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
        }

        .order-number {
            text-align: center;
            margin-bottom: 25px;
        }

        .order-number p {
            margin: 0;
            color: #777;
        }

        .order-number h2 {
            margin: 8px 0;
            font-size: 32px;
            color: #3e2723;
        }

        .info {
            background: #f7f5f2;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .info p {
            margin: 10px 0;
        }

        .status-box {
            text-align: center;
            padding: 25px;
            border-radius: 12px;
            background: #fff3cd;
            margin-bottom: 25px;
        }

        .status-box .icon {
            font-size: 45px;
        }

        .status-box h3 {
            margin: 10px 0;
            color: #5d4037;
        }

        .status-box p {
            margin: 0;
            font-size: 18px;
            font-weight: bold;
        }

        .progress {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 30px 0;
            position: relative;
        }

        .progress-line {
            position: absolute;
            top: 20px;
            left: 12%;
            right: 12%;
            height: 4px;
            background: #ddd;
            z-index: 1;
        }

        .step {
            position: relative;
            z-index: 2;
            text-align: center;
            width: 30%;
        }

        .circle {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #ddd;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: auto;
            font-weight: bold;
        }

        .step.active .circle {
            background: #6d4c41;
        }

        .step p {
            font-size: 13px;
            margin-top: 8px;
        }

        .total {
            display: flex;
            justify-content: space-between;
            font-size: 18px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }

        .total strong {
            color: #3e2723;
        }

        .btn {
            display: block;
            text-align: center;
            text-decoration: none;
            background: #5d4037;
            color: white;
            padding: 13px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .btn:hover {
            background: #3e2723;
        }

    </style>

</head>


<body>


<header class="header">

    <h1>Café Palem58</h1>

    <p>Status Pesanan</p>

</header>


<div class="container">

    <div class="card">


        <div class="order-number">

            <p>Nomor Pesanan</p>

            <h2>
                #<?php echo $pesanan['id_pelanggan']; ?>
            </h2>

        </div>


        <div class="info">

            <p>
                <strong>Nama:</strong>
                <?php
                echo htmlspecialchars(
                    $pesanan['nama_pelanggan']
                );
                ?>
            </p>

            <p>
                <strong>Nomor Meja:</strong>
                <?php
                echo htmlspecialchars(
                    $pesanan['no_meja']
                );
                ?>
            </p>

            <p>
                <strong>Tanggal:</strong>
                <?php echo $pesanan['tanggal']; ?>
            </p>

        </div>


        <?php

        $status = strtolower(
            trim($pesanan['status'])
        );

        ?>


        <div class="status-box">

            <?php if ($status == 'menunggu') : ?>

                <div class="icon">🕐</div>

                <h3>Pesanan Menunggu</h3>

                <p>Pesanan kamu sedang menunggu diproses.</p>


            <?php elseif ($status == 'diproses') : ?>

                <div class="icon">👨‍🍳</div>

                <h3>Pesanan Diproses</h3>

                <p>Pesanan kamu sedang dibuat.</p>


            <?php elseif ($status == 'selesai') : ?>

                <div class="icon">✅</div>

                <h3>Pesanan Selesai</h3>

                <p>Pesanan kamu sudah selesai.</p>


            <?php else : ?>

                <div class="icon">🕐</div>

                <h3>
                    <?php echo htmlspecialchars(
                        $pesanan['status']
                    ); ?>
                </h3>

                <p>Status pesanan kamu.</p>

            <?php endif; ?>

        </div>


        <!-- PROGRESS STATUS -->

        <div class="progress">

            <div class="progress-line"></div>


            <div
                class="step
                <?php
                if (
                    $status == 'menunggu' ||
                    $status == 'diproses' ||
                    $status == 'selesai'
                ) {
                    echo 'active';
                }
                ?>"
            >

                <div class="circle">1</div>

                <p>Menunggu</p>

            </div>


            <div
                class="step
                <?php
                if (
                    $status == 'diproses' ||
                    $status == 'selesai'
                ) {
                    echo 'active';
                }
                ?>"
            >

                <div class="circle">2</div>

                <p>Diproses</p>

            </div>


            <div
                class="step
                <?php
                if ($status == 'selesai') {
                    echo 'active';
                }
                ?>"
            >

                <div class="circle">3</div>

                <p>Selesai</p>

            </div>

        </div>


        <div class="total">

            <span>Total Pesanan</span>

            <strong>
                Rp
                <?php
                echo number_format(
                    $pesanan['total'],
                    0,
                    ',',
                    '.'
                );
                ?>
            </strong>

        </div>


        <a
            href="index.php"
            class="btn"
        >
            Kembali ke Menu
        </a>


    </div>

</div>


</body>

</html>