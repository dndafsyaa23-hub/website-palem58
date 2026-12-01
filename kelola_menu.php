
<?php
require_once "auth.php";

$pesan = "";
$error = "";

// ===============================
// PROSES TAMBAH / EDIT MENU
// ===============================
if (isset($_POST['simpan'])) {
    $id = intval($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $harga = intval($_POST['harga'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $status = $_POST['status'] ?? 'Tersedia';

    if (
        $nama === '' ||
        $kategori === '' ||
        $harga <= 0 ||
        !in_array($status, ['Tersedia', 'Sold Out'], true)
    ) {
        $error = "Data menu belum lengkap atau tidak valid.";
    } else {
        $gambar = trim($_POST['gambar_lama'] ?? '');

        // Upload gambar jika ada file baru
        if (
            isset($_FILES['gambar']) &&
            $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
                $error = "Gagal mengunggah gambar.";
            } elseif ($_FILES['gambar']['size'] > 3 * 1024 * 1024) {
                $error = "Ukuran gambar maksimal 3 MB.";
            } else {
                $infoGambar = getimagesize($_FILES['gambar']['tmp_name']);

                if ($infoGambar === false) {
                    $error = "File yang diunggah bukan gambar yang valid.";
                } else {
                    $mime = $infoGambar['mime'];
                    $ekstensiValid = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($ekstensiValid[$mime])) {
                        $error = "Format gambar harus JPG, PNG, atau WEBP.";
                    } else {
                        $folder = __DIR__ . "/images/";

                        if (!is_dir($folder)) {
                            $error = "Folder images tidak ditemukan.";
                        } else {
                            $namaFile = uniqid('menu_', true) . '.' . $ekstensiValid[$mime];

                            if (move_uploaded_file(
                                $_FILES['gambar']['tmp_name'],
                                $folder . $namaFile
                            )) {
                                $gambar = $namaFile;
                            } else {
                                $error = "Gambar gagal disimpan ke folder images.";
                            }
                        }
                    }
                }
            }
        }

        if ($error === '' && $gambar === '') {
            $error = "Silakan pilih gambar menu.";
        }

        if ($error === '') {
            if ($id > 0) {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE menu
                     SET nama=?, kategori=?, harga=?, deskripsi=?, gambar=?, status=?
                     WHERE id=?"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssisssi",
                    $nama,
                    $kategori,
                    $harga,
                    $deskripsi,
                    $gambar,
                    $status,
                    $id
                );
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO menu
                     (nama, kategori, harga, deskripsi, gambar, status)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssisss",
                    $nama,
                    $kategori,
                    $harga,
                    $deskripsi,
                    $gambar,
                    $status
                );
            }

            if (mysqli_stmt_execute($stmt)) {
                header("Location: kelola_menu.php?berhasil=1");
                exit;
            } else {
                $error = "Menu gagal disimpan. Periksa kembali database.";
            }
        }
    }
}

// ===============================
// PROSES HAPUS MENU
// ===============================
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);

    // Cek apakah menu pernah digunakan dalam pesanan
    $cek = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS jumlah
         FROM detail_pesanan
         WHERE menu_id=?"
    );

    mysqli_stmt_bind_param($cek, "i", $id);
    mysqli_stmt_execute($cek);
    $hasilCek = mysqli_stmt_get_result($cek);
    $dataCek = mysqli_fetch_assoc($hasilCek);

    if ((int)$dataCek['jumlah'] > 0) {
        header("Location: kelola_menu.php?gagal=terpakai");
        exit;
    }

    $hapus = mysqli_prepare($conn, "DELETE FROM menu WHERE id=?");
    mysqli_stmt_bind_param($hapus, "i", $id);

    if (mysqli_stmt_execute($hapus)) {
        header("Location: kelola_menu.php?berhasil=hapus");
        exit;
    } else {
        header("Location: kelola_menu.php?gagal=hapus");
        exit;
    }
}

// ===============================
// AMBIL DATA MENU UNTUK EDIT
// ===============================
$editMenu = null;

if (isset($_GET['edit'])) {
    $idEdit = intval($_GET['edit']);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM menu WHERE id=?"
    );

    mysqli_stmt_bind_param($stmt, "i", $idEdit);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $editMenu = mysqli_fetch_assoc($hasil);
}

// ===============================
// AMBIL SEMUA MENU
// ===============================
$query = mysqli_query(
    $conn,
    "SELECT * FROM menu ORDER BY kategori, nama"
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
    <title>Kelola Menu - Palém58</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .kelola {
            max-width: 1100px;
            margin: auto;
            padding: 25px 16px;
        }

        .menu-form {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.08);
            margin: 20px 0;
        }

        .menu-form input,
        .menu-form select,
        .menu-form textarea {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 11px;
            margin: 7px 0 15px;
            border: 1px solid #ddd;
            border-radius: 7px;
        }

        .menu-form button {
            background: #4b2e20;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 7px;
            cursor: pointer;
        }

        .tabel-menu {
            width: 100%;
            overflow-x: auto;
        }

        .tabel-menu table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
            background: white;
        }

        .tabel-menu th,
        .tabel-menu td {
            padding: 11px;
            border: 1px solid #eee;
            text-align: left;
        }

        .tabel-menu th {
            background: #4b2e20;
            color: white;
        }

        .foto-menu {
            width: 65px;
            height: 65px;
            object-fit: cover;
            border-radius: 7px;
        }

        .aksi a {
            display: inline-block;
            padding: 7px 10px;
            margin: 3px;
            border-radius: 5px;
            text-decoration: none;
            color: white;
        }

        .edit {
            background: #987044;
        }

        .hapus {
            background: #a94442;
        }

        .tersedia {
            color: #287444;
            font-weight: bold;
        }

        .soldout {
            color: #a94442;
            font-weight: bold;
        }

        .pesan {
            padding: 12px;
            margin: 12px 0;
            background: #e4f4e8;
            border-radius: 7px;
        }

        .error {
            padding: 12px;
            margin: 12px 0;
            background: #ffe5e5;
            color: #a94442;
            border-radius: 7px;
        }

        .kembali {
            display: inline-block;
            margin-bottom: 12px;
            color: #4b2e20;
        }
    </style>
</head>

<body>

<header class="header">
    <div class="header-content">
        <h1>Palém58</h1>
        <p>Caffe and Resto</p>
        <p>Kelola Menu</p>
    </div>
</header>

<main class="kelola">

    <a href="admin.php" class="kembali">← Kembali ke Admin</a>

    <h2>Kelola Menu Café</h2>

    <?php if (isset($_GET['berhasil'])) : ?>
        <div class="pesan">
            <?php
            if ($_GET['berhasil'] === 'hapus') {
                echo "Menu berhasil dihapus.";
            } else {
                echo "Menu berhasil disimpan.";
            }
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['gagal'])) : ?>
        <div class="error">
            <?php
            if ($_GET['gagal'] === 'terpakai') {
                echo "Menu tidak bisa dihapus karena sudah pernah masuk ke pesanan. Ubah statusnya menjadi Sold Out saja.";
            } else {
                echo "Menu gagal dihapus.";
            }
            ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== '') : ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <section class="menu-form">

        <h3>
            <?= $editMenu ? 'Edit Menu' : 'Tambah Menu Baru' ?>
        </h3>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="id"
                value="<?= (int)($editMenu['id'] ?? 0) ?>"
            >

            <input
                type="hidden"
                name="gambar_lama"
                value="<?= htmlspecialchars($editMenu['gambar'] ?? '') ?>"
            >

            <label>Nama Menu</label>
            <input
                type="text"
                name="nama"
                value="<?= htmlspecialchars($editMenu['nama'] ?? '') ?>"
                required
            >

            <label>Kategori</label>
            <select name="kategori" required>
                <option value="">-- Pilih Kategori --</option>

                <?php foreach (['Makanan', 'Coffee', 'Non-Coffee'] as $kategori) : ?>
                    <option
                        value="<?= $kategori ?>"
                        <?= (($editMenu['kategori'] ?? '') === $kategori) ? 'selected' : '' ?>
                    >
                        <?= $kategori ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Harga</label>
            <input
                type="number"
                name="harga"
                min="1"
                value="<?= htmlspecialchars($editMenu['harga'] ?? '') ?>"
                required
            >

            <label>Deskripsi</label>
            <textarea name="deskripsi" rows="3"><?= htmlspecialchars($editMenu['deskripsi'] ?? '') ?></textarea>

            <label>Foto Menu</label>
            <input
                type="file"
                name="gambar"
                accept="image/jpeg,image/png,image/webp"
                <?= $editMenu ? '' : 'required' ?>
            >

            <?php if (!empty($editMenu['gambar'])) : ?>
                <p>Foto saat ini:</p>
                <img
                    src="images/<?= rawurlencode($editMenu['gambar']) ?>"
                    class="foto-menu"
                    alt="Foto menu"
                >
            <?php endif; ?>

            <label>Status Menu</label>
            <select name="status" required>
                <option
                    value="Tersedia"
                    <?= (($editMenu['status'] ?? 'Tersedia') === 'Tersedia') ? 'selected' : '' ?>
                >
                    Tersedia
                </option>

                <option
                    value="Sold Out"
                    <?= (($editMenu['status'] ?? '') === 'Sold Out') ? 'selected' : '' ?>
                >
                    Sold Out
                </option>
            </select>

            <button type="submit" name="simpan">
                <?= $editMenu ? 'Simpan Perubahan' : 'Tambah Menu' ?>
            </button>

            <?php if ($editMenu) : ?>
                <a href="kelola_menu.php">Batal Edit</a>
            <?php endif; ?>

        </form>
    </section>

    <h3>Daftar Menu</h3>

    <div class="tabel-menu">
        <table>
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($menu = mysqli_fetch_assoc($query)) : ?>
                    <tr>
                        <td>
                            <img
                                src="images/<?= rawurlencode($menu['gambar']) ?>"
                                class="foto-menu"
                                alt="Foto menu"
                            >
                        </td>

                        <td><?= htmlspecialchars($menu['nama']) ?></td>
                        <td><?= htmlspecialchars($menu['kategori']) ?></td>

                        <td>
                            Rp <?= number_format((float)$menu['harga'], 0, ',', '.') ?>
                        </td>

                        <td>
                            <?php if ($menu['status'] === 'Sold Out') : ?>
                                <span class="soldout">Sold Out</span>
                            <?php else : ?>
                                <span class="tersedia">Tersedia</span>
                            <?php endif; ?>
                        </td>

                        <td class="aksi">
                            <a
                                class="edit"
                                href="kelola_menu.php?edit=<?= (int)$menu['id'] ?>"
                            >
                                Edit
                            </a>

                            <a
                                class="hapus"
                                href="kelola_menu.php?hapus=<?= (int)$menu['id'] ?>"
                                onclick="return confirm('Yakin ingin menghapus menu ini?')"
                            >
                                Hapus
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

</main>

</body>
</html>
