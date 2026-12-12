<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$id_user    = (int) $_SESSION['id_user'];
$role_user  = $_SESSION['role'] ?? 'pelanggan';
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

$col_diskon = '';
foreach (['diskon', 'diskon_voucher', 'potongan', 'voucher'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_diskon = $k; break; }
}

$col_status = 'status_pesanan';
foreach (['status_pesanan', 'status'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_status = $k; break; }
}

$col_status_bayar = in_array('status_pembayaran', $kolom_pesanan) ? 'status_pembayaran' : '';

$col_metode_p = '';
foreach (['metode_pembayaran', 'metode_transfer', 'metode'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_metode_p = $k; break; }
}

$col_bukti_p = '';
foreach (['bukti_bayar', 'bukti_transfer', 'bukti_pembayaran'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_bukti_p = $k; break; }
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

$col_tgl_pesan = '';
foreach (['created_at', 'tanggal_pesan', 'tgl_pesan', 'tanggal_order'] as $k) {
    if (in_array($k, $kolom_pesanan)) { $col_tgl_pesan = $k; break; }
}

// Ambil data pesanan & pemesan
$where_owner = ($role_user === 'admin') ? "" : "AND p.id_user = $id_user";
$q_order = mysqli_query($conn, "SELECT p.*, u.nama_lengkap, u.email, u.no_whatsapp FROM pesanan p LEFT JOIN users u ON p.id_user = u.id_user WHERE p.id_pesanan = $id_pesanan $where_owner LIMIT 1");

if (!$q_order || mysqli_num_rows($q_order) === 0) {
    header("Location: pesanan_saya.php");
    exit;
}
$pesanan = mysqli_fetch_assoc($q_order);

// Cek data pembayaran jika tabel pembayaran tersedia
$data_pembayaran = null;
$cek_pb = mysqli_query($conn, "SHOW TABLES LIKE 'pembayaran'");
if ($cek_pb && mysqli_num_rows($cek_pb) > 0) {
    $q_pb = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_pesanan = $id_pesanan ORDER BY 1 DESC LIMIT 1");
    if ($q_pb && mysqli_num_rows($q_pb) > 0) {
        $data_pembayaran = mysqli_fetch_assoc($q_pb);
    }
}

$bukti_ada = '';
if ($data_pembayaran) {
    $bukti_ada = $data_pembayaran['bukti_transfer'] ?? $data_pembayaran['bukti_bayar'] ?? $data_pembayaran['file_bukti'] ?? '';
}
if ($bukti_ada === '' && $col_bukti_p !== '') {
    $bukti_ada = $pesanan[$col_bukti_p] ?? '';
}

$metode_bayar = '';
if ($data_pembayaran) {
    $metode_bayar = $data_pembayaran['metode_pembayaran'] ?? $data_pembayaran['metode'] ?? $data_pembayaran['bank'] ?? '';
}
if ($metode_bayar === '' && $col_metode_p !== '') {
    $metode_bayar = $pesanan[$col_metode_p] ?? '';
}
if ($metode_bayar === '') {
    $metode_bayar = 'Transfer Bank';
}

$status_bayar = '';
if ($data_pembayaran) {
    $status_bayar = $data_pembayaran['status_verifikasi'] ?? $data_pembayaran['status_pembayaran'] ?? $data_pembayaran['status'] ?? '';
}
if ($status_bayar === '' && $col_status_bayar !== '') {
    $status_bayar = $pesanan[$col_status_bayar] ?? '';
}
if ($status_bayar === '') {
    $status_bayar = ($bukti_ada !== '') ? 'Menunggu Verifikasi' : 'Belum Upload Bukti';
}

$status_pesanan = $pesanan[$col_status] ?? 'Menunggu Bayar';
if ($bukti_ada !== '' && in_array($status_pesanan, ['Menunggu Bayar', 'Belum Bayar'])) {
    $status_pesanan = 'Menunggu Konfirmasi';
}

// Deteksi kolom harga di tabel menu secara dinamis
$kolom_menu = [];
$res_km = mysqli_query($conn, "SHOW COLUMNS FROM menu");
if ($res_km) {
    while ($cm = mysqli_fetch_assoc($res_km)) {
        $kolom_menu[] = $cm['Field'];
    }
}
$col_menu_harga = '';
foreach (['harga', 'harga_porsi', 'harga_satuan', 'harga_menu', 'harga_paket', 'price'] as $k) {
    if (in_array($k, $kolom_menu)) { $col_menu_harga = $k; break; }
}
if ($col_menu_harga === '') {
    foreach ($kolom_menu as $col_name) {
        if (stripos($col_name, 'harga') !== false || stripos($col_name, 'price') !== false) {
            $col_menu_harga = $col_name;
            break;
        }
    }
}
$select_menu_harga = ($col_menu_harga !== '') ? ", m.$col_menu_harga AS harga_master" : "";

// Deteksi kolom detail_pesanan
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
$col_harga = '';
foreach (['harga_satuan', 'harga', 'harga_menu', 'harga_porsi', 'price'] as $k) {
    if (in_array($k, $kolom_detail)) { $col_harga = $k; break; }
}

$items_pesanan  = [];
$subtotal_items = 0;
$q_items = mysqli_query($conn, "SELECT dp.*, m.nama_menu $select_menu_harga FROM detail_pesanan dp LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = $id_pesanan");
if ($q_items) {
    while ($it = mysqli_fetch_assoc($q_items)) {
        $qty_it = max(1, (int) ($it[$col_qty] ?? 1));
        $hrg_it = ($col_harga !== '' && isset($it[$col_harga])) ? (float) $it[$col_harga] : 0;
        if ($hrg_it <= 0 && !empty($it['harga_master'])) {
            $hrg_it = (float) $it['harga_master'];
        }

        $sub_it = isset($it['subtotal']) && (float) $it['subtotal'] > 0
            ? (float) $it['subtotal']
            : ($qty_it * $hrg_it);

        if ($hrg_it <= 0 && $sub_it > 0) {
            $hrg_it = $sub_it / $qty_it;
        }

        $subtotal_items += $sub_it;

        $items_pesanan[] = [
            'nama_menu' => $it['nama_menu'] ?? 'Paket Catering',
            'harga'     => $hrg_it,
            'qty'       => $qty_it,
            'subtotal'  => $sub_it
        ];
    }
}

$total_bayar = (float) ($pesanan[$col_total] ?? $subtotal_items);
if ($subtotal_items <= 0) {
    $subtotal_items = $total_bayar;
}

$diskon_voucher = 0;
if ($col_diskon !== '' && isset($pesanan[$col_diskon])) {
    $diskon_voucher = (float) $pesanan[$col_diskon];
} elseif ($subtotal_items > $total_bayar) {
    $diskon_voucher = $subtotal_items - $total_bayar;
}

function formatTanggalIndo($tgl_str) {
    if (empty($tgl_str)) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $ts = strtotime($tgl_str);
    if (!$ts) return htmlspecialchars($tgl_str);
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

$kode_nota     = ($col_kode !== '' && !empty($pesanan[$col_kode])) ? $pesanan[$col_kode] : ('NNK-' . str_pad($id_pesanan, 4, '0', STR_PAD_LEFT));
$tgl_pesan_txt = ($col_tgl_pesan !== '' && !empty($pesanan[$col_tgl_pesan])) ? date('d/m/Y H:i', strtotime($pesanan[$col_tgl_pesan])) . ' WIB' : '-';
$tgl_acara_txt = ($col_acara !== '' && !empty($pesanan[$col_acara])) ? formatTanggalIndo($pesanan[$col_acara]) : '-';

$waktu_txt = '';
if ($col_waktu !== '' && !empty($pesanan[$col_waktu])) {
    $ts_w = strtotime($pesanan[$col_waktu]);
    $jam_bersih = $ts_w ? date('H:i', $ts_w) : htmlspecialchars($pesanan[$col_waktu]);
    $waktu_txt = ' • ' . $jam_bersih . ' WIB';
}

$nama_pemesan  = $pesanan['nama_lengkap'] ?? $pesanan['nama_pemesan'] ?? 'Pelanggan';
$wa_pemesan    = $pesanan['no_whatsapp'] ?? $pesanan['no_hp'] ?? '-';
$email_pemesan = $pesanan['email'] ?? '-';
$metode_kirim  = ($col_pengiriman !== '' && !empty($pesanan[$col_pengiriman])) ? $pesanan[$col_pengiriman] : 'Diantar Kurir';
$lokasi_acara  = ($col_alamat !== '' && !empty($pesanan[$col_alamat])) ? $pesanan[$col_alamat] : '-';
$catatan_order = ($col_catatan !== '' && !empty($pesanan[$col_catatan])) ? trim((string) $pesanan[$col_catatan]) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Nota Pesanan - <?php echo htmlspecialchars($kode_nota); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=8">
    <style>
        .nota-container {
            max-width: 840px;
            margin: 0 auto 36px;
        }
        .nota-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }
        .nota-sheet {
            background: #FFFFFF;
            border: 1px solid #E2DDD5;
            border-radius: 18px;
            padding: 32px 36px;
            box-shadow: 0 8px 28px rgba(35, 31, 32, 0.05);
            color: #231F20;
        }
        .nota-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
            padding-bottom: 20px;
            border-bottom: 1.5px solid #EFECE6;
            margin-bottom: 22px;
        }
        .nota-brand {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }
        .nota-brand-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: #FDF0EC;
            border: 1px solid #F3D1C6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.55rem;
            flex-shrink: 0;
        }
        .nota-meta {
            text-align: right;
        }
        .nota-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 24px;
        }
        .nota-info-box {
            background: #FAF8F5;
            border: 1px solid #EAE5DC;
            border-radius: 14px;
            padding: 16px 18px;
            font-size: 0.86rem;
            line-height: 1.65;
        }
        .nota-info-box h3 {
            margin: 0 0 8px;
            font-size: 0.74rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #D95D39;
        }
        .nota-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
            font-size: 0.88rem;
        }
        .nota-table thead th {
            background: #F5F2EC;
            color: #4A4540;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 12px 14px;
            border-top: 1px solid #E2DDD5;
            border-bottom: 1px solid #E2DDD5;
            white-space: nowrap;
        }
        .nota-table tbody td {
            padding: 14px;
            border-bottom: 1px solid #EFECE6;
            color: #231F20;
            vertical-align: middle;
        }
        .nowrap {
            white-space: nowrap;
        }
        .nota-bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            align-items: stretch;
        }
        .nota-payment-box {
            background: #FAF8F5;
            border: 1px solid #EAE5DC;
            border-radius: 14px;
            padding: 18px 20px;
            font-size: 0.85rem;
            line-height: 1.65;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .nota-summary-box {
            background: #FAF8F5;
            border: 1.5px solid #E2DDD5;
            border-radius: 14px;
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .nota-summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
            font-size: 0.88rem;
            color: #4A4540;
        }
        .nota-summary-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding-top: 14px;
            margin-top: 8px;
            border-top: 1.5px dashed #D6CFC4;
        }
        .nota-total-label {
            font-size: 0.86rem;
            font-weight: 800;
            letter-spacing: 0.3px;
            color: #231F20;
            white-space: nowrap;
        }
        .nota-total-amount {
            font-size: 1.15rem;
            font-weight: 800;
            color: #D95D39;
            white-space: nowrap;
        }
        .nota-footer {
            margin-top: 26px;
            padding-top: 18px;
            border-top: 1px solid #EFECE6;
            text-align: center;
            font-size: 0.83rem;
            color: #6B6560;
            line-height: 1.55;
        }

        @media (max-width: 720px) {
            .nota-sheet { padding: 22px 18px; }
            .nota-meta { text-align: left; }
            .nota-info-grid, .nota-bottom-grid { grid-template-columns: 1fr; }
        }

        @media print {
            body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .sidebar, .navbar, .nota-toolbar, footer, .no-print {
                display: none !important;
            }
            .app-frame, .main-content {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .nota-container {
                max-width: 100% !important;
                margin: 0 !important;
            }
            .nota-sheet {
                border: none !important;
                box-shadow: none !important;
                padding: 12px 16px !important;
                border-radius: 0 !important;
            }
        }
    </style>
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="nota-container">
    <!-- Baris Tombol Atas -->
    <div class="nota-toolbar no-print">
        <a href="pesanan_saya.php" style="display:inline-flex; align-items:center; gap:6px; padding:10px 16px; border-radius:11px; border:1px solid #E2DDD5; background:#FFFFFF; color:#231F20; font-weight:700; font-size:0.85rem; text-decoration:none;">
            ← Kembali ke Pesanan Saya
        </a>
        <button type="button" onclick="window.print()" style="display:inline-flex; align-items:center; gap:8px; padding:11px 20px; border:none; border-radius:11px; background:#D95D39; color:#FFFFFF; font-family:inherit; font-weight:700; font-size:0.86rem; cursor:pointer; box-shadow:0 4px 12px rgba(217,93,57,0.22);">
            🖨️ Cetak / Simpan PDF Nota
        </button>
    </div>

    <!-- Lembar Nota Resmi -->
    <div class="nota-sheet">
        <!-- Header Kiri & Kanan -->
        <div class="nota-header">
            <div class="nota-brand">
                <div class="nota-brand-icon">🍲</div>
                <div>
                    <h1 style="margin:0; font-size:1.3rem; font-weight:800; color:#231F20;">Njam-njam Kitchen</h1>
                    <p style="margin:4px 0 2px; font-size:0.83rem; color:#6B6560;">Jl. Prof. Dr. Hamka No. 45, Air Tawar, Padang</p>
                    <p style="margin:0; font-size:0.81rem; color:#6B6560;">Jam Operasional: Senin – Minggu (07.00 – 20.00 WIB)</p>
                </div>
            </div>

            <div class="nota-meta">
                <div style="font-size:0.74rem; font-weight:800; letter-spacing:1.1px; color:#D95D39; text-transform:uppercase;">INVOICE / NOTA PESANAN</div>
                <div style="font-size:1.12rem; font-weight:800; color:#231F20; margin:3px 0;"><?php echo htmlspecialchars($kode_nota); ?></div>
                <div style="font-size:0.81rem; color:#6B6560;">Tgl Pesan: <?php echo htmlspecialchars($tgl_pesan_txt); ?></div>
                <div style="margin-top:8px;">
                    <span style="display:inline-block; padding:4px 12px; border-radius:999px; font-size:0.75rem; font-weight:700; background:<?php echo in_array($status_bayar, ['Terverifikasi', 'Lunas']) ? '#EAF4F0' : '#FEF3C7'; ?>; color:<?php echo in_array($status_bayar, ['Terverifikasi', 'Lunas']) ? '#244B3E' : '#92400E'; ?>;">
                        <?php echo htmlspecialchars($status_bayar); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Data Pemesan & Detail Pelaksanaan Acara (2 Kolom) -->
        <div class="nota-info-grid">
            <div class="nota-info-box">
                <h3>Data Pemesan</h3>
                <div style="font-weight:800; font-size:0.94rem; color:#231F20; margin-bottom:2px;"><?php echo htmlspecialchars($nama_pemesan); ?></div>
                <div style="color:#4A4540;">No. WhatsApp: <strong><?php echo htmlspecialchars($wa_pemesan); ?></strong></div>
                <div style="color:#4A4540;">Email: <?php echo htmlspecialchars($email_pemesan); ?></div>
            </div>

            <div class="nota-info-box">
                <h3>Detail Pelaksanaan Acara</h3>
                <div style="color:#4A4540;">Tanggal Acara: <strong><?php echo $tgl_acara_txt . $waktu_txt; ?></strong></div>
                <div style="color:#4A4540;">Pengiriman: <strong><?php echo htmlspecialchars($metode_kirim); ?></strong></div>
                <div style="color:#4A4540;">Lokasi: <strong><?php echo htmlspecialchars($lokasi_acara); ?></strong></div>
                <?php if ($catatan_order !== ''): ?>
                    <div style="color:#6B6560; margin-top:4px; font-size:0.81rem;">Catatan: <?php echo htmlspecialchars($catatan_order); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabel Rincian Pesanan -->
        <table class="nota-table">
            <thead>
                <tr>
                    <th style="width:44px; text-align:center;">No</th>
                    <th style="text-align:left;">Paket Menu</th>
                    <th style="text-align:right;">Harga Satuan</th>
                    <th style="text-align:center;">Jumlah</th>
                    <th style="text-align:right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($items_pesanan)): ?>
                    <?php foreach ($items_pesanan as $idx => $item): ?>
                        <tr>
                            <td style="text-align:center; color:#6B6560; font-weight:600;"><?php echo $idx + 1; ?></td>
                            <td style="font-weight:700;"><?php echo htmlspecialchars($item['nama_menu']); ?></td>
                            <td style="text-align:right;" class="nowrap">Rp <?php echo number_format($item['harga'], 0, ',', '.'); ?></td>
                            <td style="text-align:center;" class="nowrap"><?php echo $item['qty']; ?> porsi</td>
                            <td style="text-align:right; font-weight:700;" class="nowrap">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center; color:#6B6560;">Rincian paket menu tidak tersedia.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Bagian Bawah: Info Pembayaran (Kiri) & Rincian Total (Kanan) -->
        <div class="nota-bottom-grid">
            <div class="nota-payment-box">
                <div>
                    <div style="font-weight:800; font-size:0.85rem; color:#231F20; margin-bottom:8px;">Informasi Pembayaran &amp; Status</div>
                    <div style="margin-bottom:4px; color:#4A4540;">
                        Metode Bayar: <strong><?php echo htmlspecialchars($metode_bayar); ?></strong>
                    </div>
                    <div style="margin-bottom:4px; color:#4A4540;">
                        Status Pembayaran: <strong><?php echo htmlspecialchars($status_bayar); ?></strong>
                    </div>
                    <div style="margin-bottom:10px; color:#4A4540;">
                        Status Pesanan: <strong><?php echo htmlspecialchars($status_pesanan); ?></strong>
                    </div>
                </div>
                <div style="padding-top:10px; border-top:1px dashed #DCD5CA; font-size:0.79rem; color:#6B6560; line-height:1.5;">
                    Rekening Resmi Njam-njam Kitchen:<br>
                    <strong>BRI:</strong> 0099887766 • <strong>Mandiri:</strong> 1122334455
                </div>
            </div>

            <div class="nota-summary-box">
                <div>
                    <div class="nota-summary-row">
                        <span>Subtotal Pesanan</span>
                        <strong class="nowrap" style="color:#231F20;">Rp <?php echo number_format($subtotal_items, 0, ',', '.'); ?></strong>
                    </div>

                    <div class="nota-summary-row">
                        <span>Diskon Voucher</span>
                        <strong class="nowrap" style="color:<?php echo ($diskon_voucher > 0) ? '#244B3E' : '#6B6560'; ?>;">
                            - Rp <?php echo number_format($diskon_voucher, 0, ',', '.'); ?>
                        </strong>
                    </div>
                </div>

                <div class="nota-summary-total">
                    <span class="nota-total-label">TOTAL PEMBAYARAN</span>
                    <span class="nota-total-amount">Rp <?php echo number_format($total_bayar, 0, ',', '.'); ?></span>
                </div>
            </div>
        </div>

        <!-- Footer Resmi Nota -->
        <div class="nota-footer">
            <strong style="display:block; color:#231F20; font-size:0.88rem; margin-bottom:3px;">Terima kasih telah memesan di Njam-njam Kitchen!</strong>
            <span>Nota ini merupakan bukti pemesanan resmi yang diterbitkan secara otomatis oleh sistem.</span>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
</body>
</html>