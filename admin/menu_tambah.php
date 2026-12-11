<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibAdmin();
$page_title = "Tambah Paket Menu";
$extra_css = "admin.css";

$toko = getProfilToko($conn);
$id_toko = (int) ($toko['id_toko'] ?? 1);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_menu'])) {
    $nama_menu = trim($_POST['nama_menu']);
    $kategori = trim($_POST['kategori']);
    $deskripsi = trim($_POST['deskripsi']);
    $minimal_porsi = max(1, (int) $_POST['minimal_porsi']);
    $harga_satuan = max(0, (int) $_POST['harga_satuan']);
    $status_menu = ($_POST['status_menu'] === 'Habis') ? 'Habis' : 'Tersedia';
    $nama_foto = '';

    if (empty($nama_menu) || $harga_satuan <= 0) {
        $error = "Nama menu dan harga satuan wajib diisi dengan benar.";
    } else {
        // Proses upload foto menu jika admin memilih file gambar
        if (isset($_FILES['foto_menu']) && $_FILES['foto_menu']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['foto_menu'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed)) {
                $error = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = "Ukuran foto maksimal 2 MB.";
            } else {
                $nama_foto = "menu_" . time() . "_" . rand(100, 999) . "." . $ext;
                if (!move_uploaded_file($file['tmp_name'], "../uploads/menu/" . $nama_foto)) {
                    $error = "Gagal mengunggah foto menu ke folder uploads.";
                }
            }
        }

        if ($error === '') {
            $nama_esc = mysqli_real_escape_string($conn, $nama_menu);
            $kat_esc = mysqli_real_escape_string($conn, $kategori);
            $desk_esc = mysqli_real_escape_string($conn, $deskripsi);
            $foto_esc = mysqli_real_escape_string($conn, $nama_foto);

            $sql = "INSERT INTO menu (id_toko, nama_menu, kategori, deskripsi, minimal_porsi, harga_satuan, foto_menu, status_menu)
                    VALUES ($id_toko, '$nama_esc', '$kat_esc', '$desk_esc', $minimal_porsi, $harga_satuan, '$foto_esc', '$status_menu')";

            if (mysqli_query($conn, $sql)) {
                $_SESSION['pesan_sukses'] = "Paket menu \"$nama_menu\" berhasil ditambahkan!";
                header("Location: " . BASE_URL . "/admin/menu.php");
                exit;
            } else {
                $error = "Gagal menyimpan ke database: " . mysqli_error($conn);
            }
        }
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="admin-header">
            <h1>+ Tambah Paket Menu Baru</h1>
            <a href="menu.php" class="btn btn-secondary btn-sm">← Kembali ke Daftar Menu</a>
        </div>

        <?php if ($error !== '') : ?>
            <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card" style="max-width: 720px;">
            <form method="POST" action="menu_tambah.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Nama Paket Menu</label>
                    <input type="text" name="nama_menu" class="form-control" required placeholder="Contoh: Nasi Kotak Ayam Rendang Spesial" value="<?= htmlspecialchars($_POST['nama_menu'] ?? ''); ?>">
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Kategori Paket</label>
                        <select name="kategori" class="form-control" required>
                            <option value="Nasi Kotak">Nasi Kotak</option>
                            <option value="Prasmanan">Prasmanan</option>
                            <option value="Healthy">Healthy</option>
                            <option value="Snack Box">Snack Box</option>
                            <option value="Tumpeng & Syukuran">Tumpeng & Syukuran</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status Ketersediaan</label>
                        <select name="status_menu" class="form-control">
                            <option value="Tersedia">Tersedia</option>
                            <option value="Habis">Habis</option>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Harga Satuan per Porsi (Rp)</label>
                        <input type="number" name="harga_satuan" class="form-control" min="1000" required placeholder="25000" value="<?= htmlspecialchars($_POST['harga_satuan'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Minimal Pemesanan (Porsi)</label>
                        <input type="number" name="minimal_porsi" class="form-control" min="1" required value="<?= htmlspecialchars($_POST['minimal_porsi'] ?? '10'); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Isi Paket</label>
                    <textarea name="deskripsi" class="form-control" rows="3" required placeholder="Rincian lauk, nasi, sayur, sambal, dan pelengkap dalam paket ini..."><?= htmlspecialchars($_POST['deskripsi'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Foto Paket Menu (Opsional, JPG/PNG Maks 2MB)</label>
                    <input type="file" name="foto_menu" class="form-control" accept="image/*" onchange="previewGambar(this, 'previewMenu')">
                    <img id="previewMenu" class="preview-img" style="display: none;" alt="Pratinjau Foto Menu">
                </div>

                <button type="submit" name="simpan_menu" class="btn btn-primary mt-1">Simpan Paket Menu</button>
            </form>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>