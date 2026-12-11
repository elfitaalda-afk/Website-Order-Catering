<?php
require_once '../config/koneksi.php';
require_once '../config/fungsi.php';
require_once '../includes/cek_akses.php';

wajibPelanggan();
$page_title = "Checkout Pesanan";

if (empty($_SESSION['keranjang'])) {
    $_SESSION['pesan_error'] = "Keranjang masih kosong. Silakan pilih menu terlebih dahulu.";
    header("Location: " . BASE_URL . "/index.php#katalog-menu");
    exit;
}

$toko = getProfilToko($conn);
if (($toko['status_toko'] ?? 'Buka') === 'Tutup') {
    $_SESSION['pesan_error'] = "Maaf, toko sedang tutup sementara sehingga belum dapat menerima pesanan baru.";
    header("Location: " . BASE_URL . "/pelanggan/keranjang.php");
    exit;
}

// Hitung ulang item valid dari database
$items_checkout = [];
$total_porsi = 0;
$subtotal_belanja = 0;

foreach ($_SESSION['keranjang'] as $id_menu => $qty) {
    $id_menu = (int) $id_menu;
    $q = mysqli_query($conn, "SELECT * FROM menu WHERE id_menu = $id_menu AND status_menu = 'Tersedia'");
    $m = mysqli_fetch_assoc($q);

    if ($m && (int) $qty >= (int) $m['minimal_porsi']) {
        $subtotal = (int) $qty * (int) $m['harga_satuan'];
        $items_checkout[] = [
            'id_menu' => $m['id_menu'],
            'nama_menu' => $m['nama_menu'],
            'harga_saat_pesan' => (int) $m['harga_satuan'],
            'jumlah_porsi' => (int) $qty,
            'subtotal' => $subtotal
        ];
        $total_porsi += (int) $qty;
        $subtotal_belanja += $subtotal;
    }
}

if (empty($items_checkout)) {
    unset($_SESSION['keranjang']);
    $_SESSION['pesan_error'] = "Menu di keranjang sudah tidak tersedia atau kurang dari minimal porsi.";
    header("Location: " . BASE_URL . "/index.php#katalog-menu");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$diskon_voucher = cekVoucherOrderPertama($conn, $id_user);
$total_bayar = max(0, $subtotal_belanja - $diskon_voucher);

$min_hari = (int) ($toko['minimal_hari_pesan'] ?? 1);
$tanggal_minimal = date('Y-m-d', strtotime("+$min_hari days"));
$batas_jam = (int) ($toko['batas_jam_bayar'] ?? 2);

$error = '';

// Proses Simpan Pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_pesanan'])) {
    $tanggal_acara = trim($_POST['tanggal_acara']);
    $jam_kirim = trim($_POST['jam_kirim']);
    $metode_ambil = $_POST['metode_ambil'];
    $alamat_pengiriman = trim($_POST['alamat_pengiriman'] ?? '');
    $catatan_acara = trim($_POST['catatan_acara'] ?? '');
    $metode_bayar = trim($_POST['metode_bayar']);

    // Validasi aturan H-1 dan kuota harian
    $sisa_kuota = cekSisaKuota($conn, $tanggal_acara);

    if (empty($tanggal_acara) || empty($jam_kirim) || empty($metode_bayar)) {
        $error = "Tanggal acara, jam pengiriman, dan metode pembayaran wajib diisi.";
    } elseif ($tanggal_acara < $tanggal_minimal) {
        $error = "Pemesanan harus dilakukan minimal H-$min_hari sebelum acara (paling cepat tanggal " . formatTanggalIndo($tanggal_minimal) . ").";
    } elseif ($total_porsi > $sisa_kuota) {
        $error = "Maaf, sisa kuota masak dapur pada tanggal " . formatTanggalIndo($tanggal_acara) . " hanya tersisa $sisa_kuota porsi (pesanan Anda $total_porsi porsi). Silakan pilih tanggal lain atau kurangi porsi.";
    } elseif ($metode_ambil === 'Diantar Kurir' && empty($alamat_pengiriman)) {
        $error = "Alamat pengiriman wajib diisi jika memilih Diantar Kurir.";
    } else {
        if ($metode_ambil === 'Ambil di Toko' && empty($alamat_pengiriman)) {
            $alamat_pengiriman = "Ambil langsung di dapur: " . ($toko['alamat_lengkap'] ?? 'Njam Njam Kitchen');
        }

        $no_nota = generateNoNota($conn);
        $tanggal_pesan = date('Y-m-d H:i:s');
        $batas_waktu_bayar = date('Y-m-d H:i:s', strtotime("+$batas_jam hours"));

        $tgl_esc = mysqli_real_escape_string($conn, $tanggal_acara);
        $jam_esc = mysqli_real_escape_string($conn, $jam_kirim);
        $metode_ambil_esc = mysqli_real_escape_string($conn, $metode_ambil);
        $alamat_esc = mysqli_real_escape_string($conn, $alamat_pengiriman);
        $catatan_esc = mysqli_real_escape_string($conn, $catatan_acara);
        $metode_bayar_esc = mysqli_real_escape_string($conn, $metode_bayar);

        mysqli_begin_transaction($conn);

        try {
            // 1. Simpan ke tabel pesanan
            $sql_pesanan = "INSERT INTO pesanan (
                id_user, no_nota, tanggal_pesan, batas_waktu_bayar, tanggal_acara, jam_kirim,
                metode_ambil, alamat_pengiriman, catatan_acara, diskon_voucher, total_bayar, status_pesanan
            ) VALUES (
                $id_user, '$no_nota', '$tanggal_pesan', '$batas_waktu_bayar', '$tgl_esc', '$jam_esc',
                '$metode_ambil_esc', '$alamat_esc', '$catatan_esc', $diskon_voucher, $total_bayar, 'Menunggu Bayar'
            )";

            if (!mysqli_query($conn, $sql_pesanan)) {
                throw new Exception("Gagal menyimpan data pesanan.");
            }
            $id_pesanan_baru = mysqli_insert_id($conn);

            // 2. Simpan setiap item ke tabel detail_pesanan
            foreach ($items_checkout as $item) {
                $id_m = $item['id_menu'];
                $qty_m = $item['jumlah_porsi'];
                $harga_m = $item['harga_saat_pesan'];
                $sub_m = $item['subtotal'];

                $sql_detail = "INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah_porsi, harga_saat_pesan, subtotal)
                               VALUES ($id_pesanan_baru, $id_m, $qty_m, $harga_m, $sub_m)";
                if (!mysqli_query($conn, $sql_detail)) {
                    throw new Exception("Gagal menyimpan rincian menu pesanan.");
                }
            }

            // 3. Buat catatan awal di tabel pembayaran
            $sql_bayar = "INSERT INTO pembayaran (id_pesanan, metode_bayar, jumlah_bayar, status_verifikasi)
                          VALUES ($id_pesanan_baru, '$metode_bayar_esc', $total_bayar, 'Menunggu')";
            if (!mysqli_query($conn, $sql_bayar)) {
                throw new Exception("Gagal menyiapkan data pembayaran.");
            }

            mysqli_commit($conn);
            unset($_SESSION['keranjang']);

            $_SESSION['pesan_sukses'] = "Pesanan berhasil dibuat! Segera unggah bukti transfer sebelum " . date('H:i', strtotime($batas_waktu_bayar)) . " WIB agar kuota masak tidak hangus.";
            header("Location: " . BASE_URL . "/pelanggan/detail_pesanan.php?id=" . $id_pesanan_baru);
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<main class="main-content">
    <div class="container">
        <div class="section-header">
            <h2>📋 Pengaturan Acara & Checkout</h2>
            <a href="keranjang.php" class="btn btn-secondary btn-sm">← Kembali ke Keranjang</a>
        </div>

        <?php if ($error !== '') : ?>
            <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="grid-2">
            <!-- KOLOM KIRI: FORM DETAIL ACARA -->
            <div class="card">
                <h3 class="mb-2">1. Informasi Waktu & Lokasi Acara</h3>

                <form method="POST" action="checkout.php">
                    <div class="form-group">
                        <label class="form-label">Tanggal Acara (Minimal H-<?= $min_hari; ?>)</label>
                        <input type="date" name="tanggal_acara" class="form-control" min="<?= $tanggal_minimal; ?>" value="<?= htmlspecialchars($_POST['tanggal_acara'] ?? $tanggal_minimal); ?>" required>
                        <small class="form-hint">Kapasitas maksimal dapur: <?= (int) ($toko['kuota_porsi_harian'] ?? 100); ?> porsi/hari.</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Jam Pengiriman / Pengambilan</label>
                        <input type="time" name="jam_kirim" class="form-control" value="<?= htmlspecialchars($_POST['jam_kirim'] ?? '11:00'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Metode Pengambilan</label>
                        <select name="metode_ambil" id="metodeAmbil" class="form-control" required onchange="toggleAlamatPengiriman()">
                            <option value="Diantar Kurir" <?= (($_POST['metode_ambil'] ?? '') === 'Diantar Kurir') ? 'selected' : ''; ?>>Diantar Kurir ke Lokasi Acara</option>
                            <option value="Ambil di Toko" <?= (($_POST['metode_ambil'] ?? '') === 'Ambil di Toko') ? 'selected' : ''; ?>>Ambil Sendiri di Dapur Toko</option>
                        </select>
                    </div>

                    <div class="form-group" id="grupAlamat">
                        <label class="form-label">Alamat Pengiriman Acara</label>
                        <textarea name="alamat_pengiriman" id="alamatPengiriman" class="form-control" rows="3" placeholder="Tulis alamat lengkap lokasi acara, patokan, dan nama penerima di lokasi..."><?= htmlspecialchars($_POST['alamat_pengiriman'] ?? ''); ?></textarea>
                        <small class="form-hint">Anda bebas memasukkan alamat acara yang berbeda pada setiap pemesanan.</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Catatan Acara (Opsional)</label>
                        <textarea name="catatan_acara" class="form-control" rows="2" placeholder="Contoh: Acara syukuran rumah, mohon sertakan sendok plastik & tisu."><?= htmlspecialchars($_POST['catatan_acara'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Pilih Metode Transfer</label>
                        <select name="metode_bayar" class="form-control" required>
                            <option value="Transfer Bank BCA">Transfer Bank BCA (1234567890 a.n Njam Njam Kitchen)</option>
                            <option value="Transfer Bank BRI">Transfer Bank BRI (0987654321 a.n Njam Njam Kitchen)</option>
                            <option value="Transfer Bank Mandiri">Transfer Bank Mandiri (1122334455 a.n Njam Njam Kitchen)</option>
                            <option value="QRIS">QRIS Njam Njam Kitchen</option>
                        </select>
                    </div>

                    <div class="alert alert-warning">
                        ⏳ <strong>Perhatian:</strong> Setelah klik Buat Pesanan, Anda memiliki waktu <strong><?= $batas_jam; ?> jam</strong> untuk mengunggah bukti transfer sebelum pesanan otomatis dibatalkan.
                    </div>

                    <button type="submit" name="buat_pesanan" class="btn btn-primary btn-block">Buat Pesanan Sekarang</button>
                </form>
            </div>

            <!-- KOLOM KANAN: RINGKASAN PESANAN -->
            <div class="card">
                <h3 class="mb-2">2. Ringkasan Paket Pesanan</h3>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th>Porsi</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items_checkout as $item) : ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($item['nama_menu']); ?></strong><br>
                                        <small class="text-muted"><?= formatRupiah($item['harga_saat_pesan']); ?> / porsi</small>
                                    </td>
                                    <td><?= $item['jumlah_porsi']; ?> porsi</td>
                                    <td class="text-right"><?= formatRupiah($item['subtotal']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="summary-box">
                    <div class="summary-row">
                        <span>Total Porsi Dipesan</span>
                        <strong><?= $total_porsi; ?> porsi</strong>
                    </div>
                    <div class="summary-row">
                        <span>Subtotal Menu</span>
                        <strong><?= formatRupiah($subtotal_belanja); ?></strong>
                    </div>
                    <div class="summary-row" style="color: var(--success-text);">
                        <span>Diskon Voucher Order Pertama</span>
                        <strong>- <?= formatRupiah($diskon_voucher); ?></strong>
                    </div>
                    <div class="summary-total">
                        <span>Total Tagihan</span>
                        <span><?= formatRupiah($total_bayar); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
function toggleAlamatPengiriman() {
    const metode = document.getElementById('metodeAmbil').value;
    const grupAlamat = document.getElementById('grupAlamat');
    const inputAlamat = document.getElementById('alamatPengiriman');

    if (metode === 'Ambil di Toko') {
        grupAlamat.style.display = 'none';
        inputAlamat.removeAttribute('required');
    } else {
        grupAlamat.style.display = 'block';
        inputAlamat.setAttribute('required', 'required');
    }
}
toggleAlamatPengiriman();
</script>

<?php include '../includes/footer.php'; ?>