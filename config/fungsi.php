<?php
// 1. Mengambil data profil dan aturan kapasitas dapur dari tabel profil_toko
function getProfilToko($conn) {
    $query = mysqli_query($conn, "SELECT * FROM profil_toko LIMIT 1");
    return mysqli_fetch_assoc($query);
}

// 2. Membatalkan otomatis pesanan 'Menunggu Bayar' yang sudah melewati batas_waktu_bayar
function autoBatalPesananTelat($conn) {
    $sekarang = date('Y-m-d H:i:s');
    $sql = "UPDATE pesanan 
            SET status_pesanan = 'Dibatalkan', 
                alasan_batal = 'Otomatis dibatalkan sistem karena melewati batas waktu pembayaran.' 
            WHERE status_pesanan = 'Menunggu Bayar' 
              AND batas_waktu_bayar < '$sekarang'";
    mysqli_query($conn, $sql);
}

// 3. Menghitung jumlah porsi yang sudah terpakai pada tanggal acara tertentu
function hitungKuotaTerpakai($conn, $tanggal_acara) {
    // Pastikan pesanan telat bayar dibatalkan dulu agar kuotanya kembali bebas
    autoBatalPesananTelat($conn);

    $tgl = mysqli_real_escape_string($conn, $tanggal_acara);
    $sql = "SELECT COALESCE(SUM(dp.jumlah_porsi), 0) AS total_porsi
            FROM detail_pesanan dp
            JOIN pesanan p ON dp.id_pesanan = p.id_pesanan
            WHERE p.tanggal_acara = '$tgl'
              AND p.status_pesanan IN ('Menunggu Bayar', 'Diproses', 'Dikirim')";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    return (int) $row['total_porsi'];
}

// 4. Menghitung sisa kuota porsi yang masih tersedia pada tanggal acara tertentu
function cekSisaKuota($conn, $tanggal_acara) {
    $toko = getProfilToko($conn);
    $kuota_maksimal = (int) ($toko['kuota_porsi_harian'] ?? 100);
    $terpakai = hitungKuotaTerpakai($conn, $tanggal_acara);
    $sisa = $kuota_maksimal - $terpakai;
    return max(0, $sisa);
}

// 5. Mengecek apakah pelanggan berhak mendapat voucher order pertama
function cekVoucherOrderPertama($conn, $id_user) {
    $id = (int) $id_user;
    $sql = "SELECT COUNT(*) AS jumlah FROM pesanan WHERE id_user = $id";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);

    // Jika belum pernah memesan sama sekali, beri potongan Rp 15.000
    if ((int) $row['jumlah'] === 0) {
        return 15000;
    }
    return 0;
}

// 6. Membuat nomor nota unik otomatis (Contoh: NNK-20261129-001)
function generateNoNota($conn) {
    $tanggal = date('Ymd');
    $prefix = "NNK-" . $tanggal . "-";
    $sql = "SELECT COUNT(*) AS total FROM pesanan WHERE no_nota LIKE '$prefix%'";
    $result = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($result);
    $urutan = (int) $row['total'] + 1;
    return $prefix . str_pad($urutan, 3, '0', STR_PAD_LEFT);
}

// 7. Format angka ke mata uang Rupiah (Contoh: Rp 25.000)
function formatRupiah($angka) {
    return "Rp " . number_format((int) $angka, 0, ',', '.');
}

// 8. Format tanggal database ke format Indonesia (Contoh: 29 November 2026)
function formatTanggalIndo($tanggal) {
    if (empty($tanggal)) return "-";
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $pecah = explode('-', date('Y-m-d', strtotime($tanggal)));
    return (int) $pecah[2] . ' ' . $bulan[(int) $pecah[1]] . ' ' . $pecah[0];
}
?>