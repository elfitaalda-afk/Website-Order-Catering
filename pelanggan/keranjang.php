<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibPelanggan();
$page_title = "Keranjang Belanja";

// Hapus satu item dari keranjang
if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    unset($_SESSION['keranjang'][$id_hapus]);
    $_SESSION['pesan_sukses'] = "Item berhasil dihapus dari keranjang.";
    header("Location: " . BASE_URL . "/pelanggan/keranjang.php");
    exit;
}

// Kosongkan seluruh keranjang
if (isset($_GET['kosongkan'])) {
    unset($_SESSION['keranjang']);
    $_SESSION['pesan_sukses'] = "Keranjang belanja telah dikosongkan.";
    header("Location: " . BASE_URL . "/pelanggan/keranjang.php");
    exit;
}

// Perbarui jumlah porsi di keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_keranjang'])) {
    if (!empty($_POST['porsi']) && is_array($_POST['porsi'])) {
        $ada_error = false;
        foreach ($_POST['porsi'] as $id_menu => $qty) {
            $id_menu = (int) $id_menu;
            $qty = (int) $qty;

            $q = mysqli_query($conn, "SELECT nama_menu, minimal_porsi, status_menu FROM menu WHERE id_menu = $id_menu");
            $m = mysqli_fetch_assoc($q);

            if (!$m || $m['status_menu'] !== 'Tersedia') {
                unset($_SESSION['keranjang'][$id_menu]);
            } elseif ($qty < (int) $m['minimal_porsi']) {
                $_SESSION['pesan_error'] = "Minimal pemesanan untuk " . $m['nama_menu'] . " adalah " . $m['minimal_porsi'] . " porsi.";
                $ada_error = true;
                break;
            } else {
                $_SESSION['keranjang'][$id_menu] = $qty;
            }
        }

        if (!$ada_error) {
            $_SESSION['pesan_sukses'] = "Jumlah porsi keranjang berhasil diperbarui.";
        }
    }
    header("Location: " . BASE_URL . "/pelanggan/keranjang.php");
    exit;
}

// Ambil detail menu yang ada di session keranjang
$items_keranjang = [];
$total_porsi = 0;
$subtotal_semua = 0;

if (!empty($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $id_menu => $qty) {
        $id_menu = (int) $id_menu;
        $q = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = $id_menu AND status_menu = 'Tersedia'");
        $menu = mysqli_fetch_assoc($q);

        if ($menu) {
            $qty_valid = max((int) $qty, (int) $menu['minimal_porsi']);
            $_SESSION['keranjang'][$id_menu] = $qty_valid;
            $subtotal = $qty_valid * (int) $menu['harga_satuan'];

            $items_keranjang[] = [
                'id_menu' => $menu['id_menu'],
                'nama_menu' => $menu['nama_menu'],
                'kategori' => $menu['kategori'],
                'harga_satuan' => (int) $menu['harga_satuan'],
                'minimal_porsi' => (int) $menu['minimal_porsi'],
                'jumlah_porsi' => $qty_valid,
                'subtotal' => $subtotal
            ];

            $total_porsi += $qty_valid;
            $subtotal_semua += $subtotal;
        } else {
            unset($_SESSION['keranjang'][$id_menu]);
        }
    }
}

$diskon_potensi = cekVoucherOrderPertama($conn, $_SESSION['id_user']);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="section-header">
            <h2>🛒 Keranjang Belanja Anda</h2>
            <a href="<?= BASE_URL; ?>/index.php#katalog-menu" class="btn btn-outline btn-sm">+ Tambah Menu Lain</a>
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

        <?php if (!empty($items_keranjang)) : ?>
            <div class="card">
                <form method="POST" action="keranjang.php">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Paket Menu</th>
                                    <th>Harga / Porsi</th>
                                    <th>Minimal Order</th>
                                    <th style="width: 130px;">Jumlah Porsi</th>
                                    <th>Subtotal</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items_keranjang as $item) : ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($item['nama_menu']); ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($item['kategori']); ?></small>
                                        </td>
                                        <td><?= formatRupiah($item['harga_satuan']); ?></td>
                                        <td><?= $item['minimal_porsi']; ?> porsi</td>
                                        <td>
                                            <input type="number" name="porsi[<?= $item['id_menu']; ?>]" class="form-control" min="<?= $item['minimal_porsi']; ?>" value="<?= $item['jumlah_porsi']; ?>" required>
                                        </td>
                                        <td><strong><?= formatRupiah($item['subtotal']); ?></strong></td>
                                        <td class="text-center">
                                            <a href="keranjang.php?hapus=<?= $item['id_menu']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus menu ini dari keranjang?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-top: 16px;">
                        <a href="keranjang.php?kosongkan=1" class="btn btn-secondary btn-sm" onclick="return confirm('Kosongkan seluruh isi keranjang?')">Kosongkan Keranjang</a>
                        <button type="submit" name="update_keranjang" class="btn btn-outline btn-sm">Simpan Perubahan Porsi</button>
                    </div>
                </form>

                <div class="summary-box">
                    <div class="summary-row">
                        <span>Total Porsi Keseluruhan</span>
                        <strong><?= $total_porsi; ?> porsi</strong>
                    </div>
                    <div class="summary-row">
                        <span>Subtotal Harga Menu</span>
                        <strong><?= formatRupiah($subtotal_semua); ?></strong>
                    </div>
                    <?php if ($diskon_potensi > 0) : ?>
                        <div class="summary-row" style="color: var(--success-text);">
                            <span>🎁 Bonus Voucher Order Pertama</span>
                            <strong>- <?= formatRupiah($diskon_potensi); ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="summary-total">
                        <span>Estimasi Total Bayar</span>
                        <span><?= formatRupiah(max(0, $subtotal_semua - $diskon_potensi)); ?></span>
                    </div>

                    <div class="text-right mt-2">
                        <a href="checkout.php" class="btn btn-primary">Lanjut ke Pengaturan Acara & Checkout →</a>
                    </div>
                </div>
            </div>
        <?php else : ?>
            <div class="card text-center">
                <p class="text-muted mb-2">Keranjang belanja Anda masih kosong.</p>
                <a href="<?= BASE_URL; ?>/index.php#katalog-menu" class="btn btn-primary">Pilih Paket Katering</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>