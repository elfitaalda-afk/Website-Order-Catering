<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$kolom_menu = [];
$res_km = mysqli_query($conn, "SHOW COLUMNS FROM menu");
if ($res_km) {
    while ($c = mysqli_fetch_assoc($res_km)) {
        $kolom_menu[] = $c['Field'];
    }
}

$col_harga = 'harga';
foreach (['harga', 'harga_per_porsi', 'harga_menu', 'harga_satuan', 'harga_porsi', 'price'] as $k) {
    if (in_array($k, $kolom_menu)) {
        $col_harga = $k;
        break;
    }
}

$col_img = '';
foreach (['foto_menu', 'gambar_menu', 'foto', 'gambar', 'image', 'img', 'photo', 'thumbnail'] as $k) {
    if (in_array($k, $kolom_menu)) {
        $col_img = $k;
        break;
    }
}

if ($col_img === '') {
    if (mysqli_query($conn, "ALTER TABLE menu ADD COLUMN foto_menu VARCHAR(255) NULL")) {
        $col_img = 'foto_menu';
    }
}

$col_kat = '';
foreach (['kategori', 'kategori_menu', 'jenis'] as $k) {
    if (in_array($k, $kolom_menu)) {
        $col_kat = $k;
        break;
    }
}

$col_des = '';
foreach (['deskripsi', 'deskripsi_menu', 'keterangan', 'detail'] as $k) {
    if (in_array($k, $kolom_menu)) {
        $col_des = $k;
        break;
    }
}

$col_min = '';
foreach (['minimal_order', 'min_order', 'minimal_porsi', 'min_porsi'] as $k) {
    if (in_array($k, $kolom_menu)) {
        $col_min = $k;
        break;
    }
}

function cariUrlFotoMenu($nama_file)
{
    if (empty($nama_file)) {
        return '';
    }
    if (preg_match('/^https?:\/\//i', $nama_file)) {
        return $nama_file;
    }
    $kandidat = [
        '../assets/img/' . $nama_file,
        '../uploads/' . $nama_file,
        '../uploads/menu/' . $nama_file,
        '../' . ltrim($nama_file, '/')
    ];
    foreach ($kandidat as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    return '../assets/img/' . $nama_file;
}

$pesan = '';
$error = '';

if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    if ($id_hapus > 0) {
        $q_old = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = $id_hapus LIMIT 1");
        $old_row = $q_old ? mysqli_fetch_assoc($q_old) : null;

        if (mysqli_query($conn, "DELETE FROM menu WHERE id_menu = $id_hapus")) {
            if ($old_row && $col_img !== '' && !empty($old_row[$col_img])) {
                $file_lama = '../assets/img/' . basename($old_row[$col_img]);
                if (file_exists($file_lama)) {
                    @unlink($file_lama);
                }
            }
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
    if (isset($_FILES['foto_menu']) && $_FILES['foto_menu']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto_menu']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_menu']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $nama_file_gambar = 'menu_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (!is_dir('../assets/img')) {
                    mkdir('../assets/img', 0777, true);
                }
                $tujuan = '../assets/img/' . $nama_file_gambar;
                if (move_uploaded_file($_FILES['foto_menu']['tmp_name'], $tujuan)) {
                    if (is_dir('../uploads')) {
                        @copy($tujuan, '../uploads/' . $nama_file_gambar);
                    }
                    if (is_dir('../uploads/menu')) {
                        @copy($tujuan, '../uploads/menu/' . $nama_file_gambar);
                    }
                } else {
                    $error = "Gagal menyimpan file foto ke folder server.";
                }
            } else {
                $error = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
            }
        } else {
            $error = "Gagal mengunggah foto. Pastikan ukuran file tidak terlalu besar.";
        }
    }

    if ($error === '') {
        if ($nama_menu === '' || $harga <= 0) {
            $error = "Nama menu dan harga wajib diisi dengan benar.";
        } else {
            if ($id_edit > 0) {
                $sets = ["nama_menu = '$nama_menu'", "$col_harga = $harga"];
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
                    $pesan = "Perubahan menu dan foto berhasil disimpan.";
                } else {
                    $error = "Gagal memperbarui menu: " . mysqli_error($conn);
                }
            } else {
                $id_toko_aktif = 1;
                if (in_array('id_toko', $kolom_menu)) {
                    $cek_tbl_toko = mysqli_query($conn, "SHOW TABLES LIKE 'profil_toko'");
                    if ($cek_tbl_toko && mysqli_num_rows($cek_tbl_toko) > 0) {
                        $q_toko = mysqli_query($conn, "SELECT id_toko FROM profil_toko ORDER BY id_toko ASC LIMIT 1");
                        if ($q_toko && mysqli_num_rows($q_toko) > 0) {
                            $row_toko = mysqli_fetch_assoc($q_toko);
                            $id_toko_aktif = (int) $row_toko['id_toko'];
                        } else {
                            $kolom_toko = [];
                            $res_kt = mysqli_query($conn, "SHOW COLUMNS FROM profil_toko");
                            if ($res_kt) {
                                while ($ct = mysqli_fetch_assoc($res_kt)) {
                                    $kolom_toko[] = $ct['Field'];
                                }
                            }
                            $f_toko = [];
                            $v_toko = [];
                            if (in_array('nama_toko', $kolom_toko)) {
                                $f_toko[] = 'nama_toko';
                                $v_toko[] = "'Njam Njam Kitchen'";
                            }
                            if (in_array('alamat_lengkap', $kolom_toko)) {
                                $f_toko[] = 'alamat_lengkap';
                                $v_toko[] = "'Jl. Prof. Dr. Hamka, Air Tawar, Padang'";
                            } elseif (in_array('alamat', $kolom_toko)) {
                                $f_toko[] = 'alamat';
                                $v_toko[] = "'Jl. Prof. Dr. Hamka, Air Tawar, Padang'";
                            }
                            if (!empty($f_toko)) {
                                if (mysqli_query($conn, "INSERT INTO profil_toko (" . implode(', ', $f_toko) . ") VALUES (" . implode(', ', $v_toko) . ")")) {
                                    $id_toko_aktif = (int) mysqli_insert_id($conn);
                                }
                            }
                        }
                    }
                }

                $fields = ['nama_menu', $col_harga];
                $values = ["'$nama_menu'", $harga];
                if (in_array('id_toko', $kolom_menu)) {
                    $fields[] = 'id_toko';
                    $values[] = $id_toko_aktif;
                }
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
                    $values[] = "'$nama_file_gambar'";
                }
                if (in_array('status_menu', $kolom_menu)) {
                    $fields[] = 'status_menu';
                    $values[] = "'Tersedia'";
                }
                $sql = "INSERT INTO menu (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
                if (mysqli_query($conn, $sql)) {
                    $pesan = "Menu baru berhasil ditambahkan.";
                } else {
                    $error = "Gagal menambahkan menu baru: " . mysqli_error($conn);
                }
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

$foto_edit_url = '';
if ($data_edit && $col_img !== '' && !empty($data_edit[$col_img])) {
    $foto_edit_url = cariUrlFotoMenu($data_edit[$col_img]);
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
                        <span>Jadwal Produksi &amp; Kirim</span>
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
                    <p>Tambah, ubah, foto makanan, atau hapus daftar menu yang tampil di website.</p>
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
                            <input type="number" name="harga" class="form-control" required min="1000" value="<?php echo htmlspecialchars((string) ($data_edit[$col_harga] ?? '')); ?>" placeholder="25000">
                        </div>

                        <?php if ($col_min !== ''): ?>
                            <div class="form-group">
                                <label class="form-label">Minimal Order (Porsi)</label>
                                <input type="number" name="minimal_order" class="form-control" min="1" value="<?php echo htmlspecialchars((string) ($data_edit[$col_min] ?? '10')); ?>">
                            </div>
                        <?php endif; ?>

                        <?php if ($col_des !== ''): ?>
                            <div class="form-group">
                                <label class="form-label">Deskripsi Menu</label>
                                <textarea name="deskripsi" class="form-control" rows="3" placeholder="Isian lauk, sambal, lalapan..."><?php echo htmlspecialchars($data_edit[$col_des] ?? ''); ?></textarea>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="form-label"><?php echo $data_edit ? 'Foto Makanan (Ganti Foto)' : 'Foto Makanan'; ?></label>
                            <div style="margin-bottom:8px;">
                                <img id="previewFotoMenu" src="<?php echo htmlspecialchars($foto_edit_url); ?>" alt="Preview Foto Menu" style="<?php echo $foto_edit_url !== '' ? 'display:block;' : 'display:none;'; ?> width:100%; max-height:160px; object-fit:cover; border-radius:10px; border:1px solid #E2DDD5;">
                            </div>
                            <input type="file" name="foto_menu" id="inputFotoMenu" class="form-control" accept="image/jpeg,image/png,image/webp">
                            <?php if ($data_edit): ?>
                                <small style="display:block; margin-top:4px; color:#6B6560; font-size:0.78rem;">Biarkan kosong jika tidak ingin mengganti foto saat ini.</small>
                            <?php endif; ?>
                        </div>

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
                                    <th>Foto</th>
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
                                        <?php
                                            $nama_foto = ($col_img !== '') ? ($m[$col_img] ?? '') : '';
                                            $url_foto = cariUrlFotoMenu($nama_foto);
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td>
                                                <?php if ($url_foto !== ''): ?>
                                                    <img src="<?php echo htmlspecialchars($url_foto); ?>" alt="" class="menu-thumb-sm" onerror="this.style.display='none'">
                                                <?php else: ?>
                                                    <div style="width:54px; height:54px; border-radius:10px; background:#F2EFE9; display:flex; align-items:center; justify-content:center; font-size:1.2rem;">🍱</div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($m['nama_menu']); ?></strong>
                                                <?php if ($col_kat !== '' && !empty($m[$col_kat])): ?>
                                                    <div style="font-size:0.78rem; color:#6B6560;"><?php echo htmlspecialchars($m[$col_kat]); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>Rp <?php echo number_format((float) ($m[$col_harga] ?? 0), 0, ',', '.'); ?></td>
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

    <script>
        const inputFotoMenu = document.getElementById('inputFotoMenu');
        const previewFotoMenu = document.getElementById('previewFotoMenu');

        if (inputFotoMenu && previewFotoMenu) {
            inputFotoMenu.addEventListener('change', function () {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        previewFotoMenu.src = e.target.result;
                        previewFotoMenu.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    </script>
</body>
</html>