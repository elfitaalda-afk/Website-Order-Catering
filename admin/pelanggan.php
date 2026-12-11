<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$kolom_pesanan = [];
$res_kp = mysqli_query($conn, "SHOW COLUMNS FROM pesanan");
if ($res_kp) {
    while ($c = mysqli_fetch_assoc($res_kp)) {
        $kolom_pesanan[] = $c['Field'];
    }
}

$col_status = '';
foreach (['status_pesanan', 'status'] as $k) {
    if (in_array($k, $kolom_pesanan)) {
        $col_status = $k;
        break;
    }
}

$ada_tabel_pembayaran = false;
$cek_tbl_bayar = mysqli_query($conn, "SHOW TABLES LIKE 'pembayaran'");
if ($cek_tbl_bayar && mysqli_num_rows($cek_tbl_bayar) > 0) {
    $ada_tabel_pembayaran = true;
}

function ekstrakMetodeBayar($baris_data)
{
    $hasil = [];
    if (!is_array($baris_data)) {
        return $hasil;
    }

    foreach ($baris_data as $kolom => $nilai) {
        $val = trim((string) ($nilai ?? ''));
        if ($val === '' || is_numeric($val)) {
            continue;
        }
        if (preg_match('/\.(jpg|jpeg|png|webp|gif|pdf)$/i', $val)) {
            continue;
        }

        $k_low = strtolower($kolom);
        if (strpos($k_low, 'id_') === 0) {
            continue;
        }
        if (preg_match('/(bukti|foto|gambar|file|status|tgl|tanggal|waktu|created|updated|jumlah|nominal|total|harga|alamat|catatan|alasan|nama_lengkap|email|whatsapp)/', $k_low)) {
            continue;
        }
        if (preg_match('/(metode|bank|bayar|pembayaran|transfer|rekening|via|channel|jenis|tipe|ewallet)/', $k_low)) {
            if (!in_array($val, $hasil)) {
                $hasil[] = $val;
            }
        }
    }

    return $hasil;
}

$pesan_sukses = '';
$pesan_error  = '';
$link_wa_konfirmasi = '';
$nama_wa_konfirmasi = '';

if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    if ($id_hapus > 0) {
        $q_cek_user = mysqli_query($conn, "SELECT id_user, nama_lengkap FROM users WHERE id_user = $id_hapus AND role = 'pelanggan' LIMIT 1");
        if ($q_cek_user && mysqli_num_rows($q_cek_user) > 0) {
            $u_del = mysqli_fetch_assoc($q_cek_user);

            $q_ids = mysqli_query($conn, "SELECT id_pesanan FROM pesanan WHERE id_user = $id_hapus");
            $list_id_pesanan = [];
            if ($q_ids) {
                while ($rp = mysqli_fetch_assoc($q_ids)) {
                    $list_id_pesanan[] = (int) $rp['id_pesanan'];
                }
            }

            if (!empty($list_id_pesanan)) {
                $in_ids = implode(',', $list_id_pesanan);
                @mysqli_query($conn, "DELETE FROM detail_pesanan WHERE id_pesanan IN ($in_ids)");
                if ($ada_tabel_pembayaran) {
                    @mysqli_query($conn, "DELETE FROM pembayaran WHERE id_pesanan IN ($in_ids)");
                }
                @mysqli_query($conn, "DELETE FROM pesanan WHERE id_user = $id_hapus");
            }

            if (mysqli_query($conn, "DELETE FROM users WHERE id_user = $id_hapus AND role = 'pelanggan'")) {
                $pesan_sukses = "Data pelanggan \"" . $u_del['nama_lengkap'] . "\" berhasil dihapus.";
            } else {
                $pesan_error = "Gagal menghapus data pelanggan: " . mysqli_error($conn);
            }
        } else {
            $pesan_error = "Data pelanggan tidak ditemukan.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_kirim'])) {
    $id_pelanggan_kirim = (int) ($_POST['id_user'] ?? 0);
    $id_pesanan_kirim   = (int) ($_POST['id_pesanan'] ?? 0);

    if ($id_pelanggan_kirim > 0) {
        $q_u = mysqli_query($conn, "SELECT nama_lengkap, no_whatsapp FROM users WHERE id_user = $id_pelanggan_kirim LIMIT 1");
        $data_u = $q_u ? mysqli_fetch_assoc($q_u) : null;

        if ($id_pesanan_kirim > 0 && $col_status !== '') {
            mysqli_query($conn, "UPDATE pesanan SET $col_status = 'Dikirim' WHERE id_pesanan = $id_pesanan_kirim AND id_user = $id_pelanggan_kirim");
        } elseif ($col_status !== '') {
            mysqli_query($conn, "UPDATE pesanan SET $col_status = 'Dikirim' WHERE id_user = $id_pelanggan_kirim AND $col_status NOT IN ('Selesai', 'Dibatalkan') ORDER BY id_pesanan DESC LIMIT 1");
        }

        $nama_p = $data_u['nama_lengkap'] ?? 'Pelanggan';
        $pesan_sukses = "Status pesanan untuk " . $nama_p . " telah dikonfirmasi menjadi Dikirim.";

        if (!empty($data_u['no_whatsapp'])) {
            $wa_bersih = preg_replace('/[^0-9]/', '', $data_u['no_whatsapp']);
            if (strpos($wa_bersih, '0') === 0) {
                $wa_bersih = '62' . substr($wa_bersih, 1);
            }
            if (!empty($wa_bersih)) {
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
    while ($row = mysqli_fetch_assoc($q)) {
        $id_u = (int) $row['id_user'];
        $metode_bayar_list = [];
        $pesanan_terakhir_id = 0;
        $status_terakhir = '';

        $q_ord = mysqli_query($conn, "SELECT * FROM pesanan WHERE id_user = $id_u ORDER BY id_pesanan DESC");
        if ($q_ord && mysqli_num_rows($q_ord) > 0) {
            $idx = 0;
            while ($ord = mysqli_fetch_assoc($q_ord)) {
                if ($idx === 0) {
                    $pesanan_terakhir_id = (int) $ord['id_pesanan'];
                    $status_terakhir = ($col_status !== '') ? ($ord[$col_status] ?? '') : '';
                }
                $idx++;

                $kandidat_via = [];
                if ($ada_tabel_pembayaran) {
                    $idp = (int) $ord['id_pesanan'];
                    $q_pb = mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_pesanan = $idp ORDER BY 1 DESC");
                    if ($q_pb) {
                        while ($r_pb = mysqli_fetch_assoc($q_pb)) {
                            foreach (ekstrakMetodeBayar($r_pb) as $v_pb) {
                                if (!in_array($v_pb, $kandidat_via)) {
                                    $kandidat_via[] = $v_pb;
                                }
                            }
                        }
                    }
                }

                foreach (ekstrakMetodeBayar($ord) as $v_ord) {
                    if (!in_array($v_ord, $kandidat_via)) {
                        $kandidat_via[] = $v_ord;
                    }
                }

                foreach ($kandidat_via as $kv) {
                    $adalah_duplikat_pendek = false;
                    foreach ($kandidat_via as $pembanding) {
                        if ($kv !== $pembanding && stripos($pembanding, $kv) !== false) {
                            $adalah_duplikat_pendek = true;
                            break;
                        }
                    }
                    if (!$adalah_duplikat_pendek && !in_array($kv, $metode_bayar_list)) {
                        $metode_bayar_list[] = $kv;
                    }
                }
            }
        }

        $wa_link_row = '';
        if (!empty($row['no_whatsapp'])) {
            $wa_num = preg_replace('/[^0-9]/', '', $row['no_whatsapp']);
            if (strpos($wa_num, '0') === 0) {
                $wa_num = '62' . substr($wa_num, 1);
            }
            if (!empty($wa_num)) {
                $msg_row = "Halo Kak " . ($row['nama_lengkap'] ?? 'Pelanggan') . ", pesanan katering Anda dari Njam Njam Kitchen sudah DIKIRIM menuju lokasi Anda. Terima kasih!";
                $wa_link_row = "https://wa.me/" . $wa_num . "?text=" . urlencode($msg_row);
            }
        }

        $row['metode_bayar_list']  = $metode_bayar_list;
        $row['id_pesanan_terbaru'] = $pesanan_terakhir_id;
        $row['status_terbaru']     = $status_terakhir;
        $row['wa_link']            = $wa_link_row;
        $daftar_pelanggan[]        = $row;
    }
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
        <aside class="admin-sidebar">
            <div>
                <div class="sidebar-brand">
                    <div class="brand-badge">🍲</div>
                    <div class="brand-text">
                        <strong>Njam Njam</strong>
                        <span>Panel Admin Dapur</span>
                    </div>
                </div>

                <nav class="admin-nav">
                    <a href="dashboard.php" class="admin-nav-link">
                        <span>📊</span>
                        <span>Dashboard</span>
                    </a>
                    <a href="pesanan.php" class="admin-nav-link">
                        <span>🛍️</span>
                        <span>Pesanan Masuk</span>
                    </a>
                    <a href="menu.php" class="admin-nav-link">
                        <span>🍱</span>
                        <span>Kelola Menu</span>
                    </a>
                    <a href="pesanan.php?filter=jadwal" class="admin-nav-link">
                        <span>📅</span>
                        <span>Jadwal Produksi &amp; Kirim</span>
                    </a>
                    <a href="pelanggan.php" class="admin-nav-link active">
                        <span>👥</span>
                        <span>Data Pelanggan</span>
                    </a>
                    <a href="laporan.php" class="admin-nav-link">
                        <span>💰</span>
                        <span>Laporan Keuangan</span>
                    </a>
                </nav>
            </div>

            <a href="../logout.php" class="btn-admin-logout">
                <span>🚪</span>
                <span>Keluar</span>
            </a>
        </aside>

        <main class="admin-main">
            <div class="page-topbar">
                <div>
                    <h1>Data Pelanggan</h1>
                    <p>Daftar pelanggan terdaftar, metode pembayaran, konfirmasi pengiriman, dan pengelolaan data.</p>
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
                                <th>Info Pembayaran</th>
                                <th>Konfirmasi Pengiriman</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($daftar_pelanggan)): ?>
                                <?php $no = 1; foreach ($daftar_pelanggan as $p): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><strong><?php echo htmlspecialchars($p['nama_lengkap'] ?? '-'); ?></strong></td>
                                        <td><?php echo htmlspecialchars($p['email'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($p['no_whatsapp'] ?? '-'); ?></td>
                                        <td>
                                            <span class="badge-status badge-sage"><?php echo (int) ($p['jumlah_order'] ?? 0); ?> Pesanan</span>
                                        </td>
                                        <td>
                                            <?php if (!empty($p['metode_bayar_list'])): ?>
                                                <div style="display:flex; flex-direction:column; gap:4px; align-items:flex-start;">
                                                    <?php foreach ($p['metode_bayar_list'] as $via): ?>
                                                        <span class="badge-status badge-amber">💳 <?php echo htmlspecialchars($via); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php elseif ((int) ($p['jumlah_order'] ?? 0) > 0): ?>
                                                <span style="color:#6B6560; font-size:0.84rem;">Belum konfirmasi bayar</span>
                                            <?php else: ?>
                                                <span style="color:#6B6560; font-size:0.84rem;">Belum ada transaksi</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ((int) $p['jumlah_order'] > 0): ?>
                                                <div style="display:flex; flex-direction:column; gap:6px; align-items:flex-start;">
                                                    <?php if ($p['status_terbaru'] === 'Dikirim' || $p['status_terbaru'] === 'Selesai'): ?>
                                                        <span class="badge-status badge-sage">✅ Sudah Dikirim</span>
                                                    <?php else: ?>
                                                        <form method="POST" action="pelanggan.php" style="margin:0;">
                                                            <input type="hidden" name="id_user" value="<?php echo (int) $p['id_user']; ?>">
                                                            <input type="hidden" name="id_pesanan" value="<?php echo (int) $p['id_pesanan_terbaru']; ?>">
                                                            <button type="submit" name="konfirmasi_kirim" class="btn btn-primary btn-sm">
                                                                🚚 Konfirmasi Dikirim
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <?php if ($p['wa_link'] !== ''): ?>
                                                        <a href="<?php echo htmlspecialchars($p['wa_link']); ?>" target="_blank" rel="noopener" class="btn btn-sage btn-sm">
                                                            💬 Info via WA
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:#6B6560; font-size:0.84rem;">Belum memesan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <a href="pelanggan.php?hapus=<?php echo (int) $p['id_user']; ?>"
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Yakin ingin menghapus data pelanggan <?php echo htmlspecialchars(addslashes($p['nama_lengkap'] ?? 'ini')); ?> beserta riwayat pesanannya?');">
                                                🗑️ Hapus
                                            </a>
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