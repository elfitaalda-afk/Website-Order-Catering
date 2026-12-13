<?php
// --- KEAMANAN CSRF & UPLOAD ---
function csrfField() {
    $token = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function wajibCsrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die("Permintaan tidak valid (Token keamanan tidak cocok). Silakan muat ulang halaman.");
    }
}

function uploadGambarAman($file, $folder_tujuan, $prefix = 'img') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['sukses' => false, 'pesan' => 'Gagal mengunggah file gambar.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['sukses' => false, 'pesan' => 'Ukuran file maksimal 2 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed_ext, true)) {
        return ['sukses' => false, 'pesan' => 'Format file harus JPG, JPEG, PNG, atau WEBP.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = ($finfo !== false) ? finfo_file($finfo, $file['tmp_name']) : '';

    $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowed_mime, true) || @getimagesize($file['tmp_name']) === false) {
        return ['sukses' => false, 'pesan' => 'File yang diunggah bukan gambar valid.'];
    }

    if (!is_dir($folder_tujuan)) {
        mkdir($folder_tujuan, 0755, true);
    }

    $nama_baru  = $prefix . '_' . time() . '_' . random_int(1000, 9999) . '.' . $ext;
    $path_akhir = rtrim($folder_tujuan, '/') . '/' . $nama_baru;

    if (!move_uploaded_file($file['tmp_name'], $path_akhir)) {
        return ['sukses' => false, 'pesan' => 'Gagal menyimpan file ke server.'];
    }

    return ['sukses' => true, 'nama_file' => $nama_baru];
}

// --- LOGIKA BISNIS KATERING ---
function getProfilToko($conn) {
    $query = mysqli_query($conn, "SELECT * FROM profil_toko LIMIT 1");
    return $query ? mysqli_fetch_assoc($query) : null;
}

function autoBatalPesananTelat($conn) {
    $sekarang = date('Y-m-d H:i:s');
    $alasan   = 'Otomatis dibatalkan sistem karena melewati batas waktu pembayaran.';
    $stmt     = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = 'Dibatalkan', alasan_batal = ? WHERE status_pesanan = 'Menunggu Bayar' AND batas_waktu_bayar < ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $alasan, $sekarang);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function hitungKuotaTerpakai($conn, $tanggal_acara) {
    autoBatalPesananTelat($conn);

    $stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(dp.jumlah_porsi), 0) AS total_porsi
            FROM detail_pesanan dp
            JOIN pesanan p ON dp.id_pesanan = p.id_pesanan
            WHERE p.tanggal_acara = ?
              AND p.status_pesanan IN ('Menunggu Bayar', 'Menunggu Konfirmasi', 'Diproses', 'Dikirim')");
    mysqli_stmt_bind_param($stmt, "s", $tanggal_acara);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    return (int) ($row['total_porsi'] ?? 0);
}

function cekSisaKuota($conn, $tanggal_acara) {
    $toko           = getProfilToko($conn);
    $kuota_maksimal = (int) ($toko['kuota_porsi_harian'] ?? 100);
    $terpakai       = hitungKuotaTerpakai($conn, $tanggal_acara);
    return max(0, $kuota_maksimal - $terpakai);
}

function cekVoucherOrderPertama($conn, $id_user) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS jumlah FROM pesanan WHERE id_user = ? AND status_pesanan != 'Dibatalkan'");
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    return ((int) ($row['jumlah'] ?? 0) === 0) ? 15000 : 0;
}

function generateNoNota($conn) {
    $tanggal = date('Ymd');
    $prefix  = "NNK-" . $tanggal . "-";
    $like    = $prefix . "%";

    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM pesanan WHERE no_nota LIKE ?");
    mysqli_stmt_bind_param($stmt, "s", $like);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    $urutan = (int) ($row['total'] ?? 0) + 1;
    return $prefix . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
}

function formatRupiah($angka) {
    return "Rp " . number_format((int) $angka, 0, ',', '.');
}

function formatTanggalIndo($tanggal) {
    if (empty($tanggal)) return "-";
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $ts = strtotime($tanggal);
    if ($ts === false) return htmlspecialchars($tanggal);
    $pecah = explode('-', date('Y-m-d', $ts));
    return (int) $pecah[2] . ' ' . $bulan[(int) $pecah[1]] . ' ' . $pecah[0];
}
?>