<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibPelanggan();
$page_title = "Checkout Pesanan";

if (empty($_SESSION['keranjang'])) {
    $_SESSION['pesan_error'] = "Keranjang masih kosong. Silakan pilih menu terlebih dahulu.";
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

$toko = getProfilToko($conn);
if (($toko['status_toko'] ?? 'Buka') === 'Tutup') {
    $_SESSION['pesan_error'] = "Maaf, toko sedang tutup sementara sehingga belum dapat menerima pesanan baru.";
    header("Location: " . BASE_URL . "/pelanggan/keranjang.php");
    exit;
}

$items_checkout   = [];
$total_porsi      = 0;
$subtotal_belanja = 0;

$stmt_m = mysqli_prepare($conn, "SELECT id_menu, nama_menu, minimal_porsi, harga_satuan FROM menu WHERE id_menu = ? AND status_menu = 'Tersedia' LIMIT 1");
foreach ($_SESSION['keranjang'] as $id_menu_raw => $qty_raw) {
    $id_menu = (int) $id_menu_raw;
    $qty     = (int) $qty_raw;

    mysqli_stmt_bind_param($stmt_m, "i", $id_menu);
    mysqli_stmt_execute($stmt_m);
    $res_m = mysqli_stmt_get_result($stmt_m);
    $m = mysqli_fetch_assoc($res_m);

    if ($m && $qty >= (int) $m['minimal_porsi']) {
        $harga    = (int) $m['harga_satuan'];
        $subtotal = $qty * $harga;
        $items_checkout[] = [
            'id_menu'          => (int) $m['id_menu'],
            'nama_menu'        => $m['nama_menu'],
            'harga_saat_pesan' => $harga,
            'jumlah_porsi'     => $qty,
            'subtotal'         => $subtotal
        ];
        $total_porsi      += $qty;
        $subtotal_belanja += $subtotal;
    }
}
mysqli_stmt_close($stmt_m);

if (empty($items_checkout)) {
    unset($_SESSION['keranjang']);
    $_SESSION['pesan_error'] = "Menu di keranjang sudah tidak tersedia atau kurang dari minimal porsi.";
    header("Location: " . BASE_URL . "/index.php");
    exit;
}

$id_user        = (int) $_SESSION['id_user'];
$diskon_voucher = cekVoucherOrderPertama($conn, $id_user);
$total_bayar    = max(0, $subtotal_belanja - $diskon_voucher);

$alamat_default = '';
$stmt_u = mysqli_prepare($conn, "SELECT alamat FROM users WHERE id_user = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_u, "i", $id_user);
mysqli_stmt_execute($stmt_u);
$res_u = mysqli_stmt_get_result($stmt_u);
if ($ru = mysqli_fetch_assoc($res_u)) {
    $alamat_default = $ru['alamat'] ?? '';
}
mysqli_stmt_close($stmt_u);

$min_hari        = (int) ($toko['minimal_hari_pesan'] ?? 1);
$tanggal_minimal = date('Y-m-d', strtotime("+$min_hari days"));
$batas_jam       = (int) ($toko['batas_jam_bayar'] ?? 2);
$error           = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_pesanan'])) {
    wajibCsrf();
    $tanggal_acara     = trim($_POST['tanggal_acara'] ?? '');
    $jam_kirim         = trim($_POST['jam_kirim'] ?? '');
    $metode_ambil      = ($_POST['metode_ambil'] ?? '') === 'Ambil di Toko' ? 'Ambil di Toko' : 'Diantar Kurir';
    $alamat_pengiriman = trim($_POST['alamat_pengiriman'] ?? '');
    $catatan_acara     = trim($_POST['catatan_acara'] ?? '');
    $metode_bayar      = trim($_POST['metode_bayar'] ?? '');

    $sisa_kuota = cekSisaKuota($conn, $tanggal_acara);

    if ($tanggal_acara === '' || $jam_kirim === '' || $metode_bayar === '') {
        $error = "Tanggal acara, jam pengiriman, dan metode pembayaran wajib diisi.";
    } elseif ($tanggal_acara < $tanggal_minimal) {
        $error = "Pemesanan harus dilakukan minimal H-$min_hari sebelum acara (paling cepat tanggal " . formatTanggalIndo($tanggal_minimal) . ").";
    } elseif ($total_porsi > $sisa_kuota) {
        $error = "Maaf, sisa kuota masak dapur pada tanggal " . formatTanggalIndo($tanggal_acara) . " hanya tersisa $sisa_kuota porsi (pesanan Anda $total_porsi porsi).";
    } elseif ($metode_ambil === 'Diantar Kurir' && $alamat_pengiriman === '') {
        $error = "Alamat pengiriman wajib diisi jika memilih Diantar Kurir.";
    } else {
        if ($metode_ambil === 'Ambil di Toko' && $alamat_pengiriman === '') {
            $alamat_pengiriman = "Ambil langsung di dapur: " . ($toko['alamat_lengkap'] ?? 'Njam Njam Kitchen');
        }

        $no_nota           = generateNoNota($conn);
        $tanggal_pesan     = date('Y-m-d H:i:s');
        $batas_waktu_bayar = date('Y-m-d H:i:s', strtotime("+$batas_jam hours"));
        $status_awal       = 'Menunggu Bayar';
        $status_verif_awal = 'Menunggu';

        mysqli_begin_transaction($conn);

        try {
            $stmt_p = mysqli_prepare($conn, "INSERT INTO pesanan (
                id_user, no_nota, tanggal_pesan, batas_waktu_bayar, tanggal_acara, jam_kirim,
                metode_ambil, alamat_pengiriman, catatan_acara, diskon_voucher, total_bayar, status_pesanan
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param(
                $stmt_p,
                "issssssssiis",
                $id_user, $no_nota, $tanggal_pesan, $batas_waktu_bayar, $tanggal_acara, $jam_kirim,
                $metode_ambil, $alamat_pengiriman, $catatan_acara, $diskon_voucher, $total_bayar, $status_awal
            );
            if (!mysqli_stmt_execute($stmt_p)) {
                throw new Exception("Gagal menyimpan data pesanan.");
            }
            $id_pesanan_baru = (int) mysqli_insert_id($conn);
            mysqli_stmt_close($stmt_p);

            $stmt_d = mysqli_prepare($conn, "INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah_porsi, harga_saat_pesan, subtotal) VALUES (?, ?, ?, ?, ?)");
            foreach ($items_checkout as $item) {
                mysqli_stmt_bind_param($stmt_d, "iiiii", $id_pesanan_baru, $item['id_menu'], $item['jumlah_porsi'], $item['harga_saat_pesan'], $item['subtotal']);
                if (!mysqli_stmt_execute($stmt_d)) {
                    throw new Exception("Gagal menyimpan rincian menu pesanan.");
                }
            }
            mysqli_stmt_close($stmt_d);

            $stmt_b = mysqli_prepare($conn, "INSERT INTO pembayaran (id_pesanan, metode_bayar, jumlah_bayar, status_verifikasi) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_b, "isis", $id_pesanan_baru, $metode_bayar, $total_bayar, $status_verif_awal);
            if (!mysqli_stmt_execute($stmt_b)) {
                throw new Exception("Gagal menyiapkan data pembayaran.");
            }
            mysqli_stmt_close($stmt_b);

            mysqli_commit($conn);
            unset($_SESSION['keranjang']);

            $_SESSION['flash_sukses_bayar'] = "Pesanan berhasil dibuat! Segera unggah bukti transfer sebelum " . date('H:i', strtotime($batas_waktu_bayar)) . " WIB agar kuota masak tidak hangus.";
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
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
            <h2>📋 Pengaturan Acara & Checkout</h2>
            <a href="keranjang.php" class="btn btn-sm">← Kembali ke Keranjang</a>
        </div>

        <?php if ($error !== '') : ?>
            <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="profile-grid">
            <div class="card">
                <h3 style="margin-bottom:14px;">1. Informasi Waktu & Lokasi Acara</h3>

                <form method="POST" action="checkout.php">
                    <?php echo csrfField(); ?>
                    <div class="form-group">
                        <label class="form-label">Tanggal Acara (Minimal H-<?= $min_hari; ?>)</label>
                        <input type="date" name="tanggal_acara" class="form-control" min="<?= $tanggal_minimal; ?>" value="<?= htmlspecialchars($_POST['tanggal_acara'] ?? $tanggal_minimal); ?>" required>
                        <small style="color:#6B6560;">Kapasitas maksimal dapur: <?= (int) ($toko['kuota_porsi_harian'] ?? 100); ?> porsi/hari.</small>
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
                        <textarea name="alamat_pengiriman" id="alamatPengiriman" class="form-control" rows="3" placeholder="Tulis alamat lengkap lokasi acara..."><?= htmlspecialchars($_POST['alamat_pengiriman'] ?? $alamat_default); ?></textarea>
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

                    <div class="alert">
                        ⏳ <strong>Perhatian:</strong> Setelah klik Buat Pesanan, Anda memiliki waktu <strong><?= $batas_jam; ?> jam</strong> untuk mengunggah bukti transfer sebelum pesanan otomatis dibatalkan.
                    </div>

                    <button type="submit" name="buat_pesanan" class="btn btn-primary btn-block">Buat Pesanan Sekarang</button>
                </form>
            </div>

            <div class="card">
                <h3 style="margin-bottom:14px;">2. Ringkasan Paket Pesanan</h3>

                <table class="table" style="margin-bottom:16px;">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Porsi</th>
                            <th style="text-align:right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items_checkout as $item) : ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($item['nama_menu']); ?></strong><br>
                                    <small style="color:#6B6560;"><?= formatRupiah($item['harga_saat_pesan']); ?> / porsi</small>
                                </td>
                                <td><?= $item['jumlah_porsi']; ?> porsi</td>
                                <td style="text-align:right;"><?= formatRupiah($item['subtotal']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div style="background:#FAF8F5; border:1px solid #E2DDD5; border-radius:12px; padding:16px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                        <span>Total Porsi Dipesan</span>
                        <strong><?= $total_porsi; ?> porsi</strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                        <span>Subtotal Menu</span>
                        <strong><?= formatRupiah($subtotal_belanja); ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:10px; color:#3B6E5C;">
                        <span>Diskon Voucher Order Pertama</span>
                        <strong>- <?= formatRupiah($diskon_voucher); ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; padding-top:10px; border-top:1px dashed #D6CFC4; font-size:1.08rem; font-weight:800; color:#D95D39;">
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