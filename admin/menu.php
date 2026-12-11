<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$kolom_menu = [];
try {
    $res_km = mysqli_query($conn, "SHOW COLUMNS FROM menu");
    if ($res_km) {
        while ($c = mysqli_fetch_assoc($res_km)) {
            $kolom_menu[] = $c['Field'];
        }
    }
} catch (Throwable $e) {
}

$col_min = in_array('minimal_order', $kolom_menu) ? 'minimal_order' : (in_array('min_order', $kolom_menu) ? 'min_order' : '');
$col_img = in_array('gambar', $kolom_menu) ? 'gambar' : (in_array('foto', $kolom_menu) ? 'foto' : '');
$col_kat = in_array('kategori', $kolom_menu) ? 'kategori' : '';
$col_des = in_array('deskripsi', $kolom_menu) ? 'deskripsi' : '';

$pesan = '';
$error = '';

if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    if ($id_hapus > 0) {
        if (mysqli_query($conn, "DELETE FROM menu WHERE id_menu = $id_hapus")) {
            $pesan = "Menu berhasil dihapus.";
        } else {
            $error = "Menu tidak dapat dihapus karena sudah terhubung dengan data pesanan.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_menu'])) {
    $id_edit   = (int) ($_POST['id_menu'] ?? 0);
    $nama_menu = mysqli_real_escape_string($conn, trim($_POST['nama_menu'] ?? ''));
    $harga     = (float) ($_POST['harga'] ?? 0);
    $kategori  = mysqli_real_escape_string($conn, trim($_POST['kategori'] ?? 'Paket Nasi'));
    $deskripsi = mysqli_real_escape_string($conn, trim($_POST['deskripsi'] ?? ''));
    $min_order = max(1, (int) ($_POST['minimal_order'] ?? 10));

    $nama_file_gambar = '';
    if ($col_img !== '' && isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $nama_file_gambar = 'menu_' . time() . '_' . rand(100, 999) . '.' . $ext;
            $tujuan = '../assets/img/' . $nama_file_gambar;
            if (!is_dir('../assets/img')) {
                mkdir('../assets/img', 0777, true);
            }
            move_uploaded_file($_FILES['gambar']['tmp_name'], $tujuan);
        }
    }

    if ($nama_menu === '' || $harga <= 0) {
        $error = "Nama menu dan harga wajib diisi dengan benar.";
    } else {
        if ($id_edit > 0) {
            $sets = ["nama_menu = '$nama_menu'", "harga = $harga"];
            if ($col_kat !== '') {
                $sets[] = "$col_kat = '$kategori'";
            }
            if ($col_des !== '') {
                $sets[] = "$col_des = '$deskripsi'";
            }
            if ($col_min !== '') {
                $sets[] = "$col_min = $min_order";
            }
            if ($col_img !== '' && $nama_file_gambar !== '') {
                $sets[] = "$col_img = '$nama_file_gambar'";
            }
            $sql = "UPDATE menu SET " . implode(', ', $sets) . " WHERE id_menu = $id_edit";
            if (mysqli_query($conn, $sql)) {
                $pesan = "Perubahan menu berhasil disimpan.";
            } else {
                $error = "Gagal memperbarui menu.";
            }
        } else {
            $fields = ['nama_menu', 'harga'];
            $values = ["'$nama_menu'", $harga];
            if ($col_kat !== '') {
                $fields[] = $col_kat;
                $values[] = "'$kategori'";
            }
            if ($col_des !== '') {
                $fields[] = $col_des;
                $values[] = "'$deskripsi'";
            }
            if ($col_min !== '') {
                $fields[] = $col_min;
                $values[] = $min_order;
            }
            if ($col_img !== '') {
                $fields[] = $col_img;
                $values[] = "'" . ($nama_file_gambar !== '' ? $nama_file_gambar : 'default.jpg') . "'";
            }
            $sql = "INSERT INTO menu (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
            if (mysqli_query($conn, $sql)) {
                $pesan = "Menu baru berhasil ditambahkan.";
            } else {
                $error = "Gagal menambahkan menu baru.";
            }
        }
    }
}

$data_edit = null;
if (isset($_GET['edit'])) {
    $id_e = (int) $_GET['edit'];
    $q_e = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = $id_e LIMIT 1");
    if ($q_e && mysqli_num_rows($q_e) > 0) {
        $data_edit = mysqli_fetch_assoc($q_e);
    }
}

$daftar_menu = [];
$q_menu = mysqli_query($conn, "SELECT * FROM menu ORDER BY id_menu DESC");
if ($q_menu) {
    while ($m = mysqli_fetch_assoc($q_menu)) {
        $daftar_menu[] = $m;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Menu - Njam Njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=3">
</head>
<body>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div>
                <div class="sidebar-brand">
                    <div class="brand-badge">🍲</div>
                    <div class="brand-text">
                        <strong>Njam Njam</strong>
                        <span>Panel Admin Dapur</span>
                    </div>
                </div>

                <nav class="admin-nav">
                    <a href="dashboard.php" class="admin-nav-link">
                        <span>📊</span>
                        <span>Dashboard</span>
                    </a>
                    <a href="pesanan.php" class="admin-nav-link">
                        <span>🛍️</span>
                        <span>Pesanan Masuk</span>
                    </a>
                    <a href="menu.php" class="admin-nav-link active">
                        <span>🍱</span>
                        <span>Kelola Menu</span>
                    </a>
                    <a href="pesanan.php?filter=jadwal" class="admin-nav-link">
                        <span>📅</span>
                        <span>Jadwal Produksi & Kirim</span>
                    </a>
                    <a href="pelanggan.php" class="admin-nav-link">
                        <span>👥</span>
                        <span>Data Pelanggan</span>
                    </a>
                    <a href="laporan.php" class="admin-nav-link">
                        <span>💰</span>
                        <span>Laporan Keuangan</span>
                    </a>
                </nav>
            </div>

            <a href="../logout.php" class="btn-admin-logout">
                <span>🚪</span>
                <span>Keluar</span>
            </a>
        </aside>

        <main class="admin-main">
            <div class="page-topbar">
                <div>
                    <h1>Kelola Menu Katering</h1>
                    <p>Tambah, ubah, atau hapus daftar menu yang tampil di halaman pelanggan.</p>
                </div>
            </div>

            <?php if ($pesan !== ''): ?>
                <div class="alert"><?php echo htmlspecialchars($pesan); ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="menu-admin-grid">
                <div class="card">
                    <div class="card-header">
                        <span><?php echo $data_edit ? 'Edit Menu' : 'Tambah Menu Baru'; ?></span>
                        <?php if ($data_edit): ?>
                            <a href="menu.php" class="link-all">Batal</a>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="menu.php" enctype="multipart/form-data">
                        <input type="hidden" name="id_menu" value="<?php echo (int) ($data_edit['id_menu'] ?? 0); ?>">

                        <div class="form-group">
                            <label class="form-label">Nama Menu</label>
                            <input type="text" name="nama_menu" class="form-control" required value="<?php echo htmlspecialchars($data_edit['nama_menu'] ?? ''); ?>" placeholder="Contoh: Paket Nasi Ayam Bakar">
                        </div>

                        <?php if ($col_kat !== ''): ?>
                            <div class="form-group">
                                <label class="form-label">Kategori</label>
                                <input type="text" name="kategori" class="form-control" value="<?php echo htmlspecialchars($data_edit[$col_kat] ?? 'Paket Nasi'); ?>" placeholder="Paket Nasi / Snack Box / Prasmanan">
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="form-label">Harga per Porsi (Rp)</label>
                            <input type="number" name="harga" class="form-control" required min="1000" value="<?php echo htmlspecialchars($data_edit['harga'] ?? ''); ?>" placeholder="25000">
                        </div>

                        <?php if ($col_min !== ''): ?>
                            <div class="form-group">
                                <label class="form-label">Minimal Order (Porsi)</label>
                                <input type="number" name="minimal_order" class="form-control" min="1" value="<?php echo htmlspecialchars($data_edit[$col_min] ?? '10'); ?>">
                            </div>
                        <?php endif; ?>

                        <?php if ($col_des !== ''): ?>
                            <div class="form-group">
                                <label class="form-label">Deskripsi Menu</label>
                                <textarea name="deskripsi" class="form-control" rows="3" placeholder="Isian lauk, sambal, lalapan..."><?php echo htmlspecialchars($data_edit[$col_des] ?? ''); ?></textarea>
                            </div>
                        <?php endif; ?>

                        <?php if ($col_img !== ''): ?>
                            <div class="form-group">
                                <label class="form-label">Foto Menu</label>
                                <input type="file" name="gambar" class="form-control" accept="image/*">
                            </div>
                        <?php endif; ?>

                        <button type="submit" name="simpan_menu" class="btn btn-primary btn-block">
                            <?php echo $data_edit ? 'Simpan Perubahan Menu' : 'Tambahkan Menu'; ?>
                        </button>
                    </form>
                </div>

                <div class="card">
                    <div class="card-header">
                        <span>Daftar Menu Katering (<?php echo count($daftar_menu); ?>)</span>
                    </div>

                    <div class="table-wrap">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <?php if ($col_img !== ''): ?>
                                        <th>Foto</th>
                                    <?php endif; ?>
                                    <th>Nama Menu</th>
                                    <th>Harga</th>
                                    <?php if ($col_min !== ''): ?>
                                        <th>Min. Order</th>
                                    <?php endif; ?>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($daftar_menu)): ?>
                                    <?php $no = 1; foreach ($daftar_menu as $m): ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <?php if ($col_img !== ''): ?>
                                                <td>
                                                    <?php $img_src = !empty($m[$col_img]) ? '../assets/img/' . $m[$col_img] : '../assets/img/default.jpg'; ?>
                                                    <img src="<?php echo htmlspecialchars($img_src); ?>" alt="" class="menu-thumb-sm" onerror="this.style.display='none'">
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <strong><?php echo htmlspecialchars($m['nama_menu']); ?></strong>
                                                <?php if ($col_kat !== '' && !empty($m[$col_kat])): ?>
                                                    <div style="font-size:0.78rem; color:#6B6560;"><?php echo htmlspecialchars($m[$col_kat]); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>Rp <?php echo number_format((float) $m['harga'], 0, ',', '.'); ?></td>
                                            <?php if ($col_min !== ''): ?>
                                                <td><?php echo (int) ($m[$col_min] ?? 1); ?> porsi</td>
                                            <?php endif; ?>
                                            <td style="white-space:nowrap;">
                                                <a href="menu.php?edit=<?php echo (int) $m['id_menu']; ?>" class="btn btn-sm">Edit</a>
                                                <a href="menu.php?hapus=<?php echo (int) $m['id_menu']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus menu ini?')">Hapus</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align:center; color:#6B6560;">Belum ada menu tersimpan.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>