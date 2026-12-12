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

$col_status_bayar = in_array('status_pembayaran', $kolom_pesanan) ? 'status_pembayaran' : '';$col_bukti_p      = '';
foreach (['bukti_bayar', 'bukti_transfer', 'bukti_pembayaran'] as $k) {
    if (in_array($k,$kolom_pesanan)) { $col_bukti_p =$k; break; }
}
$col_metode_p     = '';
foreach (['metode_pembayaran', 'metode_transfer', 'metode'] as $k) {
    if (in_array($k,$kolom_pesanan)) { $col_metode_p =$k; break; }
}

$col_acara = '';
foreach (['tanggal_acara', 'tgl_acara', 'tanggal_kirim', 'tgl_kirim'] as $k) {
    if (in_array($k,$kolom_pesanan)) { $col_acara =$k; break; }
}

$col_waktu = '';
foreach (['waktu_acara', 'jam_acara', 'jam_kirim', 'waktu_kirim'] as $k) {
    if (in_array($k,$kolom_pesanan)) { $col_waktu =$k; break; }
}

$col_pengiriman = '';
foreach (['metode_pengiriman', 'jenis_pengiriman', 'pengiriman'] as $k) {
    if (in_array($k,$kolom_pesanan)) { $col_pengiriman =$k; break; }
}

$col_alamat = '';
foreach (['alamat_pengiriman', 'alamat'] as $k) {
    if (in_array($k,$kolom_pesanan)) { $col_alamat =$k; break; }
}

$q_order = mysqli_query($conn, "SELECT * FROM pesanan WHERE id_pesanan = $id_pesanan AND id_user =$id_user LIMIT 1");
if (!$q_order || mysqli_num_rows($q_order) === 0) {
    header("Location: pesanan_saya.php");
    exit;
}
$pesanan = mysqli_fetch_assoc($q_order);

$ada_tabel_pembayaran = false;
$kolom_pb = [];
$cek_pb = mysqli_query($conn, "SHOW TABLES LIKE 'pembayaran'");
if ($cek_pb && mysqli_num_rows($cek_pb) > 0) {$ada_tabel_pembayaran = true;
    $res_kpb = mysqli_query($conn, "SHOW COLUMNS FROM pembayaran");
    if ($res_kpb) {
        while ($cp = mysqli_fetch_assoc($res_kpb)) {
            $kolom_pb[] =$cp['Field'];
        }
    }
}

$col_pb_metode = '';
foreach (['metode_pembayaran', 'metode_transfer', 'metode', 'bank', 'bank_tujuan', 'nama_bank', 'jenis_pembayaran'] as $k) {
    if (in_array($k,$kolom_pb)) { $col_pb_metode =$k; break; }
}

if ($ada_tabel_pembayaran &&$col_pb_metode === '') {
    try {
        mysqli_query($conn, "ALTER TABLE pembayaran ADD COLUMN metode_pembayaran VARCHAR(100) NULL");
        $kolom_pb[] = 'metode_pembayaran';$col_pb_metode = 'metode_pembayaran';
    } catch (Throwable $e) {$col_pb_metode = '';
    }
}

$col_pb_bukti = '';
foreach (['bukti_transfer', 'bukti_bayar', 'bukti_pembayaran', 'file_bukti', 'foto_bukti', 'bukti'] as $k) {
    if (in_array($k,$kolom_pb)) { $col_pb_bukti =$k; break; }
}

$col_pb_status = '';
foreach (['status_verifikasi', 'status_pembayaran', 'status_bayar', 'status'] as $k) {
    if (in_array($k,$kolom_pb)) { $col_pb_status =$k; break; }
}

$col_pb_tgl = '';
foreach (['tanggal_upload', 'tgl_upload', 'tanggal_bayar', 'tgl_bayar', 'created_at', 'waktu_upload'] as $k) {
    if (in_array($k,$kolom_pb)) { $col_pb_tgl =$k; break; }
}

$col_pb_nominal = '';
foreach (['jumlah_bayar', 'nominal', 'total_bayar', 'jumlah'] as $k) {
    if (in_array($k,$kolom_pb)) { $col_pb_nominal =$k; break; }
}

$error_upload = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bukti_transfer'])) {$metode_dipilih = mysqli_real_escape_string($conn, trim($_POST['metode_pembayaran'] ?? 'Transfer Bank'));

    if ($_FILES['bukti_transfer']['error'] === UPLOAD_ERR_NO_FILE) {$error_upload = "Silakan pilih file foto bukti transfer terlebih dahulu.";
    } elseif ($_FILES['bukti_transfer']['error'] !== UPLOAD_ERR_OK) {$error_upload = "Terjadi kesalahan saat mengunggah file. Ukuran maksimal 2MB.";
    } else {
        $ext = strtolower(pathinfo($_FILES['bukti_transfer']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {$error_upload = "Format file harus JPG, PNG, atau WEBP.";
        } elseif ($_FILES['bukti_transfer']['size'] > 2 * 1024 * 1024) {$error_upload = "Ukuran file melebihi batas maksimal 2MB.";
        } else {
            if (!is_dir('../uploads/bukti')) {
                mkdir('../uploads/bukti', 0777, true);
            }
            $nama_file_bukti = 'bukti_' . $id_pesanan . '_' . time() . '.' . $ext;
            $tujuan_upload   = '../uploads/bukti/' .$nama_file_bukti;

            if (move_uploaded_file($_FILES['bukti_transfer']['tmp_name'],$tujuan_upload)) {
                $bukti_esc   = mysqli_real_escape_string($conn, $nama_file_bukti);$total_bayar = (float) ($pesanan[$col_total] ?? 0);

                if ($ada_tabel_pembayaran) {
                    $cek_existing = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_pesanan = $id_pesanan LIMIT 1");
                    if ($cek_existing && mysqli_num_rows($cek_existing) > 0) {$set_pb = [];
                        if ($col_pb_metode !== '' && in_array($col_pb_metode, $kolom_pb)) {$set_pb[] = "$col_pb_metode = '$metode_dipilih'";
                        }
                        if ($col_pb_bukti !== '' && in_array($col_pb_bukti, $kolom_pb)) {$set_pb[] = "$col_pb_bukti = '$bukti_esc'";
                        }
                        if ($col_pb_status !== '' && in_array($col_pb_status,$kolom_pb)) {
                            $set_pb[] = "$col_pb_status = 'Menunggu Verifikasi'";
                        }
                        if ($col_pb_tgl !== '' && in_array($col_pb_tgl,$kolom_pb)) {
                            $set_pb[] = "$col_pb_tgl = NOW()";
                        }
                        if ($col_pb_nominal !== '' && in_array($col_pb_nominal, $kolom_pb)) {$set_pb[] = "$col_pb_nominal =$total_bayar";
                        }
                        if (!empty($set_pb)) {
                            mysqli_query($conn, "UPDATE pembayaran SET " . implode(', ', $set_pb) . " WHERE id_pesanan = $id_pesanan");
                        }
                    } else {
                        $ins_cols = ['id_pesanan'];
                        $ins_vals = [(string)$id_pesanan];

                        if ($col_pb_metode !== '' && in_array($col_pb_metode,$kolom_pb)) {
                            $ins_cols[] =$col_pb_metode;
                            $ins_vals[] = "'$metode_dipilih'";
                        }
                        if ($col_pb_bukti !== '' && in_array($col_pb_bukti,$kolom_pb)) {
                            $ins_cols[] =$col_pb_bukti;
                            $ins_vals[] = "'$bukti_esc'";
                        }
                        if ($col_pb_status !== '' && in_array($col_pb_status,$kolom_pb)) {
                            $ins_cols[] =$col_pb_status;
                            $ins_vals[] = "'Menunggu Verifikasi'";
                        }
                        if ($col_pb_nominal !== '' && in_array($col_pb_nominal,$kolom_pb)) {
                            $ins_cols[] =$col_pb_nominal;
                            $ins_vals[] = (string)$total_bayar;
                        }
                        if ($col_pb_tgl !== '' && in_array($col_pb_tgl,$kolom_pb)) {
                            $ins_cols[] =$col_pb_tgl;
                            $ins_vals[] = "NOW()";
                        }
                        mysqli_query($conn, "INSERT INTO pembayaran (" . implode(', ', $ins_cols) . ") VALUES (" . implode(', ', $ins_vals) . ")");
                    }
                }

                $updates_pesanan = [];$status_saat_ini = $pesanan[$col_status] ?? 'Menunggu Bayar';
                if (in_array($status_saat_ini, ['Menunggu Bayar', 'Belum Bayar', ''])) {
                    $updates_pesanan[] = "$col_status = 'Menunggu Konfirmasi'";
                }
                if ($col_status_bayar !== '') {
                    $updates_pesanan[] = "$col_status_bayar = 'Menunggu Verifikasi'";
                }
                if ($col_bukti_p !== '') {$updates_pesanan[] = "$col_bukti_p = '$bukti_esc'";
                }
                if ($col_metode_p !== '') {$updates_pesanan[] = "$col_metode_p = '$metode_dipilih'";
                }

                if (!empty($updates_pesanan)) {
                    mysqli_query($conn, "UPDATE pesanan SET " . implode(', ', $updates_pesanan) . " WHERE id_pesanan = $id_pesanan");
                }

                $_SESSION['flash_sukses_bayar'] = "Bukti pembayaran berhasil dikirim! Pesanan Anda sedang menunggu konfirmasi dari Admin Njam-Njam Kitchen.";
                header("Location: detail_pesanan.php?id=" . $id_pesanan);
                exit;
            } else {
                $error_upload = "Gagal menyimpan file ke server.";
            }
        }
    }
}

$data_pembayaran = null;
if ($ada_tabel_pembayaran) {
    $q_pb = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_pesanan = $id_pesanan ORDER BY 1 DESC LIMIT 1");
    if ($q_pb && mysqli_num_rows($q_pb) > 0) {
        $data_pembayaran = mysqli_fetch_assoc($q_pb);
    }
}

$file_bukti = '';
if ($data_pembayaran && $col_pb_bukti !== '' && !empty($data_pembayaran[$col_pb_bukti])) {$file_bukti = $data_pembayaran[$col_pb_bukti];
} elseif ($col_bukti_p !== '' && !empty($pesanan[$col_bukti_p])) {$file_bukti = $pesanan[$col_bukti_p];
}

$url_bukti = '';
if ($file_bukti !== '') {
    foreach (['../uploads/bukti/', '../uploads/', '../assets/img/bukti/', '../assets/img/', '../'] as $dir) {
        if (file_exists($dir . basename($file_bukti))) {$url_bukti = $dir . basename($file_bukti);
            break;
        }
    }
}

$status_verifikasi = 'Belum Bayar';
if ($data_pembayaran && $col_pb_status !== '' && !empty($data_pembayaran[$col_pb_status])) {$status_verifikasi = $data_pembayaran[$col_pb_status];
} elseif ($col_status_bayar !== '' && !empty($pesanan[$col_status_bayar])) {$status_verifikasi = $pesanan[$col_status_bayar];
} elseif ($file_bukti !== '') {$status_verifikasi = 'Menunggu Verifikasi';
}

$metode_tersimpan = ($data_pembayaran &&$col_pb_metode !== '' && !empty($data_pembayaran[$col_pb_metode]))
    ? $data_pembayaran[$col_pb_metode]
    : (($col_metode_p !== '' && !empty($pesanan[$col_metode_p])) ? $pesanan[$col_metode_p] : 'Transfer Bank BRI');

$waktu_upload   = ($data_pembayaran && $col_pb_tgl !== '' && !empty($data_pembayaran[$col_pb_tgl])) ? date('d/m/Y H:i', strtotime($data_pembayaran[$col_pb_tgl])) : '';$status_pesanan = $pesanan[$col_status] ?? 'Menunggu Bayar';
if ($file_bukti !== '' && in_array($status_pesanan, ['Menunggu Bayar', 'Belum Bayar'])) {$status_pesanan = 'Menunggu Konfirmasi';
}

$kolom_detail = [];
$res_kd = mysqli_query($conn, "SHOW COLUMNS FROM detail_pesanan");
if ($res_kd) {
    while ($cd = mysqli_fetch_assoc($res_kd)) {
        $kolom_detail[] =$cd['Field'];
    }
}
$col_qty = 'jumlah';
foreach (['jumlah', 'qty', 'porsi', 'jumlah_porsi'] as $k) {
    if (in_array($k,$kolom_detail)) { $col_qty =$k; break; }
}
$col_harga = 'harga_satuan';
foreach (['harga_satuan', 'harga', 'harga_menu'] as $k) {
    if (in_array($k,$kolom_detail)) { $col_harga =$k; break; }
}

$items_pesanan = [];
$q_items = mysqli_query($conn, "SELECT dp.*, m.nama_menu FROM detail_pesanan dp LEFT JOIN menu m ON dp.id_menu = m.id_menu WHERE dp.id_pesanan = $id_pesanan");
if ($q_items) {
    while ($it = mysqli_fetch_assoc($q_items)) {
        $items_pesanan[] =$it;
    }
}

$flash_sukses =$_SESSION['flash_sukses_bayar'] ?? '';
unset($_SESSION['flash_sukses_bayar']);

$kode_nota = ($col_kode !== '' && !empty($pesanan[$col_kode])) ?$pesanan[$col_kode] : ('NNK-' . str_pad($id_pesanan, 4, '0', STR_PAD_LEFT));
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
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=3">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div style="max-width:920px; margin:0 auto; padding-bottom:32px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
        <div>
            <a href="pesanan_saya.php" style="font-size:0.85rem; font-weight:700; color:#D95D39; text-decoration:none;">← Kembali ke Pesanan Saya</a>
            <h1 style="margin:4px 0 0; font-