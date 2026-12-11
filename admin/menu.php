<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibAdmin();
$page_title = "Kelola Paket Menu";
$extra_css = "admin.css";

// 1. Sakelar Cepat Ubah Status Menu (Tersedia <-> Habis)
if (isset($_GET['toggle'])) {
    $id_menu = (int) $_GET['toggle'];
    $q = mysqli_query($conn, "SELECT status_menu, nama_menu FROM menu WHERE id_menu = $id_menu LIMIT 1");
    $m = mysqli_fetch_assoc($q);

    if ($m) {
        $status_baru = ($m['status_menu'] === 'Tersedia') ? 'Habis' : 'Tersedia';
        mysqli_query($conn, "UPDATE menu SET status_menu = '$status_baru' WHERE id_menu = $id_menu");
        $_SESSION['pesan_sukses'] = "Status menu \"" . $m['nama_menu'] . "\" diubah menjadi $status_baru.";
    }
    header("Location: " . BASE_URL . "/admin/menu.php");
    exit;
}

// 2. Hapus Menu (Hanya jika belum pernah muncul di transaksi pelanggan)
if (isset($_GET['hapus'])) {
    $id_menu = (int) $_GET['hapus'];
    $cek_transaksi = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM detail_pesanan WHERE id_menu = $id_menu");
    $terpakai = (int) (mysqli_fetch_assoc($cek_transaksi)['jml'] ?? 0);

    if ($terpakai > 0) {
        $_SESSION['pesan_error'] = "Menu ini tidak dapat dihapus karena sudah tercatat pada riwayat transaksi pelanggan. Silakan ubah statusnya menjadi 'Habis' saja.";
    } else {
        $q = mysqli_query($conn, "SELECT foto_menu FROM menu WHERE id_menu = $id_menu");
        $m = mysqli_fetch_assoc($q);
        if ($m && !empty($m['foto_menu']) && file_exists("../uploads/menu/" . $m['foto_menu'])) {
            unlink("../uploads/menu/" . $m['foto_menu']);
        }
        mysqli_query($conn, "DELETE FROM menu WHERE id_menu = $id_menu");
        $_SESSION['pesan_sukses'] = "Paket menu berhasil dihapus.";
    }
    header("Location: " . BASE_URL . "/admin/menu.php");
    exit;
}

$daftar_menu = mysqli_query($conn, "SELECT * FROM menu ORDER BY id_menu DESC");

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="admin-header">
            <div>
                <h1>🍱 Kelola Katalog Paket Menu</h1>
                <p class="text-muted">Tambah paket baru, perbarui harga, atau ubah status menjadi Habis sementara saat bahan baku kosong.</p>
            </div>
            <a href="menu_tambah.php" class="btn btn-primary">+ Tambah Paket Menu</a>
        </div>

        <?php if (isset($_SESSION['pesan_sukses'])) : ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['pesan_sukses']); unset($_SESSION['pesan_sukses']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['pesan_error'])) : ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($_SESSION['pesan_error']); unset($_SESSION['pesan_error']); ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <?php if (mysqli_num_rows($daftar_menu) > 0) : ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Nama Paket & Kategori</th>
                                <th>Harga / Porsi</th>
                                <th>Min. Order</th>
                                <th>Status</th>
                                <th>Aksi Pengelolaan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($m = mysqli_fetch_assoc($daftar_menu)) : ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($m['foto_menu']) && file_exists("../uploads/menu/" . $m['foto_menu'])) : ?>
                                            <img src="<?= BASE_URL; ?>/uploads/menu/<?= htmlspecialchars($m['foto_menu']); ?>" class="thumb-menu" alt="Foto Menu">
                                        <?php else : ?>
                                            <div class="thumb-menu" style="display: flex; align-items: center; justify-content: center; background: var(--primary-soft); font-size: 1.5rem;">🍱</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($m['nama_menu']); ?></strong><br>
                                        <span class="badge badge-info"><?= htmlspecialchars($m['kategori'] ?: 'Umum'); ?></span>
                                    </td>
                                    <td><strong><?= formatRupiah($m['harga_satuan']); ?></strong></td>
                                    <td><?= (int) $m['minimal_porsi']; ?> porsi</td>
                                    <td>
                                        <?php if ($m['status_menu'] === 'Tersedia') : ?>
                                            <span class="badge badge-tersedia">Tersedia</span>
                                        <?php else : ?>
                                            <span class="badge badge-habis">Habis</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                            <a href="menu.php?toggle=<?= $m['id_menu']; ?>" class="btn btn-warning btn-sm" title="Ubah Tersedia / Habis">
                                                <?= ($m['status_menu'] === 'Tersedia') ? 'Set Habis' : 'Set Tersedia'; ?>
                                            </a>
                                            <a href="menu_edit.php?id=<?= $m['id_menu']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                            <a href="menu.php?hapus=<?= $m['id_menu']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus paket menu ini?')">Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else : ?>
                <p class="text-muted text-center">Belum ada paket menu terdaftar. Klik tombol <strong>+ Tambah Paket Menu</strong> untuk mulai menambahkan.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>