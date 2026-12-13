<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/../includes/cek_akses.php';
/** @var mysqli $conn */

wajibAdmin();

$pesan_sukses       = '';
$pesan_error        = '';
$link_wa_konfirmasi = '';
$nama_wa_konfirmasi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();

    if (isset($_POST['hapus_pelanggan'])) {
        $id_hapus = (int) ($_POST['id_user'] ?? 0);
        if ($id_hapus > 0) {
            $stmt_cek = mysqli_prepare($conn, "SELECT nama_lengkap FROM users WHERE id_user = ? AND role = 'pelanggan' LIMIT 1");
            mysqli_stmt_bind_param($stmt_cek, "i", $id_hapus);
            mysqli_stmt_execute($stmt_cek);
            $res_cek = mysqli_stmt_get_result($stmt_cek);
            $u_del = mysqli_fetch_assoc($res_cek);
            mysqli_stmt_close($stmt_cek);

            if ($u_del) {
                $stmt_del = mysqli_prepare($conn, "DELETE FROM users WHERE id_user = ? AND role = 'pelanggan'");
                mysqli_stmt_bind_param($stmt_del, "i", $id_hapus);
                if (mysqli_stmt_execute($stmt_del)) {
                    $pesan_sukses = "Data pelanggan \"" . $u_del['nama_lengkap'] . "\" berhasil dihapus.";
                } else {
                    $pesan_error = "Gagal menghapus data pelanggan.";
                }
                mysqli_stmt_close($stmt_del);
            } else {
                $pesan_error = "Data pelanggan tidak ditemukan.";
            }
        }
    } elseif (isset($_POST['konfirmasi_kirim'])) {
        $id_pelanggan_kirim = (int) ($_POST['id_user'] ?? 0);
        $id_pesanan_kirim   = (int) ($_POST['id_pesanan'] ?? 0);

        $stmt_u = mysqli_prepare($conn, "SELECT nama_lengkap, no_whatsapp FROM users WHERE id_user = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_u, "i", $id_pelanggan_kirim);
        mysqli_stmt_execute($stmt_u);
        $res_u = mysqli_stmt_get_result($stmt_u);
        $data_u = mysqli_fetch_assoc($res_u);
        mysqli_stmt_close($stmt_u);

        if ($data_u && $id_pesanan_kirim > 0) {
            $stmt_up = mysqli_prepare($conn, "UPDATE pesanan SET status_pesanan = 'Dikirim' WHERE id_pesanan = ? AND id_user = ?");
            mysqli_stmt_bind_param($stmt_up, "ii", $id_pesanan_kirim, $id_pelanggan_kirim);
            mysqli_stmt_execute($stmt_up);
            mysqli_stmt_close($stmt_up);

            $nama_p = $data_u['nama_lengkap'];
            $pesan_sukses = "Status pesanan untuk " . $nama_p . " telah dikonfirmasi menjadi Dikirim.";

            $wa_bersih = preg_replace('/[^0-9]/', '', $data_u['no_whatsapp'] ?? '');
            if (strpos($wa_bersih, '0') === 0) $wa_bersih = '62' . substr($wa_bersih, 1);
            if ($wa_bersih !== '') {
                $teks_wa = "Halo Kak " . $nama_p . ", pesanan katering Anda dari Njam Njam Kitchen sudah selesai dimasak dan sedang DIKIRIM ke alamat tujuan. Terima kasih telah memesan!";
                $link_wa_konfirmasi = "https://wa.me/" . $wa_bersih . "?text=" . urlencode($teks_wa);
                $nama_wa_konfirmasi = $nama_p;
            }
        }
    }
}

$daftar_pelanggan = [];
$q = mysqli_query($conn, "SELECT u.*, (SELECT COUNT(*) FROM pesanan p WHERE p.id_user = u.id_user) AS jumlah_order FROM users u WHERE u.role = 'pelanggan' ORDER BY u.id_user DESC");
if ($q) {
    $stmt_ord = mysqli_prepare($conn, "SELECT p.id_pesanan, p.status_pesanan, pb.metode_bayar FROM pesanan p LEFT JOIN pembayaran pb ON p.id_pesanan = pb.id_pesanan WHERE p.id_user = ? ORDER BY p.id_pesanan DESC");
    while ($row = mysqli_fetch_assoc($q)) {
        $id_u = (int) $row['id_user'];
        $metode_list = [];
        $id_terbaru  = 0;
        $st_terbaru  = '';

        mysqli_stmt_bind_param($stmt_ord, "i", $id_u);
        mysqli_stmt_execute($stmt_ord);
        $res_ord = mysqli_stmt_get_result($stmt_ord);
        $idx = 0;
        while ($ord = mysqli_fetch_assoc($res_ord)) {
            if ($idx === 0) {
                $id_terbaru = (int) $ord['id_pesanan'];
                $st_terbaru = $ord['status_pesanan'];
            }
            $idx++;
            if (!empty($ord['metode_bayar']) && !in_array($ord['metode_bayar'], $metode_list, true)) {
                $metode_list[] = $ord['metode_bayar'];
            }
        }

        $wa_num = preg_replace('/[^0-9]/', '', $row['no_whatsapp'] ?? '');
        if (strpos($wa_num, '0') === 0) $wa_num = '62' . substr($wa_num, 1);

        $row['metode_bayar_list']  = $metode_list;
        $row['id_pesanan_terbaru'] = $id_terbaru;
        $row['status_terbaru']     = $st_terbaru;
        $row['wa_link']            = $wa_num !== '' ? "https://wa.me/" . $wa_num . "?text=" . urlencode("Halo Kak " . $row['nama_lengkap'] . ", pesanan katering Anda dari Njam Njam Kitchen sudah DIKIRIM menuju lokasi Anda.") : '';
        $daftar_pelanggan[]        = $row;
    }
    mysqli_stmt_close($stmt_ord);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan - Njam Njam Kitchen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css?v=3">
</head>
<body>
    <div class="admin-wrapper">
        <?php include '../includes/admin_sidebar.php'; ?>

        <main class="admin-main">
            <div class="page-topbar">
                <div>
                    <h1>Data Pelanggan</h1>
                    <p>Daftar pelanggan terdaftar, metode pembayaran, dan konfirmasi pengiriman.</p>
                </div>
            </div>

            <?php if ($pesan_sukses !== ''): ?>
                <div class="alert" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <span>✅ <?php echo htmlspecialchars($pesan_sukses); ?></span>
                    <?php if ($link_wa_konfirmasi !== ''): ?>
                        <a href="<?php echo htmlspecialchars($link_wa_konfirmasi); ?>" target="_blank" rel="noopener" class="btn btn-sage btn-sm">
                            💬 Kirim Notifikasi WA ke <?php echo htmlspecialchars($nama_wa_konfirmasi); ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($pesan_error !== ''): ?>
                <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($pesan_error); ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <span>Pelanggan Terdaftar (<?php echo count($daftar_pelanggan); ?>)</span>
                </div>

                <div class="table-wrap">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>No. WhatsApp</th>
                                <th>Total Pesanan</th>
                                <th>Metode Bayar</th>
                                <th>Pengiriman</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($daftar_pelanggan)): ?>
                                <?php $no = 1; foreach ($daftar_pelanggan as $p): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($p['nama_lengkap']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($p['email']); ?></td>
                                        <td><?php echo htmlspecialchars($p['no_whatsapp'] ?: '-'); ?></td>
                                        <td><span class="badge-status badge-sage"><?php echo (int) $p['jumlah_order']; ?> Pesanan</span></td>
                                        <td>
                                            <?php if (!empty($p['metode_bayar_list'])): ?>
                                                <?php foreach ($p['metode_bayar_list'] as $via): ?>
                                                    <span class="badge-status badge-amber">💳 <?php echo htmlspecialchars($via); ?></span>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span style="color:#6B6560; font-size:0.84rem;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ((int) $p['jumlah_order'] > 0): ?>
                                                <div style="display:flex; flex-direction:column; gap:6px; align-items:flex-start;">
                                                    <?php if (in_array($p['status_terbaru'], ['Dikirim', 'Selesai'], true)): ?>
                                                        <span class="badge-status badge-sage">✅ Sudah Dikirim</span>
                                                    <?php else: ?>
                                                        <form method="POST" action="pelanggan.php">
                                                            <?php echo csrfField(); ?>
                                                            <input type="hidden" name="id_user" value="<?php echo (int) $p['id_user']; ?>">
                                                            <input type="hidden" name="id_pesanan" value="<?php echo (int) $p['id_pesanan_terbaru']; ?>">
                                                            <button type="submit" name="konfirmasi_kirim" class="btn btn-primary btn-sm">🚚 Konfirmasi Dikirim</button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <?php if ($p['wa_link'] !== ''): ?>
                                                        <a href="<?php echo htmlspecialchars($p['wa_link']); ?>" target="_blank" rel="noopener" class="btn btn-sage btn-sm">💬 Info via WA</a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:#6B6560; font-size:0.84rem;">Belum memesan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" action="pelanggan.php" onsubmit="return confirm('Yakin ingin menghapus data pelanggan ini beserta riwayat pesanannya?');">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="id_user" value="<?php echo (int) $p['id_user']; ?>">
                                                <button type="submit" name="hapus_pelanggan" class="btn btn-danger btn-sm">🗑️ Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align:center; color:#6B6560;">Belum ada pelanggan yang mendaftar.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>