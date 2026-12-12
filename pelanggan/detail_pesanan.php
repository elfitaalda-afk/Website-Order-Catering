<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_user    = (int) $_SESSION['id_user'];
$id_pesanan = (int) ($_GET['id'] ?? $_GET['id_pesanan'] ?? 0);

if ($id_pesanan <= 0) {
    header("Location: pesanan_saya.php");
    exit;
}

// Deteksi kolom tabel pesanan secara dinamis
$kolom_pesanan = [];
$res_kp = mysqli_query($conn, "SHOW COLUMNS FROM pesanan");
if ($res_kp) {
    while ($c = mysqli_fetch_assoc($res_kp)) {
        $kolom_pesanan[] = $c['Field'];
    }
}

$col_kode = '';
foreach (['kode_pesanan', 'no_nota', 'kode_order'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_kode = $k; break; }
}

$col_total = 'total_harga';
foreach (['total_harga', 'total_bayar', 'total', 'grand_total'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_total = $k; break; }
}

$col_status = 'status_pesanan';
foreach (['status_pesanan', 'status'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_status = $k; break; }
}

$col_status_bayar = in_array('status_pembayaran', $kolom_pesanan) ? 'status_pembayaran' : '';

$col_bukti_p = '';
foreach (['bukti_bayar', 'bukti_transfer', 'bukti_pembayaran'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_bukti_p = $k; break; }
}

$col_metode_p = '';
foreach (['metode_pembayaran', 'metode_transfer', 'metode'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_metode_p = $k; break; }
}

$col_acara = '';
foreach (['tanggal_acara', 'tgl_acara', 'tanggal_kirim', 'tgl_kirim'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_acara = $k; break; }
}

$col_waktu = '';
foreach (['waktu_acara', 'jam_acara', 'jam_kirim', 'waktu_kirim'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_waktu = $k; break; }
}

$col_pengiriman = '';
foreach (['metode_pengiriman', 'jenis_pengiriman', 'pengiriman'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_pengiriman = $k; break; }
}

$col_alamat = '';
foreach (['alamat_pengiriman', 'alamat'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_alamat = $k; break; }
}

$col_catatan = '';
foreach (['catatan', 'keterangan'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_catatan = $k; break; }
}

// Ambil data pesanan milik pelanggan
$q_order = mysqli_query($conn, "SELECT * FROM pesanan WHERE id_pesanan = $id_pesanan AND id_user = $id_user LIMIT 1");
if (!$q_order || mysqli_num_rows($q_order) === 0) {
    header("Location: pesanan_saya.php");
    exit;
}
$pesanan = mysqli_fetch_assoc($q_order);

// Cek tabel pembayaran jika tersedia
$ada_tabel_pembayaran = false;
$kolom_pb = [];
$cek_pb = mysqli_query($conn, "SHOW TABLES LIKE 'pembayaran'");
if ($cek_pb && mysqli_num_rows($cek_pb) > 0) {
    $ada_tabel_pembayaran = true;
    $res_kpb = mysqli_query($conn, "SHOW COLUMNS FROM pembayaran");
    if ($res_kpb) {
        while ($cp = mysqli_fetch_assoc($res_kpb)) {
            $kolom_pb[] = $cp['Field'];
        }
    }
}

$col_pb_metode = '';
foreach (['metode_pembayaran', 'metode_transfer', 'metode', 'bank', 'bank_tujuan', 'nama_bank'] as $k) {
    if (in_array($k, $kolom_pb)) { $col_pb_metode = $k; break; }
}

$col_pb_bukti = '';
foreach (['bukti_transfer', 'bukti_bayar', 'bukti_pembayaran', 'file_bukti', 'foto_bukti', 'bukti'] as $k) {
    if (in_array($k, $kolom_pb)) { $col_pb_bukti = $k; break; }
}

$col_pb_status = '';
foreach (['status_verifikasi', 'status_pembayaran', 'status_bayar', 'status'] as $k) {
    if (in_array($k, $kolom_pb)) { $col_pb_status = $k; break; }
}

$col_pb_tgl = '';
foreach (['tanggal_upload', 'tgl_upload', 'tanggal_bayar', 'tgl_bayar', 'created_at', 'waktu_upload'] as $k) {
    if (in_array($k, $kolom_pb)) { $col_pb_tgl = $k; break; }
}

$col_pb_nominal = '';
foreach (['jumlah_bayar', 'nominal', 'total_bayar', 'jumlah'] as $k) {
    if (in_array($k, $kolom_pb)) { $col_pb_nominal = $k; break; }
}

$error_upload = '';

// Proses upload bukti transfer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bukti_transfer'])) {
    $metode_dipilih = mysqli_real_escape_string($conn, trim($_POST['metode_pembayaran'] ?? 'Transfer Bank'));

    if ($_FILES['bukti_transfer']['error'] === UPLOAD_ERR_NO_FILE) {
        $error_upload = "Silakan pilih file foto bukti transfer terlebih dahulu.";
    } elseif ($_FILES['bukti_transfer']['error'] !== UPLOAD_ERR_OK) {
        $error_upload = "Terjadi kesalahan saat mengunggah file. Ukuran maksimal 2MB.";
    } else {
        $ext = strtolower(pathinfo($_FILES['bukti_transfer']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $error_upload = "Format file harus JPG, PNG, atau WEBP.";
        } elseif ($_FILES['bukti_transfer']['size'] > 2 * 1024 * 1024) {
            $error_upload = "Ukuran file melebihi batas maksimal 2MB.";
        } else {
            if (!is_dir('../uploads/bukti')) {
                mkdir('../uploads/bukti', 0777, true);
            }
            $nama_file_bukti = 'bukti_' . $id_pesanan . '_' . time() . '.' . $ext;
            $tujuan_upload   = '../uploads/bukti/' . $nama_file_bukti;

            if (move_uploaded_file($_FILES['bukti_transfer']['tmp_name'], $tujuan_upload)) {
                $bukti_esc   = mysqli_real_escape_string($conn, $nama_file_bukti);
                $total_bayar = (float) ($pesanan[$col_total] ?? 0);

                if ($ada_tabel_pembayaran) {
                    $cek_existing = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_pesanan = $id_pesanan LIMIT 1");
                    if ($cek_existing && mysqli_num_rows($cek_existing) > 0) {
                        $set_pb = [];
                        if ($col_pb_metode !== '') { $set_pb[] = "$col_pb_metode = '$metode_dipilih'"; }
                        if ($col_pb_bukti !== '')  { $set_pb[] = "$col_pb_bukti = '$bukti_esc'"; }
                        if ($col_pb_status !== '') { $set_pb[] = "$col_pb_status = 'Menunggu Verifikasi'"; }
                        if ($col_pb_tgl !== '')    { $set_pb[] = "$col_pb_tgl = NOW()"; }
                        if ($col_pb_nominal !== ''){ $set_pb[] = "$col_pb_nominal = $total_bayar"; }
                        if (!empty($set_pb)) {
                            mysqli_query($conn, "UPDATE pembayaran SET " . implode(', ', $set_pb) . " WHERE id_pesanan = $id_pesanan");
                        }
                    } else {
                        $ins_cols = ['id_pesanan'];
                        $ins_vals = [(string) $id_pesanan];
                        if ($col_pb_metode !== '') { $ins_cols[] = $col_pb_metode;  $ins_vals[] = "'$metode_dipilih'"; }
                        if ($col_pb_bukti !== '')  { $ins_cols[] = $col_pb_bukti;   $ins_vals[] = "'$bukti_esc'"; }
                        if ($col_pb_status !== '') { $ins_cols[] = $col_pb_status;  $ins_vals[] = "'Menunggu Verifikasi'"; }
                        if ($col_pb_nominal !== ''){ $ins_cols[] = $col_pb_nominal; $ins_vals[] = (string) $total_bayar; }
                        if ($col_pb_tgl !== '')    { $ins_cols[] = $col_pb_tgl;     $ins_vals[] = "NOW()"; }
                        mysqli_query($conn, "INSERT INTO pembayaran (" . implode(', ', $ins_cols) . ") VALUES (" . implode(', ', $ins_vals) . ")");
                    }
                }

                $updates_pesanan = [];
                $status_saat_ini = $pesanan[$col_status] ?? 'Menunggu Bayar';
                if (in_array($status_saat_ini, ['Menunggu Bayar', 'Belum Bayar', ''])) {
                    $updates_pesanan[] = "$col_status = 'Menunggu Konfirmasi'";
                }
                if ($col_status_bayar !== '') {
                    $updates_pesanan[] = "$col_status_bayar = 'Menunggu Verifikasi'";
                }
                if ($col_bukti_p !== '') {
                    $updates_pesanan[] = "$col_bukti_p = '$bukti_esc'";
                }
                if ($col_metode_p !== '') {
                    $updates_pesanan[] = "$col_metode_p = '$metode_dipilih'";
                }

                if (!empty($updates_pesanan)) {
                    mysqli_query($conn, "UPDATE pesanan SET " . implode(', ', $updates_pesanan) . " WHERE id_pesanan = $id_pesanan");
                }

                $_SESSION['flash_sukses_bayar'] = "Bukti pembayaran berhasil dikirim! Pesanan Anda sedang menunggu konfirmasi dari Admin Njam-njam Kitchen.";
                header("Location: detail_pesanan.php?id=" . $id_pesanan);
                exit;
            } else {
                $error_upload = "Gagal menyimpan file ke server.";
            }
        }
    }
}

// Ambil info pembayaran terbaru
$data_pembayaran = null;
if ($ada_tabel_pembayaran) {
    $q_pb = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_pesanan = $id_pesanan ORDER BY 1 DESC LIMIT 1");
    if ($q_pb && mysqli_num_rows($q_pb) > 0) {
        $data_pembayaran = mysqli_fetch_assoc($q_pb);
    }
}

$file_bukti = '';
if ($data_pembayaran && $col_pb_bukti !== '' && !empty($data_pembayaran[$col_pb_bukti])) {
    $file_bukti = $data_pembayaran[$col_pb_bukti];
} elseif ($col_bukti_p !== '' && !empty($pesanan[$col_bukti_p])) {
    $file_bukti = $pesanan[$col_bukti_p];
}

$url_bukti = '';
if ($file_bukti !== '') {
    foreach (['../uploads/bukti/', '../uploads/', '../assets/img/bukti/', '../assets/img/', '../'] as $dir) {
        if (file_exists($dir . basename($file_bukti))) {
            $url_bukti = $dir . basename($file_bukti);
            break;
        }
    }
}

$status_verifikasi = 'Belum Upload Bukti';
if ($data_pembayaran && $col_pb_status !== '' && !empty($data_pembayaran[$col_pb_status])) {
    $status_verifikasi = $data_pembayaran[$col_pb_status];
} elseif ($col_status_bayar !== '' && !empty($pesanan[$col_status_bayar])) {
    $status_verifikasi = $pesanan[$col_status_bayar];
} elseif ($file_bukti !== '') {
    $status_verifikasi = 'Menunggu Verifikasi';
}

$metode_tersimpan = ($data_pembayaran && $col_pb_metode !== '' && !empty($data_pembayaran[$col_pb_metode]))
    ? $data_pembayaran[$col_pb_metode]
    : (($col_metode_p !== '' && !empty($pesanan[$col_metode_p])) ? $pesanan[$col_metode_p] : 'Transfer Bank BRI');

$waktu_upload   = ($data_pembayaran && $col_pb_tgl !== '' && !empty($data_pembayaran[$col_pb_tgl])) ? date('d/m/Y H:i', strtotime($data_pembayaran[$col_pb_tgl])) : '';
$status_pesanan = $pesanan[$col_status] ?? 'Menunggu Bayar';
if ($file_bukti !== '' && in_array($status_pesanan, ['Menunggu Bayar', 'Belum Bayar'])) {
    $status_pesanan = 'Menunggu Konfirmasi';
}

// Ambil rincian menu yang dipesan
$kolom_detail = [];
$res_kd = mysqli_query($conn, "SHOW COLUMNS FROM detail_pesanan");
if ($res_kd) {
    while ($cd = mysqli_fetch_assoc($res_kd)) {
        $kolom_detail[] = $cd['Field'];
    }
}
$col_qty = 'jumlah';
foreach (['jumlah', 'qty', 'porsi', 'jumlah_porsi'] as $k) {
    if (in_array($k, $kolom_detail)) { $col_qty = $k; break; }
}
$col_harga = 'harga_satuan';
foreach (['harga_satuan', 'harga', 'harga_menu'] as $k) {
    if (in_array($k, $kolom_detail)) { $col_harga = $k; break; }
}

$items_pesanan = [];
$q_items = mysqli_query($conn, "SELECT dp.*, m.nama_menu FROM detail_pesanan dp LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = $id_pesanan");
if ($q_items) {
    while ($it = mysqli_fetch_assoc($q_items)) {
        $items_pesanan[] = $it;
    }
}

// Tangkap notifikasi dari checkout maupun upload bukti
$flash_sukses = $_SESSION['flash_sukses_bayar'] ?? $_SESSION['flash_pesanan'] ?? $_SESSION['success'] ?? '';
unset($_SESSION['flash_sukses_bayar'], $_SESSION['flash_pesanan'], $_SESSION['success']);

$kode_nota = ($col_kode !== '' && !empty($pesanan[$col_kode])) ? $pesanan[$col_kode] : ('NNK-' . str_pad($id_pesanan, 4, '0', STR_PAD_LEFT));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail &amp; Pembayaran - <?php echo htmlspecialchars($kode_nota); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=5">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div style="max-width:920px; margin:0 auto; padding-bottom:32px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
        <div>
            <a href="pesanan_saya.php" style="font-size:0.85rem; font-weight:700; color:#D95D39; text-decoration:none;">← Kembali ke Pesanan Saya</a>
            <h1 style="margin:4px 0 0; font-size:1.5rem; color:#231F20;">Detail Pesanan #<?php echo htmlspecialchars($kode_nota); ?></h1>
        </div>
        <a href="cetak_nota.php?id=<?php echo $id_pesanan; ?>" style="padding:9px 16px; border-radius:10px; border:1px solid #E2DDD5; background:#FFFFFF; color:#231F20; font-weight:700; font-size:0.85rem; text-decoration:none;">🖨️ Cetak Nota</a>
    </div>

    <?php if ($flash_sukses !== ''): ?>
        <div style="background:#EAF4F0; border:1.5px solid #3B6E5C; color:#244B3E; padding:16px 18px; border-radius:14px; margin-bottom:18px; font-weight:600;">
            ✅ <?php echo htmlspecialchars($flash_sukses); ?>
        </div>
    <?php endif; ?>

    <?php if ($error_upload !== ''): ?>
        <div style="background:#FDF0EC; border:1.5px solid #D95D39; color:#9E381B; padding:14px 18px; border-radius:14px; margin-bottom:18px; font-weight:600;">
            ⚠️ <?php echo htmlspecialchars($error_upload); ?>
        </div>
    <?php endif; ?>

    <?php if ($file_bukti !== '' && in_array($status_pesanan, ['Menunggu Konfirmasi', 'Menunggu Bayar'])): ?>
        <div style="background:#FFFBEB; border:1.5px solid #F59E0B; border-radius:16px; padding:18px 20px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
            <div>
                <div style="font-weight:800; color:#92400E; font-size:1rem; margin-bottom:4px;">⏳ Bukti Pembayaran Diterima — Menunggu Konfirmasi Toko</div>
                <p style="margin:0; font-size:0.86rem; color:#78350F; line-height:1.5;">
                    Admin <strong>Njam-njam Kitchen</strong> sedang mengecek bukti transfer Anda. Setelah dikonfirmasi, status pesanan otomatis berubah menjadi <strong>Diproses</strong>.
                </p>
            </div>
            <a href="pesanan_saya.php" style="padding:10px 16px; border-radius:10px; background:#D95D39; color:#FFFFFF; font-weight:700; font-size:0.84rem; text-decoration:none; white-space:nowrap;">
                Lihat Daftar Pesanan →
            </a>
        </div>
    <?php elseif ($status_pesanan === 'Diproses'): ?>
        <div style="background:#EAF4F0; border:1.5px solid #3B6E5C; border-radius:16px; padding:18px 20px; margin-bottom:20px;">
            <div style="font-weight:800; color:#244B3E; font-size:1rem; margin-bottom:4px;">🍳 Pembayaran Terkonfirmasi — Pesanan Sedang Diproses Dapur</div>
            <p style="margin:0; font-size:0.86rem; color:#2F5D4E;">Pembayaran Anda sudah diverifikasi admin dan menu katering sedang disiapkan sesuai jadwal acara.</p>
        </div>
    <?php elseif ($status_pesanan === 'Dikirim'): ?>
        <div style="background:#EFF6FF; border:1.5px solid #3B82F6; border-radius:16px; padding:18px 20px; margin-bottom:20px;">
            <div style="font-weight:800; color:#1E40AF; font-size:1rem; margin-bottom:4px;">🚚 Pesanan Sedang Dikirim</div>
            <p style="margin:0; font-size:0.86rem; color:#1E3A8A;">Kurir sedang mengantarkan pesanan katering ke alamat tujuan Anda.</p>
        </div>
    <?php elseif ($status_pesanan === 'Selesai'): ?>
        <div style="background:#EAF4F0; border:1.5px solid #3B6E5C; border-radius:16px; padding:18px 20px; margin-bottom:20px;">
            <div style="font-weight:800; color:#244B3E; font-size:1rem; margin-bottom:4px;">✅ Pesanan Selesai</div>
            <p style="margin:0; font-size:0.86rem; color:#2F5D4E;">Terima kasih telah memesan di Njam-njam Kitchen!</p>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Pesanan & Pengiriman -->
    <div style="background:#FFFFFF; border:1px solid #E2DDD5; border-radius:18px; padding:22px; margin-bottom:20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding-bottom:14px; border-bottom:1px solid #EFECE6; margin-bottom:16px;">
            <strong style="font-size:1.05rem; color:#231F20;">Ringkasan Pesanan &amp; Pengiriman</strong>
            <span style="padding:5px 12px; border-radius:999px; font-size:0.8rem; font-weight:700; background:#FDF0EC; color:#D95D39;">
                Status Pesanan: <?php echo htmlspecialchars($status_pesanan); ?>
            </span>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:14px; font-size:0.88rem; margin-bottom:18px;">
            <div>
                <span style="color:#6B6560; display:block;">Jadwal Acara / Kirim</span>
                <strong>
                    <?php echo ($col_acara !== '' && !empty($pesanan[$col_acara])) ? date('d M Y', strtotime($pesanan[$col_acara])) : '-'; ?>
                    <?php echo ($col_waktu !== '' && !empty($pesanan[$col_waktu])) ? '• Pukul ' . htmlspecialchars($pesanan[$col_waktu]) : ''; ?>
                </strong>
            </div>
            <div>
                <span style="color:#6B6560; display:block;">Pengiriman</span>
                <strong><?php echo htmlspecialchars(($col_pengiriman !== '' ? ($pesanan[$col_pengiriman] ?? 'Diantar Kurir') : 'Diantar Kurir')); ?></strong>
            </div>
            <div>
                <span style="color:#6B6560; display:block;">Alamat Tujuan</span>
                <strong><?php echo htmlspecialchars(($col_alamat !== '' ? ($pesanan[$col_alamat] ?? '-') : '-')); ?></strong>
            </div>
        </div>

        <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
            <thead>
                <tr style="background:#FAF8F5; text-align:left; color:#6B6560;">
                    <th style="padding:10px 12px; border-radius:8px 0 0 8px;">Menu</th>
                    <th style="padding:10px 12px;">Jumlah</th>
                    <th style="padding:10px 12px; text-align:right; border-radius:0 8px 8px 0;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items_pesanan as $it): ?>
                    <?php
                        $qty_it = (int) ($it[$col_qty] ?? 1);
                        $hrg_it = (float) ($it[$col_harga] ?? 0);
                        $sub_it = isset($it['subtotal']) ? (float) $it['subtotal'] : ($qty_it * $hrg_it);
                    ?>
                    <tr style="border-bottom:1px solid #F2EFE9;">
                        <td style="padding:10px 12px; font-weight:600;"><?php echo htmlspecialchars($it['nama_menu'] ?? 'Menu Katering'); ?></td>
                        <td style="padding:10px 12px;"><?php echo $qty_it; ?> porsi</td>
                        <td style="padding:10px 12px; text-align:right; font-weight:700;">Rp <?php echo number_format($sub_it, 0, ',', '.'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="padding:14px 12px 4px; font-weight:800; font-size:1rem;">Total Pembayaran</td>
                    <td style="padding:14px 12px 4px; text-align:right; font-weight:800; font-size:1.1rem; color:#D95D39;">
                        Rp <?php echo number_format((float) ($pesanan[$col_total] ?? 0), 0, ',', '.'); ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Pembayaran & Upload Bukti Transfer -->
    <div style="background:#FFFFFF; border:1px solid #E2DDD5; border-radius:18px; padding:22px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <strong style="font-size:1.05rem; color:#231F20;">Pembayaran &amp; Bukti Transfer</strong>
            <span style="padding:5px 12px; border-radius:999px; font-size:0.78rem; font-weight:700; background:<?php echo ($status_verifikasi === 'Terverifikasi' || $status_verifikasi === 'Lunas') ? '#EAF4F0' : '#FEF3C7'; ?>; color:<?php echo ($status_verifikasi === 'Terverifikasi' || $status_verifikasi === 'Lunas') ? '#244B3E' : '#92400E'; ?>;">
                Status Verifikasi: <?php echo htmlspecialchars($status_verifikasi === 'Menunggu Verifikasi' ? 'Menunggu Pengecekan Admin' : $status_verifikasi); ?>
            </span>
        </div>

        <div style="background:#FAF8F5; border:1px solid #E2DDD5; border-radius:12px; padding:14px 16px; font-size:0.86rem; margin-bottom:18px;">
            <strong style="display:block; margin-bottom:6px; color:#231F20;">Rekening Pembayaran Njam-njam Kitchen:</strong>
            <ul style="margin:0; padding-left:18px; color:#4B4642; line-height:1.6;">
                <li><strong>BRI:</strong> 0099887766 a.n Njam-njam Kitchen</li>
                <li><strong>Mandiri:</strong> 1122334455 a.n Njam-njam Kitchen</li>
            </ul>
        </div>

        <?php if ($url_bukti !== ''): ?>
            <div style="margin-bottom:16px;">
                <p style="font-size:0.85rem; color:#6B6560; margin-bottom:10px;">
                    Bukti transfer yang diunggah <?php echo $waktu_upload !== '' ? '(' . htmlspecialchars($waktu_upload) . ')' : ''; ?> via <strong><?php echo htmlspecialchars($metode_tersimpan); ?></strong>:
                </p>
                <div style="max-width:340px; border-radius:14px; overflow:hidden; border:1.5px solid #E2DDD5; background:#FAF8F5;">
                    <a href="<?php echo htmlspecialchars($url_bukti); ?>" target="_blank" title="Klik untuk memperbesar">
                        <img src="<?php echo htmlspecialchars($url_bukti); ?>" alt="Bukti Transfer" style="width:100%; display:block; object-fit:cover;">
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!in_array($status_pesanan, ['Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'])): ?>
            <?php if ($url_bukti !== ''): ?>
                <details style="margin-top:12px; border-top:1px dashed #E2DDD5; padding-top:12px;">
                    <summary style="cursor:pointer; font-size:0.85rem; font-weight:700; color:#D95D39;">
                        🔄 Salah unggah foto? Klik di sini untuk mengganti bukti transfer
                    </summary>
                    <form method="POST" enctype="multipart/form-data" style="margin-top:14px;">
                        <div style="margin-bottom:12px;">
                            <label style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Metode Transfer yang Digunakan</label>
                            <select name="metode_pembayaran" style="width:100%; padding:11px 14px; border-radius:10px; border:1px solid #DCD6CD; font-family:inherit;">
                                <option value="Transfer Bank BRI" <?php echo ($metode_tersimpan === 'Transfer Bank BRI') ? 'selected' : ''; ?>>Transfer Bank BRI</option>
                                <option value="Transfer Bank Mandiri" <?php echo ($metode_tersimpan === 'Transfer Bank Mandiri') ? 'selected' : ''; ?>>Transfer Bank Mandiri</option>
                                <option value="Transfer Bank BCA" <?php echo ($metode_tersimpan === 'Transfer Bank BCA') ? 'selected' : ''; ?>>Transfer Bank BCA</option>
                                <option value="QRIS / E-Wallet" <?php echo ($metode_tersimpan === 'QRIS / E-Wallet') ? 'selected' : ''; ?>>QRIS / E-Wallet</option>
                            </select>
                        </div>

                        <div style="margin-bottom:14px;">
                            <label style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Upload Ulang Foto Bukti Transfer (JPG/PNG, Maks 2MB)</label>
                            <input type="file" name="bukti_transfer" accept="image/jpeg,image/png,image/webp" required style="width:100%; padding:10px; border:1px solid #DCD6CD; border-radius:10px; background:#FAF8F5;">
                        </div>

                        <button type="submit" style="width:100%; padding:13px; border:none; border-radius:12px; background:#D95D39; color:#FFFFFF; font-weight:700; font-size:0.92rem; cursor:pointer;">
                            Perbarui Bukti Pembayaran
                        </button>
                    </form>
                </details>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <div style="margin-bottom:12px;">
                        <label style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Metode Transfer yang Digunakan</label>
                        <select name="metode_pembayaran" style="width:100%; padding:11px 14px; border-radius:10px; border:1px solid #DCD6CD; font-family:inherit;">
                            <option value="Transfer Bank BRI" <?php echo ($metode_tersimpan === 'Transfer Bank BRI') ? 'selected' : ''; ?>>Transfer Bank BRI</option>
                            <option value="Transfer Bank Mandiri" <?php echo ($metode_tersimpan === 'Transfer Bank Mandiri') ? 'selected' : ''; ?>>Transfer Bank Mandiri</option>
                            <option value="Transfer Bank BCA" <?php echo ($metode_tersimpan === 'Transfer Bank BCA') ? 'selected' : ''; ?>>Transfer Bank BCA</option>
                            <option value="QRIS / E-Wallet" <?php echo ($metode_tersimpan === 'QRIS / E-Wallet') ? 'selected' : ''; ?>>QRIS / E-Wallet</option>
                        </select>
                    </div>

                    <div style="margin-bottom:14px;">
                        <label style="display:block; font-size:0.84rem; font-weight:700; margin-bottom:6px;">Upload Foto Bukti Transfer (JPG/PNG, Maks 2MB)</label>
                        <input type="file" name="bukti_transfer" accept="image/jpeg,image/png,image/webp" required style="width:100%; padding:10px; border:1px solid #DCD6CD; border-radius:10px; background:#FAF8F5;">
                    </div>

                    <button type="submit" style="width:100%; padding:13px; border:none; border-radius:12px; background:#D95D39; color:#FFFFFF; font-weight:700; font-size:0.92rem; cursor:pointer;">
                        Kirim Bukti Pembayaran
                    </button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>