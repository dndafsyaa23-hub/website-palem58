<?php

include "config.php";


/* =========================
   BUAT SESSION KERANJANG
========================= */

if (!isset($_SESSION['keranjang'])) {

    $_SESSION['keranjang'] = [];

}


/* =========================
   BUAT SESSION CATATAN
========================= */

if (!isset($_SESSION['catatan'])) {

    $_SESSION['catatan'] = [];

}


/* =========================
   TAMBAH MENU
========================= */

if (isset($_GET['tambah'])) {


    $id = intval($_GET['tambah']);


    /* Tambahkan jumlah */

    if (isset($_SESSION['keranjang'][$id])) {

        $_SESSION['keranjang'][$id]++;

    } else {

        $_SESSION['keranjang'][$id] = 1;

    }


    /* Simpan catatan */

    if (isset($_GET['catatan'])) {

        $_SESSION['catatan'][$id] =
            trim($_GET['catatan']);

    }


    header("Location: keranjang.php");

    exit;

}


/* =========================
   KURANGI
========================= */

if (isset($_GET['kurang'])) {


    $id = intval($_GET['kurang']);


    if (isset($_SESSION['keranjang'][$id])) {


        $_SESSION['keranjang'][$id]--;


        if ($_SESSION['keranjang'][$id] <= 0) {


            unset($_SESSION['keranjang'][$id]);


            /* Hapus catatan */

            unset($_SESSION['catatan'][$id]);

        }

    }


    header("Location: keranjang.php");

    exit;

}


/* =========================
   HAPUS
========================= */

if (isset($_GET['hapus'])) {


    $id = intval($_GET['hapus']);


    unset($_SESSION['keranjang'][$id]);


    /* Hapus catatan */

    unset($_SESSION['catatan'][$id]);


    header("Location: keranjang.php");

    exit;

}


$total = 0;

?>

<!DOCTYPE html>

<html lang="id">


<head>


    <meta charset="UTF-8">


    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <title>
        Keranjang - Café Palem58
    </title>


    <link
        rel="stylesheet"
        href="style.css"
    >


    <style>

        .cart-note {
            margin-top: 10px;
            padding: 10px 12px;
            background: #f7f5f2;
            border-radius: 8px;
            font-size: 14px;
            color: #555;
        }

        .cart-note strong {
            color: #4b2e20;
        }

    </style>


</head>


<body>


<header class="header">


    <div class="header-content">


        <h1>Palém58</h1>

        <p>Caffe and Resto</p>


        <p>
            Keranjang Pesanan
        </p>


    </div>


</header>


<main class="cart-page">


    <h2>
        🛒 Keranjang Kamu
    </h2>


    <?php if (empty($_SESSION['keranjang'])) : ?>


        <div class="empty-cart">


            <h3>
                Keranjang masih kosong 😭
            </h3>


            <p>
                Yuk pilih menu dulu.
            </p>


            <a
                href="index.php"
                class="btn-main"
            >
                Kembali ke Menu
            </a>


        </div>


    <?php else : ?>


        <?php foreach ($_SESSION['keranjang'] as $id => $jumlah) : ?>


            <?php


            $id = intval($id);


            $result = mysqli_query(
                $conn,
                "SELECT * FROM menu WHERE id = $id"
            );


            $menu = mysqli_fetch_assoc($result);


            if (!$menu) {
                continue;
            }


            $subtotal =
                $menu['harga'] * $jumlah;


            $total += $subtotal;


            /* Ambil catatan */

            $catatan = '';

            if (
                isset($_SESSION['catatan'][$id])
            ) {

                $catatan =
                    $_SESSION['catatan'][$id];

            }


            ?>


            <div class="cart-item">


                <img
                    src="images/<?php echo htmlspecialchars($menu['gambar']); ?>"
                    alt="<?php echo htmlspecialchars($menu['nama']); ?>"
                >


                <div class="cart-info">


                    <h3>

                        <?php
                        echo htmlspecialchars(
                            $menu['nama']
                        );
                        ?>

                    </h3>


                    <p>

                        Rp
                        <?php
                        echo number_format(
                            $menu['harga'],
                            0,
                            ',',
                            '.'
                        );
                        ?>

                    </p>


                    <div class="quantity">


                        <a
                            href="keranjang.php?kurang=<?php echo $id; ?>"
                        >
                            −
                        </a>


                        <span>

                            <?php
                            echo $jumlah;
                            ?>

                        </span>


                        <a
                            href="keranjang.php?tambah=<?php echo $id; ?>"
                        >
                            +
                        </a>


                    </div>


                    <strong>

                        Rp
                        <?php
                        echo number_format(
                            $subtotal,
                            0,
                            ',',
                            '.'
                        );
                        ?>

                    </strong>


                    <!-- =====================
                         CATATAN
                    ====================== -->

                    <?php if (!empty($catatan)) : ?>


                        <div class="cart-note">


                            <strong>
                                📝 Catatan:
                            </strong>


                            <br>


                            <?php
                            echo htmlspecialchars(
                                $catatan
                            );
                            ?>


                        </div>


                    <?php endif; ?>


                    <br>


                    <a
                        class="delete"
                        href="keranjang.php?hapus=<?php echo $id; ?>"
                    >
                        Hapus
                    </a>


                </div>


            </div>


        <?php endforeach; ?>


        <div class="total-box">


            <span>
                Total
            </span>


            <strong>

                Rp
                <?php
                echo number_format(
                    $total,
                    0,
                    ',',
                    '.'
                );
                ?>

            </strong>


        </div>


        <div class="cart-buttons">


            <a
                href="index.php"
                class="btn-secondary"
            >
                ← Tambah Menu
            </a>


            <a
                href="checkout.php"
                class="btn-main"
            >
                Lanjut Pesan →
            </a>


        </div>


    <?php endif; ?>


</main>


</body>

</html>