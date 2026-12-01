
<?php
include "config.php";

$query = mysqli_query(
    $conn,
    "SELECT * FROM menu ORDER BY kategori, id"
);

if (!$query) {
    die("Gagal mengambil data menu.");
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Palém58 - Digital Menu</title>

    <link rel="stylesheet" href="style.css">

    <style>
        /* HEADER + LOGO */
        .header {
            background: #4b2e20;
            color: white;
            padding: 16px 20px;
        }

        .header-content {
            max-width: 1100px;
            margin: auto;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
            border-radius: 50%;
            background: white;
            padding: 3px;
            flex-shrink: 0;
        }

        .brand-text h1 {
            margin: 0;
            font-size: 27px;
            line-height: 1.1;
        }

        .brand-text p {
            margin: 3px 0;
            font-size: 14px;
        }

        .brand-text span {
            font-size: 11px;
            opacity: 0.8;
        }

        @media (max-width: 600px) {
            .header {
                padding: 12px 15px;
            }

            .logo {
                width: 45px;
                height: 45px;
            }

            .brand {
                gap: 10px;
            }

            .brand-text h1 {
                font-size: 22px;
            }

            .brand-text p {
                font-size: 12px;
            }

            .brand-text span {
                font-size: 10px;
            }
        }

        /* POPUP CATATAN */
        .note-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.55);
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .note-modal-content {
            background: white;
            width: 100%;
            max-width: 420px;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .note-modal-content h3 {
            margin-bottom: 8px;
            color: #4b2e20;
        }

        .note-menu-name {
            color: #777;
            margin-bottom: 18px;
        }

        .note-modal-content label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .note-modal-content textarea {
            width: 100%;
            min-height: 100px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 10px;
            resize: vertical;
            font-family: inherit;
            box-sizing: border-box;
        }

        .note-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .note-buttons button {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
        }

        .btn-cancel-note {
            background: #eee;
            color: #333;
        }

        .btn-confirm-note {
            background: #4b2e20;
            color: white;
        }

        /* STATUS SOLD OUT */
        .badge-soldout {
            display: inline-block;
            background: #a94442;
            color: white;
            padding: 7px 12px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: bold;
            cursor: not-allowed;
        }
    </style>
</head>

<body>

<header class="header">
    <div class="header-content">

        <div class="brand">

            <img
                src="images/logo.jpeg"
                alt="Logo Palém58"
                class="logo"
>


            <div class="brand-text">
                <h1>Palém58</h1>
                <p>Caffe and Resto</p>
                <span>Digital Menu</span>
            </div>

        </div>

    </div>
</header>

<main>

    <section class="welcome">
        <h2>Selamat Datang</h2>
        <p>Silakan pilih menu favorit kamu.</p>
    </section>

    <div class="category">

        <a href="javascript:void(0)" onclick="filterMenu('semua')">
            Semua
        </a>

        <a href="javascript:void(0)" onclick="filterMenu('Makanan')">
            Makanan
        </a>

        <a href="javascript:void(0)" onclick="filterMenu('Coffee')">
            Coffee
        </a>

        <a href="javascript:void(0)" onclick="filterMenu('Non-Coffee')">
            Non-Coffee
        </a>

    </div>

    <section id="semua">

        <h2 class="section-title">
            Daftar Menu
        </h2>

        <div class="menu-container">

            <?php while ($menu = mysqli_fetch_assoc($query)) : ?>

                <?php
                $namaGambar = trim($menu['gambar']);
                $statusMenu = strtolower(trim((string)($menu['status'] ?? 'tersedia')));
                ?>

                <div
                    class="menu-card"
                    data-category="<?= htmlspecialchars($menu['kategori']) ?>"
                >

                    <img
                        src="/cafe-menu/images/<?= rawurlencode($namaGambar) ?>"
                        alt="<?= htmlspecialchars($menu['nama']) ?>"
                    >

                    <div class="menu-info">

                        <span class="category-label">
                            <?= htmlspecialchars($menu['kategori']) ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($menu['nama']) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($menu['deskripsi']) ?>
                        </p>

                        <div class="menu-bottom">

                            <strong>
                                Rp <?= number_format(
                                    (float)$menu['harga'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </strong>

                            <?php if ($statusMenu === 'sold out') : ?>

                                <span class="badge-soldout">
                                    Sold Out
                                </span>

                            <?php else : ?>

                                <a
                                    class="btn-add"
                                    href="javascript:void(0)"
                                    onclick='bukaCatatan(
                                        <?= (int)$menu['id'] ?>,
                                        <?= htmlspecialchars(
                                            json_encode($menu['nama']),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    )'
                                >
                                    + Tambah
                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>

    </section>

</main>

<!-- TOMBOL KERANJANG -->

<a href="keranjang.php" class="cart-button">

    🛒 Keranjang

    <?php
    $jumlahKeranjang = 0;

    if (isset($_SESSION['keranjang'])) {
        foreach ($_SESSION['keranjang'] as $jumlah) {
            $jumlahKeranjang += $jumlah;
        }
    }
    ?>

    <span><?= $jumlahKeranjang ?></span>

</a>

<!-- POPUP CATATAN -->

<div id="noteModal" class="note-modal">

    <div class="note-modal-content">

        <h3>Tambahkan Catatan</h3>

        <p id="noteMenuName" class="note-menu-name"></p>

        <form
            id="noteForm"
            method="GET"
            action="keranjang.php"
        >

            <input
                type="hidden"
                name="tambah"
                id="noteMenuId"
            >

            <label>Catatan Pesanan</label>

            <textarea
                name="catatan"
                id="noteText"
                placeholder="Contoh: tidak pedas, sambal dipisah, es sedikit..."
            ></textarea>

            <div class="note-buttons">

                <button
                    type="button"
                    class="btn-cancel-note"
                    onclick="tutupCatatan()"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="btn-confirm-note"
                >
                    Tambah ke Keranjang
                </button>

            </div>

        </form>

    </div>

</div>

<script>

    // FILTER MENU
    function filterMenu(kategori) {
        const menu = document.querySelectorAll('.menu-card');

        menu.forEach(function(card) {
            if (
                kategori === 'semua' ||
                card.dataset.category === kategori
            ) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // BUKA POPUP CATATAN
    function bukaCatatan(id, nama) {
        document.getElementById('noteMenuId').value = id;

        document.getElementById('noteMenuName').textContent = nama;

        document.getElementById('noteText').value = '';

        document.getElementById('noteModal').style.display = 'flex';
    }

    // TUTUP POPUP
    function tutupCatatan() {
        document.getElementById('noteModal').style.display = 'none';
    }

    // KLIK AREA LUAR POPUP
    document.getElementById('noteModal').addEventListener(
        'click',
        function(event) {
            if (event.target === this) {
                tutupCatatan();
            }
        }
    );

</script>

</body>
</html>
