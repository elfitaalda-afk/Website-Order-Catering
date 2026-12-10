<?php
require_once 'config/koneksi.php';
require_once 'config/fungsi.php';

$page_title = "Beranda & Katalog Menu";
$toko = getProfilToko($conn);

// Proses Tambah ke Keranjang (khusus Pelanggan yang sudah login)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_keranjang'])) {
    if (!isset($_SESSION['id_user'])) {
        $_SESSION['pesan_error'] = "Silakan masuk ke akun pelanggan terlebih dahulu untuk memesan.";
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }

    if ($_SESSION['role'] !== 'pelanggan') {
        $_SESSION['pesan_error'] = "Akun Admin tidak dapat melakukan pemesanan.";
        header("Location: " . BASE_URL . "/index.php");
        exit;
    }

    $id_menu = (int) $_POST['id_menu'];
    $jumlah_porsi = (int) $_POST['jumlah_porsi'];

    $q_menu = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = $id_menu AND status_menu = 'Tersedia'");
    $data_menu = mysqli_fetch_assoc($q_menu);

    if ($data_menu) {
        if ($jumlah_porsi < (int) $data_menu['minimal_porsi']) {
            $_SESSION['pesan_error'] = "Minimal pemesanan untuk " . $data_menu['nama_menu'] . " adalah " . $data_menu['minimal_porsi'] . " porsi.";
        } else {
            if (!isset($_SESSION['keranjang'])) {
                $_SESSION['keranjang'] = [];
            }

            if (isset($_SESSION['keranjang'][$id_menu])) {
                $_SESSION['keranjang'][$id_menu] += $jumlah_porsi;
            } else {
                $_SESSION['keranjang'][$id_menu] = $jumlah_porsi;
            }

            $_SESSION['pesan_sukses'] = $data_menu['nama_menu'] . " (" . $jumlah_porsi . " porsi) berhasil ditambahkan ke keranjang!";
        }
    } else {
        $_SESSION['pesan_error'] = "Menu tidak ditemukan atau sedang habis.";
    }

    header("Location: " . BASE_URL . "/index.php#katalog-menu");
    exit;
}

// Filter Pencarian & Kategori Menu
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
$kategori = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';

$where = [];
if ($cari !== '') {
    $cari_esc = mysqli_real_escape_string($conn, $cari);
    $where[] = "(nama_menu LIKE '%$cari_esc%' OR deskripsi LIKE '%$cari_esc%')";
}
if ($kategori !== '') {
    $kat_esc = mysqli_real_escape_string($conn, $kategori);
    $where[] = "kategori = '$kat_esc'";
}

$sql_menu = "SELECT * FROM menu";
if (!empty($where)) {
    $sql_menu .= " WHERE " . implode(" AND ", $where);
}
$sql_menu .= " ORDER BY status_menu ASC, id_menu DESC";
$daftar_menu = mysqli_query($conn, $sql_menu);

// Ambil daftar kategori unik untuk tombol filter
$daftar_kategori = mysqli_query($conn, "SELECT DISTINCT kategori FROM menu WHERE kategori IS NOT NULL AND kategori != ''");

// Ambil ulasan pelanggan yang statusnya Tampil
$sql_ulasan = "SELECT u.*, us.nama_lengkap, p.no_nota 
               FROM ulasan u
               JOIN users us ON u.id_user = us.id_user
               JOIN pesanan p ON u.id_pesanan = p.id_pesanan
               WHERE u.status_tampil = 'Tampil'
               ORDER BY u.tanggal_ulasan DESC LIMIT 6";
$daftar_ulasan = mysqli_query($conn, $sql_ulasan);

include 'includes/header.php';
include 'includes/navbar.php';
?>

<main class="main-content">
    <div class="container">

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

        <!-- BAGIAN 1: HERO & PROFIL TOKO -->
        <section class="hero">
            <div class="mb-1">
                <?php if (($toko['status_toko'] ?? 'Buka') === 'Buka') : ?>
                    <span class="badge badge-buka">● Dapur Sedang Buka</span>
                <?php else : ?>
                    <span class="badge badge-tutup">● Dapur Sedang Tutup Sementara</span>
                <?php endif; ?>
            </div>

            <h1><?= htmlspecialchars($toko['nama_toko'] ?? 'Njam Njam Kitchen'); ?></h1>
            <p><?= htmlspecialchars($toko['deskripsi_profil'] ?? 'Layanan katering rumahan higienis dan lezat untuk berbagai acara Anda.'); ?></p>

            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="#katalog-menu" class="btn btn-primary">Lihat Paket Menu</a>
                <?php if (!empty($toko['link_google_maps'])) : ?>
                    <a href="<?= htmlspecialchars($toko['link_google_maps']); ?>" target="_blank" class="btn btn-outline">
                        📍 Buka Lokasi di Google Maps
                    </a>
                <?php endif; ?>
            </div>

            <div class="store-info-grid">
                <div class="store-info-item">
                    <strong>📍 Alamat Dapur</strong>
                    <span><?= htmlspecialchars($toko['alamat_lengkap'] ?? '-'); ?></span>
                </div>
                <div class="store-info-item">
                    <strong>🕒 Jadwal Operasional</strong>
                    <span><?= htmlspecialchars($toko['jadwal_buka'] ?? '-'); ?></span>
                </div>
                <div class="store-info-item">
                    <strong>📅 Aturan Pemesanan</strong>
                    <span>Minimal H-<?= (int) ($toko['minimal_hari_pesan'] ?? 1); ?> sebelum acara</span>
                </div>
                <div class="store-info-item">
                    <strong>🍳 Kapasitas Dapur</strong>
                    <span>Maksimal <?= (int) ($toko['kuota_porsi_harian'] ?? 100); ?> porsi / hari</span>
                </div>
            </div>
        </section>

        <!-- BAGIAN 2: KATALOG PAKET MENU -->
        <section id="katalog-menu" class="mb-3">
            <div class="section-header">
                <h2>Katalog Paket Katering</h2>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'pelanggan') : ?>
                    <a href="<?= BASE_URL; ?>/pelanggan/keranjang.php" class="btn btn-outline btn-sm">
                        🛒 Lihat Keranjang (<?= isset($_SESSION['keranjang']) ? count($_SESSION['keranjang']) : 0; ?>)
                    </a>
                <?php endif; ?>
            </div>

            <!-- Form Pencarian & Filter Kategori -->
            <form method="GET" action="index.php#katalog-menu" class="filter-bar">
                <input type="text" name="cari" class="form-control" style="max-width: 280px;" placeholder="Cari nama menu atau lauk..." value="<?= htmlspecialchars($cari); ?>">
                <select name="kategori" class="form-control" style="max-width: 200px;">
                    <option value="">Semua Kategori</option>
                    <?php while ($kat = mysqli_fetch_assoc($daftar_kategori)) : ?>
                        <option value="<?= htmlspecialchars($kat['kategori']); ?>" <?= ($kategori === $kat['kategori']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($kat['kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn btn-primary">Cari Menu</button>
                <?php if ($cari !== '' || $kategori !== '') : ?>
                    <a href="index.php#katalog-menu" class="btn btn-secondary">Reset</a>
                <?php endif; ?>
            </form>

            <!-- Daftar Kartu Menu -->
            <?php if (mysqli_num_rows($daftar_menu) > 0) : ?>
                <div class="grid-3">
                    <?php while ($m = mysqli_fetch_assoc($daftar_menu)) : ?>
                        <div class="menu-card">
                            <div class="menu-img-wrap">
                                <?php if (!empty($m['foto_menu']) && file_exists('uploads/menu/' . $m['foto_menu'])) : ?>
                                    <img src="<?= BASE_URL; ?>/uploads/menu/<?= htmlspecialchars($m['foto_menu']); ?>" alt="<?= htmlspecialchars($m['nama_menu']); ?>">
                                <?php else : ?>
                                    <div class="menu-placeholder">🍱</div>
                                <?php endif; ?>

                                <div class="menu-status-tag">
                                    <?php if ($m['status_menu'] === 'Tersedia') : ?>
                                        <span class="badge badge-tersedia">Tersedia</span>
                                    <?php else : ?>
                                        <span class="badge badge-habis">Habis</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="menu-body">
                                <span class="menu-category"><?= htmlspecialchars($m['kategori'] ?: 'Paket Katering'); ?></span>
                                <h3 class="menu-title"><?= htmlspecialchars($m['nama_menu']); ?></h3>
                                <p class="menu-desc"><?= nl2br(htmlspecialchars($m['deskripsi'])); ?></p>

                                <div class="menu-meta">
                                    <span class="menu-price"><?= formatRupiah($m['harga_satuan']); ?> <small class="text-muted">/porsi</small></span>
                                    <span class="menu-min">Min. <?= (int) $m['minimal_porsi']; ?> porsi</span>
                                </div>

                                <?php if (($toko['status_toko'] ?? 'Buka') === 'Tutup') : ?>
                                    <button class="btn btn-secondary btn-block" disabled>Toko Sedang Tutup</button>
                                <?php elseif ($m['status_menu'] === 'Habis') : ?>
                                    <button class="btn btn-secondary btn-block" disabled>Stok Bahan Habis</button>
                                <?php else : ?>
                                    <form method="POST" action="index.php" style="display: flex; gap: 8px;">
                                        <input type="hidden" name="id_menu" value="<?= $m['id_menu']; ?>">
                                        <input type="number" name="jumlah_porsi" class="form-control" style="width: 90px;" min="<?= (int) $m['minimal_porsi']; ?>" value="<?= (int) $m['minimal_porsi']; ?>" required title="Jumlah Porsi">
                                        <button type="submit" name="tambah_keranjang" class="btn btn-primary" style="flex: 1;">+ Keranjang</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else : ?>
                <div class="card text-center">
                    <p class="text-muted">Paket menu yang kamu cari belum ditemukan.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- BAGIAN 3: ULASAN PELANGGAN -->
        <section id="ulasan-pelanggan" class="mt-3">
            <div class="section-header">
                <h2>Testimoni Pelanggan Terverifikasi</h2>
            </div>

            <?php if (mysqli_num_rows($daftar_ulasan) > 0) : ?>
                <div class="grid-2">
                    <?php while ($u = mysqli_fetch_assoc($daftar_ulasan)) : ?>
                        <div class="review-card">
                            <div class="review-header">
                                <div>
                                    <strong><?= htmlspecialchars($u['nama_lengkap']); ?></strong>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        Pesanan <?= htmlspecialchars($u['no_nota']); ?> • <?= formatTanggalIndo($u['tanggal_ulasan']); ?>
                                    </div>
                                </div>
                                <div class="review-stars">
                                    🍽️ <?= (int) $u['rating_makanan']; ?>/5  |  🚚 <?= (int) $u['rating_pelayanan']; ?>/5
                                </div>
                            </div>

                            <p style="font-size: 0.9rem;"><?= nl2br(htmlspecialchars($u['komentar'])); ?></p>

                            <?php if (!empty($u['balasan_admin'])) : ?>
                                <div class="admin-reply">
                                    <strong>Balasan Admin Njam Njam Kitchen:</strong><br>
                                    <?= nl2br(htmlspecialchars($u['balasan_admin'])); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else : ?>
                <div class="card text-center">
                    <p class="text-muted">Belum ada ulasan yang ditampilkan. Jadilah pelanggan pertama yang memberikan ulasan!</p>
                </div>
            <?php endif; ?>
        </section>

    </div>
</main>

<?php include 'includes/footer.php'; ?>