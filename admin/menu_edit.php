<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibAdmin();
$page_title = "Edit Paket Menu";
$extra_css = "admin.css";

$id_menu = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$q = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = $id_menu LIMIT 1");
$menu = mysqli_fetch_assoc($q);

if (!$menu) {
    $_SESSION['pesan_error'] = "Data menu tidak ditemukan.";
    header("Location: " . BASE_URL . "/admin/menu.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_menu'])) {
    $nama_menu = trim($_POST['nama_menu']);
    $kategori = trim($_POST['kategori']);
    $deskripsi = trim($_POST['deskripsi']);
    $minimal_porsi = max(1, (int) $_POST['minimal_porsi']);
    $harga_satuan = max(0, (int) $_POST['harga_satuan']);
    $status_menu = ($_POST['status_menu'] === 'Habis') ? 'Habis' : 'Tersedia';
    $nama_foto = $menu['foto_menu'];

    if (empty($nama_menu) || $harga_satuan <= 0) {
        $error = "Nama menu dan harga satuan wajib diisi dengan benar.";
    } else {
        if (isset($_FILES['foto_menu']) && $_FILES['foto_menu']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['foto_menu'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed)) {
                $error = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $error = "Ukuran foto maksimal 2 MB.";
            } else {
                $foto_baru = "menu_" . time() . "_" . rand(100, 999) . "." . $ext;
                if (move_uploaded_file($file['tmp_name'], "../uploads/menu/" . $foto_baru)) {
                    if (!empty($nama_foto) && file_exists("../uploads/menu/" . $nama_foto)) {
                        unlink("../uploads/menu/" . $nama_foto);
                    }
                    $nama_foto = $foto_baru;
                } else {
                    $error = "Gagal mengunggah foto menu baru.";
                }
            }
        }

        if ($error === '') {
            $nama_esc = mysqli_real_escape_string($conn, $nama_menu);
            $kat_esc = mysqli_real_escape_string($conn, $kategori);
            $desk_esc = mysqli_real_escape_string($conn, $deskripsi);
            $foto_esc = mysqli_real_escape_string($conn, $nama_foto);

            $sql = "UPDATE menu SET
                    nama_menu = '$nama_esc',
                    kategori = '$kat_esc',
                    deskripsi = '$desk_esc',
                    minimal_porsi = $minimal_porsi,
                    harga_satuan = $harga_satuan,
                    foto_menu = '$foto_esc',
                    status_menu = '$status_menu'
                    WHERE id_menu = $id_menu";

            if (mysqli_query($conn, $sql)) {
                $_SESSION['pesan_sukses'] = "Perubahan pada paket menu \"$nama_menu\" berhasil disimpan!";
                header("Location: " . BASE_URL . "/admin/menu.php");
                exit;
            } else {
                $error = "Gagal memperbarui data: " . mysqli_error($conn);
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
            <h1>✏️ Edit Paket Menu</h1>
            <a href="menu.php" class="btn btn-secondary btn-sm">← Kembali ke Daftar Menu</a>
        </div>

        <?php if ($error !== '') : ?>
            <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="card" style="max-width: 720px;">
            <form method="POST" action="menu_edit.php?id=<?= $id_menu; ?>" enctype="multipart/form-data">
                <div class="form-group">
                    <label class="form-label">Nama Paket Menu</label>
                    <input type="text" name="nama_menu" class="form-control" required value="<?= htmlspecialchars($menu['nama_menu']); ?>">
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Kategori Paket</label>
                        <select name="kategori" class="form-control" required>
                            <?php
                            $opsi_kat = ['Nasi Kotak', 'Prasmanan', 'Healthy', 'Snack Box', 'Tumpeng & Syukuran'];
                            foreach ($opsi_kat as $k) :
                            ?>
                                <option value="<?= $k; ?>" <?= ($menu['kategori'] === $k) ? 'selected' : ''; ?>><?= $k; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Status Ketersediaan</label>
                        <select name="status_menu" class="form-control">
                            <option value="Tersedia" <?= ($menu['status_menu'] === 'Tersedia') ? 'selected' : ''; ?>>Tersedia</option>
                            <option value="Habis" <?= ($menu['status_menu'] === 'Habis') ? 'selected' : ''; ?>>Habis</option>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Harga Satuan per Porsi (Rp)</label>
                        <input type="number" name="harga_satuan" class="form-control" min="1000" required value="<?= (int) $menu['harga_satuan']; ?>">
                        <small class="form-hint">Perubahan harga tidak memengaruhi nota transaksi pelanggan sebelumnya.</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Minimal Pemesanan (Porsi)</label>
                        <input type="number" name="minimal_porsi" class="form-control" min="1" required value="<?= (int) $menu['minimal_porsi']; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi Isi Paket</label>
                    <textarea name="deskripsi" class="form-control" rows="3" required><?= htmlspecialchars($menu['deskripsi']); ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Ganti Foto Paket Menu (Kosongkan jika tidak ingin mengganti)</label>
                    <input type="file" name="foto_menu" class="form-control" accept="image/*" onchange="previewGambar(this, 'previewMenuEdit')">
                    <?php if (!empty($menu['foto_menu']) && file_exists("../uploads/menu/" . $menu['foto_menu'])) : ?>
                        <img id="previewMenuEdit" src="<?= BASE_URL; ?>/uploads/menu/<?= htmlspecialchars($menu['foto_menu']); ?>" class="preview-img" alt="Foto Saat Ini">
                    <?php else : ?>
                        <img id="previewMenuEdit" class="preview-img" style="display: none;" alt="Pratinjau Foto">
                    <?php endif; ?>
                </div>

                <button type="submit" name="update_menu" class="btn btn-primary mt-1">Simpan Perubahan</button>
            </form>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>